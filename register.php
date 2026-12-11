<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($name) || empty($email) || empty($password)) {

        $message = "Please fill in all fields.";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "Email already registered.";

        } else {

            // Secure password storage
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $name,
                $email,
                $hashed_password
            );

            if ($stmt->execute()) {

                $message = "Registration successful! You can now login.";

            } else {

                $message = "Registration failed. Please try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register - Happy Paws</title>

    <link rel="stylesheet" href="style.css">

    <style>

        .register-page {
            min-height: 80vh;

            display: flex;
            justify-content: center;
            align-items: center;

            padding: 50px 20px;

            background: linear-gradient(
                135deg,
                #ffe3ed,
                #dff2ff
            );
        }

        .register-box {
            width: 100%;
            max-width: 450px;

            background: white;

            padding: 40px;

            border-radius: 20px;

            box-shadow:
                0 10px 30px rgba(110, 160, 195, 0.18);
        }

        .register-box h2 {
            text-align: center;

            color: #e8759a;

            margin-bottom: 10px;
        }

        .register-box .subtitle {
            text-align: center;

            color: #747c8e;

            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;

            margin-bottom: 8px;

            color: #56657a;

            font-weight: bold;
        }

        .form-group input {
            width: 100%;

            padding: 13px 15px;

            border: 2px solid #d9edf9;

            border-radius: 10px;

            font-size: 15px;

            outline: none;

            transition: 0.3s;
        }

        .form-group input:focus {
            border-color: #e8759a;

            box-shadow:
                0 0 0 3px rgba(232, 117, 154, 0.10);
        }

        .register-button {
            width: 100%;

            padding: 14px;

            border: none;

            border-radius: 25px;

            background-color: #e8759a;

            color: white;

            font-size: 16px;

            font-weight: bold;

            cursor: pointer;

            transition: 0.3s;
        }

        .register-button:hover {
            background-color: #6ca9d8;

            transform: translateY(-2px);
        }

        .message {
            text-align: center;

            margin-bottom: 20px;

            padding: 12px;

            border-radius: 10px;

            background-color: #e8f6ff;

            color: #56657a;
        }

        .login-link {
            text-align: center;

            margin-top: 20px;

            color: #747c8e;
        }

        .login-link a {
            color: #e8759a;

            font-weight: bold;

            text-decoration: none;
        }

        .login-link a:hover {
            color: #6ca9d8;
        }

    </style>

</head>


<body>


<header>

    <div class="logo">
        🐾 Happy Paws
    </div>

    <nav>

        <a href="index.php">Home</a>

        <a href="index.php#services">Services</a>

        <a href="index.php#about">About</a>

        <a href="register.php">Register</a>

        <a href="login.php">Login</a>

    </nav>

</header>


<section class="register-page">

    <div class="register-box">

        <h2>🐾 Create Your Account</h2>

        <p class="subtitle">
            Join Happy Paws and take better care of your pet.
        </p>


        <?php if (!empty($message)) { ?>

            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>


        <form method="POST"
              action="register.php">


            <div class="form-group">

                <label for="name">
                    Full Name
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your name"
                    required
                >

            </div>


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
                    placeholder="Create a password"
                    required
                >

            </div>


            <button
                type="submit"
                class="register-button">

                Create Account

            </button>


        </form>


        <div class="login-link">

            Already have an account?

            <a href="login.php">
                Login
            </a>

        </div>

    </div>

</section>


<footer>

    <p>
        © 2026 Happy Paws Pet Care Platform
    </p>

</footer>


</body>

</html>