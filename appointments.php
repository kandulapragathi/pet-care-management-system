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

$user_id = (int)$_SESSION["user_id"];

$message = "";

/* --------------------------------------------------
   CANCEL APPOINTMENT
-------------------------------------------------- */

if (isset($_GET["cancel"])) {

    $appointment_id = (int)$_GET["cancel"];

    $cancel_stmt = $conn->prepare("
        UPDATE appointments
        SET status = 'Cancelled'
        WHERE id = ?
        AND user_id = ?
        AND status IN ('Pending', 'Confirmed')
    ");

    $cancel_stmt->bind_param(
        "ii",
        $appointment_id,
        $user_id
    );

    if ($cancel_stmt->execute() && $cancel_stmt->affected_rows > 0) {
        $message = "Appointment cancelled successfully.";
    }

}

/* --------------------------------------------------
   GET APPOINTMENTS
-------------------------------------------------- */

$stmt = $conn->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,

        p.pet_name,
        p.species,
        p.breed,
        p.pet_image,

        s.service_name,
        s.description,
        s.price

    FROM appointments a

    INNER JOIN pets p
        ON a.pet_id = p.id

    INNER JOIN services s
        ON a.service_id = s.id

    WHERE a.user_id = ?

    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$appointments = [];

while ($row = $result->fetch_assoc()) {

    /* ----------------------------------------------
       CHECK PAYMENT
    ---------------------------------------------- */

    $payment_stmt = $conn->prepare("
        SELECT payment_status, payment_id
        FROM payments
        WHERE appointment_id = ?
        AND user_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    $payment_stmt->bind_param(
        "ii",
        $row["id"],
        $user_id
    );

    $payment_stmt->execute();

    $payment_result = $payment_stmt->get_result();

    $payment = $payment_result->fetch_assoc();

    if ($payment) {
        $row["payment_status"] = $payment["payment_status"];
        $row["payment_id"] = $payment["payment_id"];
    } else {
        $row["payment_status"] = "Not Paid";
        $row["payment_id"] = "";
    }

    $appointments[] = $row;
}

/* --------------------------------------------------
   STATISTICS
-------------------------------------------------- */

$total = count($appointments);
$pending = 0;
$confirmed = 0;
$completed = 0;

foreach ($appointments as $appointment) {

    if ($appointment["status"] === "Pending") {
        $pending++;
    }

    if ($appointment["status"] === "Confirmed") {
        $confirmed++;
    }

    if ($appointment["status"] === "Completed") {
        $completed++;
    }
}

/* --------------------------------------------------
   PET IMAGES
-------------------------------------------------- */

$species_images = [

    "dog" =>
    "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=800&q=80",

    "cat" =>
    "https://images.unsplash.com/photo-1518791841217-8f162f1e1131?auto=format&fit=crop&w=800&q=80",

    "rabbit" =>
    "https://images.unsplash.com/photo-1585110396000-c9ffd4e4b308?auto=format&fit=crop&w=800&q=80",

    "bird" =>
    "https://images.unsplash.com/photo-1444464666168-49d633b86797?auto=format&fit=crop&w=800&q=80",

    "parrot" =>
    "https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=800&q=80",

    "hamster" =>
    "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=800&q=80",

    "turtle" =>
    "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=800&q=80",

    "fish" =>
    "https://images.unsplash.com/photo-1520990260152-9ad1c95f0d7e?auto=format&fit=crop&w=800&q=80"

];

function getAppointmentPetImage($appointment)
{
    global $species_images;

    if (!empty($appointment["pet_image"])) {

        $paths = [

            "uploads/pets/" . $appointment["pet_image"],

            "uploads/" . $appointment["pet_image"],

            $appointment["pet_image"]

        ];

        foreach ($paths as $path) {

            if (file_exists($path)) {

                return "/pet_care/" . ltrim($path, "/");
            }
        }
    }

    $species = strtolower(trim($appointment["species"]));

    if (isset($species_images[$species])) {
        return $species_images[$species];
    }

    return "https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=800&q=80";
}

$display_name = $_SESSION["user_name"] ?? "User";

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Appointments - Pet Care</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect"
      href="https://fonts.gstatic.com"
      crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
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
    align-items: center;
    justify-content: center;
    font-size: 27px;
}

.logo-text h2 {
    font-size: 18px;
}

.logo-text p {
    font-size: 11px;
    color: #71818d;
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
}

/* STATS */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 18px;
    border: 1px solid #edf2f6;
    box-shadow: 0 7px 20px rgba(49,76,96,0.05);
}

.stat-icon {
    width: 43px;
    height: 43px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
    font-size: 20px;
}

.pink {
    background: #ffe5ef;
}

.blue {
    background: #e2f5ff;
}

.stat-card h3 {
    font-size: 23px;
    margin-bottom: 2px;
}

.stat-card p {
    color: #7c8b96;
    font-size: 12px;
}

/* ALERT */

.alert {
    background: #e9fff2;
    border: 1px solid #c7efd7;
    color: #28764a;
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 22px;
    font-size: 13px;
}

/* HEADER */

.page-header {
    background: linear-gradient(135deg, #ffe5ef, #e2f5ff);
    border-radius: 20px;
    padding: 25px;
    margin-bottom: 25px;
}

.page-header h2 {
    font-size: 22px;
    margin-bottom: 6px;
}

.page-header p {
    color: #667783;
    font-size: 13px;
}

/* APPOINTMENTS */

.appointments-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.appointment-card {
    background: white;
    border-radius: 20px;
    padding: 18px;
    border: 1px solid #edf2f6;
    box-shadow: 0 7px 22px rgba(49,76,96,0.06);
}

.pet-section {
    display: flex;
    gap: 15px;
    margin-bottom: 18px;
}

.pet-image {
    width: 95px;
    height: 95px;
    border-radius: 15px;
    object-fit: cover;
}

.pet-info h3 {
    font-size: 17px;
    margin-bottom: 4px;
}

.pet-info p {
    color: #7b8b96;
    font-size: 12px;
    margin-bottom: 4px;
}

.service-name {
    color: #e8759a !important;
    font-weight: 600;
}

.details {
    background: #f8fbff;
    border-radius: 14px;
    padding: 13px;
    margin-bottom: 15px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 0;
    font-size: 12px;
    border-bottom: 1px solid #e7edf2;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    color: #7c8b96;
}

.detail-value {
    font-weight: 600;
    text-align: right;
}

/* STATUS */

.status {
    display: inline-block;
    padding: 5px 11px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
}

.status-Pending {
    background: #fff3d8;
    color: #a47718;
}

.status-Confirmed {
    background: #e3f4ff;
    color: #28739c;
}

.status-Completed {
    background: #e5fff0;
    color: #258653;
}

.status-Cancelled {
    background: #ffe7ec;
    color: #b74b62;
}

/* PAYMENT */

.payment-status {
    margin: 12px 0;
    padding: 10px 13px;
    border-radius: 10px;
    font-size: 12px;
}

.payment-paid {
    background: #e8fff1;
    color: #24834e;
}

.payment-unpaid {
    background: #fff5df;
    color: #9a711d;
}

/* BUTTONS */

.actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    text-decoration: none;
    border: none;
    cursor: pointer;
    padding: 10px 14px;
    border-radius: 10px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 600;
    transition: 0.3s;
}

.btn:hover {
    transform: translateY(-2px);
}

.btn-view {
    background: #e3f4ff;
    color: #396b84;
}

.btn-pay {
    background: linear-gradient(135deg, #e8759a, #a9dcfa);
    color: white;
}

.btn-cancel {
    background: #ffe8ee;
    color: #b74b62;
}

/* EMPTY */

.empty {
    background: white;
    border-radius: 20px;
    text-align: center;
    padding: 55px 20px;
    border: 1px solid #edf2f6;
}

.empty-icon {
    font-size: 55px;
    margin-bottom: 15px;
}

.empty h3 {
    margin-bottom: 7px;
}

.empty p {
    color: #7b8b96;
    font-size: 13px;
    margin-bottom: 18px;
}

.book-btn {
    display: inline-block;
    text-decoration: none;
    background: #e8759a;
    color: white;
    padding: 12px 20px;
    border-radius: 11px;
    font-size: 13px;
    font-weight: 600;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .appointments-grid {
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

    .stats {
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

        <a href="/pet_care/book_appointment.php">
            <span class="menu-icon">📅</span>
            Book Appointment
        </a>

        <a href="/pet_care/appointments.php" class="active">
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

            <h1>My Appointments</h1>

            <p>
                View, manage and pay for your pet appointments
            </p>

        </div>

        <div class="admin-profile">

            <strong>
                <?php echo htmlspecialchars($display_name); ?>
            </strong>

            <div class="avatar">
                👤
            </div>

        </div>

    </div>


    <?php if (!empty($message)): ?>

        <div class="alert">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <!-- STATS -->

    <div class="stats">

        <div class="stat-card">

            <div class="stat-icon pink">
                📋
            </div>

            <h3><?php echo $total; ?></h3>

            <p>Total Appointments</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                ⏳
            </div>

            <h3><?php echo $pending; ?></h3>

            <p>Pending</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon blue">
                ✅
            </div>

            <h3><?php echo $confirmed; ?></h3>

            <p>Confirmed</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon pink">
                🏆
            </div>

            <h3><?php echo $completed; ?></h3>

            <p>Completed</p>

        </div>

    </div>


    <div class="page-header">

        <h2>🐾 Your Pet Appointments</h2>

        <p>
            Pay for pending appointments and manage your bookings from here.
        </p>

    </div>


    <?php if (count($appointments) === 0): ?>

        <div class="empty">

            <div class="empty-icon">
                📅
            </div>

            <h3>No Appointments Yet</h3>

            <p>
                You haven't booked any appointments for your pets.
            </p>

            <a
                href="/pet_care/book_appointment.php"
                class="book-btn"
            >
                + Book Appointment
            </a>

        </div>

    <?php else: ?>

        <div class="appointments-grid">

            <?php foreach ($appointments as $appointment): ?>

                <div class="appointment-card">

                    <div class="pet-section">

                        <img
                            src="<?php echo htmlspecialchars(getAppointmentPetImage($appointment)); ?>"
                            class="pet-image"
                            alt="Pet"
                        >

                        <div class="pet-info">

                            <h3>
                                <?php echo htmlspecialchars($appointment["pet_name"]); ?>
                            </h3>

                            <p>
                                <?php
                                echo htmlspecialchars(
                                    ucfirst($appointment["species"])
                                );
                                ?>

                                <?php if (!empty($appointment["breed"])): ?>

                                    •
                                    <?php echo htmlspecialchars($appointment["breed"]); ?>

                                <?php endif; ?>

                            </p>

                            <p class="service-name">
                                🩺
                                <?php echo htmlspecialchars($appointment["service_name"]); ?>
                            </p>

                        </div>

                    </div>


                    <div class="details">

                        <div class="detail-row">

                            <span class="detail-label">
                                Date
                            </span>

                            <span class="detail-value">
                                <?php
                                echo htmlspecialchars(
                                    date(
                                        "d M Y",
                                        strtotime($appointment["appointment_date"])
                                    )
                                );
                                ?>
                            </span>

                        </div>


                        <div class="detail-row">

                            <span class="detail-label">
                                Time
                            </span>

                            <span class="detail-value">
                                <?php echo htmlspecialchars($appointment["appointment_time"]); ?>
                            </span>

                        </div>


                        <div class="detail-row">

                            <span class="detail-label">
                                Amount
                            </span>

                            <span class="detail-value">
                                ₹<?php echo number_format((float)$appointment["price"], 2); ?>
                            </span>

                        </div>


                        <div class="detail-row">

                            <span class="detail-label">
                                Appointment
                            </span>

                            <span class="detail-value">

                                <span class="status status-<?php echo htmlspecialchars($appointment["status"]); ?>">

                                    <?php echo htmlspecialchars($appointment["status"]); ?>

                                </span>

                            </span>

                        </div>

                    </div>


                    <?php if ($appointment["payment_status"] === "Success"): ?>

                        <div class="payment-status payment-paid">

                            ✅ Payment Completed

                        </div>

                    <?php elseif (
                        $appointment["status"] === "Pending" ||
                        $appointment["status"] === "Confirmed"
                    ): ?>

                        <div class="payment-status payment-unpaid">

                            💳 Payment Required

                        </div>

                    <?php endif; ?>


                    <div class="actions">

                        <a
                            href="/pet_care/appointment_details.php?id=<?php echo $appointment["id"]; ?>"
                            class="btn btn-view"
                        >
                            👁 View Details
                        </a>


                        <?php if (
                            $appointment["payment_status"] !== "Success" &&
                            (
                                $appointment["status"] === "Pending" ||
                                $appointment["status"] === "Confirmed"
                            )
                        ): ?>

                            <a
                                href="/pet_care/payment.php?appointment_id=<?php echo $appointment["id"]; ?>"
                                class="btn btn-pay"
                            >
                                💳 Pay Now
                            </a>

                        <?php endif; ?>


                        <?php if (
                            $appointment["status"] === "Pending" ||
                            $appointment["status"] === "Confirmed"
                        ): ?>

                            <a
                                href="/pet_care/appointments.php?cancel=<?php echo $appointment["id"]; ?>"
                                class="btn btn-cancel"
                                onclick="return confirm('Are you sure you want to cancel this appointment?');"
                            >
                                ✕ Cancel
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>