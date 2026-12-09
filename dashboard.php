<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/functions.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["donor", "patient"], true)) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];
$isDonor = $role === "donor";

$pageTitle = $isDonor ? "Donor Dashboard" : "Patient Dashboard";
$stylesheet = "assets/css/dashboard.css";
$bloodGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];

$profile = false;
$recentRequests = [];
$donationHistory = [];
$historyLoaded = false;
$totalDonations = 0;
$error = "";
$success = "";

$csrfKey = $isDonor ? "availability_csrf" : "blood_group_csrf";
$flashKey = $isDonor ? "availability_updated" : "blood_group_updated";

$_SESSION["logout_csrf"] ??= bin2hex(random_bytes(32));
$_SESSION[$csrfKey] ??= bin2hex(random_bytes(32));

if (!empty($_SESSION[$flashKey])) {
    $success = $isDonor
        ? "Your availability has been updated successfully."
        : "Your blood group has been updated successfully.";
}

unset($_SESSION["availability_updated"], $_SESSION["blood_group_updated"]);

try {
    $pdo = getDatabaseConnection();

    // Retrieve the authenticated user's profile.
    $sql = $isDonor
        ? "SELECT u.user_id, d.donor_id, u.name, u.email, d.age,
                  d.blood_group, d.district, d.phone, d.availability
           FROM users u INNER JOIN donors d ON u.user_id = d.user_id
           WHERE u.user_id = ? AND u.role = 'donor' LIMIT 1"
        : "SELECT u.user_id, p.patient_id, u.name, u.email, p.age,
                  p.blood_group, p.district, p.phone
           FROM users u INNER JOIN patients p ON u.user_id = p.user_id
           WHERE u.user_id = ? AND u.role = 'patient' LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    // Update availability or patient blood group.
    if (!$profile) {
        $error = "Your profile could not be found.";
    } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
        $token = (string) ($_POST["csrf_token"] ?? "");

        if (!hash_equals($_SESSION[$csrfKey], $token)) {
            $error = "Invalid request. Refresh the page and try again.";
        } elseif ($isDonor) {
            $availability = (string) ($_POST["availability"] ?? "");

            if (!in_array($availability, ["0", "1"], true)) {
                $error = "Please select a valid availability status.";
            } else {
                $stmt = $pdo->prepare("UPDATE donors SET availability = ? WHERE user_id = ?");
                $stmt->execute([(int) $availability, $userId]);
            }
        } else {
            $bloodGroup = trim((string) ($_POST["blood_group"] ?? ""));

            if (!in_array($bloodGroup, $bloodGroups, true)) {
                $error = "Please select a valid blood group.";
            } else {
                $stmt = $pdo->prepare("UPDATE patients SET blood_group = ? WHERE user_id = ?");
                $stmt->execute([$bloodGroup, $userId]);
            }
        }

        if ($error === "") {
            $_SESSION[$csrfKey] = bin2hex(random_bytes(32));
            $_SESSION[$flashKey] = true;
            header("Location: dashboard.php", true, 303);
            exit;
        }
    }

    // Retrieve donation history or recent blood requests.
    if ($profile && $isDonor) {
        $stmt = $pdo->prepare(
            "SELECT dn.donation_id, dn.request_id, dn.donation_date,
                    br.blood_group, h.hospital_name, h.district AS hospital_district
             FROM donations dn
             INNER JOIN blood_requests br ON dn.request_id = br.request_id
             LEFT JOIN hospitals h ON dn.recorded_by_hospital_id = h.hospital_id
             WHERE dn.donor_id = ?
             ORDER BY dn.donation_date DESC, dn.donation_id DESC"
        );

        $stmt->execute([(int) $profile["donor_id"]]);
        $donationHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totalDonations = count($donationHistory);
        $historyLoaded = true;

    } elseif ($profile) {
        $stmt = $pdo->prepare(
            "SELECT br.request_id, br.blood_group, br.quantity_bags,
                    br.status, br.request_date, h.hospital_name,
                    h.district AS hospital_district
             FROM blood_requests br
             INNER JOIN hospitals h ON br.hospital_id = h.hospital_id
             WHERE br.patient_id = ?
             ORDER BY br.request_date DESC, br.request_id DESC LIMIT 5"
        );

        $stmt->execute([(int) $profile["patient_id"]]);
        $recentRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = "Unable to load or update your account information. Please try again.";
}

// Prepare profile fields.
$fields = [];

if ($profile) {
    $fields = [
        "User ID" => formatId("USR-", $profile["user_id"]),
        ($isDonor ? "Donor ID" : "Patient ID") => $isDonor
            ? formatId("DNR-", $profile["donor_id"])
            : formatId("PAT-", $profile["patient_id"]),
        "Full Name" => $profile["name"],
        "Email Address" => $profile["email"],
        "Age" => $profile["age"]
    ];

    if ($isDonor) {
        $fields += [
            "District" => $profile["district"],
            "Phone Number" => $profile["phone"],
            "Blood Group" => $profile["blood_group"],
            "Availability" => (int) $profile["availability"] === 1
                ? "Available" : "Unavailable"
        ];
    } else {
        $fields += [
            "Blood Group" => $profile["blood_group"] ?: "Not provided",
            "District" => $profile["district"],
            "Phone Number" => $profile["phone"]
        ];
    }
}

$statusClasses = [
    "Pending" => "pending",
    "Approved" => "approved",
    "Rejected" => "rejected",
    "Fulfilled" => "fulfilled",
    "Cancelled" => "cancelled"
];

require __DIR__ . "/includes/header.php";
?>

<main>
<div class="container">

    <div class="label">My Account</div>
    <h1><?= escapeText($pageTitle) ?></h1>

    <p class="intro">
        Welcome, <strong><?= escapeText($profile["name"] ?? $_SESSION["display_name"] ?? "User") ?></strong>.
        Your registered information is displayed below.
    </p>

    <?php if ($success !== ""): ?>
        <div class="alert alert-success" role="status"><?= escapeText($success) ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-error" role="alert"><?= escapeText($error) ?></div>
    <?php endif; ?>

    <?php if ($profile): ?>

        <section class="card">
            <h2>My Profile</h2>

            <div class="details">
                <?php foreach ($fields as $name => $value): ?>
                    <div class="detail">
                        <span class="detail-label"><?= escapeText($name) ?></span>
                        <span class="detail-value"><?= escapeText($value) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($isDonor): ?>

            <!-- Donor module -->
            <section class="card">
                <h2>Update My Availability</h2>

                <p class="form-description">
                    Let the system know whether you are currently available to be contacted about potential blood donation requests.
                </p>

                <form method="POST" action="dashboard.php" class="profile-form">
                    <input type="hidden" name="csrf_token"
                           value="<?= escapeText($_SESSION[$csrfKey]) ?>">

                    <label for="availability">Availability Status</label>

                    <select id="availability" name="availability" required>
                        <option value="1" <?= (int) $profile["availability"] === 1 ? "selected" : "" ?>>Available</option>
                        <option value="0" <?= (int) $profile["availability"] === 0 ? "selected" : "" ?>>Unavailable</option>
                    </select>

                    <button type="submit">Save Availability</button>
                </form>

                <div class="note">
                    Availability indicates willingness to be contacted. It does not confirm medical eligibility to donate blood.
                </div>
            </section>

            <section class="card">
                <h2>My Donation History</h2>

                <p class="service-description">
                    View your completed blood donations recorded by hospitals.
                </p>

                <?php if (!$historyLoaded): ?>
                    <div class="empty-requests">
                        Donation history could not be loaded. Please try again.
                    </div>
                <?php else: ?>

                    <div class="donation-summary">
                        <div class="summary-item">
                            <span class="summary-label">Total Donations</span>
                            <span class="summary-value"><?= $totalDonations ?></span>
                        </div>

                        <div class="summary-item">
                            <span class="summary-label">Last Donation Date</span>
                            <span class="summary-value">
                                <?= $donationHistory
                                    ? escapeText(formatDate($donationHistory[0]["donation_date"], "d M Y"))
                                    : "None yet" ?>
                            </span>
                        </div>
                    </div>

                    <?php if ($donationHistory): ?>
                        <div class="request-table-wrap">
                            <table class="request-table">
                                <thead>
                                    <tr>
                                        <th>Donation ID</th>
                                        <th>Request ID</th>
                                        <th>Hospital</th>
                                        <th>Blood Group</th>
                                        <th>Donation Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>

                                <tbody>
                                <?php foreach ($donationHistory as $donation): ?>
                                    <tr>
                                        <td class="request-id"><?= escapeText(formatId("DNT-", $donation["donation_id"])) ?></td>
                                        <td><?= escapeText(formatId("REQ-", $donation["request_id"])) ?></td>
                                        <td>
                                            <span class="request-hospital"><?= escapeText($donation["hospital_name"] ?? "Not recorded") ?></span>
                                            <span class="hospital-district"><?= escapeText($donation["hospital_district"] ?? "") ?></span>
                                        </td>
                                        <td><?= escapeText($donation["blood_group"]) ?></td>
                                        <td><?= escapeText(formatDate($donation["donation_date"], "d M Y")) ?></td>
                                        <td><span class="request-status status-fulfilled">Completed</span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-requests">
                            You do not have any recorded donations yet.
                            Your donation history will appear here after a hospital records a completed donation.
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </section>

        <?php else: ?>

            <!-- Patient module -->
            <section class="card">
                <h2>My Blood Group</h2>

                <p class="form-description">
                    Save your blood group if it has been confirmed.
                </p>

                <form method="POST" action="dashboard.php" class="profile-form">
                    <input type="hidden" name="csrf_token"
                           value="<?= escapeText($_SESSION[$csrfKey]) ?>">

                    <label for="patient_blood_group">Blood Group</label>

                    <select id="patient_blood_group" name="blood_group" required>
                        <option value="">Select Blood Group</option>
                        <?php foreach ($bloodGroups as $group): ?>
                            <option value="<?= escapeText($group) ?>"
                                <?= ($profile["blood_group"] ?? "") === $group ? "selected" : "" ?>>
                                <?= escapeText($group) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Save Blood Group</button>
                </form>
            </section>

            <section class="card">
                <h2>My Blood Requests</h2>

                <p class="service-description">
                    View the latest five blood requests submitted through your account and check their current status.
                </p>

                <?php if ($recentRequests): ?>
                    <div class="request-table-wrap">
                        <table class="request-table">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Hospital</th>
                                    <th>Blood Group</th>
                                    <th>Quantity</th>
                                    <th>Request Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                            <?php foreach ($recentRequests as $request): ?>
                                <?php
                                $status = $request["status"];
                                $statusClass = $statusClasses[$status] ?? "pending";
                                ?>
                                <tr>
                                    <td class="request-id"><?= escapeText(formatId("REQ-", $request["request_id"])) ?></td>
                                    <td>
                                        <span class="request-hospital"><?= escapeText($request["hospital_name"]) ?></span>
                                        <span class="hospital-district"><?= escapeText($request["hospital_district"]) ?></span>
                                    </td>
                                    <td><?= escapeText($request["blood_group"]) ?></td>
                                    <td>
                                        <?= escapeText($request["quantity_bags"]) ?>
                                        <?= (int) $request["quantity_bags"] === 1 ? "bag" : "bags" ?>
                                    </td>
                                    <td><?= escapeText(formatDate($request["request_date"], "d M Y, h:i A")) ?></td>
                                    <td>
                                        <span class="request-status status-<?= escapeText($statusClass) ?>">
                                            <?= escapeText($status) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-requests">
                        You have not submitted any blood requests yet.
                        Your requests will appear here after submission.
                    </div>
                <?php endif; ?>

                <div class="request-links">
                    <a href="my-requests.php" class="secondary-link">View All Requests</a>
                    <a href="create-request.php" class="action-button">Submit Blood Request</a>
                </div>
            </section>

            <section class="card">
                <h2>Find Available Donors</h2>

                <p class="service-description">
                    Search registered donors by blood group and district.
                    Only donors marked as available appear in the results.
                </p>

                <a href="search-donors.php" class="action-button">Search Available Donors &rarr;</a>
            </section>

            <div class="note">
                Your profile blood group is separate from the blood group you select
                when submitting a request for yourself or someone else.
            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
