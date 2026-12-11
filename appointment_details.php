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
   APPOINTMENT ID
-------------------------------------------------- */

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: appointments.php");
    exit();
}

$appointment_id = intval($_GET["id"]);

/* --------------------------------------------------
   FETCH APPOINTMENT
-------------------------------------------------- */

$sql = "
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.created_at,

        p.pet_name,
        p.species,
        p.breed,
        p.age,
        p.pet_image,
        p.ai_predicted_breed,

        s.service_name,
        s.description,
        s.price

    FROM appointments a

    LEFT JOIN pets p
        ON a.pet_id = p.id

    LEFT JOIN services s
        ON a.service_id = s.id

    WHERE a.id = ?
    AND a.user_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $appointment_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: appointments.php");
    exit();
}

$appointment = $result->fetch_assoc();

$stmt->close();

/* --------------------------------------------------
   PET IMAGE
-------------------------------------------------- */

$pet_image = "";

if (
    !empty($appointment["pet_image"]) &&
    file_exists(
        __DIR__ . "/uploads/pets/" . $appointment["pet_image"]
    )
) {

    $pet_image =
        "/pet_care/uploads/pets/" .
        htmlspecialchars($appointment["pet_image"]);

} else {

    $species = strtolower(
        trim($appointment["species"] ?? "")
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

    } elseif ($species === "hamster") {

        $pet_image =
            "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=600&q=80";

    } elseif ($species === "fish") {

        $pet_image =
            "https://images.unsplash.com/photo-1520990269335-9274f1c9b7f7?auto=format&fit=crop&w=600&q=80";

    } elseif ($species === "turtle") {

        $pet_image =
            "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=600&q=80";

    } else {

        $pet_image =
            "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=600&q=80";
    }
}

/* --------------------------------------------------
   STATUS
-------------------------------------------------- */

$status = $appointment["status"] ?? "Pending";

$status_class = strtolower($status);

/* --------------------------------------------------
   DATE & TIME
-------------------------------------------------- */

$formatted_date = date(
    "d M Y",
    strtotime($appointment["appointment_date"])
);

$formatted_time = date(
    "h:i A",
    strtotime($appointment["appointment_time"])
);

$booking_date = "";

if (!empty($appointment["created_at"])) {
    $booking_date = date(
        "d M Y, h:i A",
        strtotime($appointment["created_at"])
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Appointment Details | Pet Care</title>

<link
    rel="preconnect"
    href="https://fonts.googleapis.com"
>

<link
    rel="preconnect"
    href="https://fonts.gstatic.com"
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
   BACK BUTTON
-------------------------------------------------- */

.back-row {
    margin-bottom: 20px;
}

.back-btn {
    display: inline-flex;

    align-items: center;

    gap: 7px;

    text-decoration: none;

    color: #6d7c88;

    background: white;

    border: 1px solid #edf1f5;

    padding: 9px 14px;

    border-radius: 10px;

    font-size: 11px;

    font-weight: 600;

    transition: 0.3s;
}

.back-btn:hover {
    color: #e76f9a;

    transform: translateX(-2px);
}

/* --------------------------------------------------
   DETAILS LAYOUT
-------------------------------------------------- */

.details-layout {
    display: grid;

    grid-template-columns: 340px 1fr;

    gap: 22px;

    align-items: start;
}

/* --------------------------------------------------
   PET CARD
-------------------------------------------------- */

.pet-card {
    background: white;

    border: 1px solid #edf1f5;

    border-radius: 20px;

    padding: 20px;

    box-shadow:
        0 8px 25px
        rgba(60, 90, 110, 0.06);

    text-align: center;
}

.pet-photo {
    width: 100%;

    height: 270px;

    object-fit: cover;

    border-radius: 16px;

    margin-bottom: 18px;
}

.pet-card h2 {
    font-size: 20px;

    color: #263746;

    margin-bottom: 5px;
}

.pet-card p {
    font-size: 12px;

    color: #8794a0;
}

.pet-tags {
    display: flex;

    justify-content: center;

    gap: 7px;

    flex-wrap: wrap;

    margin-top: 14px;
}

.pet-tag {
    background: #e9f7ff;

    color: #3b7898;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: 600;
}

/* --------------------------------------------------
   DETAILS CARD
-------------------------------------------------- */

.details-card {
    background: white;

    border: 1px solid #edf1f5;

    border-radius: 20px;

    padding: 25px;

    box-shadow:
        0 8px 25px
        rgba(60, 90, 110, 0.06);
}

.card-header {
    display: flex;

    justify-content: space-between;

    align-items: flex-start;

    margin-bottom: 24px;
}

.card-header h2 {
    font-size: 19px;

    color: #263746;
}

.card-header p {
    font-size: 11px;

    color: #8a98a5;

    margin-top: 4px;
}

/* --------------------------------------------------
   STATUS
-------------------------------------------------- */

.status {
    padding: 7px 13px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: 600;
}

.status.pending {
    background: #fff1c9;

    color: #9a7410;
}

.status.confirmed {
    background: #dff4ff;

    color: #28749b;
}

.status.completed {
    background: #e1f8e9;

    color: #31804b;
}

.status.cancelled {
    background: #ffe2e2;

    color: #b14b4b;
}

/* --------------------------------------------------
   INFORMATION GRID
-------------------------------------------------- */

.info-grid {
    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 14px;

    margin-bottom: 22px;
}

.info-box {
    background: #fbfdff;

    border: 1px solid #edf1f5;

    border-radius: 13px;

    padding: 15px;
}

.info-box span {
    display: block;

    font-size: 9px;

    color: #9aa6b0;

    text-transform: uppercase;

    margin-bottom: 5px;
}

.info-box strong {
    font-size: 13px;

    color: #3d4d5a;
}

/* --------------------------------------------------
   SERVICE SECTION
-------------------------------------------------- */

.service-box {
    background: linear-gradient(
        135deg,
        #fff1f6,
        #eefaff
    );

    border-radius: 15px;

    padding: 18px;

    margin-top: 5px;

    margin-bottom: 20px;
}

.service-box h3 {
    font-size: 14px;

    color: #354754;

    margin-bottom: 7px;
}

.service-box p {
    font-size: 11px;

    color: #788894;

    line-height: 1.7;
}

/* --------------------------------------------------
   AI BOX
-------------------------------------------------- */

.ai-box {
    background: #f7fbff;

    border: 1px solid #e4f0f7;

    border-radius: 15px;

    padding: 18px;

    margin-bottom: 20px;
}

.ai-title {
    display: flex;

    align-items: center;

    gap: 9px;

    margin-bottom: 8px;
}

.ai-title span {
    width: 32px;
    height: 32px;

    border-radius: 10px;

    background: #e3f6ff;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 16px;
}

.ai-title h3 {
    font-size: 13px;

    color: #354754;
}

.ai-box p {
    font-size: 11px;

    color: #7e8c97;

    line-height: 1.6;
}

/* --------------------------------------------------
   FOOTER INFO
-------------------------------------------------- */

.booking-info {
    border-top: 1px solid #edf1f5;

    padding-top: 16px;

    margin-top: 5px;
}

.booking-info p {
    font-size: 10px;

    color: #9aa6b0;
}

/* --------------------------------------------------
   ACTIONS
-------------------------------------------------- */

.actions {
    display: flex;

    gap: 10px;

    margin-top: 20px;
}

.action-btn {
    text-decoration: none;

    padding: 11px 17px;

    border-radius: 10px;

    font-size: 11px;

    font-weight: 600;

    transition: 0.3s;
}

.primary-btn {
    background: linear-gradient(
        135deg,
        #ef8fb3,
        #7bc7ec
    );

    color: white;

    box-shadow:
        0 7px 18px
        rgba(120, 170, 200, 0.18);
}

.primary-btn:hover {
    transform: translateY(-2px);

    box-shadow:
        0 10px 22px
        rgba(120, 170, 200, 0.25);
}

.cancel-btn {
    background: #fff0f3;

    color: #c85b7e;
}

.cancel-btn:hover {
    background: #ffe0e9;
}

/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 1000px) {

    .details-layout {
        grid-template-columns: 1fr;
    }

    .pet-card {
        max-width: 500px;

        margin: auto;
    }
}

@media (max-width: 800px) {

    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;

        width: calc(100% - 210px);

        padding: 25px 20px;
    }

    .info-grid {
        grid-template-columns: 1fr 1fr;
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

    .info-grid {
        grid-template-columns: 1fr;
    }

    .card-header {
        gap: 15px;

        flex-direction: column;
    }

    .actions {
        flex-direction: column;
    }

    .action-btn {
        text-align: center;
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


        <a href="/pet_care/pets.php">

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


        <a
            href="/pet_care/appointments.php"
            class="active"
        >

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
                Appointment Details
            </h1>

            <p>
                View complete information about your appointment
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


    <!-- BACK BUTTON -->

    <div class="back-row">

        <a
            href="/pet_care/appointments.php"
            class="back-btn"
        >
            ← Back to My Appointments
        </a>

    </div>


    <!-- DETAILS -->

    <div class="details-layout">


        <!-- ==================================================
             PET CARD
        ================================================== -->

        <div class="pet-card">

            <img
                src="<?php echo $pet_image; ?>"
                class="pet-photo"
                alt="Pet"
            >


            <h2>

                <?php
                echo htmlspecialchars(
                    $appointment["pet_name"] ?? "My Pet"
                );
                ?>

            </h2>


            <p>

                <?php
                echo htmlspecialchars(
                    $appointment["species"] ?? "Pet"
                );
                ?>

                <?php if (!empty($appointment["breed"])): ?>

                    •
                    <?php
                    echo htmlspecialchars(
                        $appointment["breed"]
                    );
                    ?>

                <?php endif; ?>

            </p>


            <div class="pet-tags">

                <?php if (!empty($appointment["age"])): ?>

                    <span class="pet-tag">

                        Age:
                        <?php
                        echo htmlspecialchars(
                            $appointment["age"]
                        );
                        ?>

                    </span>

                <?php endif; ?>


                <?php if (!empty($appointment["breed"])): ?>

                    <span class="pet-tag">

                        <?php
                        echo htmlspecialchars(
                            $appointment["breed"]
                        );
                        ?>

                    </span>

                <?php endif; ?>

            </div>

        </div>


        <!-- ==================================================
             APPOINTMENT DETAILS
        ================================================== -->

        <div class="details-card">


            <div class="card-header">

                <div>

                    <h2>
                        Appointment Information
                    </h2>

                    <p>
                        Appointment #<?php
                        echo $appointment["id"];
                        ?>
                    </p>

                </div>


                <span
                    class="status <?php echo $status_class; ?>"
                >

                    <?php
                    echo htmlspecialchars($status);
                    ?>

                </span>

            </div>


            <!-- INFORMATION -->

            <div class="info-grid">


                <div class="info-box">

                    <span>
                        Service
                    </span>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $appointment["service_name"]
                            ?? "Service"
                        );
                        ?>

                    </strong>

                </div>


                <div class="info-box">

                    <span>
                        Appointment Date
                    </span>

                    <strong>

                        <?php
                        echo $formatted_date;
                        ?>

                    </strong>

                </div>


                <div class="info-box">

                    <span>
                        Appointment Time
                    </span>

                    <strong>

                        <?php
                        echo $formatted_time;
                        ?>

                    </strong>

                </div>


                <div class="info-box">

                    <span>
                        Appointment ID
                    </span>

                    <strong>

                        #<?php
                        echo $appointment["id"];
                        ?>

                    </strong>

                </div>

            </div>


            <!-- SERVICE -->

            <div class="service-box">

                <h3>
                    🩺 About This Service
                </h3>

                <p>

                    <?php

                    if (!empty($appointment["description"])) {

                        echo htmlspecialchars(
                            $appointment["description"]
                        );

                    } else {

                        echo "Your selected pet care service appointment.";

                    }

                    ?>

                </p>

            </div>


            <!-- AI PREDICTION -->

            <?php if (!empty($appointment["ai_predicted_breed"])): ?>

                <div class="ai-box">

                    <div class="ai-title">

                        <span>
                            🤖
                        </span>

                        <h3>
                            AI Breed Recognition
                        </h3>

                    </div>

                    <p>

                        Our AI system identified the predicted breed of your pet as:

                        <strong>
                            <?php
                            echo htmlspecialchars(
                                $appointment["ai_predicted_breed"]
                            );
                            ?>
                        </strong>

                    </p>

                </div>

            <?php endif; ?>


            <!-- BOOKING INFO -->

            <div class="booking-info">

                <p>

                    Appointment booked on:

                    <?php

                    if (!empty($booking_date)) {

                        echo htmlspecialchars(
                            $booking_date
                        );

                    } else {

                        echo "Not available";

                    }

                    ?>

                </p>

            </div>


            <!-- ACTIONS -->

            <div class="actions">


                <a
                    href="/pet_care/appointments.php"
                    class="action-btn primary-btn"
                >
                    ← My Appointments
                </a>


                <?php if (
                    $status === "Pending" ||
                    $status === "Confirmed"
                ): ?>

                    <a
                        href="/pet_care/appointments.php?cancel=<?php echo $appointment["id"]; ?>"
                        class="action-btn cancel-btn"
                        onclick="return confirm('Are you sure you want to cancel this appointment?');"
                    >
                        ✕ Cancel Appointment
                    </a>

                <?php endif; ?>


            </div>

        </div>

    </div>

</main>

</div>

</body>

</html>
