<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if (isset($_SESSION["user_role"]) && $_SESSION["user_role"] === "admin") {
    header("Location: admin.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Find Nearby Vet Hospitals - Pet Care</title>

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

.dashboard {
    display: flex;
    min-height: 100vh;
}

/* --------------------------------------------------
   SIDEBAR
-------------------------------------------------- */

.sidebar {
    width: 255px;
    background: linear-gradient(180deg, #ffe3ee, #e4f5ff);
    border-right: 1px solid #e5eaf0;
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    padding: 25px 18px;
    overflow-y: auto;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 30px;
    padding: 0 8px;
}

.logo-icon {
    width: 55px;
    height: 55px;
    background: white;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.06);
}

.logo-text h2 {
    font-size: 18px;
    color: #263746;
}

.logo-text p {
    font-size: 11px;
    color: #7a8793;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.menu a {
    text-decoration: none;
    color: #4e5d69;
    padding: 13px 14px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
    transition: 0.3s;
}

.menu a:hover {
    background: rgba(255,255,255,0.75);
    color: #263746;
    transform: translateX(3px);
}

.menu a.active {
    background: white;
    color: #263746;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.menu-icon {
    width: 25px;
    text-align: center;
    font-size: 18px;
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
   TOPBAR
-------------------------------------------------- */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 28px;
}

.title h1 {
    font-size: 28px;
    font-weight: 600;
}

.title p {
    font-size: 13px;
    color: #7a8793;
    margin-top: 4px;
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 10px;
}

.avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, #ffd1e2, #cceeff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

/* --------------------------------------------------
   HERO
-------------------------------------------------- */

.hero {
    background: linear-gradient(135deg, #ffe1ed, #dff4ff);
    border-radius: 22px;
    padding: 30px 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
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
    color: #64727e;
    font-size: 13px;
    line-height: 1.7;
}

.hero-image {
    width: 180px;
    height: 135px;
    border-radius: 18px;
    object-fit: cover;
}

/* --------------------------------------------------
   LOCATION CARD
-------------------------------------------------- */

.location-card {
    background: white;
    border-radius: 20px;
    padding: 28px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.05);
    margin-bottom: 28px;
    text-align: center;
}

.location-icon {
    width: 70px;
    height: 70px;
    margin: 0 auto 15px;
    border-radius: 20px;
    background: linear-gradient(135deg, #ffd9e7, #d7f1ff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 34px;
}

.location-card h2 {
    font-size: 21px;
    margin-bottom: 8px;
}

.location-card p {
    color: #75828d;
    font-size: 13px;
    line-height: 1.7;
    max-width: 650px;
    margin: 0 auto 20px;
}

/* --------------------------------------------------
   LOCATION BUTTON
-------------------------------------------------- */

.location-btn {
    border: none;
    background: linear-gradient(135deg, #ffd1e2, #cfeeff);
    color: #263746;
    padding: 13px 25px;
    border-radius: 12px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.location-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0,0,0,0.08);
}

/* --------------------------------------------------
   STATUS
-------------------------------------------------- */

.status-box {
    display: none;
    margin-top: 18px;
    padding: 12px 15px;
    border-radius: 10px;
    font-size: 12px;
    background: #f2f8fc;
    color: #63727d;
}

/* --------------------------------------------------
   HOSPITAL SECTION
-------------------------------------------------- */

.section-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.section-title h2 {
    font-size: 21px;
}

.section-title span {
    font-size: 12px;
    color: #7b8792;
}

/* --------------------------------------------------
   HOSPITAL CARD
-------------------------------------------------- */

.hospital-card {
    background: white;
    border-radius: 20px;
    padding: 23px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.05);
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    transition: 0.3s;
}

.hospital-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 22px rgba(0,0,0,0.08);
}

.hospital-left {
    display: flex;
    align-items: center;
    gap: 18px;
}

.hospital-icon {
    width: 65px;
    height: 65px;
    border-radius: 18px;
    background: linear-gradient(135deg, #ffe0eb, #dff3ff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 31px;
    flex-shrink: 0;
}

.hospital-info h3 {
    font-size: 17px;
    margin-bottom: 7px;
}

.hospital-info p {
    font-size: 12px;
    color: #77848e;
    line-height: 1.6;
}

.hospital-actions {
    display: flex;
    gap: 10px;
    flex-shrink: 0;
}

.map-btn,
.book-btn {
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
    transition: 0.3s;
}

.map-btn {
    background: #eef8ff;
    color: #3d6478;
}

.book-btn {
    background: linear-gradient(135deg, #ffd1e2, #cfeeff);
    color: #263746;
}

.map-btn:hover,
.book-btn:hover {
    transform: translateY(-2px);
}

/* --------------------------------------------------
   EMPTY MESSAGE
-------------------------------------------------- */

.empty-box {
    background: white;
    border-radius: 20px;
    padding: 35px;
    text-align: center;
    color: #78858f;
    box-shadow: 0 5px 18px rgba(0,0,0,0.04);
}

.empty-box .big-icon {
    font-size: 40px;
    margin-bottom: 10px;
}

/* --------------------------------------------------
   INFO BOX
-------------------------------------------------- */

.info-box {
    margin-top: 28px;
    background: linear-gradient(135deg, #eaf8ff, #fff0f6);
    padding: 25px;
    border-radius: 20px;
}

.info-box h3 {
    font-size: 18px;
    margin-bottom: 8px;
}

.info-box p {
    color: #687681;
    font-size: 13px;
    line-height: 1.7;
}

/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 850px) {

    .hospital-card {
        align-items: flex-start;
        flex-direction: column;
    }

    .hospital-actions {
        width: 100%;
    }

    .map-btn,
    .book-btn {
        flex: 1;
        text-align: center;
    }

}

@media (max-width: 800px) {

    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;
        width: calc(100% - 210px);
        padding: 25px;
    }

    .hero {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
    }

    .hero-image {
        width: 100%;
        height: 180px;
    }

}

@media (max-width: 650px) {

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

    .topbar {
        align-items: flex-start;
        gap: 15px;
    }

    .hospital-left {
        align-items: flex-start;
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
            <span class="menu-icon">🐾</span>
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

        <a href="/pet_care/find_vet.php" class="active">
            <span class="menu-icon">🏥</span>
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

    </div>

</aside>


<!-- ==================================================
     MAIN
================================================== -->

<main class="main">


<!-- TOPBAR -->

<div class="topbar">

    <div class="title">

        <h1>Find a Vet</h1>

        <p>Find veterinary hospitals near your location</p>

    </div>


    <div class="user-profile">

        <div>
            <?php echo htmlspecialchars($_SESSION["user_name"] ?? "User"); ?>
        </div>

        <div class="avatar">
            👤
        </div>

    </div>

</div>


<!-- HERO -->

<div class="hero">

    <div class="hero-content">

        <h2>Find Veterinary Hospitals Near You 🏥</h2>

        <p>
            Quickly find nearby veterinary hospitals and pet clinics
            using your current location. Get directions and choose
            a hospital for your pet's care.
        </p>

    </div>


    <img
        class="hero-image"
        src="https://images.unsplash.com/photo-1628009368231-7bb7cfcb0def?auto=format&fit=crop&w=600&q=80"
        alt="Veterinary hospital"
    >

</div>


<!-- LOCATION -->

<div class="location-card">

    <div class="location-icon">
        📍
    </div>

    <h2>Nearby Veterinary Hospitals</h2>

    <p>
        Allow location access to find veterinary hospitals,
        animal hospitals and pet clinics near you.
    </p>


    <button
        type="button"
        class="location-btn"
        onclick="findNearbyHospitals()"
    >
        📍 Find Hospitals Near Me
    </button>


    <div
        id="statusBox"
        class="status-box"
    ></div>

</div>


<!-- HOSPITALS -->

<div class="section-title">

    <h2>Nearby Hospital Search</h2>

    <span>Based on your location</span>

</div>


<div id="hospitalResult">

    <div class="empty-box">

        <div class="big-icon">
            🏥
        </div>

        <h3>Find Veterinary Hospitals</h3>

        <p>
            Click <b>Find Hospitals Near Me</b> above
            to search for nearby veterinary hospitals.
        </p>

    </div>

</div>


<!-- INFORMATION -->

<div class="info-box">

    <h3>🐾 Pet Emergency?</h3>

    <p>
        If your pet needs urgent medical attention, use the
        nearby hospital search to quickly locate a veterinary
        hospital. Always check the hospital's current availability
        before travelling.
    </p>

</div>


</main>

</div>


<script>

function findNearbyHospitals() {

    const statusBox =
        document.getElementById("statusBox");

    const result =
        document.getElementById("hospitalResult");


    statusBox.style.display = "block";

    statusBox.innerHTML =
        "📍 Getting your location...";


    if (!navigator.geolocation) {

        statusBox.innerHTML =
            "❌ Location is not supported by your browser.";

        return;
    }


    navigator.geolocation.getCurrentPosition(

        function(position) {

            const latitude =
                position.coords.latitude;

            const longitude =
                position.coords.longitude;


            statusBox.innerHTML =
                "✅ Location found. Opening nearby veterinary hospitals...";


            /*
             * Google Maps nearby search.
             * No API key is required.
             */

            const mapsUrl =
                "https://www.google.com/maps/search/?api=1" +
                "&query=veterinary+hospitals" +
                "&center=" +
                latitude +
                "," +
                longitude;


            result.innerHTML = `

                <div class="hospital-card">

                    <div class="hospital-left">

                        <div class="hospital-icon">
                            🏥
                        </div>

                        <div class="hospital-info">

                            <h3>
                                Veterinary Hospitals Near You
                            </h3>

                            <p>
                                Google Maps will show veterinary
                                hospitals, animal hospitals and
                                pet clinics near your current location.
                            </p>

                        </div>

                    </div>


                    <div class="hospital-actions">

                        <a
                            href="${mapsUrl}"
                            target="_blank"
                            class="map-btn"
                        >
                            🗺️ View Nearby Hospitals
                        </a>

                        <a
                            href="/pet_care/book_appointment.php"
                            class="book-btn"
                        >
                            📅 Book Appointment
                        </a>

                    </div>

                </div>

            `;

        },

        function(error) {

            statusBox.style.display = "block";


            if (error.code === 1) {

                statusBox.innerHTML =
                    "❌ Location permission was denied. Please allow location access in your browser.";

            }
            else if (error.code === 2) {

                statusBox.innerHTML =
                    "❌ Your location could not be detected. Please try again.";

            }
            else if (error.code === 3) {

                statusBox.innerHTML =
                    "❌ Location request timed out. Please try again.";

            }
            else {

                statusBox.innerHTML =
                    "❌ Unable to get your location.";

            }

        },

        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }

    );

}

</script>

</body>
</html>