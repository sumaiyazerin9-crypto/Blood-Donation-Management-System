<?php
session_start();

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/functions.php";

$routes = [
    "donor" => "dashboard.php",
    "patient" => "dashboard.php",
    "hospital" => "hospital-dashboard.php",
    "admin" => "admin-dashboard.php"
];

// Redirect authenticated users.
if (isset($_SESSION["user_id"], $_SESSION["role"])) {
    if (isset($routes[$_SESSION["role"]])) {
        header("Location: " . $routes[$_SESSION["role"]]);
        exit;
    }
}

$_SESSION["login_csrf"] ??= bin2hex(random_bytes(32));

$error = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim((string) ($_POST["email"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");
    $token = (string) ($_POST["csrf_token"] ?? "");

    if (!hash_equals($_SESSION["login_csrf"], $token)) {
        $error = "Session expired. Refresh and try again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
        $error = "Enter a valid email and password.";
    } else {
        try {
            $pdo = getDatabaseConnection();

            $stmt = $pdo->prepare(
                "SELECT u.user_id, u.name, u.password_hash, u.role,
                        h.hospital_id, h.hospital_name
                 FROM users u
                 LEFT JOIN hospitals h ON u.user_id = h.user_id
                 WHERE u.email = ? LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $user &&
                password_verify($password, $user["password_hash"]) &&
                isset($routes[$user["role"]]) &&
                ($user["role"] !== "hospital" || !empty($user["hospital_id"]))
            ) {
                session_regenerate_id(true);

                $_SESSION = [
                    "user_id" => (int) $user["user_id"],
                    "role" => $user["role"],
                    "display_name" => $user["name"],
                    "logout_csrf" => bin2hex(random_bytes(32))
                ];

                if ($user["role"] === "hospital") {
                    $_SESSION["hospital_id"] = (int) $user["hospital_id"];
                    $_SESSION["hospital_name"] = $user["hospital_name"];
                }

                header("Location: " . $routes[$user["role"]], true, 303);
                exit;
            }

            $error = "Incorrect email or password.";

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = "Unable to sign in right now. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Blood Donation</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<header>
    <div class="container nav">
        <a href="index.php" class="logo">Blood Donation.</a>
        <a href="index.php" class="back">&larr; Back to Home</a>
    </div>
</header>

<main>
    <div class="container">
        <div class="login-layout">

            <div class="heading">
                <div class="label">Welcome Back</div>
                <h1>Sign In</h1>
                <p>Access your account using your registered email and password.</p>
            </div>

            <div class="login-card">

                <?php if ($error !== ""): ?>
                    <div class="alert alert-error" role="alert">
                        <?= escapeText($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (($_GET["logged_out"] ?? "") === "1"): ?>
                    <div class="alert alert-success" role="status">
                        You have successfully logged out.
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <input type="hidden" name="csrf_token"
                           value="<?= escapeText($_SESSION["login_csrf"]) ?>">

                    <div class="field">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required
                               autocomplete="email" placeholder="name@example.com"
                               value="<?= escapeText($email) ?>">
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password"
                               required autocomplete="current-password"
                               placeholder="Enter your password">
                    </div>

                    <button type="submit">Sign In</button>
                </form>

                <div class="register-links">
                    <p>Don't have an account?</p>
                    <a href="register-donor.php">Register as Donor</a>
                    <a href="register-patient.php">Register as Patient</a>
                </div>

            </div>
        </div>
    </div>
</main>

<footer>
    Online Blood Donation Management System
</footer>

</body>
</html>
