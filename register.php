
<?php
require_once "config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (empty($full_name) || empty($email) ||
        empty($password) || empty($confirm_password)) {

        $message = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {

            $message = "This email is already registered.";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password, role)
                 VALUES (?, ?, ?, 'student')"
            );

            $stmt->bind_param(
                "sss",
                $full_name,
                $email,
                $hashed_password
            );

            if ($stmt->execute()) {

                header("Location: login.php?registered=1");
                exit();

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CEAMS | Student Registration</title>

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
            padding: 25px;
        }

        .register-wrapper {
            width: 100%;
            max-width: 950px;
            min-height: 580px;
            background: white;
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(20, 40, 70, 0.12);
        }

        /* BRAND PANEL */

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

        /* FORM PANEL */

        .form-panel {
            padding: 45px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-panel h1 {
            color: #172b4d;
            font-size: 27px;
            margin-bottom: 10px;
        }

        .description {
            color: #8290a4;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .error {
            background: #fff0f0;
            color: #c0392b;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        label {
            display: block;
            color: #344563;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
            margin-bottom: 17px;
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
            top: 11px;
            border: none;
            background: transparent;
            color: #2563eb;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        .register-button {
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

        .register-button:hover {
            background: #2563a6;
        }

        .login-link {
            text-align: center;
            margin-top: 22px;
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

        .footer {
            text-align: center;
            color: #9aa5b5;
            font-size: 11px;
            margin-top: 25px;
            line-height: 1.7;
        }

        @media (max-width: 700px) {

            .register-wrapper {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                padding: 30px;
                min-height: 210px;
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

<div class="register-wrapper">

    <div class="brand-panel">

        <div class="brand">CEA<span>MS</span></div>

        <p>CAMPUS EVENT MANAGEMENT SYSTEM</p>

        <h2>Be Part of Your Campus Experience.</h2>

        <p>
            Create your student account to discover campus events,
            register for activities and keep track of your attendance.
        </p>

        <div class="brand-line"></div>

    </div>


    <div class="form-panel">

        <h1>Create Account</h1>

        <p class="description">
            Complete the details below to join CEAMS.
        </p>


        <?php if (!empty($message)): ?>

            <div class="error">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>


        <form method="POST" action="">

            <label>Full Name</label>

            <input
                type="text"
                name="full_name"
                placeholder="Enter your full name"
                required
                maxlength="100"
                value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>"
            >


            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email address"
                required
                maxlength="100"
                value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
            >


            <label>Password</label>

            <div class="password-wrapper">

                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="At least 8 characters"
                    required
                    minlength="8"
                >

                <button
                    type="button"
                    class="show-password"
                    onclick="togglePassword('password', this)"
                >
                    Show
                </button>

            </div>


            <label>Confirm Password</label>

            <div class="password-wrapper">

                <input
                    type="password"
                    name="confirm_password"
                    id="confirm_password"
                    placeholder="Enter password again"
                    required
                    minlength="8"
                >

                <button
                    type="button"
                    class="show-password"
                    onclick="togglePassword('confirm_password', this)"
                >
                    Show
                </button>

            </div>


            <button type="submit" class="register-button">
                Create Student Account
            </button>

        </form>


        <div class="login-link">
            Already have an account?
            <a href="login.php">Login here</a>
        </div>


        <div class="footer">

            CEAMS — Campus Event and Attendance Management System

            <br>

            University of Skills Training and Entrepreneurial Development

        </div>

    </div>

</div>


<script>

function togglePassword(id, button) {

    const password = document.getElementById(id);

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
