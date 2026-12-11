<?php
session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } else {

        $stmt = $conn->prepare("
            SELECT id, name, email, password, role
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            /*
             * Supports passwords created using password_hash().
             */
            if (password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["user_name"] = $user["name"];
                $_SESSION["user_email"] = $user["email"];
                $_SESSION["user_role"] = $user["role"];

                /*
                 * IMPORTANT:
                 * Admin goes to admin.php.
                 * Normal user goes to dashboard.php.
                 */

                if ($user["role"] === "admin") {

                    header("Location: admin.php");
                    exit();

                } else {

                    header("Location: dashboard.php");
                    exit();

                }

            } else {
                $error = "Invalid email or password.";
            }

        } else {
            $error = "Invalid email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | PetCare+</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    font-family: "Poppins", sans-serif;

    background: linear-gradient(
        135deg,
        #fff0f6,
        #e7f6ff
    );

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 430px;
}

.logo-section {
    text-align: center;
    margin-bottom: 22px;
}

.logo-icon {
    width: 68px;
    height: 68px;

    margin: auto;

    border-radius: 20px;

    background: white;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 32px;

    box-shadow: 0 10px 30px rgba(100, 150, 180, 0.15);
}

.logo-section h1 {
    margin-top: 12px;

    font-size: 27px;

    color: #263746;
}

.logo-section p {
    margin-top: 4px;

    font-size: 12px;

    color: #71818d;
}

.login-card {
    background: white;

    border-radius: 24px;

    padding: 35px;

    box-shadow:
        0 15px 45px rgba(120, 160, 180, 0.15);

    border: 1px solid #edf3f7;
}

.login-card h2 {
    text-align: center;

    font-size: 22px;

    color: #263746;

    margin-bottom: 6px;
}

.login-card .subtitle {
    text-align: center;

    color: #82919b;

    font-size: 12px;

    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;

    font-size: 12px;

    font-weight: 600;

    color: #405361;

    margin-bottom: 7px;
}

.form-group input {
    width: 100%;

    padding: 13px 15px;

    border-radius: 12px;

    border: 1px solid #dce9ef;

    outline: none;

    font-family: "Poppins", sans-serif;

    font-size: 13px;

    color: #263746;

    transition: 0.2s;
}

.form-group input:focus {
    border-color: #a9dced;

    box-shadow: 0 0 0 3px #edf9ff;
}

.login-button {
    width: 100%;

    border: none;

    padding: 14px;

    border-radius: 12px;

    background: linear-gradient(
        90deg,
        #ea7199,
        #9ed8ef
    );

    color: white;

    font-family: "Poppins", sans-serif;

    font-size: 14px;

    font-weight: 600;

    cursor: pointer;

    transition: 0.25s;
}

.login-button:hover {
    transform: translateY(-2px);

    box-shadow: 0 8px 20px rgba(180, 150, 170, 0.18);
}

.error {
    background: #fff0f6;

    border: 1px solid #f3c8d9;

    color: #8b5066;

    padding: 11px 13px;

    border-radius: 10px;

    font-size: 12px;

    margin-bottom: 18px;

    text-align: center;
}

.register {
    text-align: center;

    margin-top: 22px;

    font-size: 12px;

    color: #71818d;
}

.register a {
    color: #d95f89;

    font-weight: 600;

    text-decoration: none;
}

.register a:hover {
    text-decoration: underline;
}

.home-link {
    display: block;

    text-align: center;

    margin-top: 18px;

    font-size: 12px;

    color: #607785;

    text-decoration: none;
}

.home-link:hover {
    text-decoration: underline;
}

</style>

</head>

<body>

<div class="login-container">

    <div class="logo-section">

        <div class="logo-icon">
            🐾
        </div>

        <h1>PetCare+</h1>

        <p>AI-Powered Pet Care Service Platform</p>

    </div>


    <div class="login-card">

        <h2>Welcome Back</h2>

        <p class="subtitle">
            Login to continue to your account
        </p>


        <?php if ($error !== ""): ?>

            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>


        <form method="POST" action="login.php">

            <div class="form-group">

                <label for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                    autocomplete="email"
                >

            </div>


            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                    autocomplete="current-password"
                >

            </div>


            <button
                type="submit"
                class="login-button"
            >
                Login
            </button>

        </form>


        <div class="register">

            Don't have an account?

            <a href="register.php">
                Create Account
            </a>

        </div>


        <a
            href="index.php"
            class="home-link"
        >
            ← Back to Home
        </a>

    </div>

</div>

</body>
</html>