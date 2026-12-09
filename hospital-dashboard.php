<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/functions.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"]) ||
    $_SESSION["role"] !== "hospital") {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$_SESSION["logout_csrf"] ??= bin2hex(random_bytes(32));
$_SESSION["hospital_request_csrf"] ??= bin2hex(random_bytes(32));

$profile = false;
$requests = [];
$error = "";

$success = (string) ($_SESSION["hospital_dashboard_success"] ?? "");
unset($_SESSION["hospital_dashboard_success"]);

$statLabels = [
    "total_requests" => "Total Requests",
    "pending_requests" => "Pending",
    "approved_requests" => "Approved",
    "rejected_requests" => "Rejected",
    "fulfilled_requests" => "Fulfilled",
    "cancelled_requests" => "Cancelled"
];

$stats = array_fill_keys(array_keys($statLabels), 0);

try {
    $pdo = getDatabaseConnection();

    // Retrieve the authenticated hospital profile.
    $stmt = $pdo->prepare(
        "SELECT u.user_id, u.name, u.email, h.hospital_id,
                h.hospital_name, h.district, h.phone
         FROM users u
         INNER JOIN hospitals h ON u.user_id = h.user_id
         WHERE u.user_id = ? AND u.role = 'hospital'
         LIMIT 1"
    );

    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        $error = "Hospital profile could not be found.";
    } else {
        $hospitalId = (int) $profile["hospital_id"];

        $_SESSION["hospital_id"] = $hospitalId;
        $_SESSION["hospital_name"] = $profile["hospital_name"];

        // Approve or reject pending requests.
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $token = is_string($_POST["csrf_token"] ?? null) ? $_POST["csrf_token"] : "";

            $requestId = filter_var(
                $_POST["request_id"] ?? "",
                FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 1]]
            );

            $newStatus = $_POST["new_status"] ?? "";

            if (!hash_equals($_SESSION["hospital_request_csrf"], $token)) {
                $error = "Invalid request. Please refresh the page.";
            } elseif ($requestId === false) {
                $error = "Invalid blood request.";
            } elseif (!in_array($newStatus, ["Approved", "Rejected"], true)) {
                $error = "Invalid request status.";
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE blood_requests SET status = ?
                     WHERE request_id = ? AND hospital_id = ?
                     AND status = 'Pending'"
                );

                $stmt->execute([$newStatus, $requestId, $hospitalId]);

                if ($stmt->rowCount() === 1) {
                    $_SESSION["hospital_request_csrf"] = bin2hex(random_bytes(32));

                    $_SESSION["hospital_dashboard_success"] =
                        formatId("REQ-", $requestId) . " status updated to " . $newStatus . ".";

                    header("Location: hospital-dashboard.php", true, 303);
                    exit;
                }

                $error = "This blood request cannot be updated.";
            }
        }

        // Retrieve hospital request statistics.
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS total_requests,
                    COALESCE(SUM(status = 'Pending'), 0) AS pending_requests,
                    COALESCE(SUM(status = 'Approved'), 0) AS approved_requests,
                    COALESCE(SUM(status = 'Rejected'), 0) AS rejected_requests,
                    COALESCE(SUM(status = 'Fulfilled'), 0) AS fulfilled_requests,
                    COALESCE(SUM(status = 'Cancelled'), 0) AS cancelled_requests
             FROM blood_requests WHERE hospital_id = ?"
        );

        $stmt->execute([$hospitalId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            $stats = array_map("intval", $result);
        }

        // Retrieve patient requests and recorded donation quantities.
        $stmt = $pdo->prepare(
            "SELECT br.request_id, br.blood_group AS requested_blood_group,
                    br.quantity_bags, br.status, br.request_date,
                    p.patient_id, p.age,
                    p.blood_group AS patient_blood_group,
                    p.district AS patient_district,
                    p.phone AS patient_phone,
                    u.name AS patient_name,
                    u.email AS patient_email,
                    (SELECT COUNT(*) FROM donations dn
                     WHERE dn.request_id = br.request_id) AS recorded_bags
             FROM blood_requests br
             INNER JOIN patients p ON br.patient_id = p.patient_id
             INNER JOIN users u ON p.user_id = u.user_id
             WHERE br.hospital_id = ? AND u.role = 'patient'
             ORDER BY br.request_date DESC, br.request_id DESC"
        );

        $stmt->execute([$hospitalId]);
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = "Unable to load hospital information. Please try again.";
}

$profileDetails = $profile ? [
    "User ID" => formatId("USR-", $profile["user_id"]),
    "Hospital ID" => formatId("HOS-", $profile["hospital_id"]),
    "Account Holder" => $profile["name"],
    "Email Address" => $profile["email"],
    "Hospital Name" => $profile["hospital_name"],
    "District" => $profile["district"],
    "Phone Number" => $profile["phone"]
] : [];

$pageTitle = "Hospital Dashboard";
$stylesheet = "assets/css/hospital.css";

require __DIR__ . "/includes/header.php";
?>

<main>
<div class="container">

    <div class="label">Hospital Portal</div>
    <h1>Hospital Dashboard</h1>

    <p class="intro">
        Welcome, <strong><?= escapeText($profile["hospital_name"] ?? "Hospital") ?></strong>.
        Manage your hospital profile, process blood requests and record confirmed donations.
    </p>

    <?php if ($success !== ""): ?>
        <div class="alert alert-success" role="status"><?= escapeText($success) ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-error" role="alert"><?= escapeText($error) ?></div>
    <?php endif; ?>

    <?php if ($profile): ?>

        <section class="card">
            <h2>Hospital Profile</h2>

            <div class="details">
                <?php foreach ($profileDetails as $label => $value): ?>
                    <div class="detail">
                        <span class="detail-label"><?= escapeText($label) ?></span>
                        <span class="detail-value"><?= escapeText($value) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card">
            <h2>Blood Request Overview</h2>

            <div class="stats-grid">
                <?php foreach ($statLabels as $key => $label): ?>
                    <div class="stat">
                        <span class="stat-label"><?= escapeText($label) ?></span>
                        <span class="stat-value"><?= $stats[$key] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card">
            <h2>Patient Blood Requests</h2>

            <?php if (!$requests): ?>

                <div class="empty">
                    No blood requests have been submitted to this hospital yet.
                </div>

            <?php else: ?>

                <div class="request-table-wrap">
                    <table class="request-table">
                        <thead>
                            <tr>
                                <?php foreach (["Request ID", "Patient Information", "Requested Blood", "Quantity", "Request Date", "Status", "Action"] as $heading): ?>
                                    <th><?= escapeText($heading) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($requests as $request): ?>

                            <?php
                            $requestId = (int) $request["request_id"];
                            $status = $request["status"];
                            $required = (int) $request["quantity_bags"];
                            $recorded = (int) $request["recorded_bags"];

                            $progress = $required > 0 ? min(100, ($recorded / $required) * 100) : 0;

                            $patientDetails = [
                                "Age" => $request["age"] ?? "Not provided",
                                "District" => $request["patient_district"],
                                "Phone" => $request["patient_phone"],
                                "Patient Blood Group" => $request["patient_blood_group"] ?: "Not provided"
                            ];
                            ?>

                            <tr>
                                <td>
                                    <span class="request-id"><?= escapeText(formatId("REQ-", $requestId)) ?></span>
                                </td>

                                <td>
                                    <span class="patient-name"><?= escapeText($request["patient_name"]) ?></span>
                                    <span class="patient-info"><?= escapeText($request["patient_email"]) ?></span>

                                    <?php foreach ($patientDetails as $label => $value): ?>
                                        <span class="patient-info">
                                            <?= escapeText($label) ?>: <?= escapeText($value) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </td>

                                <td>
                                    <span class="request-blood"><?= escapeText($request["requested_blood_group"]) ?></span>
                                </td>

                                <td>
                                    <?= $required ?> bag(s)

                                    <div class="donation-progress">
                                        <?= $recorded ?> of <?= $required ?> recorded

                                        <div class="progress-track">
                                            <div class="progress-fill" style="width: <?= $progress ?>%"></div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="request-date">
                                        <?= escapeText($request["request_date"] ? formatDate($request["request_date"], "d M Y, h:i A") : "Not available") ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status <?= escapeText(strtolower($status)) ?>">
                                        <?= escapeText($status) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="actions">

                                        <?php if ($status === "Pending"): ?>

                                            <?php foreach (["Approved" => "Approve", "Rejected" => "Reject"] as $newStatus => $action): ?>

                                                <form method="POST" action="hospital-dashboard.php"
                                                      class="action-form"
                                                      onsubmit="return confirm('<?= $action ?> this blood request?');">

                                                    <input type="hidden" name="csrf_token"
                                                           value="<?= escapeText($_SESSION["hospital_request_csrf"]) ?>">

                                                    <input type="hidden" name="request_id" value="<?= $requestId ?>">

                                                    <button type="submit" name="new_status" value="<?= $newStatus ?>"
                                                            class="action-button <?= $action === "Approve" ? "approve-button" : "reject-button" ?>">
                                                        <?= $action ?>
                                                    </button>
                                                </form>

                                            <?php endforeach; ?>

                                        <?php elseif ($status === "Approved"): ?>

                                            <a href="record-donation.php?request_id=<?= $requestId ?>" class="action-button record-button">
                                                Record Donation
                                            </a>

                                        <?php elseif ($status === "Fulfilled"): ?>

                                            <a href="record-donation.php?request_id=<?= $requestId ?>" class="action-button view-button">
                                                View Donations
                                            </a>

                                        <?php else: ?>

                                            <span class="no-action">No further action</span>

                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </section>

        <div class="note">
            <strong>Request Processing</strong>

            <p>
                Pending requests can be approved or rejected.
                Confirmed donations can be recorded for approved requests.
                A request is automatically fulfilled when its required donation quantity is reached.
            </p>

            <p>
                Each hospital can only view and manage requests assigned to its own account.
            </p>
        </div>

    <?php endif; ?>

</div>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
