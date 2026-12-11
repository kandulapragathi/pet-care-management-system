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

/* --------------------------------------------------
   ADOPTION REQUEST
-------------------------------------------------- */
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["request_adoption"])) {

    $pet_id = intval($_POST["pet_id"]);
    $request_message = trim($_POST["message"] ?? "");

    if ($pet_id > 0) {

        /* Check pet exists and is available */
        $check = $conn->prepare("
            SELECT id, pet_name
            FROM adoption_pets
            WHERE id = ? AND status = 'Available'
        ");

        $check->bind_param("i", $pet_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            /* Check existing request */
            $already = $conn->prepare("
                SELECT id
                FROM adoption_requests
                WHERE pet_id = ? AND user_id = ?
            ");

            $already->bind_param("ii", $pet_id, $user_id);
            $already->execute();

            $already_result = $already->get_result();

            if ($already_result->num_rows > 0) {

                $message = "You have already requested adoption for this pet.";
                $message_type = "warning";

            } else {

                $insert = $conn->prepare("
                    INSERT INTO adoption_requests
                    (pet_id, user_id, message, status, requested_at)
                    VALUES (?, ?, ?, 'Pending', NOW())
                ");

                $insert->bind_param(
                    "iis",
                    $pet_id,
                    $user_id,
                    $request_message
                );

                if ($insert->execute()) {

                    $message = "Adoption request submitted successfully!";
                    $message_type = "success";

                } else {

                    $message = "Unable to submit adoption request.";
                    $message_type = "error";
                }
            }

        } else {

            $message = "This pet is no longer available.";
            $message_type = "error";
        }
    }
}

/* --------------------------------------------------
   SEARCH AND FILTER
-------------------------------------------------- */
$search = trim($_GET["search"] ?? "");
$species_filter = trim($_GET["species"] ?? "");

$query = "
    SELECT *
    FROM adoption_pets
    WHERE status = 'Available'
";

$params = [];
$types = "";

if ($search !== "") {

    $query .= "
        AND (
            pet_name LIKE ?
            OR breed LIKE ?
            OR location LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= "sss";
}

if ($species_filter !== "") {

    $query .= " AND species = ? ";

    $params[] = $species_filter;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC, id DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$pets_result = $stmt->get_result();

/* --------------------------------------------------
   DIFFERENT FALLBACK IMAGES
   Each pet type has a different image.
-------------------------------------------------- */
$fallback_images = [

    "Dog" => [
        "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1558788353-f76d92427f16?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1517849845537-4d257902454a?auto=format&fit=crop&w=800&q=85"
    ],

    "Cat" => [
        "https://images.unsplash.com/photo-1518791841217-8f162f1e1131?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1573865526739-10659fec78a5?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1533738363-b7f9aef128ce?auto=format&fit=crop&w=800&q=85"
    ],

    "Rabbit" => [
        "https://images.unsplash.com/photo-1585110396000-c9ffd4e4b308?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1535241749838-299277b6305f?auto=format&fit=crop&w=800&q=85"
    ],

    "Parrot" => [
        "https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1544923408-75c5cef46f14?auto=format&fit=crop&w=800&q=85"
    ],

    "Bird" => [
        "https://images.unsplash.com/photo-1444464666168-49d633b86797?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1480044965905-02098d419e96?auto=format&fit=crop&w=800&q=85"
    ],

    "Hamster" => [
        "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1546182990-dffeafbe841d?auto=format&fit=crop&w=800&q=85"
    ],

    "Turtle" => [
        "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1506880018603-83d5b814b5a6?auto=format&fit=crop&w=800&q=85"
    ],

    "Fish" => [
        "https://images.unsplash.com/photo-1524704654690-b56c05c78a00?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1522069169874-c58ec4b76be5?auto=format&fit=crop&w=800&q=85"
    ],

    "Guinea Pig" => [
        "https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=800&q=85",
        "https://images.unsplash.com/photo-1591561582301-7ce6588e4c5a?auto=format&fit=crop&w=800&q=85"
    ]
];

/* --------------------------------------------------
   EXTRA REAL DATABASE PETS
   Add different pets only if they don't already exist.
-------------------------------------------------- */

$demo_pets = [

    [
        "Bruno",
        "Dog",
        "Golden Retriever",
        "2 Years",
        "Male",
        "Chennai",
        "Friendly and playful Golden Retriever looking for a loving family.",
        "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Luna",
        "Cat",
        "Persian",
        "1 Year",
        "Female",
        "Bangalore",
        "Calm Persian cat who enjoys a peaceful and caring home.",
        "https://images.unsplash.com/photo-1518791841217-8f162f1e1131?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Snowy",
        "Rabbit",
        "White Rabbit",
        "8 Months",
        "Female",
        "Hyderabad",
        "Gentle white rabbit that loves quiet surroundings.",
        "https://images.unsplash.com/photo-1585110396000-c9ffd4e4b308?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Coco",
        "Parrot",
        "Green Parrot",
        "1 Year",
        "Female",
        "Vijayawada",
        "Beautiful and active green parrot looking for a caring home.",
        "https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Peanut",
        "Hamster",
        "Syrian Hamster",
        "6 Months",
        "Male",
        "Tirupati",
        "Small and energetic hamster suitable for a loving family.",
        "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Shelly",
        "Turtle",
        "Water Turtle",
        "2 Years",
        "Female",
        "Coimbatore",
        "Quiet and easy-going turtle looking for a safe home.",
        "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Cookie",
        "Guinea Pig",
        "American Guinea Pig",
        "1 Year",
        "Female",
        "Madurai",
        "Cute and gentle guinea pig that enjoys attention.",
        "https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Nemo",
        "Fish",
        "Goldfish",
        "8 Months",
        "Male",
        "Pudukkottai",
        "Colorful goldfish that would be a beautiful addition to your home.",
        "https://images.unsplash.com/photo-1524704654690-b56c05c78a00?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Max",
        "Dog",
        "Beagle",
        "3 Years",
        "Male",
        "Madurai",
        "Cheerful Beagle who loves playing and spending time with people.",
        "https://images.unsplash.com/photo-1505628346881-b72b27e84530?auto=format&fit=crop&w=800&q=85"
    ],

    [
        "Misty",
        "Cat",
        "British Shorthair",
        "2 Years",
        "Female",
        "Chennai",
        "Sweet and calm cat looking for a comfortable forever home.",
        "https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=800&q=85"
    ]
];

/*
   Insert demo pets only if the same pet name,
   species and breed are not already present.
*/
foreach ($demo_pets as $demo) {

    $check_demo = $conn->prepare("
        SELECT id
        FROM adoption_pets
        WHERE pet_name = ?
        AND species = ?
        AND breed = ?
        LIMIT 1
    ");

    $check_demo->bind_param(
        "sss",
        $demo[0],
        $demo[1],
        $demo[2]
    );

    $check_demo->execute();

    $demo_result = $check_demo->get_result();

    if ($demo_result->num_rows === 0) {

        $insert_demo = $conn->prepare("
            INSERT INTO adoption_pets
            (
                pet_name,
                species,
                breed,
                age,
                gender,
                description,
                location,
                image,
                status,
                created_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Available', NOW())
        ");

        $insert_demo->bind_param(
            "ssssssss",
            $demo[0],
            $demo[1],
            $demo[2],
            $demo[3],
            $demo[4],
            $demo[6],
            $demo[5],
            $demo[7]
        );

        $insert_demo->execute();
    }
}

/*
   Re-run the main query after adding demo pets.
*/
$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$pets_result = $stmt->get_result();

/* --------------------------------------------------
   SPECIES LIST
-------------------------------------------------- */
$species_result = $conn->query("
    SELECT DISTINCT species
    FROM adoption_pets
    WHERE status = 'Available'
    ORDER BY species
");
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pet Adoption | Pet Care</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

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

/* SIDEBAR */

.sidebar {
    width: 255px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: linear-gradient(180deg, #ffe3ee, #e4f5ff);
    border-right: 1px solid #e2edf5;
    padding: 25px 18px;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 35px;
}

.logo-icon {
    width: 55px;
    height: 55px;
    border-radius: 16px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.logo-text h2 {
    font-size: 19px;
    color: #263746;
}

.logo-text p {
    font-size: 11px;
    color: #78909c;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.menu a {
    text-decoration: none;
    color: #455a64;
    padding: 13px 15px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    transition: 0.3s;
}

.menu a:hover {
    background: rgba(255,255,255,0.75);
    transform: translateX(3px);
}

.menu a.active {
    background: white;
    color: #e75480;
    font-weight: 600;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.menu-icon {
    width: 25px;
    text-align: center;
}

/* MAIN */

.main {
    margin-left: 255px;
    width: calc(100% - 255px);
    padding: 28px 35px;
}

/* TOPBAR */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 28px;
}

.title h1 {
    font-size: 28px;
    color: #263746;
}

.title p {
    font-size: 13px;
    color: #78909c;
    margin-top: 4px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 10px;
}

.avatar {
    width: 43px;
    height: 43px;
    border-radius: 50%;
    background: linear-gradient(135deg, #ffc1d9, #bde8ff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.profile span {
    font-size: 13px;
    font-weight: 600;
}

/* ALERT */

.alert {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-size: 13px;
    font-weight: 500;
}

.alert.success {
    background: #e5f8ef;
    color: #26734d;
}

.alert.warning {
    background: #fff4d8;
    color: #8a6800;
}

.alert.error {
    background: #ffe5e5;
    color: #b33a3a;
}

/* HERO */

.hero {
    background: linear-gradient(120deg, #ffe3ee, #e2f5ff);
    border-radius: 20px;
    padding: 30px;
    margin-bottom: 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;
    overflow: hidden;
}

.hero-content {
    max-width: 650px;
}

.hero h2 {
    font-size: 26px;
    margin-bottom: 10px;
}

.hero p {
    font-size: 13px;
    line-height: 1.8;
    color: #607d8b;
}

.hero-image {
    width: 230px;
    height: 150px;
    object-fit: cover;
    border-radius: 18px;
}

/* FILTER */

.filter-box {
    background: white;
    border-radius: 18px;
    padding: 20px;
    margin-bottom: 28px;
    box-shadow: 0 5px 20px rgba(60,80,100,0.06);
}

.filter-form {
    display: grid;
    grid-template-columns: 1fr 200px 120px;
    gap: 12px;
}

.filter-form input,
.filter-form select {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dce8ef;
    border-radius: 10px;
    outline: none;
    font-family: 'Poppins';
    font-size: 13px;
}

.filter-form input:focus,
.filter-form select:focus {
    border-color: #e99ab8;
}

.search-btn {
    border: none;
    border-radius: 10px;
    background: #e99ab8;
    color: white;
    font-family: 'Poppins';
    font-weight: 600;
    cursor: pointer;
}

/* SECTION */

.section-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.section-title h2 {
    font-size: 21px;
}

.available-count {
    background: #e5f5ff;
    color: #3983a8;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
}

/* PET GRID */

.pet-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 22px;
}

.pet-card {
    background: white;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 6px 22px rgba(60,80,100,0.07);
    transition: 0.3s;
}

.pet-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 28px rgba(60,80,100,0.12);
}

.pet-image-wrapper {
    height: 220px;
    position: relative;
    overflow: hidden;
}

.pet-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: 0.4s;
}

.pet-card:hover .pet-image {
    transform: scale(1.05);
}

.available-badge {
    position: absolute;
    top: 12px;
    right: 12px;
    background: #e5f8ef;
    color: #26734d;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.pet-content {
    padding: 18px;
}

.pet-content h3 {
    font-size: 18px;
    margin-bottom: 5px;
}

.breed {
    font-size: 12px;
    color: #e58baa;
    font-weight: 600;
    margin-bottom: 12px;
}

.pet-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-bottom: 12px;
}

.info {
    background: #f8fbff;
    padding: 8px;
    border-radius: 8px;
}

.info small {
    display: block;
    color: #90a4ae;
    font-size: 9px;
}

.info span {
    font-size: 11px;
    font-weight: 600;
}

.description {
    color: #78909c;
    font-size: 11px;
    line-height: 1.6;
    margin-bottom: 15px;
    min-height: 36px;
}

.adopt-btn {
    width: 100%;
    border: none;
    background: linear-gradient(90deg, #e99ab8, #9ed9f4);
    color: white;
    padding: 11px;
    border-radius: 10px;
    font-family: 'Poppins';
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.adopt-btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

/* EMPTY */

.empty {
    background: white;
    border-radius: 18px;
    padding: 60px 20px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(60,80,100,0.06);
}

.empty-icon {
    font-size: 55px;
    margin-bottom: 15px;
}

.empty h3 {
    margin-bottom: 8px;
}

.empty p {
    color: #78909c;
    font-size: 13px;
}

/* MODAL */

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(38,55,70,0.45);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-box {
    width: 100%;
    max-width: 500px;
    background: white;
    border-radius: 20px;
    padding: 28px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.15);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.modal-header h2 {
    font-size: 21px;
}

.close {
    border: none;
    background: #f3f8fb;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
}

.modal-box textarea {
    width: 100%;
    min-height: 120px;
    resize: vertical;
    border: 1px solid #dce8ef;
    border-radius: 12px;
    padding: 13px;
    font-family: 'Poppins';
    font-size: 13px;
    outline: none;
    margin-bottom: 15px;
}

.submit-btn {
    width: 100%;
    border: none;
    background: linear-gradient(90deg, #e99ab8, #9ed9f4);
    color: white;
    padding: 12px;
    border-radius: 10px;
    font-family: 'Poppins';
    font-weight: 600;
    cursor: pointer;
}

/* RESPONSIVE */

@media (max-width: 1200px) {

    .pet-grid {
        grid-template-columns: repeat(3, 1fr);
    }

}

@media (max-width: 900px) {

    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
        width: calc(100% - 220px);
    }

    .pet-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 650px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        width: 100%;
        padding: 20px;
    }

    .pet-grid {
        grid-template-columns: 1fr;
    }

    .hero {
        flex-direction: column;
        align-items: flex-start;
    }

    .hero-image {
        width: 100%;
        height: 200px;
    }

    .topbar {
        align-items: flex-start;
        gap: 15px;
    }

}

</style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">

        <div class="logo-icon">
            🐾
        </div>

        <div class="logo-text">
            <h2>Pet Care</h2>
            <p>Smart Pet Services</p>
        </div>

    </div>

    <div class="menu">

        <a href="/pet_care/dashboard.php">
            <span class="menu-icon">🏠</span>
            Dashboard
        </a>

        <a href="/pet_care/pets.php">
            <span class="menu-icon">🐶</span>
            My Pets
        </a>

        <a href="/pet_care/book_appointment.php">
            <span class="menu-icon">📅</span>
            Book Appointment
        </a>

        <a href="/pet_care/appointments.php">
            <span class="menu-icon">📋</span>
            My Appointments
        </a>

        <a href="/pet_care/find_vet.php">
            <span class="menu-icon">🏥</span>
            Find a Vet
        </a>

        <a href="/pet_care/adoption.php" class="active">
            <span class="menu-icon">❤️</span>
            Pet Adoption
        </a>

        <a href="/pet_care/chatbot.php">
            <span class="menu-icon">🤖</span>
            Pet Care Chatbot
        </a>

        <a href="/pet_care/logout.php">
            <span class="menu-icon">🚪</span>
            Logout
        </a>

    </div>

</div>


<!-- MAIN -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div class="title">

            <h1>Pet Adoption</h1>

            <p>Find a loving companion and give a pet a forever home.</p>

        </div>

        <div class="profile">

            <div class="avatar">
                👤
            </div>

            <span>
                <?php echo htmlspecialchars($_SESSION["user_name"] ?? "User"); ?>
            </span>

        </div>

    </div>


    <!-- ALERT -->

    <?php if ($message !== ""): ?>

        <div class="alert <?php echo $message_type; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <!-- HERO -->

    <div class="hero">

        <div class="hero-content">

            <h2>❤️ Find Your New Best Friend</h2>

            <p>
                Explore different dogs, cats, rabbits, birds and other
                adorable pets waiting for a caring family. Every pet
                has a unique personality and deserves a loving home.
            </p>

        </div>

        <img
            class="hero-image"
            src="https://images.unsplash.com/photo-1601758228041-f3b2795255f1?auto=format&fit=crop&w=900&q=85"
            alt="Happy pets"
        >

    </div>


    <!-- FILTER -->

    <div class="filter-box">

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search by pet name, breed or location..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <select name="species">

                <option value="">All Pets</option>

                <?php while ($species = $species_result->fetch_assoc()): ?>

                    <option
                        value="<?php echo htmlspecialchars($species["species"]); ?>"
                        <?php echo ($species_filter === $species["species"]) ? "selected" : ""; ?>
                    >
                        <?php echo htmlspecialchars($species["species"]); ?>
                    </option>

                <?php endwhile; ?>

            </select>

            <button type="submit" class="search-btn">
                🔍 Search
            </button>

        </form>

    </div>


    <!-- TITLE -->

    <div class="section-title">

        <h2>Available Pets 🐾</h2>

        <div class="available-count">
            Pets Looking for Homes
        </div>

    </div>


    <!-- PET GRID -->

    <?php if ($pets_result->num_rows > 0): ?>

        <div class="pet-grid">

        <?php

        $image_counter = [];

        while ($pet = $pets_result->fetch_assoc()):

            $species = trim($pet["species"]);

            /*
               Use uploaded/database image first.
            */
            $image = "";

            if (!empty($pet["image"])) {

                if (
                    filter_var($pet["image"], FILTER_VALIDATE_URL) ||
                    file_exists(__DIR__ . "/" . $pet["image"])
                ) {
                    $image = $pet["image"];
                }
            }

            /*
               If no image exists, select a different image
               for the same species instead of repeating one.
            */
            if ($image === "") {

                $matched_species = "Dog";

                foreach ($fallback_images as $key => $images) {

                    if (strcasecmp($key, $species) === 0) {
                        $matched_species = $key;
                        break;
                    }
                }

                if (!isset($image_counter[$matched_species])) {
                    $image_counter[$matched_species] = 0;
                }

                $current_index = $image_counter[$matched_species];

                $available_images = $fallback_images[$matched_species];

                $image = $available_images[
                    $current_index % count($available_images)
                ];

                $image_counter[$matched_species]++;
            }

        ?>

            <div class="pet-card">

                <div class="pet-image-wrapper">

                    <img
                        src="<?php echo htmlspecialchars($image); ?>"
                        class="pet-image"
                        alt="<?php echo htmlspecialchars($pet["pet_name"]); ?>"
                    >

                    <div class="available-badge">
                        Available
                    </div>

                </div>


                <div class="pet-content">

                    <h3>
                        <?php echo htmlspecialchars($pet["pet_name"]); ?>
                    </h3>

                    <div class="breed">
                        <?php echo htmlspecialchars($pet["breed"]); ?>
                    </div>


                    <div class="pet-info">

                        <div class="info">

                            <small>Species</small>

                            <span>
                                <?php echo htmlspecialchars($pet["species"]); ?>
                            </span>

                        </div>

                        <div class="info">

                            <small>Age</small>

                            <span>
                                <?php echo htmlspecialchars($pet["age"]); ?>
                            </span>

                        </div>

                        <div class="info">

                            <small>Gender</small>

                            <span>
                                <?php echo htmlspecialchars($pet["gender"]); ?>
                            </span>

                        </div>

                        <div class="info">

                            <small>Location</small>

                            <span>
                                <?php echo htmlspecialchars($pet["location"]); ?>
                            </span>

                        </div>

                    </div>


                    <div class="description">

                        <?php
                        echo htmlspecialchars(
                            $pet["description"] ?: "A lovely pet looking for a caring forever home."
                        );
                        ?>

                    </div>


                    <button
                        class="adopt-btn"
                        onclick="openAdoptionModal(
                            <?php echo intval($pet["id"]); ?>,
                            '<?php echo htmlspecialchars(addslashes($pet["pet_name"])); ?>'
                        )"
                    >
                        ❤️ Request Adoption
                    </button>

                </div>

            </div>

        <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">

            <div class="empty-icon">
                🐾
            </div>

            <h3>No Pets Found</h3>

            <p>
                Try another search or select a different pet type.
            </p>

        </div>

    <?php endif; ?>

</div>


<!-- ADOPTION MODAL -->

<div class="modal" id="adoptionModal">

    <div class="modal-box">

        <div class="modal-header">

            <h2>❤️ Adoption Request</h2>

            <button
                class="close"
                onclick="closeAdoptionModal()"
            >
                ×
            </button>

        </div>

        <p
            id="selectedPet"
            style="font-size:13px;color:#78909c;margin-bottom:15px;"
        ></p>


        <form method="POST">

            <input
                type="hidden"
                name="pet_id"
                id="selectedPetId"
            >

            <textarea
                name="message"
                placeholder="Write a short message about why you would like to adopt this pet..."
                required
            ></textarea>


            <button
                type="submit"
                name="request_adoption"
                class="submit-btn"
            >
                ❤️ Submit Adoption Request
            </button>

        </form>

    </div>

</div>


<script>

function openAdoptionModal(id, name) {

    document.getElementById("selectedPetId").value = id;

    document.getElementById("selectedPet").innerHTML =
        "You are requesting to adopt <strong>" +
        name +
        "</strong>.";

    document.getElementById("adoptionModal").style.display = "flex";
}


function closeAdoptionModal() {

    document.getElementById("adoptionModal").style.display = "none";
}


window.onclick = function(event) {

    const modal = document.getElementById("adoptionModal");

    if (event.target === modal) {
        closeAdoptionModal();
    }

};

</script>

</body>
</html>