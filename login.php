
<?php
session_start();
require_once "config/db.php";

$message = "";
$messageType = "error";

if (isset($_GET["registered"])) {
    $message = "Registration successful. Please log in.";
    $messageType = "success";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT id, full_name, email, password, role
         FROM users WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {

            if ($user["role"] == "student") {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["role"] = $user["role"];

                header("Location: student/dashboard.php");
                exit();

            } else {
                $message = "Please use the administrator login.";
            }

        } else {
            $message = "Incorrect email or password.";
        }

    } else {
        $message = "Incorrect email or password.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CEAMS | Student Login</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f0f4f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 950px;
            min-height: 550px;
            background: white;
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(20, 40, 70, 0.12);
        }

        /* LEFT PANEL */

        .brand-panel {
            background: #101d35;
            color: white;
            padding: 55px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand {
            font-size: 35px;
            font-weight: bold;
            letter-spacing: 3px;
            margin-bottom: 12px;
        }

        .brand span {
            color: #f0bd55;
        }

        .brand-panel h2 {
            font-size: 25px;
            line-height: 1.5;
            margin-top: 35px;
            margin-bottom: 15px;
        }

        .brand-panel p {
            color: #c6d2e4;
            font-size: 14px;
            line-height: 1.8;
        }

        .brand-line {
            width: 55px;
            height: 4px;
            background: #f0bd55;
            margin-top: 25px;
            border-radius: 5px;
        }

        /* LOGIN FORM */

        .form-panel {
            padding: 55px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-panel h1 {
            color: #172b4d;
            font-size: 27px;
            margin-bottom: 10px;
        }

        .form-description {
            color: #8290a4;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .error {
            background: #fff0f0;
            color: #c0392b;
        }

        .success {
            background: #e8f8ee;
            color: #16834a;
        }

        label {
            display: block;
            color: #344563;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 9px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
            margin-bottom: 20px;
            background: #fbfcfe;
        }

        input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 65px;
        }

        .show-password {
            position: absolute;
            right: 12px;
            top: 12px;
            border: none;
            background: transparent;
            color: #2563eb;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        .login-button {
            width: 100%;
            padding: 15px;
            background: #17365d;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .login-button:hover {
            background: #2563a6;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            color: #8290a4;
            font-size: 13px;
        }

        a {
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }

        a:hover {
            text-decoration: underline;
        }

        .admin-link {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
        }

        .footer {
            text-align: center;
            color: #9aa5b5;
            font-size: 11px;
            margin-top: 35px;
            line-height: 1.7;
        }

        @media (max-width: 700px) {

            .login-wrapper {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                padding: 30px;
                min-height: 220px;
            }

            .brand-panel h2 {
                font-size: 21px;
                margin-top: 18px;
            }

            .form-panel {
                padding: 35px 25px;
            }
        }

    </style>

</head>

<body>

<div class="login-wrapper">

    <div class="brand-panel">

        <div class="brand">CEA<span>MS</span></div>

        <p>CAMPUS EVENT MANAGEMENT SYSTEM</p>

        <h2>Connect. Participate. Experience Campus Life.</h2>

        <p>
            Discover campus events, register for activities
            and manage your event participation in one place.
        </p>

        <div class="brand-line"></div>

    </div>


    <div class="form-panel">

        <h1>Student Login</h1>

        <p class="form-description">
            Enter your account details to continue.
        </p>


        <?php if (!empty($message)): ?>

            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>


        <form method="POST" action="">

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email address"
                required
            >


            <label>Password</label>

            <div class="password-wrapper">

                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="Enter your password"
                    required
                >

                <button
                    type="button"
                    class="show-password"
                    onclick="togglePassword()"
                >
                    Show
                </button>

            </div>


            <button type="submit" class="login-button">
                Sign In
            </button>

        </form>


        <div class="register-link">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </div>


        <div class="admin-link">
            Administrator?
            <a href="admin/login.php">Admin Login</a>
        </div>


        <div class="footer">
            CEAMS — Campus Event and Attendance Management System
            <br>
            University of Skills Training and Entrepreneurial Development
        </div>

    </div>

</div>


<script>

function togglePassword() {

    const password = document.getElementById("password");
    const button = document.querySelector(".show-password");

    if (password.type === "password") {
        password.type = "text";
        button.textContent = "Hide";
    } else {
        password.type = "password";
        button.textContent = "Show";
    }

}

</script>

</body>
</html>
