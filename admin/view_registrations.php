
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$sql = "
    SELECT
        u.full_name,
        u.email,
        e.title,
        e.event_date,
        r.registered_at
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN events e ON r.event_id = e.id
    ORDER BY e.event_date DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Event Registrations</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">

    <h1>Student Event Registrations</h1>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

    <table border="1" cellpadding="10" cellspacing="0">

        <tr>
            <th>Student Name</th>
            <th>Email</th>
            <th>Event</th>
            <th>Event Date</th>
            <th>Registration Date</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()) { ?>

        <tr>
            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo htmlspecialchars($row['event_date']); ?></td>
            <td><?php echo htmlspecialchars($row['registered_at']); ?></td>
        </tr>

        <?php } ?>

    </table>

</div>

</body>
</html>
