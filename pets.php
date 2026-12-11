<?php
session_start();
include "db.php";

/* --------------------------------------------------
   USER ACCESS
-------------------------------------------------- */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (isset($_SESSION["user_role"]) && $_SESSION["user_role"] === "admin") {
    header("Location: admin.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$user_name = $_SESSION["user_name"] ?? "User";

/* --------------------------------------------------
   DELETE PET
-------------------------------------------------- */

if (isset($_GET["delete"]) && is_numeric($_GET["delete"])) {

    $pet_id = intval($_GET["delete"]);

    $delete = $conn->prepare("
        DELETE FROM pets
        WHERE id = ? AND user_id = ?
    ");

    $delete->bind_param("ii", $pet_id, $user_id);
    $delete->execute();
    $delete->close();

    header("Location: /pet_care/pets.php?deleted=1");
    exit();
}

/* --------------------------------------------------
   FETCH PETS
-------------------------------------------------- */

$stmt = $conn->prepare("
    SELECT
        id,
        pet_name,
        species,
        breed,
        age,
        pet_image,
        ai_predicted_breed
    FROM pets
    WHERE user_id = ?
    ORDER BY id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$pets = $stmt->get_result();

/* --------------------------------------------------
   STATISTICS
-------------------------------------------------- */

$total_pets_query = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM pets
    WHERE user_id = ?
");

$total_pets_query->bind_param("i", $user_id);
$total_pets_query->execute();

$total_pets_result =
    $total_pets_query->get_result()->fetch_assoc();

$total_pets =
    $total_pets_result["total"] ?? 0;

$total_pets_query->close();


$prediction_query = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM ai_predictions ap
    INNER JOIN pets p
        ON ap.pet_id = p.id
    WHERE p.user_id = ?
");

$prediction_query->bind_param("i", $user_id);
$prediction_query->execute();

$prediction_result =
    $prediction_query->get_result()->fetch_assoc();

$total_predictions =
    $prediction_result["total"] ?? 0;

$prediction_query->close();


$under_care_query = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM pets
    WHERE user_id = ?
    AND (
        species IS NOT NULL
        AND species != ''
    )
");

$under_care_query->bind_param("i", $user_id);
$under_care_query->execute();

$under_care_result =
    $under_care_query->get_result()->fetch_assoc();

$under_care =
    $under_care_result["total"] ?? 0;

$under_care_query->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>My Pets | Pet Care</title>

<link
    rel="preconnect"
    href="https://fonts.googleapis.com"
>

<link
    rel="preconnect"
    href="https://fonts.googleapis.com"
    crossorigin
>

<link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
>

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

    min-height: 100vh;

    background: linear-gradient(
        180deg,
        #ffe3ee 0%,
        #e4f5ff 100%
    );

    border-right: 1px solid #e8edf2;

    position: fixed;

    left: 0;
    top: 0;

    padding: 25px 18px;

    z-index: 100;
}

/* --------------------------------------------------
   LOGO
-------------------------------------------------- */

.logo {
    display: flex;

    align-items: center;

    gap: 12px;

    padding: 0 10px 25px;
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

    box-shadow:
        0 8px 20px
        rgba(110, 130, 150, 0.10);
}

.logo-text h2 {
    font-size: 17px;

    font-weight: 700;

    color: #263746;
}

.logo-text p {
    font-size: 10px;

    color: #71808f;
}

/* --------------------------------------------------
   MENU
-------------------------------------------------- */

.menu {
    margin-top: 8px;
}

.menu-title {
    font-size: 11px;

    color: #8794a0;

    text-transform: uppercase;

    margin: 0 12px 10px;

    font-weight: 600;
}

.menu a {
    text-decoration: none;

    display: flex;

    align-items: center;

    gap: 13px;

    padding: 12px 14px;

    margin-bottom: 5px;

    border-radius: 12px;

    color: #506170;

    font-size: 13px;

    font-weight: 500;

    transition: 0.3s;
}

.menu a:hover {
    background: rgba(255,255,255,0.70);

    color: #e76f9a;

    transform: translateX(3px);
}

.menu a.active {
    background: white;

    color: #e76f9a;

    box-shadow:
        0 6px 18px
        rgba(110, 130, 150, 0.10);
}

.menu-icon {
    width: 25px;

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
   TOP BAR
-------------------------------------------------- */

.topbar {
    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 28px;
}

.title h1 {
    font-size: 27px;

    color: #263746;

    font-weight: 700;
}

.title p {
    margin-top: 4px;

    color: #84909b;

    font-size: 13px;
}

.admin-profile {
    display: flex;

    align-items: center;

    gap: 10px;
}

.admin-profile-text {
    text-align: right;
}

.admin-profile-text strong {
    display: block;

    font-size: 13px;

    color: #344653;
}

.admin-profile-text span {
    font-size: 11px;

    color: #8a98a5;
}

.avatar {
    width: 42px;
    height: 42px;

    border-radius: 50%;

    background: linear-gradient(
        135deg,
        #ffc9dc,
        #c9edff
    );

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 19px;
}

/* --------------------------------------------------
   STATS
-------------------------------------------------- */

.stats {
    display: grid;

    grid-template-columns: repeat(3, 1fr);

    gap: 18px;

    margin-bottom: 25px;
}

.stat-card {
    background: white;

    border-radius: 17px;

    padding: 20px;

    border: 1px solid #edf1f5;

    box-shadow:
        0 8px 25px
        rgba(60, 90, 110, 0.06);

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
    background: #ffe3ed;
}

.stat-icon.blue {
    background: #dff4ff;
}

.stat-card h3 {
    font-size: 24px;

    color: #263746;
}

.stat-card p {
    font-size: 11px;

    color: #8a98a5;
}

/* --------------------------------------------------
   ADD PET BANNER
-------------------------------------------------- */

.add-banner {
    background: linear-gradient(
        135deg,
        #fff0f6,
        #e9f8ff
    );

    border: 1px solid #f0e8ed;

    border-radius: 18px;

    padding: 23px 25px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 25px;
}

.add-banner h2 {
    font-size: 18px;

    color: #354754;

    margin-bottom: 5px;
}

.add-banner p {
    font-size: 11px;

    color: #7e8c97;
}

.add-btn {
    text-decoration: none;

    background: linear-gradient(
        135deg,
        #ef8fb3,
        #7bc7ec
    );

    color: white;

    padding: 11px 19px;

    border-radius: 10px;

    font-size: 12px;

    font-weight: 600;

    box-shadow:
        0 7px 18px
        rgba(120, 170, 200, 0.18);

    transition: 0.3s;
}

.add-btn:hover {
    transform: translateY(-2px);
}

/* --------------------------------------------------
   MESSAGE
-------------------------------------------------- */

.message {
    background: #e5f8ed;

    border: 1px solid #c6efd8;

    color: #34734c;

    padding: 12px 15px;

    border-radius: 10px;

    font-size: 12px;

    margin-bottom: 20px;
}

/* --------------------------------------------------
   SECTION
-------------------------------------------------- */

.section {
    background: white;

    border: 1px solid #edf1f5;

    border-radius: 18px;

    padding: 25px;

    box-shadow:
        0 8px 25px
        rgba(60, 90, 110, 0.06);
}

.section-header {
    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 22px;
}

.section-header h2 {
    font-size: 18px;

    color: #263746;
}

.section-header p {
    font-size: 11px;

    color: #8a98a5;
}

/* --------------------------------------------------
   PET GRID
-------------------------------------------------- */

.pet-grid {
    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;
}

/* --------------------------------------------------
   PET CARD
-------------------------------------------------- */

.pet-card {
    background: #fbfdff;

    border: 1px solid #edf1f5;

    border-radius: 17px;

    overflow: hidden;

    transition: 0.3s;
}

.pet-card:hover {
    transform: translateY(-4px);

    box-shadow:
        0 12px 28px
        rgba(70, 100, 120, 0.09);
}

.pet-image-wrapper {
    position: relative;

    width: 100%;

    height: 210px;

    overflow: hidden;
}

.pet-image {
    width: 100%;
    height: 100%;

    object-fit: cover;

    transition: 0.4s;
}

.pet-card:hover .pet-image {
    transform: scale(1.04);
}

.species-badge {
    position: absolute;

    top: 12px;
    left: 12px;

    background: rgba(255,255,255,0.92);

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 10px;

    color: #536674;

    font-weight: 600;
}

.pet-content {
    padding: 17px;
}

.pet-content h3 {
    font-size: 17px;

    color: #263746;

    margin-bottom: 3px;
}

.pet-species {
    font-size: 11px;

    color: #8996a1;

    margin-bottom: 13px;
}

/* --------------------------------------------------
   PET INFORMATION
-------------------------------------------------- */

.pet-info {
    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 8px;

    margin-bottom: 14px;
}

.info-box {
    background: white;

    border: 1px solid #edf1f5;

    border-radius: 9px;

    padding: 9px;
}

.info-box span {
    display: block;

    font-size: 8px;

    color: #9aa6b0;

    text-transform: uppercase;

    margin-bottom: 2px;
}

.info-box strong {
    font-size: 11px;

    color: #4b5d6a;
}

/* --------------------------------------------------
   AI RESULT
-------------------------------------------------- */

.ai-result {
    background: linear-gradient(
        135deg,
        #fff1f7,
        #edfaff
    );

    border: 1px solid #e8edf3;

    border-radius: 11px;

    padding: 11px;

    margin-bottom: 13px;
}

.ai-result-title {
    display: flex;

    align-items: center;

    gap: 7px;

    font-size: 10px;

    color: #667783;

    font-weight: 600;

    margin-bottom: 4px;
}

.ai-result-title span {
    font-size: 15px;
}

.ai-result p {
    font-size: 11px;

    color: #3e5664;
}

.ai-result strong {
    color: #d86691;
}

/* --------------------------------------------------
   AI BUTTON
-------------------------------------------------- */

.ai-btn {
    display: flex;

    align-items: center;

    justify-content: center;

    gap: 7px;

    width: 100%;

    padding: 10px;

    border-radius: 10px;

    text-decoration: none;

    background: linear-gradient(
        135deg,
        #f7c6da,
        #bfe9fb
    );

    color: #355466;

    font-size: 11px;

    font-weight: 700;

    margin-bottom: 9px;

    transition: 0.3s;
}

.ai-btn:hover {
    transform: translateY(-2px);

    box-shadow:
        0 7px 16px
        rgba(110, 160, 185, 0.16);
}

/* --------------------------------------------------
   ACTIONS
-------------------------------------------------- */

.pet-actions {
    display: grid;

    grid-template-columns:
        1fr 1fr 1fr;

    gap: 7px;
}

.pet-action {
    text-align: center;

    text-decoration: none;

    padding: 8px 5px;

    border-radius: 8px;

    font-size: 10px;

    font-weight: 600;

    transition: 0.3s;
}

.view-btn {
    background: #e6f7ff;

    color: #317899;
}

.edit-btn {
    background: #fff1f6;

    color: #c76386;
}

.delete-btn {
    background: #fff0f0;

    color: #b75a5a;
}

.pet-action:hover {
    transform: translateY(-2px);
}

/* --------------------------------------------------
   EMPTY STATE
-------------------------------------------------- */

.empty {
    text-align: center;

    padding: 60px 20px;
}

.empty-icon {
    width: 80px;
    height: 80px;

    border-radius: 50%;

    margin: auto;

    background: linear-gradient(
        135deg,
        #ffe3ee,
        #e2f6ff
    );

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 34px;

    margin-bottom: 18px;
}

.empty h3 {
    font-size: 17px;

    color: #394b59;

    margin-bottom: 7px;
}

.empty p {
    color: #8a98a5;

    font-size: 12px;

    margin-bottom: 20px;
}

/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 1200px) {

    .pet-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }

    .stats {
        grid-template-columns:
            repeat(3, 1fr);
    }
}

@media (max-width: 850px) {

    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;

        width: calc(100% - 210px);

        padding: 25px 20px;
    }

    .pet-grid {
        grid-template-columns: 1fr;
    }

    .stats {
        grid-template-columns:
            1fr 1fr;
    }
}

@media (max-width: 650px) {

    .dashboard {
        display: block;
    }

    .sidebar {
        position: relative;

        width: 100%;

        min-height: auto;
    }

    .main {
        margin-left: 0;

        width: 100%;
    }

    .topbar {
        gap: 15px;

        align-items: flex-start;
    }

    .admin-profile-text {
        display: none;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .add-banner {
        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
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

            <h2>
                Pet Care
            </h2>

            <p>
                Smart Pet Services
            </p>

        </div>

    </div>


    <div class="menu">

        <div class="menu-title">
            Main Menu
        </div>


        <a href="/pet_care/dashboard.php">

            <span class="menu-icon">
                🏠
            </span>

            Dashboard

        </a>


        <a
            href="/pet_care/pets.php"
            class="active"
        >

            <span class="menu-icon">
                🐾
            </span>

            My Pets

        </a>


        <a href="/pet_care/book_appointment.php">

            <span class="menu-icon">
                📅
            </span>

            Book Appointment

        </a>


        <a href="/pet_care/appointments.php">

            <span class="menu-icon">
                📋
            </span>

            My Appointments

        </a>


        <a href="/pet_care/find_vet.php">

            <span class="menu-icon">
                🩺
            </span>

            Find a Vet

        </a>


        <a href="/pet_care/adoption.php">

            <span class="menu-icon">
                🐶
            </span>

            Pet Adoption

        </a>


        <a href="/pet_care/chatbot.php">

            <span class="menu-icon">
                💬
            </span>

            Pet Care Chatbot

        </a>


        <div
            class="menu-title"
            style="margin-top:25px;"
        >
            Account
        </div>


        <a href="/pet_care/logout.php">

            <span class="menu-icon">
                🚪
            </span>

            Logout

        </a>

    </div>

</aside>


<!-- ==================================================
     MAIN
================================================== -->

<main class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div class="title">

            <h1>
                My Pets
            </h1>

            <p>
                Manage your pets and use AI breed recognition
            </p>

        </div>


        <div class="admin-profile">

            <div class="admin-profile-text">

                <strong>
                    <?php
                    echo htmlspecialchars($user_name);
                    ?>
                </strong>

                <span>
                    Pet Owner
                </span>

            </div>


            <div class="avatar">
                🐾
            </div>

        </div>

    </div>


    <!-- SUCCESS MESSAGE -->

    <?php if (isset($_GET["deleted"])): ?>

        <div class="message">
            ✓ Pet deleted successfully.
        </div>

    <?php endif; ?>


    <!-- ==================================================
         STATISTICS
    ================================================== -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon pink">
                🐾
            </div>

            <div>

                <h3>
                    <?php
                    echo $total_pets;
                    ?>
                </h3>

                <p>
                    Total Pets
                </p>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                🤖
            </div>

            <div>

                <h3>
                    <?php
                    echo $total_predictions;
                    ?>
                </h3>

                <p>
                    AI Predictions
                </p>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon pink">
                ❤️
            </div>

            <div>

                <h3>
                    <?php
                    echo $under_care;
                    ?>
                </h3>

                <p>
                    Pets Under Care
                </p>

            </div>

        </div>


    </div>


    <!-- ==================================================
         ADD PET
    ================================================== -->

    <div class="add-banner">

        <div>

            <h2>
                Add a New Pet
            </h2>

            <p>
                Add your pet and use our AI system to recognize its breed.
            </p>

        </div>


        <a
            href="/pet_care/add_pet.php"
            class="add-btn"
        >
            + Add My Pet
        </a>

    </div>


    <!-- ==================================================
         PET SECTION
    ================================================== -->

    <div class="section">

        <div class="section-header">

            <div>

                <h2>
                    My Pets
                </h2>

                <p>
                    Your registered pets and AI breed recognition
                </p>

            </div>

        </div>


        <?php if ($pets->num_rows > 0): ?>

            <div class="pet-grid">


            <?php while ($pet = $pets->fetch_assoc()): ?>


                <?php

                /* ------------------------------------------
                   PET IMAGE
                ------------------------------------------ */

                $pet_image = "";

                if (
                    !empty($pet["pet_image"]) &&
                    file_exists(
                        __DIR__ .
                        "/uploads/pets/" .
                        $pet["pet_image"]
                    )
                ) {

                    $pet_image =
                        "/pet_care/uploads/pets/" .
                        htmlspecialchars(
                            $pet["pet_image"]
                        );

                } else {

                    $species =
                        strtolower(
                            trim(
                                $pet["species"] ?? ""
                            )
                        );


                    if ($species === "cat") {

                        $pet_image =
                            "https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=600&q=80";

                    } elseif (
                        $species === "rabbit" ||
                        $species === "bunny"
                    ) {

                        $pet_image =
                            "https://images.unsplash.com/photo-1585110396000-c9ffd4e4b308?auto=format&fit=crop&w=600&q=80";

                    } elseif (
                        $species === "bird" ||
                        $species === "parrot"
                    ) {

                        $pet_image =
                            "https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=600&q=80";

                    } elseif (
                        $species === "hamster"
                    ) {

                        $pet_image =
                            "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=600&q=80";

                    } elseif (
                        $species === "fish"
                    ) {

                        $pet_image =
                            "https://images.unsplash.com/photo-1520990269335-9274f1c9b7f7?auto=format&fit=crop&w=600&q=80";

                    } elseif (
                        $species === "turtle"
                    ) {

                        $pet_image =
                            "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=600&q=80";

                    } else {

                        $pet_image =
                            "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=600&q=80";
                    }
                }

                ?>


                <!-- ==================================================
                     PET CARD
                ================================================== -->

                <div class="pet-card">


                    <div class="pet-image-wrapper">

                        <img
                            src="<?php
                            echo $pet_image;
                            ?>"
                            class="pet-image"
                            alt="Pet"
                        >


                        <span class="species-badge">

                            <?php
                            echo htmlspecialchars(
                                $pet["species"]
                            );
                            ?>

                        </span>

                    </div>


                    <div class="pet-content">


                        <h3>

                            <?php
                            echo htmlspecialchars(
                                $pet["pet_name"]
                            );
                            ?>

                        </h3>


                        <p class="pet-species">

                            <?php
                            echo htmlspecialchars(
                                $pet["species"]
                            );
                            ?>

                            <?php if (!empty($pet["breed"])): ?>

                                •
                                <?php
                                echo htmlspecialchars(
                                    $pet["breed"]
                                );
                                ?>

                            <?php endif; ?>

                        </p>


                        <!-- PET INFORMATION -->

                        <div class="pet-info">


                            <div class="info-box">

                                <span>
                                    Breed
                                </span>

                                <strong>

                                    <?php

                                    echo !empty(
                                        $pet["breed"]
                                    )
                                        ? htmlspecialchars(
                                            $pet["breed"]
                                        )
                                        : "Not added";

                                    ?>

                                </strong>

                            </div>


                            <div class="info-box">

                                <span>
                                    Age
                                </span>

                                <strong>

                                    <?php

                                    echo !empty(
                                        $pet["age"]
                                    )
                                        ? htmlspecialchars(
                                            $pet["age"]
                                        )
                                        : "Not added";

                                    ?>

                                </strong>

                            </div>


                        </div>


                        <!-- ==================================================
                             AI RESULT
                        ================================================== -->

                        <?php if (
                            !empty(
                                $pet["ai_predicted_breed"]
                            )
                        ): ?>

                            <div class="ai-result">

                                <div class="ai-result-title">

                                    <span>
                                        🤖
                                    </span>

                                    AI Breed Recognition

                                </div>


                                <p>

                                    Predicted Breed:

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            $pet[
                                                "ai_predicted_breed"
                                            ]
                                        );
                                        ?>

                                    </strong>

                                </p>

                            </div>

                        <?php endif; ?>


                        <!-- ==================================================
                             AI BUTTON
                        ================================================== -->

                        <a
                            href="/pet_care/ai_prediction.php?id=<?php echo $pet["id"]; ?>"
                            class="ai-btn"
                        >

                            🤖
                            AI Breed Recognition

                        </a>


                        <!-- ==================================================
                             ACTIONS
                        ================================================== -->

                        <div class="pet-actions">


                            <a
                                href="/pet_care/pet_details.php?id=<?php echo $pet["id"]; ?>"
                                class="pet-action view-btn"
                            >
                                👁 View
                            </a>


                            <a
                                href="/pet_care/edit_pet.php?id=<?php echo $pet["id"]; ?>"
                                class="pet-action edit-btn"
                            >
                                ✏️ Edit
                            </a>


                            <a
                                href="/pet_care/pets.php?delete=<?php echo $pet["id"]; ?>"
                                class="pet-action delete-btn"
                                onclick="return confirm('Are you sure you want to delete this pet?');"
                            >
                                🗑 Delete
                            </a>


                        </div>


                    </div>

                </div>


            <?php endwhile; ?>


            </div>


        <?php else: ?>


            <!-- EMPTY -->

            <div class="empty">

                <div class="empty-icon">
                    🐾
                </div>


                <h3>
                    No Pets Added Yet
                </h3>


                <p>
                    Add your first pet to start using Pet Care services and AI breed recognition.
                </p>


                <a
                    href="/pet_care/add_pet.php"
                    class="add-btn"
                >
                    + Add My First Pet
                </a>

            </div>


        <?php endif; ?>

    </div>

</main>

</div>

</body>

</html>