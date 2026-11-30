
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
<title>My Attendance | CEAMS</title>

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

.dashboard-layout {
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

.welcome-panel {
    background: linear-gradient(120deg, #102b50, #24517e);
    color: white;
    padding: 28px;
    border-radius: 13px;
    margin-bottom: 28px;
}

.welcome-panel h2 {
    font-size: 23px;
    margin-bottom: 9px;
}

.welcome-panel p {
    color: #dce7f5;
    line-height: 1.6;
    font-size: 14px;
}

.section-heading {
    color: #102b50;
    font-size: 20px;
    margin-bottom: 20px;
}

.table-container {
    background: white;
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    overflow-x: auto;
    box-shadow: 0 4px 14px rgba(20, 40, 70, 0.04);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th {
    background: #102b50;
    color: white;
    text-align: left;
    padding: 16px;
    font-size: 13px;
}

td {
    padding: 16px;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
    color: #536174;
}

tbody tr:hover {
    background: #f7f9fc;
}

.attendance-badge {
    display: inline-block;
    padding: 7px 10px;
    background: #e8f7ee;
    color: #17683b;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
}

.empty-state {
    background: white;
    padding: 45px 20px;
    text-align: center;
    border-radius: 12px;
    border: 1px solid #e5eaf1;
}

.empty-state h3 {
    color: #102b50;
    margin-bottom: 10px;
}

.empty-state p {
    color: #718096;
    font-size: 14px;
    margin-bottom: 18px;
}

.btn {
    display: inline-block;
    padding: 12px 18px;
    background: #d6a844;
    color: #102b50;
    font-size: 13px;
    font-weight: bold;
    text-decoration: none;
    border-radius: 7px;
}

.btn:hover {
    background: #c49432;
}

.footer {
    margin-top: 35px;
    text-align: center;
    color: #8793a4;
    font-size: 12px;
}

@media (max-width: 800px) {
    .dashboard-layout {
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
</style>
</head>

<body>

<div class="dashboard-layout">

    <aside class="sidebar">
        <div class="brand">CEAMS</div>
        <div class="brand-subtitle">Campus Event Management</div>

        <a href="dashboard.php">Dashboard</a>
        <a href="events.php">Available Events</a>
        <a href="my_registrations.php">My Registrations</a>
        <a href="my_attendance.php" class="active">My Attendance</a>
        <a href="../logout.php">Logout</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>My Attendance</h1>
                <p>Review your campus event attendance history.</p>
            </div>

            <div class="user-label">
                <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
            </div>
        </div>

        <section class="welcome-panel">
            <h2>Your Attendance History</h2>
            <p>
                This page shows the events you have attended
                and the check-in details recorded by the administrator.
            </p>
        </section>

        <h2 class="section-heading">Attendance Records</h2>

        <?php if ($records->num_rows > 0): ?>

            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Event Date</th>
                            <th>Venue</th>
                            <th>Check-in Time</th>
                            <th>Method</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php while ($record = $records->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?php echo htmlspecialchars($record["title"]); ?>
                                    </strong>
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

                                <td>
                                    <span class="attendance-badge">
                                        Attended
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    </tbody>
                </table>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>No Attendance Records Yet</h3>
                <p>
                    Your attendance records will appear here
                    after you check in at a campus event.
                </p>

                <a href="events.php" class="btn">
                    Browse Campus Events
                </a>
            </div>

        <?php endif; ?>

        <div class="footer">
            University of Skills Training and Entrepreneurial Development (USTED)
            <br>
            CEAMS - Campus Event and Attendance Management System
        </div>

    </main>

</div>

</body>
</html>
