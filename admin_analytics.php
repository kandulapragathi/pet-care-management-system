<?php
session_start();
include "db.php";

/* --------------------------------------------------
   ADMIN ACCESS
-------------------------------------------------- */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    echo "Access Denied";
    exit();
}

/* --------------------------------------------------
   AI PREDICTION STATISTICS
-------------------------------------------------- */

$total_predictions = 0;
$average_confidence = 0;
$unique_breeds = 0;
$today_predictions = 0;

/* Total predictions */
$result = $conn->query("SELECT COUNT(*) AS total FROM ai_predictions");

if ($result) {
    $row = $result->fetch_assoc();
    $total_predictions = (int)$row["total"];
}

/* Average confidence */
$result = $conn->query("SELECT AVG(confidence) AS avg_confidence FROM ai_predictions");

if ($result) {
    $row = $result->fetch_assoc();

    if ($row["avg_confidence"] !== null) {
        $average_confidence = round((float)$row["avg_confidence"], 2);
    }
}

/* Unique breeds */
$result = $conn->query("
    SELECT COUNT(DISTINCT predicted_breed) AS total
    FROM ai_predictions
    WHERE predicted_breed IS NOT NULL
    AND predicted_breed != ''
");

if ($result) {
    $row = $result->fetch_assoc();
    $unique_breeds = (int)$row["total"];
}

/* Today's predictions */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM ai_predictions
    WHERE DATE(predicted_at) = CURDATE()
");

if ($result) {
    $row = $result->fetch_assoc();
    $today_predictions = (int)$row["total"];
}

/* --------------------------------------------------
   MOST PREDICTED BREEDS
-------------------------------------------------- */

$breed_data = [];

$result = $conn->query("
    SELECT predicted_breed, COUNT(*) AS total
    FROM ai_predictions
    WHERE predicted_breed IS NOT NULL
    AND predicted_breed != ''
    GROUP BY predicted_breed
    ORDER BY total DESC
    LIMIT 10
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $breed_data[] = $row;
    }
}

/* --------------------------------------------------
   RECENT AI PREDICTIONS
-------------------------------------------------- */

$recent_predictions = [];

$result = $conn->query("
    SELECT 
        ai_predictions.id,
        ai_predictions.predicted_breed,
        ai_predictions.confidence,
        ai_predictions.predicted_at,
        pets.pet_name,
        users.name AS user_name
    FROM ai_predictions
    LEFT JOIN pets
        ON ai_predictions.pet_id = pets.id
    LEFT JOIN users
        ON pets.user_id = users.id
    ORDER BY ai_predictions.predicted_at DESC
    LIMIT 10
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_predictions[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>AI Analytics | Pet Care</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f8fbff;
    color: #263746;
}

/* --------------------------------------------------
   DASHBOARD
-------------------------------------------------- */

.dashboard {
    display: flex;
    min-height: 100vh;
}

/* --------------------------------------------------
   SIDEBAR
-------------------------------------------------- */

.sidebar {
    width: 255px;
    background: linear-gradient(180deg, #ffe3ee, #e4f5ff);
    border-right: 1px solid #e5eaf0;
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    padding: 25px 18px;
    overflow-y: auto;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 35px;
    padding: 0 8px;
}

.logo-icon {
    width: 55px;
    height: 55px;
    background: white;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.logo-text h2 {
    font-size: 18px;
    font-weight: 700;
}

.logo-text p {
    font-size: 11px;
    color: #6f7d89;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.menu a {
    text-decoration: none;
    color: #4d5b67;
    padding: 13px 14px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
    font-weight: 500;
    transition: 0.3s;
}

.menu a:hover {
    background: rgba(255,255,255,0.75);
    color: #263746;
}

.menu a.active {
    background: white;
    color: #263746;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.menu-icon {
    width: 30px;
    text-align: center;
    font-size: 18px;
}

/* --------------------------------------------------
   MAIN
-------------------------------------------------- */

.main {
    margin-left: 255px;
    width: calc(100% - 255px);
    padding: 28px 35px;
}

/* --------------------------------------------------
   TOPBAR
-------------------------------------------------- */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 28px;
}

.title h1 {
    font-size: 27px;
    font-weight: 700;
}

.title p {
    color: #7a8792;
    font-size: 13px;
    margin-top: 4px;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 12px;
}

.avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: #dff3ff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.admin-info strong {
    display: block;
    font-size: 13px;
}

.admin-info span {
    font-size: 11px;
    color: #7a8792;
}

/* --------------------------------------------------
   STATS
-------------------------------------------------- */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 17px;
    padding: 20px;
    box-shadow: 0 6px 20px rgba(55, 80, 100, 0.06);
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.stat-icon.pink {
    background: #ffe3ee;
}

.stat-icon.blue {
    background: #dff3ff;
}

.stat-card h3 {
    font-size: 22px;
    font-weight: 700;
}

.stat-card p {
    font-size: 11px;
    color: #7a8792;
    margin-top: 2px;
}

/* --------------------------------------------------
   CONTENT GRID
-------------------------------------------------- */

.content-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 22px;
    margin-bottom: 25px;
}

.card {
    background: white;
    border-radius: 17px;
    padding: 22px;
    box-shadow: 0 6px 20px rgba(55, 80, 100, 0.06);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.card-header h2 {
    font-size: 17px;
    font-weight: 600;
}

.card-header span {
    font-size: 11px;
    color: #7a8792;
}

/* --------------------------------------------------
   BREED ANALYTICS
-------------------------------------------------- */

.breed-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.breed-item {
    display: flex;
    align-items: center;
    gap: 12px;
}

.breed-name {
    width: 145px;
    font-size: 12px;
    font-weight: 500;
    word-break: break-word;
}

.progress {
    flex: 1;
    height: 9px;
    background: #edf2f6;
    border-radius: 10px;
    overflow: hidden;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #f5b8d0, #9edcff);
    border-radius: 10px;
}

.breed-count {
    width: 35px;
    text-align: right;
    font-size: 11px;
    color: #687783;
}

/* --------------------------------------------------
   AI INFORMATION
-------------------------------------------------- */

.info-box {
    background: linear-gradient(135deg, #fff0f6, #eaf8ff);
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 18px;
}

.info-box h3 {
    font-size: 15px;
    margin-bottom: 8px;
}

.info-box p {
    font-size: 12px;
    line-height: 1.7;
    color: #64727e;
}

.ai-items {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.ai-item {
    background: #f8fbff;
    border: 1px solid #edf1f5;
    border-radius: 12px;
    padding: 15px;
}

.ai-item strong {
    display: block;
    font-size: 12px;
    margin-bottom: 5px;
}

.ai-item span {
    font-size: 11px;
    color: #71808b;
}

/* --------------------------------------------------
   TABLE
-------------------------------------------------- */

.table-card {
    background: white;
    border-radius: 17px;
    padding: 22px;
    box-shadow: 0 6px 20px rgba(55, 80, 100, 0.06);
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

thead {
    background: #f8fbff;
}

th {
    text-align: left;
    padding: 13px;
    font-size: 11px;
    color: #65737f;
    font-weight: 600;
}

td {
    padding: 14px 13px;
    border-bottom: 1px solid #edf1f5;
    font-size: 12px;
}

tbody tr:hover {
    background: #fbfdff;
}

.badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #e8f7ff;
    font-size: 10px;
    color: #4c6d7d;
}

.confidence {
    font-weight: 600;
}

/* --------------------------------------------------
   EMPTY STATE
-------------------------------------------------- */

.empty {
    text-align: center;
    padding: 35px 15px;
    color: #84919c;
}

.empty-icon {
    font-size: 35px;
    margin-bottom: 10px;
}

.empty p {
    font-size: 12px;
}

/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 1200px) {

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 800px) {

    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
        width: calc(100% - 220px);
        padding: 25px 20px;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 650px) {

    .sidebar {
        position: relative;
        width: 100%;
        min-height: auto;
    }

    .dashboard {
        display: block;
    }

    .main {
        margin-left: 0;
        width: 100%;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .breed-name {
        width: 100px;
    }

    .ai-items {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<div class="dashboard">

<!-- ==================================================
     SIDEBAR
================================================== -->

<aside class="sidebar">

    <div class="logo">

        <div class="logo-icon">
            🐾
        </div>

        <div class="logo-text">
            <h2>Pet Care</h2>
            <p>Admin Panel</p>
        </div>

    </div>

    <div class="menu">

        <a href="/pet_care/admin.php">
            <div class="menu-icon">📊</div>
            <span>Dashboard</span>
        </a>

        <a href="/pet_care/admin_users.php">
            <div class="menu-icon">👥</div>
            <span>Manage Users</span>
        </a>

        <a href="/pet_care/admin_pets.php">
            <div class="menu-icon">🐾</div>
            <span>Manage Pets</span>
        </a>

        <a href="/pet_care/admin_appointments.php">
            <div class="menu-icon">📅</div>
            <span>Appointments</span>
        </a>

        <a href="/pet_care/admin_services.php">
            <div class="menu-icon">🩺</div>
            <span>Services</span>
        </a>

        <a href="/pet_care/admin_adoption.php">
            <div class="menu-icon">🏠</div>
            <span>Adoption Requests</span>
        </a>

        <a href="/pet_care/admin_analytics.php" class="active">
            <div class="menu-icon">🤖</div>
            <span>AI Analytics</span>
        </a>

        <a href="/pet_care/logout.php">
            <div class="menu-icon">🚪</div>
            <span>Logout</span>
        </a>

    </div>

</aside>


<!-- ==================================================
     MAIN
================================================== -->

<main class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div class="title">

            <h1>AI Analytics</h1>

            <p>AI-powered pet breed prediction insights</p>

        </div>

        <div class="admin-profile">

            <div class="avatar">
                👨‍💼
            </div>

            <div class="admin-info">

                <strong>
                    <?php echo htmlspecialchars($_SESSION["user_name"] ?? "Admin"); ?>
                </strong>

                <span>Administrator</span>

            </div>

        </div>

    </div>


    <!-- ==================================================
         STAT CARDS
    ================================================== -->

    <div class="stats">

        <div class="stat-card">

            <div class="stat-icon pink">
                🤖
            </div>

            <div>
                <h3><?php echo $total_predictions; ?></h3>
                <p>Total Predictions</p>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                🎯
            </div>

            <div>
                <h3><?php echo $average_confidence; ?>%</h3>
                <p>Average Confidence</p>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon pink">
                🐕
            </div>

            <div>
                <h3><?php echo $unique_breeds; ?></h3>
                <p>Breeds Recognized</p>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                📅
            </div>

            <div>
                <h3><?php echo $today_predictions; ?></h3>
                <p>Today's Predictions</p>
            </div>

        </div>

    </div>


    <!-- ==================================================
         ANALYTICS CONTENT
    ================================================== -->

    <div class="content-grid">


        <!-- MOST PREDICTED BREEDS -->

        <div class="card">

            <div class="card-header">

                <h2>Most Predicted Breeds</h2>

                <span>Top 10</span>

            </div>


            <?php if (count($breed_data) > 0): ?>

                <?php

                $max_count = 0;

                foreach ($breed_data as $breed) {

                    if ((int)$breed["total"] > $max_count) {
                        $max_count = (int)$breed["total"];
                    }

                }

                ?>

                <div class="breed-list">

                    <?php foreach ($breed_data as $breed): ?>

                        <?php

                        $count = (int)$breed["total"];

                        $percentage = $max_count > 0
                            ? ($count / $max_count) * 100
                            : 0;

                        ?>

                        <div class="breed-item">

                            <div class="breed-name">

                                <?php
                                echo htmlspecialchars($breed["predicted_breed"]);
                                ?>

                            </div>

                            <div class="progress">

                                <div
                                    class="progress-bar"
                                    style="width: <?php echo $percentage; ?>%;"
                                ></div>

                            </div>

                            <div class="breed-count">
                                <?php echo $count; ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty">

                    <div class="empty-icon">
                        🤖
                    </div>

                    <p>No AI predictions available yet.</p>

                </div>

            <?php endif; ?>

        </div>


        <!-- AI INFORMATION -->

        <div class="card">

            <div class="card-header">

                <h2>AI Prediction Overview</h2>

            </div>


            <div class="info-box">

                <h3>🐾 Breed Recognition System</h3>

                <p>
                    The AI system analyzes uploaded pet images and
                    predicts the most likely breed using the trained
                    machine learning model.
                </p>

            </div>


            <div class="ai-items">

                <div class="ai-item">

                    <strong>🤖 Model</strong>

                    <span>
                        MobileNetV2
                    </span>

                </div>


                <div class="ai-item">

                    <strong>🧠 Framework</strong>

                    <span>
                        TensorFlow / Keras
                    </span>

                </div>


                <div class="ai-item">

                    <strong>📷 Image Processing</strong>

                    <span>
                        OpenCV
                    </span>

                </div>


                <div class="ai-item">

                    <strong>📊 Prediction Data</strong>

                    <span>
                        MySQL Database
                    </span>

                </div>

            </div>

        </div>

    </div>


    <!-- ==================================================
         RECENT PREDICTIONS
    ================================================== -->

    <div class="table-card">

        <div class="card-header">

            <h2>Recent AI Predictions</h2>

            <span>Latest 10</span>

        </div>


        <div class="table-wrapper">

            <?php if (count($recent_predictions) > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>Pet</th>
                            <th>User</th>
                            <th>Predicted Breed</th>
                            <th>Confidence</th>
                            <th>Date</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($recent_predictions as $prediction): ?>

                            <tr>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $prediction["pet_name"] ?? "Unknown"
                                    );
                                    ?>
                                </td>


                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $prediction["user_name"] ?? "Unknown"
                                    );
                                    ?>
                                </td>


                                <td>

                                    <span class="badge">

                                        <?php
                                        echo htmlspecialchars(
                                            $prediction["predicted_breed"]
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="confidence">

                                        <?php
                                        echo number_format(
                                            (float)$prediction["confidence"],
                                            2
                                        );
                                        ?>%

                                    </span>

                                </td>


                                <td>

                                    <?php

                                    echo date(
                                        "d M Y, h:i A",
                                        strtotime(
                                            $prediction["predicted_at"]
                                        )
                                    );

                                    ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="empty">

                    <div class="empty-icon">
                        📊
                    </div>

                    <p>
                        No AI prediction records found.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</main>

</div>

</body>

</html>