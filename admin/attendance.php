
<?php
session_start();
date_default_timezone_set('Africa/Accra');

require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = trim($_POST['qr_token'] ?? '');

    if ($token === '') {
        $message = "Please scan or enter a QR code.";
        $messageType = "error";
    } else {

        $stmt = $conn->prepare("
            SELECT r.id, e.title, e.event_date
            FROM registrations r
            JOIN events e ON r.event_id = e.id
            WHERE r.qr_token = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $message = "Invalid QR code. Registration not found.";
        } else {

            $registration = $result->fetch_assoc();
            $registrationId = $registration['id'];

            if ($registration['event_date'] !== date('Y-m-d')) {

                $message = "Attendance can only be recorded on the event date.";

            } else {

                $check = $conn->prepare("
                    SELECT id FROM attendance
                    WHERE registration_id = ?
                ");

                $check->bind_param("i", $registrationId);
                $check->execute();
                $existing = $check->get_result();

                if ($existing->num_rows > 0) {

                    $message = "Attendance has already been recorded.";

                } else {

                    $insert = $conn->prepare("
                        INSERT INTO attendance
                        (registration_id, method)
                        VALUES (?, 'QR Code')
                    ");

                    $insert->bind_param("i", $registrationId);

                    if ($insert->execute()) {
                        $message = "Attendance recorded successfully for "
                                 . $registration['title'] . "!";
                        $messageType = "success";
                    } else {
                        $message = "Could not save attendance: " . $insert->error;
                    }

                    $insert->close();
                }

                $check->close();
            }
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>QR Attendance Verification</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="https://unpkg.com/html5-qrcode"></script>
</head>

<body>

<div class="container">

    <h1>QR Attendance Verification</h1>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

    <?php if ($message !== "") { ?>
        <p style="padding:12px; background:#eef3ff;">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <h3>Scan Student QR Code</h3>

    <div id="reader" style="width:300px; max-width:100%;"></div>

    <p>
        <button type="button" onclick="startScanner()">
            Start QR Scanner
        </button>
    </p>

    <hr>

    <h3>Or Enter QR Token Manually</h3>

    <form method="POST" action="">
        <input
            type="text"
            name="qr_token"
            id="qr_token"
            placeholder="Enter QR token"
            required
        >

        <button type="submit">Verify Attendance</button>
    </form>

</div>

<script>
let scanner = null;

function startScanner() {

    if (typeof Html5Qrcode === "undefined") {
        alert("Scanner library could not load. Check your internet connection.");
        return;
    }

    if (scanner !== null) {
        return;
    }

    scanner = new Html5Qrcode("reader");

    scanner.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: 250 },

        function(decodedText) {

            document.getElementById("qr_token").value = decodedText;

            scanner.stop().then(function() {
                scanner = null;
                document.querySelector("form").submit();
            });
        },

        function(errorMessage) {}
    ).catch(function(error) {
        scanner = null;
        alert("Camera error: " + error);
    });
}
</script>

</body>
</html>
