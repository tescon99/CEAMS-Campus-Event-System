
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: manage_events.php");
    exit();
}

$id = (int) $_GET["id"];
$message = "";
$message_type = "success";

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

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $venue = trim($_POST["venue"] ?? "");
    $event_date = $_POST["event_date"] ?? "";
    $start_time = $_POST["start_time"] ?? "";
    $end_time = $_POST["end_time"] ?? "";
    $capacity_input = $_POST["capacity"] ?? "";

    if (
        $title === "" ||
        $venue === "" ||
        $event_date === "" ||
        $start_time === "" ||
        $end_time === "" ||
        $capacity_input === "" ||
        !ctype_digit((string)$capacity_input) ||
        (int)$capacity_input < 1
    ) {
        $message = "Please complete all required fields correctly.";
        $message_type = "error";

    } elseif ($end_time <= $start_time) {

        $message = "End time must be later than start time.";
        $message_type = "error";

    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $event_date)) {

        $message = "Please enter a valid event date.";
        $message_type = "error";

    } else {

        $capacity = (int)$capacity_input;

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

            $message = "Event details have been updated successfully.";
            $message_type = "success";

            // Refresh event information
            $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $event = $stmt->get_result()->fetch_assoc();
            $stmt->close();

        } else {

            $message = "Unable to update the event. Please try again.";
            $message_type = "error";
        }

        $update->close();
    }

    // Preserve entered values when validation fails
    if ($message_type === "error") {
        $event["title"] = $title;
        $event["description"] = $description;
        $event["venue"] = $venue;
        $event["event_date"] = $event_date;
        $event["start_time"] = $start_time;
        $event["end_time"] = $end_time;
        $event["capacity"] = $capacity_input;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Event | CEAMS Administration</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #f3f5f9;
            color: #263247;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */

        .sidebar {
            width: 255px;
            background: #10213d;
            color: white;
            padding: 30px 20px;
            flex-shrink: 0;
        }

        .brand {
            font-size: 25px;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }

        .brand span {
            color: #e6b84c;
        }

        .sidebar small {
            color: #aebdd1;
            font-size: 12px;
            display: block;
            margin-bottom: 38px;
        }

        .nav-label {
            color: #8194ae;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1.5px;
            margin: 22px 12px 12px;
        }

        .sidebar a {
            display: block;
            padding: 13px 14px;
            color: #dce5f2;
            text-decoration: none;
            border-radius: 7px;
            margin-bottom: 7px;
            font-size: 13px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #213d65;
            color: white;
        }

        .sidebar a.active {
            border-left: 3px solid #e6b84c;
        }

        /* Main content */

        .main {
            flex: 1;
            min-width: 0;
            padding: 32px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 23px;
            border-bottom: 1px solid #e5e9f0;
            margin-bottom: 30px;
            gap: 15px;
        }

        .breadcrumb {
            font-size: 12px;
            color: #8792a3;
            margin-bottom: 9px;
        }

        .breadcrumb a {
            color: #315b8b;
            text-decoration: none;
        }

        .topbar h1 {
            color: #10213d;
            font-size: 26px;
            font-weight: 700;
        }

        .topbar p {
            color: #7a8799;
            font-size: 13px;
            margin-top: 7px;
        }

        .admin-badge {
            background: #e9eef7;
            color: #173b68;
            border-radius: 30px;
            padding: 11px 17px;
            font-size: 12px;
            font-weight: bold;
        }

        /* Form panel */

        .form-container {
            max-width: 900px;
            margin: 0 auto;
        }

        .form-heading {
            margin-bottom: 22px;
        }

        .form-heading h2 {
            font-size: 19px;
            color: #10213d;
            margin-bottom: 7px;
        }

        .form-heading p {
            color: #7b8798;
            font-size: 13px;
        }

        .form-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(16, 33, 61, 0.05);
            overflow: hidden;
        }

        .card-header {
            padding: 20px 27px;
            border-bottom: 1px solid #edf0f5;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header h3 {
            color: #183252;
            font-size: 15px;
        }

        .event-id {
            font-size: 11px;
            color: #718096;
            background: #f1f4f8;
            padding: 7px 11px;
            border-radius: 20px;
        }

        .form-body {
            padding: 28px;
        }

        .section-title {
            font-size: 12px;
            color: #315b8b;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
            margin-bottom: 28px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        label {
            color: #34445b;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 9px;
        }

        .required {
            color: #d34b4b;
        }

        input,
        textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce2eb;
            border-radius: 7px;
            background: #fff;
            color: #263247;
            font-size: 13px;
            outline: none;
            transition: 0.2s;
        }

        input:focus,
        textarea:focus {
            border-color: #315b8b;
            box-shadow: 0 0 0 3px rgba(49, 91, 139, 0.09);
        }

        textarea {
            min-height: 120px;
            resize: vertical;
            line-height: 1.6;
        }

        .help-text {
            color: #929dad;
            font-size: 11px;
            margin-top: 7px;
        }

        .form-actions {
            border-top: 1px solid #edf0f5;
            padding-top: 23px;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .btn {
            display: inline-block;
            padding: 12px 19px;
            border: none;
            border-radius: 7px;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-primary {
            background: #173b68;
            color: white;
        }

        .btn-primary:hover {
            background: #24558e;
        }

        .btn-secondary {
            background: #edf1f6;
            color: #40516a;
        }

        .btn-secondary:hover {
            background: #dfe6ef;
        }

        .message {
            padding: 15px 18px;
            margin-bottom: 22px;
            border-radius: 7px;
            font-size: 13px;
        }

        .success {
            background: #e7f5ec;
            color: #187344;
            border: 1px solid #c9e9d5;
        }

        .error {
            background: #fff0ef;
            color: #b42318;
            border: 1px solid #f4d0cd;
        }

        footer {
            text-align: center;
            color: #98a2b1;
            font-size: 11px;
            margin-top: 35px;
            padding-bottom: 15px;
        }

        @media(max-width: 850px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 20px;
            }

            .sidebar small {
                margin-bottom: 15px;
            }

            .nav-label {
                display: none;
            }

            .main {
                padding: 25px 18px;
            }
        }

        @media(max-width: 550px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 17px;
            }

            .full-width {
                grid-column: auto;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .form-body {
                padding: 20px;
            }

            .card-header {
                padding: 17px 20px;
            }

            .form-actions {
                flex-direction: column-reverse;
            }

            .form-actions .btn {
                text-align: center;
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">CEAMS<span>.</span></div>
        <small>Campus Event Administration</small>

        <div class="nav-label">MAIN MENU</div>

        <a href="dashboard.php">Dashboard</a>
        <a href="create_event.php">Create Event</a>
        <a href="manage_events.php" class="active">Manage Events</a>

        <div class="nav-label">MANAGEMENT</div>

        <a href="students.php">Students</a>
        <a href="view_registrations.php">Registrations</a>
        <a href="attendance.php">Attendance</a>
        <a href="reports.php">Reports</a>

        <div class="nav-label">ACCOUNT</div>

        <a href="logout.php">Logout</a>

    </aside>

    <main class="main">

        <header class="topbar">

            <div>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a>
                    /
                    <a href="manage_events.php">Manage Events</a>
                    / Edit Event
                </div>

                <h1>Edit Event</h1>

                <p>Update event information and scheduling details.</p>
            </div>

            <div class="admin-badge">
                ADMINISTRATOR
            </div>

        </header>

        <div class="form-container">

            <div class="form-heading">
                <h2>Event Information</h2>
                <p>Modify the information below and save your changes.</p>
            </div>

            <?php if ($message !== ""): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="form-card">

                <div class="card-header">
                    <h3>Event Details</h3>

                    <span class="event-id">
                        EVENT #<?php echo (int)$event["id"]; ?>
                    </span>
                </div>

                <div class="form-body">

                    <form method="POST">

                        <div class="section-title">
                            General Information
                        </div>

                        <div class="form-grid">

                            <div class="form-group full-width">
                                <label>
                                    Event Title <span class="required">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="title"
                                    value="<?php echo htmlspecialchars($event["title"]); ?>"
                                    placeholder="Enter event title"
                                    required>
                            </div>

                            <div class="form-group full-width">
                                <label>Event Description</label>

                                <textarea
                                    name="description"
                                    placeholder="Describe the event and its purpose"><?php echo htmlspecialchars($event["description"] ?? ""); ?></textarea>

                                <span class="help-text">
                                    Provide a short description for students.
                                </span>
                            </div>

                            <div class="form-group full-width">
                                <label>
                                    Venue <span class="required">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="venue"
                                    value="<?php echo htmlspecialchars($event["venue"]); ?>"
                                    placeholder="Enter event venue"
                                    required>
                            </div>

                        </div>

                        <div class="section-title">
                            Schedule and Capacity
                        </div>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>
                                    Event Date <span class="required">*</span>
                                </label>

                                <input
                                    type="date"
                                    name="event_date"
                                    value="<?php echo htmlspecialchars($event["event_date"]); ?>"
                                    required>
                            </div>

                            <div class="form-group">
                                <label>
                                    Maximum Capacity <span class="required">*</span>
                                </label>

                                <input
                                    type="number"
                                    name="capacity"
                                    min="1"
                                    value="<?php echo htmlspecialchars((string)$event["capacity"]); ?>"
                                    required>

                                <span class="help-text">
                                    Maximum number of students who can register.
                                </span>
                            </div>

                            <div class="form-group">
                                <label>
                                    Start Time <span class="required">*</span>
                                </label>

                                <input
                                    type="time"
                                    name="start_time"
                                    value="<?php echo htmlspecialchars($event["start_time"]); ?>"
                                    required>
                            </div>

                            <div class="form-group">
                                <label>
                                    End Time <span class="required">*</span>
                                </label>

                                <input
                                    type="time"
                                    name="end_time"
                                    value="<?php echo htmlspecialchars($event["end_time"]); ?>"
                                    required>
                            </div>

                        </div>

                        <div class="form-actions">

                            <a href="manage_events.php" class="btn btn-secondary">
                                Cancel
                            </a>

                            <button type="submit" class="btn btn-primary">
                                Save Changes
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

        <footer>
            © <?php echo date("Y"); ?>
            University of Skills Training and Entrepreneurial Development.
            All rights reserved.
        </footer>

    </main>

</div>

</body>
</html>
