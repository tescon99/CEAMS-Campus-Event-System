
<?php
session_start();

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "student") {

    header("Location: ../login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - CEAMS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="dashboard">

    <h1>Campus Event Management System</h1>

    <h2>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </h2>

    <p>You have successfully logged into CEAMS.</p>

    <div class="dashboard-card">

        <h3>Student Dashboard</h3>

        <p>
            <a href="events.php">
                View and Register for Campus Events
            </a>
        </p>

        <p>
            <a href="my_registrations.php">
                Check Your Event Registrations and QR Codes
            </a>
        </p>

        <p>
            <a href="my_attendance.php">
                View Your Attendance Records
            </a>
        </p>

    </div>

    <a href="../logout.php" class="logout">
        Logout
    </a>

</div>

</body>
</html>
