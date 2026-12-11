<?php

session_start();

require_once "db.php";


// --------------------------------------------------
// LOGIN CHECK
// --------------------------------------------------

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];


// --------------------------------------------------
// GET AI PREDICTION HISTORY
// --------------------------------------------------

$query = "
    SELECT
        ap.id,
        ap.pet_id,
        ap.predicted_breed,
        ap.confidence,
        ap.predicted_at,
        p.pet_name
    FROM ai_predictions ap
    INNER JOIN pets p
        ON ap.pet_id = p.id
    WHERE p.user_id = ?
    ORDER BY ap.predicted_at DESC
";

$stmt = $conn->prepare($query);

$stmt->bind_param(
    "i",
    $user_id
);

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>AI Prediction History</title>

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
            padding: 18px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .logo {
            color: #e8759a;
            font-size: 24px;
            font-weight: bold;
        }

        nav a {
            text-decoration: none;
            color: #3f4354;
            margin-left: 20px;
            font-weight: 600;
        }

        nav a:hover {
            color: #6ca9d8;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 40px auto;
        }

        .title-box {
            text-align: center;
            margin-bottom: 30px;
        }

        .title-box h1 {
            color: #e8759a;
            margin-bottom: 8px;
        }

        .title-box p {
            color: #666;
        }

        .history-container {
            background: white;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #e8f6ff;
            color: #3f4354;
            padding: 15px;
            text-align: left;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #fff7fa;
        }

        .breed {
            font-weight: bold;
            color: #e8759a;
        }

        .confidence {
            font-weight: bold;
            color: #6ca9d8;
        }

        .back-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 20px;
            background: #e8759a;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
        }

        .back-btn:hover {
            background: #6ca9d8;
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #777;
        }

        @media (max-width: 700px) {

            header {
                padding: 15px 20px;
                flex-direction: column;
                gap: 12px;
            }

            nav a {
                margin: 0 8px;
            }

            .container {
                width: 95%;
            }

            th,
            td {
                padding: 10px;
                font-size: 14px;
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

        <a href="services.php">
            Services
        </a>

        <a href="logout.php">
            Logout
        </a>

    </nav>

</header>


<div class="container">


    <div class="title-box">

        <h1>
            🤖 AI Prediction History
        </h1>

        <p>
            View previous AI breed recognition results for your pets.
        </p>

    </div>


    <div class="history-container">


        <?php if ($result->num_rows > 0): ?>


            <table>

                <thead>

                    <tr>

                        <th>
                            Pet
                        </th>

                        <th>
                            Predicted Breed
                        </th>

                        <th>
                            Confidence
                        </th>

                        <th>
                            Date & Time
                        </th>

                    </tr>

                </thead>


                <tbody>


                    <?php while ($row = $result->fetch_assoc()): ?>


                        <tr>

                            <td>
                                🐾
                                <?= htmlspecialchars($row["pet_name"]) ?>
                            </td>


                            <td class="breed">

                                <?= htmlspecialchars(
                                    ucwords(
                                        str_replace(
                                            "_",
                                            " ",
                                            $row["predicted_breed"]
                                        )
                                    )
                                ) ?>

                            </td>


                            <td class="confidence">

                                <?= htmlspecialchars(
                                    $row["confidence"]
                                ) ?>%

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $row["predicted_at"]
                                ) ?>

                            </td>

                        </tr>


                    <?php endwhile; ?>


                </tbody>

            </table>


        <?php else: ?>


            <div class="empty">

                <h2>
                    🐶 No AI predictions yet
                </h2>

                <p>
                    Recognize your pet's breed from the My Pets page
                    to create prediction history.
                </p>

            </div>


        <?php endif; ?>


    </div>


    <a href="pets.php" class="back-btn">
        ← Back to My Pets
    </a>


</div>


</body>

</html>