
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Invalid event ID.");
}

$id = (int) $_GET["id"];
$message = "";

// Get existing event
$stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    die("Event not found.");
}

// Update event
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $venue = trim($_POST["venue"]);
    $event_date = $_POST["event_date"];
    $start_time = $_POST["start_time"];
    $end_time = $_POST["end_time"];
    $capacity = (int) $_POST["capacity"];

    if (
        $title === "" || $venue === "" ||
        $event_date === "" || $start_time === "" ||
        $end_time === "" || $capacity < 1
    ) {
        $message = "Please complete all required fields correctly.";
    } elseif ($end_time <= $start_time) {
        $message = "End time must be later than start time.";
    } else {
        $update = $conn->prepare(
            "UPDATE events
             SET title = ?, description = ?, venue = ?,
                 event_date = ?, start_time = ?, end_time = ?,
                 capacity = ?
             WHERE id = ?"
        );

        $update->bind_param(
            "ssssssii",
            $title,
            $description,
            $venue,
            $event_date,
            $start_time,
            $end_time,
            $capacity,
            $id
        );

        if ($update->execute()) {
            $message = "Event updated successfully!";

            $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $event = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } else {
            $message = "Update failed: " . $conn->error;
        }

        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - CEAMS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">
    <h1>Edit Event</h1>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Event Title</label><br>
        <input type="text" name="title"
               value="<?php echo htmlspecialchars($event["title"]); ?>"
               required><br><br>

        <label>Description</label><br>
        <textarea name="description"><?php
            echo htmlspecialchars($event["description"] ?? "");
        ?></textarea><br><br>

        <label>Venue</label><br>
        <input type="text" name="venue"
               value="<?php echo htmlspecialchars($event["venue"]); ?>"
               required><br><br>

        <label>Event Date</label><br>
        <input type="date" name="event_date"
               value="<?php echo htmlspecialchars($event["event_date"]); ?>"
               required><br><br>

        <label>Start Time</label><br>
        <input type="time" name="start_time"
               value="<?php echo htmlspecialchars($event["start_time"]); ?>"
               required><br><br>

        <label>End Time</label><br>
        <input type="time" name="end_time"
               value="<?php echo htmlspecialchars($event["end_time"]); ?>"
               required><br><br>

        <label>Capacity</label><br>
        <input type="number" name="capacity" min="1"
               value="<?php echo htmlspecialchars($event["capacity"]); ?>"
               required><br><br>

        <button type="submit">Update Event</button>

    </form>

    <p><a href="manage_events.php">Back to Manage Events</a></p>
</div>

</body>
</html>
