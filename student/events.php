
<?php
session_start();
require_once "../config/db.php";

date_default_timezone_set("Africa/Accra");

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "student") {
    header("Location: ../login.php");
    exit();
}

$student_id = (int) $_SESSION["user_id"];
$message = "";
$message_type = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["event_id"])) {

    $event_id = filter_var(
        $_POST["event_id"],
        FILTER_VALIDATE_INT
    );

    if (!$event_id || $event_id < 1) {
        $message = "Invalid event selected.";
        $message_type = "error";
    } else {
        $conn->begin_transaction();

        try {
            $check = $conn->prepare(
                "SELECT capacity FROM events
                 WHERE id = ? AND event_date >= CURDATE()
                 FOR UPDATE"
            );

            $check->bind_param("i", $event_id);
            $check->execute();
            $event = $check->get_result()->fetch_assoc();
            $check->close();

            if (!$event) {
                throw new Exception(
                    "This event is unavailable or has already passed."
                );
            }

            $check = $conn->prepare(
                "SELECT id FROM registrations
                 WHERE student_id = ? AND event_id = ?"
            );

            $check->bind_param("ii", $student_id, $event_id);
            $check->execute();

            $already_registered =
                $check->get_result()->num_rows > 0;

            $check->close();

            if ($already_registered) {
                throw new Exception(
                    "You have already registered for this event."
                );
            }

            $check = $conn->prepare(
                "SELECT COUNT(*) AS total
                 FROM registrations
                 WHERE event_id = ?"
            );

            $check->bind_param("i", $event_id);
            $check->execute();

            $total = (int) $check->get_result()
                ->fetch_assoc()["total"];

            $check->close();

            if ($total >= (int) $event["capacity"]) {
                throw new Exception(
                    "Sorry, this event is fully booked."
                );
            }

            $token = bin2hex(random_bytes(16));

            $stmt = $conn->prepare(
                "INSERT INTO registrations
                 (student_id, event_id, qr_token)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param("iis", $student_id, $event_id, $token);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            $message = "Registration successful! You can now view your QR code in My Registrations.";
            $message_type = "success";

        } catch (Throwable $e) {
            $conn->rollback();
            $message = $e->getMessage();
            $message_type = "error";
        }
    }
}

$stmt = $conn->prepare(
    "SELECT e.*,
    (SELECT COUNT(*) FROM registrations r
     WHERE r.event_id = e.id) AS registered,

    (SELECT COUNT(*) FROM registrations r
     WHERE r.event_id = e.id
     AND r.student_id = ?) AS joined

    FROM events e
    WHERE e.event_date >= CURDATE()
    ORDER BY e.event_date ASC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$events = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Available Events | CEAMS</title>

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
    padding: 35px;
    min-width: 0;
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

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 12px;
}

.section-heading h2 {
    color: #102b50;
    font-size: 20px;
}

.event-count {
    color: #68778b;
    font-size: 13px;
}

.events-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
}

.event-card {
    background: white;
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    padding: 23px;
    box-shadow: 0 4px 14px rgba(20, 40, 70, 0.04);
    display: flex;
    flex-direction: column;
}

.event-card h3 {
    color: #102b50;
    font-size: 19px;
    margin-bottom: 12px;
}

.event-description {
    color: #68778b;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 20px;
}

.event-details {
    border-top: 1px solid #edf0f5;
    padding-top: 15px;
    margin-top: auto;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
    font-size: 13px;
}

.detail-row span:first-child {
    color: #718096;
}

.detail-row strong {
    color: #243247;
    text-align: right;
}

.availability {
    background: #f0f5fb;
    color: #24517e;
    padding: 10px;
    border-radius: 7px;
    font-size: 13px;
    margin: 8px 0 17px;
}

.btn {
    display: inline-block;
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 7px;
    background: #d6a844;
    color: #102b50;
    font-weight: bold;
    font-size: 14px;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
}

.btn:hover {
    background: #c49432;
}

.btn-secondary {
    background: #e8f1fa;
    color: #24517e;
    cursor: default;
}

.btn-secondary:hover {
    background: #e8f1fa;
}

.status {
    display: inline-block;
    padding: 8px 11px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 14px;
}

.status.registered {
    background: #e8f7ee;
    color: #17683b;
}

.status.full {
    background: #fff0f0;
    color: #a52b2b;
}

.empty-state {
    background: white;
    padding: 45px 20px;
    border-radius: 12px;
    text-align: center;
    border: 1px solid #e5eaf1;
}

.empty-state h3 {
    color: #102b50;
    margin-bottom: 10px;
}

.empty-state p {
    color: #718096;
    font-size: 14px;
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
        align-items: flex-start;
        flex-direction: column;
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
        <a href="events.php" class="active">Available Events</a>
        <a href="my_registrations.php">My Registrations</a>
        <a href="my_attendance.php">My Attendance</a>
        <a href="../logout.php">Logout</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Available Campus Events</h1>
                <p>Discover and register for upcoming campus activities.</p>
            </div>

            <div class="user-label">
                <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
            </div>
        </div>

        <section class="welcome-panel">
            <h2>Explore Campus Events</h2>
            <p>
                Find upcoming seminars, workshops and other campus activities.
                Register for an event to secure your place and receive your QR code.
            </p>
        </section>

        <?php if ($message !== ""): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="section-heading">
            <h2>Upcoming Events</h2>
            <span class="event-count">
                <?php echo $events->num_rows; ?> event(s) available
            </span>
        </div>

        <?php if ($events->num_rows > 0): ?>

            <div class="events-grid">

                <?php while ($event = $events->fetch_assoc()): ?>

                    <?php
                    $available = max(
                        0,
                        (int)$event["capacity"] -
                        (int)$event["registered"]
                    );
                    ?>

                    <div class="event-card">

                        <h3>
                            <?php echo htmlspecialchars($event["title"]); ?>
                        </h3>

                        <p class="event-description">
                            <?php echo htmlspecialchars($event["description"]); ?>
                        </p>

                        <div class="event-details">

                            <div class="detail-row">
                                <span>Venue</span>
                                <strong>
                                    <?php echo htmlspecialchars($event["venue"]); ?>
                                </strong>
                            </div>

                            <div class="detail-row">
                                <span>Date</span>
                                <strong>
                                    <?php echo htmlspecialchars($event["event_date"]); ?>
                                </strong>
                            </div>

                            <div class="detail-row">
                                <span>Start time</span>
                                <strong>
                                    <?php echo htmlspecialchars($event["start_time"]); ?>
                                </strong>
                            </div>

                            <div class="availability">
                                <strong><?php echo $available; ?></strong>
                                place(s) remaining
                            </div>

                            <?php if ($event["joined"] > 0): ?>

                                <div class="status registered">
                                    You are registered
                                </div>

                                <a href="my_registrations.php" class="btn">
                                    View My QR Code
                                </a>

                            <?php elseif ($available <= 0): ?>

                                <div class="status full">
                                    Event fully booked
                                </div>

                                <button class="btn btn-secondary" disabled>
                                    Registration Closed
                                </button>

                            <?php else: ?>

                                <form method="POST">
                                    <input
                                        type="hidden"
                                        name="event_id"
                                        value="<?php echo (int)$event["id"]; ?>"
                                    >

                                    <button type="submit" class="btn">
                                        Register for Event
                                    </button>
                                </form>

                            <?php endif; ?>

                        </div>
                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>No Upcoming Events</h3>
                <p>There are currently no upcoming campus events. Please check again later.</p>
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
