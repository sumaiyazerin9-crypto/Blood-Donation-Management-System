<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . "/config/db.php";

function escapeText($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

if (
    !isset($_SESSION["user_id"], $_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["donor", "patient"], true)
) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$role = (string) $_SESSION["role"];

$pageTitle = $role === "donor"
    ? "Donor Dashboard"
    : "Patient Dashboard";

$bloodGroups = [
    "A+", "A-", "B+", "B-",
    "AB+", "AB-", "O+", "O-"
];

$profile = false;
$recentRequests = [];
$error = "";
$success = "";

if (empty($_SESSION["logout_csrf"])) {
    $_SESSION["logout_csrf"] = bin2hex(random_bytes(32));
}

if (
    $role === "donor" &&
    empty($_SESSION["availability_csrf"])
) {
    $_SESSION["availability_csrf"] =
        bin2hex(random_bytes(32));
}

if (
    $role === "patient" &&
    empty($_SESSION["blood_group_csrf"])
) {
    $_SESSION["blood_group_csrf"] =
        bin2hex(random_bytes(32));
}

if (
    $role === "donor" &&
    !empty($_SESSION["availability_updated"])
) {
    $success = "Your availability has been updated successfully.";
}

unset($_SESSION["availability_updated"]);

if (
    $role === "patient" &&
    !empty($_SESSION["blood_group_updated"])
) {
    $success = "Your blood group has been updated successfully.";
}

unset($_SESSION["blood_group_updated"]);

try {
    $pdo = getDatabaseConnection();

    if ($role === "donor") {

        $statement = $pdo->prepare(
            "SELECT
                u.user_id,
                d.donor_id,
                u.name,
                u.email,
                d.age,
                d.blood_group,
                d.district,
                d.phone,
                d.availability
             FROM users AS u
             INNER JOIN donors AS d
                ON u.user_id = d.user_id
             WHERE u.user_id = ?
               AND u.role = 'donor'
             LIMIT 1"
        );

    } else {

        $statement = $pdo->prepare(
            "SELECT
                u.user_id,
                p.patient_id,
                u.name,
                u.email,
                p.age,
                p.blood_group,
                p.district,
                p.phone
             FROM users AS u
             INNER JOIN patients AS p
                ON u.user_id = p.user_id
             WHERE u.user_id = ?
               AND u.role = 'patient'
             LIMIT 1"
        );
    }

    $statement->execute([$userId]);
    $profile = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {

        $error = "Your profile could not be found.";

    } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {

        $submittedToken =
            (string) ($_POST["csrf_token"] ?? "");

        if ($role === "donor") {

            $expectedToken =
                (string) $_SESSION["availability_csrf"];

            $availability =
                (string) ($_POST["availability"] ?? "");

            if (!hash_equals($expectedToken, $submittedToken)) {

                $error = "Invalid request. Refresh the page and try again.";

            } elseif (!in_array($availability, ["0", "1"], true)) {

                $error = "Please select a valid availability status.";

            } else {

                $update = $pdo->prepare(
                    "UPDATE donors
                     SET availability = ?
                     WHERE user_id = ?"
                );

                $update->execute([
                    (int) $availability,
                    $userId
                ]);

                $_SESSION["availability_csrf"] =
                    bin2hex(random_bytes(32));

                $_SESSION["availability_updated"] = true;

                header("Location: dashboard.php", true, 303);
                exit;
            }

        } else {

            $expectedToken =
                (string) $_SESSION["blood_group_csrf"];

            $bloodGroup = trim(
                (string) ($_POST["blood_group"] ?? "")
            );

            if (!hash_equals($expectedToken, $submittedToken)) {

                $error = "Invalid request. Refresh the page and try again.";

            } elseif (!in_array($bloodGroup, $bloodGroups, true)) {

                $error = "Please select a valid blood group.";

            } else {

                $update = $pdo->prepare(
                    "UPDATE patients
                     SET blood_group = ?
                     WHERE user_id = ?"
                );

                $update->execute([
                    $bloodGroup,
                    $userId
                ]);

                $_SESSION["blood_group_csrf"] =
                    bin2hex(random_bytes(32));

                $_SESSION["blood_group_updated"] = true;

                header("Location: dashboard.php", true, 303);
                exit;
            }
        }
    }

    if ($role === "patient" && $profile) {

        $requestStatement = $pdo->prepare(
            "SELECT
                br.request_id,
                br.blood_group,
                br.quantity_bags,
                br.status,
                br.request_date,
                h.hospital_name,
                h.district AS hospital_district
             FROM blood_requests AS br
             INNER JOIN hospitals AS h
                ON br.hospital_id = h.hospital_id
             WHERE br.patient_id = ?
             ORDER BY br.request_date DESC, br.request_id DESC
             LIMIT 5"
        );

        $requestStatement->execute([
            (int) $profile["patient_id"]
        ]);

        $recentRequests = $requestStatement->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $exception) {

    error_log($exception->getMessage());

    $error = "Unable to load or update your profile. Please try again.";
}

$fields = [];

if ($profile) {

    $formattedUserId = "USR-" . str_pad(
        (string) (int) $profile["user_id"],
        4,
        "0",
        STR_PAD_LEFT
    );

    if ($role === "donor") {

        $formattedDonorId = "DNR-" . str_pad(
            (string) (int) $profile["donor_id"],
            4,
            "0",
            STR_PAD_LEFT
        );

        $fields = [
            "User ID" => $formattedUserId,
            "Donor ID" => $formattedDonorId,
            "Full Name" => $profile["name"],
            "Email Address" => $profile["email"],
            "Age" => $profile["age"],
            "District" => $profile["district"],
            "Phone Number" => $profile["phone"],
            "Blood Group" => $profile["blood_group"],
            "Availability" => (int) $profile["availability"] === 1
                ? "Available"
                : "Unavailable"
        ];

    } else {

        $formattedPatientId = "PAT-" . str_pad(
            (string) (int) $profile["patient_id"],
            4,
            "0",
            STR_PAD_LEFT
        );

        $fields = [
            "User ID" => $formattedUserId,
            "Patient ID" => $formattedPatientId,
            "Full Name" => $profile["name"],
            "Email Address" => $profile["email"],
            "Age" => $profile["age"],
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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= escapeText($pageTitle) ?> | Blood Donation
    </title>

    <style>
        :root {
            --red: #8c2634;
            --dark-red: #6f1b29;
            --ink: #262626;
            --gray: #686868;
            --cream: #f7f5f1;
            --border: #e4ded6;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--cream);
            color: var(--ink);
            font-family: Arial, Helvetica, sans-serif;
        }

        .container {
            width: min(1050px, 90%);
            margin: auto;
        }

        header {
            background: white;
            border-bottom: 1px solid var(--border);
            padding: 22px 0;
        }

        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .logo {
            font-family: Georgia, serif;
            font-size: 23px;
            font-weight: bold;
            color: var(--red);
            text-decoration: none;
        }

        button,
        .action-button {
            background: var(--red);
            color: white;
            border: none;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        button {
            padding: 12px 23px;
        }

        button:hover,
        .action-button:hover {
            background: var(--dark-red);
        }

        button:focus-visible,
        .action-button:focus-visible {
            outline: 2px solid var(--red);
            outline-offset: 3px;
        }

        main {
            padding: 65px 0 90px;
            min-height: 75vh;
        }

        .label {
            color: var(--red);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: bold;
        }

        h1 {
            font-family: Georgia, serif;
            font-size: clamp(35px, 5vw, 52px);
            font-weight: normal;
            margin: 15px 0;
        }

        .intro {
            color: var(--gray);
            font-size: 15px;
            line-height: 1.8;
            margin-bottom: 38px;
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            padding: 36px;
            margin-bottom: 25px;
        }

        .card h2 {
            font-family: Georgia, serif;
            font-weight: normal;
            font-size: 26px;
            margin: 0 0 25px;
        }

        .details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 26px;
        }

        .detail {
            border-bottom: 1px solid var(--border);
            padding-bottom: 15px;
        }

        .detail-label {
            display: block;
            font-size: 12px;
            color: var(--gray);
            margin-bottom: 9px;
        }

        .detail-value {
            font-size: 15px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .form-description,
        .service-description {
            color: var(--gray);
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 25px;
        }

        .profile-form {
            max-width: 430px;
        }

        .profile-form label {
            display: block;
            margin-bottom: 10px;
            font-size: 13px;
            font-weight: bold;
        }

        .profile-form select {
            width: 100%;
            padding: 14px;
            margin-bottom: 20px;
            border: 1px solid #d6d3ce;
            border-radius: 3px;
            font-size: 14px;
            font-family: inherit;
            background: white;
            color: var(--ink);
        }

        .profile-form select:focus {
            border-color: var(--red);
            outline: 1px solid var(--red);
        }

        .profile-form button {
            padding: 15px 28px;
        }

        .action-button {
            display: inline-block;
            padding: 15px 27px;
            text-decoration: none;
        }

        .alert {
            padding: 17px 20px;
            margin-bottom: 25px;
            font-size: 14px;
            line-height: 1.7;
        }

        .alert-success {
            background: #eaf7ee;
            border: 1px solid #b5d9bf;
            color: #225b34;
        }

        .alert-error {
            background: #fff0f1;
            border: 1px solid #eac5cc;
            color: var(--red);
        }

        .request-table-wrap {
            width: 100%;
            overflow-x: auto;
            margin-bottom: 22px;
        }

        .request-table {
            width: 100%;
            min-width: 690px;
            border-collapse: collapse;
        }

        .request-table th,
        .request-table td {
            padding: 15px 13px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            font-size: 13px;
            white-space: nowrap;
        }

        .request-table th {
            background: #faf9f7;
            color: var(--gray);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        .request-table tbody tr:last-child td {
            border-bottom: none;
        }

        .request-id {
            color: var(--red);
            font-weight: bold;
        }

        .request-hospital {
            font-weight: bold;
        }

        .hospital-district {
            display: block;
            margin-top: 5px;
            color: var(--gray);
            font-size: 11px;
        }

        .request-status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }

        .status-pending {
            background: #fff4df;
            color: #875b0b;
        }

        .status-approved {
            background: #eaf2ff;
            color: #24549a;
        }

        .status-rejected {
            background: #fff0f1;
            color: #8c2634;
        }

        .status-fulfilled {
            background: #eaf7ee;
            color: #225b34;
        }

        .status-cancelled {
            background: #eeeeee;
            color: #555555;
        }

        .empty-requests {
            padding: 22px;
            background: #faf9f7;
            border: 1px solid var(--border);
            color: var(--gray);
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 22px;
        }

        .note {
            margin-top: 25px;
            padding: 20px;
            border-left: 3px solid var(--red);
            background: white;
            font-size: 13px;
            line-height: 1.8;
            color: var(--gray);
        }

        .request-links {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .secondary-link {
            display: inline-block;
            padding: 15px 22px;
            border: 1px solid var(--border);
            background: white;
            color: var(--ink);
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
        }

        .secondary-link:hover {
            border-color: var(--red);
            color: var(--red);
        }

        footer {
            border-top: 1px solid var(--border);
            text-align: center;
            padding: 25px;
            color: var(--gray);
            font-size: 12px;
        }

        @media (max-width: 650px) {

            .details {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 25px;
            }

            main {
                padding: 45px 0;
            }

            .nav {
                flex-wrap: wrap;
            }

            .action-button,
            .secondary-link {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="container nav">

        <a href="index.php" class="logo">
            Blood Donation.
        </a>

        <form method="POST" action="logout.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeText($_SESSION['logout_csrf']) ?>"
            >

            <button type="submit">
                Logout
            </button>

        </form>
    </div>
</header>

<main>
    <div class="container">

        <div class="label">
            My Account
        </div>

        <h1>
            <?= escapeText($pageTitle) ?>
        </h1>

        <p class="intro">
            Welcome,
            <strong>
                <?= escapeText(
                    $profile["name"] ??
                    $_SESSION["display_name"] ??
                    "User"
                ) ?>
            </strong>.
            Your registered information is displayed below.
        </p>

        <?php if ($success !== ""): ?>

            <div class="alert alert-success" role="status">
                <?= escapeText($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="alert alert-error" role="alert">
                <?= escapeText($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($profile): ?>

            <section class="card">

                <h2>My Profile</h2>

                <div class="details">

                    <?php foreach ($fields as $fieldName => $value): ?>

                        <div class="detail">

                            <span class="detail-label">
                                <?= escapeText($fieldName) ?>
                            </span>

                            <span class="detail-value">
                                <?= escapeText($value) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

            <?php if ($role === "donor"): ?>

                <section class="card">

                    <h2>Update My Availability</h2>

                    <p class="form-description">
                        Let the system know whether you are
                        currently available to be contacted
                        about potential blood donation requests.
                    </p>

                    <form
                        method="POST"
                        action="dashboard.php"
                        class="profile-form"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escapeText(
                                $_SESSION['availability_csrf']
                            ) ?>"
                        >

                        <label for="availability">
                            Availability Status
                        </label>

                        <select
                            id="availability"
                            name="availability"
                            required
                        >

                            <option
                                value="1"
                                <?= (int) $profile["availability"] === 1
                                    ? "selected" : "" ?>
                            >
                                Available
                            </option>

                            <option
                                value="0"
                                <?= (int) $profile["availability"] === 0
                                    ? "selected" : "" ?>
                            >
                                Unavailable
                            </option>

                        </select>

                        <button type="submit">
                            Save Availability
                        </button>

                    </form>

                    <div class="note">
                        Availability indicates willingness to
                        be contacted. It does not confirm
                        medical eligibility to donate blood.
                    </div>

                </section>

            <?php else: ?>

                <section class="card">

                    <h2>My Blood Group</h2>

                    <p class="form-description">
                        Save your blood group if it has
                        been confirmed.
                    </p>

                    <form
                        method="POST"
                        action="dashboard.php"
                        class="profile-form"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escapeText(
                                $_SESSION['blood_group_csrf']
                            ) ?>"
                        >

                        <label for="patient_blood_group">
                            Blood Group
                        </label>

                        <select
                            id="patient_blood_group"
                            name="blood_group"
                            required
                        >

                            <option value="">
                                Select Blood Group
                            </option>

                            <?php foreach ($bloodGroups as $group): ?>

                                <option
                                    value="<?= escapeText($group) ?>"
                                    <?= ($profile["blood_group"] ?? "") === $group
                                        ? "selected" : "" ?>
                                >
                                    <?= escapeText($group) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <button type="submit">
                            Save Blood Group
                        </button>

                    </form>

                </section>

                <section class="card">

                    <h2>My Blood Requests</h2>

                    <p class="service-description">
                        View the latest five blood requests submitted
                        through your account and check their current status.
                    </p>

                    <?php if (!empty($recentRequests)): ?>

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
                                        $requestId = "REQ-" . str_pad(
                                            (string) (int) $request["request_id"],
                                            4,
                                            "0",
                                            STR_PAD_LEFT
                                        );

                                        $status = (string) $request["status"];
                                        $statusClass = $statusClasses[$status] ?? "pending";

                                        $requestDate = "Not recorded";

                                        if (!empty($request["request_date"])) {
                                            $timestamp = strtotime(
                                                (string) $request["request_date"]
                                            );

                                            if ($timestamp !== false) {
                                                $requestDate = date(
                                                    "d M Y, h:i A",
                                                    $timestamp
                                                );
                                            }
                                        }
                                        ?>

                                        <tr>
                                            <td class="request-id">
                                                <?= escapeText($requestId) ?>
                                            </td>

                                            <td>
                                                <span class="request-hospital">
                                                    <?= escapeText($request["hospital_name"]) ?>
                                                </span>
                                                <span class="hospital-district">
                                                    <?= escapeText($request["hospital_district"]) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= escapeText($request["blood_group"]) ?>
                                            </td>

                                            <td>
                                                <?= escapeText($request["quantity_bags"]) ?>
                                                <?= (int) $request["quantity_bags"] === 1
                                                    ? "bag"
                                                    : "bags" ?>
                                            </td>

                                            <td>
                                                <?= escapeText($requestDate) ?>
                                            </td>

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

                        <a
                            href="my-requests.php"
                            class="secondary-link"
                        >
                            View All Requests
                        </a>

                        <a
                            href="create-request.php"
                            class="action-button"
                        >
                            Submit Blood Request
                        </a>

                    </div>

                </section>

                <section class="card">

                    <h2>Find Available Donors</h2>

                    <p class="service-description">
                        Search registered donors by blood group
                        and district. Only donors marked as
                        available appear in the results.
                    </p>

                    <a
                        href="search-donors.php"
                        class="action-button"
                    >
                        Search Available Donors &rarr;
                    </a>

                </section>

                <div class="note">
                    Your profile blood group is separate
                    from the blood group you select when
                    submitting a request for yourself
                    or someone else.
                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>
</main>

<footer>
    Online Blood Donation Management System
</footer>

</body>
</html>
