
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$sql = "
    SELECT
        e.id,
        e.title,
        e.event_date,
        e.venue,
        COUNT(DISTINCT r.id) AS total_registered,
        COUNT(DISTINCT a.id) AS total_attended
    FROM events e
    LEFT JOIN registrations r ON e.id = r.event_id
    LEFT JOIN attendance a ON r.id = a.registration_id
    GROUP BY e.id, e.title, e.event_date, e.venue
    ORDER BY e.event_date DESC
";

$result = $conn->query($sql);

$events = [];
$totalEvents = 0;
$totalRegistered = 0;
$totalAttended = 0;
$totalAbsent = 0;

if ($result) {
    while ($row = $result->fetch_assoc()) {

        $row['total_registered'] = (int)$row['total_registered'];
        $row['total_attended'] = (int)$row['total_attended'];

        $row['absent'] = max(
            0,
            $row['total_registered'] - $row['total_attended']
        );

        $row['percentage'] = $row['total_registered'] > 0
            ? round(($row['total_attended'] / $row['total_registered']) * 100)
            : 0;

        $events[] = $row;

        $totalEvents++;
        $totalRegistered += $row['total_registered'];
        $totalAttended += $row['total_attended'];
        $totalAbsent += $row['absent'];
    }
}

$overallPercentage = $totalRegistered > 0
    ? round(($totalAttended / $totalRegistered) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Attendance Reports | CEAMS</title>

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

        .content {
            max-width: 1250px;
            margin: auto;
        }

        .section-heading {
            margin-bottom: 20px;
        }

        .section-heading h2 {
            color: #10213d;
            font-size: 19px;
            margin-bottom: 7px;
        }

        .section-heading p {
            color: #8792a3;
            font-size: 13px;
        }

        /* STATISTICS */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 17px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 11px;
            border: 1px solid #edf0f5;
            box-shadow: 0 4px 20px rgba(16, 33, 61, 0.04);
        }

        .stat-label {
            color: #8792a3;
            font-size: 12px;
            margin-bottom: 13px;
        }

        .stat-number {
            color: #10213d;
            font-size: 29px;
            font-weight: bold;
        }

        .stat-note {
            color: #9aa4b2;
            font-size: 11px;
            margin-top: 9px;
        }

        .attendance-highlight {
            border-top: 3px solid #1b9661;
        }

        .absence-highlight {
            border-top: 3px solid #d97757;
        }

        .event-highlight {
            border-top: 3px solid #d4a638;
        }

        /* OVERALL ATTENDANCE */

        .overview-card {
            background: white;
            border: 1px solid #edf0f5;
            border-radius: 11px;
            padding: 23px;
            margin-bottom: 27px;
            box-shadow: 0 4px 20px rgba(16, 33, 61, 0.04);
        }

        .overview-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .overview-top h3 {
            font-size: 15px;
            color: #173252;
        }

        .percentage {
            color: #188354;
            font-weight: bold;
            font-size: 20px;
        }

        .progress-track {
            width: 100%;
            height: 11px;
            background: #edf1f5;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #239968;
            border-radius: 20px;
        }

        .overview-description {
            color: #8792a3;
            font-size: 12px;
            margin-top: 12px;
        }

        /* REPORT TABLE */

        .report-card {
            background: white;
            border-radius: 11px;
            border: 1px solid #edf0f5;
            box-shadow: 0 4px 20px rgba(16, 33, 61, 0.04);
            overflow: hidden;
        }

        .report-header {
            padding: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            border-bottom: 1px solid #edf0f5;
        }

        .report-header h3 {
            color: #173252;
            font-size: 15px;
        }

        .report-header p {
            color: #8792a3;
            font-size: 12px;
            margin-top: 6px;
        }

        .search-box {
            padding: 11px 13px;
            width: 240px;
            max-width: 100%;
            border: 1px solid #dce2eb;
            border-radius: 7px;
            font-size: 12px;
            outline: none;
        }

        .search-box:focus {
            border-color: #315b8b;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #f7f9fc;
            color: #728096;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 16px;
            text-align: left;
            white-space: nowrap;
        }

        td {
            padding: 17px 16px;
            border-top: 1px solid #edf0f5;
            color: #46546a;
            font-size: 12px;
        }

        tr:hover td {
            background: #fafbfd;
        }

        .event-name {
            color: #173252;
            font-weight: bold;
        }

        .date-text {
            white-space: nowrap;
        }

        .number {
            font-weight: bold;
            color: #263247;
        }

        .attended {
            color: #188354;
            font-weight: bold;
        }

        .absent {
            color: #c45b49;
            font-weight: bold;
        }

        .rate {
            display: inline-block;
            padding: 6px 9px;
            background: #e8f5ed;
            color: #187344;
            border-radius: 20px;
            font-weight: bold;
            font-size: 11px;
        }

        .rate.low {
            background: #fff0ed;
            color: #b64e3d;
        }

        .empty {
            text-align: center;
            padding: 45px 20px;
            color: #8792a3;
            font-size: 13px;
        }

        .no-results {
            display: none;
        }

        footer {
            text-align: center;
            color: #98a2b1;
            font-size: 11px;
            margin-top: 35px;
            padding-bottom: 15px;
        }

        @media(max-width: 1100px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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

        @media(max-width: 500px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar h1 {
                font-size: 23px;
            }

            .search-box {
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
        <a href="attendance.php">Attendance</a>
        <a href="reports.php" class="active">Reports</a>

        <div class="nav-label">ACCOUNT</div>

        <a href="logout.php">Logout</a>

    </aside>

    <main class="main">

        <header class="topbar">

            <div>

                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Attendance Reports
                </div>

                <h1>Attendance Reports</h1>

                <p>Monitor event participation and student attendance performance.</p>

            </div>

            <div class="admin-badge">
                ADMINISTRATOR
            </div>

        </header>

        <div class="content">

            <div class="section-heading">

                <h2>Attendance Overview</h2>

                <p>
                    Summary of event registrations, attendance and absences.
                </p>

            </div>

            <!-- STATISTICS -->

            <div class="stats-grid">

                <div class="stat-card event-highlight">

                    <div class="stat-label">Total Events</div>

                    <div class="stat-number">
                        <?php echo $totalEvents; ?>
                    </div>

                    <div class="stat-note">Events in the system</div>

                </div>

                <div class="stat-card">

                    <div class="stat-label">Total Registrations</div>

                    <div class="stat-number">
                        <?php echo $totalRegistered; ?>
                    </div>

                    <div class="stat-note">Student event registrations</div>

                </div>

                <div class="stat-card attendance-highlight">

                    <div class="stat-label">Total Attended</div>

                    <div class="stat-number">
                        <?php echo $totalAttended; ?>
                    </div>

                    <div class="stat-note">Successful check-ins</div>

                </div>

                <div class="stat-card absence-highlight">

                    <div class="stat-label">Total Absences</div>

                    <div class="stat-number">
                        <?php echo $totalAbsent; ?>
                    </div>

                    <div class="stat-note">Registered students not checked in</div>

                </div>

            </div>

            <!-- OVERALL ATTENDANCE -->

            <div class="overview-card">

                <div class="overview-top">

                    <h3>Overall Attendance Rate</h3>

                    <div class="percentage">
                        <?php echo $overallPercentage; ?>%
                    </div>

                </div>

                <div class="progress-track">

                    <div
                        class="progress-fill"
                        style="width: <?php echo $overallPercentage; ?>%;">
                    </div>

                </div>

                <div class="overview-description">

                    <?php echo $totalAttended; ?>
                    students attended out of
                    <?php echo $totalRegistered; ?>
                    registrations.

                </div>

            </div>

            <!-- EVENT REPORT TABLE -->

            <section class="report-card">

                <div class="report-header">

                    <div>

                        <h3>Event Attendance Records</h3>

                        <p>Detailed registration and attendance report for each event.</p>

                    </div>

                    <input
                        type="text"
                        id="searchInput"
                        class="search-box"
                        placeholder="Search event or venue...">

                </div>

                <div class="table-wrapper">

                    <table id="reportTable">

                        <thead>

                            <tr>
                                <th>Event</th>
                                <th>Date</th>
                                <th>Venue</th>
                                <th>Registered</th>
                                <th>Attended</th>
                                <th>Absent</th>
                                <th>Attendance Rate</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (count($events) > 0): ?>

                                <?php foreach ($events as $row): ?>

                                    <tr>

                                        <td class="event-name">
                                            <?php echo htmlspecialchars($row['title']); ?>
                                        </td>

                                        <td class="date-text">
                                            <?php echo htmlspecialchars($row['event_date']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row['venue']); ?>
                                        </td>

                                        <td class="number">
                                            <?php echo $row['total_registered']; ?>
                                        </td>

                                        <td class="attended">
                                            <?php echo $row['total_attended']; ?>
                                        </td>

                                        <td class="absent">
                                            <?php echo $row['absent']; ?>
                                        </td>

                                        <td>

                                            <span class="rate <?php echo ($row['percentage'] < 50) ? 'low' : ''; ?>">

                                                <?php echo $row['percentage']; ?>%

                                            </span>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="empty">
                                        No event attendance records are available yet.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            <tr id="noResults" class="no-results">
                                <td colspan="7" class="empty">
                                    No matching event was found.
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

        <footer>
            © <?php echo date("Y"); ?>
            University of Skills Training and Entrepreneurial Development.
            All rights reserved.
        </footer>

    </main>

</div>

<script>

const searchInput = document.getElementById("searchInput");
const tableRows = document.querySelectorAll("#reportTable tbody tr:not(#noResults)");
const noResults = document.getElementById("noResults");

searchInput.addEventListener("input", function() {

    const searchValue = this.value.toLowerCase().trim();

    let visibleCount = 0;

    tableRows.forEach(function(row) {

        const text = row.textContent.toLowerCase();

        if (text.includes(searchValue)) {

            row.style.display = "";
            visibleCount++;

        } else {

            row.style.display = "none";

        }

    });

    noResults.style.display = visibleCount === 0 ? "table-row" : "none";

});

</script>

</body>
</html>
