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
   UPDATE ADOPTION REQUEST
================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_request"])) {

    $request_id = intval($_POST["request_id"] ?? 0);
    $new_status = trim($_POST["status"] ?? "");

    $allowed_statuses = [
        "Pending",
        "Approved",
        "Rejected"
    ];

    if (
        $request_id > 0 &&
        in_array($new_status, $allowed_statuses, true)
    ) {

        /*
         * Get pet ID first
         */
        $stmt = $conn->prepare("
            SELECT pet_id
            FROM adoption_requests
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $request_id);
        $stmt->execute();

        $result = $stmt->get_result();

        $request_data = $result->fetch_assoc();

        $stmt->close();


        if ($request_data) {

            $pet_id = intval($request_data["pet_id"]);


            /*
             * Update request
             */
            $stmt = $conn->prepare("
                UPDATE adoption_requests
                SET status = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "si",
                $new_status,
                $request_id
            );

            $stmt->execute();

            $stmt->close();


            /*
             * If approved, mark pet as Adopted
             */
            if ($new_status === "Approved") {

                $stmt = $conn->prepare("
                    UPDATE adoption_pets
                    SET status = 'Adopted'
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "i",
                    $pet_id
                );

                $stmt->execute();

                $stmt->close();


                /*
                 * Reject other pending requests
                 * for the same pet
                 */
                $stmt = $conn->prepare("
                    UPDATE adoption_requests
                    SET status = 'Rejected'
                    WHERE pet_id = ?
                    AND id != ?
                    AND status = 'Pending'
                ");

                $stmt->bind_param(
                    "ii",
                    $pet_id,
                    $request_id
                );

                $stmt->execute();

                $stmt->close();

            }


            /*
             * If request is rejected/pending,
             * make pet available again when appropriate
             */
            if ($new_status === "Rejected") {

                $stmt = $conn->prepare("
                    SELECT COUNT(*) AS approved_count
                    FROM adoption_requests
                    WHERE pet_id = ?
                    AND status = 'Approved'
                ");

                $stmt->bind_param(
                    "i",
                    $pet_id
                );

                $stmt->execute();

                $result = $stmt->get_result();

                $approved = $result->fetch_assoc();

                $stmt->close();


                if (
                    !$approved ||
                    intval($approved["approved_count"]) === 0
                ) {

                    $stmt = $conn->prepare("
                        UPDATE adoption_pets
                        SET status = 'Available'
                        WHERE id = ?
                    ");

                    $stmt->bind_param(
                        "i",
                        $pet_id
                    );

                    $stmt->execute();

                    $stmt->close();
                }
            }


            $message = "Adoption request updated successfully.";
            $message_type = "success";

        } else {

            $message = "Adoption request not found.";
            $message_type = "error";
        }

    } else {

        $message = "Invalid adoption request status.";
        $message_type = "error";
    }
}


/* ==================================================
   DELETE ADOPTION REQUEST
================================================== */

if (isset($_GET["delete"])) {

    $delete_id = intval($_GET["delete"]);

    if ($delete_id > 0) {

        $stmt = $conn->prepare("
            DELETE FROM adoption_requests
            WHERE id = ?
        ");

        $stmt->bind_param(
            "i",
            $delete_id
        );

        if ($stmt->execute()) {

            $message = "Adoption request deleted successfully.";
            $message_type = "success";

        } else {

            $message = "Unable to delete adoption request.";
            $message_type = "error";
        }

        $stmt->close();
    }
}


/* ==================================================
   STATISTICS
================================================== */

$total_requests = 0;
$pending_requests = 0;
$approved_requests = 0;
$rejected_requests = 0;
$available_pets = 0;


/* Total Requests */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM adoption_requests
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_requests = $row["total"];
}


/* Pending */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM adoption_requests
    WHERE status = 'Pending'
");

if ($result) {

    $row = $result->fetch_assoc();

    $pending_requests = $row["total"];
}


/* Approved */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM adoption_requests
    WHERE status = 'Approved'
");

if ($result) {

    $row = $result->fetch_assoc();

    $approved_requests = $row["total"];
}


/* Rejected */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM adoption_requests
    WHERE status = 'Rejected'
");

if ($result) {

    $row = $result->fetch_assoc();

    $rejected_requests = $row["total"];
}


/* Available Pets */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM adoption_pets
    WHERE status = 'Available'
");

if ($result) {

    $row = $result->fetch_assoc();

    $available_pets = $row["total"];
}


/* ==================================================
   SEARCH
================================================== */

$search = trim($_GET["search"] ?? "");


/* ==================================================
   GET ADOPTION REQUESTS
================================================== */

$requests = [];


if ($search !== "") {

    $search_value = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT
            ar.id,
            ar.message,
            ar.status,
            ar.requested_at,

            ap.id AS pet_id,
            ap.pet_name,
            ap.species,
            ap.breed,
            ap.age,
            ap.gender,
            ap.location,
            ap.image,
            ap.status AS pet_status,

            u.id AS user_id,
            u.name AS user_name,
            u.email AS user_email

        FROM adoption_requests ar

        LEFT JOIN adoption_pets ap
            ON ar.pet_id = ap.id

        LEFT JOIN users u
            ON ar.user_id = u.id

        WHERE
            u.name LIKE ?
            OR u.email LIKE ?
            OR ap.pet_name LIKE ?
            OR ap.species LIKE ?
            OR ap.breed LIKE ?

        ORDER BY ar.id DESC
    ");

    $stmt->bind_param(
        "sssss",
        $search_value,
        $search_value,
        $search_value,
        $search_value,
        $search_value
    );

    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query("
        SELECT
            ar.id,
            ar.message,
            ar.status,
            ar.requested_at,

            ap.id AS pet_id,
            ap.pet_name,
            ap.species,
            ap.breed,
            ap.age,
            ap.gender,
            ap.location,
            ap.image,
            ap.status AS pet_status,

            u.id AS user_id,
            u.name AS user_name,
            u.email AS user_email

        FROM adoption_requests ar

        LEFT JOIN adoption_pets ap
            ON ar.pet_id = ap.id

        LEFT JOIN users u
            ON ar.user_id = u.id

        ORDER BY ar.id DESC
    ");
}


if ($result) {

    while ($row = $result->fetch_assoc()) {

        $requests[] = $row;
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Pet Adoption Requests | PetCare+</title>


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

.action-area {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 18px;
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
   REQUEST PANEL
================================================== */

.request-panel {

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

    vertical-align: middle;
}


/* ==================================================
   PET
================================================== */

.pet-cell {

    display: flex;

    align-items: center;

    gap: 11px;
}


.pet-image {

    width: 48px;
    height: 48px;

    border-radius: 12px;

    object-fit: cover;

    background: #e2f5ff;
}


.pet-image-placeholder {

    width: 48px;
    height: 48px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 12px;

    background: #ffe7f0;

    font-size: 20px;
}


.pet-name {

    font-weight: 600;

    font-size: 12px;
}


.pet-details {

    margin-top: 3px;

    color: #82919b;

    font-size: 9px;

    line-height: 1.5;
}


/* ==================================================
   USER
================================================== */

.user-name {

    font-weight: 600;

    font-size: 11px;
}


.user-email {

    display: block;

    margin-top: 3px;

    color: #82919b;

    font-size: 9px;
}


/* ==================================================
   MESSAGE
================================================== */

.request-message {

    max-width: 230px;

    color: #607785;

    line-height: 1.5;

    font-size: 10px;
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

    margin-top: 7px;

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

@media (max-width: 1200px) {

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


@media (max-width: 650px) {

    .stats {

        grid-template-columns: 1fr;
    }

    .action-area {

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


        <a href="admin_appointments.php">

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


        <a href="admin_adoption.php"
           class="active">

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

            <h1>Pet Adoption Requests</h1>

            <p>
                Review and manage user adoption requests.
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
                        echo $total_requests;
                        ?>
                    </h2>

                    <p>
                        Total Requests
                    </p>

                </div>

                <div class="stat-icon pink">
                    📝
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        <?php
                        echo $pending_requests;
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
                        echo $approved_requests;
                        ?>
                    </h2>

                    <p>
                        Approved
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
                        echo $available_pets;
                        ?>
                    </h2>

                    <p>
                        Pets Available
                    </p>

                </div>

                <div class="stat-icon blue">
                    🐾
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

    <div class="action-area">


        <form
            method="GET"
            action="admin_adoption.php"
            class="search-box"
        >

            <input
                type="text"
                name="search"
                placeholder="Search user, pet or breed..."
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
                    href="admin_adoption.php"
                    class="clear-button"
                >
                    Clear
                </a>

            <?php endif; ?>


        </form>


    </div>


    <!-- ==================================================
         REQUESTS
    ================================================== -->

    <div class="request-panel">


        <div class="panel-header">

            <h2>
                Adoption Requests
            </h2>

            <span>
                <?php
                echo count($requests);
                ?>
                records
            </span>

        </div>


        <div class="table-wrapper">


            <table>


                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Pet</th>

                        <th>Requested By</th>

                        <th>Message</th>

                        <th>Requested Date</th>

                        <th>Status</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($requests) > 0): ?>


                    <?php foreach ($requests as $request): ?>


                        <tr>


                            <td>

                                #<?php
                                echo htmlspecialchars(
                                    $request["id"]
                                );
                                ?>

                            </td>


                            <!-- PET -->

                            <td>


                                <div class="pet-cell">


                                    <?php

                                    $image = trim(
                                        $request["image"] ?? ""
                                    );


                                    if ($image !== ""):

                                        $image_path = $image;


                                        if (
                                            strpos(
                                                $image,
                                                "uploads/"
                                            ) === 0
                                        ) {

                                            $image_path = $image;

                                        }

                                    ?>

                                        <img
                                            src="<?php
                                                echo htmlspecialchars(
                                                    $image_path
                                                );
                                            ?>"
                                            class="pet-image"
                                            alt="Pet"
                                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                        >

                                        <div
                                            class="pet-image-placeholder"
                                            style="display:none;"
                                        >
                                            🐾
                                        </div>

                                    <?php else: ?>

                                        <div
                                            class="pet-image-placeholder"
                                        >
                                            🐾
                                        </div>

                                    <?php endif; ?>


                                    <div>


                                        <div class="pet-name">

                                            <?php
                                            echo htmlspecialchars(
                                                $request["pet_name"]
                                                ?? "Unknown Pet"
                                            );
                                            ?>

                                        </div>


                                        <div class="pet-details">

                                            <?php
                                            echo htmlspecialchars(
                                                $request["species"]
                                                ?? ""
                                            );
                                            ?>

                                            <?php if (!empty($request["breed"])): ?>

                                                •
                                                <?php
                                                echo htmlspecialchars(
                                                    $request["breed"]
                                                );
                                                ?>

                                            <?php endif; ?>


                                            <?php if (!empty($request["age"])): ?>

                                                •
                                                <?php
                                                echo htmlspecialchars(
                                                    $request["age"]
                                                );
                                                ?>
                                                yrs

                                            <?php endif; ?>


                                            <?php if (!empty($request["gender"])): ?>

                                                •
                                                <?php
                                                echo htmlspecialchars(
                                                    $request["gender"]
                                                );
                                                ?>

                                            <?php endif; ?>

                                        </div>


                                    </div>


                                </div>


                            </td>


                            <!-- USER -->

                            <td>

                                <div class="user-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $request["user_name"]
                                        ?? "Unknown User"
                                    );
                                    ?>

                                </div>


                                <span class="user-email">

                                    <?php
                                    echo htmlspecialchars(
                                        $request["user_email"]
                                        ?? ""
                                    );
                                    ?>

                                </span>

                            </td>


                            <!-- MESSAGE -->

                            <td>

                                <div class="request-message">

                                    <?php

                                    $request_message =
                                        trim(
                                            $request["message"]
                                            ?? ""
                                        );


                                    if ($request_message !== "") {

                                        echo nl2br(
                                            htmlspecialchars(
                                                $request_message
                                            )
                                        );

                                    } else {

                                        echo "No message";

                                    }

                                    ?>

                                </div>

                            </td>


                            <!-- DATE -->

                            <td>

                                <?php

                                if (
                                    !empty(
                                        $request["requested_at"]
                                    )
                                ) {

                                    echo date(
                                        "d M Y",
                                        strtotime(
                                            $request["requested_at"]
                                        )
                                    );

                                } else {

                                    echo "—";

                                }

                                ?>

                            </td>


                            <!-- STATUS -->

                            <td>


                                <form
                                    method="POST"
                                    class="status-form"
                                >


                                    <input
                                        type="hidden"
                                        name="request_id"
                                        value="<?php
                                            echo $request["id"];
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
                                            $request["status"]
                                            === "Pending"
                                            ? "selected"
                                            : "";

                                            ?>
                                        >
                                            Pending
                                        </option>


                                        <option
                                            value="Approved"
                                            <?php

                                            echo
                                            $request["status"]
                                            === "Approved"
                                            ? "selected"
                                            : "";

                                            ?>
                                        >
                                            Approved
                                        </option>


                                        <option
                                            value="Rejected"
                                            <?php

                                            echo
                                            $request["status"]
                                            === "Rejected"
                                            ? "selected"
                                            : "";

                                            ?>
                                        >
                                            Rejected
                                        </option>


                                    </select>


                                    <button
                                        type="submit"
                                        name="update_request"
                                        class="update-button"
                                    >
                                        Update
                                    </button>


                                </form>


                            </td>


                            <!-- ACTION -->

                            <td>


                                <a
                                    href="admin_adoption.php?delete=<?php echo $request["id"]; ?>"
                                    class="delete-button"
                                    onclick="return confirm('Are you sure you want to delete this adoption request?');"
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

                            No adoption requests found.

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