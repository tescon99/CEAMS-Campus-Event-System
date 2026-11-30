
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
            $messageType = "error";

        } else {

            $registration = $result->fetch_assoc();
            $registrationId = (int)$registration['id'];

            if ($registration['event_date'] !== date('Y-m-d')) {

                $message = "Attendance can only be recorded on the event date.";
                $messageType = "error";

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
                    $messageType = "error";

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

                        $message = "Could not save attendance. Please try again.";
                        $messageType = "error";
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
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Attendance Verification | CEAMS</title>

    <script src="https://unpkg.com/html5-qrcode"></script>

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

        /* SIDEBAR */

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

        /* MAIN */

        .main {
            flex: 1;
            min-width: 0;
            padding: 32px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding-bottom: 23px;
            border-bottom: 1px solid #e5e9f0;
            margin-bottom: 30px;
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

        /* CONTENT */

        .content {
            max-width: 1050px;
            margin: auto;
        }

        .intro {
            margin-bottom: 22px;
        }

        .intro h2 {
            color: #10213d;
            font-size: 19px;
            margin-bottom: 7px;
        }

        .intro p {
            color: #7b8798;
            font-size: 13px;
            line-height: 1.6;
        }

        .scanner-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 22px;
            align-items: start;
        }

        .card {
            background: white;
            border-radius: 12px;
            border: 1px solid #edf0f5;
            box-shadow: 0 4px 20px rgba(16, 33, 61, 0.04);
            overflow: hidden;
        }

        .card-header {
            padding: 20px 23px;
            border-bottom: 1px solid #edf0f5;
        }

        .card-header h3 {
            color: #173252;
            font-size: 15px;
            margin-bottom: 6px;
        }

        .card-header p {
            color: #8994a5;
            font-size: 12px;
        }

        .card-body {
            padding: 23px;
        }

        /* SCANNER */

        .scanner-frame {
            background: #f5f7fb;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 15px;
            min-height: 310px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #reader {
            width: 100%;
            max-width: 420px;
        }

        #reader video {
            border-radius: 8px;
        }

        #reader__dashboard_section_csr button {
            background: #173b68 !important;
            color: white !important;
            border: none !important;
            padding: 9px 13px !important;
            border-radius: 6px !important;
            cursor: pointer;
        }

        .scanner-controls {
            display: flex;
            gap: 10px;
            margin-top: 18px;
        }

        .btn {
            display: inline-block;
            padding: 12px 17px;
            border: none;
            border-radius: 7px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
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

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .scanner-status {
            margin-top: 17px;
            display: flex;
            align-items: center;
            gap: 9px;
            color: #7b8798;
            font-size: 12px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #9ca3af;
        }

        .status-dot.active {
            background: #16a36a;
        }

        /* MANUAL VERIFICATION */

        .instruction {
            background: #f2f6fc;
            border-left: 3px solid #315b8b;
            padding: 13px;
            border-radius: 5px;
            color: #526075;
            font-size: 12px;
            line-height: 1.6;
            margin-bottom: 22px;
        }

        label {
            display: block;
            color: #34445b;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 9px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #dce2eb;
            border-radius: 7px;
            outline: none;
            color: #263247;
            font-size: 13px;
        }

        input:focus {
            border-color: #315b8b;
            box-shadow: 0 0 0 3px rgba(49, 91, 139, 0.08);
        }

        .verify-button {
            width: 100%;
            margin-top: 15px;
        }

        .divider {
            border: none;
            border-top: 1px solid #edf0f5;
            margin: 24px 0;
        }

        .message {
            padding: 16px 18px;
            margin-bottom: 22px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.5;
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

        .info-list {
            margin-top: 22px;
        }

        .info-list h4 {
            color: #173252;
            font-size: 13px;
            margin-bottom: 13px;
        }

        .info-list p {
            color: #7b8798;
            font-size: 12px;
            line-height: 1.8;
            margin-bottom: 8px;
        }

        .info-list strong {
            color: #40516a;
        }

        footer {
            text-align: center;
            color: #98a2b1;
            font-size: 11px;
            margin-top: 35px;
            padding-bottom: 15px;
        }

        @media(max-width: 950px) {
            .scanner-grid {
                grid-template-columns: 1fr;
            }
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
            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar h1 {
                font-size: 23px;
            }

            .scanner-controls {
                flex-direction: column;
            }

            .scanner-controls .btn {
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
        <a href="manage_events.php">Manage Events</a>

        <div class="nav-label">MANAGEMENT</div>

        <a href="students.php">Students</a>
        <a href="view_registrations.php">Registrations</a>
        <a href="attendance.php" class="active">Attendance</a>
        <a href="reports.php">Reports</a>

        <div class="nav-label">ACCOUNT</div>

        <a href="logout.php">Logout</a>

    </aside>

    <main class="main">

        <header class="topbar">

            <div>

                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Attendance Verification
                </div>

                <h1>Attendance Verification</h1>

                <p>Verify student participation using secure QR registration codes.</p>

            </div>

            <div class="admin-badge">
                ADMINISTRATOR
            </div>

        </header>

        <div class="content">

            <div class="intro">

                <h2>QR Attendance Console</h2>

                <p>
                    Scan a student's registration QR code or enter the token
                    manually to verify and record attendance.
                </p>

            </div>

            <?php if ($message !== ""): ?>

                <div class="message <?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php endif; ?>

            <div class="scanner-grid">

                <!-- CAMERA SCANNER -->

                <section class="card">

                    <div class="card-header">

                        <h3>Live QR Code Scanner</h3>

                        <p>
                            Use your device camera to scan a student's QR code.
                        </p>

                    </div>

                    <div class="card-body">

                        <div class="scanner-frame">

                            <div id="reader"></div>

                        </div>

                        <div class="scanner-controls">

                            <button
                                type="button"
                                id="startButton"
                                class="btn btn-primary"
                                onclick="startScanner()">
                                Start Camera Scanner
                            </button>

                            <button
                                type="button"
                                id="stopButton"
                                class="btn btn-secondary"
                                onclick="stopScanner()"
                                disabled>
                                Stop Scanner
                            </button>

                        </div>

                        <div class="scanner-status">

                            <span id="statusDot" class="status-dot"></span>

                            <span id="scannerStatus">
                                Camera scanner is currently inactive.
                            </span>

                        </div>

                    </div>

                </section>

                <!-- MANUAL VERIFICATION -->

                <section class="card">

                    <div class="card-header">

                        <h3>Manual Verification</h3>

                        <p>
                            Enter the QR registration token directly.
                        </p>

                    </div>

                    <div class="card-body">

                        <div class="instruction">
                            If the camera cannot scan the student's QR code,
                            you can manually enter the token below.
                        </div>

                        <form method="POST" id="attendanceForm">

                            <label for="qr_token">
                                Student QR Registration Token
                            </label>

                            <input
                                type="text"
                                name="qr_token"
                                id="qr_token"
                                placeholder="Enter or scan QR token"
                                autocomplete="off"
                                required>

                            <button
                                type="submit"
                                class="btn btn-primary verify-button">
                                Verify and Record Attendance
                            </button>

                        </form>

                        <hr class="divider">

                        <div class="info-list">

                            <h4>Attendance Verification Rules</h4>

                            <p>
                                <strong>01.</strong>
                                Only valid student registration QR codes are accepted.
                            </p>

                            <p>
                                <strong>02.</strong>
                                Attendance can only be recorded on the event date.
                            </p>

                            <p>
                                <strong>03.</strong>
                                Duplicate attendance records are rejected.
                            </p>

                            <p>
                                <strong>04.</strong>
                                Successful check-ins are saved in the attendance database.
                            </p>

                        </div>

                    </div>

                </section>

            </div>

        </div>

        <footer>
            © <?php echo date("Y"); ?>
            University of Skills Training and Entrepreneurial Development.
            All rights reserved.
        </footer>

    </main>

</div>

<script>

let scanner = null;
let scannerRunning = false;
let scanSubmitted = false;

const startButton = document.getElementById("startButton");
const stopButton = document.getElementById("stopButton");
const scannerStatus = document.getElementById("scannerStatus");
const statusDot = document.getElementById("statusDot");
const tokenInput = document.getElementById("qr_token");
const attendanceForm = document.getElementById("attendanceForm");

function updateScannerStatus(message, active = false) {

    scannerStatus.textContent = message;

    statusDot.classList.toggle("active", active);
}

function startScanner() {

    if (typeof Html5Qrcode === "undefined") {

        updateScannerStatus("Scanner library could not load. Check your internet connection.");

        alert("QR scanner library could not load. Please check your internet connection.");

        return;
    }

    if (scannerRunning) {
        return;
    }

    scanner = new Html5Qrcode("reader");

    startButton.disabled = true;

    updateScannerStatus("Requesting camera access...");

    scanner.start(
        { facingMode: "environment" },
        {
            fps: 10,
            qrbox: { width: 230, height: 230 }
        },

        function(decodedText) {

            if (scanSubmitted) {
                return;
            }

            scanSubmitted = true;

            tokenInput.value = decodedText;

            updateScannerStatus("QR code detected. Verifying attendance...");

            stopScanner().then(function() {

                attendanceForm.requestSubmit();

            }).catch(function() {

                attendanceForm.requestSubmit();

            });

        },

        function(errorMessage) {
            // Normal scanning attempts may produce decoding errors.
        }

    ).then(function() {

        scannerRunning = true;

        startButton.disabled = true;
        stopButton.disabled = false;

        updateScannerStatus("Camera active. Position the QR code inside the scanner.", true);

    }).catch(function(error) {

        scanner = null;

        startButton.disabled = false;
        stopButton.disabled = true;

        updateScannerStatus("Camera could not start. Check browser camera permissions.");

        alert("Camera error: " + error);

    });
}

function stopScanner() {

    if (!scanner || !scannerRunning) {

        scanner = null;
        scannerRunning = false;

        startButton.disabled = false;
        stopButton.disabled = true;

        return Promise.resolve();
    }

    return scanner.stop().then(function() {

        scannerRunning = false;

        return scanner.clear();

    }).then(function() {

        scanner = null;

        startButton.disabled = false;
        stopButton.disabled = true;

        updateScannerStatus("Camera scanner has been stopped.");

    }).catch(function(error) {

        console.error("Scanner stop error:", error);

        scanner = null;
        scannerRunning = false;

        startButton.disabled = false;
        stopButton.disabled = true;

        updateScannerStatus("Scanner stopped.");

    });
}

</script>

</body>
</html>
