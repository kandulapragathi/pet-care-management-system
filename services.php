<?php
session_start();
require_once "db.php";

$is_logged_in = isset($_SESSION["user_id"]);
$user_name = $_SESSION["user_name"] ?? "";

$services = $conn->query(
    "SELECT id, service_name, description
     FROM services
     ORDER BY id ASC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>PetCare+ Services</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link
href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
rel="stylesheet"
>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: "Inter", Arial, sans-serif;
    background: #fff8fb;
    color: #3f4354;
}

/* ================= HEADER ================= */

header {
    background: #ffffff;
    border-bottom: 1px solid #edf0f3;
    padding: 16px 6%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 100;
}

.logo {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: #3f4354;
}

.logo-icon {
    width: 42px;
    height: 42px;
    border-radius: 13px;

    background: linear-gradient(
        135deg,
        #f3b6cc,
        #a9d8ec
    );

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 21px;
}

.logo strong {
    font-size: 18px;
}

.logo span {
    display: block;
    color: #9299a5;
    font-size: 8px;
    letter-spacing: 1px;
    margin-top: 2px;
}

nav {
    display: flex;
    align-items: center;
    gap: 8px;
}

nav a {
    text-decoration: none;
    color: #666d7b;
    font-size: 11px;
    font-weight: 600;
    padding: 9px 13px;
    border-radius: 9px;
    transition: .2s;
}

nav a:hover {
    background: #e7f6fc;
    color: #3f4354;
}

nav a.active {
    background: #fde8f0;
    color: #3f4354;
}

.nav-button {
    background: #a9d8ec !important;
    color: #3f4354 !important;
}

/* ================= HERO ================= */

.hero {
    margin: 35px 6% 25px;

    min-height: 260px;

    border-radius: 25px;

    background:
        linear-gradient(
            110deg,
            #fde8f0,
            #e7f6fc
        );

    position: relative;

    overflow: hidden;

    padding: 45px 50px;

    display: flex;

    align-items: center;
}

.hero-content {
    max-width: 650px;
    position: relative;
    z-index: 2;
}

.hero small {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.2px;
    color: #78808d;
    text-transform: uppercase;
}

.hero h1 {
    margin: 10px 0;
    font-size: 35px;
    line-height: 1.15;
}

.hero p {
    margin: 0;
    color: #727a87;
    font-size: 13px;
    line-height: 1.7;
    max-width: 580px;
}

.hero-paw {
    position: absolute;
    right: 45px;
    bottom: -35px;
    font-size: 180px;
    opacity: .08;
}

/* ================= PAGE INTRO ================= */

.intro {
    text-align: center;
    padding: 15px 20px 30px;
}

.intro h2 {
    margin: 0 0 8px;
    font-size: 22px;
}

.intro p {
    margin: 0 auto;
    max-width: 650px;
    color: #858d99;
    font-size: 11px;
    line-height: 1.7;
}

/* ================= SERVICES ================= */

.services {
    padding: 0 6% 55px;
}

.service-grid {
    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 18px;
}

.service-card {
    background: #ffffff;

    border: 1px solid #e9edf2;

    border-radius: 18px;

    padding: 23px;

    min-height: 210px;

    position: relative;

    overflow: hidden;

    transition: .25s;

    box-shadow:
        0 6px 20px
        rgba(150,180,200,.06);
}

.service-card:hover {
    transform: translateY(-5px);

    border-color: #b9ddea;

    box-shadow:
        0 14px 30px
        rgba(150,180,200,.13);
}

.service-card::after {
    content: "";

    position: absolute;

    width: 90px;
    height: 90px;

    border-radius: 50%;

    right: -35px;
    bottom: -35px;

    background: #e7f6fc;

    opacity: .8;
}

.service-card:nth-child(even)::after {
    background: #fde8f0;
}

.service-icon {
    width: 50px;
    height: 50px;

    border-radius: 14px;

    background: #fde8f0;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 23px;

    margin-bottom: 17px;

    position: relative;
    z-index: 2;
}

.service-card:nth-child(even)
.service-icon {
    background: #e7f6fc;
}

.service-card h3 {
    margin: 0 0 8px;

    font-size: 14px;

    position: relative;
    z-index: 2;
}

.service-card p {
    margin: 0;

    color: #858d99;

    font-size: 10px;

    line-height: 1.65;

    min-height: 48px;

    position: relative;
    z-index: 2;
}

.service-button {
    display: inline-block;

    margin-top: 17px;

    padding: 9px 14px;

    border-radius: 9px;

    background: #f3b6cc;

    color: #3f4354;

    text-decoration: none;

    font-size: 9px;

    font-weight: 800;

    position: relative;
    z-index: 3;

    transition: .2s;
}

.service-card:nth-child(even)
.service-button {
    background: #a9d8ec;
}

.service-button:hover {
    transform: translateY(-2px);
}

/* ================= WHY SECTION ================= */

.why {
    background: #e7f6fc;
    padding: 45px 6%;
    margin-top: 15px;
}

.why-title {
    text-align: center;
    margin-bottom: 28px;
}

.why-title h2 {
    margin: 0 0 7px;
    font-size: 22px;
}

.why-title p {
    margin: 0;
    color: #78818e;
    font-size: 10px;
}

.why-grid {
    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;
}

.why-card {
    background: #ffffff;

    border-radius: 15px;

    padding: 20px;

    text-align: center;

    border: 1px solid #e8edf1;
}

.why-icon {
    width: 45px;
    height: 45px;

    margin: 0 auto 12px;

    border-radius: 13px;

    background: #fde8f0;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 20px;
}

.why-card:nth-child(even)
.why-icon {
    background: #e7f6fc;
}

.why-card h3 {
    font-size: 11px;
    margin: 0 0 6px;
}

.why-card p {
    margin: 0;
    color: #858d99;
    font-size: 9px;
    line-height: 1.6;
}

/* ================= CTA ================= */

.cta {
    margin: 35px 6% 45px;

    padding: 30px;

    border-radius: 20px;

    text-align: center;

    background:
        linear-gradient(
            110deg,
            #fde8f0,
            #e7f6fc
        );
}

.cta h2 {
    margin: 0 0 8px;
    font-size: 21px;
}

.cta p {
    margin: 0 0 18px;
    color: #777f8c;
    font-size: 10px;
}

.cta a {
    display: inline-block;

    padding: 11px 19px;

    border-radius: 10px;

    background: #f3b6cc;

    color: #3f4354;

    text-decoration: none;

    font-size: 10px;

    font-weight: 800;
}

/* ================= FOOTER ================= */

footer {
    background: #dff2fa;
    padding: 25px 6%;
    text-align: center;
}

footer strong {
    font-size: 13px;
}

footer p {
    margin: 6px 0 0;
    font-size: 9px;
    color: #747d89;
}

/* ================= MOBILE ================= */

@media (max-width: 900px) {

    .service-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .why-grid {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media (max-width: 650px) {

    header {
        padding: 13px 5%;
    }

    nav a {
        display: none;
    }

    nav a:last-child {
        display: block;
    }

    .hero {
        margin: 20px 5%;
        padding: 30px 25px;
    }

    .hero h1 {
        font-size: 27px;
    }

    .hero-paw {
        right: 10px;
        font-size: 120px;
    }

    .services {
        padding-left: 5%;
        padding-right: 5%;
    }

    .service-grid {
        grid-template-columns: 1fr;
    }

    .why {
        padding-left: 5%;
        padding-right: 5%;
    }

    .why-grid {
        grid-template-columns: 1fr;
    }

}

</style>

</head>


<body>


<!-- ================= HEADER ================= -->

<header>

<a href="index.php" class="logo">

    <div class="logo-icon">
        🐾
    </div>

    <div>

        <strong>
            PetCare+
        </strong>

        <span>
            PET CARE PLATFORM
        </span>

    </div>

</a>


<nav>

<a href="index.php">
    Home
</a>

<a
    href="services.php"
    class="active"
>
    Services
</a>

<a href="find_vet.php">
    Find a Vet
</a>

<a href="adoption.php">
    Adoption
</a>

<?php if ($is_logged_in): ?>

<a
    href="dashboard.php"
    class="nav-button"
>
    Dashboard
</a>

<?php else: ?>

<a
    href="login.php"
    class="nav-button"
>
    Login
</a>

<?php endif; ?>

</nav>

</header>


<!-- ================= HERO ================= -->

<section class="hero">

<div class="hero-content">

<small>
    COMPLETE PET CARE
</small>

<h1>
    Everything Your Pet Needs,<br>
    All in One Place 🐾
</h1>

<p>
    Explore professional pet care services designed
    to keep your furry companions healthy, happy and
    well cared for.
</p>

</div>

<div class="hero-paw">
    🐾
</div>

</section>


<!-- ================= INTRO ================= -->

<section class="intro">

<h2>
    Our Pet Care Services
</h2>

<p>
    Choose from a range of services for your pet's
    health, grooming, training and everyday care.
</p>

</section>


<!-- ================= SERVICES ================= -->

<section class="services">

<div class="service-grid">


<?php

$icons = [
    "🩺",
    "✂️",
    "🐕",
    "💉",
    "🎓",
    "🦷",
    "🏠",
    "❤️",
    "🚶",
    "🐾",
    "🛁",
    "🔍"
];

$iconIndex = 0;

?>


<?php if (
    $services &&
    $services->num_rows > 0
): ?>


<?php while (
    $service = $services->fetch_assoc()
): ?>


<div class="service-card">


<div class="service-icon">

    <?= $icons[
        $iconIndex %
        count($icons)
    ] ?>

</div>


<h3>

    <?= htmlspecialchars(
        $service["service_name"]
    ) ?>

</h3>


<p>

<?=
    htmlspecialchars(
        $service["description"]
        ?: "Professional pet care service to keep your pet healthy and happy."
    )
?>

</p>


<?php if ($is_logged_in): ?>

<a
    href="book_appointment.php?service_id=<?= (int)$service["id"] ?>"
    class="service-button"
>
    Book This Service →
</a>

<?php else: ?>

<a
    href="login.php"
    class="service-button"
>
    Login to Book →
</a>

<?php endif; ?>


</div>


<?php

$iconIndex++;

?>

<?php endwhile; ?>


<?php else: ?>


<div
    class="service-card"
    style="grid-column:1/-1;text-align:center;"
>

<div class="service-icon" style="margin:0 auto 15px;">
    🐾
</div>

<h3>
    Services Coming Soon
</h3>

<p>
    Our pet care services will be available here shortly.
</p>

</div>


<?php endif; ?>


</div>

</section>


<!-- ================= WHY ================= -->

<section class="why">

<div class="why-title">

<h2>
    Why Choose PetCare+?
</h2>

<p>
    Simple, convenient and designed around your pet.
</p>

</div>


<div class="why-grid">


<div class="why-card">

<div class="why-icon">
    🩺
</div>

<h3>
    Professional Care
</h3>

<p>
    Access reliable pet care services in one platform.
</p>

</div>


<div class="why-card">

<div class="why-icon">
    📅
</div>

<h3>
    Easy Booking
</h3>

<p>
    Schedule appointments quickly and conveniently.
</p>

</div>


<div class="why-card">

<div class="why-icon">
    🤖
</div>

<h3>
    AI-Powered Care
</h3>

<p>
    Use AI breed recognition to learn more about your pet.
</p>

</div>


<div class="why-card">

<div class="why-icon">
    🐾
</div>

<h3>
    Complete Platform
</h3>

<p>
    Pets, appointments, adoption and care in one place.
</p>

</div>


</div>

</section>


<!-- ================= CTA ================= -->

<section class="cta">

<h2>
    Ready to Give Your Pet the Best Care?
</h2>

<p>
    Book a service and take the next step toward a happier,
    healthier pet.
</p>

<?php if ($is_logged_in): ?>

<a href="book_appointment.php">
    Book an Appointment
</a>

<?php else: ?>

<a href="login.php">
    Login to Get Started
</a>

<?php endif; ?>

</section>


<!-- ================= FOOTER ================= -->

<footer>

<strong>
    🐾 PetCare+
</strong>

<p>
    AI-Powered Pet Care Service Platform
</p>

</footer>


</body>

</html>