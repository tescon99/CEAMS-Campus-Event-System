
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// Dashboard statistics
$students = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role='student'"
)->fetch_assoc()["total"];

$events = $conn->query(
    "SELECT COUNT(*) AS total FROM events"
)->fetch_assoc()["total"];

$registrations = $conn->query(
    "SELECT COUNT(*) AS total FROM registrations"
)->fetch_assoc()["total"];

$attendance = $conn->query(
    "SELECT COUNT(*) AS total FROM attendance"
)->fetch_assoc()["total"];

$adminName = htmlspecialchars($_SESSION["full_name"]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CEAMS | Administrator Dashboard</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f7fb;
            color: #1e293b;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 255px;
            background: #101d35;
            color: white;
            padding: 30px 18px;
            flex-shrink: 0;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            letter-spacing: 2px;
            padding: 0 12px;
        }

        .brand span {
            color: #f0bd55;
        }

        .brand-subtitle {
            font-size: 11px;
            color: #aab7cc;
            margin: 8px 12px 38px;
            letter-spacing: 1px;
        }

        .menu-label {
            font-size: 11px;
            color: #8795ac;
            margin: 25px 12px 12px;
            letter-spacing: 1.5px;
        }

        .sidebar a {
            display: block;
            color: #d4deed;
            text-decoration: none;
            padding: 14px 13px;
            margin-bottom: 7px;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #243c60;
            color: white;
        }

        .sidebar a.active {
            border-left: 4px solid #f0bd55;
        }

        .sidebar .logout {
            margin-top: 35px;
            color: #ffaaaa;
        }

        /* MAIN CONTENT */
        .main {
            flex: 1;
            min-width: 0;
        }

        .topbar {
            background: white;
            padding: 23px 35px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e8edf4;
        }

        .topbar h2 {
            font-size: 19px;
            color: #172b4d;
        }

        .admin-profile {
            background: #edf3fc;
            padding: 10px 16px;
            border-radius: 30px;
            color: #17365d;
            font-size: 13px;
            font-weight: bold;
        }

        .content {
            padding: 35px;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h1 {
            font-size: 27px;
            color: #142744;
            margin-bottom: 9px;
        }

        .welcome p {
            color: #718096;
            font-size: 14px;
        }

        .section-title {
            font-size: 18px;
            color: #203653;
            margin-bottom: 18px;
        }

        /* STATISTICS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 38px;
        }

        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 12px;
            border: 1px solid #e8edf4;
            box-shadow: 0 3px 12px rgba(20, 40, 70, 0.04);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .stat-name {
            color: #718096;
            font-size: 13px;
            font-weight: bold;
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
        }

        .blue {
            background: #e8f1ff;
            color: #2563eb;
        }

        .purple {
            background: #f1eaff;
            color: #8247d6;
        }

        .orange {
            background: #fff2df;
            color: #e58a17;
        }

        .green {
            background: #e4f8ed;
            color: #159957;
        }

        .stat-number {
            font-size: 31px;
            font-weight: bold;
            color: #172b4d;
        }

        /* MANAGEMENT */
        .management-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .management-card {
            background: white;
            border: 1px solid #e8edf4;
            border-radius: 12px;
            padding: 23px;
            text-decoration: none;
            display: block;
            transition: 0.2s;
        }

        .management-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(20, 40, 70, 0.09);
            border-color: #b8cbea;
        }

        .management-icon {
            font-size: 27px;
            margin-bottom: 16px;
        }

        .management-card h3 {
            font-size: 16px;
            color: #203653;
            margin-bottom: 9px;
        }

        .management-card p {
            color: #8290a4;
            font-size: 13px;
            line-height: 1.6;
        }

        .footer {
            margin-top: 45px;
            padding-top: 20px;
            border-top: 1px solid #e5eaf1;
            color: #8a96a8;
            font-size: 12px;
        }

        /* RESPONSIVE */
        @media (max-width: 1000px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .management-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 650px) {
            .layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
            }

            .brand-subtitle {
                margin-bottom: 15px;
            }

            .menu-label {
                margin-top: 15px;
            }

            .sidebar a {
                display: inline-block;
                margin: 3px;
                padding: 10px;
            }

            .sidebar .logout {
                margin-top: 5px;
            }

            .topbar {
                padding: 17px;
                gap: 10px;
                flex-wrap: wrap;
            }

            .content {
                padding: 22px 16px;
            }

            .stats-grid,
            .management-grid {
                grid-template-columns: 1fr;
            }

            .welcome h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">CEA<span>MS</span></div>

        <div class="brand-subtitle">
            CAMPUS EVENT MANAGEMENT
        </div>

        <div class="menu-label">MAIN MENU</div>

        <a href="dashboard.php" class="active">▦ Dashboard</a>

        <a href="create_event.php">＋ Create Event</a>

        <a href="manage_events.php">▣ Manage Events</a>

        <div class="menu-label">MANAGEMENT</div>

        <a href="students.php">♙ Manage Students</a>

        <a href="view_registrations.php">☷ Registrations</a>

        <a href="attendance.php">▤ QR Attendance</a>

        <a href="reports.php">▥ Reports & Analytics</a>

        <div class="menu-label">ACCOUNT</div>

        <a href="logout.php" class="logout">↪ Logout</a>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main">

        <header class="topbar">

            <h2>Administrator Dashboard</h2>

            <div class="admin-profile">
                ● <?php echo $adminName; ?>
            </div>

        </header>


        <section class="content">

            <div class="welcome">

                <h1>Welcome back, <?php echo $adminName; ?>!</h1>

                <p>
                    Manage campus events, student registrations
                    and attendance from one place.
                </p>

            </div>


            <h2 class="section-title">System Overview</h2>


            <div class="stats-grid">

                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-name">TOTAL STUDENTS</span>
                        <span class="stat-icon blue">♙</span>
                    </div>

                    <div class="stat-number">
                        <?php echo $students; ?>
                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-name">TOTAL EVENTS</span>
                        <span class="stat-icon purple">▣</span>
                    </div>

                    <div class="stat-number">
                        <?php echo $events; ?>
                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-name">REGISTRATIONS</span>
                        <span class="stat-icon orange">☷</span>
                    </div>

                    <div class="stat-number">
                        <?php echo $registrations; ?>
                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-name">ATTENDANCE RECORDS</span>
                        <span class="stat-icon green">✓</span>
                    </div>

                    <div class="stat-number">
                        <?php echo $attendance; ?>
                    </div>

                </div>

            </div>


            <h2 class="section-title">Management Centre</h2>


            <div class="management-grid">

                <a href="create_event.php" class="management-card">
                    <div class="management-icon">📅</div>
                    <h3>Create New Event</h3>
                    <p>Create and publish a new campus event for students.</p>
                </a>


                <a href="manage_events.php" class="management-card">
                    <div class="management-icon">🗂️</div>
                    <h3>Manage Events</h3>
                    <p>View, edit and manage existing campus events.</p>
                </a>


                <a href="students.php" class="management-card">
                    <div class="management-icon">👨‍🎓</div>
                    <h3>Manage Students</h3>
                    <p>View registered students and their account details.</p>
                </a>


                <a href="view_registrations.php" class="management-card">
                    <div class="management-icon">📋</div>
                    <h3>Event Registrations</h3>
                    <p>Monitor students who have registered for events.</p>
                </a>


                <a href="attendance.php" class="management-card">
                    <div class="management-icon">📷</div>
                    <h3>QR Attendance</h3>
                    <p>Verify student attendance using QR codes.</p>
                </a>


                <a href="reports.php" class="management-card">
                    <div class="management-icon">📊</div>
                    <h3>Reports & Analytics</h3>
                    <p>Review event registration and attendance reports.</p>
                </a>

            </div>


            <div class="footer">
                CEAMS — Campus Event and Attendance Management System
                <br><br>
                University of Skills Training and Entrepreneurial Development
            </div>

        </section>

    </main>

</div>

</body>
</html>
