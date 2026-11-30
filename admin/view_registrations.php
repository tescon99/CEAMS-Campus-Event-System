
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$sql = "
    SELECT
        r.id AS registration_id,
        u.full_name,
        u.email,
        e.title,
        e.event_date,
        r.registered_at
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN events e ON r.event_id = e.id
    ORDER BY r.registered_at DESC
";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load registrations. Please check the database query.");
}

$total_registrations = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registration Management | CEAMS</title>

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

        /* Statistics */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 11px;
            border: 1px solid #edf0f5;
            box-shadow: 0 4px 18px rgba(16, 33, 61, 0.04);
        }

        .stat-label {
            color: #7b8798;
            font-size: 12px;
            margin-bottom: 13px;
        }

        .stat-card h2 {
            color: #10213d;
            font-size: 29px;
        }

        .stat-note {
            color: #8792a3;
            font-size: 11px;
            margin-top: 8px;
        }

        /* Registration table */

        .records-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(16, 33, 61, 0.04);
            overflow: hidden;
        }

        .records-header {
            padding: 22px 25px;
            border-bottom: 1px solid #edf0f5;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .records-header h2 {
            color: #10213d;
            font-size: 17px;
            margin-bottom: 6px;
        }

        .records-header p {
            color: #8994a5;
            font-size: 12px;
        }

        .search-box {
            width: 300px;
            max-width: 100%;
            padding: 12px 14px;
            border: 1px solid #dce2eb;
            border-radius: 7px;
            outline: none;
            font-size: 12px;
        }

        .search-box:focus {
            border-color: #315b8b;
            box-shadow: 0 0 0 3px rgba(49, 91, 139, 0.08);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th {
            background: #f6f8fb;
            color: #718096;
            font-size: 11px;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 16px 20px;
        }

        td {
            padding: 17px 20px;
            border-bottom: 1px solid #edf0f5;
            font-size: 12px;
            color: #526075;
        }

        tbody tr:hover {
            background: #fafbfd;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .avatar {
            width: 37px;
            height: 37px;
            border-radius: 50%;
            background: #e9eef7;
            color: #173b68;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 12px;
            flex-shrink: 0;
        }

        .student-name {
            color: #20334d;
            font-weight: bold;
            font-size: 12px;
        }

        .event-name {
            color: #173b68;
            font-weight: bold;
        }

        .registration-id {
            color: #315b8b;
            font-weight: bold;
        }

        .date-text {
            white-space: nowrap;
        }

        .status {
            background: #e7f5ec;
            color: #187344;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #8792a3;
        }

        .records-footer {
            padding: 16px 24px;
            border-top: 1px solid #edf0f5;
            color: #8994a5;
            font-size: 11px;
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

        @media(max-width: 600px) {
            .topbar,
            .records-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .search-box {
                width: 100%;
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
        <small>Campus Event Administration</small>

        <div class="nav-label">MAIN MENU</div>

        <a href="dashboard.php">Dashboard</a>
        <a href="create_event.php">Create Event</a>
        <a href="manage_events.php">Manage Events</a>

        <div class="nav-label">MANAGEMENT</div>

        <a href="students.php">Students</a>
        <a href="view_registrations.php" class="active">Registrations</a>
        <a href="attendance.php">Attendance</a>
        <a href="reports.php">Reports</a>

        <div class="nav-label">ACCOUNT</div>

        <a href="logout.php">Logout</a>

    </aside>

    <main class="main">

        <header class="topbar">

            <div>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Registrations
                </div>

                <h1>Event Registrations</h1>

                <p>Monitor student participation and event registration records.</p>
            </div>

            <div class="admin-badge">
                ADMINISTRATOR
            </div>

        </header>

        <section class="stats-grid">

            <div class="stat-card">

                <div class="stat-label">
                    TOTAL REGISTRATIONS
                </div>

                <h2><?php echo $total_registrations; ?></h2>

                <div class="stat-note">
                    All recorded event registrations
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-label">
                    RECORD TYPE
                </div>

                <h2>Students</h2>

                <div class="stat-note">
                    Student event participation records
                </div>

            </div>

        </section>

        <section class="records-card">

            <div class="records-header">

                <div>
                    <h2>Registration Directory</h2>
                    <p>View student and event registration information.</p>
                </div>

                <input
                    type="search"
                    id="registrationSearch"
                    class="search-box"
                    placeholder="Search student, email or event..."
                    aria-label="Search registrations">

            </div>

            <div class="table-wrapper">

                <table id="registrationsTable">

                    <thead>
                        <tr>
                            <th>Reg. ID</th>
                            <th>Student</th>
                            <th>Email Address</th>
                            <th>Event</th>
                            <th>Event Date</th>
                            <th>Registered On</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($total_registrations > 0): ?>

                        <?php while ($row = $result->fetch_assoc()): ?>

                            <?php
                            $name = trim($row['full_name']);
                            $words = preg_split('/\s+/', $name);
                            $initials = strtoupper(substr($words[0], 0, 1));

                            if (isset($words[1])) {
                                $initials .= strtoupper(substr($words[1], 0, 1));
                            }
                            ?>

                            <tr>

                                <td class="registration-id">
                                    #<?php echo (int)$row['registration_id']; ?>
                                </td>

                                <td>
                                    <div class="student-info">

                                        <div class="avatar">
                                            <?php echo htmlspecialchars($initials); ?>
                                        </div>

                                        <div class="student-name">
                                            <?php echo htmlspecialchars($name); ?>
                                        </div>

                                    </div>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['email']); ?>
                                </td>

                                <td class="event-name">
                                    <?php echo htmlspecialchars($row['title']); ?>
                                </td>

                                <td class="date-text">
                                    <?php echo htmlspecialchars($row['event_date']); ?>
                                </td>

                                <td class="date-text">
                                    <?php echo htmlspecialchars($row['registered_at']); ?>
                                </td>

                                <td>
                                    <span class="status">Registered</span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty">
                                No event registrations have been recorded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <tr id="noResults" style="display:none;">
                        <td colspan="7" class="empty">
                            No matching registration records found.
                        </td>
                    </tr>

                    </tbody>

                </table>

            </div>

            <div class="records-footer">
                Total registration records: <?php echo $total_registrations; ?>
            </div>

        </section>

        <footer>
            © <?php echo date("Y"); ?>
            University of Skills Training and Entrepreneurial Development.
            All rights reserved.
        </footer>

    </main>

</div>

<script>
const searchInput = document.getElementById("registrationSearch");
const tableRows = document.querySelectorAll(
    "#registrationsTable tbody tr:not(#noResults)"
);
const noResults = document.getElementById("noResults");

searchInput.addEventListener("input", function () {

    const searchValue = this.value.toLowerCase().trim();
    let visibleCount = 0;

    tableRows.forEach(function (row) {

        if (row.cells.length !== 7) {
            return;
        }

        const rowText = row.textContent.toLowerCase();
        const matches = rowText.includes(searchValue);

        row.style.display = matches ? "" : "none";

        if (matches) {
            visibleCount++;
        }
    });

    noResults.style.display =
        visibleCount === 0 && tableRows.length > 0 ? "" : "none";
});
</script>

</body>
</html>
