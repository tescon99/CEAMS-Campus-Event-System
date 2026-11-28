
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$sql = "
    SELECT
        e.id,
        e.title,
        e.event_date,
        e.venue,
        COUNT(DISTINCT r.id) AS total_registered,
        COUNT(DISTINCT a.id) AS total_attended
    FROM events e
    LEFT JOIN registrations r ON e.id = r.event_id
    LEFT JOIN attendance a ON r.id = a.registration_id
    GROUP BY e.id, e.title, e.event_date, e.venue
    ORDER BY e.event_date DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Attendance Reports</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">
    <h1>Campus Event Attendance Reports</h1>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

    <table border="1" cellpadding="10" cellspacing="0">
        <tr>
            <th>Event</th>
            <th>Date</th>
            <th>Venue</th>
            <th>Registered</th>
            <th>Attended</th>
            <th>Absent</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()) { 
            $absent = $row['total_registered'] - $row['total_attended'];
        ?>
        <tr>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo htmlspecialchars($row['event_date']); ?></td>
            <td><?php echo htmlspecialchars($row['venue']); ?></td>
            <td><?php echo $row['total_registered']; ?></td>
            <td><?php echo $row['total_attended']; ?></td>
            <td><?php echo $absent; ?></td>
        </tr>
        <?php } ?>
    </table>
</div>

</body>
</html>
