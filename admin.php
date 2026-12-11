<?php
session_start();
include "db.php";

/* --------------------------------------------------
   ADMIN ACCESS PROTECTION
-------------------------------------------------- */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] != "admin") {
    echo "Access Denied";
    exit();
}

/* --------------------------------------------------
   ADMIN NAME
-------------------------------------------------- */

$admin_name = $_SESSION["user_name"] ?? "Admin";

/* --------------------------------------------------
   DASHBOARD STATISTICS
-------------------------------------------------- */

$total_users = 0;
$total_pets = 0;
$total_appointments = 0;
$total_services = 0;
$pending_adoptions = 0;

/* Users */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role='user'
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_users = $row["total"];
}

/* Pets */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM pets
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_pets = $row["total"];
}

/* Appointments */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_appointments = $row["total"];
}

/* Services */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM services
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_services = $row["total"];
}

/* Pending Adoption Requests */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM adoption_requests
    WHERE status='Pending'
");

if ($result) {
    $row = $result->fetch_assoc();
    $pending_adoptions = $row["total"];
}

/* --------------------------------------------------
   APPOINTMENT STATUS
-------------------------------------------------- */

$pending_appointments = 0;
$confirmed_appointments = 0;
$completed_appointments = 0;
$cancelled_appointments = 0;

/* Pending */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
    WHERE status='Pending'
");

if ($result) {
    $pending_appointments =
        $result->fetch_assoc()["total"];
}

/* Confirmed */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
    WHERE status='Confirmed'
");

if ($result) {
    $confirmed_appointments =
        $result->fetch_assoc()["total"];
}

/* Completed */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
    WHERE status='Completed'
");

if ($result) {
    $completed_appointments =
        $result->fetch_assoc()["total"];
}

/* Cancelled */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
    WHERE status='Cancelled'
");

if ($result) {
    $cancelled_appointments =
        $result->fetch_assoc()["total"];
}

/* --------------------------------------------------
   RECENT APPOINTMENTS
-------------------------------------------------- */

$recent_appointments = $conn->query("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        u.name AS user_name,
        p.pet_name,
        s.service_name
    FROM appointments a
    LEFT JOIN users u
        ON a.user_id = u.id
    LEFT JOIN pets p
        ON a.pet_id = p.id
    LEFT JOIN services s
        ON a.service_id = s.id
    ORDER BY a.id DESC
    LIMIT 5
");

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Admin Dashboard | PetCare+</title>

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

/* --------------------------------------------------
   BASIC
-------------------------------------------------- */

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
   MAIN DASHBOARD
-------------------------------------------------- */

.dashboard {
    display: flex;

    min-height: 100vh;
}


/* --------------------------------------------------
   SIDEBAR
-------------------------------------------------- */

.sidebar {

    position: fixed;

    left: 0;
    top: 0;

    width: 255px;
    height: 100vh;

    background: linear-gradient(
        180deg,
        #ffe3ee 0%,
        #e4f5ff 100%
    );

    border-right: 1px solid #e5eaf0;

    padding: 25px 18px;

    overflow-y: auto;
}


/* LOGO */

.logo {

    display: flex;

    align-items: center;

    gap: 12px;

    margin-bottom: 35px;

    padding: 5px;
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
        0 5px 15px rgba(0,0,0,0.06);
}

.logo-text h2 {

    font-size: 20px;

    font-weight: 700;

    color: #263746;
}

.logo-text p {

    font-size: 11px;

    color: #6d7b88;
}


/* --------------------------------------------------
   MENU
-------------------------------------------------- */

.menu {

    display: flex;

    flex-direction: column;

    gap: 7px;
}

.menu a {

    text-decoration: none;

    color: #52606d;

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 12px 13px;

    border-radius: 12px;

    font-size: 14px;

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
        0 5px 15px rgba(0,0,0,0.06);
}

.menu-icon {

    width: 30px;
    height: 30px;

    display: flex;

    align-items: center;
    justify-content: center;

    background: rgba(255,255,255,0.65);

    border-radius: 9px;

    font-size: 16px;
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

    align-items: center;

    justify-content: space-between;

    margin-bottom: 30px;
}

.title h1 {

    font-size: 27px;

    font-weight: 700;

    color: #263746;
}

.title p {

    margin-top: 4px;

    font-size: 13px;

    color: #7a8792;
}

.admin-profile {

    display: flex;

    align-items: center;

    gap: 10px;

    background: white;

    padding: 8px 14px 8px 8px;

    border-radius: 14px;

    box-shadow:
        0 5px 15px rgba(0,0,0,0.05);
}

.avatar {

    width: 38px;
    height: 38px;

    border-radius: 11px;

    background: linear-gradient(
        135deg,
        #ffc5db,
        #bde7fa
    );

    display: flex;

    align-items: center;
    justify-content: center;

    font-weight: 600;
}

.admin-profile span {

    font-size: 13px;

    font-weight: 600;
}


/* --------------------------------------------------
   STATISTICS
-------------------------------------------------- */

.stats {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 18px;

    margin-bottom: 25px;
}

.stat-card {

    background: white;

    border-radius: 18px;

    padding: 20px;

    display: flex;

    align-items: center;

    gap: 15px;

    box-shadow:
        0 5px 20px rgba(37,55,70,0.05);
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

    background: #e1f4ff;
}

.stat-info h3 {

    font-size: 24px;

    font-weight: 700;

    line-height: 1.2;
}

.stat-info p {

    font-size: 12px;

    color: #7b8791;

    margin-top: 3px;
}


/* --------------------------------------------------
   QUICK ACTIONS
-------------------------------------------------- */

.section-title {

    font-size: 18px;

    font-weight: 600;

    margin-bottom: 15px;
}

.quick-actions {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;

    margin-bottom: 25px;
}

.action-card {

    background: white;

    padding: 18px;

    border-radius: 16px;

    text-decoration: none;

    color: #263746;

    box-shadow:
        0 5px 20px rgba(37,55,70,0.05);

    transition: 0.3s;
}

.action-card:hover {

    transform: translateY(-3px);

    box-shadow:
        0 8px 25px rgba(37,55,70,0.08);
}

.action-icon {

    width: 42px;
    height: 42px;

    border-radius: 12px;

    display: flex;

    align-items: center;
    justify-content: center;

    background: #ffe3ee;

    margin-bottom: 10px;

    font-size: 19px;
}

.action-card h3 {

    font-size: 14px;

    margin-bottom: 3px;
}

.action-card p {

    font-size: 11px;

    color: #7b8791;
}


/* --------------------------------------------------
   CONTENT GRID
-------------------------------------------------- */

.content-grid {

    display: grid;

    grid-template-columns:
        1.6fr 1fr;

    gap: 20px;
}


/* --------------------------------------------------
   PANEL
-------------------------------------------------- */

.panel {

    background: white;

    border-radius: 18px;

    padding: 22px;

    box-shadow:
        0 5px 20px rgba(37,55,70,0.05);
}

.panel-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    margin-bottom: 18px;
}

.panel-header h2 {

    font-size: 17px;

    font-weight: 600;
}

.panel-header a {

    text-decoration: none;

    color: #5b91aa;

    font-size: 12px;

    font-weight: 500;
}


/* --------------------------------------------------
   TABLE
-------------------------------------------------- */

.table-wrapper {

    overflow-x: auto;
}

table {

    width: 100%;

    border-collapse: collapse;
}

th {

    text-align: left;

    font-size: 11px;

    font-weight: 600;

    color: #7c8994;

    padding: 10px 8px;

    border-bottom:
        1px solid #edf0f3;
}

td {

    padding: 12px 8px;

    font-size: 12px;

    border-bottom:
        1px solid #f0f2f4;
}


/* --------------------------------------------------
   STATUS
-------------------------------------------------- */

.status {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: 500;
}

.status.pending {

    background: #fff2d8;

    color: #9b7218;
}

.status.confirmed {

    background: #e1f4ff;

    color: #39718b;
}

.status.completed {

    background: #e1f7ed;

    color: #3c8060;
}

.status.cancelled {

    background: #ffe5e5;

    color: #a65353;
}


/* --------------------------------------------------
   APPOINTMENT SUMMARY
-------------------------------------------------- */

.summary-list {

    display: flex;

    flex-direction: column;

    gap: 12px;
}

.summary-item {

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 12px 14px;

    border-radius: 12px;

    background: #f8fbff;
}

.summary-left {

    display: flex;

    align-items: center;

    gap: 10px;
}

.summary-icon {

    width: 35px;
    height: 35px;

    border-radius: 10px;

    display: flex;

    align-items: center;
    justify-content: center;

    background: #e1f4ff;

    font-size: 15px;
}

.summary-left span {

    font-size: 12px;

    color: #52606d;
}

.summary-count {

    font-size: 14px;

    font-weight: 600;
}


/* --------------------------------------------------
   ADOPTION NOTICE
-------------------------------------------------- */

.adoption-box {

    margin-top: 18px;

    padding: 16px;

    border-radius: 14px;

    background: linear-gradient(
        135deg,
        #fff0f6,
        #eefaff
    );

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;
}

.adoption-box h3 {

    font-size: 14px;

    margin-bottom: 3px;
}

.adoption-box p {

    font-size: 11px;

    color: #7b8791;
}

.adoption-button {

    text-decoration: none;

    background: white;

    color: #52606d;

    padding: 9px 13px;

    border-radius: 10px;

    font-size: 11px;

    font-weight: 600;

    white-space: nowrap;
}


/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 1200px) {

    .stats {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .quick-actions {

        grid-template-columns:
            repeat(2, 1fr);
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

    .title h1 {

        font-size: 23px;
    }
}

@media (max-width: 650px) {

    .sidebar {

        position: relative;

        width: 100%;

        height: auto;

        border-right: none;

        border-bottom:
            1px solid #e5eaf0;
    }

    .dashboard {

        display: block;
    }

    .main {

        margin-left: 0;

        width: 100%;
    }

    .topbar {

        align-items: flex-start;

        gap: 15px;

        flex-direction: column;
    }

    .stats {

        grid-template-columns: 1fr;
    }

    .quick-actions {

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

            <h2>PetCare+</h2>

            <p>Admin Panel</p>

        </div>

    </div>


    <nav class="menu">


        <!-- DASHBOARD -->

        <a
            href="admin.php"
            class="active"
        >

            <div class="menu-icon">
                📊
            </div>

            <span>Admin Dashboard</span>

        </a>


        <!-- USERS -->

        <a href="admin_users.php">

            <div class="menu-icon">
                👥
            </div>

            <span>Manage Users</span>

        </a>


        <!-- MANAGE PETS -->

        <a href="admin_manage_pets.php">

            <div class="menu-icon">
                🐾
            </div>

            <span>Manage Pets</span>

        </a>


        <!-- APPOINTMENTS -->

        <a href="admin_appointments.php">

            <div class="menu-icon">
                📅
            </div>

            <span>Appointments</span>

        </a>


        <!-- SERVICES -->

        <a href="admin_services.php">

            <div class="menu-icon">
                🩺
            </div>

            <span>Services</span>

        </a>


        <!-- ADOPTION -->

        <a href="admin_adoption.php">

            <div class="menu-icon">
                🏠
            </div>

            <span>Adoption Requests</span>

        </a>


        <!-- AI ANALYTICS -->

        <a href="admin_analytics.php">

            <div class="menu-icon">
                🤖
            </div>

            <span>AI Analytics</span>

        </a>


        <!-- LOGOUT -->

        <a href="logout.php">

            <div class="menu-icon">
                🚪
            </div>

            <span>Logout</span>

        </a>

    </nav>

</aside>


<!-- ==================================================
     MAIN CONTENT
================================================== -->

<main class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div class="title">

            <h1>Admin Dashboard</h1>

            <p>
                Manage and monitor your PetCare+ platform
            </p>

        </div>


        <div class="admin-profile">

            <div class="avatar">
                👤
            </div>

            <span>

                <?php
                echo htmlspecialchars($admin_name);
                ?>

            </span>

        </div>

    </div>


    <!-- ==================================================
         STATISTICS
    ================================================== -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon pink">
                👥
            </div>

            <div class="stat-info">

                <h3>
                    <?php echo $total_users; ?>
                </h3>

                <p>Total Users</p>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                🐾
            </div>

            <div class="stat-info">

                <h3>
                    <?php echo $total_pets; ?>
                </h3>

                <p>Total Pets</p>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon pink">
                📅
            </div>

            <div class="stat-info">

                <h3>
                    <?php echo $total_appointments; ?>
                </h3>

                <p>Total Appointments</p>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                🩺
            </div>

            <div class="stat-info">

                <h3>
                    <?php echo $total_services; ?>
                </h3>

                <p>Total Services</p>

            </div>

        </div>

    </div>


    <!-- ==================================================
         QUICK ACTIONS
    ================================================== -->

    <h2 class="section-title">
        Quick Actions
    </h2>


    <div class="quick-actions">


        <!-- MANAGE USERS -->

        <a
            href="admin_users.php"
            class="action-card"
        >

            <div class="action-icon">
                👥
            </div>

            <h3>Manage Users</h3>

            <p>
                View and manage registered users
            </p>

        </a>


        <!-- MANAGE PETS -->

        <a
            href="admin_manage_pets.php"
            class="action-card"
        >

            <div class="action-icon">
                🐾
            </div>

            <h3>Manage Pets</h3>

            <p>
                View and manage all registered pets
            </p>

        </a>


        <!-- APPOINTMENTS -->

        <a
            href="admin_appointments.php"
            class="action-card"
        >

            <div class="action-icon">
                📅
            </div>

            <h3>Appointments</h3>

            <p>
                Manage customer appointments
            </p>

        </a>


        <!-- SERVICES -->

        <a
            href="admin_services.php"
            class="action-card"
        >

            <div class="action-icon">
                🩺
            </div>

            <h3>Services</h3>

            <p>
                Manage pet care services
            </p>

        </a>


    </div>


    <!-- ==================================================
         CONTENT
    ================================================== -->

    <div class="content-grid">


        <!-- RECENT APPOINTMENTS -->

        <div class="panel">

            <div class="panel-header">

                <h2>
                    Recent Appointments
                </h2>

                <a href="admin_appointments.php">
                    View All
                </a>

            </div>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>User</th>

                            <th>Pet</th>

                            <th>Service</th>

                            <th>Date</th>

                            <th>Status</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php

                    if (
                        $recent_appointments &&
                        $recent_appointments->num_rows > 0
                    ) {

                        while (
                            $appointment =
                            $recent_appointments->fetch_assoc()
                        ) {

                            $status_class =
                                strtolower(
                                    $appointment["status"]
                                );

                    ?>

                        <tr>

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $appointment["user_name"]
                                    ?? "Unknown"
                                );

                                ?>

                            </td>


                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $appointment["pet_name"]
                                    ?? "Unknown"
                                );

                                ?>

                            </td>


                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $appointment["service_name"]
                                    ?? "Unknown"
                                );

                                ?>

                            </td>


                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $appointment[
                                        "appointment_date"
                                    ]
                                );

                                ?>

                            </td>


                            <td>

                                <span
                                    class="status
                                    <?php
                                    echo $status_class;
                                    ?>"
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $appointment["status"]
                                    );

                                    ?>

                                </span>

                            </td>

                        </tr>

                    <?php

                        }

                    } else {

                    ?>

                        <tr>

                            <td
                                colspan="5"
                                style="
                                    text-align:center;
                                    color:#8995a0;
                                    padding:25px;
                                "
                            >

                                No appointments found

                            </td>

                        </tr>

                    <?php

                    }

                    ?>

                    </tbody>

                </table>

            </div>

        </div>


        <!-- APPOINTMENT SUMMARY -->

        <div class="panel">

            <div class="panel-header">

                <h2>
                    Appointment Summary
                </h2>

            </div>


            <div class="summary-list">


                <!-- PENDING -->

                <div class="summary-item">

                    <div class="summary-left">

                        <div class="summary-icon">
                            ⏳
                        </div>

                        <span>
                            Pending
                        </span>

                    </div>

                    <div class="summary-count">

                        <?php
                        echo $pending_appointments;
                        ?>

                    </div>

                </div>


                <!-- CONFIRMED -->

                <div class="summary-item">

                    <div class="summary-left">

                        <div class="summary-icon">
                            📋
                        </div>

                        <span>
                            Confirmed
                        </span>

                    </div>

                    <div class="summary-count">

                        <?php
                        echo $confirmed_appointments;
                        ?>

                    </div>

                </div>


                <!-- COMPLETED -->

                <div class="summary-item">

                    <div class="summary-left">

                        <div class="summary-icon">
                            ✅
                        </div>

                        <span>
                            Completed
                        </span>

                    </div>

                    <div class="summary-count">

                        <?php
                        echo $completed_appointments;
                        ?>

                    </div>

                </div>


                <!-- CANCELLED -->

                <div class="summary-item">

                    <div class="summary-left">

                        <div class="summary-icon">
                            ❌
                        </div>

                        <span>
                            Cancelled
                        </span>

                    </div>

                    <div class="summary-count">

                        <?php
                        echo $cancelled_appointments;
                        ?>

                    </div>

                </div>


            </div>


            <!-- ADOPTION -->

            <div class="adoption-box">

                <div>

                    <h3>
                        Adoption Requests
                    </h3>

                    <p>

                        <?php
                        echo $pending_adoptions;
                        ?>

                        pending request(s)
                        waiting for review.

                    </p>

                </div>


                <a
                    href="admin_adoption.php"
                    class="adoption-button"
                >
                    Manage
                </a>

            </div>


        </div>


    </div>


</main>

</div>

</body>

</html>