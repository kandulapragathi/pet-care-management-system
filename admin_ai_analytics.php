<?php
session_start();
require_once "db.php";

/* ==============================
   ADMIN SECURITY
================================ */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION["user_role"] !== "admin") {
    echo "Access Denied";
    exit();
}


/* ==============================
   BASIC AI STATISTICS
================================ */

$stats_query = "
    SELECT
        COUNT(ap.id) AS total_predictions,
        COUNT(DISTINCT ap.pet_id) AS pets_analyzed,
        COALESCE(AVG(ap.confidence), 0) AS average_confidence
    FROM ai_predictions ap
";

$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

$total_predictions = (int)$stats["total_predictions"];

$pets_analyzed = (int)$stats["pets_analyzed"];

$average_confidence = round(
    (float)$stats["average_confidence"],
    2
);


/* ==============================
   MOST PREDICTED BREED
================================ */

$top_breed_query = "
    SELECT
        predicted_breed,
        COUNT(*) AS prediction_count
    FROM ai_predictions
    GROUP BY predicted_breed
    ORDER BY prediction_count DESC
    LIMIT 1
";

$top_breed_result =
    $conn->query($top_breed_query);

$top_breed = "No predictions yet";

$top_breed_count = 0;

if ($top_breed_result->num_rows > 0) {

    $row =
        $top_breed_result->fetch_assoc();

    $top_breed =
        $row["predicted_breed"];

    $top_breed_count =
        (int)$row["prediction_count"];
}


/* ==============================
   BREED DATA
================================ */

$breed_query = "
    SELECT
        predicted_breed,
        COUNT(*) AS prediction_count
    FROM ai_predictions
    GROUP BY predicted_breed
    ORDER BY prediction_count DESC
    LIMIT 10
";

$breed_result =
    $conn->query($breed_query);

$breed_labels = [];
$breed_counts = [];

while ($row = $breed_result->fetch_assoc()) {

    $breed_labels[] =
        ucwords(
            str_replace(
                "_",
                " ",
                $row["predicted_breed"]
            )
        );

    $breed_counts[] =
        (int)$row["prediction_count"];
}


/* ==============================
   DAILY ACTIVITY
================================ */

$activity_query = "
    SELECT
        DATE(predicted_at) AS prediction_date,
        COUNT(*) AS prediction_count
    FROM ai_predictions
    GROUP BY DATE(predicted_at)
    ORDER BY prediction_date ASC
";

$activity_result =
    $conn->query($activity_query);

$activity_dates = [];
$activity_counts = [];

while ($row = $activity_result->fetch_assoc()) {

    $activity_dates[] =
        $row["prediction_date"];

    $activity_counts[] =
        (int)$row["prediction_count"];
}


/* ==============================
   USER AI USAGE
================================ */

$user_query = "
    SELECT
        u.name,
        COUNT(ap.id) AS prediction_count
    FROM ai_predictions ap

    INNER JOIN pets p
        ON ap.pet_id = p.id

    INNER JOIN users u
        ON p.user_id = u.id

    GROUP BY u.id, u.name

    ORDER BY prediction_count DESC

    LIMIT 10
";

$user_result =
    $conn->query($user_query);

$user_labels = [];
$user_counts = [];

while ($row = $user_result->fetch_assoc()) {

    $user_labels[] =
        $row["name"];

    $user_counts[] =
        (int)$row["prediction_count"];
}


/* ==============================
   FORMAT BREED
================================ */

$formatted_top_breed =
    ucwords(
        str_replace(
            "_",
            " ",
            $top_breed
        )
    );

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Admin AI Analytics</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #fff7fa;

    color: #3f4354;
}


/* HEADER */

header {

    background: white;

    padding: 18px 7%;

    display: flex;

    justify-content:
        space-between;

    align-items: center;

    flex-wrap: wrap;

    gap: 15px;

    box-shadow:
        0 2px 10px
        rgba(0,0,0,0.08);
}

.logo {

    font-size: 25px;

    font-weight: bold;

    color: #e8759a;
}

nav a {

    text-decoration: none;

    color: #3f4354;

    margin-left: 18px;

    font-weight: bold;
}

nav a:hover {

    color: #6ca9d8;
}


/* CONTAINER */

.container {

    width: 90%;

    max-width: 1250px;

    margin: 40px auto;
}


/* TITLE */

.title {

    text-align: center;

    margin-bottom: 30px;
}

.title h1 {

    color: #e8759a;

    margin-bottom: 8px;
}

.title p {

    color: #666;
}


/* BUTTON */

.btn {

    display: inline-block;

    padding:
        11px 18px;

    margin: 5px;

    border-radius: 10px;

    text-decoration: none;

    color: white;

    background: #6ca9d8;

    font-weight: bold;

    transition: 0.3s;
}

.btn:hover {

    background: #e8759a;

    transform:
        translateY(-2px);
}


/* STATS */

.stats-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 20px;

    margin-bottom: 30px;
}

.stat-card {

    background: white;

    border-radius: 16px;

    padding: 25px;

    text-align: center;

    border:
        2px solid #f3d5e1;

    box-shadow:
        0 5px 15px
        rgba(0,0,0,0.06);
}

.stat-icon {

    font-size: 35px;

    margin-bottom: 10px;
}

.stat-card h3 {

    margin: 5px 0;

    color: #555;

    font-size: 15px;
}

.stat-value {

    font-size: 27px;

    font-weight: bold;

    color: #e8759a;
}


/* CHART GRID */

.chart-grid {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 25px;

    margin-bottom: 30px;
}

.chart-card {

    background: white;

    border-radius: 16px;

    padding: 25px;

    border:
        2px solid #d9ecf8;

    box-shadow:
        0 5px 15px
        rgba(0,0,0,0.06);
}

.chart-card h2 {

    margin-top: 0;

    color: #6ca9d8;

    text-align: center;
}

.chart-container {

    position: relative;

    height: 350px;
}


/* INFO */

.info-box {

    background: #e8f6ff;

    padding: 20px;

    border-radius: 15px;

    border:
        1px solid #c7e5f5;

    text-align: center;

    margin-bottom: 30px;
}


/* FOOTER */

footer {

    margin-top: 50px;

    padding: 25px;

    text-align: center;

    background: #6ca9d8;

    color: white;
}


/* RESPONSIVE */

@media (max-width: 900px) {

    .stats-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .chart-grid {

        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {

    header {

        justify-content: center;

        text-align: center;
    }

    nav a {

        margin: 5px;

        display: inline-block;
    }

    .stats-grid {

        grid-template-columns: 1fr;
    }

    .container {

        width: 94%;
    }
}

</style>

</head>


<body>


<header>

    <div class="logo">
        🐾 Pet Care Admin
    </div>

    <nav>

        <a href="admin.php">
            Admin Dashboard
        </a>

        <a href="admin_services.php">
            Services
        </a>

        <a href="admin_appointments.php">
            Appointments
        </a>

        <a href="logout.php">
            Logout
        </a>

    </nav>

</header>


<div class="container">


    <div class="title">

        <h1>
            🤖 AI Analytics Dashboard
        </h1>

        <p>
            Monitor AI breed recognition activity
            across the Pet Care platform
        </p>

    </div>


    <div style="text-align:center; margin-bottom:25px;">

        <a
            href="admin.php"
            class="btn"
        >
            ← Admin Dashboard
        </a>

    </div>


    <!-- STATISTICS -->

    <div class="stats-grid">


        <div class="stat-card">

            <div class="stat-icon">
                🤖
            </div>

            <h3>
                Total AI Predictions
            </h3>

            <div class="stat-value">

                <?= $total_predictions ?>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🐾
            </div>

            <h3>
                Pets Analyzed
            </h3>

            <div class="stat-value">

                <?= $pets_analyzed ?>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🎯
            </div>

            <h3>
                Average Confidence
            </h3>

            <div class="stat-value">

                <?= $average_confidence ?>%

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🏆
            </div>

            <h3>
                Most Predicted Breed
            </h3>

            <div
                class="stat-value"
                style="font-size:19px;"
            >

                <?= htmlspecialchars(
                    $formatted_top_breed
                ) ?>

            </div>

        </div>


    </div>


    <!-- CHARTS -->

    <div class="chart-grid">


        <!-- BREED -->

        <div class="chart-card">

            <h2>
                🐶 Top Predicted Breeds
            </h2>

            <div class="chart-container">

                <canvas
                    id="breedChart"
                ></canvas>

            </div>

        </div>


        <!-- ACTIVITY -->

        <div class="chart-card">

            <h2>
                📈 AI Prediction Activity
            </h2>

            <div class="chart-container">

                <canvas
                    id="activityChart"
                ></canvas>

            </div>

        </div>


        <!-- USERS -->

        <div class="chart-card">

            <h2>
                👥 AI Usage by Users
            </h2>

            <div class="chart-container">

                <canvas
                    id="userChart"
                ></canvas>

            </div>

        </div>


        <!-- SUMMARY -->

        <div class="chart-card">

            <h2>
                📋 AI System Summary
            </h2>

            <div
                style="
                    line-height:2;
                    padding:20px;
                "
            >

                <p>
                    🤖
                    <strong>
                        Total prediction results:
                    </strong>

                    <?= $total_predictions ?>
                </p>

                <p>
                    🐾
                    <strong>
                        Pets analyzed:
                    </strong>

                    <?= $pets_analyzed ?>
                </p>

                <p>
                    🎯
                    <strong>
                        Average confidence:
                    </strong>

                    <?= $average_confidence ?>%
                </p>

                <p>
                    🏆
                    <strong>
                        Most predicted breed:
                    </strong>

                    <?= htmlspecialchars(
                        $formatted_top_breed
                    ) ?>
                </p>

                <p>
                    🔢
                    <strong>
                        Predictions for top breed:
                    </strong>

                    <?= $top_breed_count ?>
                </p>

            </div>

        </div>


    </div>


    <div class="info-box">

        <strong>
            ℹ️ Important:
        </strong>

        The system stores the top 3 AI predictions
        from each breed-recognition attempt.

        Therefore, the total prediction count represents
        stored prediction results, not individual
        recognition attempts.

    </div>


</div>


<footer>

    🐾 AI-Powered Pet Care Service Platform

</footer>


<script>

/* =====================================
   DATA FROM PHP
===================================== */

const breedLabels =
    <?= json_encode($breed_labels) ?>;

const breedCounts =
    <?= json_encode($breed_counts) ?>;

const activityDates =
    <?= json_encode($activity_dates) ?>;

const activityCounts =
    <?= json_encode($activity_counts) ?>;

const userLabels =
    <?= json_encode($user_labels) ?>;

const userCounts =
    <?= json_encode($user_counts) ?>;


/* =====================================
   BREED CHART
===================================== */

new Chart(
    document.getElementById(
        "breedChart"
    ),
    {
        type: "bar",

        data: {

            labels: breedLabels,

            datasets: [
                {
                    label:
                        "Prediction Count",

                    data:
                        breedCounts
                }
            ]
        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    }
);


/* =====================================
   ACTIVITY CHART
===================================== */

new Chart(
    document.getElementById(
        "activityChart"
    ),
    {
        type: "line",

        data: {

            labels:
                activityDates,

            datasets: [
                {
                    label:
                        "AI Predictions",

                    data:
                        activityCounts,

                    tension: 0.3,

                    fill: false
                }
            ]
        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    }
);


/* =====================================
   USER USAGE CHART
===================================== */

new Chart(
    document.getElementById(
        "userChart"
    ),
    {
        type: "bar",

        data: {

            labels:
                userLabels,

            datasets: [
                {
                    label:
                        "AI Prediction Results",

                    data:
                        userCounts
                }
            ]
        },

        options: {

            indexAxis: "y",

            responsive: true,

            maintainAspectRatio: false,

            scales: {

                x: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    }
);

</script>


</body>

</html>