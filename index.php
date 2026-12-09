<?php
require_once __DIR__ . "/config/db.php";

// Local database connection test.
$isLocal = in_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true);
$connected = false;
$tableCount = 0;

if ($isLocal) {
    try {
        $pdo = getDatabaseConnection();
        $tableCount = count($pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN));
        $connected = true;
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }
}

$modules = [
    ["01 / DONORS", "Become a Donor",
     "Create and manage your donor profile, update your availability, and keep track of your donation history.",
     "register-donor.php", "Register as a Donor"],

    ["02 / PATIENTS", "Find Blood Donors",
     "Submit a blood request, search for potentially compatible donors, and stay informed about your request status.",
     "register-patient.php", "Create a Patient Account"],

    ["03 / HOSPITALS", "Hospital Services",
     "Coordinate blood requests, access relevant donor information, and maintain records of confirmed donations.",
     "login.php", "Hospital Login"],

    ["04 / ADMINISTRATION", "System Administration",
     "Manage user information, monitor blood requests, and maintain organized donation records across the platform.",
     "login.php", "Admin Login"]
];

$steps = [
    ["STEP 01", "Join the Network",
     "Create an account and provide the information relevant to your role. Donors and patients can manage their own profiles."],

    ["STEP 02", "Find or Request Blood",
     "Search for potentially suitable donors or submit a blood request with the required details and hospital information."],

    ["STEP 03", "Coordinate and Track",
     "Follow request updates while authorized hospitals coordinate the process and maintain records of confirmed donations."]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Blood Donation Management System</title>
    <link rel="stylesheet" href="assets/css/home.css">
</head>
<body>

<header id="home">
    <div class="container navbar">
        <a href="#home" class="logo">Blood <span>Donation.</span></a>
        <nav aria-label="Main navigation">
            <a href="#home">Home</a>
            <a href="#about">About</a>
            <a href="#modules">Services</a>
            <a href="#how-it-works">How It Works</a>
            <a href="login.php" class="login-button">Login</a>
        </nav>
    </div>
</header>

<main>

    <!-- Homepage introduction -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <div class="hero-label">Connecting Donors. Supporting Lives.</div>
                <h1>Online Blood Donation <span>Management System.</span></h1>
                <p>Finding blood donors shouldn't be complicated. A centralized platform designed to connect donors, patients, and hospitals, making blood requests and donation coordination simpler.</p>
                <a href="#modules" class="hero-button">Explore Our Services</a>
            </div>
        </div>
    </section>

    <!-- About -->
    <section class="content-section about" id="about">
        <div class="container about-layout">
            <div>
                <div class="section-label">About Us</div>
                <h2 class="section-title">Making blood donation coordination simpler.</h2>
                <p class="section-description">
                    Finding suitable blood donors during an emergency can be challenging.
                    Our platform is designed to bring donor information, blood requests,
                    and hospital coordination together in one organized system.
                    <br><br>
                    Our aim is to make the process more accessible, efficient,
                    and straightforward for everyone involved.
                </p>
            </div>
            <div class="about-note">
                Bringing donors, patients, and hospitals closer through better communication and organized information.
            </div>
        </div>
    </section>

    <!-- Service modules -->
    <section class="content-section modules-section" id="modules">
        <div class="container">
            <div class="modules-heading">
                <div class="section-label">Our Services</div>
                <h2 class="section-title">How We Can Help</h2>
                <p class="section-description">
                    Different people have different needs when it comes to blood donation.
                    Our platform brings essential services together, with dedicated features
                    for donors, patients, hospitals, and administrators.
                </p>
            </div>

            <div class="modules-grid">
                <?php foreach ($modules as $module): ?>
                    <article class="module-card">
                        <span class="module-number"><?= $module[0] ?></span>
                        <h3><?= $module[1] ?></h3>
                        <p><?= $module[2] ?></p>
                        <a href="<?= $module[3] ?>" class="module-action"><?= $module[4] ?> &rarr;</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Workflow -->
    <section class="content-section" id="how-it-works">
        <div class="container">
            <div class="section-label">Simple Steps</div>
            <h2 class="section-title">How It Works</h2>
            <p class="section-description">
                From registering as a donor to coordinating a blood request,
                the platform is designed to keep every step clear and organized.
            </p>

            <div class="workflow-grid">
                <?php foreach ($steps as $step): ?>
                    <div class="workflow-item">
                        <span class="module-number"><?= $step[0] ?></span>
                        <h3><?= $step[1] ?></h3>
                        <p><?= $step[2] ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Local database status -->
    <?php if ($isLocal): ?>
        <section class="dev-status">
            <div class="container">
                <?php if ($connected): ?>
                    <p>Local Database: <span class="dev-success">Connected</span> | Tables Found: <?= $tableCount ?></p>
                <?php else: ?>
                    <p class="dev-error">Database connection failed. Check XAMPP and db.php.</p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

</main>

<footer>
    <div class="container footer-layout">
        <div>
            <strong>Online Blood Donation Management System</strong>
            <p>Connecting donors, patients, and hospitals.</p>
        </div>
        <div>
            <p>Making blood donation coordination simpler.</p>
        </div>
    </div>
</footer>

</body>
</html>
