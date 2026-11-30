
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "success";

$title = "";
$description = "";
$venue = "";
$event_date = "";
$start_time = "";
$end_time = "";
$capacity = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $venue = trim($_POST["venue"] ?? "");
    $event_date = $_POST["event_date"] ?? "";
    $start_time = $_POST["start_time"] ?? "";
    $end_time = $_POST["end_time"] ?? "";
    $capacity = $_POST["capacity"] ?? "";

    $capacity_number = filter_var(
        $capacity,
        FILTER_VALIDATE_INT
    );

    if (
        empty($title) || empty($venue) ||
        empty($event_date) || empty($start_time) ||
        empty($end_time) || $capacity_number === false ||
        $capacity_number < 1
    ) {
        $message = "Please complete all required fields correctly.";
        $message_type = "error";

    } elseif ($start_time >= $end_time) {
        $message = "End time must be later than start time.";
        $message_type = "error";

    } elseif ($event_date < date("Y-m-d")) {
        $message = "Event date cannot be in the past.";
        $message_type = "error";

    } else {

        $admin_id = (int) $_SESSION["user_id"];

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
            $capacity_number,
            $admin_id
        );

        if ($stmt->execute()) {
            $message = "Event created successfully!";
            $message_type = "success";

            $title = "";
            $description = "";
            $venue = "";
            $event_date = "";
            $start_time = "";
            $end_time = "";
            $capacity = "";

        } else {
            $message = "Unable to create event. Please try again.";
            $message_type = "error";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Create Event | CEAMS Administrator</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6fa;
    color: #243247;
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 250px;
    background: #102b50;
    color: white;
    padding: 30px 20px;
    flex-shrink: 0;
}

.brand {
    font-size: 23px;
    font-weight: bold;
    margin-bottom: 8px;
}

.brand-subtitle {
    color: #b9c8dc;
    font-size: 12px;
    margin-bottom: 40px;
}

.sidebar a {
    display: block;
    color: #dce6f3;
    text-decoration: none;
    padding: 14px 15px;
    margin-bottom: 9px;
    border-radius: 8px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #234873;
    color: white;
}

.main-content {
    flex: 1;
    min-width: 0;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h1 {
    color: #102b50;
    font-size: 27px;
}

.topbar p {
    color: #718096;
    font-size: 14px;
    margin-top: 6px;
}

.user-label {
    background: white;
    border: 1px solid #e3e8f0;
    border-radius: 25px;
    padding: 11px 17px;
    color: #102b50;
    font-size: 13px;
}

.form-card {
    background: white;
    border: 1px solid #e5eaf1;
    border-radius: 13px;
    padding: 30px;
    max-width: 900px;
    box-shadow: 0 4px 14px rgba(20, 40, 70, 0.04);
}

.form-heading {
    border-bottom: 1px solid #edf0f5;
    padding-bottom: 20px;
    margin-bottom: 25px;
}

.form-heading h2 {
    color: #102b50;
    font-size: 20px;
    margin-bottom: 8px;
}

.form-heading p {
    color: #718096;
    font-size: 13px;
}

.message {
    padding: 14px 17px;
    border-radius: 8px;
    margin-bottom: 22px;
    font-size: 14px;
}

.message.success {
    background: #e8f7ee;
    color: #17683b;
    border: 1px solid #b8e3c8;
}

.message.error {
    background: #fff0f0;
    color: #a52b2b;
    border: 1px solid #f1c2c2;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    display: block;
    color: #34445a;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 9px;
}

input,
textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce3ed;
    border-radius: 7px;
    font-family: Arial, sans-serif;
    font-size: 14px;
    outline: none;
    background: white;
}

input:focus,
textarea:focus {
    border-color: #24517e;
    box-shadow: 0 0 0 3px rgba(36, 81, 126, 0.1);
}

textarea {
    resize: vertical;
    min-height: 110px;
}

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 10px;
    flex-wrap: wrap;
}

.submit-button {
    border: none;
    background: #d6a844;
    color: #102b50;
    padding: 14px 24px;
    border-radius: 7px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.submit-button:hover {
    background: #c49432;
}

.cancel-button {
    display: inline-block;
    text-decoration: none;
    background: #e8eef5;
    color: #24517e;
    padding: 14px 24px;
    border-radius: 7px;
    font-size: 14px;
    font-weight: bold;
}

.footer {
    margin-top: 35px;
    text-align: center;
    color: #8793a4;
    font-size: 12px;
    line-height: 1.6;
}

@media (max-width: 800px) {
    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        padding: 18px;
    }

    .brand-subtitle {
        margin-bottom: 15px;
    }

    .sidebar a {
        display: inline-block;
        margin: 3px;
        padding: 10px;
    }

    .main-content {
        padding: 22px 16px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 550px) {
    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .form-card {
        padding: 20px;
    }

    .form-group.full {
        grid-column: auto;
    }
}
</style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">CEAMS</div>
        <div class="brand-subtitle">Administrator Portal</div>

        <a href="dashboard.php">Dashboard</a>
        <a href="create_event.php" class="active">Create Event</a>
        <a href="manage_events.php">Manage Events</a>
        <a href="students.php">Students</a>
        <a href="view_registrations.php">Registrations</a>
        <a href="attendance.php">Attendance</a>
        <a href="reports.php">Reports</a>
        <a href="../logout.php">Logout</a>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Create Campus Event</h1>
                <p>Add a new event to the campus event system.</p>
            </div>

            <div class="user-label">
                <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
            </div>
        </div>

        <div class="form-card">

            <div class="form-heading">
                <h2>Event Information</h2>
                <p>Complete the information below to publish a new campus event.</p>
            </div>

            <?php if ($message !== ""): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="form-grid">

                    <div class="form-group full">
                        <label>Event Title *</label>
                        <input
                            type="text"
                            name="title"
                            placeholder="Enter event title"
                            value="<?php echo htmlspecialchars($title); ?>"
                            required
                        >
                    </div>

                    <div class="form-group full">
                        <label>Event Description</label>
                        <textarea
                            name="description"
                            placeholder="Describe the event..."
                        ><?php echo htmlspecialchars($description); ?></textarea>
                    </div>

                    <div class="form-group full">
                        <label>Venue *</label>
                        <input
                            type="text"
                            name="venue"
                            placeholder="Enter event venue"
                            value="<?php echo htmlspecialchars($venue); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Event Date *</label>
                        <input
                            type="date"
                            name="event_date"
                            min="<?php echo date("Y-m-d"); ?>"
                            value="<?php echo htmlspecialchars($event_date); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Maximum Participants *</label>
                        <input
                            type="number"
                            name="capacity"
                            min="1"
                            placeholder="e.g. 100"
                            value="<?php echo htmlspecialchars((string)$capacity); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Start Time *</label>
                        <input
                            type="time"
                            name="start_time"
                            value="<?php echo htmlspecialchars($start_time); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>End Time *</label>
                        <input
                            type="time"
                            name="end_time"
                            value="<?php echo htmlspecialchars($end_time); ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" class="submit-button">
                        Create Event
                    </button>

                    <a href="dashboard.php" class="cancel-button">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

        <div class="footer">
            University of Skills Training and Entrepreneurial Development
            <br>
            CEAMS - Administrator Portal
        </div>

    </main>

</div>

</body>
</html>
