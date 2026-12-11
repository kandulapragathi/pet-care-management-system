<?php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION["user_role"] === "admin") {
    header("Location: admin.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$user_name = $_SESSION["user_name"] ?? "User";

$pet_id = intval($_GET["id"] ?? 0);

if ($pet_id <= 0) {
    header("Location: pets.php");
    exit();
}

/* PET DETAILS */

$stmt = $conn->prepare(
    "SELECT * FROM pets WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $pet_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: pets.php");
    exit();
}

$pet = $result->fetch_assoc();

$stmt->close();

/* AI HISTORY */

$predictions = [];

$ai = $conn->prepare(
    "SELECT predicted_breed, confidence, predicted_at
     FROM ai_predictions
     WHERE pet_id = ?
     ORDER BY predicted_at DESC"
);

$ai->bind_param("i", $pet_id);
$ai->execute();

$ai_result = $ai->get_result();

while ($row = $ai_result->fetch_assoc()) {
    $predictions[] = $row;
}

$ai->close();

/* ANIMAL IMAGE */

$animal_images = [

    "dog" =>
    "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=1000&q=80",

    "cat" =>
    "https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=1000&q=80",

    "rabbit" =>
    "https://images.unsplash.com/photo-1585110396000-c9ffd4e4b308?auto=format&fit=crop&w=1000&q=80",

    "bird" =>
    "https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=1000&q=80",

    "parrot" =>
    "https://images.unsplash.com/photo-1544923408-75c5cef46f14?auto=format&fit=crop&w=1000&q=80",

    "hamster" =>
    "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=1000&q=80",

    "fish" =>
    "https://images.unsplash.com/photo-1520990269335-9274f1c9b7f7?auto=format&fit=crop&w=1000&q=80",

    "turtle" =>
    "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=1000&q=80"
];

$image = "";

if (!empty($pet["pet_image"]) &&
    file_exists(__DIR__ . "/" . $pet["pet_image"])) {

    $image = $pet["pet_image"];

} else {

    $species = strtolower($pet["species"] ?? "");

    $image = $animal_images["dog"];

    foreach ($animal_images as $animal => $animal_image) {

        if (strpos($species, $animal) !== false) {

            $image = $animal_image;
            break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Pet Details | Pet Care</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
      rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Poppins", sans-serif;
    background: #f8fbff;
    color: #263746;
}

.dashboard {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 255px;
    min-height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 18px;
    background: linear-gradient(180deg,#ffe3ee,#e4f5ff);
    border-right: 1px solid #e6edf3;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 5px 10px 28px;
}

.logo-icon {
    width: 55px;
    height: 55px;
    background: white;
    border-radius: 17px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.logo-text {
    font-size: 18px;
    font-weight: 700;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.menu a {
    text-decoration: none;
    color: #516270;
    padding: 13px 14px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
}

.menu a:hover,
.menu a.active {
    background: white;
    color: #e45f91;
}

.menu-icon {
    width: 25px;
    text-align: center;
    font-size: 18px;
}

.main {
    margin-left: 255px;
    width: calc(100% - 255px);
    padding: 28px 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 28px;
}

.title h1 {
    font-size: 28px;
}

.title p {
    margin-top: 4px;
    font-size: 13px;
    color: #7b8b97;
}

.avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: linear-gradient(135deg,#ffc4da,#bde8ff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}

.profile-card {
    background: white;
    border-radius: 22px;
    overflow: hidden;
    border: 1px solid #edf2f6;
    box-shadow: 0 8px 25px rgba(110,140,170,0.08);
    max-width: 1000px;
}

.pet-header {
    display: grid;
    grid-template-columns: 42% 58%;
}

.pet-image {
    min-height: 390px;
}

.pet-image img {
    width: 100%;
    height: 100%;
    min-height: 390px;
    object-fit: cover;
}

.pet-info {
    padding: 35px;
}

.pet-name {
    font-size: 30px;
    font-weight: 700;
    margin-bottom: 5px;
}

.pet-species {
    color: #82919c;
    font-size: 14px;
    margin-bottom: 25px;
}

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.info-box {
    background: #f8fbff;
    border-radius: 13px;
    padding: 15px;
}

.info-box span {
    display: block;
    font-size: 11px;
    color: #8b99a3;
    margin-bottom: 5px;
}

.info-box strong {
    font-size: 14px;
}

.ai-card {
    margin-top: 22px;
    padding: 17px;
    border-radius: 14px;
    background: linear-gradient(
        135deg,
        #fff0f6,
        #eef9ff
    );
}

.ai-card h3 {
    font-size: 14px;
    margin-bottom: 7px;
}

.ai-card p {
    font-size: 13px;
    color: #596c78;
}

.actions {
    margin-top: 22px;
    display: flex;
    gap: 10px;
}

.btn {
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 11px;
    font-size: 12px;
    font-weight: 600;
}

.edit {
    background: #ffe3ee;
    color: #d45d89;
}

.back {
    background: #e3f5ff;
    color: #3981a5;
}

.history {
    padding: 30px;
}

.history h2 {
    font-size: 20px;
    margin-bottom: 18px;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
}

.history-table th,
.history-table td {
    padding: 12px;
    text-align: left;
    font-size: 12px;
    border-bottom: 1px solid #edf2f6;
}

.history-table th {
    color: #748692;
}

.no-history {
    background: #f8fbff;
    padding: 18px;
    border-radius: 12px;
    color: #8a99a5;
    font-size: 13px;
}

@media(max-width:800px) {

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
        padding: 20px;
    }

    .pet-header {
        grid-template-columns: 1fr;
    }

    .pet-image {
        min-height: 280px;
    }

    .pet-image img {
        min-height: 280px;
    }
}

@media(max-width:500px) {

    .info-grid {
        grid-template-columns: 1fr;
    }

    .pet-info {
        padding: 22px;
    }

    .history {
        padding: 20px;
        overflow-x: auto;
    }
}

</style>

</head>

<body>

<div class="dashboard">

<aside class="sidebar">

    <div class="logo">

        <div class="logo-icon">🐾</div>

        <div class="logo-text">
            Pet Care
        </div>

    </div>

    <nav class="menu">

        <a href="/pet_care/dashboard.php">
            <span class="menu-icon">🏠</span>
            Dashboard
        </a>

        <a href="/pet_care/pets.php" class="active">
            <span class="menu-icon">🐾</span>
            My Pets
        </a>

        <a href="/pet_care/book_appointment.php">
            <span class="menu-icon">📅</span>
            Book Appointment
        </a>

        <a href="/pet_care/appointments.php">
            <span class="menu-icon">🗓️</span>
            My Appointments
        </a>

        <a href="/pet_care/find_vet.php">
            <span class="menu-icon">🩺</span>
            Find a Vet
        </a>

        <a href="/pet_care/adoption.php">
            <span class="menu-icon">🐶</span>
            Pet Adoption
        </a>

        <a href="/pet_care/chatbot.php">
            <span class="menu-icon">💬</span>
            Pet Care Chatbot
        </a>

        <a href="/pet_care/logout.php">
            <span class="menu-icon">🚪</span>
            Logout
        </a>

    </nav>

</aside>

<main class="main">

<div class="topbar">

    <div class="title">

        <h1>Pet Details 🐾</h1>

        <p>View your pet's complete information</p>

    </div>

    <div class="avatar">

        <?php
        echo strtoupper(substr($user_name, 0, 1));
        ?>

    </div>

</div>

<div class="profile-card">

    <div class="pet-header">

        <div class="pet-image">

            <img
                src="<?php echo htmlspecialchars($image); ?>"
                alt="<?php echo htmlspecialchars($pet["pet_name"]); ?>"
            >

        </div>

        <div class="pet-info">

            <div class="pet-name">

                <?php
                echo htmlspecialchars($pet["pet_name"]);
                ?>

            </div>

            <div class="pet-species">

                <?php
                echo htmlspecialchars($pet["species"]);
                ?>

            </div>

            <div class="info-grid">

                <div class="info-box">

                    <span>Breed</span>

                    <strong>

                        <?php

                        echo !empty($pet["breed"])
                            ? htmlspecialchars($pet["breed"])
                            : "Not specified";

                        ?>

                    </strong>

                </div>

                <div class="info-box">

                    <span>Age</span>

                    <strong>

                        <?php

                        echo !empty($pet["age"])
                            ? htmlspecialchars($pet["age"]) . " years"
                            : "Not specified";

                        ?>

                    </strong>

                </div>

                <div class="info-box">

                    <span>Pet ID</span>

                    <strong>
                        #<?php echo $pet["id"]; ?>
                    </strong>

                </div>

                <div class="info-box">

                    <span>AI Status</span>

                    <strong>

                        <?php
                        echo !empty($pet["ai_predicted_breed"])
                            ? "Available"
                            : "Not Available";
                        ?>

                    </strong>

                </div>

            </div>


            <div class="ai-card">

                <h3>
                    🤖 AI Breed Recognition
                </h3>

                <p>

                    <?php

                    if (!empty($pet["ai_predicted_breed"])) {

                        echo htmlspecialchars(
                            $pet["ai_predicted_breed"]
                        );

                    } else {

                        echo "No AI breed prediction available yet.";

                    }

                    ?>

                </p>

            </div>


            <div class="actions">

                <a
                    href="/pet_care/edit_pet.php?id=<?php echo $pet["id"]; ?>"
                    class="btn edit"
                >
                    ✏️ Edit Pet
                </a>

                <a
                    href="/pet_care/pets.php"
                    class="btn back"
                >
                    ← Back to My Pets
                </a>

            </div>

        </div>

    </div>


    <div class="history">

        <h2>
            🤖 AI Prediction History
        </h2>

        <?php if (count($predictions) > 0): ?>

        <table class="history-table">

            <tr>

                <th>Predicted Breed</th>

                <th>Confidence</th>

                <th>Date</th>

            </tr>

            <?php foreach ($predictions as $prediction): ?>

            <tr>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $prediction["predicted_breed"]
                    );
                    ?>

                </td>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $prediction["confidence"]
                    );
                    ?>%

                </td>

                <td>

                    <?php
                    echo htmlspecialchars(
                        $prediction["predicted_at"]
                    );
                    ?>

                </td>

            </tr>

            <?php endforeach; ?>

        </table>

        <?php else: ?>

        <div class="no-history">

            No AI prediction history available for this pet yet.

        </div>

        <?php endif; ?>

    </div>

</div>

</main>

</div>

</body>

</html>