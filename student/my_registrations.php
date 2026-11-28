
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "student") {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT r.id, r.qr_token, r.registered_at,
            e.title, e.venue, e.event_date,
            e.start_time, e.end_time
     FROM registrations r
     JOIN events e ON r.event_id = e.id
     WHERE r.student_id = ?
     ORDER BY e.event_date DESC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$registrations = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Registrations - CEAMS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="dashboard">

    <h1>My Registered Events</h1>

    <p>Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
    </p>

    <?php if ($registrations->num_rows > 0): ?>

        <?php while ($event = $registrations->fetch_assoc()): ?>

            <div class="dashboard-card">

                <h2>
                    <?php echo htmlspecialchars($event["title"]); ?>
                </h2>

                <p>
                    <strong>Venue:</strong>
                    <?php echo htmlspecialchars($event["venue"]); ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?php echo htmlspecialchars($event["event_date"]); ?>
                </p>

                <p>
                    <strong>Registration:</strong>
                    Confirmed
                </p>

                <h3>Your Attendance QR Code</h3>

                <img
                    src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?php echo urlencode($event["qr_token"]); ?>"
                    alt="Event attendance QR code"
                    width="220"
                    height="220"
                >

                <p>Show this QR code to the event administrator when you arrive.</p>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>You have not registered for any events yet.</p>

    <?php endif; ?>

    <p><a href="events.php">Browse Campus Events</a></p>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

</div>

</body>
</html>
