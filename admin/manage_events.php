
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "success";

// Delete event
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {

    $delete_id = (int) $_POST["delete_id"];

    $conn->begin_transaction();

    try {
        // Delete attendance records linked to the event
        $stmt = $conn->prepare(
            "DELETE a FROM attendance a
             JOIN registrations r ON a.registration_id = r.id
             WHERE r.event_id = ?"
        );
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();

        // Delete registrations
        $stmt = $conn->prepare(
            "DELETE FROM registrations WHERE event_id = ?"
        );
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();

        // Delete event
        $stmt = $conn->prepare(
            "DELETE FROM events WHERE id = ?"
        );
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();

        $message = "Event deleted successfully.";

    } catch (Exception $e) {

        $conn->rollback();

        $message = "Unable to delete event. Please try again.";
        $message_type = "error";
    }
}

// Get all events
$result = $conn->query(
    "SELECT * FROM events ORDER BY event_date DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Events - CEAMS</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6fa;
            color: #263247;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #10213d;
            color: white;
            padding: 30px 20px;
            flex-shrink: 0;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .brand span {
            color: #e6b84c;
        }

        .sidebar small {
            color: #b9c5d8;
            display: block;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #dce5f2;
            text-decoration: none;
            padding: 13px 15px;
            border-radius: 7px;
            margin-bottom: 9px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #203b62;
            color: white;
        }

        .main {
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
            color: #10213d;
            font-size: 27px;
            margin-bottom: 7px;
        }

        .topbar p {
            color: #718096;
            font-size: 14px;
        }

        .admin-label {
            background: #e8eef8;
            color: #17345b;
            padding: 11px 16px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: bold;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .toolbar h2 {
            color: #10213d;
            font-size: 19px;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 7px;
            padding: 11px 16px;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #173b68;
            color: white;
        }

        .btn-primary:hover {
            background: #24558e;
        }

        .btn-edit {
            background: #e8effa;
            color: #174477;
        }

        .btn-delete {
            background: #fdeaea;
            color: #b42318;
        }

        .btn-edit:hover {
            background: #d6e4f7;
        }

        .btn-delete:hover {
            background: #fbd5d5;
        }

        .message {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #e6f6ed;
            color: #187344;
        }

        .error {
            background: #fdeaea;
            color: #b42318;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #f5f7fb;
            color: #52627a;
            font-size: 12px;
            text-align: left;
            padding: 15px 12px;
            text-transform: uppercase;
        }

        td {
            padding: 16px 12px;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
            color: #46546a;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .event-title {
            color: #10213d;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .upcoming {
            background: #e6f6ed;
            color: #187344;
        }

        .past {
            background: #edf0f5;
            color: #657184;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .actions form {
            display: inline;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #718096;
        }

        footer {
            text-align: center;
            color: #8a95a6;
            font-size: 12px;
            margin-top: 35px;
        }

        @media(max-width: 800px) {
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

            .main {
                padding: 22px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media(max-width: 480px) {
            .toolbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">CEAMS<span>.</span></div>
        <small>Administrator Panel</small>

        <a href="dashboard.php">Dashboard</a>
        <a href="create_event.php">Create Event</a>
        <a href="manage_events.php" class="active">Manage Events</a>
        <a href="students.php">Students</a>
        <a href="view_registrations.php">Registrations</a>
        <a href="attendance.php">Attendance</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">
            <div>
                <h1>Manage Campus Events</h1>
                <p>View, edit and manage all campus events.</p>
            </div>

            <div class="admin-label">
                Administrator
            </div>
        </div>

        <?php if ($message !== ""): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="toolbar">
            <h2>All Events</h2>

            <a href="create_event.php" class="btn btn-primary">
                + Create New Event
            </a>
        </div>

        <div class="table-card">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Event Title</th>
                        <th>Venue</th>
                        <th>Date</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Capacity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($event = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo (int) $event["id"]; ?>
                            </td>

                            <td class="event-title">
                                <?php echo htmlspecialchars($event["title"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($event["venue"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($event["event_date"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($event["start_time"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($event["end_time"]); ?>
                            </td>

                            <td>
                                <?php echo (int) $event["capacity"]; ?>
                            </td>

                            <td>
                                <?php if ($event["event_date"] >= date("Y-m-d")): ?>
                                    <span class="status upcoming">Upcoming</span>
                                <?php else: ?>
                                    <span class="status past">Past Event</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="actions">

                                    <a
                                        href="edit_event.php?id=<?php echo (int) $event["id"]; ?>"
                                        class="btn btn-edit">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this event and its registrations and attendance records?');">

                                        <input
                                            type="hidden"
                                            name="delete_id"
                                            value="<?php echo (int) $event["id"]; ?>">

                                        <button type="submit"
                                                class="btn btn-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            No events found. Create your first campus event.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

        <footer>
            © <?php echo date("Y"); ?> University of Skills Training and Entrepreneurial Development.
            CEAMS Administrator Portal.
        </footer>

    </main>

</div>

</body>
</html>
