<?php
session_start();
require_once "db.php";

/* ==================================================
   ADMIN ACCESS
================================================== */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    echo "<h2 style='text-align:center;margin-top:100px;font-family:Arial;'>Access Denied</h2>";
    exit();
}


/* ==================================================
   UPDATE APPOINTMENT STATUS
================================================== */

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $appointment_id = intval($_POST["appointment_id"] ?? 0);
    $new_status = trim($_POST["status"] ?? "");

    $allowed_statuses = [
        "Pending",
        "Confirmed",
        "Completed",
        "Cancelled"
    ];

    if (
        $appointment_id > 0 &&
        in_array($new_status, $allowed_statuses, true)
    ) {

        $stmt = $conn->prepare("
            UPDATE appointments
            SET status = ?
            WHERE id = ?
        ");

        $stmt->bind_param(
            "si",
            $new_status,
            $appointment_id
        );

        if ($stmt->execute()) {

            $message = "Appointment status updated successfully.";
            $message_type = "success";

        } else {

            $message = "Unable to update appointment.";
            $message_type = "error";

        }

        $stmt->close();

    } else {

        $message = "Invalid appointment status.";
        $message_type = "error";

    }
}


/* ==================================================
   DELETE APPOINTMENT
================================================== */

if (isset($_GET["delete"])) {

    $delete_id = intval($_GET["delete"]);

    if ($delete_id > 0) {

        $stmt = $conn->prepare("
            DELETE FROM appointments
            WHERE id = ?
        ");

        $stmt->bind_param(
            "i",
            $delete_id
        );

        if ($stmt->execute()) {

            $message = "Appointment deleted successfully.";
            $message_type = "success";

        } else {

            $message = "Unable to delete appointment.";
            $message_type = "error";

        }

        $stmt->close();
    }
}


/* ==================================================
   APPOINTMENT COUNTS
================================================== */

$total_appointments = 0;
$pending_appointments = 0;
$confirmed_appointments = 0;
$completed_appointments = 0;
$cancelled_appointments = 0;


/* Total */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_appointments = $row["total"];
}


/* Status counts */

$result = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM appointments
    GROUP BY status
");

if ($result) {

    while ($row = $result->fetch_assoc()) {

        if ($row["status"] === "Pending") {
            $pending_appointments = $row["total"];
        }

        if ($row["status"] === "Confirmed") {
            $confirmed_appointments = $row["total"];
        }

        if ($row["status"] === "Completed") {
            $completed_appointments = $row["total"];
        }

        if ($row["status"] === "Cancelled") {
            $cancelled_appointments = $row["total"];
        }
    }
}


/* ==================================================
   SEARCH
================================================== */

$search = trim($_GET["search"] ?? "");


/* ==================================================
   GET APPOINTMENTS
================================================== */

$appointments = [];


if ($search !== "") {

    $search_value = "%" . $search . "%";

    $search_stmt = $conn->prepare("
        SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            u.name AS user_name,
            u.email AS user_email,
            p.pet_name,
            s.service_name
        FROM appointments a
        LEFT JOIN users u
            ON a.user_id = u.id
        LEFT JOIN pets p
            ON a.pet_id = p.id
        LEFT JOIN services s
            ON a.service_id = s.id
        WHERE
            u.name LIKE ?
            OR u.email LIKE ?
            OR p.pet_name LIKE ?
            OR s.service_name LIKE ?
        ORDER BY a.id DESC
    ");

    if ($search_stmt) {
        $search_stmt->bind_param(
            "ssss",
            $search_value,
            $search_value,
            $search_value,
            $search_value
        );

        if ($search_stmt->execute()) {
            $result = $search_stmt->get_result();
        } else {
            $result = false;
        }
    } else {
        $result = false;
    }

} else {

    $result = $conn->query("
        SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            u.name AS user_name,
            u.email AS user_email,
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
    ");
}


if ($result) {

    while ($row = $result->fetch_assoc()) {

        $appointments[] = $row;

    }
}

if (isset($search_stmt) && $search_stmt instanceof mysqli_stmt) {
    $search_stmt->close();
    unset($search_stmt);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Manage Appointments | PetCare+</title>


<link rel="preconnect"
      href="https://fonts.googleapis.com">

<link rel="preconnect"
      href="https://fonts.gstatic.com"
      crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
      rel="stylesheet">


<style>

/* ==================================================
   RESET
================================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


/* ==================================================
   BODY
================================================== */

body {

    font-family: "Poppins", sans-serif;

    background: #f8fbff;

    color: #263746;

}


/* ==================================================
   LAYOUT
================================================== */

.dashboard {

    display: flex;

    min-height: 100vh;

}


/* ==================================================
   SIDEBAR
================================================== */

.sidebar {

    width: 255px;

    position: fixed;

    left: 0;
    top: 0;
    bottom: 0;

    padding: 25px 16px;

    overflow-y: auto;

    background:
        linear-gradient(
            180deg,
            #ffe3ee 0%,
            #e4f5ff 100%
        );

    border-right: 1px solid #dcecf5;

}


.logo {

    text-align: center;

    margin-bottom: 35px;

}


.logo-icon {

    width: 55px;
    height: 55px;

    margin: auto;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 16px;

    background: white;

    font-size: 27px;

    box-shadow:
        0 5px 18px rgba(150,180,200,0.15);

}


.logo h2 {

    margin-top: 10px;

    font-size: 20px;

}


.logo p {

    margin-top: 3px;

    font-size: 11px;

    color: #71818d;

}


.menu-title {

    margin: 20px 12px 8px;

    font-size: 10px;

    font-weight: 600;

    color: #71818d;

    text-transform: uppercase;

    letter-spacing: 1px;

}


.menu a {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 12px 13px;

    margin-bottom: 5px;

    border-radius: 12px;

    text-decoration: none;

    color: #405361;

    font-size: 13px;

    font-weight: 500;

    transition: 0.25s;

}


.menu a:hover {

    background: rgba(255,255,255,0.8);

    transform: translateX(3px);

}


.menu a.active {

    background: white;

    color: #263746;

    box-shadow:
        0 5px 18px rgba(130,170,190,0.14);

}


.menu-icon {

    width: 28px;
    height: 28px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 8px;

    background: #f5faff;

    font-size: 15px;

}


.logout {

    margin-top: 25px;

}


/* ==================================================
   MAIN
================================================== */

.main {

    margin-left: 255px;

    width: calc(100% - 255px);

    padding: 28px 35px;

}


/* ==================================================
   TOP BAR
================================================== */

.topbar {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 28px;

}


.title h1 {

    font-size: 26px;

}


.title p {

    margin-top: 5px;

    font-size: 13px;

    color: #7b8b96;

}


.admin-profile {

    display: flex;

    align-items: center;

    gap: 10px;

    background: white;

    padding: 8px 15px 8px 8px;

    border-radius: 14px;

    box-shadow:
        0 5px 20px rgba(130,170,190,0.10);

}


.avatar {

    width: 38px;
    height: 38px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: #e1f4ff;

}


.admin-profile strong {

    display: block;

    font-size: 13px;

}


.admin-profile small {

    font-size: 10px;

    color: #82919b;

}


/* ==================================================
   STATISTICS
================================================== */

.stats {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 17px;

    margin-bottom: 25px;

}


.stat-card {

    background: white;

    padding: 20px;

    border-radius: 18px;

    border: 1px solid #edf4f8;

    box-shadow:
        0 7px 25px rgba(130,170,190,0.10);

}


.stat-card-inner {

    display: flex;

    justify-content: space-between;

    align-items: center;

}


.stat-card h2 {

    font-size: 27px;

}


.stat-card p {

    margin-top: 4px;

    font-size: 11px;

    color: #82919b;

}


.stat-icon {

    width: 45px;
    height: 45px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 13px;

    font-size: 20px;

}


.pink {

    background: #ffe7f0;

}


.blue {

    background: #e2f5ff;

}


/* ==================================================
   SEARCH
================================================== */

.search-area {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 17px;

}


.search-box {

    display: flex;

    align-items: center;

    gap: 8px;

}


.search-box input {

    width: 330px;

    padding: 12px 14px;

    border: 1px solid #dce9ef;

    border-radius: 11px;

    outline: none;

    font-family: "Poppins", sans-serif;

    font-size: 12px;

    background: white;

}


.search-box input:focus {

    border-color: #a9dced;

    box-shadow:
        0 0 0 3px #edf9ff;

}


.search-button {

    padding: 12px 17px;

    border: none;

    border-radius: 11px;

    background: #e2f5ff;

    color: #405361;

    font-family: "Poppins", sans-serif;

    font-size: 12px;

    font-weight: 600;

    cursor: pointer;

}


.clear-button {

    padding: 12px 15px;

    border-radius: 11px;

    background: #ffe7f0;

    color: #405361;

    text-decoration: none;

    font-size: 12px;

}


/* ==================================================
   MESSAGE
================================================== */

.message {

    padding: 13px 16px;

    margin-bottom: 18px;

    border-radius: 11px;

    font-size: 12px;

}


.message.success {

    background: #e8f7ff;

    border: 1px solid #c9eaf8;

}


.message.error {

    background: #fff0f6;

    border: 1px solid #f3cadb;

}


/* ==================================================
   APPOINTMENT PANEL
================================================== */

.appointment-panel {

    background: white;

    border-radius: 18px;

    border: 1px solid #edf4f8;

    box-shadow:
        0 7px 25px rgba(130,170,190,0.08);

    overflow: hidden;

}


.panel-header {

    padding: 19px 22px;

    border-bottom: 1px solid #eef4f7;

    display: flex;

    justify-content: space-between;

    align-items: center;

}


.panel-header h2 {

    font-size: 16px;

}


.panel-header span {

    font-size: 11px;

    color: #82919b;

}


.table-wrapper {

    overflow-x: auto;

}


table {

    width: 100%;

    border-collapse: collapse;

}


th {

    padding: 14px 18px;

    text-align: left;

    font-size: 10px;

    font-weight: 600;

    color: #71818d;

    background: #fbfdff;

}


td {

    padding: 15px 18px;

    border-top: 1px solid #f0f5f8;

    font-size: 11px;

}


.user-name {

    font-weight: 600;

}


.user-email {

    display: block;

    margin-top: 2px;

    color: #82919b;

    font-size: 9px;

}


.pet-name {

    font-weight: 600;

}


.service-name {

    color: #607785;

}


/* ==================================================
   DATE / TIME
================================================== */

.date {

    font-weight: 500;

}


.time {

    display: block;

    margin-top: 2px;

    color: #82919b;

    font-size: 9px;

}


/* ==================================================
   STATUS
================================================== */

.status-form {

    display: flex;

    align-items: center;

    gap: 5px;

}


.status-select {

    padding: 7px 8px;

    border-radius: 8px;

    border: 1px solid #dce9ef;

    background: white;

    outline: none;

    font-family: "Poppins", sans-serif;

    font-size: 9px;

    color: #405361;

}


.update-button {

    padding: 7px 9px;

    border: none;

    border-radius: 8px;

    background: #e2f5ff;

    color: #405361;

    font-family: "Poppins", sans-serif;

    font-size: 9px;

    font-weight: 600;

    cursor: pointer;

}


/* ==================================================
   DELETE
================================================== */

.delete-button {

    display: inline-block;

    margin-top: 6px;

    padding: 6px 9px;

    border-radius: 8px;

    background: #fff0f6;

    color: #6f5360;

    text-decoration: none;

    font-size: 9px;

    font-weight: 600;

}


.delete-button:hover {

    background: #ffe1ed;

}


/* ==================================================
   EMPTY
================================================== */

.empty {

    text-align: center;

    padding: 50px 20px;

    color: #82919b;

    font-size: 12px;

}


/* ==================================================
   RESPONSIVE
================================================== */

@media (max-width: 1100px) {

    .stats {

        grid-template-columns:
            repeat(2, 1fr);

    }

}


@media (max-width: 800px) {

    .sidebar {

        width: 75px;

        padding: 20px 9px;

    }

    .logo h2,
    .logo p,
    .menu-title,
    .menu a span {

        display: none;

    }

    .menu a {

        justify-content: center;

    }

    .main {

        margin-left: 75px;

        width: calc(100% - 75px);

        padding: 22px;

    }

    .admin-profile {

        display: none;

    }

}


@media (max-width: 600px) {

    .stats {

        grid-template-columns: 1fr;

    }

    .search-area {

        display: block;

    }

    .search-box {

        width: 100%;

    }

    .search-box input {

        width: 100%;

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

        <h2>PetCare+</h2>

        <p>Administration Panel</p>

    </div>


    <div class="menu-title">
        Main
    </div>


    <div class="menu">

        <a href="admin.php">

            <div class="menu-icon">
                📊
            </div>

            <span>
                Admin Dashboard
            </span>

        </a>

    </div>


    <div class="menu-title">
        Management
    </div>


    <div class="menu">


        <a href="admin_users.php">

            <div class="menu-icon">
                👥
            </div>

            <span>
                Manage Users
            </span>

        </a>


        <a href="pets.php">

            <div class="menu-icon">
                🐾
            </div>

            <span>
                Manage Pets
            </span>

        </a>


        <a href="admin_appointments.php"
           class="active">

            <div class="menu-icon">
                📅
            </div>

            <span>
                Appointments
            </span>

        </a>


        <a href="admin_services.php">

            <div class="menu-icon">
                🩺
            </div>

            <span>
                Services
            </span>

        </a>


        <a href="admin_adoption.php">

            <div class="menu-icon">
                🏠
            </div>

            <span>
                Adoption Requests
            </span>

        </a>


    </div>


    <div class="menu-title">
        Analytics
    </div>


    <div class="menu">

        <a href="admin_analytics.php">

            <div class="menu-icon">
                📈
            </div>

            <span>
                AI Analytics
            </span>

        </a>

    </div>


    <div class="menu logout">

        <a href="logout.php">

            <div class="menu-icon">
                🚪
            </div>

            <span>
                Logout
            </span>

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

            <h1>Manage Appointments</h1>

            <p>
                View and manage all pet care appointments.
            </p>

        </div>


        <div class="admin-profile">

            <div class="avatar">
                👤
            </div>

            <div>

                <strong>

                    <?php
                    echo htmlspecialchars(
                        $_SESSION["user_name"] ?? "Admin"
                    );
                    ?>

                </strong>

                <small>
                    Administrator
                </small>

            </div>

        </div>

    </div>


    <!-- ==================================================
         STATISTICS
    ================================================== -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        <?php
                        echo $total_appointments;
                        ?>
                    </h2>

                    <p>
                        Total Appointments
                    </p>

                </div>

                <div class="stat-icon pink">
                    📅
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        <?php
                        echo $pending_appointments;
                        ?>
                    </h2>

                    <p>
                        Pending
                    </p>

                </div>

                <div class="stat-icon blue">
                    ⏳
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        <?php
                        echo $confirmed_appointments;
                        ?>
                    </h2>

                    <p>
                        Confirmed
                    </p>

                </div>

                <div class="stat-icon pink">
                    ✓
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        <?php
                        echo $completed_appointments;
                        ?>
                    </h2>

                    <p>
                        Completed
                    </p>

                </div>

                <div class="stat-icon blue">
                    ✔
                </div>

            </div>

        </div>


    </div>


    <!-- ==================================================
         MESSAGE
    ================================================== -->

    <?php if ($message !== ""): ?>

        <div class="message <?php echo $message_type; ?>">

            <?php
            echo htmlspecialchars($message);
            ?>

        </div>

    <?php endif; ?>


    <!-- ==================================================
         SEARCH
    ================================================== -->

    <div class="search-area">


        <form
            method="GET"
            action="admin_appointments.php"
            class="search-box"
        >

            <input
                type="text"
                name="search"
                placeholder="Search user, pet or service..."
                value="<?php
                    echo htmlspecialchars($search);
                ?>"
            >


            <button
                type="submit"
                class="search-button"
            >
                Search
            </button>


            <?php if ($search !== ""): ?>

                <a
                    href="admin_appointments.php"
                    class="clear-button"
                >
                    Clear
                </a>

            <?php endif; ?>


        </form>


    </div>


    <!-- ==================================================
         APPOINTMENTS TABLE
    ================================================== -->

    <div class="appointment-panel">


        <div class="panel-header">

            <h2>
                All Appointments
            </h2>

            <span>
                <?php
                echo count($appointments);
                ?>
                records
            </span>

        </div>


        <div class="table-wrapper">


            <table>


                <thead>

                    <tr>

                        <th>ID</th>

                        <th>User</th>

                        <th>Pet</th>

                        <th>Service</th>

                        <th>Date & Time</th>

                        <th>Status</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($appointments) > 0): ?>


                    <?php foreach ($appointments as $appointment): ?>


                        <tr>


                            <td>

                                #<?php
                                echo htmlspecialchars(
                                    $appointment["id"]
                                );
                                ?>

                            </td>


                            <td>

                                <div class="user-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $appointment["user_name"]
                                        ?? "Unknown"
                                    );
                                    ?>

                                </div>


                                <span class="user-email">

                                    <?php
                                    echo htmlspecialchars(
                                        $appointment["user_email"]
                                        ?? ""
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <div class="pet-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $appointment["pet_name"]
                                        ?? "Unknown"
                                    );
                                    ?>

                                </div>

                            </td>


                            <td>

                                <span class="service-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $appointment["service_name"]
                                        ?? "Unknown Service"
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <div class="date">

                                    <?php

                                    if (
                                        !empty(
                                            $appointment[
                                                "appointment_date"
                                            ]
                                        )
                                    ) {

                                        echo date(
                                            "d M Y",
                                            strtotime(
                                                $appointment[
                                                    "appointment_date"
                                                ]
                                            )
                                        );

                                    } else {

                                        echo "—";

                                    }

                                    ?>

                                </div>


                                <span class="time">

                                    <?php
                                    echo htmlspecialchars(
                                        $appointment[
                                            "appointment_time"
                                        ] ?? ""
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>


                                <form
                                    method="POST"
                                    class="status-form"
                                >


                                    <input
                                        type="hidden"
                                        name="appointment_id"
                                        value="<?php
                                            echo $appointment["id"];
                                        ?>"
                                    >


                                    <select
                                        name="status"
                                        class="status-select"
                                    >


                                        <option
                                            value="Pending"
                                            <?php
                                            echo
                                            $appointment["status"]
                                            === "Pending"
                                            ? "selected"
                                            : "";
                                            ?>
                                        >
                                            Pending
                                        </option>


                                        <option
                                            value="Confirmed"
                                            <?php
                                            echo
                                            $appointment["status"]
                                            === "Confirmed"
                                            ? "selected"
                                            : "";
                                            ?>
                                        >
                                            Confirmed
                                        </option>


                                        <option
                                            value="Completed"
                                            <?php
                                            echo
                                            $appointment["status"]
                                            === "Completed"
                                            ? "selected"
                                            : "";
                                            ?>
                                        >
                                            Completed
                                        </option>


                                        <option
                                            value="Cancelled"
                                            <?php
                                            echo
                                            $appointment["status"]
                                            === "Cancelled"
                                            ? "selected"
                                            : "";
                                            ?>
                                        >
                                            Cancelled
                                        </option>


                                    </select>


                                    <button
                                        type="submit"
                                        name="update_status"
                                        class="update-button"
                                    >
                                        Update
                                    </button>


                                </form>


                            </td>


                            <td>


                                <a
                                    href="admin_appointments.php?delete=<?php echo $appointment["id"]; ?>"
                                    class="delete-button"
                                    onclick="return confirm('Are you sure you want to delete this appointment?');"
                                >
                                    Delete
                                </a>


                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="7"
                            class="empty"
                        >

                            No appointments found.

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>


            </table>


        </div>


    </div>


</main>


</div>


</body>

</html>