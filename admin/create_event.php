
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $venue = trim($_POST["venue"]);
    $event_date = $_POST["event_date"];
    $start_time = $_POST["start_time"];
    $end_time = $_POST["end_time"];
    $capacity = (int) $_POST["capacity"];

    if (
        empty($title) || empty($venue) ||
        empty($event_date) || empty($start_time) ||
        empty($end_time) || $capacity < 1
    ) {
        $message = "Please complete all required fields.";
    } elseif ($start_time >= $end_time) {
        $message = "End time must be later than start time.";
    } elseif ($event_date < date("Y-m-d")) {
        $message = "Event date cannot be in the past.";
    } else {

        $admin_id = $_SESSION["user_id"];

        $stmt = $conn->prepare(
            "INSERT INTO events
            (title, description, venue, event_date,
            start_time, end_time, capacity, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssssssii",
            $title,
            $description,
            $venue,
            $event_date,
            $start_time,
            $end_time,
            $capacity,
            $admin_id
        );

        if ($stmt->execute()) {
            $message = "Event created successfully!";
        } else {
            $message = "Unable to create event.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Event - CEAMS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">

    <h1>CEAMS</h1>
    <h2>Create Campus Event</h2>

    <?php if ($message != ""): ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Event Title</label>
        <input type="text" name="title" required>

        <label>Description</label>
        <textarea name="description" rows="4"
                  style="width:100%;padding:12px;"></textarea>

        <label>Venue</label>
        <input type="text" name="venue" required>

        <label>Event Date</label>
        <input type="date" name="event_date" required>

        <label>Start Time</label>
        <input type="time" name="start_time" required>

        <label>End Time</label>
        <input type="time" name="end_time" required>

        <label>Maximum Participants</label>
        <input type="number" name="capacity"
               min="1" required>

        <button type="submit">Create Event</button>

    </form>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

</div>

</body>
</html>