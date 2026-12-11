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

$user_name = $_SESSION["user_name"] ?? "Pet Parent";
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pet Care Chatbot | Pet Care</title>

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

/* --------------------------------------------------
   SIDEBAR
-------------------------------------------------- */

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

/* --------------------------------------------------
   CHATBOT HERO
-------------------------------------------------- */

.chatbot-hero {
    background: linear-gradient(120deg, #ffe3ee, #e2f5ff);
    border-radius: 22px;
    padding: 30px;
    margin-bottom: 25px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 25px;
}

.hero-content {
    max-width: 650px;
}

.hero-content h2 {
    font-size: 25px;
    margin-bottom: 10px;
}

.hero-content p {
    color: #607d8b;
    font-size: 13px;
    line-height: 1.8;
}

.hero-image {
    width: 220px;
    height: 145px;
    object-fit: cover;
    border-radius: 18px;
}

/* --------------------------------------------------
   CHAT AREA
-------------------------------------------------- */

.chat-wrapper {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 22px;
}

/* --------------------------------------------------
   QUICK QUESTIONS
-------------------------------------------------- */

.quick-box {
    background: white;
    border-radius: 18px;
    padding: 20px;
    box-shadow: 0 6px 22px rgba(60,80,100,0.07);
    height: fit-content;
}

.quick-box h3 {
    font-size: 17px;
    margin-bottom: 6px;
}

.quick-box p {
    color: #78909c;
    font-size: 11px;
    margin-bottom: 18px;
    line-height: 1.6;
}

.quick-question {
    width: 100%;
    border: 1px solid #e1edf3;
    background: #f8fbff;
    color: #455a64;

    padding: 11px 12px;
    margin-bottom: 9px;

    border-radius: 10px;

    font-family: 'Poppins';
    font-size: 11px;
    text-align: left;

    cursor: pointer;

    transition: 0.3s;
}

.quick-question:hover {
    background: #ffeaf2;
    border-color: #f0b0c8;
    transform: translateX(3px);
}

/* --------------------------------------------------
   CHAT CARD
-------------------------------------------------- */

.chat-card {
    background: white;
    border-radius: 20px;

    box-shadow: 0 6px 22px rgba(60,80,100,0.07);

    overflow: hidden;

    display: flex;
    flex-direction: column;

    min-height: 600px;
}

/* CHAT HEADER */

.chat-header {
    padding: 18px 22px;

    background: linear-gradient(
        90deg,
        #ffeaf2,
        #e8f7ff
    );

    display: flex;
    align-items: center;
    gap: 13px;
}

.bot-avatar {
    width: 48px;
    height: 48px;

    background: white;

    border-radius: 15px;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 25px;

    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.bot-info h3 {
    font-size: 16px;
}

.bot-info p {
    font-size: 10px;
    color: #4d9b74;
    margin-top: 2px;
}

.online-dot {
    display: inline-block;

    width: 7px;
    height: 7px;

    border-radius: 50%;

    background: #4caf7d;

    margin-right: 4px;
}

/* MESSAGES */

.chat-messages {
    flex: 1;

    padding: 22px;

    overflow-y: auto;

    background: #fbfdff;
}

.message {
    display: flex;

    margin-bottom: 16px;
}

.message.bot {
    justify-content: flex-start;
}

.message.user {
    justify-content: flex-end;
}

.message-bubble {
    max-width: 75%;

    padding: 12px 15px;

    border-radius: 15px;

    font-size: 12px;

    line-height: 1.7;
}

.message.bot .message-bubble {
    background: #eaf7ff;
    color: #455a64;

    border-bottom-left-radius: 4px;
}

.message.user .message-bubble {
    background: #ffe6ef;
    color: #455a64;

    border-bottom-right-radius: 4px;
}

/* TYPING */

.typing {
    display: none;

    margin-bottom: 15px;
}

.typing span {
    display: inline-block;

    width: 7px;
    height: 7px;

    background: #9ebbc8;

    border-radius: 50%;

    margin-right: 3px;

    animation: typing 1s infinite;
}

.typing span:nth-child(2) {
    animation-delay: 0.2s;
}

.typing span:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typing {

    0%, 100% {
        opacity: 0.3;
    }

    50% {
        opacity: 1;
    }
}

/* INPUT */

.chat-input-area {
    padding: 15px;

    border-top: 1px solid #edf2f5;

    display: flex;

    gap: 10px;

    background: white;
}

.chat-input {
    flex: 1;

    border: 1px solid #dce8ef;

    border-radius: 12px;

    padding: 12px 14px;

    font-family: 'Poppins';

    font-size: 12px;

    outline: none;
}

.chat-input:focus {
    border-color: #e99ab8;
}

.send-btn {
    width: 48px;

    border: none;

    border-radius: 12px;

    background: linear-gradient(
        135deg,
        #e99ab8,
        #9ed9f4
    );

    color: white;

    font-size: 19px;

    cursor: pointer;
}

/* --------------------------------------------------
   INFORMATION CARDS
-------------------------------------------------- */

.info-section {
    margin-top: 25px;

    display: grid;

    grid-template-columns: repeat(3, 1fr);

    gap: 18px;
}

.info-card {
    background: white;

    border-radius: 16px;

    padding: 20px;

    box-shadow: 0 5px 18px rgba(60,80,100,0.06);
}

.info-icon {
    width: 42px;
    height: 42px;

    border-radius: 12px;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 20px;

    background: #ffeaf2;

    margin-bottom: 12px;
}

.info-card:nth-child(2) .info-icon {
    background: #e5f5ff;
}

.info-card:nth-child(3) .info-icon {
    background: #eef8f2;
}

.info-card h3 {
    font-size: 15px;

    margin-bottom: 6px;
}

.info-card p {
    color: #78909c;

    font-size: 11px;

    line-height: 1.7;
}

/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 1100px) {

    .chat-wrapper {
        grid-template-columns: 1fr;
    }

    .quick-box {
        height: auto;
    }

    .quick-question {
        width: 48%;
        margin-right: 1%;
    }

}

@media (max-width: 800px) {

    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
        width: calc(100% - 220px);
    }

    .chatbot-hero {
        flex-direction: column;
        align-items: flex-start;
    }

    .hero-image {
        width: 100%;
        height: 200px;
    }

    .info-section {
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

    .quick-question {
        width: 100%;
        margin-right: 0;
    }

    .topbar {
        align-items: flex-start;
        gap: 15px;
    }

}

</style>

</head>

<body>


<!-- ==================================================
     SIDEBAR
================================================== -->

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


        <a href="/pet_care/adoption.php">

            <span class="menu-icon">❤️</span>

            Pet Adoption

        </a>


        <a href="/pet_care/chatbot.php" class="active">

            <span class="menu-icon">🤖</span>

            Pet Care Chatbot

        </a>


        <a href="/pet_care/logout.php">

            <span class="menu-icon">🚪</span>

            Logout

        </a>

    </div>

</div>


<!-- ==================================================
     MAIN
================================================== -->

<div class="main">


    <!-- TOPBAR -->

    <div class="topbar">

        <div class="title">

            <h1>Pet Care Chatbot</h1>

            <p>Your friendly assistant for everyday pet-care questions.</p>

        </div>


        <div class="profile">

            <div class="avatar">
                👤
            </div>

            <span>
                <?php echo htmlspecialchars($user_name); ?>
            </span>

        </div>

    </div>


    <!-- ==================================================
         HERO
    ================================================== -->

    <div class="chatbot-hero">

        <div class="hero-content">

            <h2>
                🤖 Meet Your Pet Care Assistant
            </h2>

            <p>
                Ask questions about feeding, grooming, exercise,
                vaccination, hygiene and general pet care.
                Choose one of the common questions or type your
                own question below.
            </p>

        </div>


        <img
            src="https://images.unsplash.com/photo-1583337130417-3346a1be7dee?auto=format&fit=crop&w=900&q=85"
            class="hero-image"
            alt="Pet care"
        >

    </div>


    <!-- ==================================================
         CHAT AREA
    ================================================== -->

    <div class="chat-wrapper">


        <!-- QUICK QUESTIONS -->

        <div class="quick-box">

            <h3>💡 Quick Questions</h3>

            <p>
                Select a question to get a quick answer.
            </p>


            <button
                class="quick-question"
                onclick="askQuestion('What should I feed my dog?')"
            >
                🐶 What should I feed my dog?
            </button>


            <button
                class="quick-question"
                onclick="askQuestion('How often should I groom my pet?')"
            >
                ✂️ How often should I groom my pet?
            </button>


            <button
                class="quick-question"
                onclick="askQuestion('How much exercise does my pet need?')"
            >
                🏃 How much exercise does my pet need?
            </button>


            <button
                class="quick-question"
                onclick="askQuestion('What vaccinations do pets need?')"
            >
                💉 What vaccinations do pets need?
            </button>


            <button
                class="quick-question"
                onclick="askQuestion('How can I keep my pet clean?')"
            >
                🧼 How can I keep my pet clean?
            </button>


            <button
                class="quick-question"
                onclick="askQuestion('What should I do if my pet is not eating?')"
            >
                🍲 My pet is not eating
            </button>


            <button
                class="quick-question"
                onclick="askQuestion('How can I keep my pet hydrated?')"
            >
                💧 How do I keep my pet hydrated?
            </button>


            <button
                class="quick-question"
                onclick="askQuestion('When should I take my pet to a vet?')"
            >
                🏥 When should I visit a vet?
            </button>

        </div>


        <!-- CHAT -->

        <div class="chat-card">


            <!-- CHAT HEADER -->

            <div class="chat-header">

                <div class="bot-avatar">
                    🤖
                </div>


                <div class="bot-info">

                    <h3>
                        Pet Care Assistant
                    </h3>

                    <p>
                        <span class="online-dot"></span>
                        Online
                    </p>

                </div>

            </div>


            <!-- MESSAGES -->

            <div
                class="chat-messages"
                id="chatMessages"
            >

                <div class="message bot">

                    <div class="message-bubble">

                        👋 Hello
                        <strong>
                            <?php echo htmlspecialchars($user_name); ?>
                        </strong>!
                        <br><br>

                        I'm your Pet Care Assistant 🐾

                        <br><br>

                        You can ask me about feeding,
                        grooming, exercise, vaccinations,
                        hygiene and general pet care.

                        <br><br>

                        How can I help you today? 😊

                    </div>

                </div>


                <div
                    class="typing"
                    id="typing"
                >

                    <span></span>
                    <span></span>
                    <span></span>

                </div>

            </div>


            <!-- INPUT -->

            <div class="chat-input-area">

                <input
                    type="text"
                    id="chatInput"
                    class="chat-input"
                    placeholder="Ask something about pet care..."
                    autocomplete="off"
                >

                <button
                    class="send-btn"
                    onclick="sendMessage()"
                >
                    ➤
                </button>

            </div>

        </div>

    </div>


    <!-- ==================================================
         INFORMATION CARDS
    ================================================== -->

    <div class="info-section">


        <div class="info-card">

            <div class="info-icon">
                🍎
            </div>

            <h3>Nutrition</h3>

            <p>
                Get general guidance about healthy
                feeding habits and proper hydration
                for pets.
            </p>

        </div>


        <div class="info-card">

            <div class="info-icon">
                🧼
            </div>

            <h3>Grooming</h3>

            <p>
                Learn about bathing, brushing,
                nail care and keeping your pet
                clean and comfortable.
            </p>

        </div>


        <div class="info-card">

            <div class="info-icon">
                🏥
            </div>

            <h3>Vet Care</h3>

            <p>
                For serious symptoms, emergencies
                or health concerns, always consult
                a qualified veterinarian.
            </p>

        </div>

    </div>

</div>


<script>

/* ==================================================
   CHAT FUNCTIONS
================================================== */

const chatMessages =
    document.getElementById("chatMessages");

const chatInput =
    document.getElementById("chatInput");

const typing =
    document.getElementById("typing");


/* --------------------------------------------------
   ADD USER MESSAGE
-------------------------------------------------- */

function addUserMessage(message) {

    const div = document.createElement("div");

    div.className = "message user";

    div.innerHTML = `
        <div class="message-bubble">
            ${escapeHTML(message)}
        </div>
    `;

    chatMessages.insertBefore(div, typing);

    scrollChat();

}


/* --------------------------------------------------
   ADD BOT MESSAGE
-------------------------------------------------- */

function addBotMessage(message) {

    const div = document.createElement("div");

    div.className = "message bot";

    div.innerHTML = `
        <div class="message-bubble">
            ${message}
        </div>
    `;

    chatMessages.insertBefore(div, typing);

    scrollChat();

}


/* --------------------------------------------------
   SEND MESSAGE
-------------------------------------------------- */

function sendMessage() {

    const message =
        chatInput.value.trim();

    if (message === "") {
        return;
    }

    addUserMessage(message);

    chatInput.value = "";

    showTyping();

    setTimeout(function() {

        hideTyping();

        const response =
            getBotResponse(message);

        addBotMessage(response);

    }, 700);

}


/* --------------------------------------------------
   QUICK QUESTION
-------------------------------------------------- */

function askQuestion(question) {

    chatInput.value = question;

    sendMessage();

}


/* --------------------------------------------------
   BOT RESPONSES
-------------------------------------------------- */

function getBotResponse(question) {

    const text =
        question.toLowerCase();


    /* DOG FOOD */

    if (
        text.includes("feed") &&
        (
            text.includes("dog") ||
            text.includes("food")
        )
    ) {

        return `
            🐶 <strong>Dog Nutrition</strong><br><br>

            Give your dog a balanced diet suitable
            for its age, size and activity level.
            Fresh drinking water should always be
            available.<br><br>

            Avoid giving chocolate, onions, garlic,
            grapes and foods containing xylitol.
        `;

    }


    /* CAT FOOD */

    if (
        text.includes("cat") &&
        (
            text.includes("food") ||
            text.includes("feed")
        )
    ) {

        return `
            🐱 <strong>Cat Nutrition</strong><br><br>

            Cats need a balanced diet containing
            appropriate animal-based protein.
            Provide fresh water every day.<br><br>

            Avoid giving cats chocolate, onions,
            garlic and other unsafe human foods.
        `;

    }


    /* GROOMING */

    if (
        text.includes("groom") ||
        text.includes("bath") ||
        text.includes("brush")
    ) {

        return `
            🧼 <strong>Pet Grooming</strong><br><br>

            Grooming frequency depends on your pet's
            species, coat and lifestyle.<br><br>

            Regular brushing helps remove loose hair
            and keeps the coat healthy. Keep nails
            trimmed and clean the ears carefully.
        `;

    }


    /* EXERCISE */

    if (
        text.includes("exercise") ||
        text.includes("walk") ||
        text.includes("activity")
    ) {

        return `
            🏃 <strong>Exercise</strong><br><br>

            Dogs usually benefit from regular walks
            and playtime. Cats can enjoy interactive
            toys and indoor play.<br><br>

            Exercise should match your pet's age,
            breed, fitness and health condition.
        `;

    }


    /* VACCINATION */

    if (
        text.includes("vaccin") ||
        text.includes("vaccine")
    ) {

        return `
            💉 <strong>Vaccination</strong><br><br>

            Pets need vaccinations according to their
            species, age and local veterinary schedule.<br><br>

            A veterinarian can create the correct
            vaccination schedule for your pet.
        `;

    }


    /* HYGIENE */

    if (
        text.includes("clean") ||
        text.includes("hygiene")
    ) {

        return `
            🧼 <strong>Pet Hygiene</strong><br><br>

            Keep your pet's living area clean.
            Wash food and water bowls regularly
            and groom your pet appropriately.<br><br>

            Regular cleaning helps reduce unwanted
            odors and hygiene problems.
        `;

    }


    /* NOT EATING */

    if (
        text.includes("not eating") ||
        text.includes("not eat") ||
        text.includes("loss of appetite")
    ) {

        return `
            🍲 <strong>Loss of Appetite</strong><br><br>

            A temporary change in appetite can have
            many causes, but refusing food for a
            prolonged period may need veterinary
            attention.<br><br>

            Watch for vomiting, diarrhea, weakness,
            pain or unusual behavior.
            If these occur, contact a veterinarian.
        `;

    }


    /* WATER */

    if (
        text.includes("water") ||
        text.includes("hydrated") ||
        text.includes("hydration")
    ) {

        return `
            💧 <strong>Hydration</strong><br><br>

            Keep fresh, clean drinking water available
            throughout the day.<br><br>

            Wash the water bowl regularly and monitor
            your pet for unusual changes in drinking
            habits.
        `;

    }


    /* VET */

    if (
        text.includes("vet") ||
        text.includes("doctor") ||
        text.includes("hospital")
    ) {

        return `
            🏥 <strong>Veterinary Care</strong><br><br>

            You should contact a veterinarian if your
            pet has serious symptoms, persistent
            vomiting or diarrhea, difficulty breathing,
            severe injury, unusual weakness or major
            changes in behavior.<br><br>

            For emergencies, seek veterinary care
            immediately.
        `;

    }


    /* PUPPY */

    if (
        text.includes("puppy") ||
        text.includes("puppies")
    ) {

        return `
            🐶 <strong>Puppy Care</strong><br><br>

            Puppies need age-appropriate nutrition,
            vaccinations, safe exercise, training and
            regular veterinary checkups.<br><br>

            Keep small objects and harmful foods
            away from curious puppies.
        `;

    }


    /* KITTEN */

    if (
        text.includes("kitten") ||
        text.includes("kittens")
    ) {

        return `
            🐱 <strong>Kitten Care</strong><br><br>

            Kittens need appropriate kitten food,
            vaccinations, parasite prevention,
            playtime and a safe environment.<br><br>

            Regular veterinary checkups are important
            during early development.
        `;

    }


    /* HELLO */

    if (
        text.includes("hello") ||
        text.includes("hi") ||
        text.includes("hey")
    ) {

        return `
            👋 Hello! 🐾<br><br>

            I'm ready to help with your pet-care
            questions.<br><br>

            Try asking me about food, grooming,
            exercise, vaccinations or general care.
        `;

    }


    /* THANK YOU */

    if (
        text.includes("thank") ||
        text.includes("thanks")
    ) {

        return `
            😊 You're welcome!<br><br>

            I'm always happy to help you take
            better care of your furry friend. 🐾
        `;

    }


    /* DEFAULT */

    return `
        🐾 <strong>Pet Care Assistant</strong><br><br>

        I can help with general questions about:<br><br>

        🥣 Feeding & Nutrition<br>
        🧼 Grooming & Hygiene<br>
        🏃 Exercise<br>
        💉 Vaccinations<br>
        💧 Hydration<br>
        🏥 When to visit a veterinarian<br><br>

        Try asking something like:
        <strong>"How often should I groom my dog?"</strong>
    `;

}


/* --------------------------------------------------
   TYPING
-------------------------------------------------- */

function showTyping() {

    typing.style.display = "block";

    scrollChat();

}


function hideTyping() {

    typing.style.display = "none";

}


/* --------------------------------------------------
   SCROLL
-------------------------------------------------- */

function scrollChat() {

    chatMessages.scrollTop =
        chatMessages.scrollHeight;

}


/* --------------------------------------------------
   HTML ESCAPE
-------------------------------------------------- */

function escapeHTML(text) {

    const div =
        document.createElement("div");

    div.textContent = text;

    return div.innerHTML;

}


/* --------------------------------------------------
   ENTER KEY
-------------------------------------------------- */

chatInput.addEventListener(
    "keydown",
    function(event) {

        if (event.key === "Enter") {

            event.preventDefault();

            sendMessage();

        }

    }
);

</script>

</body>

</html>