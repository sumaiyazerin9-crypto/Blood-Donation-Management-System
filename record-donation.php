<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/functions.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"]) ||
    $_SESSION["role"] !== "hospital") {
    header("Location: login.php");
    exit;
}

$_SESSION["record_donation_csrf"] ??= bin2hex(random_bytes(32));
$_SESSION["logout_csrf"] ??= bin2hex(random_bytes(32));

$requestId = filter_var($_GET["request_id"] ?? "", FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1]
]);

$error = $success = "";
$request = false;
$donors = $donations = [];
$recorded = $remaining = 0;

if ($requestId === false) {
    $error = "Invalid blood request.";
} else {
    try {
        $pdo = getDatabaseConnection();

        // Retrieve the authenticated hospital.
        $stmt = $pdo->prepare(
            "SELECT h.hospital_id, h.hospital_name
             FROM hospitals h
             INNER JOIN users u ON h.user_id = u.user_id
             WHERE u.user_id = ? AND u.role = 'hospital'"
        );

        $stmt->execute([(int) $_SESSION["user_id"]]);
        $hospital = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$hospital) {
            throw new DomainException("Hospital profile not found.");
        }

        $hospitalId = (int) $hospital["hospital_id"];

        // Process confirmed donations.
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            try {
                $token = is_string($_POST["csrf_token"] ?? null) ? $_POST["csrf_token"] : "";

                $donorId = filter_var($_POST["donor_id"] ?? "", FILTER_VALIDATE_INT, [
                    "options" => ["min_range" => 1]
                ]);

                if (!hash_equals($_SESSION["record_donation_csrf"], $token)) {
                    throw new DomainException("Invalid session. Refresh and try again.");
                }

                if ($donorId === false) {
                    throw new DomainException("Select a valid donor.");
                }

                if (($_POST["confirmed"] ?? "") !== "1") {
                    throw new DomainException("Confirm that the donation has been completed.");
                }

                $pdo->beginTransaction();

                // Lock the assigned blood request.
                $stmt = $pdo->prepare(
                    "SELECT request_id, blood_group, quantity_bags, status
                     FROM blood_requests
                     WHERE request_id = ? AND hospital_id = ?
                     FOR UPDATE"
                );

                $stmt->execute([$requestId, $hospitalId]);
                $lockedRequest = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$lockedRequest) {
                    throw new DomainException("Blood request not found.");
                }

                if ($lockedRequest["status"] !== "Approved") {
                    throw new DomainException("Only approved requests can receive donations.");
                }

                // Verify the donor and requested blood group.
                $stmt = $pdo->prepare(
                    "SELECT d.donor_id FROM donors d
                     INNER JOIN users u ON d.user_id = u.user_id
                     WHERE d.donor_id = ? AND d.blood_group = ?
                     AND u.role = 'donor' FOR UPDATE"
                );

                $stmt->execute([$donorId, $lockedRequest["blood_group"]]);

                if (!$stmt->fetchColumn()) {
                    throw new DomainException("The donor does not match the requested blood group.");
                }

                // Prevent duplicate donations and excess quantities.
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) AS total,
                            COALESCE(SUM(donor_id = ?), 0) AS duplicates
                     FROM donations WHERE request_id = ?"
                );

                $stmt->execute([$donorId, $requestId]);
                $counts = $stmt->fetch(PDO::FETCH_ASSOC);

                if ((int) $counts["duplicates"] > 0) {
                    throw new DomainException("This donor has already donated for this request.");
                }

                $quantity = (int) $lockedRequest["quantity_bags"];
                $total = (int) $counts["total"];

                if ($total >= $quantity) {
                    throw new DomainException("The required donation quantity has been reached.");
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO donations
                     (donor_id, request_id, recorded_by_hospital_id, donation_date)
                     VALUES (?, ?, ?, CURRENT_DATE())"
                );

                $stmt->execute([$donorId, $requestId, $hospitalId]);
                $total++;

                $message = "Donation recorded successfully.";

                // Automatically fulfill completed requests.
                if ($total === $quantity) {
                    $stmt = $pdo->prepare(
                        "UPDATE blood_requests SET status = 'Fulfilled'
                         WHERE request_id = ? AND hospital_id = ?
                         AND status = 'Approved'"
                    );

                    $stmt->execute([$requestId, $hospitalId]);

                    if ($stmt->rowCount() !== 1) {
                        throw new DomainException("The request could not be fulfilled.");
                    }

                    $message .= " Blood request fulfilled.";
                }

                $pdo->commit();

                $_SESSION["record_donation_success"] = [
                    "request_id" => $requestId,
                    "message" => $message
                ];

                $_SESSION["record_donation_csrf"] = bin2hex(random_bytes(32));

                header("Location: record-donation.php?request_id=" . $requestId, true, 303);
                exit;

            } catch (PDOException | DomainException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($e instanceof PDOException) {
                    error_log($e->getMessage());
                    $error = "Unable to record donation. Please try again.";
                } else {
                    $error = $e->getMessage();
                }
            }
        }

        // Retrieve the assigned blood request.
        $stmt = $pdo->prepare(
            "SELECT request_id, blood_group, quantity_bags, status, request_date
             FROM blood_requests
             WHERE request_id = ? AND hospital_id = ?"
        );

        $stmt->execute([$requestId, $hospitalId]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$request) {
            http_response_code(404);
            throw new DomainException("Blood request not found.");
        }

        // Retrieve donation history.
        $stmt = $pdo->prepare(
            "SELECT dn.donation_id, dn.donation_date,
                    d.donor_id, d.blood_group, u.name
             FROM donations dn
             INNER JOIN donors d ON dn.donor_id = d.donor_id
             INNER JOIN users u ON d.user_id = u.user_id
             WHERE dn.request_id = ?
             ORDER BY dn.donation_date DESC, dn.donation_id DESC"
        );

        $stmt->execute([$requestId]);
        $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $recorded = count($donations);
        $remaining = max(0, (int) $request["quantity_bags"] - $recorded);

        // Retrieve matching donors not already recorded.
        if ($request["status"] === "Approved" && $remaining > 0) {
            $stmt = $pdo->prepare(
                "SELECT d.donor_id, u.name, d.blood_group, d.district
                 FROM donors d
                 INNER JOIN users u ON d.user_id = u.user_id
                 WHERE d.blood_group = ? AND u.role = 'donor'
                 AND NOT EXISTS (
                     SELECT 1 FROM donations dn
                     WHERE dn.donor_id = d.donor_id
                     AND dn.request_id = ?
                 )
                 ORDER BY u.name"
            );

            $stmt->execute([$request["blood_group"], $requestId]);
            $donors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $flash = $_SESSION["record_donation_success"] ?? [];

        if (($flash["request_id"] ?? null) === $requestId) {
            $success = (string) ($flash["message"] ?? "");
            unset($_SESSION["record_donation_success"]);
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = "Unable to load donation information.";
        $request = false;

    } catch (DomainException $e) {
        $error = $e->getMessage();
    }
}

$details = $request ? [
    "Request ID" => formatId("REQ-", $requestId),
    "Blood Group" => $request["blood_group"],
    "Status" => $request["status"],
    "Required Bags" => $request["quantity_bags"],
    "Recorded Bags" => $recorded,
    "Remaining Bags" => $remaining
] : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Donation | Blood Donation</title>
    <link rel="stylesheet" href="assets/css/donation.css">
</head>
<body>

<header>
    <div class="container nav">
        <a href="index.php" class="logo">Blood Donation.</a>
        <a href="hospital-dashboard.php" class="back">&larr; Back to Dashboard</a>

        <form method="POST" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?= escapeText($_SESSION["logout_csrf"]) ?>">
            <button type="submit">Logout</button>
        </form>
    </div>
</header>

<main>
<div class="container">

    <div class="label">Hospital Portal</div>
    <h1>Record Donation</h1>

    <p class="intro">
        Record confirmed blood donations and track the fulfillment of patient blood requests.
    </p>

    <?php if ($error !== ""): ?>
        <div class="alert alert-error" role="alert"><?= escapeText($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="alert alert-success" role="status"><?= escapeText($success) ?></div>
    <?php endif; ?>

    <?php if ($request): ?>

        <section class="card">
            <h2>Blood Request Details</h2>

            <div class="details">
                <?php foreach ($details as $label => $value): ?>
                    <div class="detail">
                        <span><?= escapeText($label) ?></span>
                        <strong><?= escapeText($value) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($request["status"] === "Approved" && $remaining > 0): ?>

            <section class="card">
                <h2>Record a Confirmed Donation</h2>

                <?php if (!$donors): ?>

                    <p class="note">
                        No additional registered donors matching this blood group were found.
                    </p>

                <?php else: ?>

                    <form method="POST" action="record-donation.php?request_id=<?= $requestId ?>">

                        <input type="hidden" name="csrf_token" value="<?= escapeText($_SESSION["record_donation_csrf"]) ?>">

                        <div class="field">
                            <label for="donor_id">Select Donor</label>

                            <select name="donor_id" id="donor_id" required>
                                <option value="">Select a donor</option>

                                <?php foreach ($donors as $donor): ?>
                                    <option value="<?= (int) $donor["donor_id"] ?>">
                                        <?= escapeText(formatId("DON-", $donor["donor_id"])) ?>
                                        — <?= escapeText($donor["name"]) ?>
                                        (<?= escapeText($donor["blood_group"]) ?>)
                                        — <?= escapeText($donor["district"]) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <label class="confirmation">
                            <input type="checkbox" name="confirmed" value="1" required>
                            I confirm that this donation was completed today and verified by authorized hospital staff.
                        </label>

                        <button type="submit">Record Donation</button>

                    </form>

                    <p class="note">
                        Each confirmed donation is recorded as one bag for this academic system.
                    </p>

                <?php endif; ?>
            </section>

        <?php elseif ($request["status"] === "Fulfilled"): ?>

            <div class="alert alert-success">
                This blood request is marked as fulfilled.
            </div>

        <?php else: ?>

            <div class="card">
                <p class="note">No additional donations can be recorded for this request.</p>
            </div>

        <?php endif; ?>

        <section class="card">
            <h2>Recorded Donations</h2>

            <?php if (!$donations): ?>

                <p class="note">No donations recorded yet.</p>

            <?php else: ?>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach (["Donation ID", "Donor ID", "Donor Name", "Blood Group", "Donation Date"] as $heading): ?>
                                    <th><?= escapeText($heading) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($donations as $donation): ?>
                                <tr>
                                    <td><?= escapeText(formatId("DNT-", $donation["donation_id"])) ?></td>
                                    <td><?= escapeText(formatId("DON-", $donation["donor_id"])) ?></td>
                                    <td><?= escapeText($donation["name"]) ?></td>
                                    <td><?= escapeText($donation["blood_group"]) ?></td>
                                    <td><?= escapeText($donation["donation_date"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </section>

    <?php endif; ?>

</div>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>