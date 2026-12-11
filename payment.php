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


/* --------------------------------------------------
   APPOINTMENT ID
-------------------------------------------------- */

$appointment_id = isset($_GET["appointment_id"])
    ? (int)$_GET["appointment_id"]
    : 0;

if ($appointment_id <= 0) {
    die("Invalid appointment.");
}


/* --------------------------------------------------
   GET APPOINTMENT
-------------------------------------------------- */

$stmt = $conn->prepare("
    SELECT
        a.id AS appointment_id,
        a.user_id,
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
    die("Appointment not found.");
}


/* --------------------------------------------------
   CHECK APPOINTMENT STATUS
-------------------------------------------------- */

if (
    $appointment["status"] !== "Pending" &&
    $appointment["status"] !== "Confirmed"
) {
    die("Payment is not available for this appointment.");
}


/* --------------------------------------------------
   CHECK EXISTING PAYMENT
-------------------------------------------------- */

$payment_check = $conn->prepare("
    SELECT payment_status
    FROM payments
    WHERE appointment_id = ?
    AND user_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$payment_check->bind_param(
    "ii",
    $appointment_id,
    $user_id
);

$payment_check->execute();

$payment_result = $payment_check->get_result();

$existing_payment = $payment_result->fetch_assoc();


if (
    $existing_payment &&
    $existing_payment["payment_status"] === "Success"
) {

    header(
        "Location: /pet_care/payment_success.php?appointment_id=" .
        $appointment_id
    );

    exit();
}


/* --------------------------------------------------
   PAYMENT
-------------------------------------------------- */

$error = "";


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $payment_method = trim($_POST["payment_method"] ?? "");

    $card_number = preg_replace(
        "/\s+/",
        "",
        $_POST["card_number"] ?? ""
    );

    $expiry = trim($_POST["expiry"] ?? "");

    $cvv = trim($_POST["cvv"] ?? "");

    $upi_id = trim($_POST["upi_id"] ?? "");


    if ($payment_method === "") {

        $error = "Please select a payment method.";

    } elseif ($payment_method === "Card") {

        if (
            strlen($card_number) < 12 ||
            strlen($card_number) > 19
        ) {

            $error = "Please enter a valid card number.";

        } elseif (!preg_match("/^[0-9]{2}\/[0-9]{2}$/", $expiry)) {

            $error = "Please enter expiry date in MM/YY format.";

        } elseif (!preg_match("/^[0-9]{3,4}$/", $cvv)) {

            $error = "Please enter a valid CVV.";

        }

    } elseif ($payment_method === "UPI") {

        if (empty($upi_id) || strpos($upi_id, "@") === false) {

            $error = "Please enter a valid UPI ID.";

        }

    }


    /* --------------------------------------------------
       PROCESS PAYMENT
    -------------------------------------------------- */

    if (empty($error)) {

        /*
         * This is a DEMO payment flow for your college project.
         *
         * It does not charge a real bank/card/UPI account.
         */

        $payment_id =
            "PAY" .
            date("YmdHis") .
            strtoupper(substr(md5(uniqid()), 0, 6));


        $amount = (float)$appointment["price"];

        $payment_status = "Success";


        /* ----------------------------------------------
           INSERT PAYMENT
        ---------------------------------------------- */

        $insert = $conn->prepare("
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

        $insert->bind_param(
            "iidss",
            $appointment_id,
            $user_id,
            $amount,
            $payment_id,
            $payment_status
        );


        if ($insert->execute()) {


            /* ------------------------------------------
               UPDATE APPOINTMENT
            ------------------------------------------ */

            $new_status = "Confirmed";


            $update = $conn->prepare("
                UPDATE appointments
                SET status = ?
                WHERE id = ?
                AND user_id = ?
            ");

            $update->bind_param(
                "sii",
                $new_status,
                $appointment_id,
                $user_id
            );

            $update->execute();


            /* ------------------------------------------
               GO TO SUCCESS PAGE
            ------------------------------------------ */

            header(
                "Location: /pet_care/payment_success.php" .
                "?appointment_id=" .
                $appointment_id .
                "&payment_id=" .
                urlencode($payment_id) .
                "&payment_method=" .
                urlencode($payment_method)
            );

            exit();

        } else {

            $error =
                "Payment could not be processed. Please try again.";
        }
    }
}


/* --------------------------------------------------
   PET IMAGE
-------------------------------------------------- */

$pet_image = "";

if (!empty($appointment["pet_image"])) {

    $paths = [

        "uploads/pets/" . $appointment["pet_image"],

        "uploads/" . $appointment["pet_image"],

        $appointment["pet_image"]

    ];

    foreach ($paths as $path) {

        if (file_exists($path)) {

            $pet_image =
                "/pet_care/" .
                ltrim($path, "/");

            break;
        }
    }
}


/* --------------------------------------------------
   FALLBACK IMAGE
-------------------------------------------------- */

if ($pet_image === "") {

    $species =
        strtolower(trim($appointment["species"]));

    $images = [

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


    if (isset($images[$species])) {
        $pet_image = $images[$species];
    } else {
        $pet_image =
            "https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=800&q=80";
    }
}


$display_name =
    $_SESSION["user_name"] ?? "User";

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Pay Now - Pet Care</title>

<link rel="preconnect"
      href="https://fonts.googleapis.com">

<link rel="preconnect"
      href="https://fonts.gstatic.com"
      crossorigin>

<link
href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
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
    justify-content: center;
    align-items: center;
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

.profile {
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
    justify-content: center;
    align-items: center;
}

/* PAYMENT */

.payment-container {
    max-width: 1000px;
    margin: auto;
    display: grid;
    grid-template-columns: 0.85fr 1.15fr;
    gap: 25px;
}

.card {
    background: white;
    border-radius: 22px;
    padding: 25px;
    border: 1px solid #edf2f6;
    box-shadow: 0 8px 28px rgba(49,76,96,0.06);
}

/* APPOINTMENT */

.pet-image {
    width: 100%;
    height: 260px;
    object-fit: cover;
    border-radius: 18px;
    margin-bottom: 18px;
}

.card h2 {
    font-size: 20px;
    margin-bottom: 6px;
}

.card-subtitle {
    color: #7c8b96;
    font-size: 12px;
    margin-bottom: 20px;
}

.detail {
    display: flex;
    justify-content: space-between;
    padding: 11px 0;
    border-bottom: 1px solid #e8eef2;
    font-size: 13px;
}

.detail:last-child {
    border-bottom: none;
}

.label {
    color: #7c8b96;
}

.value {
    font-weight: 600;
    text-align: right;
}

/* AMOUNT */

.amount-box {
    margin-top: 20px;
    padding: 18px;
    border-radius: 15px;
    background: linear-gradient(135deg, #ffe5ef, #e3f5ff);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.amount-box span {
    font-size: 13px;
}

.amount-box strong {
    font-size: 25px;
    color: #e8759a;
}

/* FORM */

.payment-title {
    font-size: 21px;
    margin-bottom: 20px;
}

.method-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 22px;
}

.method {
    border: 1px solid #dfe8ed;
    border-radius: 13px;
    padding: 15px;
    cursor: pointer;
    text-align: center;
    font-size: 13px;
    transition: 0.3s;
}

.method:hover {
    border-color: #e8759a;
}

.method.active {
    border: 2px solid #e8759a;
    background: #fff7fa;
}

.method-icon {
    font-size: 25px;
    margin-bottom: 5px;
}

.form-group {
    margin-bottom: 17px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 7px;
}

.form-group input {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce5eb;
    border-radius: 11px;
    font-family: inherit;
    outline: none;
    font-size: 13px;
}

.form-group input:focus {
    border-color: #e8759a;
}

.card-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

/* PAYMENT SECTIONS */

.payment-section {
    display: none;
}

.payment-section.active {
    display: block;
}

/* ERROR */

.error {
    background: #fff0f3;
    color: #b7445e;
    border: 1px solid #ffd0da;
    padding: 13px 16px;
    border-radius: 11px;
    font-size: 12px;
    margin-bottom: 18px;
}

/* PAY BUTTON */

.pay-button {
    width: 100%;
    border: none;
    padding: 15px;
    border-radius: 12px;
    background: linear-gradient(135deg, #e8759a, #9edcff);
    color: white;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.pay-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(232,117,154,0.2);
}

.secure {
    text-align: center;
    color: #7c8b96;
    font-size: 11px;
    margin-top: 14px;
}

/* DEMO */

.demo-note {
    margin-top: 15px;
    padding: 12px;
    background: #f4faff;
    border-radius: 10px;
    color: #607b8a;
    font-size: 11px;
    line-height: 1.6;
}

/* RESPONSIVE */

@media (max-width: 950px) {

    .payment-container {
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

            <h1>Make Payment</h1>

            <p>
                Complete your pet care appointment payment
            </p>

        </div>

        <div class="profile">

            <strong>
                <?php echo htmlspecialchars($display_name); ?>
            </strong>

            <div class="avatar">
                👤
            </div>

        </div>

    </div>


    <div class="payment-container">

        <!-- APPOINTMENT SUMMARY -->

        <div class="card">

            <img
                src="<?php echo htmlspecialchars($pet_image); ?>"
                class="pet-image"
                alt="Pet"
            >


            <h2>
                <?php echo htmlspecialchars($appointment["pet_name"]); ?>
            </h2>

            <p class="card-subtitle">
                <?php echo htmlspecialchars($appointment["service_name"]); ?>
            </p>


            <div class="detail">

                <span class="label">
                    Appointment ID
                </span>

                <span class="value">
                    #<?php echo $appointment_id; ?>
                </span>

            </div>


            <div class="detail">

                <span class="label">
                    Date
                </span>

                <span class="value">
                    <?php echo htmlspecialchars($appointment["appointment_date"]); ?>
                </span>

            </div>


            <div class="detail">

                <span class="label">
                    Time
                </span>

                <span class="value">
                    <?php echo htmlspecialchars($appointment["appointment_time"]); ?>
                </span>

            </div>


            <div class="detail">

                <span class="label">
                    Service
                </span>

                <span class="value">
                    <?php echo htmlspecialchars($appointment["service_name"]); ?>
                </span>

            </div>


            <div class="amount-box">

                <span>
                    Total Amount
                </span>

                <strong>
                    ₹<?php echo number_format((float)$appointment["price"], 2); ?>
                </strong>

            </div>

        </div>


        <!-- PAYMENT FORM -->

        <div class="card">

            <h2 class="payment-title">
                💳 Choose Payment Method
            </h2>


            <?php if (!empty($error)): ?>

                <div class="error">

                    <?php echo htmlspecialchars($error); ?>

                </div>

            <?php endif; ?>


            <form method="POST">


                <div class="method-grid">

                    <div
                        class="method active"
                        id="cardMethod"
                        onclick="selectMethod('Card')"
                    >

                        <div class="method-icon">
                            💳
                        </div>

                        Card

                    </div>


                    <div
                        class="method"
                        id="upiMethod"
                        onclick="selectMethod('UPI')"
                    >

                        <div class="method-icon">
                            📱
                        </div>

                        UPI

                    </div>

                </div>


                <input
                    type="hidden"
                    name="payment_method"
                    id="payment_method"
                    value="Card"
                >


                <!-- CARD -->

                <div
                    class="payment-section active"
                    id="cardSection"
                >

                    <div class="form-group">

                        <label>
                            Card Number
                        </label>

                        <input
                            type="text"
                            name="card_number"
                            maxlength="19"
                            placeholder="1234 5678 9012 3456"
                            oninput="formatCard(this)"
                        >

                    </div>


                    <div class="card-row">

                        <div class="form-group">

                            <label>
                                Expiry Date
                            </label>

                            <input
                                type="text"
                                name="expiry"
                                maxlength="5"
                                placeholder="MM/YY"
                            >

                        </div>


                        <div class="form-group">

                            <label>
                                CVV
                            </label>

                            <input
                                type="password"
                                name="cvv"
                                maxlength="4"
                                placeholder="123"
                            >

                        </div>

                    </div>

                </div>


                <!-- UPI -->

                <div
                    class="payment-section"
                    id="upiSection"
                >

                    <div class="form-group">

                        <label>
                            UPI ID
                        </label>

                        <input
                            type="text"
                            name="upi_id"
                            placeholder="example@upi"
                        >

                    </div>

                </div>


                <button
                    type="submit"
                    class="pay-button"
                    onclick="return confirmPayment();"
                >

                    🔒 Pay ₹<?php echo number_format((float)$appointment["price"], 2); ?>

                </button>


                <div class="secure">

                    🔒 Secure Demo Payment

                </div>


                <div class="demo-note">

                    <strong>Project Demo:</strong>
                    This payment screen simulates an online payment for your academic project.
                    It does not charge a real card or UPI account.

                </div>

            </form>

        </div>

    </div>

</div>


<script>

function selectMethod(method) {

    document.getElementById("payment_method").value = method;


    document.getElementById("cardMethod")
        .classList.remove("active");

    document.getElementById("upiMethod")
        .classList.remove("active");


    document.getElementById("cardSection")
        .classList.remove("active");

    document.getElementById("upiSection")
        .classList.remove("active");


    if (method === "Card") {

        document.getElementById("cardMethod")
            .classList.add("active");

        document.getElementById("cardSection")
            .classList.add("active");

    } else {

        document.getElementById("upiMethod")
            .classList.add("active");

        document.getElementById("upiSection")
            .classList.add("active");

    }

}


function formatCard(input) {

    let value = input.value
        .replace(/\D/g, "")
        .substring(0, 16);

    let formatted = "";

    for (let i = 0; i < value.length; i++) {

        if (i > 0 && i % 4 === 0) {
            formatted += " ";
        }

        formatted += value[i];
    }

    input.value = formatted;
}


function confirmPayment() {

    const method =
        document.getElementById("payment_method").value;

    if (method === "Card") {

        const card =
            document.querySelector(
                'input[name="card_number"]'
            ).value.replace(/\s/g, "");

        const expiry =
            document.querySelector(
                'input[name="expiry"]'
            ).value;

        const cvv =
            document.querySelector(
                'input[name="cvv"]'
            ).value;


        if (
            card.length < 12 ||
            expiry.length !== 5 ||
            cvv.length < 3
        ) {

            alert(
                "Please enter valid demo card details."
            );

            return false;
        }

    } else {

        const upi =
            document.querySelector(
                'input[name="upi_id"]'
            ).value;

        if (
            upi === "" ||
            !upi.includes("@")
        ) {

            alert(
                "Please enter a valid demo UPI ID."
            );

            return false;
        }

    }


    return confirm(
        "Do you want to complete this payment?"
    );
}

</script>

</body>
</html>