<?php
require_once __DIR__ . "/functions.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeText($pageTitle ?? "Blood Donation") ?> | Blood Donation</title>
    <link rel="stylesheet" href="<?= escapeText($stylesheet ?? "assets/css/style.css") ?>">
</head>
<body>

<header>
    <div class="container nav">
        <a href="index.php" class="logo">Blood Donation.</a>

        <?php if (isset($_SESSION["user_id"], $_SESSION["logout_csrf"])): ?>
            <form method="POST" action="logout.php">
                <input type="hidden" name="csrf_token"
                       value="<?= escapeText($_SESSION["logout_csrf"]) ?>">
                <button type="submit" class="logout-button">Logout</button>
            </form>
        <?php else: ?>
            <a href="index.php" class="back">&larr; Back to Home</a>
        <?php endif; ?>
    </div>
</header>
