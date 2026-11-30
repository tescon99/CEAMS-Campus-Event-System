
<?php
session_start();
require_once "../config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT id, full_name, email, password, role
         FROM users
         WHERE email = ? AND role = 'admin'"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $admin = $result->fetch_assoc();

        if (password_verify($password, $admin["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $admin["id"];
            $_SESSION["full_name"] = $admin["full_name"];
            $_SESSION["role"] = $admin["role"];

            header("Location: dashboard.php");
            exit();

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

<title>Administrator Login | CEAMS</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6fa;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.login-wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr;
    width: 100%;
    max-width: 900px;
    min-height: 520px;
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 12px 40px rgba(16, 43, 80, 0.12);
}

.login-brand {
    background: linear-gradient(145deg, #102b50, #24517e);
    color: white;
    padding: 55px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.logo {
    font-size: 38px;
    font-weight: bold;
    letter-spacing: 2px;
    margin-bottom: 12px;
}

.brand-subtitle {
    color: #d5e0ed;
    font-size: 13px;
    line-height: 1.7;
}

.brand-line {
    width: 55px;
    height: 4px;
    background: #d6a844;
    margin: 28px 0;
    border-radius: 5px;
}

.login-brand h2 {
    font-size: 25px;
    margin-bottom: 13px;
}

.login-brand p {
    color: #d5e0ed;
    font-size: 14px;
    line-height: 1.8;
}

.login-form-area {
    padding: 55px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-form-area h1 {
    color: #102b50;
    font-size: 25px;
    margin-bottom: 10px;
}

.description {
    color: #718096;
    font-size: 13px;
    margin-bottom: 30px;
    line-height: 1.6;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    color: #34445a;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 9px;
}

input {
    width: 100%;
    padding: 14px;
    border: 1px solid #dce3ed;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
}

input:focus {
    border-color: #24517e;
    box-shadow: 0 0 0 3px rgba(36, 81, 126, 0.1);
}

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 65px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    color: #24517e;
    font-size: 12px;
    cursor: pointer;
}

.login-button {
    width: 100%;
    padding: 14px;
    background: #d6a844;
    color: #102b50;
    border: none;
    border-radius: 7px;
    font-weight: bold;
    font-size: 14px;
    cursor: pointer;
    margin-top: 8px;
}

.login-button:hover {
    background: #c49432;
}

.error {
    background: #fff0f0;
    color: #a52b2b;
    border: 1px solid #f1c2c2;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
}

.links {
    text-align: center;
    margin-top: 25px;
    font-size: 13px;
}

.links a {
    color: #24517e;
    text-decoration: none;
    font-weight: bold;
}

.links a:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    color: #8793a4;
    font-size: 11px;
    margin-top: 30px;
    line-height: 1.6;
}

@media (max-width: 700px) {
    .login-wrapper {
        grid-template-columns: 1fr;
    }

    .login-brand {
        padding: 35px 28px;
    }

    .login-form-area {
        padding: 35px 28px;
    }
}
</style>
</head>

<body>

<div class="login-wrapper">

    <section class="login-brand">
        <div class="logo">CEAMS</div>

        <div class="brand-subtitle">
            CAMPUS EVENT AND ATTENDANCE MANAGEMENT SYSTEM
        </div>

        <div class="brand-line"></div>

        <h2>Administrator Portal</h2>

        <p>
            Manage campus events, student registrations,
            attendance records and event reports from
            one central administration platform.
        </p>
    </section>

    <section class="login-form-area">

        <h1>Welcome Back</h1>

        <p class="description">
            Sign in with your administrator account to continue.
        </p>

        <?php if (!empty($message)): ?>
            <div class="error">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Enter administrator email"
                    value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password</label>

                <div class="password-box">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter your password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                    >
                        Show
                    </button>
                </div>
            </div>

            <button type="submit" class="login-button">
                Administrator Login
            </button>

        </form>

        <div class="links">
            <a href="../login.php">Student Login</a>
        </div>

        <div class="footer">
            University of Skills Training and Entrepreneurial Development
            <br>
            CEAMS Administration Portal
        </div>

    </section>

</div>

<script>
function togglePassword() {
    const password = document.getElementById("password");
    const button = document.querySelector(".toggle-password");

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
