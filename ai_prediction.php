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
$pet_id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;

if ($pet_id <= 0) {
    header("Location: pets.php");
    exit();
}

/* --------------------------------------------------
   GET PET
-------------------------------------------------- */

$stmt = $conn->prepare("
    SELECT *
    FROM pets
    WHERE id = ? AND user_id = ?
");
$stmt->bind_param("ii", $pet_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$pet = $result->fetch_assoc();

$stmt->close();

if (!$pet) {
    echo "Pet not found.";
    exit();
}

/* --------------------------------------------------
   PET IMAGE
-------------------------------------------------- */

$default_images = [
    "dog" => "https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=900&q=80",
    "cat" => "https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=900&q=80",
    "rabbit" => "https://images.unsplash.com/photo-1585110396000-c9ffd4e4b308?auto=format&fit=crop&w=900&q=80",
    "bird" => "https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=900&q=80",
    "parrot" => "https://images.unsplash.com/photo-1555169062-013468b47731?auto=format&fit=crop&w=900&q=80",
    "hamster" => "https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=900&q=80",
    "fish" => "https://images.unsplash.com/photo-1520990269335-9274f1c9b7f7?auto=format&fit=crop&w=900&q=80",
    "turtle" => "https://images.unsplash.com/photo-1437622368342-7a3d73a34c8f?auto=format&fit=crop&w=900&q=80"
];

$species_key = strtolower(trim($pet["species"] ?? "dog"));

$pet_image = $default_images["dog"];

if (isset($default_images[$species_key])) {
    $pet_image = $default_images[$species_key];
}

if (!empty($pet["pet_image"])) {

    $local_path = __DIR__ . "/uploads/pets/" . basename($pet["pet_image"]);

    if (file_exists($local_path)) {
        $pet_image = "uploads/pets/" . basename($pet["pet_image"]);
    } elseif (filter_var($pet["pet_image"], FILTER_VALIDATE_URL)) {
        $pet_image = $pet["pet_image"];
    }
}

/* --------------------------------------------------
   AI PREDICTION HISTORY
-------------------------------------------------- */

$history_stmt = $conn->prepare("
    SELECT predicted_breed, confidence, predicted_at
    FROM ai_predictions
    WHERE pet_id = ?
    ORDER BY predicted_at DESC
    LIMIT 10
");

$history_stmt->bind_param("i", $pet_id);
$history_stmt->execute();

$history_result = $history_stmt->get_result();

$prediction_history = [];

while ($row = $history_result->fetch_assoc()) {
    $prediction_history[] = $row;
}

$history_stmt->close();

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>AI Breed Recognition | Pet Care</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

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

/* --------------------------------------------------
   DASHBOARD
-------------------------------------------------- */

.dashboard {
    min-height: 100vh;
    display: flex;
}

/* --------------------------------------------------
   SIDEBAR
-------------------------------------------------- */

.sidebar {
    width: 255px;
    min-height: 100vh;
    position: fixed;
    left: 0;
    top: 0;

    background: linear-gradient(
        180deg,
        #ffe3ee,
        #e4f5ff
    );

    border-right: 1px solid #e7edf4;
    padding: 25px 18px;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 35px;
    padding-left: 8px;
}

.logo-icon {
    width: 55px;
    height: 55px;
    background: white;
    border-radius: 16px;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 28px;

    box-shadow: 0 5px 15px rgba(80, 120, 150, 0.08);
}

.logo-text h2 {
    font-size: 19px;
    font-weight: 700;
}

.logo-text span {
    font-size: 11px;
    color: #6f8191;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.menu a {
    text-decoration: none;
    color: #526575;

    padding: 13px 15px;
    border-radius: 13px;

    display: flex;
    align-items: center;
    gap: 12px;

    font-size: 14px;
    font-weight: 500;

    transition: 0.3s;
}

.menu a:hover {
    background: rgba(255,255,255,0.8);
    color: #e35c91;
    transform: translateX(3px);
}

.menu a.active {
    background: white;
    color: #e35c91;

    box-shadow: 0 5px 18px rgba(90, 120, 150, 0.08);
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

    margin-bottom: 30px;
}

.title h1 {
    font-size: 27px;
    font-weight: 700;
}

.title p {
    color: #8292a0;
    font-size: 13px;
    margin-top: 3px;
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

    background: linear-gradient(
        135deg,
        #ffb7d3,
        #9edcff
    );

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 20px;
}

.user-profile span {
    font-size: 13px;
    font-weight: 600;
}

/* --------------------------------------------------
   PET HEADER
-------------------------------------------------- */

.pet-header {
    background: white;
    border-radius: 22px;

    padding: 22px;

    display: flex;
    align-items: center;
    gap: 22px;

    margin-bottom: 25px;

    box-shadow: 0 8px 25px rgba(80, 120, 150, 0.07);
}

.pet-image {
    width: 120px;
    height: 120px;

    border-radius: 20px;

    object-fit: cover;

    border: 5px solid #fff0f6;

    box-shadow: 0 5px 18px rgba(70, 100, 120, 0.12);
}

.pet-info h2 {
    font-size: 24px;
    margin-bottom: 5px;
}

.pet-info p {
    color: #788996;
    font-size: 13px;
    margin: 3px 0;
}

.pet-badge {
    display: inline-block;

    margin-top: 10px;

    padding: 6px 12px;

    border-radius: 20px;

    background: #eef8ff;
    color: #4891bc;

    font-size: 12px;
    font-weight: 600;
}

/* --------------------------------------------------
   AI CARD
-------------------------------------------------- */

.ai-card {
    background: white;
    border-radius: 22px;

    padding: 30px;

    box-shadow: 0 8px 25px rgba(80, 120, 150, 0.07);

    margin-bottom: 25px;
}

.ai-title {
    display: flex;
    align-items: center;
    gap: 14px;

    margin-bottom: 8px;
}

.ai-icon {
    width: 52px;
    height: 52px;

    border-radius: 15px;

    background: linear-gradient(
        135deg,
        #ffe0ed,
        #dff4ff
    );

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 25px;
}

.ai-title h2 {
    font-size: 21px;
}

.ai-description {
    color: #7c8d9b;
    font-size: 13px;

    margin-bottom: 25px;
}

/* --------------------------------------------------
   UPLOAD AREA
-------------------------------------------------- */

.upload-area {
    border: 2px dashed #b8dff1;

    background: #f8fcff;

    border-radius: 18px;

    padding: 35px 20px;

    text-align: center;

    cursor: pointer;

    transition: 0.3s;
}

.upload-area:hover {
    border-color: #e8a3bf;
    background: #fff9fc;
}

.upload-icon {
    font-size: 40px;
    margin-bottom: 10px;
}

.upload-area h3 {
    font-size: 16px;
    margin-bottom: 5px;
}

.upload-area p {
    font-size: 12px;
    color: #8797a4;
}

#imageInput {
    display: none;
}

/* --------------------------------------------------
   PREVIEW
-------------------------------------------------- */

.preview-container {
    display: none;

    margin-top: 20px;

    text-align: center;
}

.preview-image {
    max-width: 280px;
    max-height: 280px;

    border-radius: 18px;

    object-fit: cover;

    box-shadow: 0 7px 20px rgba(60, 90, 110, 0.12);
}

/* --------------------------------------------------
   BUTTON
-------------------------------------------------- */

.predict-btn {
    width: 100%;

    margin-top: 20px;

    border: none;

    padding: 14px;

    border-radius: 13px;

    background: linear-gradient(
        135deg,
        #f29abb,
        #8fd4f5
    );

    color: white;

    font-family: "Poppins", sans-serif;

    font-size: 14px;
    font-weight: 600;

    cursor: pointer;

    transition: 0.3s;
}

.predict-btn:hover {
    transform: translateY(-2px);

    box-shadow: 0 7px 18px rgba(150, 160, 190, 0.2);
}

.predict-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* --------------------------------------------------
   LOADING
-------------------------------------------------- */

.loading {
    display: none;

    text-align: center;

    margin-top: 20px;

    color: #6c8290;

    font-size: 13px;
}

.spinner {
    width: 28px;
    height: 28px;

    border: 3px solid #dceef7;
    border-top: 3px solid #e59bb9;

    border-radius: 50%;

    animation: spin 1s linear infinite;

    margin: 0 auto 10px;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* --------------------------------------------------
   RESULT
-------------------------------------------------- */

.result-card {
    display: none;

    margin-top: 25px;

    background: linear-gradient(
        135deg,
        #fff3f8,
        #eefaff
    );

    border-radius: 18px;

    padding: 25px;
}

.result-card h3 {
    font-size: 17px;

    margin-bottom: 15px;
}

.predicted-breed {
    font-size: 25px;

    font-weight: 700;

    color: #d75e91;

    margin-bottom: 18px;
}

.prediction-item {
    background: white;

    border-radius: 12px;

    padding: 12px 15px;

    margin-bottom: 9px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    font-size: 13px;
}

.prediction-item strong {
    color: #415666;
}

.confidence {
    color: #438db5;

    font-weight: 600;
}

/* --------------------------------------------------
   ERROR
-------------------------------------------------- */

.error-box {
    display: none;

    background: #fff1f1;

    color: #c75b5b;

    border: 1px solid #ffd0d0;

    border-radius: 12px;

    padding: 13px 15px;

    margin-top: 18px;

    font-size: 13px;
}

/* --------------------------------------------------
   HISTORY
-------------------------------------------------- */

.history-card {
    background: white;

    border-radius: 22px;

    padding: 25px;

    box-shadow: 0 8px 25px rgba(80, 120, 150, 0.07);
}

.history-card h2 {
    font-size: 19px;

    margin-bottom: 18px;
}

.history-table {
    width: 100%;

    border-collapse: collapse;
}

.history-table th {
    text-align: left;

    font-size: 12px;

    color: #8393a0;

    padding: 12px;

    background: #f8fbff;
}

.history-table td {
    padding: 13px 12px;

    font-size: 13px;

    border-bottom: 1px solid #edf2f5;
}

.confidence-badge {
    background: #eefaff;

    color: #468eaf;

    padding: 5px 10px;

    border-radius: 15px;

    font-size: 11px;

    font-weight: 600;
}

.no-history {
    color: #8998a4;

    font-size: 13px;

    padding: 15px 0;
}

/* --------------------------------------------------
   BACK BUTTON
-------------------------------------------------- */

.back-btn {
    display: inline-block;

    text-decoration: none;

    margin-bottom: 18px;

    color: #638095;

    font-size: 13px;

    font-weight: 500;
}

.back-btn:hover {
    color: #df6797;
}

/* --------------------------------------------------
   RESPONSIVE
-------------------------------------------------- */

@media (max-width: 900px) {

    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
        width: calc(100% - 220px);
        padding: 22px;
    }

    .pet-header {
        flex-direction: column;
        text-align: center;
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
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .history-table {
        font-size: 11px;
    }

    .history-table th,
    .history-table td {
        padding: 8px;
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
            <h2>PetCare</h2>
            <span>Smart Pet Services</span>
        </div>

    </div>

    <div class="menu">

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
            <span class="menu-icon">📋</span>
            My Appointments
        </a>

        <a href="/pet_care/find_vet.php">
            <span class="menu-icon">🩺</span>
            Find a Vet
        </a>

        <a href="/pet_care/adoption.php">
            <span class="menu-icon">🏡</span>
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

    <div class="topbar">

        <div class="title">

            <h1>AI Breed Recognition</h1>

            <p>Identify your pet's breed using artificial intelligence</p>

        </div>

        <div class="user-profile">

            <div class="avatar">
                👤
            </div>

            <span>
                <?php echo htmlspecialchars($_SESSION["user_name"] ?? "User"); ?>
            </span>

        </div>

    </div>


    <a href="/pet_care/pets.php" class="back-btn">
        ← Back to My Pets
    </a>


    <!-- ==================================================
         PET INFORMATION
    ================================================== -->

    <div class="pet-header">

        <img
            src="<?php echo htmlspecialchars($pet_image); ?>"
            class="pet-image"
            alt="Pet Image"
        >

        <div class="pet-info">

            <h2>
                <?php echo htmlspecialchars($pet["pet_name"]); ?>
            </h2>

            <p>
                Species:
                <strong>
                    <?php echo htmlspecialchars($pet["species"]); ?>
                </strong>
            </p>

            <p>
                Current Breed:
                <strong>
                    <?php echo !empty($pet["breed"])
                        ? htmlspecialchars($pet["breed"])
                        : "Not specified"; ?>
                </strong>
            </p>

            <span class="pet-badge">
                🤖 AI Breed Recognition
            </span>

        </div>

    </div>


    <!-- ==================================================
         AI CARD
    ================================================== -->

    <div class="ai-card">

        <div class="ai-title">

            <div class="ai-icon">
                🤖
            </div>

            <h2>AI Breed Recognition</h2>

        </div>

        <p class="ai-description">
            Upload a clear image of <?php echo htmlspecialchars($pet["pet_name"]); ?>
            and our AI model will analyze the image and identify the most likely breed.
        </p>


        <!-- UPLOAD -->

        <div
            class="upload-area"
            onclick="document.getElementById('imageInput').click();"
        >

            <div class="upload-icon">
                📷
            </div>

            <h3>Upload Pet Image</h3>

            <p>
                Click here to select a JPG, JPEG or PNG image
            </p>

        </div>

        <input
            type="file"
            id="imageInput"
            accept="image/jpeg,image/jpg,image/png"
        >


        <!-- PREVIEW -->

        <div class="preview-container" id="previewContainer">

            <img
                id="previewImage"
                class="preview-image"
                alt="Selected Pet Image"
            >

        </div>


        <!-- BUTTON -->

        <button
            type="button"
            class="predict-btn"
            id="predictButton"
            onclick="predictBreed()"
        >
            🤖 Recognize Breed
        </button>


        <!-- LOADING -->

        <div class="loading" id="loading">

            <div class="spinner"></div>

            AI is analyzing your pet image...

        </div>


        <!-- ERROR -->

        <div class="error-box" id="errorBox"></div>


        <!-- RESULT -->

        <div class="result-card" id="resultCard">

            <h3>
                🎉 AI Recognition Result
            </h3>

            <div
                class="predicted-breed"
                id="predictedBreed"
            >
                -
            </div>

            <div id="predictionList"></div>

        </div>

    </div>


    <!-- ==================================================
         HISTORY
    ================================================== -->

    <div class="history-card">

        <h2>
            📊 AI Prediction History
        </h2>

        <?php if (count($prediction_history) > 0): ?>

            <table class="history-table">

                <thead>

                    <tr>

                        <th>Predicted Breed</th>

                        <th>Confidence</th>

                        <th>Date</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($prediction_history as $history): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($history["predicted_breed"]); ?>
                                </strong>
                            </td>

                            <td>

                                <span class="confidence-badge">

                                    <?php
                                    echo htmlspecialchars(
                                        $history["confidence"]
                                    );
                                    ?>%

                                </span>

                            </td>

                            <td>

                                <?php
                                echo date(
                                    "d M Y, h:i A",
                                    strtotime($history["predicted_at"])
                                );
                                ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="no-history">

                No AI predictions have been made for this pet yet.

            </div>

        <?php endif; ?>

    </div>

</main>

</div>


<script>

/* ==================================================
   IMAGE PREVIEW
================================================== */

const imageInput = document.getElementById("imageInput");

const previewContainer =
    document.getElementById("previewContainer");

const previewImage =
    document.getElementById("previewImage");

const errorBox =
    document.getElementById("errorBox");

const resultCard =
    document.getElementById("resultCard");

const loading =
    document.getElementById("loading");

const predictButton =
    document.getElementById("predictButton");


imageInput.addEventListener("change", function () {

    const file = this.files[0];

    if (!file) {
        return;
    }

    errorBox.style.display = "none";

    resultCard.style.display = "none";

    const allowedTypes = [
        "image/jpeg",
        "image/jpg",
        "image/png"
    ];

    if (!allowedTypes.includes(file.type)) {

        showError(
            "Please select a JPG, JPEG or PNG image."
        );

        this.value = "";

        return;
    }

    const reader = new FileReader();

    reader.onload = function (event) {

        previewImage.src = event.target.result;

        previewContainer.style.display = "block";

    };

    reader.readAsDataURL(file);

});


/* ==================================================
   AI PREDICTION
================================================== */

async function predictBreed() {

    const imageFile = imageInput.files[0];

    if (!imageFile) {

        showError(
            "Please upload a pet image first."
        );

        return;
    }

    errorBox.style.display = "none";

    resultCard.style.display = "none";

    loading.style.display = "block";

    predictButton.disabled = true;

    predictButton.innerHTML =
        "🤖 Analyzing...";


    try {

        const formData = new FormData();

        formData.append(
            "image",
            imageFile,
            imageFile.name
        );

        formData.append(
            "pet_id",
            "<?php echo $pet_id; ?>"
        );


        const response = await fetch(
            "http://127.0.0.1:5000/predict",
            {
                method: "POST",
                body: formData
            }
        );


        let data;

        try {

            data = await response.json();

        } catch (jsonError) {

            throw new Error(
                "The AI server returned an invalid response."
            );

        }


        if (!response.ok || data.status !== "success") {

            throw new Error(
                data.message ||
                "AI prediction failed."
            );

        }


        /* ------------------------------------------
           DISPLAY MAIN BREED
        ------------------------------------------ */

        document.getElementById(
            "predictedBreed"
        ).textContent =
            data.predicted_breed || "Unknown";


        /* ------------------------------------------
           DISPLAY TOP PREDICTIONS
        ------------------------------------------ */

        const predictionList =
            document.getElementById("predictionList");

        predictionList.innerHTML = "";


        if (
            Array.isArray(data.predictions) &&
            data.predictions.length > 0
        ) {

            data.predictions.forEach(function (prediction) {

                const item =
                    document.createElement("div");

                item.className =
                    "prediction-item";


                const breed =
                    document.createElement("strong");

                breed.textContent =
                    prediction.breed || "Unknown";


                const confidence =
                    document.createElement("span");

                confidence.className =
                    "confidence";

                confidence.textContent =
                    (prediction.confidence ?? 0) + "%";


                item.appendChild(breed);

                item.appendChild(confidence);

                predictionList.appendChild(item);

            });

        } else {

            const item =
                document.createElement("div");

            item.className =
                "prediction-item";

            item.textContent =
                "Prediction completed successfully.";

            predictionList.appendChild(item);

        }


        resultCard.style.display = "block";


        /* Scroll to result */

        resultCard.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });


    } catch (error) {

        console.error(error);

        showError(
            error.message ||
            "AI prediction failed. Please make sure the Flask AI service is running."
        );

    }


    loading.style.display = "none";

    predictButton.disabled = false;

    predictButton.innerHTML =
        "🤖 Recognize Breed";

}


/* ==================================================
   ERROR FUNCTION
================================================== */

function showError(message) {

    errorBox.textContent = message;

    errorBox.style.display = "block";

    errorBox.scrollIntoView({
        behavior: "smooth",
        block: "center"
    });

}

</script>

</body>

</html>