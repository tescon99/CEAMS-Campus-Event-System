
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
    "SELECT r.id, r.qr_token, r.registered_at,
            e.title, e.venue, e.event_date,
            e.start_time, e.end_time
     FROM registrations r
     JOIN events e ON r.event_id = e.id
     WHERE r.student_id = ?
     ORDER BY e.event_date DESC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$registrations = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Registrations | CEAMS</title>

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

.events-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
    gap: 22px;
}

.event-card {
    background: white;
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 4px 14px rgba(20, 40, 70, 0.04);
}

.event-card h3 {
    color: #102b50;
    font-size: 19px;
    margin-bottom: 17px;
}

.event-detail {
    font-size: 13px;
    color: #68778b;
    margin-bottom: 12px;
    line-height: 1.5;
}

.event-detail strong {
    color: #243247;
}

.confirmed {
    display: inline-block;
    padding: 8px 12px;
    border-radius: 6px;
    background: #e8f7ee;
    color: #17683b;
    font-size: 12px;
    font-weight: bold;
    margin: 7px 0 18px;
}

.qr-section {
    border-top: 1px solid #edf0f5;
    padding-top: 20px;
    text-align: center;
}

.qr-section h4 {
    color: #102b50;
    margin-bottom: 14px;
    font-size: 16px;
}

.qr-image {
    display: block;
    width: 220px;
    max-width: 100%;
    height: auto;
    margin: 0 auto 14px;
    border: 8px solid white;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
}

.qr-note {
    color: #718096;
    font-size: 12px;
    line-height: 1.6;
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
        <a href="my_registrations.php" class="active">My Registrations</a>
        <a href="my_attendance.php">My Attendance</a>
        <a href="../logout.php">Logout</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>My Registrations</h1>
                <p>View your registered events and attendance QR codes.</p>
            </div>

            <div class="user-label">
                <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
            </div>
        </div>

        <section class="welcome-panel">
            <h2>Your Event Passes</h2>
            <p>
                Your registration QR code is your digital event pass.
                Present it to the event administrator when you arrive
                so your attendance can be recorded.
            </p>
        </section>

        <h2 class="section-heading">Registered Events</h2>

        <?php if ($registrations->num_rows > 0): ?>

            <div class="events-grid">

                <?php while ($event = $registrations->fetch_assoc()): ?>

                    <div class="event-card">

                        <h3>
                            <?php echo htmlspecialchars($event["title"]); ?>
                        </h3>

                        <p class="event-detail">
                            <strong>Venue:</strong>
                            <?php echo htmlspecialchars($event["venue"]); ?>
                        </p>

                        <p class="event-detail">
                            <strong>Date:</strong>
                            <?php echo htmlspecialchars($event["event_date"]); ?>
                        </p>

                        <p class="event-detail">
                            <strong>Start time:</strong>
                            <?php echo htmlspecialchars($event["start_time"]); ?>
                        </p>

                        <p class="event-detail">
                            <strong>End time:</strong>
                            <?php echo htmlspecialchars($event["end_time"]); ?>
                        </p>

                        <div class="confirmed">
                            Registration Confirmed
                        </div>

                        <div class="qr-section">

                            <h4>Your Attendance QR Code</h4>

                            <img
                                class="qr-image"
                                src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?php echo urlencode($event["qr_token"]); ?>"
                                alt="Attendance QR Code"
                                width="220"
                                height="220"
                            >

                            <p class="qr-note">
                                Keep this QR code safe and present it
                                to the event administrator when you arrive.
                            </p>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>No Registered Events Yet</h3>
                <p>You have not registered for any campus events.</p>
                <a href="events.php" class="btn">Browse Campus Events</a>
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
