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

/* GET PET */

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

$error = "";

/* UPDATE */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $pet_name = trim($_POST["pet_name"] ?? "");
    $species = trim($_POST["species"] ?? "");
    $breed = trim($_POST["breed"] ?? "");
    $age = trim($_POST["age"] ?? "");

    $pet_image = $pet["pet_image"];

    if ($pet_name === "" || $species === "") {

        $error = "Please enter pet name and species.";

    } else {

        if (
            isset($_FILES["pet_image"]) &&
            $_FILES["pet_image"]["error"] === 0
        ) {

            $upload_dir = __DIR__ . "/uploads/pets/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $extension = strtolower(
                pathinfo(
                    $_FILES["pet_image"]["name"],
                    PATHINFO_EXTENSION
                )
            );

            $allowed = [
                "jpg",
                "jpeg",
                "png",
                "webp"
            ];

            if (in_array($extension, $allowed)) {

                $file_name =
                    "pet_" .
                    $user_id .
                    "_" .
                    time() .
                    "." .
                    $extension;

                $target = $upload_dir . $file_name;

                if (move_uploaded_file(
                    $_FILES["pet_image"]["tmp_name"],
                    $target
                )) {

                    $pet_image =
                        "uploads/pets/" . $file_name;
                }
            }
        }

        $update = $conn->prepare(
            "UPDATE pets
             SET pet_name = ?,
                 species = ?,
                 breed = ?,
                 age = ?,
                 pet_image = ?
             WHERE id = ? AND user_id = ?"
        );

        $update->bind_param(
            "sssssii",
            $pet_name,
            $species,
            $breed,
            $age,
            $pet_image,
            $pet_id,
            $user_id
        );

        if ($update->execute()) {

            header("Location: pets.php");
            exit();

        } else {

            $error = "Unable to update pet.";
        }

        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Edit Pet | Pet Care</title>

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

.form-card {
    max-width: 850px;
    background: white;
    border-radius: 22px;
    padding: 30px;
    box-shadow: 0 8px 25px rgba(110,140,170,0.08);
    border: 1px solid #edf2f6;
}

.form-title {
    margin-bottom: 25px;
}

.form-title h2 {
    font-size: 21px;
}

.form-title p {
    color: #84939e;
    font-size: 13px;
    margin-top: 5px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    font-size: 13px;
    font-weight: 600;
}

input,
select {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #dfe8ee;
    border-radius: 11px;
    outline: none;
    font-family: "Poppins", sans-serif;
    font-size: 13px;
    background: #fbfdff;
}

input:focus,
select:focus {
    border-color: #a9dff7;
}

.current-image {
    margin-top: 10px;
    width: 120px;
    height: 90px;
    object-fit: cover;
    border-radius: 12px;
}

.buttons {
    margin-top: 25px;
    display: flex;
    gap: 12px;
}

.btn {
    text-decoration: none;
    border: none;
    cursor: pointer;
    padding: 12px 22px;
    border-radius: 11px;
    font-family: "Poppins", sans-serif;
    font-size: 13px;
    font-weight: 600;
}

.save {
    background: linear-gradient(135deg,#f5a9c8,#9bd8f5);
    color: white;
}

.cancel {
    background: #eef7fc;
    color: #587080;
}

.error {
    background: #ffe8ee;
    color: #c54f78;
    padding: 12px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 13px;
}

@media(max-width:700px) {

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

        <h1>Edit Pet ✏️</h1>

        <p>Update your pet's information</p>

    </div>

    <div class="avatar">

        <?php
        echo strtoupper(substr($user_name, 0, 1));
        ?>

    </div>

</div>

<div class="form-card">

    <div class="form-title">

        <h2>
            Edit <?php echo htmlspecialchars($pet["pet_name"]); ?>
        </h2>

        <p>
            Update the information below.
        </p>

    </div>

    <?php if ($error !== ""): ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <div class="form-grid">

            <div class="form-group">

                <label>Pet Name *</label>

                <input
                    type="text"
                    name="pet_name"
                    value="<?php echo htmlspecialchars($pet["pet_name"]); ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Species *</label>

                <select name="species" required>

                    <?php
                    $species_list = [
                        "Dog",
                        "Cat",
                        "Rabbit",
                        "Bird",
                        "Parrot",
                        "Hamster",
                        "Fish",
                        "Turtle"
                    ];

                    foreach ($species_list as $species):
                    ?>

                        <option
                            value="<?php echo $species; ?>"
                            <?php
                            if (
                                strtolower($pet["species"])
                                === strtolower($species)
                            ) {
                                echo "selected";
                            }
                            ?>
                        >
                            <?php echo $species; ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label>Breed</label>

                <input
                    type="text"
                    name="breed"
                    value="<?php echo htmlspecialchars($pet["breed"] ?? ""); ?>"
                >

            </div>

            <div class="form-group">

                <label>Age</label>

                <input
                    type="text"
                    name="age"
                    value="<?php echo htmlspecialchars($pet["age"] ?? ""); ?>"
                >

            </div>

            <div class="form-group full">

                <label>Change Pet Photo</label>

                <input
                    type="file"
                    name="pet_image"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <?php if (!empty($pet["pet_image"])): ?>

                    <img
                        src="<?php echo htmlspecialchars($pet["pet_image"]); ?>"
                        class="current-image"
                        alt="Current Pet"
                    >

                <?php endif; ?>

            </div>

        </div>

        <div class="buttons">

            <button
                type="submit"
                class="btn save"
            >
                💾 Save Changes
            </button>

            <a
                href="/pet_care/pets.php"
                class="btn cancel"
            >
                Cancel
            </a>

        </div>

    </form>

</div>

</main>

</div>

</body>

</html>