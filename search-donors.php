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
    exit("Access denied. This page is for patient accounts only.");
}

$bloodGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];
$districts = $donors = [];
$error = "";

$searchRequested = isset($_GET["search"]);
$bloodGroup = is_string($_GET["blood_group"] ?? null) ? trim($_GET["blood_group"]) : "";
$district = is_string($_GET["district"] ?? null) ? trim($_GET["district"]) : "";

try {
    $pdo = getDatabaseConnection();

    $districts = $pdo->query(
        "SELECT DISTINCT district FROM donors
         WHERE availability = 1 AND district IS NOT NULL
         AND district <> '' ORDER BY district"
    )->fetchAll(PDO::FETCH_COLUMN);

    if ($searchRequested) {
        if ($bloodGroup !== "" && !in_array($bloodGroup, $bloodGroups, true)) {
            $error = "Please select a valid blood group.";
        }

        if ($district !== "" && !in_array($district, $districts, true)) {
            $error = "Please select a valid district.";
        }

        if ($error === "") {
            $sql = "SELECT d.donor_id, d.blood_group, d.district, d.availability
                    FROM donors d
                    INNER JOIN users u ON d.user_id = u.user_id
                    WHERE u.role = 'donor' AND d.availability = 1";

            $params = [];

            if ($bloodGroup !== "") {
                $sql .= " AND d.blood_group = ?";
                $params[] = $bloodGroup;
            }

            if ($district !== "") {
                $sql .= " AND d.district = ?";
                $params[] = $district;
            }

            $sql .= " ORDER BY d.district ASC, d.donor_id ASC LIMIT 50";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $donors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = "Unable to search donors right now. Please try again.";
}

$patientName = $_SESSION["display_name"] ?? "Patient";

$filters = [
    ["blood_group", "Blood Group", "All Blood Groups", $bloodGroups, $bloodGroup],
    ["district", "District", "All Districts", $districts, $district]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Donors | Blood Donation</title>
    <link rel="stylesheet" href="assets/css/search.css">
</head>
<body>

<header>
    <div class="container nav">
        <a href="index.php" class="logo">Blood Donation.</a>
        <a href="dashboard.php" class="back">&larr; Back to Dashboard</a>
    </div>
</header>

<main>
<div class="container">

    <div class="label">Patient Services</div>
    <h1>Find Available Donors</h1>

    <p class="intro">
        Welcome, <strong><?= escapeText($patientName) ?></strong>.
        Search registered donors using their blood group and district.
        Only donors currently marked as available will appear in the results.
    </p>

    <?php if ($error !== ""): ?>
        <div class="alert" role="alert"><?= escapeText($error) ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>Search Donors</h2>

        <form method="GET" action="search-donors.php">
            <input type="hidden" name="search" value="1">

            <div class="search-grid">
                <?php foreach ($filters as [$name, $label, $placeholder, $options, $selected]): ?>
                    <div class="field">
                        <label for="<?= escapeText($name) ?>"><?= escapeText($label) ?></label>

                        <select id="<?= escapeText($name) ?>" name="<?= escapeText($name) ?>">
                            <option value=""><?= escapeText($placeholder) ?></option>

                            <?php foreach ($options as $option): ?>
                                <option value="<?= escapeText($option) ?>"
                                    <?= $selected === $option ? "selected" : "" ?>>
                                    <?= escapeText($option) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="submit">Search Available Donors</button>
        </form>
    </section>

    <?php if ($searchRequested && $error === ""): ?>
        <section class="card">

            <div class="results-heading">
                <h2>Search Results</h2>
                <span class="count"><?= count($donors) ?> result(s) shown</span>
            </div>

            <?php if (empty($donors)): ?>
                <div class="empty">
                    No available donors matched your selected filters.
                    Try another blood group or district.
                </div>
            <?php else: ?>

                <?php foreach ($donors as $donor): ?>
                    <div class="result">
                        <div>
                            <span class="result-label">Donor Reference</span>
                            <span class="result-value">#<?= escapeText($donor["donor_id"]) ?></span>
                        </div>

                        <div>
                            <span class="result-label">Blood Group</span>
                            <span class="result-value"><?= escapeText($donor["blood_group"]) ?></span>
                        </div>

                        <div>
                            <span class="result-label">District</span>
                            <span class="result-value"><?= escapeText($donor["district"]) ?></span>
                            <div class="status">Available</div>
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php endif; ?>
        </section>
    <?php endif; ?>

    <div class="note">
        Search results show registered donors who have marked themselves available.
        A matching blood group does not confirm medical suitability or donation eligibility.
        Donor contact and blood request coordination will be handled through the request and hospital features.
    </div>

</div>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
