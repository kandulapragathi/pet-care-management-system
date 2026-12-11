<?php
session_start();

include "db.php";
require_once "email_helper.php";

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

$user_id = (int)$_SESSION["user_id"];

$message = "";
$message_type = "";

/* --------------------------------------------------
   GET USER DETAILS
-------------------------------------------------- */

$user_stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    die("User account not found.");
}

$user_name = $user["name"];
$user_email = $user["email"];

/* --------------------------------------------------
   GET PETS
-------------------------------------------------- */

$pets = [];

$pet_stmt = $conn->prepare("
    SELECT id, pet_name, species, breed, age, pet_image, ai_predicted_breed
    FROM pets
    WHERE user_id = ?
    ORDER BY id DESC
");

$pet_stmt->bind_param("i", $user_id);
$pet_stmt->execute();

$pet_result = $pet_stmt->get_result();

while ($row = $pet_result->fetch_assoc()) {
    $pets[] = $row;
}

/* --------------------------------------------------
   GET SERVICES
-------------------------------------------------- */

$services = [];

$service_result = $conn->query("
    SELECT id, service_name, description, price
    FROM services
    ORDER BY id ASC
");

if ($service_result) {
    while ($row = $service_result->fetch_assoc()) {
        $services[] = $row;
    }
}

/* --------------------------------------------------
   SPECIES IMAGES
-------------------------------------------------- */

$species_images = [
    "dog" => [
        "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=800&q=80"
    ],
    "cat" => [
        "https://images.unsplash.com/photo-1518791841217-8f162f1e1131?auto=format&fit=crop&w=800&q=80"
    ],
    "rabbit" => [
        "https://images.unsplash.com/photo-1585110396000-c9ffd4e4b308?auto=format&fit=crop&w=800&q=80"
    ],
    "bird" => [
        "https://images.unsplash.com/photo-1444464666168-49d633b86797?auto=format&fit=crop&w=800&q=80"
    ],
    "parrot" => [
        "https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=800&q=80"
    ],
    "hamster" => [
        "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=800&q=80"
    ],
    "turtle" => [
        "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=800&q=80"
    ],
    "fish" => [
        "https://images.unsplash.com/photo-1520990260152-9ad1c95f0d7e?auto=format&fit=crop&w=800&q=80"
    ]
];

function getPetImage($pet)
{
    global $species_images;

    if (!empty($pet["pet_image"])) {

        $possible_paths = [
            "uploads/pets/" . $pet["pet_image"],
            "uploads/" . $pet["pet_image"],
            $pet["pet_image"]
        ];

        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                return "/pet_care/" . ltrim($path, "/");
            }
        }
    }

    $species = strtolower(trim($pet["species"] ?? ""));

    if (isset($species_images[$species])) {
        return $species_images[$species][0];
    }

    return "https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=800&q=80";
}

/* --------------------------------------------------
   BOOK APPOINTMENT
-------------------------------------------------- */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $pet_id = isset($_POST["pet_id"]) ? (int)$_POST["pet_id"] : 0;
    $service_id = isset($_POST["service_id"]) ? (int)$_POST["service_id"] : 0;
    $appointment_date = trim($_POST["appointment_date"] ?? "");
    $appointment_time = trim($_POST["appointment_time"] ?? "");

    /* ---------------- VALIDATION ---------------- */

    if ($pet_id <= 0 || $service_id <= 0 || empty($appointment_date) || empty($appointment_time)) {

        $message = "Please fill all appointment details.";
        $message_type = "error";

    } else {

        /* ---------------- CHECK PET ---------------- */

        $pet_check = $conn->prepare("
            SELECT pet_name, species, breed, pet_image, ai_predicted_breed
            FROM pets
            WHERE id = ? AND user_id = ?
        ");

        $pet_check->bind_param("ii", $pet_id, $user_id);
        $pet_check->execute();

        $pet_data_result = $pet_check->get_result();
        $pet_data = $pet_data_result->fetch_assoc();

        if (!$pet_data) {

            $message = "Invalid pet selected.";
            $message_type = "error";

        } else {

            /* ---------------- CHECK SERVICE ---------------- */

            $service_check = $conn->prepare("
                SELECT service_name, description, price
                FROM services
                WHERE id = ?
            ");

            $service_check->bind_param("i", $service_id);
            $service_check->execute();

            $service_data_result = $service_check->get_result();
            $service_data = $service_data_result->fetch_assoc();

            if (!$service_data) {

                $message = "Invalid service selected.";
                $message_type = "error";

            } else {

                /* ---------------- CHECK DATE ---------------- */

                if (strtotime($appointment_date) === false) {

                    $message = "Please select a valid appointment date.";
                    $message_type = "error";

                } elseif ($appointment_date < date("Y-m-d")) {

                    $message = "Appointment date cannot be in the past.";
                    $message_type = "error";

                } else {

                    /* ---------------- CHECK DUPLICATE ---------------- */

                    $duplicate_stmt = $conn->prepare("
                        SELECT id
                        FROM appointments
                        WHERE user_id = ?
                        AND pet_id = ?
                        AND appointment_date = ?
                        AND appointment_time = ?
                        AND status IN ('Pending', 'Confirmed')
                        LIMIT 1
                    ");

                    $duplicate_stmt->bind_param(
                        "iiss",
                        $user_id,
                        $pet_id,
                        $appointment_date,
                        $appointment_time
                    );

                    $duplicate_stmt->execute();

                    $duplicate_result = $duplicate_stmt->get_result();

                    if ($duplicate_result->num_rows > 0) {

                        $message = "You already have an appointment for this pet at the selected date and time.";
                        $message_type = "error";

                    } else {

                        /* ---------------- INSERT APPOINTMENT ---------------- */

                        $status = "Pending";

                        $insert_stmt = $conn->prepare("
                            INSERT INTO appointments
                            (
                                user_id,
                                pet_id,
                                service_id,
                                appointment_date,
                                appointment_time,
                                status
                            )
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");

                        $insert_stmt->bind_param(
                            "iiisss",
                            $user_id,
                            $pet_id,
                            $service_id,
                            $appointment_date,
                            $appointment_time,
                            $status
                        );

                        if ($insert_stmt->execute()) {

                            $appointment_id = $conn->insert_id;

                            /* ---------------- SEND EMAIL ---------------- */

                            $email_sent = sendAppointmentEmail(
                                $user_email,
                                $user_name,
                                $pet_data["pet_name"],
                                $service_data["service_name"],
                                $appointment_date,
                                $appointment_time,
                                $service_data["price"],
                                $appointment_id
                            );

                            /* ---------------- SUCCESS ---------------- */

                            if ($email_sent) {

                                $message =
                                    "Appointment booked successfully! " .
                                    "Confirmation email has been sent to " .
                                    htmlspecialchars($user_email) . ".";

                            } else {

                                $message =
                                    "Appointment booked successfully, but the confirmation email could not be sent. " .
                                    "You can still view your appointment in My Appointments.";
                            }

                            $message_type = "success";

                        } else {

                            $message = "Unable to book appointment. Please try again.";
                            $message_type = "error";
                        }
                    }
                }
            }
        }
    }
}

/* --------------------------------------------------
   USER NAME
-------------------------------------------------- */

$display_name = $_SESSION["user_name"] ?? $user_name;

?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Book Appointment - Pet Care</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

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
    font-family: "Poppins", sans-serif;
    background: #f8fbff;
    color: #263746;
}

/* SIDEBAR */

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 255px;
    height: 100vh;
    background: linear-gradient(180deg, #ffe3ee, #e4f5ff);
    border-right: 1px solid #e7edf3;
    padding: 25px 18px;
    z-index: 10;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 35px;
    padding: 0 10px;
}

.logo-icon {
    width: 55px;
    height: 55px;
    border-radius: 16px;
    background: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 27px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.05);
}

.logo-text h2 {
    font-size: 18px;
    color: #263746;
}

.logo-text p {
    font-size: 11px;
    color: #6f8190;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #4b5c69;
    padding: 13px 15px;
    border-radius: 12px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: 0.3s;
}

.menu a:hover,
.menu a.active {
    background: white;
    color: #e8759a;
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
    min-height: 100vh;
    padding: 28px 35px;
}

/* TOPBAR */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.title h1 {
    font-size: 28px;
    margin-bottom: 5px;
}

.title p {
    font-size: 13px;
    color: #7c8b96;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 12px;
}

.avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, #ffb7d0, #9edcff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

/* PAGE HEADER */

.page-header {
    background: linear-gradient(135deg, #ffe5ef, #e2f5ff);
    border-radius: 22px;
    padding: 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;
    margin-bottom: 25px;
}

.page-header-text h2 {
    font-size: 24px;
    margin-bottom: 8px;
}

.page-header-text p {
    color: #667783;
    font-size: 14px;
}

.page-image {
    width: 190px;
    height: 130px;
    object-fit: cover;
    border-radius: 18px;
}

/* FORM */

.booking-container {
    display: grid;
    grid-template-columns: 1fr 0.9fr;
    gap: 25px;
}

.card {
    background: white;
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 7px 25px rgba(49, 76, 96, 0.06);
    border: 1px solid #edf2f6;
}

.card h3 {
    margin-bottom: 20px;
    font-size: 19px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 600;
}

.form-group select,
.form-group input {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #dce5eb;
    border-radius: 11px;
    outline: none;
    font-family: inherit;
    font-size: 13px;
    background: #fbfdff;
}

.form-group select:focus,
.form-group input:focus {
    border-color: #e8759a;
}

/* PET PREVIEW */

.pet-preview {
    margin-top: 18px;
    padding: 15px;
    background: #f8fbff;
    border-radius: 15px;
    display: none;
    align-items: center;
    gap: 15px;
}

.pet-preview img {
    width: 70px;
    height: 70px;
    object-fit: cover;
    border-radius: 14px;
}

.pet-preview h4 {
    font-size: 15px;
    margin-bottom: 4px;
}

.pet-preview p {
    font-size: 12px;
    color: #758592;
}

/* SERVICES */

.services-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 14px;
}

.service-card {
    border: 1px solid #e6edf2;
    border-radius: 15px;
    padding: 17px;
    cursor: pointer;
    transition: 0.3s;
}

.service-card:hover {
    transform: translateY(-3px);
    border-color: #e8759a;
    box-shadow: 0 7px 18px rgba(232,117,154,0.12);
}

.service-card.active {
    border: 2px solid #e8759a;
    background: #fff7fa;
}

.service-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: #ffe4ef;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 20px;
    margin-bottom: 10px;
}

.service-card h4 {
    font-size: 14px;
    margin-bottom: 5px;
}

.service-card p {
    font-size: 11px;
    color: #788894;
    line-height: 1.5;
}

/* BUTTON */

.btn {
    border: none;
    cursor: pointer;
    padding: 13px 20px;
    border-radius: 11px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    transition: 0.3s;
}

.btn-primary {
    background: linear-gradient(135deg, #e8759a, #a9dcfa);
    color: white;
    width: 100%;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(232,117,154,0.2);
}

/* ALERT */

.alert {
    padding: 15px 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-size: 13px;
}

.alert.success {
    background: #e9fff2;
    color: #1f7a48;
    border: 1px solid #c5efd5;
}

.alert.error {
    background: #fff0f3;
    color: #b7445e;
    border: 1px solid #ffd0da;
}

/* NO PETS */

.no-pets {
    text-align: center;
    padding: 35px 20px;
}

.no-pets-icon {
    font-size: 45px;
    margin-bottom: 12px;
}

.no-pets p {
    color: #758592;
    font-size: 13px;
    margin-bottom: 18px;
}

.add-pet-link {
    display: inline-block;
    padding: 11px 18px;
    border-radius: 10px;
    background: #e8759a;
    color: white;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .booking-container {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 800px) {

    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;
        width: calc(100% - 210px);
        padding: 20px;
    }

    .page-header {
        flex-direction: column;
        align-items: flex-start;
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
    }

    .services-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        flex-direction: column;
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
            <p>Service Platform</p>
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

        <a href="/pet_care/book_appointment.php" class="active">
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

        <a href="/pet_care/adoption.php">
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

    <div class="topbar">

        <div class="title">

            <h1>Book Appointment</h1>

            <p>
                Schedule professional care for your pet
            </p>

        </div>

        <div class="admin-profile">

            <div>
                <strong><?php echo htmlspecialchars($display_name); ?></strong>
            </div>

            <div class="avatar">
                👤
            </div>

        </div>

    </div>


    <?php if (!empty($message)): ?>

        <div class="alert <?php echo $message_type; ?>">

            <?php echo $message; ?>

        </div>

    <?php endif; ?>


    <div class="page-header">

        <div class="page-header-text">

            <h2>Give Your Pet the Care They Deserve 🐾</h2>

            <p>
                Choose your pet, select a service and schedule a convenient appointment.
            </p>

        </div>

        <img
            class="page-image"
            src="https://images.unsplash.com/photo-1558788353-f76d92427f16?auto=format&fit=crop&w=700&q=80"
            alt="Pet Care"
        >

    </div>


    <?php if (count($pets) == 0): ?>

        <div class="card no-pets">

            <div class="no-pets-icon">
                🐾
            </div>

            <h3>No Pets Added Yet</h3>

            <p>
                Please add your pet before booking an appointment.
            </p>

            <a href="/pet_care/add_pet.php" class="add-pet-link">
                + Add My Pet
            </a>

        </div>

    <?php elseif (count($services) == 0): ?>

        <div class="card no-pets">

            <div class="no-pets-icon">
                🏥
            </div>

            <h3>No Services Available</h3>

            <p>
                There are currently no pet care services available.
            </p>

        </div>

    <?php else: ?>

        <form method="POST">

            <div class="booking-container">

                <!-- LEFT -->

                <div class="card">

                    <h3>📅 Appointment Details</h3>

                    <div class="form-group">

                        <label>Select Your Pet</label>

                        <select name="pet_id" id="pet_id" required>

                            <option value="">
                                -- Select Pet --
                            </option>

                            <?php foreach ($pets as $pet): ?>

                                <option
                                    value="<?php echo $pet["id"]; ?>"
                                    data-image="<?php echo htmlspecialchars(getPetImage($pet)); ?>"
                                    data-name="<?php echo htmlspecialchars($pet["pet_name"]); ?>"
                                    data-species="<?php echo htmlspecialchars($pet["species"]); ?>"
                                    data-breed="<?php echo htmlspecialchars($pet["breed"] ?? ""); ?>"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $pet["pet_name"] .
                                        " - " .
                                        ucfirst($pet["species"])
                                    );
                                    ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="pet-preview" id="petPreview">

                        <img id="petPreviewImage" src="" alt="Pet">

                        <div>

                            <h4 id="petPreviewName"></h4>

                            <p id="petPreviewInfo"></p>

                        </div>

                    </div>


                    <div class="form-group">

                        <label>Select Service</label>

                        <select name="service_id" id="service_id" required>

                            <option value="">
                                -- Select Service --
                            </option>

                            <?php foreach ($services as $service): ?>

                                <option value="<?php echo $service["id"]; ?>">

                                    <?php echo htmlspecialchars($service["service_name"]); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>Appointment Date</label>

                        <input
                            type="date"
                            name="appointment_date"
                            min="<?php echo date("Y-m-d"); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Appointment Time</label>

                        <input
                            type="time"
                            name="appointment_time"
                            required
                        >

                    </div>


                    <button type="submit" class="btn btn-primary">

                        📅 Book Appointment

                    </button>

                </div>


                <!-- RIGHT -->

                <div class="card">

                    <h3>🏥 Available Services</h3>

                    <div class="services-grid">

                        <?php foreach ($services as $index => $service): ?>

                            <?php
                            $icons = ["🩺", "💉", "✂️", "🛁", "🐾", "❤️"];
                            $icon = $icons[$index % count($icons)];
                            ?>

                            <div
                                class="service-card"
                                onclick="selectService(<?php echo $service["id"]; ?>, this)"
                            >

                                <div class="service-icon">
                                    <?php echo $icon; ?>
                                </div>

                                <h4>
                                    <?php echo htmlspecialchars($service["service_name"]); ?>
                                </h4>

                                <p>
                                    <?php echo htmlspecialchars($service["description"]); ?>
                                </p>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        </form>

    <?php endif; ?>

</div>


<script>

const petSelect = document.getElementById("pet_id");

if (petSelect) {

    petSelect.addEventListener("change", function () {

        const option = this.options[this.selectedIndex];

        const preview = document.getElementById("petPreview");

        if (!this.value) {

            preview.style.display = "none";
            return;

        }

        document.getElementById("petPreviewImage").src =
            option.dataset.image;

        document.getElementById("petPreviewName").textContent =
            option.dataset.name;

        let info = option.dataset.species;

        if (option.dataset.breed) {
            info += " • " + option.dataset.breed;
        }

        document.getElementById("petPreviewInfo").textContent = info;

        preview.style.display = "flex";

    });

}


function selectService(serviceId, element) {

    const serviceSelect = document.getElementById("service_id");

    if (serviceSelect) {

        serviceSelect.value = serviceId;

        document.querySelectorAll(".service-card").forEach(function(card) {
            card.classList.remove("active");
        });

        element.classList.add("active");

    }

}

</script>

</body>
</html>