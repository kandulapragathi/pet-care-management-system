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

/* --------------------------------------------------
   GET APPOINTMENT ID
-------------------------------------------------- */

$appointment_id = 0;

if (isset($_POST["appointment_id"])) {
    $appointment_id = (int)$_POST["appointment_id"];
} elseif (isset($_GET["appointment_id"])) {
    $appointment_id = (int)$_GET["appointment_id"];
} elseif (isset($_POST["id"])) {
    $appointment_id = (int)$_POST["id"];
} elseif (isset($_GET["id"])) {
    $appointment_id = (int)$_GET["id"];
}

if ($appointment_id <= 0) {
    die("Invalid appointment ID.");
}

/* --------------------------------------------------
   PAYMENT DETAILS
-------------------------------------------------- */

$payment_id = "";

if (isset($_POST["payment_id"])) {
    $payment_id = trim($_POST["payment_id"]);
} elseif (isset($_GET["payment_id"])) {
    $payment_id = trim($_GET["payment_id"]);
}

if ($payment_id === "") {
    $payment_id = "PAY-" . date("YmdHis") . "-" . $appointment_id;
}


$payment_method = "";

if (isset($_POST["payment_method"])) {
    $payment_method = trim($_POST["payment_method"]);
} elseif (isset($_GET["payment_method"])) {
    $payment_method = trim($_GET["payment_method"]);
}

if ($payment_method === "") {
    $payment_method = "Online Payment";
}


/* --------------------------------------------------
   GET APPOINTMENT
-------------------------------------------------- */

$stmt = $conn->prepare("
    SELECT
        a.id AS appointment_id,
        a.user_id,
        a.pet_id,
        a.service_id,
        a.appointment_date,
        a.appointment_time,
        a.status,

        u.name AS user_name,
        u.email AS user_email,

        p.pet_name,
        p.species,
        p.breed,
        p.pet_image,

        s.service_name,
        s.description,
        s.price

    FROM appointments a

    INNER JOIN users u
        ON a.user_id = u.id

    INNER JOIN pets p
        ON a.pet_id = p.id

    INNER JOIN services s
        ON a.service_id = s.id

    WHERE a.id = ?
    AND a.user_id = ?

    LIMIT 1
");

$stmt->bind_param(
    "ii",
    $appointment_id,
    $user_id
);

$stmt->execute();

$result = $stmt->get_result();

$appointment = $result->fetch_assoc();

if (!$appointment) {
    die("Appointment not found or you do not have permission to access it.");
}


/* --------------------------------------------------
   PAYMENT AMOUNT
-------------------------------------------------- */

$amount = (float)$appointment["price"];


/* --------------------------------------------------
   CHECK EXISTING PAYMENT
-------------------------------------------------- */

$existing_payment = null;

$existing_stmt = $conn->prepare("
    SELECT
        id,
        payment_id,
        payment_status,
        amount,
        payment_date
    FROM payments
    WHERE appointment_id = ?
    AND user_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$existing_stmt->bind_param(
    "ii",
    $appointment_id,
    $user_id
);

$existing_stmt->execute();

$existing_result = $existing_stmt->get_result();

if ($existing_result->num_rows > 0) {
    $existing_payment = $existing_result->fetch_assoc();
}


/* --------------------------------------------------
   CHECK IF ALREADY SUCCESSFUL
-------------------------------------------------- */

if (
    $existing_payment &&
    $existing_payment["payment_status"] === "Success"
) {

    $payment_id = $existing_payment["payment_id"];

    $payment_success = true;
    $email_sent = false;

    /*
     * The payment was already recorded.
     * We still try to send the confirmation email.
     */

    $email_sent = sendPaymentSuccessEmail(
        $appointment["user_email"],
        $appointment["user_name"],
        $appointment_id,
        $payment_id,
        $appointment["pet_name"],
        $appointment["service_name"],
        $appointment["appointment_date"],
        $appointment["appointment_time"],
        $payment_method,
        $amount
    );

    if ($email_sent) {
        $email_message =
            "Payment confirmation email has been sent to " .
            htmlspecialchars($appointment["user_email"]) . ".";
    } else {
        $email_message =
            "Payment is already successful, but the confirmation email could not be sent.";
    }

} else {

    /* --------------------------------------------------
       RECORD PAYMENT
    -------------------------------------------------- */

    $payment_status = "Success";

    $insert_payment = $conn->prepare("
        INSERT INTO payments
        (
            appointment_id,
            user_id,
            amount,
            payment_id,
            payment_status,
            payment_date
        )
        VALUES (?, ?, ?, ?, ?, NOW())
    ");

    $insert_payment->bind_param(
        "iidss",
        $appointment_id,
        $user_id,
        $amount,
        $payment_id,
        $payment_status
    );


    if (!$insert_payment->execute()) {

        die(
            "Payment could not be recorded. " .
            htmlspecialchars($conn->error)
        );
    }


    /* --------------------------------------------------
       UPDATE APPOINTMENT STATUS
    -------------------------------------------------- */

    $new_status = "Confirmed";

    $update_appointment = $conn->prepare("
        UPDATE appointments
        SET status = ?
        WHERE id = ?
        AND user_id = ?
    ");

    $update_appointment->bind_param(
        "sii",
        $new_status,
        $appointment_id,
        $user_id
    );

    $update_appointment->execute();


    /* --------------------------------------------------
       SEND PAYMENT SUCCESS EMAIL
    -------------------------------------------------- */

    $email_sent = sendPaymentSuccessEmail(
        $appointment["user_email"],
        $appointment["user_name"],
        $appointment_id,
        $payment_id,
        $appointment["pet_name"],
        $appointment["service_name"],
        $appointment["appointment_date"],
        $appointment["appointment_time"],
        $payment_method,
        $amount
    );


    $payment_success = true;


    if ($email_sent) {

        $email_message =
            "Payment confirmation email has been sent to " .
            htmlspecialchars($appointment["user_email"]) . ".";

    } else {

        $email_message =
            "Payment was successful, but the confirmation email could not be sent.";
    }

}


/* --------------------------------------------------
   PET IMAGE
-------------------------------------------------- */

$pet_image = "";

if (!empty($appointment["pet_image"])) {

    $possible_images = [

        "uploads/pets/" . $appointment["pet_image"],

        "uploads/" . $appointment["pet_image"],

        $appointment["pet_image"]

    ];

    foreach ($possible_images as $image_path) {

        if (file_exists($image_path)) {

            $pet_image = "/pet_care/" . ltrim($image_path, "/");

            break;
        }
    }
}


/* --------------------------------------------------
   FALLBACK PET IMAGE
-------------------------------------------------- */

if ($pet_image === "") {

    $species = strtolower(trim($appointment["species"]));

    $fallback_images = [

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

    if (isset($fallback_images[$species])) {

        $pet_image = $fallback_images[$species];

    } else {

        $pet_image =
            "https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=800&q=80";
    }
}


/* --------------------------------------------------
   DISPLAY NAME
-------------------------------------------------- */

$display_name =
    $_SESSION["user_name"] ??
    $appointment["user_name"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payment Successful - Pet Care</title>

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

/* SUCCESS */

.success-container {
    max-width: 900px;
    margin: 20px auto;
}

.success-card {
    background: white;
    border-radius: 24px;
    padding: 35px;
    box-shadow: 0 10px 35px rgba(49,76,96,0.08);
    border: 1px solid #edf2f6;
}

.success-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: #e5fff0;
    color: #28a763;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 40px;
    margin: 0 auto 18px;
}

.success-title {
    text-align: center;
}

.success-title h2 {
    font-size: 27px;
    margin-bottom: 8px;
}

.success-title p {
    color: #758592;
    font-size: 13px;
}

/* EMAIL MESSAGE */

.email-message {
    margin-top: 20px;
    padding: 14px 18px;
    border-radius: 12px;
    background: #fff7fa;
    border: 1px solid #ffd5e2;
    color: #a94d69;
    font-size: 13px;
    text-align: center;
}

/* APPOINTMENT */

.details {
    margin-top: 28px;
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 25px;
}

.pet-image {
    width: 220px;
    height: 220px;
    border-radius: 20px;
    object-fit: cover;
}

.info-box {
    background: #f8fbff;
    border-radius: 18px;
    padding: 22px;
}

.info-box h3 {
    font-size: 19px;
    margin-bottom: 18px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding: 11px 0;
    border-bottom: 1px solid #e5edf2;
    font-size: 13px;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    color: #758592;
}

.info-value {
    font-weight: 600;
    text-align: right;
}

/* STATUS */

.status-success {
    display: inline-block;
    background: #e4fff0;
    color: #238b55;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
}

/* BUTTONS */

.buttons {
    display: flex;
    justify-content: center;
    gap: 12px;
    margin-top: 28px;
}

.btn {
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 11px;
    font-size: 13px;
    font-weight: 600;
    transition: 0.3s;
}

.btn-primary {
    background: #e8759a;
    color: white;
}

.btn-secondary {
    background: #e3f4ff;
    color: #3c657c;
}

.btn:hover {
    transform: translateY(-2px);
}

/* RESPONSIVE */

@media (max-width: 850px) {

    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;
        width: calc(100% - 210px);
        padding: 20px;
    }

    .details {
        grid-template-columns: 1fr;
    }

    .pet-image {
        width: 100%;
        height: 280px;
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

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .buttons {
        flex-direction: column;
    }

    .btn {
        text-align: center;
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

            <h1>Payment Successful</h1>

            <p>
                Your pet care appointment payment has been completed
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


    <div class="success-container">

        <div class="success-card">

            <div class="success-icon">
                ✓
            </div>


            <div class="success-title">

                <h2>Payment Successful!</h2>

                <p>
                    Your appointment has been confirmed successfully.
                </p>

            </div>


            <div class="email-message">

                📧
                <?php echo $email_message; ?>

            </div>


            <div class="details">

                <div>

                    <img
                        src="<?php echo htmlspecialchars($pet_image); ?>"
                        class="pet-image"
                        alt="Pet"
                    >

                </div>


                <div class="info-box">

                    <h3>
                        🐾 Appointment Details
                    </h3>


                    <div class="info-row">

                        <span class="info-label">
                            Appointment ID
                        </span>

                        <span class="info-value">
                            #<?php echo $appointment_id; ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Payment ID
                        </span>

                        <span class="info-value">
                            <?php echo htmlspecialchars($payment_id); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Pet
                        </span>

                        <span class="info-value">
                            <?php echo htmlspecialchars($appointment["pet_name"]); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Service
                        </span>

                        <span class="info-value">
                            <?php echo htmlspecialchars($appointment["service_name"]); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Date
                        </span>

                        <span class="info-value">
                            <?php echo htmlspecialchars($appointment["appointment_date"]); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Time
                        </span>

                        <span class="info-value">
                            <?php echo htmlspecialchars($appointment["appointment_time"]); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Payment Method
                        </span>

                        <span class="info-value">
                            <?php echo htmlspecialchars($payment_method); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Amount Paid
                        </span>

                        <span class="info-value">
                            ₹<?php echo number_format($amount, 2); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Payment Status
                        </span>

                        <span class="info-value">

                            <span class="status-success">
                                SUCCESS
                            </span>

                        </span>

                    </div>

                </div>

            </div>


            <div class="buttons">

                <a
                    href="/pet_care/appointments.php"
                    class="btn btn-primary"
                >
                    📋 My Appointments
                </a>


                <a
                    href="/pet_care/dashboard.php"
                    class="btn btn-secondary"
                >
                    🏠 Dashboard
                </a>

            </div>

        </div>

    </div>

</div>

</body>

</html>