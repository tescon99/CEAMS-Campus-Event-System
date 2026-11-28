
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "admin") {

    header("Location: login.php");
    exit();
}

// Count students
$students = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role='student'"
)->fetch_assoc()["total"];

// Count events
$events = $conn->query(
    "SELECT COUNT(*) AS total FROM events"
)->fetch_assoc()["total"];

// Count registrations
$registrations = $conn->query(
    "SELECT COUNT(*) AS total FROM registrations"
)->fetch_assoc()["total"];

// Count attendance
$attendance = $conn->query(
    "SELECT COUNT(*) AS total FROM attendance"
)->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Administrator Dashboard - CEAMS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="dashboard">

    <h1>CEAMS Administrator</h1>

    <h2>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
    </h2>

    <h3>System Overview</h3>

    <div class="dashboard-card">
        <h3>Total Students</h3>
        <h2><?php echo $students; ?></h2>
    </div>

    <div class="dashboard-card">
        <h3>Total Events</h3>
        <h2><?php echo $events; ?></h2>
    </div>

    <div class="dashboard-card">
        <h3>Event Registrations</h3>
        <h2><?php echo $registrations; ?></h2>
    </div>

    <div class="dashboard-card">
        <h3>Attendance Records</h3>
        <h2><?php echo $attendance; ?></h2>
    </div>

    <h3>Management</h3>

    <p><a href="attendance.php">QR Attendance Verification</a></p>

    <p><a href="create_event.php">Create New Event</a></p>

    <p><a href="manage_events.php">Manage Events</a></p>

    <p><a href="view_registrations.php">View Registrations</a></p>

    <p><a href="students.php">Manage Students</a></p>

    <p><a href="reports.php">View Reports</a></p>

    <p><a href="logout.php" class="logout">Logout</a></p>

</div>

</body>
</html>
