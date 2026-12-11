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
   DELETE USER
================================================== */

$message = "";
$message_type = "";

if (isset($_GET["delete"])) {

    $delete_id = intval($_GET["delete"]);

    // Prevent admin from deleting their own account
    if ($delete_id == $_SESSION["user_id"]) {

        $message = "You cannot delete your own admin account.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare("
            DELETE FROM users
            WHERE id = ?
            AND role != 'admin'
        ");

        $stmt->bind_param("i", $delete_id);

        if ($stmt->execute()) {
            $message = "User deleted successfully.";
            $message_type = "success";
        } else {
            $message = "Unable to delete user.";
            $message_type = "error";
        }

        $stmt->close();
    }
}


/* ==================================================
   USER COUNTS
================================================== */

$total_users = 0;
$total_admins = 0;
$total_regular_users = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_users = $row["total"];
}

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role = 'admin'
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_admins = $row["total"];
}

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role = 'user'
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_regular_users = $row["total"];
}


/* ==================================================
   SEARCH
================================================== */

$search = trim($_GET["search"] ?? "");


/* ==================================================
   GET USERS
================================================== */

$users = [];

if ($search !== "") {

    $search_value = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT id, name, email, role, created_at
        FROM users
        WHERE name LIKE ?
           OR email LIKE ?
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
        SELECT id, name, email, role, created_at
        FROM users
        ORDER BY id DESC
    ");
}


if ($result) {

    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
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

<title>Manage Users | PetCare+</title>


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


/* LOGO */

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


/* MENU */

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
   STAT CARDS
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

    width: 300px;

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
   TABLE
================================================== */

.user-panel {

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

    padding: 14px 20px;

    text-align: left;

    font-size: 10px;

    font-weight: 600;

    color: #71818d;

    background: #fbfdff;

}


td {

    padding: 15px 20px;

    border-top: 1px solid #f0f5f8;

    font-size: 11px;

}


.user-name {

    font-weight: 600;

}


.user-email {

    color: #71818d;

}


/* ==================================================
   ROLE
================================================== */

.role {

    display: inline-block;

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 9px;

    font-weight: 600;

}


.role.admin {

    background: #ffe7f0;

}


.role.user {

    background: #e2f5ff;

}


/* ==================================================
   DELETE
================================================== */

.delete-button {

    display: inline-block;

    padding: 7px 11px;

    border-radius: 8px;

    background: #fff0f6;

    color: #6f5360;

    text-decoration: none;

    font-size: 10px;

    font-weight: 600;

}


.delete-button:hover {

    background: #ffe1ed;

}


.current-admin {

    font-size: 10px;

    color: #82919b;

}


/* ==================================================
   EMPTY
================================================== */

.empty {

    text-align: center;

    padding: 45px 20px;

    color: #82919b;

    font-size: 12px;

}


/* ==================================================
   RESPONSIVE
================================================== */

@media (max-width: 900px) {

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


@media (max-width: 600px) {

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

        <a href="admin_users.php"
           class="active">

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

            <h1>Manage Users</h1>

            <p>
                View and manage users registered on PetCare+.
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
                        <?php echo $total_users; ?>
                    </h2>

                    <p>
                        Total Users
                    </p>

                </div>

                <div class="stat-icon pink">
                    👥
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        <?php echo $total_regular_users; ?>
                    </h2>

                    <p>
                        Registered Customers
                    </p>

                </div>

                <div class="stat-icon blue">
                    👤
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-card-inner">

                <div>

                    <h2>
                        <?php echo $total_admins; ?>
                    </h2>

                    <p>
                        Administrators
                    </p>

                </div>

                <div class="stat-icon pink">
                    🔐
                </div>

            </div>

        </div>

    </div>


    <!-- ==================================================
         MESSAGE
    ================================================== -->

    <?php if ($message !== ""): ?>

        <div class="message <?php echo $message_type; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <!-- ==================================================
         SEARCH
    ================================================== -->

    <div class="search-area">

        <form
            method="GET"
            action="admin_users.php"
            class="search-box"
        >

            <input
                type="text"
                name="search"
                placeholder="Search by name or email..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button
                type="submit"
                class="search-button"
            >
                Search
            </button>

            <?php if ($search !== ""): ?>

                <a
                    href="admin_users.php"
                    class="clear-button"
                >
                    Clear
                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- ==================================================
         USERS TABLE
    ================================================== -->

    <div class="user-panel">


        <div class="panel-header">

            <h2>
                Registered Users
            </h2>

            <span>
                <?php echo count($users); ?> records
            </span>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Name</th>

                        <th>Email</th>

                        <th>Role</th>

                        <th>Joined</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($users) > 0): ?>


                    <?php foreach ($users as $user): ?>


                        <tr>


                            <td>
                                #<?php
                                echo htmlspecialchars(
                                    $user["id"]
                                );
                                ?>
                            </td>


                            <td>

                                <div class="user-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $user["name"]
                                    );
                                    ?>

                                </div>

                            </td>


                            <td>

                                <div class="user-email">

                                    <?php
                                    echo htmlspecialchars(
                                        $user["email"]
                                    );
                                    ?>

                                </div>

                            </td>


                            <td>

                                <?php
                                $role_class =
                                    strtolower($user["role"]);
                                ?>

                                <span
                                    class="role <?php echo $role_class; ?>"
                                >

                                    <?php
                                    echo ucfirst(
                                        htmlspecialchars(
                                            $user["role"]
                                        )
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php

                                if (!empty($user["created_at"])) {

                                    echo date(
                                        "d M Y",
                                        strtotime(
                                            $user["created_at"]
                                        )
                                    );

                                } else {

                                    echo "—";

                                }

                                ?>

                            </td>


                            <td>


                                <?php
                                if (
                                    $user["id"]
                                    ==
                                    $_SESSION["user_id"]
                                ):
                                ?>

                                    <span class="current-admin">
                                        Current Admin
                                    </span>

                                <?php elseif ($user["role"] === "admin"): ?>

                                    <span class="current-admin">
                                        Admin Account
                                    </span>

                                <?php else: ?>


                                    <a
                                        href="admin_users.php?delete=<?php echo $user["id"]; ?>"
                                        class="delete-button"
                                        onclick="return confirm('Are you sure you want to delete this user?');"
                                    >
                                        Delete
                                    </a>


                                <?php endif; ?>


                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="6"
                            class="empty"
                        >

                            No users found.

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