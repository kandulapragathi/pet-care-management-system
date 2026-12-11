<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];


/* ==============================
   BASIC STATISTICS
================================ */

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_predictions,
        COUNT(DISTINCT ap.pet_id) AS pets_analyzed,
        COALESCE(AVG(ap.confidence), 0) AS average_confidence
    FROM ai_predictions ap
    INNER JOIN pets p
        ON ap.pet_id = p.id
    WHERE p.user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$stats = $stmt->get_result()->fetch_assoc();

$total_predictions = (int)$stats["total_predictions"];
$pets_analyzed = (int)$stats["pets_analyzed"];
$average_confidence = round(
    (float)$stats["average_confidence"],
    2
);


/* ==============================
   MOST FREQUENTLY PREDICTED BREED
================================ */

$stmt = $conn->prepare("
    SELECT
        ap.predicted_breed,
        COUNT(*) AS prediction_count
    FROM ai_predictions ap
    INNER JOIN pets p
        ON ap.pet_id = p.id
    WHERE p.user_id = ?
    GROUP BY ap.predicted_breed
    ORDER BY prediction_count DESC, ap.predicted_breed ASC
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$top_breed_result = $stmt->get_result();

$top_breed = "No predictions yet";
$top_breed_count = 0;

if ($top_breed_result->num_rows > 0) {
    $row = $top_breed_result->fetch_assoc();

    $top_breed = $row["predicted_breed"];
    $top_breed_count = (int)$row["prediction_count"];
}


/* ==============================
   BREED CHART DATA
================================ */

$stmt = $conn->prepare("
    SELECT
        ap.predicted_breed,
        COUNT(*) AS prediction_count
    FROM ai_predictions ap
    INNER JOIN pets p
        ON ap.pet_id = p.id
    WHERE p.user_id = ?
    GROUP BY ap.predicted_breed
    ORDER BY prediction_count DESC
    LIMIT 10
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$breed_result = $stmt->get_result();

$breed_labels = [];
$breed_counts = [];

while ($row = $breed_result->fetch_assoc()) {

    $breed_labels[] = ucwords(
        str_replace(
            "_",
            " ",
            $row["predicted_breed"]
        )
    );

    $breed_counts[] = (int)$row["prediction_count"];
}


/* ==============================
   DAILY ACTIVITY DATA
================================ */

$stmt = $conn->prepare("
    SELECT
        DATE(ap.predicted_at) AS prediction_date,
        COUNT(*) AS prediction_count
    FROM ai_predictions ap
    INNER JOIN pets p
        ON ap.pet_id = p.id
    WHERE p.user_id = ?
    GROUP BY DATE(ap.predicted_at)
    ORDER BY prediction_date ASC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$activity_result = $stmt->get_result();

$activity_dates = [];
$activity_counts = [];

while ($row = $activity_result->fetch_assoc()) {

    $activity_dates[] = $row["prediction_date"];

    $activity_counts[] =
        (int)$row["prediction_count"];
}


/* ==============================
   FORMAT TOP BREED
================================ */

$formatted_top_breed = ucwords(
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

    <title>AI Analytics - Pet Care</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #fff7fa;
            color: #3f4354;
        }

        header {
            background: white;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            flex-wrap: wrap;
            gap: 15px;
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

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 40px auto;
        }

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

        .back-buttons {
            text-align: center;
            margin-bottom: 30px;
        }

        .btn {
            display: inline-block;
            padding: 11px 18px;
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
            transform: translateY(-2px);
        }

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
            border: 2px solid #f3d5e1;
            box-shadow:
                0 5px 15px rgba(0,0,0,0.06);
        }

        .stat-icon {
            font-size: 35px;
            margin-bottom: 10px;
        }

        .stat-card h3 {
            margin: 5px 0;
            color: #555;
            font-size: 16px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #e8759a;
        }

        .chart-grid {
            display: grid;
            grid-template-columns:
                repeat(2, 1fr);
            gap: 25px;
        }

        .chart-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            border: 2px solid #d9ecf8;
            box-shadow:
                0 5px 15px rgba(0,0,0,0.06);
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

        .info-box {
            background: #e8f6ff;
            border-radius: 15px;
            padding: 20px;
            margin-top: 30px;
            text-align: center;
            border: 1px solid #c7e5f5;
        }

        .info-box strong {
            color: #6ca9d8;
        }

        footer {
            margin-top: 50px;
            padding: 25px;
            text-align: center;
            background: #6ca9d8;
            color: white;
        }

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

            .chart-container {
                height: 300px;
            }
        }

    </style>

</head>

<body>


<header>

    <div class="logo">
        🐾 Pet Care
    </div>

    <nav>

        <a href="dashboard.php">
            Dashboard
        </a>

        <a href="pets.php">
            My Pets
        </a>

        <a href="ai_history.php">
            AI History
        </a>

        <a href="logout.php">
            Logout
        </a>

    </nav>

</header>


<div class="container">


    <div class="title">

        <h1>
            🤖 AI Prediction Analytics
        </h1>

        <p>
            Analyze your pet breed prediction history
        </p>

    </div>


    <div class="back-buttons">

        <a
            href="ai_history.php"
            class="btn"
        >
            🤖 AI Prediction History
        </a>

        <a
            href="pets.php"
            class="btn"
        >
            🐾 My Pets
        </a>

    </div>


    <!-- STATISTICS -->

    <div class="stats-grid">


        <div class="stat-card">

            <div class="stat-icon">
                🤖
            </div>

            <h3>
                Prediction Results Stored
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
                style="font-size:20px;"
            >
                <?= htmlspecialchars($formatted_top_breed) ?>
            </div>

        </div>


    </div>


    <!-- CHARTS -->

    <div class="chart-grid">


        <div class="chart-card">

            <h2>
                🐶 Top Predicted Breeds
            </h2>

            <div class="chart-container">

                <canvas id="breedChart"></canvas>

            </div>

        </div>


        <div class="chart-card">

            <h2>
                📅 Prediction Activity
            </h2>

            <div class="chart-container">

                <canvas id="activityChart"></canvas>

            </div>

        </div>


    </div>


    <div class="info-box">

        <strong>
            Note:
        </strong>

        The AI model stores the top 3 breed predictions
        for every recognition attempt.

        Therefore, the "Prediction Results Stored" value
        represents individual prediction results rather than
        the number of recognition attempts.

    </div>


</div>


<footer>

    🐾 AI-Powered Pet Care Service Platform

</footer>


<script>

    const breedLabels =
        <?= json_encode($breed_labels) ?>;

    const breedCounts =
        <?= json_encode($breed_counts) ?>;

    const activityDates =
        <?= json_encode($activity_dates) ?>;

    const activityCounts =
        <?= json_encode($activity_counts) ?>;


    /* =========================
       BREED CHART
    ========================= */

    new Chart(
        document.getElementById("breedChart"),
        {
            type: "bar",

            data: {
                labels: breedLabels,

                datasets: [
                    {
                        label: "Prediction Count",
                        data: breedCounts
                    }
                ]
            },

            options: {
                responsive: true,

                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: true
                    }
                },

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


    /* =========================
       ACTIVITY CHART
    ========================= */

    new Chart(
        document.getElementById("activityChart"),
        {
            type: "line",

            data: {
                labels: activityDates,

                datasets: [
                    {
                        label: "Prediction Results",
                        data: activityCounts,

                        tension: 0.3,

                        fill: false
                    }
                ]
            },

            options: {
                responsive: true,

                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: true
                    }
                },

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

</script>


</body>

</html>