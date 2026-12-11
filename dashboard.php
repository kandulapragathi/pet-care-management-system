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
$user_name = $_SESSION["user_name"] ?? "Pet Parent";

/* --------------------------------------------------
   USER STATISTICS
-------------------------------------------------- */

$total_pets = 0;
$total_appointments = 0;
$pending_appointments = 0;
$total_adoptions = 0;

/* Total pets */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM pets
    WHERE user_id = $user_id
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_pets = (int)$row["total"];
}

/* Total appointments */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
    WHERE user_id = $user_id
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_appointments = (int)$row["total"];
}

/* Pending appointments */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
    WHERE user_id = $user_id
    AND status = 'Pending'
");

if ($result) {
    $row = $result->fetch_assoc();
    $pending_appointments = (int)$row["total"];
}

/* Adoption requests */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM adoption_requests
    WHERE user_id = $user_id
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_adoptions = (int)$row["total"];
}

/* --------------------------------------------------
   USER PETS
-------------------------------------------------- */

$user_pets = [];

$result = $conn->query("
    SELECT
        id,
        pet_name,
        species,
        breed,
        age,
        pet_image,
        ai_predicted_breed
    FROM pets
    WHERE user_id = $user_id
    ORDER BY id DESC
    LIMIT 4
");

if ($result) {

    while ($row = $result->fetch_assoc()) {
        $user_pets[] = $row;
    }

}

/* --------------------------------------------------
   UPCOMING APPOINTMENTS
-------------------------------------------------- */

$upcoming_appointments = [];

$result = $conn->query("
    SELECT
        appointments.appointment_date,
        appointments.appointment_time,
        appointments.status,
        services.service_name,
        pets.pet_name
    FROM appointments

    LEFT JOIN services
        ON appointments.service_id = services.id

    LEFT JOIN pets
        ON appointments.pet_id = pets.id

    WHERE appointments.user_id = $user_id

    AND appointments.status != 'Cancelled'

    ORDER BY
        appointments.appointment_date ASC,
        appointments.appointment_time ASC

    LIMIT 5
");

if ($result) {

    while ($row = $result->fetch_assoc()) {
        $upcoming_appointments[] = $row;
    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>User Dashboard | Pet Care</title>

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

    background: linear-gradient(
        180deg,
        #ffe3ee,
        #e4f5ff
    );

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

    box-shadow:
        0 5px 15px rgba(0,0,0,0.05);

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

    box-shadow:
        0 5px 15px rgba(0,0,0,0.05);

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

    margin-bottom: 25px;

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

.user-profile {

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

.user-info strong {

    display: block;

    font-size: 13px;

}

.user-info span {

    font-size: 11px;

    color: #7a8792;

}


/* --------------------------------------------------
   WELCOME
-------------------------------------------------- */

.welcome {

    position: relative;

    overflow: hidden;

    min-height: 205px;

    border-radius: 20px;

    margin-bottom: 25px;

    background:
        linear-gradient(
            90deg,
            rgba(255,227,238,0.97),
            rgba(228,245,255,0.90)
        );

    display: flex;

    align-items: center;

    padding: 30px;

}

.welcome-content {

    position: relative;

    z-index: 2;

    max-width: 58%;

}

.welcome-content h2 {

    font-size: 25px;

    margin-bottom: 8px;

}

.welcome-content p {

    font-size: 13px;

    color: #63717d;

    line-height: 1.7;

    margin-bottom: 18px;

}

.welcome-button {

    display: inline-block;

    text-decoration: none;

    background: white;

    color: #263746;

    padding: 10px 18px;

    border-radius: 10px;

    font-size: 12px;

    font-weight: 600;

    box-shadow:
        0 5px 15px rgba(0,0,0,0.05);

}

.welcome-image {

    position: absolute;

    right: 0;

    top: 0;

    width: 43%;

    height: 100%;

    overflow: hidden;

}

.welcome-image img {

    width: 100%;

    height: 100%;

    object-fit: cover;

    opacity: 0.92;

}


/* --------------------------------------------------
   STAT CARDS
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

    box-shadow:
        0 6px 20px rgba(55,80,100,0.06);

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
   QUICK ACTIONS
-------------------------------------------------- */

.section-title {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 15px;

}

.section-title h2 {

    font-size: 18px;

    font-weight: 600;

}

.section-title span {

    font-size: 11px;

    color: #7a8792;

}

.quick-actions {

    display: grid;

    grid-template-columns: repeat(4, 1fr);

    gap: 16px;

    margin-bottom: 25px;

}

.action-card {

    background: white;

    border-radius: 17px;

    padding: 20px;

    text-decoration: none;

    color: #263746;

    box-shadow:
        0 6px 20px rgba(55,80,100,0.06);

    transition: 0.3s;

}

.action-card:hover {

    transform: translateY(-4px);

    box-shadow:
        0 10px 25px rgba(55,80,100,0.10);

}

.action-icon {

    width: 48px;

    height: 48px;

    border-radius: 14px;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 23px;

    margin-bottom: 13px;

}

.action-card:nth-child(odd) .action-icon {

    background: #ffe3ee;

}

.action-card:nth-child(even) .action-icon {

    background: #dff3ff;

}

.action-card h3 {

    font-size: 13px;

    margin-bottom: 5px;

}

.action-card p {

    font-size: 10px;

    color: #7a8792;

    line-height: 1.5;

}


/* --------------------------------------------------
   CONTENT GRID
-------------------------------------------------- */

.content-grid {

    display: grid;

    grid-template-columns: 1.25fr 1fr;

    gap: 22px;

}


/* --------------------------------------------------
   CARD
-------------------------------------------------- */

.card {

    background: white;

    border-radius: 17px;

    padding: 22px;

    box-shadow:
        0 6px 20px rgba(55,80,100,0.06);

}

.card-header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 18px;

}

.card-header h2 {

    font-size: 17px;

    font-weight: 600;

}

.card-header a {

    text-decoration: none;

    font-size: 11px;

    color: #61717e;

}


/* --------------------------------------------------
   PET CARDS
-------------------------------------------------- */

.pet-list {

    display: grid;

    grid-template-columns: repeat(2, 1fr);

    gap: 15px;

}

.pet-card {

    border: 1px solid #edf1f5;

    border-radius: 15px;

    overflow: hidden;

    background: #fbfdff;

}

.pet-image {

    width: 100%;

    height: 135px;

    background: #eaf7ff;

    overflow: hidden;

}

.pet-image img {

    width: 100%;

    height: 100%;

    object-fit: cover;

    transition: 0.3s;

}

.pet-card:hover .pet-image img {

    transform: scale(1.04);

}

.pet-details {

    padding: 13px;

}

.pet-details h3 {

    font-size: 13px;

    margin-bottom: 4px;

}

.pet-details p {

    font-size: 10px;

    color: #7a8792;

    margin-bottom: 5px;

}

.pet-breed {

    display: inline-block;

    padding: 4px 8px;

    border-radius: 10px;

    background: #ffe9f2;

    font-size: 9px;

    color: #65717b;

}


/* --------------------------------------------------
   APPOINTMENTS
-------------------------------------------------- */

.appointment-list {

    display: flex;

    flex-direction: column;

    gap: 12px;

}

.appointment {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 13px;

    border-radius: 12px;

    background: #f8fbff;

}

.appointment-icon {

    width: 42px;

    height: 42px;

    border-radius: 12px;

    background: #dff3ff;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 19px;

    flex-shrink: 0;

}

.appointment-info {

    flex: 1;

}

.appointment-info h3 {

    font-size: 12px;

    margin-bottom: 3px;

}

.appointment-info p {

    font-size: 10px;

    color: #7a8792;

}

.status {

    font-size: 9px;

    padding: 5px 9px;

    border-radius: 12px;

    background: #ffe3ee;

}


/* --------------------------------------------------
   EMPTY
-------------------------------------------------- */

.empty {

    text-align: center;

    padding: 30px 15px;

    color: #84919c;

}

.empty-icon {

    font-size: 35px;

    margin-bottom: 8px;

}

.empty p {

    font-size: 11px;

}


/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 1200px) {

    .stats {

        grid-template-columns: repeat(2, 1fr);

    }

    .quick-actions {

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

    .welcome-content {

        max-width: 65%;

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

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;

    }

    .welcome {

        min-height: 300px;

    }

    .welcome-content {

        max-width: 100%;

        position: relative;

        z-index: 3;

    }

    .welcome-image {

        width: 100%;

        opacity: 0.25;

    }

    .stats {

        grid-template-columns: 1fr;

    }

    .quick-actions {

        grid-template-columns: 1fr;

    }

    .pet-list {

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

            <p>User Panel</p>

        </div>

    </div>


    <div class="menu">

        <a
            href="/pet_care/dashboard.php"
            class="active"
        >

            <div class="menu-icon">
                🏠
            </div>

            <span>Dashboard</span>

        </a>


        <a href="/pet_care/pets.php">

            <div class="menu-icon">
                🐾
            </div>

            <span>My Pets</span>

        </a>


        <a href="/pet_care/book_appointment.php">

            <div class="menu-icon">
                📅
            </div>

            <span>Book Appointment</span>

        </a>


        <a href="/pet_care/appointments.php">

            <div class="menu-icon">
                📋
            </div>

            <span>My Appointments</span>

        </a>


        <a href="/pet_care/find_vet.php">

            <div class="menu-icon">
                🩺
            </div>

            <span>Find a Vet</span>

        </a>


        <a href="/pet_care/adoption.php">

            <div class="menu-icon">
                🏠
            </div>

            <span>Pet Adoption</span>

        </a>


        <a href="/pet_care/chatbot.php">

            <div class="menu-icon">
                💬
            </div>

            <span>Pet Care Chatbot</span>

        </a>


        <a href="/pet_care/logout.php">

            <div class="menu-icon">
                🚪
            </div>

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

        <h1>User Dashboard</h1>

        <p>Your pet's health and care at one place</p>

    </div>


    <div class="user-profile">

        <div class="avatar">
            🐶
        </div>

        <div class="user-info">

            <strong>

                <?php
                echo htmlspecialchars($user_name);
                ?>

            </strong>

            <span>Pet Parent</span>

        </div>

    </div>

</div>


<!-- ==================================================
     WELCOME
================================================== -->

<div class="welcome">

    <div class="welcome-content">

        <h2>
            Hello, <?php echo htmlspecialchars($user_name); ?>! 🐾
        </h2>

        <p>
            Welcome back to your Pet Care space.
            Manage your pets, book veterinary appointments,
            discover adoption opportunities and keep track
            of your pet's wellbeing.
        </p>

        <a
            href="/pet_care/pets.php"
            class="welcome-button"
        >
            View My Pets
        </a>

    </div>


    <div class="welcome-image">

        <img
            src="https://images.unsplash.com/photo-1601758228041-f3b2795255f1?auto=format&fit=crop&w=900&q=85"
            alt="Happy pets"
        >

    </div>

</div>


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
                <?php echo $total_pets; ?>
            </h3>

            <p>My Pets</p>

        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon blue">
            📅
        </div>

        <div>

            <h3>
                <?php echo $total_appointments; ?>
            </h3>

            <p>Total Appointments</p>

        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon pink">
            ⏰
        </div>

        <div>

            <h3>
                <?php echo $pending_appointments; ?>
            </h3>

            <p>Pending Appointments</p>

        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon blue">
            🏠
        </div>

        <div>

            <h3>
                <?php echo $total_adoptions; ?>
            </h3>

            <p>Adoption Requests</p>

        </div>

    </div>

</div>


<!-- ==================================================
     QUICK ACTIONS
================================================== -->

<div class="section-title">

    <h2>Quick Actions</h2>

    <span>Pet care made simple</span>

</div>


<div class="quick-actions">


    <a
        href="/pet_care/pets.php"
        class="action-card"
    >

        <div class="action-icon">
            🐾
        </div>

        <h3>My Pets</h3>

        <p>
            Add and manage your pet profiles.
        </p>

    </a>


    <a
        href="/pet_care/book_appointment.php"
        class="action-card"
    >

        <div class="action-icon">
            📅
        </div>

        <h3>Book Appointment</h3>

        <p>
            Schedule professional pet care.
        </p>

    </a>


    <a
        href="/pet_care/find_vet.php"
        class="action-card"
    >

        <div class="action-icon">
            🩺
        </div>

        <h3>Find a Vet</h3>

        <p>
            Find veterinary care for your pet.
        </p>

    </a>


    <a
        href="/pet_care/adoption.php"
        class="action-card"
    >

        <div class="action-icon">
            🏠
        </div>

        <h3>Pet Adoption</h3>

        <p>
            Discover pets looking for a home.
        </p>

    </a>


</div>


<!-- ==================================================
     LOWER CONTENT
================================================== -->

<div class="content-grid">


<!-- ==================================================
     MY PETS
================================================== -->

<div class="card">

    <div class="card-header">

        <h2>My Pets</h2>

        <a href="/pet_care/pets.php">
            View All
        </a>

    </div>


    <?php if (count($user_pets) > 0): ?>


        <div class="pet-list">


            <?php foreach ($user_pets as $pet): ?>


                <?php

                /* --------------------------------------------------
                   PET IMAGE SELECTION
                   Uses uploaded image first.
                   Otherwise chooses image based on species.
                -------------------------------------------------- */

                $image_path = "";

                if (
                    !empty($pet["pet_image"]) &&
                    file_exists(
                        __DIR__ . "/" . $pet["pet_image"]
                    )
                ) {

                    $image_path = $pet["pet_image"];

                }


                if (empty($image_path)) {

                    $species = strtolower(
                        trim($pet["species"] ?? "")
                    );


                    if (
                        strpos($species, "cat") !== false
                    ) {

                        $image_path =
                            "https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=700&q=80";

                    } elseif (
                        strpos($species, "rabbit") !== false ||
                        strpos($species, "bunny") !== false
                    ) {

                        $image_path =
                            "https://images.unsplash.com/photo-1585110396000-c9ffd4e4b308?auto=format&fit=crop&w=700&q=80";

                    } elseif (
                        strpos($species, "bird") !== false ||
                        strpos($species, "parrot") !== false
                    ) {

                        $image_path =
                            "https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=700&q=80";

                    } elseif (
                        strpos($species, "hamster") !== false
                    ) {

                        $image_path =
                            "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=700&q=80";

                    } elseif (
                        strpos($species, "fish") !== false
                    ) {

                        $image_path =
                            "https://images.unsplash.com/photo-1520990269335-9274f1c9b7f7?auto=format&fit=crop&w=700&q=80";

                    } elseif (
                        strpos($species, "turtle") !== false
                    ) {

                        $image_path =
                            "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=700&q=80";

                    } else {

                        $image_path =
                            "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=700&q=80";

                    }

                }

                ?>


                <div class="pet-card">


                    <div class="pet-image">

                        <img
                            src="<?php
                            echo htmlspecialchars(
                                $image_path
                            );
                            ?>"
                            alt="<?php
                            echo htmlspecialchars(
                                $pet["pet_name"]
                            );
                            ?>"
                        >

                    </div>


                    <div class="pet-details">


                        <h3>

                            <?php

                            echo htmlspecialchars(
                                $pet["pet_name"]
                            );

                            ?>

                        </h3>


                        <p>

                            <?php

                            echo htmlspecialchars(
                                $pet["species"]
                            );

                            ?>

                            <?php if (!empty($pet["age"])): ?>

                                •
                                <?php
                                echo htmlspecialchars(
                                    $pet["age"]
                                );
                                ?>
                                years

                            <?php endif; ?>

                        </p>


                        <span class="pet-breed">

                            <?php

                            if (
                                !empty(
                                    $pet["ai_predicted_breed"]
                                )
                            ) {

                                echo htmlspecialchars(
                                    $pet["ai_predicted_breed"]
                                );

                            } elseif (
                                !empty($pet["breed"])
                            ) {

                                echo htmlspecialchars(
                                    $pet["breed"]
                                );

                            } else {

                                echo "Breed not added";

                            }

                            ?>

                        </span>


                    </div>


                </div>


            <?php endforeach; ?>


        </div>


    <?php else: ?>


        <div class="empty">

            <div class="empty-icon">
                🐾
            </div>

            <p>
                You haven't added any pets yet.
            </p>

        </div>


    <?php endif; ?>


</div>


<!-- ==================================================
     UPCOMING APPOINTMENTS
================================================== -->

<div class="card">

    <div class="card-header">

        <h2>Upcoming Appointments</h2>

        <a href="/pet_care/appointments.php">
            View All
        </a>

    </div>


    <?php if (count($upcoming_appointments) > 0): ?>


        <div class="appointment-list">


            <?php foreach (
                $upcoming_appointments
                as $appointment
            ): ?>


                <div class="appointment">


                    <div class="appointment-icon">
                        🩺
                    </div>


                    <div class="appointment-info">

                        <h3>

                            <?php

                            echo htmlspecialchars(
                                $appointment["service_name"]
                                ?? "Pet Care Service"
                            );

                            ?>

                        </h3>


                        <p>

                            <?php

                            echo htmlspecialchars(
                                $appointment["pet_name"]
                                ?? "Pet"
                            );

                            ?>

                            •

                            <?php

                            echo date(
                                "d M Y",
                                strtotime(
                                    $appointment[
                                        "appointment_date"
                                    ]
                                )
                            );

                            ?>

                        </p>

                    </div>


                    <span class="status">

                        <?php

                        echo htmlspecialchars(
                            $appointment["status"]
                        );

                        ?>

                    </span>


                </div>


            <?php endforeach; ?>


        </div>


    <?php else: ?>


        <div class="empty">

            <div class="empty-icon">
                📅
            </div>

            <p>
                No upcoming appointments.
            </p>

        </div>


    <?php endif; ?>


</div>


</div>


</main>


</div>


</body>

</html>