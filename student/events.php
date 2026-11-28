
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
            // Lock the event while checking availability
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

            // Check duplicate registration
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

            // Check event capacity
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

            // Generate unique QR token
            $token = bin2hex(random_bytes(16));

            // Save registration
            $stmt = $conn->prepare(
                "INSERT INTO registrations
                 (student_id, event_id, qr_token)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "iis",
                $student_id,
                $event_id,
                $token
            );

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

// Load upcoming events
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
    <title>Campus Events - CEAMS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="dashboard">

    <h1>Available Campus Events</h1>

    <h2>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </h2>

    <?php if ($message !== ""): ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <?php if ($events->num_rows > 0): ?>

        <?php while ($event = $events->fetch_assoc()): ?>

            <div class="dashboard-card">

                <h3>
                    <?php echo htmlspecialchars($event["title"]); ?>
                </h3>

                <p>
                    <?php echo htmlspecialchars($event["description"]); ?>
                </p>

                <p>
                    Venue:
                    <?php echo htmlspecialchars($event["venue"]); ?>
                </p>

                <p>
                    Date:
                    <?php echo htmlspecialchars($event["event_date"]); ?>
                </p>

                <p>
                    Start:
                    <?php echo htmlspecialchars($event["start_time"]); ?>
                </p>

                <p>
                    Available places:
                    <?php
                    echo max(
                        0,
                        (int)$event["capacity"] -
                        (int)$event["registered"]
                    );
                    ?>
                </p>

                <?php if ($event["joined"] > 0): ?>

                    <p><strong>You are registered!</strong></p>

                <?php elseif ($event["registered"] >= $event["capacity"]): ?>

                    <p>Event fully booked.</p>

                <?php else: ?>

                    <form method="POST">
                        <input
                            type="hidden"
                            name="event_id"
                            value="<?php echo (int)$event["id"]; ?>"
                        >

                        <button type="submit">
                            Register for Event
                        </button>
                    </form>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No upcoming events available.</p>

    <?php endif; ?>

    <p>
        <a href="my_registrations.php">My Registrations / QR Codes</a>
    </p>

    <p>
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

</div>

</body>
</html>
