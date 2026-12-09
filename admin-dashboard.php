<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/functions.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"]) ||
    $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

foreach (["logout_csrf", "admin_csrf"] as $token) {
    $_SESSION[$token] ??= bin2hex(random_bytes(32));
}

$error = "";
$success = $_SESSION["admin_success"] ?? "";
unset($_SESSION["admin_success"]);

$admin = false;
$users = $hospitals = $requests = $donations = [];

$queries = [
    "Total Donors" => "SELECT COUNT(*) FROM donors",
    "Total Patients" => "SELECT COUNT(*) FROM patients",
    "Total Hospitals" => "SELECT COUNT(*) FROM hospitals",
    "Blood Requests" => "SELECT COUNT(*) FROM blood_requests",
    "Fulfilled Requests" => "SELECT COUNT(*) FROM blood_requests WHERE status = 'Fulfilled'",
    "Total Donations" => "SELECT COUNT(*) FROM donations"
];

$stats = array_fill_keys(array_keys($queries), 0);
$form = array_fill_keys(["name", "email", "hospital_name", "district", "phone"], "");

try {
    $pdo = getDatabaseConnection();

    // Verify administrator access.
    $stmt = $pdo->prepare(
        "SELECT user_id, name, email FROM users
         WHERE user_id = ? AND role = 'admin'"
    );

    $stmt->execute([(int) $_SESSION["user_id"]]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        http_response_code(403);
        exit("Access denied.");
    }

    // Create a hospital account.
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        foreach ($form as $key => $value) {
            $form[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : "";
        }

        $password = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";
        $token = is_string($_POST["csrf_token"] ?? null) ? $_POST["csrf_token"] : "";

        if (!hash_equals($_SESSION["admin_csrf"], $token)) {
            $error = "Invalid session. Refresh and try again.";
        } elseif (in_array("", $form, true) || $password === "") {
            $error = "Please complete all fields.";
        } elseif (!filter_var($form["email"], FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid email address.";
        } elseif (
            strlen($form["name"]) > 100 ||
            strlen($form["email"]) > 150 ||
            strlen($form["hospital_name"]) > 150 ||
            strlen($form["district"]) > 100 ||
            strlen($form["phone"]) > 20
        ) {
            $error = "One or more fields exceed the allowed length.";
        } elseif (!preg_match('/^[0-9+() -]{7,20}$/', $form["phone"])) {
            $error = "Enter a valid phone number.";
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            $error = "Password must contain between 8 and 72 bytes.";
        } elseif (strpos($password, "\0") !== false) {
            $error = "Password contains an invalid character.";
        } else {

            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$form["email"]]);

            if ($stmt->fetchColumn()) {
                $error = "An account with this email already exists.";
            } else {
                try {
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare(
                        "INSERT INTO users (name, email, password_hash, role)
                         VALUES (?, ?, ?, 'hospital')"
                    );

                    $stmt->execute([
                        $form["name"],
                        $form["email"],
                        password_hash($password, PASSWORD_DEFAULT)
                    ]);

                    $newUserId = (int) $pdo->lastInsertId();

                    $stmt = $pdo->prepare(
                        "INSERT INTO hospitals (user_id, hospital_name, district, phone)
                         VALUES (?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $newUserId,
                        $form["hospital_name"],
                        $form["district"],
                        $form["phone"]
                    ]);

                    $pdo->commit();

                    $_SESSION["admin_success"] = "Hospital account created successfully.";
                    $_SESSION["admin_csrf"] = bin2hex(random_bytes(32));

                    header("Location: admin-dashboard.php", true, 303);
                    exit;

                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    error_log($e->getMessage());
                    $error = "Unable to create hospital account. Check the details and try again.";
                }
            }
        }
    }

    // Retrieve system statistics.
    foreach ($queries as $label => $query) {
        $stats[$label] = (int) $pdo->query($query)->fetchColumn();
    }

    // Retrieve registered users.
    $users = $pdo->query(
        "SELECT user_id, name, email, role, created_at
         FROM users ORDER BY user_id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Retrieve registered hospitals.
    $hospitals = $pdo->query(
        "SELECT h.hospital_id, h.hospital_name, h.district,
                h.phone, u.name, u.email
         FROM hospitals h
         INNER JOIN users u ON h.user_id = u.user_id
         ORDER BY h.hospital_id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Retrieve blood requests.
    $requests = $pdo->query(
        "SELECT br.request_id, br.blood_group, br.quantity_bags,
                br.status, br.request_date,
                u.name AS patient_name, h.hospital_name,
                (SELECT COUNT(*) FROM donations dn
                 WHERE dn.request_id = br.request_id) AS recorded_bags
         FROM blood_requests br
         INNER JOIN patients p ON br.patient_id = p.patient_id
         INNER JOIN users u ON p.user_id = u.user_id
         INNER JOIN hospitals h ON br.hospital_id = h.hospital_id
         ORDER BY br.request_date DESC, br.request_id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Retrieve donation records.
    $donations = $pdo->query(
        "SELECT dn.donation_id, dn.request_id, dn.donation_date,
                d.donor_id, br.blood_group,
                u.name AS donor_name, h.hospital_name
         FROM donations dn
         INNER JOIN donors d ON dn.donor_id = d.donor_id
         INNER JOIN users u ON d.user_id = u.user_id
         INNER JOIN blood_requests br ON dn.request_id = br.request_id
         LEFT JOIN hospitals h ON dn.recorded_by_hospital_id = h.hospital_id
         ORDER BY dn.donation_date DESC, dn.donation_id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = "Unable to load administrator information. Please try again.";
}

$navigation = [
    "overview" => "Overview",
    "create-hospital" => "Create Hospital",
    "users" => "Registered Users",
    "hospitals" => "Hospitals",
    "requests" => "Blood Requests",
    "donations" => "Donations"
];

$formFields = [
    ["name", "Representative Name", "text", 100],
    ["email", "Email Address", "email", 150],
    ["hospital_name", "Hospital Name", "text", 150],
    ["district", "District", "text", 100],
    ["phone", "Phone Number", "tel", 20]
];

$pageTitle = "Admin Dashboard";
$stylesheet = "assets/css/admin.css";

require __DIR__ . "/includes/header.php";
?>

<main>
<div class="container">

    <div class="label">Administration Portal</div>
    <h1>Admin Dashboard</h1>

    <p class="intro">
        Welcome, <strong><?= escapeText($admin["name"] ?? "Administrator") ?></strong>.
        Manage hospital accounts and monitor system activities.
    </p>

    <?php if ($error !== ""): ?>
        <div class="alert alert-error" role="alert"><?= escapeText($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="alert alert-success" role="status"><?= escapeText($success) ?></div>
    <?php endif; ?>

    <?php if ($admin): ?>

        <nav class="section-nav">
            <?php foreach ($navigation as $id => $label): ?>
                <a href="#<?= escapeText($id) ?>"><?= escapeText($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <section class="card" id="overview">
            <h2>System Overview</h2>

            <div class="stats-grid">
                <?php foreach ($stats as $label => $value): ?>
                    <div class="stat">
                        <span class="stat-label"><?= escapeText($label) ?></span>
                        <span class="stat-value"><?= $value ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card" id="create-hospital">
            <h2>Create Hospital Account</h2>

            <p class="description">
                Register an authorized hospital representative and create their hospital login account.
            </p>

            <form method="POST" action="admin-dashboard.php">
                <input type="hidden" name="csrf_token" value="<?= escapeText($_SESSION["admin_csrf"]) ?>">

                <div class="form-grid">

                    <?php foreach ($formFields as [$name, $label, $type, $length]): ?>
                        <div class="field">
                            <label for="<?= escapeText($name) ?>"><?= escapeText($label) ?></label>

                            <input type="<?= escapeText($type) ?>"
                                   id="<?= escapeText($name) ?>"
                                   name="<?= escapeText($name) ?>"
                                   maxlength="<?= $length ?>" required
                                   value="<?= escapeText($form[$name]) ?>">
                        </div>
                    <?php endforeach; ?>

                    <div class="field">
                        <label for="password">Account Password</label>
                        <input type="password" id="password" name="password"
                               minlength="8" maxlength="72"
                               autocomplete="new-password" required>
                    </div>

                </div>

                <button type="submit">Create Hospital Account</button>
            </form>
        </section>

        <section class="card" id="users">
            <h2>Registered Users (<?= count($users) ?>)</h2>

            <?php if (!$users): ?>
                <div class="empty">No user accounts available.</div>
            <?php else: ?>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach (["User ID", "Name", "Email", "Role", "Registered At"] as $heading): ?>
                                    <th><?= escapeText($heading) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="identifier"><?= escapeText(formatId("USR-", $user["user_id"])) ?></td>
                                    <td><?= escapeText($user["name"]) ?></td>
                                    <td><?= escapeText($user["email"]) ?></td>
                                    <td><span class="status"><?= escapeText(ucfirst($user["role"])) ?></span></td>
                                    <td><?= escapeText($user["created_at"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </section>

        <section class="card" id="hospitals">
            <h2>Registered Hospitals (<?= count($hospitals) ?>)</h2>

            <?php if (!$hospitals): ?>
                <div class="empty">No hospital accounts available.</div>
            <?php else: ?>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach (["Hospital ID", "Hospital Name", "Representative", "Email", "District", "Phone"] as $heading): ?>
                                    <th><?= escapeText($heading) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($hospitals as $hospital): ?>
                                <tr>
                                    <td class="identifier"><?= escapeText(formatId("HOS-", $hospital["hospital_id"])) ?></td>
                                    <td><?= escapeText($hospital["hospital_name"]) ?></td>
                                    <td><?= escapeText($hospital["name"]) ?></td>
                                    <td><?= escapeText($hospital["email"]) ?></td>
                                    <td><?= escapeText($hospital["district"]) ?></td>
                                    <td><?= escapeText($hospital["phone"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </section>

        <section class="card" id="requests">
            <h2>Blood Requests (<?= count($requests) ?>)</h2>

            <?php if (!$requests): ?>
                <div class="empty">No blood requests available.</div>
            <?php else: ?>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach (["Request ID", "Patient", "Hospital", "Blood Group", "Required Bags", "Recorded Bags", "Request Date", "Status"] as $heading): ?>
                                    <th><?= escapeText($heading) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td class="identifier"><?= escapeText(formatId("REQ-", $request["request_id"])) ?></td>
                                    <td><?= escapeText($request["patient_name"]) ?></td>
                                    <td><?= escapeText($request["hospital_name"]) ?></td>
                                    <td><?= escapeText($request["blood_group"]) ?></td>
                                    <td><?= (int) $request["quantity_bags"] ?></td>
                                    <td><?= (int) $request["recorded_bags"] ?></td>
                                    <td><?= escapeText($request["request_date"]) ?></td>
                                    <td>
                                        <span class="status <?= escapeText(strtolower($request["status"])) ?>">
                                            <?= escapeText($request["status"]) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </section>

        <section class="card" id="donations">
            <h2>Donation Records (<?= count($donations) ?>)</h2>

            <?php if (!$donations): ?>
                <div class="empty">No donations recorded yet.</div>
            <?php else: ?>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach (["Donation ID", "Donor ID", "Donor Name", "Request ID", "Hospital", "Blood Group", "Donation Date"] as $heading): ?>
                                    <th><?= escapeText($heading) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($donations as $donation): ?>
                                <tr>
                                    <td class="identifier"><?= escapeText(formatId("DNT-", $donation["donation_id"])) ?></td>
                                    <td><?= escapeText(formatId("DNR-", $donation["donor_id"])) ?></td>
                                    <td><?= escapeText($donation["donor_name"]) ?></td>
                                    <td><?= escapeText(formatId("REQ-", $donation["request_id"])) ?></td>
                                    <td><?= escapeText($donation["hospital_name"] ?? "Not recorded") ?></td>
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
