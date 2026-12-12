<?php

session_start();

if (!isset($_SESSION['registrarid'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../api/db_connection.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = Database::getInstance()->getConnection();

date_default_timezone_set('Asia/Manila');

$fullname = $_SESSION['registrar_fullname'] ?? 'Registrar';

if (empty($_SESSION['registrar_csrf'])) {
    $_SESSION['registrar_csrf'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$today = date('Y-m-d');


// GET ALL SCHEDULED REQUESTS

$result = $conn->query("
    SELECT
        requestedid,
        fullname,
        programcode,
        scheduleddate,
        claimeddate,
        status
    FROM credentials_request
    WHERE scheduleddate IS NOT NULL
    ORDER BY scheduleddate ASC, requestedid ASC
");

$schedules = [];

$totalScheduled = 0;
$todayCount = 0;
$upcomingCount = 0;
$overdueCount = 0;

while ($row = $result->fetch_assoc()) {

    $timestamp = strtotime($row['scheduleddate']);

    if ($timestamp === false || $timestamp <= 0) {
        continue;
    }

    $scheduleDate = date('Y-m-d', $timestamp);

    $status = strtolower(trim($row['status'] ?? ''));

    $isClaimed = $status === 'claimed'
        || !empty($row['claimeddate']);

    $isCancelled = in_array(
        $status,
        ['cancelled', 'canceled', 'rejected'],
        true
    );

    if ($isCancelled) {
        continue;
    }

    $isOverdue = !$isClaimed
        && $scheduleDate < $today;

    $totalScheduled++;

    if (!$isClaimed) {

        if ($scheduleDate === $today) {
            $todayCount++;
        }

        if ($scheduleDate > $today) {
            $upcomingCount++;
        }

        if ($isOverdue) {
            $overdueCount++;
        }

    }

    $schedules[] = [

        'id' => (int)$row['requestedid'],

        'fullname' => $row['fullname'],

        'program' => $row['programcode'],

        'date' => $scheduleDate,

        'status' => $row['status'],

        'claimed' => $isClaimed,

        'overdue' => $isOverdue

    ];

}

$calendarData = [
    'today' => $today,
    'schedules' => $schedules
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Claiming Calendar | Credentia</title>

    <link rel="stylesheet"
          href="../assets/dashboard.css">

    <link rel="stylesheet"
          href="../assets/registrar.css?v=2">

    <link rel="stylesheet"
          href="../assets/registrar_calendar.css?v=1">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

</head>

<body>

<aside class="sidebar">

    <div class="brand">

        <i data-lucide="layers"></i>

        CREDENTIA.

    </div>

    <p class="nav-label">REGISTRAR MANAGEMENT</p>

    <nav>

        <a href="index.php" class="nav-link">

            <i data-lucide="layout-dashboard"></i>

            Overview

        </a>

        <a href="requests.php" class="nav-link">

            <i data-lucide="files"></i>

            Document Requests

        </a>

        <a href="calendar.php" class="nav-link active">

            <i data-lucide="calendar-days"></i>

            Claiming Calendar

        </a>

    </nav>

    <p class="nav-label">ACCOUNT</p>

    <nav>

        <form method="POST" action="logout.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($_SESSION['registrar_csrf']) ?>">

            <button type="submit"
                    class="nav-link logout-btn">

                <i data-lucide="log-out"></i>

                Sign Out

            </button>

        </form>

    </nav>

    <div class="sidebar-footer">

        REGISTRAR ADMINISTRATION

    </div>

</aside>


<main class="main-content">

    <header class="topbar">

        <div>

            <small>Workspace / Schedule Management</small>

            <h2>Claiming Calendar</h2>

        </div>

        <div class="profile">

            <i data-lucide="shield-check"></i>

            <?= e($fullname) ?>

        </div>

    </header>


    <!-- PAGE INTRODUCTION -->

    <section class="calendar-intro">

        <div>

            <span class="calendar-eyebrow">

                APPOINTMENT MANAGEMENT

            </span>

            <h1>Claiming Calendar</h1>

            <p>
                Organize document releases, monitor
                claiming appointments, and prepare
                academic credentials ahead of time.
            </p>

        </div>

        <div class="calendar-intro-icon">

            <i data-lucide="calendar-range"></i>

        </div>

    </section>


    <!-- CALENDAR STATISTICS -->

    <section class="calendar-stats">

        <article class="calendar-stat">

            <i data-lucide="calendar-days"
               class="cal-purple"></i>

            <p>Total Scheduled</p>

            <h2><?= $totalScheduled ?></h2>

            <small>All recorded appointments</small>

        </article>

        <article class="calendar-stat">

            <i data-lucide="calendar-check"
               class="cal-green"></i>

            <p>Today's Appointments</p>

            <h2><?= $todayCount ?></h2>

            <small>Awaiting claiming today</small>

        </article>

        <article class="calendar-stat">

            <i data-lucide="calendar-clock"
               class="cal-blue"></i>

            <p>Upcoming</p>

            <h2><?= $upcomingCount ?></h2>

            <small>Future claiming schedules</small>

        </article>

        <article class="calendar-stat">

            <i data-lucide="calendar-x"
               class="cal-red"></i>

            <p>Overdue</p>

            <h2><?= $overdueCount ?></h2>

            <small>Past dates, not yet claimed</small>

        </article>

    </section>


    <!-- CALENDAR WORKSPACE -->

    <section class="calendar-workspace">

        <article class="calendar-panel">

            <div class="calendar-toolbar">

                <div>

                    <h2 id="calendarMonth"></h2>

                    <p>Academic document appointments</p>

                </div>

                <div class="calendar-controls">

                    <button type="button"
                            id="prevMonth"
                            aria-label="Previous month">

                        <i data-lucide="chevron-left"></i>

                    </button>

                    <button type="button"
                            id="todayButton">

                        Today

                    </button>

                    <button type="button"
                            id="nextMonth"
                            aria-label="Next month">

                        <i data-lucide="chevron-right"></i>

                    </button>

                </div>

            </div>


            <div class="calendar-weekdays">

                <span>Sun</span>
                <span>Mon</span>
                <span>Tue</span>
                <span>Wed</span>
                <span>Thu</span>
                <span>Fri</span>
                <span>Sat</span>

            </div>

            <div class="calendar-grid"
                 id="calendarGrid">

            </div>


            <div class="calendar-legend">

                <span>
                    <b class="legend-dot scheduled"></b>
                    Scheduled
                </span>

                <span>
                    <b class="legend-dot claimed"></b>
                    Claimed
                </span>

                <span>
                    <b class="legend-dot overdue"></b>
                    Overdue
                </span>

            </div>

        </article>


        <!-- DAILY APPOINTMENTS -->

        <article class="appointment-panel">

            <div class="appointment-heading">

                <div>

                    <h2>Daily Appointments</h2>

                    <p id="selectedDate"></p>

                </div>

                <i data-lucide="calendar-days"></i>

            </div>

            <div id="appointmentCount"
                 class="appointment-count">

            </div>

            <div id="appointmentList"
                 aria-live="polite">

            </div>

        </article>

    </section>


    <footer>

        &copy; 2026 Credentia.
        Registrar Administrative Services.

    </footer>

</main>


<script id="calendarData" type="application/json">
    <?= json_encode(
        $calendarData,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE |
        JSON_THROW_ON_ERROR
    ) ?>
</script>

<script src="../assets/registrar_calendar.js?v=1"></script>

<script>

    if (window.lucide) {
        lucide.createIcons();
    }

</script>

</body>

</html>
