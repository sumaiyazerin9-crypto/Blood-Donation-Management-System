<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/functions.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"]) ||
    $_SESSION["role"] !== "patient") {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$profile = false;
$requests = [];
$error = "";

$_SESSION["logout_csrf"] ??= bin2hex(random_bytes(32));

try {
    $pdo = getDatabaseConnection();

    // Retrieve the authenticated patient.
    $stmt = $pdo->prepare(
        "SELECT u.name, u.email, p.patient_id
         FROM users u
         INNER JOIN patients p ON p.user_id = u.user_id
         WHERE u.user_id = ? AND u.role = 'patient'
         LIMIT 1"
    );

    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        $error = "Your patient profile could not be found.";
    } else {

        // Retrieve all requests belonging to the patient.
        $stmt = $pdo->prepare(
            "SELECT br.request_id, br.blood_group, br.quantity_bags,
                    br.status, br.request_date, h.hospital_name,
                    h.district AS hospital_district
             FROM users u
             INNER JOIN patients p ON p.user_id = u.user_id
             INNER JOIN blood_requests br ON br.patient_id = p.patient_id
             INNER JOIN hospitals h ON h.hospital_id = br.hospital_id
             WHERE u.user_id = ? AND u.role = 'patient'
             ORDER BY br.request_date DESC, br.request_id DESC"
        );

        $stmt->execute([$userId]);
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = "Unable to load your blood requests. Please try again.";
}

$pageTitle = "My Blood Requests";
$stylesheet = "assets/css/my-requests.css";

require __DIR__ . "/includes/header.php";
?>

<main>
<div class="container">

    <div class="eyebrow">Patient Account</div>
    <h1>My Blood Requests</h1>

    <p class="intro">
        View the blood requests submitted through your account
        and check their latest status.
    </p>

    <?php if ($error !== ""): ?>

        <div class="alert alert-error" role="alert"><?= escapeText($error) ?></div>

    <?php elseif ($profile): ?>

        <p class="summary">
            Patient: <strong><?= escapeText($profile["name"]) ?></strong>
            &nbsp; | &nbsp;
            Total requests: <strong><?= count($requests) ?></strong>
        </p>

        <?php if ($requests): ?>

            <section class="panel">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach (["Request ID", "Hospital", "Blood Group", "Quantity", "Request Date", "Status"] as $heading): ?>
                                    <th><?= escapeText($heading) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td class="request-id">
                                        <?= escapeText(formatId("REQ-", $request["request_id"])) ?>
                                    </td>

                                    <td>
                                        <strong><?= escapeText($request["hospital_name"]) ?></strong>
                                        <br>
                                        <span class="hospital-district">
                                            <?= escapeText($request["hospital_district"]) ?>
                                        </span>
                                    </td>

                                    <td><?= escapeText($request["blood_group"]) ?></td>

                                    <td>
                                        <?= escapeText($request["quantity_bags"]) ?>
                                        <?= (int) $request["quantity_bags"] === 1 ? "bag" : "bags" ?>
                                    </td>

                                    <td>
                                        <?= escapeText(formatDate($request["request_date"], "d M Y, h:i A")) ?>
                                    </td>

                                    <td>
                                        <span class="status status-<?= escapeText(strtolower($request["status"])) ?>">
                                            <?= escapeText($request["status"]) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        <?php else: ?>

            <section class="empty-state">
                <h2>No Blood Requests Yet</h2>
                <p>
                    You have not submitted any blood requests.
                    Once you submit a request, its details and status will appear here.
                </p>
                <a href="create-request.php" class="action-button">Submit Blood Request</a>
            </section>

        <?php endif; ?>

        <div class="actions">
            <a href="dashboard.php" class="secondary-link">Back to Dashboard</a>
            <a href="create-request.php" class="action-button">Submit Another Request</a>
        </div>

    <?php endif; ?>

</div>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>