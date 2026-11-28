
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

// Delete event
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $delete_id = (int) $_POST["delete_id"];

    // Remove related attendance and registrations first
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            "DELETE a FROM attendance a
             JOIN registrations r ON a.registration_id = r.id
             WHERE r.event_id = ?"
        );
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM registrations WHERE event_id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM events WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        $message = "Event deleted successfully.";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Unable to delete event. " . $e->getMessage();
    }
}

// Get all events
$result = $conn->query("SELECT * FROM events ORDER BY event_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - CEAMS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">

    <h1>Manage Campus Events</h1>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <p><a href="create_event.php">Create New Event</a></p>

    <table border="1" cellpadding="10" cellspacing="0">
        <tr>
            <th>ID</th>
            <th>Event Title</th>
            <th>Venue</th>
            <th>Date</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Capacity</th>
            <th>Actions</th>
        </tr>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($event = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int) $event["id"]; ?></td>
                    <td><?php echo htmlspecialchars($event["title"]); ?></td>
                    <td><?php echo htmlspecialchars($event["venue"]); ?></td>
                    <td><?php echo htmlspecialchars($event["event_date"]); ?></td>
                    <td><?php echo htmlspecialchars($event["start_time"]); ?></td>
                    <td><?php echo htmlspecialchars($event["end_time"]); ?></td>
                    <td><?php echo (int) $event["capacity"]; ?></td>
                    <td>
                        <a href="edit_event.php?id=<?php echo (int) $event["id"]; ?>">
                            Edit
                        </a>

                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Are you sure you want to delete this event and its registrations and attendance records?');">
                            <input type="hidden" name="delete_id"
                                   value="<?php echo (int) $event["id"]; ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8">No events found.</td>
            </tr>
        <?php endif; ?>

    </table>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

</div>

</body>
</html>
