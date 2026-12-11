<?php
session_start();
require_once "db.php";

/*
=========================================================
 PET CARE - NEW HOME PAGE
 Replace your existing index.php with this file.
 Existing project pages are kept through the links below.
=========================================================
*/

$is_logged_in = isset($_SESSION["user_id"]);
$is_admin = $is_logged_in && (($_SESSION["user_role"] ?? "") === "admin");
$user_name = $is_logged_in ? ($_SESSION["user_name"] ?? "Pet Parent") : "";

/* Load services from your existing database */
$services = [];

$result = $conn->query("
    SELECT id, service_name, description, price
    FROM services
    ORDER BY id ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $services[] = $row;
    }
}

/* Fallback cards if the services table is empty */
if (empty($services)) {
    $services = [
        [
            "id" => 1,
            "service_name" => "Veterinary Consultation",
            "description" => "Professional care for your pet's health needs.",
            "price" => 500
        ],
        [
            "id" => 2,
            "service_name" => "Pet Grooming",
            "description" => "Keep your pet clean, comfortable and fresh.",
            "price" => 400
        ],
        [
            "id" => 3,
            "service_name" => "Pet Sitting",
            "description" => "Reliable care when you are away.",
            "price" => 300
        ],
        [
            "id" => 4,
            "service_name" => "Vaccination",
            "description" => "Help your pet stay protected and healthy.",
            "price" => 600
        ],
        [
            "id" => 5,
            "service_name" => "Pet Training",
            "description" => "Build better habits with guided training.",
            "price" => 800
        ],
        [
            "id" => 6,
            "service_name" => "Health Checkup",
            "description" => "Routine wellness checks for your pet.",
            "price" => 450
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>PetCare+ | Complete Pet Care Platform</title>

<meta name="description"
      content="PetCare+ is an AI-powered pet care platform for pet profiles, appointments, breed recognition, adoption and pet care support.">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: "DM Sans", Arial, sans-serif;
    background: #fff9fb;
    color: #303746;
    line-height: 1.6;
}

a {
    text-decoration: none;
    color: inherit;
}

img {
    display: block;
    width: 100%;
}

.container {
    width: 90%;
    max-width: 1200px;
    margin: auto;
}

/* =========================
   HEADER
========================= */

.header {
    position: sticky;
    top: 0;
    z-index: 1000;
    background: rgba(255,255,255,0.96);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid #f2e5eb;
}

.navbar {
    min-height: 76px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;
}

.logo {
    font-family: "Plus Jakarta Sans", sans-serif;
    font-size: 23px;
    font-weight: 800;
    color: #df6f96;
    white-space: nowrap;
}

.logo span {
    color: #69a7d4;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 25px;
}

.nav-links a {
    font-size: 14px;
    font-weight: 600;
    color: #4a5060;
    transition: 0.25s;
}

.nav-links a:hover {
    color: #df6f96;
}

.nav-btn {
    padding: 10px 18px;
    border-radius: 10px;
    background: #df6f96;
    color: white !important;
}

.nav-btn:hover {
    background: #69a7d4 !important;
}

.mobile-menu {
    display: none;
    font-size: 25px;
    cursor: pointer;
}

/* =========================
   HERO
========================= */

.hero {
    position: relative;
    overflow: hidden;
    padding: 80px 0 75px;
    background:
        radial-gradient(circle at 85% 20%, rgba(255,255,255,.9) 0 80px, transparent 81px),
        linear-gradient(135deg, #ffe5ef 0%, #fff7fb 48%, #dff2ff 100%);
}

.hero-grid {
    display: grid;
    grid-template-columns: 1.02fr .98fr;
    align-items: center;
    gap: 55px;
}

.badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,.8);
    border: 1px solid #f3d5e1;
    color: #c75f86;
    padding: 8px 14px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 20px;
}

.hero h1 {
    font-family: "Plus Jakarta Sans", sans-serif;
    font-size: clamp(38px, 5vw, 64px);
    line-height: 1.08;
    letter-spacing: -2px;
    color: #303746;
    margin-bottom: 22px;
}

.hero h1 span {
    color: #df6f96;
}

.hero-text {
    font-size: 17px;
    max-width: 600px;
    color: #5e6574;
    margin-bottom: 30px;
}

.hero-buttons {
    display: flex;
    gap: 13px;
    flex-wrap: wrap;
}

.primary-btn,
.secondary-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 13px 22px;
    border-radius: 12px;
    font-weight: 700;
    transition: .25s;
}

.primary-btn {
    background: #df6f96;
    color: white;
    box-shadow: 0 10px 25px rgba(223,111,150,.22);
}

.primary-btn:hover {
    background: #69a7d4;
    transform: translateY(-2px);
}

.secondary-btn {
    background: white;
    color: #4f91bd;
    border: 1px solid #cde8f7;
}

.secondary-btn:hover {
    border-color: #69a7d4;
    transform: translateY(-2px);
}

.hero-image-wrap {
    position: relative;
}

.hero-image {
    height: 500px;
    object-fit: cover;
    border-radius: 35px;
    box-shadow: 0 25px 60px rgba(78,91,110,.16);
}

.floating-card {
    position: absolute;
    background: white;
    border-radius: 16px;
    padding: 14px 17px;
    box-shadow: 0 12px 35px rgba(78,91,110,.16);
    display: flex;
    align-items: center;
    gap: 11px;
}

.floating-card strong {
    display: block;
    font-size: 14px;
}

.floating-card small {
    color: #7b8190;
}

.float-one {
    left: -25px;
    bottom: 35px;
}

.float-two {
    right: -18px;
    top: 35px;
}

.float-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    background: #ffe7ef;
    font-size: 20px;
}

/* =========================
   QUICK ACTIONS
========================= */

.quick-section {
    margin-top: -30px;
    position: relative;
    z-index: 5;
}

.quick-grid {
    background: white;
    border-radius: 20px;
    box-shadow: 0 15px 45px rgba(60,70,85,.10);
    padding: 15px;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
}

.quick-card {
    padding: 18px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    gap: 13px;
    transition: .25s;
}

.quick-card:hover {
    background: #fff0f5;
    transform: translateY(-2px);
}

.quick-icon {
    width: 45px;
    height: 45px;
    border-radius: 13px;
    background: #e8f6ff;
    display: grid;
    place-items: center;
    font-size: 21px;
}

.quick-card strong {
    display: block;
    font-size: 14px;
}

.quick-card span {
    font-size: 12px;
    color: #858b98;
}

/* =========================
   SECTIONS
========================= */

.section {
    padding: 90px 0;
}

.section-header {
    text-align: center;
    max-width: 700px;
    margin: 0 auto 45px;
}

.section-tag {
    display: inline-block;
    color: #65a1cb;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-size: 12px;
    margin-bottom: 10px;
}

.section-header h2 {
    font-family: "Plus Jakarta Sans", sans-serif;
    font-size: 34px;
    line-height: 1.2;
    color: #303746;
    margin-bottom: 12px;
}

.section-header p {
    color: #707786;
}

/* =========================
   SERVICES
========================= */

.services-section {
    background: white;
}

.services-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.service-card {
    border: 1px solid #edf0f4;
    background: #fff;
    border-radius: 20px;
    padding: 25px;
    transition: .25s;
    position: relative;
}

.service-card:hover {
    transform: translateY(-7px);
    box-shadow: 0 18px 40px rgba(55,70,90,.10);
    border-color: #f4cbd9;
}

.service-icon {
    width: 55px;
    height: 55px;
    border-radius: 16px;
    background: #ffe8f0;
    display: grid;
    place-items: center;
    font-size: 25px;
    margin-bottom: 17px;
}

.service-card h3 {
    font-size: 18px;
    margin-bottom: 7px;
}

.service-card p {
    color: #747b88;
    font-size: 14px;
    min-height: 48px;
}

.price-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px solid #f0f1f4;
}

.price {
    color: #df6f96;
    font-size: 19px;
    font-weight: 800;
}

.book-small {
    color: #5f9bc4;
    font-size: 13px;
    font-weight: 800;
}

/* =========================
   FEATURE CARDS
========================= */

.feature-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.feature-card {
    min-height: 260px;
    padding: 28px;
    border-radius: 24px;
    position: relative;
    overflow: hidden;
}

.feature-card:nth-child(1) {
    background: linear-gradient(135deg, #ffe5ee, #fff7fa);
}

.feature-card:nth-child(2) {
    background: linear-gradient(135deg, #dff2ff, #f7fcff);
}

.feature-card:nth-child(3) {
    background: linear-gradient(135deg, #eee8ff, #faf8ff);
}

.feature-card .big-icon {
    font-size: 38px;
    margin-bottom: 25px;
}

.feature-card h3 {
    font-family: "Plus Jakarta Sans", sans-serif;
    font-size: 21px;
    margin-bottom: 9px;
}

.feature-card p {
    color: #656d7b;
    font-size: 14px;
    max-width: 290px;
}

.feature-link {
    display: inline-block;
    margin-top: 20px;
    font-weight: 800;
    color: #d6648d;
    font-size: 14px;
}

/* =========================
   AI SECTION
========================= */

.ai-section {
    background: #f4fbff;
}

.ai-grid {
    display: grid;
    grid-template-columns: .85fr 1.15fr;
    gap: 45px;
    align-items: center;
}

.ai-image {
    height: 390px;
    object-fit: cover;
    border-radius: 28px;
}

.ai-content h2 {
    font-family: "Plus Jakarta Sans", sans-serif;
    font-size: 36px;
    line-height: 1.2;
    margin-bottom: 15px;
}

.ai-content p {
    color: #68707e;
    margin-bottom: 22px;
}

.ai-points {
    display: grid;
    gap: 13px;
    margin-bottom: 25px;
}

.ai-point {
    display: flex;
    gap: 12px;
    align-items: center;
    font-weight: 600;
}

.check {
    width: 29px;
    height: 29px;
    border-radius: 50%;
    background: #dff4ff;
    color: #4d9ac9;
    display: grid;
    place-items: center;
    font-size: 14px;
}

/* =========================
   WHY US
========================= */

.why-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

.why-card {
    text-align: center;
    padding: 25px 18px;
}

.why-icon {
    width: 58px;
    height: 58px;
    border-radius: 18px;
    margin: 0 auto 14px;
    display: grid;
    place-items: center;
    background: #fff0f5;
    font-size: 25px;
}

.why-card h3 {
    font-size: 16px;
    margin-bottom: 6px;
}

.why-card p {
    color: #7a808d;
    font-size: 13px;
}

/* =========================
   CTA
========================= */

.cta {
    padding: 75px 0;
}

.cta-box {
    border-radius: 30px;
    padding: 55px;
    background: linear-gradient(120deg, #ffe1ec, #dff2ff);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 30px;
}

.cta-box h2 {
    font-family: "Plus Jakarta Sans", sans-serif;
    font-size: 32px;
    margin-bottom: 8px;
}

.cta-box p {
    color: #656c79;
}

/* =========================
   FOOTER
========================= */

footer {
    background: #6ca9d8;
    color: white;
    padding: 45px 0 20px;
}

.footer-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1fr;
    gap: 35px;
    margin-bottom: 35px;
}

.footer-brand h3 {
    font-family: "Plus Jakarta Sans", sans-serif;
    font-size: 22px;
    margin-bottom: 10px;
}

.footer-brand p {
    color: rgba(255,255,255,.85);
    font-size: 14px;
    max-width: 330px;
}

footer h4 {
    margin-bottom: 12px;
}

footer a {
    display: block;
    color: rgba(255,255,255,.88);
    font-size: 13px;
    margin-bottom: 7px;
}

footer a:hover {
    color: white;
    text-decoration: underline;
}

.copyright {
    text-align: center;
    border-top: 1px solid rgba(255,255,255,.25);
    padding-top: 18px;
    font-size: 12px;
    color: rgba(255,255,255,.8);
}

/* =========================
   RESPONSIVE
========================= */

@media (max-width: 950px) {
    .nav-links {
        gap: 13px;
    }

    .hero-grid,
    .ai-grid {
        grid-template-columns: 1fr;
    }

    .hero-image-wrap {
        max-width: 700px;
        margin: auto;
    }

    .quick-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .services-grid,
    .feature-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .why-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 700px) {
    .navbar {
        min-height: 68px;
    }

    .nav-links {
        display: none;
    }

    .mobile-menu {
        display: block;
    }

    .hero {
        padding-top: 55px;
    }

    .hero h1 {
        font-size: 39px;
    }

    .hero-image {
        height: 350px;
    }

    .float-one {
        left: 5px;
    }

    .float-two {
        right: 5px;
    }

    .quick-grid,
    .services-grid,
    .feature-grid,
    .why-grid,
    .footer-grid {
        grid-template-columns: 1fr;
    }

    .section {
        padding: 65px 0;
    }

    .cta-box {
        padding: 35px 25px;
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
</head>

<body>

<!-- =========================
     HEADER
========================= -->

<header class="header">
    <div class="container navbar">

        <a href="index.php" class="logo">
            🐾 PetCare<span>+</span>
        </a>

        <nav class="nav-links">
            <a href="index.php">Home</a>
            <a href="#services">Services</a>
            <a href="#ai">AI Care</a>
            <a href="find_vet.php">Find a Vet</a>
            <a href="adoption.php">Adoption</a>

            <?php if ($is_logged_in): ?>

                <?php if ($is_admin): ?>
                    <a href="admin.php" class="nav-btn">Admin Dashboard</a>
                <?php else: ?>
                    <a href="dashboard.php" class="nav-btn">My Dashboard</a>
                <?php endif; ?>

            <?php else: ?>
                <a href="login.php" class="nav-btn">Login</a>
            <?php endif; ?>
        </nav>

        <div class="mobile-menu">☰</div>

    </div>
</header>


<!-- =========================
     HERO
========================= -->

<section class="hero">

    <div class="container hero-grid">

        <div>

            <div class="badge">
                🐾 Smart care for happier pets
            </div>

            <h1>
                Everything your pet needs,
                <span>in one place.</span>
            </h1>

            <p class="hero-text">
                Manage your pet profile, book care services, find a vet,
                explore adoption and use AI-powered breed recognition —
                all from one simple pet-care platform.
            </p>

            <div class="hero-buttons">

                <?php if ($is_logged_in && !$is_admin): ?>

                    <a href="book_appointment.php" class="primary-btn">
                        📅 Book an Appointment
                    </a>

                    <a href="pets.php" class="secondary-btn">
                        🐾 Manage My Pets
                    </a>

                <?php elseif ($is_admin): ?>

                    <a href="admin.php" class="primary-btn">
                        📊 Open Admin Dashboard
                    </a>

                    <a href="admin_adoption.php" class="secondary-btn">
                        🏠 Manage Adoption
                    </a>

                <?php else: ?>

                    <a href="register.php" class="primary-btn">
                        ✨ Get Started
                    </a>

                    <a href="login.php" class="secondary-btn">
                        Login to Continue
                    </a>

                <?php endif; ?>

            </div>

        </div>


        <div class="hero-image-wrap">

            <img
                class="hero-image"
                src="https://images.unsplash.com/photo-1543466835-00a7907e9de1?auto=format&fit=crop&w=1000&q=85"
                alt="Happy dog">

            <div class="floating-card float-one">

                <div class="float-icon">❤️</div>

                <div>
                    <strong>Pet-first care</strong>
                    <small>All in one platform</small>
                </div>

            </div>

            <div class="floating-card float-two">

                <div class="float-icon">🤖</div>

                <div>
                    <strong>AI Breed Recognition</strong>
                    <small>Smart pet technology</small>
                </div>

            </div>

        </div>

    </div>

</section>


<!-- =========================
     QUICK ACTIONS
========================= -->

<section class="quick-section">

    <div class="container">

        <div class="quick-grid">

            <a href="book_appointment.php" class="quick-card">
                <div class="quick-icon">📅</div>
                <div>
                    <strong>Book Care</strong>
                    <span>Schedule a service</span>
                </div>
            </a>

            <a href="find_vet.php" class="quick-card">
                <div class="quick-icon">🩺</div>
                <div>
                    <strong>Find a Vet</strong>
                    <span>Find nearby care</span>
                </div>
            </a>

            <a href="adoption.php" class="quick-card">
                <div class="quick-icon">🏠</div>
                <div>
                    <strong>Adopt a Pet</strong>
                    <span>Give a pet a home</span>
                </div>
            </a>

            <a href="chatbot.php" class="quick-card">
                <div class="quick-icon">💬</div>
                <div>
                    <strong>Pet Care Chat</strong>
                    <span>Get quick guidance</span>
                </div>
            </a>

        </div>

    </div>

</section>


<!-- =========================
     SERVICES
========================= -->

<section class="section services-section" id="services">

    <div class="container">

        <div class="section-header">

            <span class="section-tag">Our Services</span>

            <h2>
                Quality care without the complicated experience
            </h2>

            <p>
                Choose the care your pet needs and book it through your
                account.
            </p>

        </div>


        <div class="services-grid">

            <?php
            $service_icons = [
                "Veterinary" => "🩺",
                "Grooming" => "✂️",
                "Sitting" => "🏠",
                "Vaccination" => "💉",
                "Training" => "🎓",
                "Dental" => "🦷",
                "Boarding" => "🛏️",
                "Emergency" => "🚑",
                "Walking" => "🐕",
                "Bath" => "🛁",
                "Nail" => "🐾",
                "Health" => "❤️"
            ];

            foreach ($services as $service):

                $icon = "🐾";

                foreach ($service_icons as $word => $emoji) {
                    if (stripos($service["service_name"], $word) !== false) {
                        $icon = $emoji;
                        break;
                    }
                }

                $service_id = (int)$service["id"];
                $service_name = htmlspecialchars($service["service_name"]);
                $description = htmlspecialchars(
                    $service["description"] ?: "Professional pet care service for your companion."
                );
            ?>

                <div class="service-card">

                    <div class="service-icon">
                        <?= $icon ?>
                    </div>

                    <h3>
                        <?= $service_name ?>
                    </h3>

                    <p>
                        <?= $description ?>
                    </p>

                    <div class="price-row">

                        <span style="color:#69a7d4;font-size:13px;font-weight:800;">
                            Pet Care Service
                        </span>

                        <a href="book_appointment.php" class="book-small">
                            Book now →
                        </a>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>


<!-- =========================
     SPECIAL FEATURES
========================= -->

<section class="section">

    <div class="container">

        <div class="section-header">

            <span class="section-tag">More Than Booking</span>

            <h2>
                One platform for your pet's complete journey
            </h2>

            <p>
                Your project brings several pet-care functions together
                instead of making pet parents use separate pages.
            </p>

        </div>


        <div class="feature-grid">

            <div class="feature-card">

                <div class="big-icon">🏠</div>

                <h3>
                    Pet Adoption
                </h3>

                <p>
                    Discover pets looking for a home and send an adoption
                    request directly through the platform.
                </p>

                <a href="adoption.php" class="feature-link">
                    Explore adoption →
                </a>

            </div>


            <div class="feature-card">

                <div class="big-icon">🩺</div>

                <h3>
                    Find a Vet
                </h3>

                <p>
                    Search for veterinary clinics, hospitals, pharmacies,
                    grooming and other pet-care locations.
                </p>

                <a href="find_vet.php" class="feature-link">
                    Find care nearby →
                </a>

            </div>


            <div class="feature-card">

                <div class="big-icon">💬</div>

                <h3>
                    Pet Care Assistant
                </h3>

                <p>
                    Ask common pet-care questions using the built-in
                    pet-care chatbot.
                </p>

                <a href="chatbot.php" class="feature-link">
                    Ask the assistant →
                </a>

            </div>

        </div>

    </div>

</section>


<!-- =========================
     AI
========================= -->

<section class="section ai-section" id="ai">

    <div class="container ai-grid">

        <div>

            <img
                class="ai-image"
                src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=900&q=85"
                alt="Dog used for AI pet analysis">

        </div>


        <div class="ai-content">

            <span class="section-tag">
                AI + Data Science
            </span>

            <h2>
                Turn a pet photo into useful breed information
            </h2>

            <p>
                Your platform includes an AI breed-recognition feature
                powered by a Python Flask service and a trained
                deep-learning model.
            </p>

            <div class="ai-points">

                <div class="ai-point">
                    <span class="check">✓</span>
                    Upload your pet photo
                </div>

                <div class="ai-point">
                    <span class="check">✓</span>
                    Predict the most likely breed
                </div>

                <div class="ai-point">
                    <span class="check">✓</span>
                    Store prediction history
                </div>

                <div class="ai-point">
                    <span class="check">✓</span>
                    View AI analytics
                </div>

            </div>

            <?php if ($is_logged_in && !$is_admin): ?>

                <a href="pets.php" class="primary-btn">
                    🐾 Try AI Breed Recognition
                </a>

            <?php else: ?>

                <a href="login.php" class="primary-btn">
                    🔐 Login to Try AI
                </a>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- =========================
     WHY PETCARE+
========================= -->

<section class="section">

    <div class="container">

        <div class="section-header">

            <span class="section-tag">
                Why PetCare+
            </span>

            <h2>
                Designed around the pet parent
            </h2>

        </div>


        <div class="why-grid">

            <div class="why-card">

                <div class="why-icon">📱</div>

                <h3>
                    Simple to use
                </h3>

                <p>
                    Important pet-care actions are easy to find.
                </p>

            </div>


            <div class="why-card">

                <div class="why-icon">🔐</div>

                <h3>
                    Secure accounts
                </h3>

                <p>
                    User data and pet information are protected by
                    account-based access.
                </p>

            </div>


            <div class="why-card">

                <div class="why-icon">🤖</div>

                <h3>
                    AI powered
                </h3>

                <p>
                    Use AI breed recognition as part of your pet profile.
                </p>

            </div>


            <div class="why-card">

                <div class="why-icon">💳</div>

                <h3>
                    Easy payment
                </h3>

                <p>
                    Complete appointment payments through the platform.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- =========================
     CTA
========================= -->

<section class="cta">

    <div class="container">

        <div class="cta-box">

            <div>

                <h2>
                    Ready to give your pet better care?
                </h2>

                <p>
                    Create your pet profile and start exploring PetCare+.
                </p>

            </div>

            <?php if ($is_logged_in && !$is_admin): ?>

                <a href="dashboard.php" class="primary-btn">
                    Open My Dashboard
                </a>

            <?php elseif ($is_admin): ?>

                <a href="admin.php" class="primary-btn">
                    Open Admin Dashboard
                </a>

            <?php else: ?>

                <a href="register.php" class="primary-btn">
                    Create Account
                </a>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- =========================
     FOOTER
========================= -->

<footer>

    <div class="container">

        <div class="footer-grid">

            <div class="footer-brand">

                <h3>
                    🐾 PetCare+
                </h3>

                <p>
                    An AI-powered pet-care service platform for managing
                    pets, appointments, payments, adoption and pet-care
                    support.
                </p>

            </div>


            <div>

                <h4>
                    Explore
                </h4>

                <a href="#services">Services</a>
                <a href="#ai">AI Care</a>
                <a href="adoption.php">Pet Adoption</a>
                <a href="find_vet.php">Find a Vet</a>

            </div>


            <div>

                <h4>
                    Account
                </h4>

                <?php if ($is_logged_in): ?>

                    <?php if ($is_admin): ?>
                        <a href="admin.php">Admin Dashboard</a>
                    <?php else: ?>
                        <a href="dashboard.php">My Dashboard</a>
                        <a href="pets.php">My Pets</a>
                        <a href="appointments.php">My Appointments</a>
                    <?php endif; ?>

                <?php else: ?>

                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>

                <?php endif; ?>

            </div>


            <div>

                <h4>
                    Support
                </h4>

                <a href="chatbot.php">Pet Care Chat</a>
                <a href="find_vet.php">Find a Vet</a>

                <?php if ($is_logged_in): ?>
                    <a href="logout.php">Logout</a>
                <?php endif; ?>

            </div>

        </div>


        <div class="copyright">
            © <?= date("Y") ?> PetCare+. All rights reserved.
        </div>

    </div>

</footer>

</body>
</html>