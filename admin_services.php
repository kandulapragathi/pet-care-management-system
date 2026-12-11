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
   VARIABLES
================================================== */

$message = "";
$message_type = "";


/* ==================================================
   ADD SERVICE
================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_service"])) {

    $service_name = trim($_POST["service_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = trim($_POST["price"] ?? "");

    if ($service_name === "" || $description === "" || $price === "") {

        $message = "Please fill in all service details.";
        $message_type = "error";

    } elseif (!is_numeric($price) || $price < 0) {

        $message = "Please enter a valid price.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare("
            INSERT INTO services
            (service_name, description, price)
            VALUES (?, ?, ?)
        ");

        $price_value = (float)$price;

        $stmt->bind_param(
            "ssd",
            $service_name,
            $description,
            $price_value
        );

        if ($stmt->execute()) {

            $message = "Service added successfully.";
            $message_type = "success";

        } else {

            $message = "Unable to add service.";
            $message_type = "error";

        }

        $stmt->close();
    }
}


/* ==================================================
   UPDATE SERVICE
================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_service"])) {

    $service_id = intval($_POST["service_id"] ?? 0);
    $service_name = trim($_POST["service_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = trim($_POST["price"] ?? "");

    if (
        $service_id <= 0 ||
        $service_name === "" ||
        $description === "" ||
        $price === ""
    ) {

        $message = "Please fill in all service details.";
        $message_type = "error";

    } elseif (!is_numeric($price) || $price < 0) {

        $message = "Please enter a valid price.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare("
            UPDATE services
            SET service_name = ?,
                description = ?,
                price = ?
            WHERE id = ?
        ");

        $price_value = (float)$price;

        $stmt->bind_param(
            "ssdi",
            $service_name,
            $description,
            $price_value,
            $service_id
        );

        if ($stmt->execute()) {

            $message = "Service updated successfully.";
            $message_type = "success";

        } else {

            $message = "Unable to update service.";
            $message_type = "error";

        }

        $stmt->close();
    }
}


/* ==================================================
   DELETE SERVICE
================================================== */

if (isset($_GET["delete"])) {

    $delete_id = intval($_GET["delete"]);

    if ($delete_id > 0) {

        $stmt = $conn->prepare("
            DELETE FROM services
            WHERE id = ?
        ");

        $stmt->bind_param(
            "i",
            $delete_id
        );

        if ($stmt->execute()) {

            $message = "Service deleted successfully.";
            $message_type = "success";

        } else {

            $message = "Unable to delete service. It may be used by an appointment.";
            $message_type = "error";

        }

        $stmt->close();
    }
}


/* ==================================================
   EDIT SERVICE
================================================== */

$edit_service = null;

if (isset($_GET["edit"])) {

    $edit_id = intval($_GET["edit"]);

    if ($edit_id > 0) {

        $stmt = $conn->prepare("
            SELECT id, service_name, description, price
            FROM services
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param(
            "i",
            $edit_id
        );

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $edit_service = $result->fetch_assoc();
        }

        $stmt->close();
    }
}


/* ==================================================
   SERVICE COUNT
================================================== */

$total_services = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM services
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_services = $row["total"];
}


/* ==================================================
   TOTAL APPOINTMENTS USING SERVICES
================================================== */

$total_service_bookings = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM appointments
    WHERE service_id IS NOT NULL
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_service_bookings = $row["total"];
}


/* ==================================================
   SEARCH
================================================== */

$search = trim($_GET["search"] ?? "");


/* ==================================================
   GET SERVICES
================================================== */

$services = [];

if ($search !== "") {

    $search_value = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT id, service_name, description, price
        FROM services
        WHERE service_name LIKE ?
           OR description LIKE ?
        ORDER BY id DESC
    ");

    $stmt->bind_param(
        "ss",
        $search_value,
        $search_value
    );

    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query("
        SELECT id, service_name, description, price
        FROM services
        ORDER BY id DESC
    ");
}

if ($result) {

    while ($row = $result->fetch_assoc()) {
        $services[] = $row;
    }
}

if (isset($stmt)) {
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Manage Services | PetCare+</title>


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
        repeat(3, 1fr);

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
   ACTION AREA
================================================== */

.action-area {

    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 15px;

    margin-bottom: 18px;

}


.search-box {

    display: flex;

    align-items: center;

    gap: 8px;

}


.search-box input {

    width: 310px;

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


.add-button {

    padding: 12px 19px;

    border-radius: 11px;

    background: #ffe0ed;

    color: #405361;

    text-decoration: none;

    font-size: 12px;

    font-weight: 600;

    cursor: pointer;

    border: none;

}


.add-button:hover,
.search-button:hover {

    transform: translateY(-1px);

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
   FORM PANEL
================================================== */

.form-panel {

    background: white;

    border-radius: 18px;

    border: 1px solid #edf4f8;

    box-shadow:
        0 7px 25px rgba(130,170,190,0.08);

    padding: 22px;

    margin-bottom: 22px;

}


.form-title {

    font-size: 16px;

    margin-bottom: 16px;

}


.form-grid {

    display: grid;

    grid-template-columns:
        1fr 1fr;

    gap: 15px;

}


.form-group.full {

    grid-column: 1 / -1;

}


.form-group label {

    display: block;

    margin-bottom: 7px;

    font-size: 11px;

    font-weight: 600;

    color: #405361;

}


.form-group input,
.form-group textarea {

    width: 100%;

    padding: 11px 13px;

    border: 1px solid #dce9ef;

    border-radius: 10px;

    outline: none;

    font-family: "Poppins", sans-serif;

    font-size: 12px;

    color: #263746;

}


.form-group textarea {

    min-height: 85px;

    resize: vertical;

}


.form-group input:focus,
.form-group textarea:focus {

    border-color: #a9dced;

    box-shadow:
        0 0 0 3px #edf9ff;

}


.form-actions {

    display: flex;

    gap: 9px;

    margin-top: 16px;

}


.save-button {

    padding: 11px 20px;

    border: none;

    border-radius: 10px;

    background: #e2f5ff;

    color: #405361;

    font-family: "Poppins", sans-serif;

    font-size: 11px;

    font-weight: 600;

    cursor: pointer;

}


.cancel-button {

    padding: 11px 18px;

    border-radius: 10px;

    background: #ffe7f0;

    color: #405361;

    text-decoration: none;

    font-size: 11px;

    font-weight: 600;

}


/* ==================================================
   SERVICES PANEL
================================================== */

.services-panel {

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


.service-name {

    font-weight: 600;

}


.service-description {

    color: #71818d;

    max-width: 360px;

    line-height: 1.5;

}


.price {

    font-weight: 600;

    white-space: nowrap;

}


/* ==================================================
   ACTION BUTTONS
================================================== */

.edit-button {

    display: inline-block;

    padding: 7px 11px;

    border-radius: 8px;

    background: #e2f5ff;

    color: #405361;

    text-decoration: none;

    font-size: 9px;

    font-weight: 600;

}


.delete-button {

    display: inline-block;

    margin-left: 5px;

    padding: 7px 11px;

    border-radius: 8px;

    background: #fff0f6;

    color: #6f5360;

    text-decoration: none;

    font-size: 9px;

    font-weight: 600;

}


.edit-button:hover {

    background: #d4effc;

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

@media (max-width: 1000px) {

    .stats {

        grid-template-columns:
            1fr;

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


@media (max-width: 650px) {

    .action-area {

        display: block;

    }

    .search-box {

        width: 100%;

        margin-bottom: 12px;

    }

    .search-box input {

        width: 100%;

    }

    .form-grid {

        grid-template-columns: 1fr;

    }

    .form-group.full {

        grid-column: auto;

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


        <a href="admin_appointments.php">

            <div class="menu-icon">
                📅
            </div>

            <span>
                Appointments
            </span>

        </a>


        <a href="admin_services.php"
           class="active">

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

            <h1>Manage Services</h1>

            <p>
                Add, update and manage PetCare+ services.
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
                        echo $total_services;
                        ?>
                    </h2>

                    <p>
                        Total Services
                    </p>

                </div>

                <div class="stat-icon pink">
                    🩺
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        <?php
                        echo $total_service_bookings;
                        ?>
                    </h2>

                    <p>
                        Service Bookings
                    </p>

                </div>

                <div class="stat-icon blue">
                    📅
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        PetCare+
                    </h2>

                    <p>
                        Service Management
                    </p>

                </div>

                <div class="stat-icon pink">
                    ⚙️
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
         SEARCH + ADD
================================================== -->

    <div class="action-area">


        <form
            method="GET"
            action="admin_services.php"
            class="search-box"
        >

            <input
                type="text"
                name="search"
                placeholder="Search services..."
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
                    href="admin_services.php"
                    class="clear-button"
                >
                    Clear
                </a>

            <?php endif; ?>


        </form>


        <a
            href="admin_services.php#service-form"
            class="add-button"
        >
            + Add Service
        </a>


    </div>


    <!-- ==================================================
         ADD / EDIT FORM
================================================== -->

    <div
        class="form-panel"
        id="service-form"
    >


        <div class="form-title">

            <?php if ($edit_service): ?>

                Edit Service

            <?php else: ?>

                Add New Service

            <?php endif; ?>

        </div>


        <form
            method="POST"
            action="admin_services.php"
        >


            <?php if ($edit_service): ?>


                <input
                    type="hidden"
                    name="service_id"
                    value="<?php
                        echo $edit_service["id"];
                    ?>"
                >


            <?php endif; ?>


            <div class="form-grid">


                <div class="form-group">

                    <label>
                        Service Name
                    </label>

                    <input
                        type="text"
                        name="service_name"
                        placeholder="Example: Veterinary Consultation"
                        value="<?php

                        echo htmlspecialchars(
                            $edit_service["service_name"]
                            ?? ""
                        );

                        ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Price
                    </label>

                    <input
                        type="number"
                        name="price"
                        step="0.01"
                        min="0"
                        placeholder="Enter price"
                        value="<?php

                        echo htmlspecialchars(
                            $edit_service["price"]
                            ?? ""
                        );

                        ?>"
                        required
                    >

                </div>


                <div class="form-group full">

                    <label>
                        Description
                    </label>

                    <textarea
                        name="description"
                        placeholder="Describe the service..."
                        required
                    ><?php

                    echo htmlspecialchars(
                        $edit_service["description"]
                        ?? ""
                    );

                    ?></textarea>

                </div>


            </div>


            <div class="form-actions">


                <?php if ($edit_service): ?>


                    <button
                        type="submit"
                        name="update_service"
                        class="save-button"
                    >
                        Update Service
                    </button>


                    <a
                        href="admin_services.php"
                        class="cancel-button"
                    >
                        Cancel
                    </a>


                <?php else: ?>


                    <button
                        type="submit"
                        name="add_service"
                        class="save-button"
                    >
                        Add Service
                    </button>


                <?php endif; ?>


            </div>


        </form>


    </div>


    <!-- ==================================================
         SERVICES TABLE
================================================== -->

    <div class="services-panel">


        <div class="panel-header">

            <h2>
                Available Services
            </h2>

            <span>
                <?php
                echo count($services);
                ?>
                records
            </span>

        </div>


        <div class="table-wrapper">


            <table>


                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Service</th>

                        <th>Description</th>

                        <th>Price</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($services) > 0): ?>


                    <?php foreach ($services as $service): ?>


                        <tr>


                            <td>

                                #<?php
                                echo htmlspecialchars(
                                    $service["id"]
                                );
                                ?>

                            </td>


                            <td>

                                <div class="service-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $service["service_name"]
                                    );
                                    ?>

                                </div>

                            </td>


                            <td>

                                <div class="service-description">

                                    <?php
                                    echo htmlspecialchars(
                                        $service["description"]
                                    );
                                    ?>

                                </div>

                            </td>


                            <td>

                                <div class="price">

                                    ₹<?php
                                    echo number_format(
                                        (float)$service["price"],
                                        2
                                    );
                                    ?>

                                </div>

                            </td>


                            <td>


                                <a
                                    href="admin_services.php?edit=<?php echo $service["id"]; ?>#service-form"
                                    class="edit-button"
                                >
                                    Edit
                                </a>


                                <a
                                    href="admin_services.php?delete=<?php echo $service["id"]; ?>"
                                    class="delete-button"
                                    onclick="return confirm('Are you sure you want to delete this service?');"
                                >
                                    Delete
                                </a>


                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="5"
                            class="empty"
                        >

                            No services found.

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