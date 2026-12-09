<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/functions.php";

$_SESSION["csrf_token"] ??= bin2hex(random_bytes(32));

$bloodGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];
$values = array_fill_keys(["name", "email", "age", "blood_group", "district", "phone"], "");
$errors = [];

$success = !empty($_SESSION["patient_registered"]);
unset($_SESSION["patient_registered"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($values as $field => $default) {
        $values[$field] = trim((string) ($_POST[$field] ?? ""));
    }

    $password = (string) ($_POST["password"] ?? "");
    $confirm = (string) ($_POST["confirm_password"] ?? "");

    // Validate registration information.
    if (!hash_equals($_SESSION["csrf_token"], (string) ($_POST["csrf_token"] ?? ""))) {
        $errors[] = "Invalid form session. Please refresh.";
    }

    if (strlen($values["name"]) < 2 || strlen($values["name"]) > 100) {
        $errors[] = "Enter a name of 2 to 100 characters.";
    }

    if (!filter_var($values["email"], FILTER_VALIDATE_EMAIL) || strlen($values["email"]) > 150) {
        $errors[] = "Enter a valid email address.";
    }

    $age = filter_var($values["age"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 0, "max_range" => 120]
    ]);

    if ($age === false) {
        $errors[] = "Enter an age between 0 and 120.";
    }

    if ($values["blood_group"] !== "" && !in_array($values["blood_group"], $bloodGroups, true)) {
        $errors[] = "Please select a valid blood group.";
    }

    if (strlen($values["district"]) < 2 || strlen($values["district"]) > 100) {
        $errors[] = "Enter a valid district.";
    }

    if (!preg_match("/^\+?[0-9]{10,15}$/", $values["phone"])) {
        $errors[] = "Enter a valid phone number (10-15 digits).";
    }

    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = "Password must contain between 8 and 72 bytes.";
    }

    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    // Create the user account and patient profile.
    if (empty($errors)) {
        $pdo = null;

        try {
            $pdo = getDatabaseConnection();
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, role)
                 VALUES (?, ?, ?, 'patient')"
            );

            $stmt->execute([
                $values["name"],
                $values["email"],
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $userId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "INSERT INTO patients
                 (user_id, age, blood_group, district, phone)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $userId,
                $age,
                $values["blood_group"] !== "" ? $values["blood_group"] : null,
                $values["district"],
                $values["phone"]
            ]);

            $pdo->commit();

            $_SESSION["patient_registered"] = true;
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            header("Location: register-patient.php", true, 303);
            exit;

        } catch (PDOException $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $errors[] = $e->getCode() === "23000"
                ? "Registration could not be completed. The email may already be registered."
                : "Registration failed. Please try again.";
        }
    }
}

$pageTitle = "Patient Registration";
$stylesheet = "assets/css/register.css";

require __DIR__ . "/includes/header.php";
?>

<main>
<div class="container">

    <div class="intro">
        <div class="label">Patient Registration</div>
        <h1>Create a Patient Account</h1>
        <p>Create your account to access blood request services. Manage your information and stay informed about your blood requests in one place.</p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success" role="status">
            <strong>Registration Successful</strong>
            <div>Your patient account has been created successfully. You can now sign in using your registered email address and password.</div>
            <a href="login.php">Sign In &rarr;</a>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
            <strong>Please correct these errors:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= escapeText($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="form-box">
        <h2>Your Information</h2>

        <form method="POST" action="register-patient.php">

            <input type="hidden" name="csrf_token"
                   value="<?= escapeText($_SESSION["csrf_token"]) ?>">

            <div class="form-grid">

                <div class="field full">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" required
                           maxlength="100" autocomplete="name"
                           placeholder="Enter your full name"
                           value="<?= escapeText($values["name"]) ?>">
                </div>

                <div class="field">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required
                           maxlength="150" autocomplete="email"
                           placeholder="name@example.com"
                           value="<?= escapeText($values["email"]) ?>">
                </div>

                <div class="field">
                    <label for="age">Patient Age</label>
                    <input type="number" id="age" name="age" required
                           min="0" max="120" placeholder="Age in completed years"
                           value="<?= escapeText($values["age"]) ?>">
                </div>

                <div class="field">
                    <label for="blood_group">Patient Blood Group</label>
                    <select id="blood_group" name="blood_group">
                        <option value="">Select if known</option>
                        <?php foreach ($bloodGroups as $group): ?>
                            <option value="<?= escapeText($group) ?>"
                                <?= $values["blood_group"] === $group ? "selected" : "" ?>>
                                <?= escapeText($group) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-help">
                        Leave blank if your blood group has not been confirmed.
                    </span>
                </div>

                <div class="field">
                    <label for="district">District</label>
                    <input type="text" id="district" name="district" required
                           maxlength="100" placeholder="Example: Dhaka"
                           value="<?= escapeText($values["district"]) ?>">
                </div>

                <div class="field">
                    <label for="phone">Contact Number</label>
                    <input type="tel" id="phone" name="phone" required
                           maxlength="16" autocomplete="tel"
                           placeholder="Example: 01712345678"
                           value="<?= escapeText($values["phone"]) ?>">
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           required minlength="8" maxlength="72"
                           autocomplete="new-password"
                           placeholder="At least 8 characters">
                </div>

                <div class="field">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password"
                           name="confirm_password" required minlength="8"
                           maxlength="72" autocomplete="new-password"
                           placeholder="Repeat your password">
                </div>

            </div>

            <p class="note">
                Your information will be stored in our database.
                If the patient is a child, a parent or guardian should manage the account.
                Only provide a blood group if it is known and confirmed.
            </p>

            <button type="submit">Create Patient Account</button>

        </form>
    </div>

</div>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
