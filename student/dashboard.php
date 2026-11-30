
<?php
session_start();

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "student") {

    header("Location: ../login.php");
    exit();
}

$studentName = htmlspecialchars($_SESSION["full_name"]);
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CEAMS | Student Dashboard</title>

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

        .subtitle {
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

        /* MAIN */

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

        .profile {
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
            background: #172f52;
            color: white;
            padding: 35px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .welcome h1 {
            font-size: 28px;
            margin-bottom: 12px;
        }

        .welcome p {
            color: #d3dfef;
            line-height: 1.7;
            font-size: 14px;
        }

        .section-title {
            font-size: 19px;
            color: #203653;
            margin-bottom: 18px;
        }

        /* STUDENT CARDS */

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            border: 1px solid #e8edf4;
            border-radius: 12px;
            padding: 25px;
            text-decoration: none;
            display: block;
            transition: 0.2s;
            box-shadow: 0 3px 12px rgba(20, 40, 70, 0.04);
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(20, 40, 70, 0.09);
            border-color: #b8cbea;
        }

        .card-icon {
            font-size: 32px;
            margin-bottom: 18px;
        }

        .card h3 {
            color: #203653;
            font-size: 17px;
            margin-bottom: 10px;
        }

        .card p {
            color: #8290a4;
            font-size: 13px;
            line-height: 1.7;
        }

        .card-link {
            display: inline-block;
            color: #2563eb;
            font-size: 13px;
            font-weight: bold;
            margin-top: 18px;
        }

        .info {
            margin-top: 30px;
            padding: 22px;
            background: #eaf2ff;
            border-radius: 12px;
            color: #294b7a;
            font-size: 14px;
            line-height: 1.7;
        }

        .footer {
            margin-top: 45px;
            padding-top: 20px;
            border-top: 1px solid #e5eaf1;
            color: #8a96a8;
            font-size: 12px;
        }

        /* MOBILE */

        @media (max-width: 850px) {
            .cards {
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

            .subtitle {
                margin-bottom: 15px;
            }

            .menu-label {
                margin-top: 15px;
            }

            .sidebar a {
                display: inline-block;
                padding: 10px;
                margin: 3px;
            }

            .sidebar .logout {
                margin-top: 5px;
            }

            .topbar {
                padding: 17px;
                flex-wrap: wrap;
                gap: 10px;
            }

            .content {
                padding: 20px 16px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .welcome {
                padding: 25px;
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

        <div class="subtitle">
            CAMPUS EVENT MANAGEMENT
        </div>

        <div class="menu-label">STUDENT MENU</div>

        <a href="dashboard.php" class="active">▦ Dashboard</a>

        <a href="events.php">▣ Browse Events</a>

        <a href="my_registrations.php">☷ My Registrations</a>

        <a href="my_attendance.php">✓ My Attendance</a>

        <div class="menu-label">ACCOUNT</div>

        <a href="../logout.php" class="logout">↪ Logout</a>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main">

        <header class="topbar">

            <h2>Student Dashboard</h2>

            <div class="profile">
                ● <?php echo $studentName; ?>
            </div>

        </header>


        <section class="content">

            <div class="welcome">

                <h1>Welcome back, <?php echo $studentName; ?>!</h1>

                <p>
                    Welcome to the Campus Event and Attendance
                    Management System.
                    Discover campus activities, register for events
                    and keep track of your attendance.
                </p>

            </div>


            <h2 class="section-title">Your Student Centre</h2>


            <div class="cards">

                <a href="events.php" class="card">

                    <div class="card-icon">📅</div>

                    <h3>Browse Campus Events</h3>

                    <p>
                        Explore upcoming campus events and register
                        for activities you are interested in.
                    </p>

                    <span class="card-link">Explore Events →</span>

                </a>


                <a href="my_registrations.php" class="card">

                    <div class="card-icon">🎟️</div>

                    <h3>My Registrations</h3>

                    <p>
                        View your event registrations and access
                        your generated QR codes.
                    </p>

                    <span class="card-link">View Registrations →</span>

                </a>


                <a href="my_attendance.php" class="card">

                    <div class="card-icon">📊</div>

                    <h3>My Attendance</h3>

                    <p>
                        Check your attendance records for events
                        you have participated in.
                    </p>

                    <span class="card-link">View Attendance →</span>

                </a>

            </div>


            <div class="info">

                <strong>Student Information</strong>

                <p>
                    Always register before attending an event.
                    Keep your event QR code available for attendance
                    verification at the event venue.
                </p>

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
