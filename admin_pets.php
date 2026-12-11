<?php
session_start();
include "db.php";

/* --------------------------------------------------
   ADMIN ACCESS
-------------------------------------------------- */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    echo "Access Denied";
    exit();
}

/* --------------------------------------------------
   SEARCH
-------------------------------------------------- */

$search = "";

if (isset($_GET["search"])) {
    $search = trim($_GET["search"]);
}

/* --------------------------------------------------
   DELETE PET
-------------------------------------------------- */

if (isset($_GET["delete"])) {

    $pet_id = intval($_GET["delete"]);

    if ($pet_id > 0) {

        $delete = $conn->prepare(
            "DELETE FROM pets WHERE id = ?"
        );

        $delete->bind_param("i", $pet_id);

        if ($delete->execute()) {

            $delete->close();

            header("Location: admin.php?success=deleted");
            exit();

        }

        $delete->close();
    }
}

/* --------------------------------------------------
   STATISTICS
-------------------------------------------------- */

$total_pets = 0;
$total_dogs = 0;
$total_cats = 0;
$total_other = 0;


/* Total Pets */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM pets
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_pets = (int)$row["total"];
}


/* Dogs */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM pets
    WHERE LOWER(species) = 'dog'
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_dogs = (int)$row["total"];
}


/* Cats */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM pets
    WHERE LOWER(species) = 'cat'
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_cats = (int)$row["total"];
}


$total_other =
    $total_pets -
    $total_dogs -
    $total_cats;


if ($total_other < 0) {
    $total_other = 0;
}


/* --------------------------------------------------
   GET PETS
-------------------------------------------------- */

if ($search !== "") {

    $search_value = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT
            p.id,
            p.pet_name,
            p.species,
            p.breed,
            p.age,
            p.pet_image,
            p.ai_predicted_breed,
            u.name AS owner_name,
            u.email AS owner_email
        FROM pets p
        LEFT JOIN users u
            ON p.user_id = u.id
        WHERE
            p.pet_name LIKE ?
            OR p.species LIKE ?
            OR p.breed LIKE ?
            OR p.ai_predicted_breed LIKE ?
            OR u.name LIKE ?
            OR u.email LIKE ?
        ORDER BY p.id DESC
    ");

    $stmt->bind_param(
        "ssssss",
        $search_value,
        $search_value,
        $search_value,
        $search_value,
        $search_value,
        $search_value
    );

    $stmt->execute();

    $pets = $stmt->get_result();

    $stmt->close();

} else {

    $pets = $conn->query("
        SELECT
            p.id,
            p.pet_name,
            p.species,
            p.breed,
            p.age,
            p.pet_image,
            p.ai_predicted_breed,
            u.name AS owner_name,
            u.email AS owner_email
        FROM pets p
        LEFT JOIN users u
            ON p.user_id = u.id
        ORDER BY p.id DESC
    ");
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

<title>Manage Pets | PetCare+ Admin</title>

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


/* MENU */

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

    margin-bottom: 20px;
}

.panel-header h2 {

    font-size: 18px;

    font-weight: 600;
}


/* --------------------------------------------------
   SEARCH
-------------------------------------------------- */

.search-box {

    display: flex;

    gap: 10px;

    margin-bottom: 20px;
}

.search-box input {

    flex: 1;

    padding: 11px 14px;

    border: 1px solid #e3e8ed;

    border-radius: 11px;

    font-family: 'Poppins', sans-serif;

    font-size: 12px;

    outline: none;
}

.search-box input:focus {

    border-color: #bde7fa;
}

.search-box button {

    border: none;

    background: #e1f4ff;

    color: #52606d;

    padding: 0 18px;

    border-radius: 11px;

    font-family: 'Poppins', sans-serif;

    font-size: 12px;

    font-weight: 600;

    cursor: pointer;
}

.clear-search {

    display: flex;

    align-items: center;

    padding: 0 14px;

    border-radius: 11px;

    background: #ffe3ee;

    color: #52606d;

    text-decoration: none;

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

    min-width: 900px;
}

th {

    text-align: left;

    font-size: 11px;

    font-weight: 600;

    color: #7c8994;

    padding: 12px 10px;

    border-bottom:
        1px solid #edf0f3;
}

td {

    padding: 13px 10px;

    font-size: 12px;

    border-bottom:
        1px solid #f0f2f4;

    vertical-align: middle;
}


/* --------------------------------------------------
   PET IMAGE
-------------------------------------------------- */

.pet-image {

    width: 48px;
    height: 48px;

    border-radius: 12px;

    object-fit: cover;

    background: #f1f6fa;

    display: block;
}

.no-image {

    width: 48px;
    height: 48px;

    border-radius: 12px;

    background: #ffe3ee;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 20px;
}


/* PET NAME */

.pet-name {

    font-weight: 600;

    color: #263746;
}

.owner-name {

    font-weight: 500;

    color: #52606d;
}

.owner-email {

    font-size: 10px;

    color: #8a96a0;

    margin-top: 2px;
}


/* AI */

.ai-badge {

    display: inline-block;

    background: #e1f4ff;

    color: #39718b;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: 500;
}

.no-ai {

    color: #9aa5ae;

    font-size: 10px;
}


/* DELETE */

.delete-btn {

    display: inline-block;

    text-decoration: none;

    background: #ffe5e5;

    color: #a65353;

    padding: 7px 11px;

    border-radius: 9px;

    font-size: 10px;

    font-weight: 600;
}


/* --------------------------------------------------
   EMPTY
-------------------------------------------------- */

.empty {

    text-align: center;

    padding: 45px 20px;

    color: #8a96a0;
}

.empty-icon {

    font-size: 40px;

    margin-bottom: 10px;
}

.empty h3 {

    font-size: 15px;

    color: #52606d;

    margin-bottom: 4px;
}

.empty p {

    font-size: 11px;
}


/* --------------------------------------------------
   SUCCESS
-------------------------------------------------- */

.success-message {

    background: #e4f7ee;

    color: #3d8061;

    padding: 11px 15px;

    border-radius: 11px;

    font-size: 12px;

    margin-bottom: 18px;
}


/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 1200px) {

    .stats {

        grid-template-columns:
            repeat(2, 1fr);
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


        <a href="admin.php">

            <div class="menu-icon">
                📊
            </div>

            <span>Admin Dashboard</span>

        </a>


        <a href="admin_users.php">

            <div class="menu-icon">
                👥
            </div>

            <span>Manage Users</span>

        </a>


        <!--
            IMPORTANT:
            Manage Pets ALWAYS opens admin_pets.php
        -->

        <a
            href="admin_pets.php"
            class="active"
        >

            <div class="menu-icon">
                🐾
            </div>

            <span>Manage Pets</span>

        </a>


        <a href="admin_appointments.php">

            <div class="menu-icon">
                📅
            </div>

            <span>Appointments</span>

        </a>


        <a href="admin_services.php">

            <div class="menu-icon">
                🩺
            </div>

            <span>Services</span>

        </a>


        <a href="admin_adoption.php">

            <div class="menu-icon">
                🏠
            </div>

            <span>Adoption Requests</span>

        </a>


        <a href="admin_analytics.php">

            <div class="menu-icon">
                🤖
            </div>

            <span>AI Analytics</span>

        </a>


        <a href="logout.php">

            <div class="menu-icon">
                🚪
            </div>

            <span>Logout</span>

        </a>


    </nav>

</aside>


<!-- ==================================================
     MAIN
================================================== -->

<main class="main">


    <div class="topbar">

        <div class="title">

            <h1>Manage Pets</h1>

            <p>View and manage all registered pets</p>

        </div>


        <div class="admin-profile">

            <div class="avatar">
                👤
            </div>

            <span>

                <?php

                echo htmlspecialchars(
                    $_SESSION["user_name"] ?? "Admin"
                );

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

            <div class="stat-icon blue">
                🐶
            </div>

            <div class="stat-info">

                <h3>
                    <?php echo $total_dogs; ?>
                </h3>

                <p>Dogs</p>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon pink">
                🐱
            </div>

            <div class="stat-info">

                <h3>
                    <?php echo $total_cats; ?>
                </h3>

                <p>Cats</p>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                🐾
            </div>

            <div class="stat-info">

                <h3>
                    <?php echo $total_other; ?>
                </h3>

                <p>Other Pets</p>

            </div>

        </div>


    </div>


    <!-- ==================================================
         PETS PANEL
    ================================================== -->

    <div class="panel">


        <div class="panel-header">

            <h2>Registered Pets</h2>

        </div>


        <?php

        if (
            isset($_GET["success"]) &&
            $_GET["success"] === "deleted"
        ):

        ?>

            <div class="success-message">

                Pet has been deleted successfully.

            </div>

        <?php endif; ?>


        <!-- SEARCH -->

        <form
            method="GET"
            action="admin_pets.php"
            class="search-box"
        >

            <input
                type="text"
                name="search"
                placeholder="Search pet, breed, owner or AI prediction..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">
                Search
            </button>


            <?php if ($search !== ""): ?>

                <a
                    href="admin_pets.php"
                    class="clear-search"
                >
                    Clear
                </a>

            <?php endif; ?>


        </form>


        <!-- ==================================================
             PET TABLE
        ================================================== -->

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>Pet</th>

                        <th>Owner</th>

                        <th>Species</th>

                        <th>Breed</th>

                        <th>Age</th>

                        <th>AI Prediction</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>


                <?php

                if (
                    $pets &&
                    $pets->num_rows > 0
                ) {

                    while (
                        $pet = $pets->fetch_assoc()
                    ) {

                ?>


                    <tr>


                        <!-- PET -->

                        <td>

                            <?php

                            $image_path = "";

                            if (
                                !empty(
                                    $pet["pet_image"]
                                )
                            ) {

                                $image_path =
                                    "uploads/pets/" .
                                    $pet["pet_image"];
                            }

                            ?>


                            <?php

                            if (
                                $image_path !== "" &&
                                file_exists($image_path)
                            ) {

                            ?>

                                <img
                                    src="<?php
                                        echo htmlspecialchars(
                                            $image_path
                                        );
                                    ?>"
                                    class="pet-image"
                                    alt="Pet"
                                >

                            <?php

                            } else {

                            ?>

                                <div class="no-image">
                                    🐾
                                </div>

                            <?php

                            }

                            ?>


                            <div style="margin-top:6px;">

                                <div class="pet-name">

                                    <?php

                                    echo htmlspecialchars(
                                        $pet["pet_name"]
                                    );

                                    ?>

                                </div>

                            </div>

                        </td>


                        <!-- OWNER -->

                        <td>

                            <div class="owner-name">

                                <?php

                                echo htmlspecialchars(
                                    $pet["owner_name"]
                                    ?? "Unknown"
                                );

                                ?>

                            </div>


                            <div class="owner-email">

                                <?php

                                echo htmlspecialchars(
                                    $pet["owner_email"]
                                    ?? ""
                                );

                                ?>

                            </div>

                        </td>


                        <!-- SPECIES -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $pet["species"]
                                ?? "-"
                            );

                            ?>

                        </td>


                        <!-- BREED -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $pet["breed"]
                                ?? "-"
                            );

                            ?>

                        </td>


                        <!-- AGE -->

                        <td>

                            <?php

                            echo htmlspecialchars(
                                $pet["age"]
                                ?? "-"
                            );

                            ?>

                        </td>


                        <!-- AI -->

                        <td>

                            <?php

                            if (
                                !empty(
                                    $pet["ai_predicted_breed"]
                                )
                            ) {

                            ?>

                                <span class="ai-badge">

                                    🤖

                                    <?php

                                    echo htmlspecialchars(
                                        $pet["ai_predicted_breed"]
                                    );

                                    ?>

                                </span>

                            <?php

                            } else {

                            ?>

                                <span class="no-ai">
                                    Not predicted
                                </span>

                            <?php

                            }

                            ?>

                        </td>


                        <!-- DELETE -->

                        <td>

                            <a
                                href="admin_pets.php?delete=<?php echo (int)$pet["id"]; ?>"
                                class="delete-btn"
                                onclick="return confirm('Are you sure you want to delete this pet?');"
                            >
                                Delete
                            </a>

                        </td>


                    </tr>


                <?php

                    }

                } else {

                ?>


                    <tr>

                        <td colspan="7">

                            <div class="empty">

                                <div class="empty-icon">
                                    🐾
                                </div>

                                <h3>
                                    No Pets Found
                                </h3>

                                <p>
                                    There are no registered pets matching your search.
                                </p>

                            </div>

                        </td>

                    </tr>


                <?php

                }

                ?>


                </tbody>

            </table>

        </div>


    </div>


</main>

</div>

</body>

</html>