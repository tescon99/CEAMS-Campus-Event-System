
<?php

require_once "../config/db.php";

echo "<h1>Campus Event System - Automated Tests</h1>";

$passed = 0;
$failed = 0;

function testResult($name, $success) {
    global $passed, $failed;

    if ($success) {
        echo "<p style='color:green;'>PASS: $name</p>";
        $passed++;
    } else {
        echo "<p style='color:red;'>FAIL: $name</p>";
        $failed++;
    }
}

// Test 1: Database connection
testResult("Database connection", !$conn->connect_error);

// Test 2: Required database tables
$tables = ["users", "events", "registrations", "attendance"];

foreach ($tables as $table) {
    $safeTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '$safeTable'");

    testResult("Table exists: $table", $result && $result->num_rows > 0);
}

// Test 3: Registration columns
$registrationColumns = ["student_id", "event_id", "qr_token"];

foreach ($registrationColumns as $column) {
    $result = $conn->query("SHOW COLUMNS FROM registrations LIKE '$column'");

    testResult("Registration column: $column",
        $result && $result->num_rows > 0);
}

// Test 4: Attendance columns
$attendanceColumns = ["registration_id", "checkin_time", "method"];

foreach ($attendanceColumns as $column) {
    $result = $conn->query("SHOW COLUMNS FROM attendance LIKE '$column'");

    testResult("Attendance column: $column",
        $result && $result->num_rows > 0);
}

echo "<hr>";
echo "<h2>Test Summary</h2>";
echo "<p>Passed: $passed</p>";
echo "<p>Failed: $failed</p>";

$conn->close();

?>
