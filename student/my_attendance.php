
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "student") {

    header("Location: ../login.php");
    exit();
}

$student_id = (int) $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT
        e.title,
        e.event_date,
        e.venue,
        a.checkin_time,
        a.method
     FROM attendance a
     JOIN registrations r
        ON a.registration_id = r.id
     JOIN events e
        ON r.event_id = e.id
     WHERE r.student_id = ?
     ORDER BY a.checkin_time DESC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$records = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - CEAMS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="dashboard">

    <h1>My Attendance Records</h1>

    <p>Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <h3>Attendance History</h3>

    <?php if ($records->num_rows > 0): ?>

        <table border="1" cellpadding="10" cellspacing="0">

            <tr>
                <th>Event</th>
                <th>Event Date</th>
                <th>Venue</th>
                <th>Check-in Time</th>
                <th>Method</th>
            </tr>

            <?php while ($record = $records->fetch_assoc()): ?>

                <tr>
                    <td>
                        <?php echo htmlspecialchars($record["title"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($record["event_date"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($record["venue"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($record["checkin_time"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($record["method"]); ?>
                    </td>
                </tr>

            <?php endwhile; ?>

        </table>

    <?php else: ?>

        <p>You do not have any attendance records yet.</p>

    <?php endif; ?>

    <p>
        <a href="dashboard.php">Back to Student Dashboard</a>
    </p>

</div>

</body>
</html>
