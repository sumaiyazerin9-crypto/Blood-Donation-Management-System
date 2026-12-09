<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/functions.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION["role"] !== "patient") {
    http_response_code(403);
    exit("Access denied. This page is for Patient accounts only.");
}

$_SESSION["request_csrf"] ??= bin2hex(random_bytes(32));

$bloodGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];
$hospitals = [];
$error = "";
$patientId = null;
$selectedGroup = $selectedHospital = "";
$quantity = "1";

$success = !empty($_SESSION["request_created"]);
unset($_SESSION["request_created"]);

try {
    $pdo = getDatabaseConnection();

    // Retrieve the authenticated patient.
    $stmt = $pdo->prepare(
        "SELECT p.patient_id FROM patients p
         INNER JOIN users u ON u.user_id = p.user_id
         WHERE u.user_id = ? AND u.role = 'patient' LIMIT 1"
    );

    $stmt->execute([(int) $_SESSION["user_id"]]);
    $patientIdValue = $stmt->fetchColumn();

    if ($patientIdValue !== false) {
        $patientId = (int) $patientIdValue;
    } else {
        $error = "Your Patient profile could not be found.";
    }

    // Load registered hospitals.
    $hospitals = $pdo->query(
        "SELECT h.hospital_id, h.hospital_name, h.district
         FROM hospitals h
         INNER JOIN users u ON u.user_id = h.user_id
         WHERE u.role = 'hospital'
         ORDER BY h.hospital_name ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER["REQUEST_METHOD"] === "POST" && $patientId !== null) {

        $token = is_string($_POST["csrf_token"] ?? null) ? $_POST["csrf_token"] : "";
        $selectedGroup = is_string($_POST["blood_group"] ?? null) ? trim($_POST["blood_group"]) : "";
        $selectedHospital = is_string($_POST["hospital_id"] ?? null) ? trim($_POST["hospital_id"]) : "";
        $quantity = is_string($_POST["quantity_bags"] ?? null) ? trim($_POST["quantity_bags"]) : "";

        $hospitalIds = array_map("intval", array_column($hospitals, "hospital_id"));

        if (!hash_equals($_SESSION["request_csrf"], $token)) {
            $error = "Invalid session. Refresh the page and try again.";
        } elseif (!in_array($selectedGroup, $bloodGroups, true)) {
            $error = "Please choose a valid blood group.";
        } elseif (!ctype_digit($selectedHospital)) {
            $error = "Please select a hospital.";
        } elseif (!ctype_digit($quantity) || (int) $quantity < 1 || (int) $quantity > 100) {
            $error = "Enter a quantity between 1 and 100 bags.";
        } elseif (!in_array((int) $selectedHospital, $hospitalIds, true)) {
            $error = "Please choose a registered hospital.";
        }

        if ($error === "") {
            $stmt = $pdo->prepare(
                "INSERT INTO blood_requests
                 (patient_id, hospital_id, blood_group, quantity_bags)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $patientId,
                (int) $selectedHospital,
                $selectedGroup,
                (int) $quantity
            ]);

            $_SESSION["request_created"] = true;
            $_SESSION["request_csrf"] = bin2hex(random_bytes(32));

            header("Location: create-request.php", true, 303);
            exit;
        }
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = "Unable to process the request. Please check XAMPP and try again.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Blood Request | Blood Donation</title>
    <link rel="stylesheet" href="assets/css/request.css">
</head>
<body>

<header>
    <div class="container nav">
        <a class="logo" href="index.php">Blood Donation.</a>
        <a class="back" href="dashboard.php">&larr; Back to Dashboard</a>
    </div>
</header>

<main>
<div class="container">

    <div class="eyebrow">Patient Services</div>
    <h1>Create Blood Request</h1>
    <p class="intro">Submit a request to a registered hospital. The request will initially be marked as Pending.</p>

    <?php if ($success): ?>
        <div class="message success" role="status">
            Blood request submitted successfully. Your request status is Pending.
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="message error" role="alert"><?= escapeText($error) ?></div>
    <?php endif; ?>

    <?php if ($patientId !== null): ?>
        <?php if (empty($hospitals)): ?>
            <div class="message error">
                No registered hospitals are available yet. A hospital account must be created before requests can be submitted.
            </div>
        <?php else: ?>

            <section class="card">
                <h2>Request Information</h2>

                <form method="POST" action="create-request.php">
                    <input type="hidden" name="csrf_token" value="<?= escapeText($_SESSION["request_csrf"]) ?>">

                    <div class="form-grid">

                        <div class="field">
                            <label for="blood_group">Required Blood Group</label>
                            <select name="blood_group" id="blood_group" required>
                                <option value="">Select Blood Group</option>
                                <?php foreach ($bloodGroups as $group): ?>
                                    <option value="<?= escapeText($group) ?>" <?= $selectedGroup === $group ? "selected" : "" ?>>
                                        <?= escapeText($group) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="quantity_bags">Quantity (bags)</label>
                            <input type="number" id="quantity_bags" name="quantity_bags"
                                   min="1" max="100" step="1" value="<?= escapeText($quantity) ?>" required>
                        </div>

                        <div class="field full">
                            <label for="hospital_id">Hospital</label>
                            <select name="hospital_id" id="hospital_id" required>
                                <option value="">Select Hospital</option>
                                <?php foreach ($hospitals as $hospital): ?>
                                    <option value="<?= escapeText($hospital["hospital_id"]) ?>" <?= $selectedHospital === (string) $hospital["hospital_id"] ? "selected" : "" ?>>
                                        <?= escapeText($hospital["hospital_name"]) ?> — <?= escapeText($hospital["district"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </div>

                    <button type="submit">Submit Blood Request</button>
                </form>
            </section>

        <?php endif; ?>
    <?php endif; ?>

    <div class="note">
        Submitting a request does not confirm that blood is available.
        A hospital must review the request.
        Donor search results do not establish medical compatibility.
    </div>

</div>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
