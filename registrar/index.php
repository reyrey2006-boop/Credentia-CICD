<?php

session_start();

if (!isset($_SESSION['registrarid'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../api/db_connection.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = Database::getInstance()->getConnection();

$fullname = $_SESSION['registrar_fullname']
    ?? 'Registrar';

if (empty($_SESSION['registrar_csrf'])) {
    $_SESSION['registrar_csrf'] = bin2hex(random_bytes(32));
}

// LIVE DASHBOARD STATISTICS

$sql = "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(status = 'pending'), 0) AS pending,
    COALESCE(SUM(status IN
        ('processing', 'approved', 'under review')), 0)
        AS processing,
    COALESCE(SUM(status IN
        ('claimed')), 0)
        AS completed
    FROM credentials_request";

$stats = $conn->query($sql)->fetch_assoc();


// SET LOCAL TIMEZONE

date_default_timezone_set('Asia/Manila');


// TOTAL ASSESSED DOCUMENT FEES

$feeStats = $conn->query("
    SELECT COALESCE(SUM(d.fee), 0) AS total_fees
    FROM credentials_request_document d
    INNER JOIN credentials_request_purpose p
        ON d.requestpurposeid = p.requestpurposeid
    INNER JOIN credentials_request r
        ON p.requestidid = r.requestedid
")->fetch_assoc();

$totalFees = (float)$feeStats['total_fees'];


// UPCOMING CLAIMING COUNT

$today = date('Y-m-d H:i:s');

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM credentials_request
    WHERE scheduleddate >= ?
      AND status <> 'claimed'
");

$stmt->bind_param("s", $today);
$stmt->execute();

$upcomingCount = (int)$stmt
    ->get_result()
    ->fetch_assoc()['total'];

$stmt->close();


// MONTHLY REQUEST TRENDS

$firstMonth = new DateTimeImmutable(
    'first day of this month midnight'
);

$firstMonth = $firstMonth->modify('-5 months');

$startDate = $firstMonth->format('Y-m-d H:i:s');

$endDate = $firstMonth
    ->modify('+6 months')
    ->format('Y-m-d H:i:s');

$stmt = $conn->prepare("
    SELECT
        DATE_FORMAT(daterequested, '%Y-%m') AS month_key,
        COUNT(*) AS total
    FROM credentials_request
    WHERE daterequested >= ?
      AND daterequested < ?
    GROUP BY month_key
    ORDER BY month_key ASC
");

$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();

$monthlyResult = $stmt->get_result();

$monthlyMap = [];

while ($row = $monthlyResult->fetch_assoc()) {
    $monthlyMap[$row['month_key']] = (int)$row['total'];
}

$stmt->close();

$monthLabels = [];
$monthValues = [];

for ($i = 0; $i < 6; $i++) {

    $month = $firstMonth->modify("+{$i} months");

    $key = $month->format('Y-m');

    $monthLabels[] = $month->format('M Y');

    $monthValues[] = $monthlyMap[$key] ?? 0;
}


// MOST REQUESTED DOCUMENTS

$documentResult = $conn->query("
    SELECT
        c.document,
        COUNT(*) AS total
    FROM credentials_request_document d
    INNER JOIN credentials_doc c
        ON d.docid = c.docid
    INNER JOIN credentials_request_purpose p
        ON d.requestpurposeid = p.requestpurposeid
    INNER JOIN credentials_request r
        ON p.requestidid = r.requestedid
    GROUP BY c.docid, c.document
    ORDER BY total DESC, c.document ASC
    LIMIT 5
");

$documentLabels = [];
$documentValues = [];

while ($row = $documentResult->fetch_assoc()) {

    $documentLabels[] = $row['document'];

    $documentValues[] = (int)$row['total'];

}


// REQUESTS BY ACADEMIC PROGRAM

$programResult = $conn->query("
    SELECT
        COALESCE(
            NULLIF(TRIM(programcode), ''),
            'Unspecified'
        ) AS program,
        COUNT(*) AS total
    FROM credentials_request
    GROUP BY program
    ORDER BY total DESC, program ASC
");

$programLabels = [];
$programValues = [];

while ($row = $programResult->fetch_assoc()) {

    $programLabels[] = $row['program'];

    $programValues[] = (int)$row['total'];

}


// UPCOMING CLAIMING SCHEDULES

$stmt = $conn->prepare("
    SELECT
        requestedid,
        fullname,
        programcode,
        scheduleddate,
        status
    FROM credentials_request
    WHERE scheduleddate >= ?
      AND status <> 'claimed'
    ORDER BY scheduleddate ASC, requestedid ASC
    LIMIT 5
");

$stmt->bind_param("s", $today);
$stmt->execute();

$upcomingSchedules = $stmt
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$stmt->close();


// STATUS DISTRIBUTION

$otherStatuses = max(
    0,
    (int)$stats['total']
    - (int)$stats['pending']
    - (int)$stats['processing']
    - (int)$stats['completed']
);


// PREPARE CHART DATA

$analyticsData = [

    'monthly' => [
        'labels' => $monthLabels,
        'values' => $monthValues
    ],

    'documents' => [
        'labels' => $documentLabels,
        'values' => $documentValues
    ],

    'programs' => [
        'labels' => $programLabels,
        'values' => $programValues
    ],

    'statuses' => [
        'labels' => [
            'Pending',
            'Processing',
            'Claimed',
            'Scheduled'
        ],

        'values' => [
            (int)$stats['pending'],
            (int)$stats['processing'],
            (int)$stats['completed'],
            $otherStatuses
        ]
    ]

];


// RECENT DOCUMENT REQUESTS

$requests = $conn->query(
    "SELECT
        requestedid,
        fullname,
        programcode,
        status,
        daterequested
     FROM credentials_request
     ORDER BY daterequested DESC
     LIMIT 10"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Registrar Dashboard | Credentia</title>

    <link rel="stylesheet"
          href="../assets/dashboard.css">

    <link rel="stylesheet"
          href="../assets/registrar.css?v=2">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

</head>

<body>

<aside class="sidebar">

    <div class="brand">
        <i data-lucide="layers"></i>
        CREDENTIA.
    </div>

    <p class="nav-label">REGISTRAR MANAGEMENT</p>

    <nav>

        <a href="index.php" class="nav-link active">
            <i data-lucide="layout-dashboard"></i>
            Overview
        </a>

        <a href="requests.php" class="nav-link">
            <i data-lucide="files"></i>
            Document Requests
        </a>

        <a href="calendar.php" class="nav-link">
            <i data-lucide="calendar-days"></i>
            Claiming Calendar
        </a>

    </nav>

    <p class="nav-label">ACCOUNT</p>

    <nav>

        <form method="POST" action="logout.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(
                       $_SESSION['registrar_csrf']
                   ) ?>">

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

            <small>Workspace / Administration</small>

            <h2>Registrar Overview</h2>

        </div>

        <div class="profile">

            <i data-lucide="shield-check"></i>

            <?= htmlspecialchars($fullname) ?>

        </div>

    </header>

    <section class="hero registrar-hero">

        <span class="eyebrow">
            ADMINISTRATIVE WORKSPACE
        </span>

        <h1>

            Academic services.<br>

            <span>Under your control.</span>

        </h1>

        <p>
            Monitor document requests, manage academic
            credentials, and deliver efficient services.
        </p>

        <a href="requests.php" class="primary-btn">

            <i data-lucide="files"></i>

            View All Document Requests

        </a>

    </section>

    <div class="section-heading">

        <h2>Request Analytics</h2>

        <small>Live database statistics</small>

    </div>

    <section class="stats-grid registrar-stats">

        <article class="stat-card">

            <i data-lucide="files"></i>

            <p>Total Requests</p>

            <h2><?= (int)$stats['total'] ?></h2>

        </article>

        <article class="stat-card">

            <i data-lucide="clock"></i>

            <p>Pending Requests</p>

            <h2><?= (int)$stats['pending'] ?></h2>

        </article>

        <article class="stat-card">

            <i data-lucide="loader-circle"></i>

            <p>Processing</p>

            <h2><?= (int)$stats['processing'] ?></h2>

        </article>

        <article class="stat-card">

            <i data-lucide="circle-check"></i>

            <p>Completed</p>

            <h2><?= (int)$stats['completed'] ?></h2>

        </article>

    </section>


    <!-- ADDITIONAL PERFORMANCE INDICATORS -->

    <section class="registrar-extra-stats">

        <article class="analytics-card metric-card">

            <div class="metric-icon green-icon">
                <i data-lucide="banknote"></i>
            </div>

            <div>

                <p>Total Assessed Document Fees</p>

                <h2>
                    ₱<?= number_format($totalFees, 2) ?>
                </h2>

                <small>Recorded document request fees</small>

            </div>

        </article>

        <article class="analytics-card metric-card">

            <div class="metric-icon purple-icon">
                <i data-lucide="calendar-days"></i>
            </div>

            <div>

                <p>Upcoming Claiming Schedules</p>

                <h2><?= $upcomingCount ?></h2>

                <small>Scheduled and not yet claimed</small>

            </div>

        </article>

    </section>


    <!-- DATA ANALYTICS SECTION -->

    <div class="section-heading">

        <h2>Administrative Insights</h2>

        <small>Database-driven analytics</small>

    </div>

    <section class="registrar-analytics-grid">

        <!-- MONTHLY REQUEST TRENDS -->

        <article class="analytics-card analytics-wide">

            <div class="analytics-heading">

                <div>
                    <h3>Monthly Request Trends</h3>
                    <p>Document requests over the last six months</p>
                </div>

                <i data-lucide="trending-up"></i>

            </div>

            <div class="chart-container trend-chart">

                <canvas id="monthlyChart"
                        role="img"
                        aria-label="Monthly request trends">
                </canvas>

            </div>

        </article>


        <!-- MOST REQUESTED DOCUMENTS -->

        <article class="analytics-card">

            <div class="analytics-heading">

                <div>
                    <h3>Most Requested Documents</h3>
                    <p>Top five academic documents</p>
                </div>

                <i data-lucide="files"></i>

            </div>

            <div class="chart-container">

                <canvas id="documentsChart"
                        role="img"
                        aria-label="Most requested documents">
                </canvas>

            </div>

        </article>


        <!-- STATUS DISTRIBUTION -->

        <article class="analytics-card">

            <div class="analytics-heading">

                <div>
                    <h3>Request Status Distribution</h3>
                    <p>Current request progress</p>
                </div>

                <i data-lucide="chart-pie"></i>

            </div>

            <div class="chart-container">

                <canvas id="statusChart"
                        role="img"
                        aria-label="Request status distribution">
                </canvas>

            </div>

        </article>


        <!-- REQUESTS BY PROGRAM -->

        <article class="analytics-card analytics-wide">

            <div class="analytics-heading">

                <div>
                    <h3>Requests by Academic Program</h3>
                    <p>Academic credential demand per program</p>
                </div>

                <i data-lucide="graduation-cap"></i>

            </div>

            <div class="chart-container"
                style="height: <?= max(
                    260,
                    count($programLabels) * 35 + 50
                ) ?>px;">

                <canvas id="programsChart"
                        role="img"
                        aria-label="Requests by academic program">
                </canvas>

            </div>

        </article>

    </section>


    <!-- UPCOMING CLAIMING SCHEDULES -->

    <section class="analytics-card schedule-section">

        <div class="analytics-heading">

            <div>
                <h3>Upcoming Claiming Schedules</h3>
                <p>Next five scheduled document releases</p>
            </div>

            <a href="calendar.php" class="schedule-manage">
                View Calendar
                <i data-lucide="arrow-right"></i>
            </a>

        </div>

        <?php if (!empty($upcomingSchedules)): ?>

            <?php foreach ($upcomingSchedules as $item): ?>

                <div class="schedule-item">

                    <div class="schedule-date">

                        <strong>
                            <?= date(
                                'd',
                                strtotime($item['scheduleddate'])
                            ) ?>
                        </strong>

                        <span>
                            <?= date(
                                'M',
                                strtotime($item['scheduleddate'])
                            ) ?>
                        </span>

                    </div>

                    <div class="schedule-info">

                        <h4>
                            <?= htmlspecialchars(
                                $item['fullname'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </h4>

                        <p>
                            <?= htmlspecialchars(
                                $item['programcode'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                            &bull;

                            Request #<?= (int)$item['requestedid'] ?>
                        </p>

                    </div>

                    <div class="schedule-time">

                        <i data-lucide="clock"></i>

                        <?= date(
                            'M d, Y - h:i A',
                            strtotime($item['scheduleddate'])
                        ) ?>

                    </div>

                    <a class="schedule-manage"
                    href="manage_request.php?id=<?= (int)$item['requestedid'] ?>">

                        Manage

                        <i data-lucide="arrow-right"></i>

                    </a>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="analytics-empty">

                <i data-lucide="calendar-x"></i>

                <h4>No upcoming claiming schedules</h4>

                <p>
                    Scheduled document releases will appear here.
                </p>

            </div>

        <?php endif; ?>

    </section>


    <section class="history-card" id="requests">

        <h2>Incoming Document Requests</h2>

        <p class="table-description">
            Monitor recent alumni document submissions.
        </p>

        <div class="table-wrapper">

            <table class="registrar-table">

                <thead>

                    <tr>

                        <th>Request ID</th>
                        <th>Applicant</th>
                        <th>Program</th>
                        <th>Date Requested</th>
                        <th>Status</th>
                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($requests->num_rows > 0): ?>

                    <?php while (
                        $row = $requests->fetch_assoc()
                    ): ?>

                        <tr>

                            <td>
                                #<?= str_pad(
                                    (string)$row['requestedid'],
                                    4,
                                    '0',
                                    STR_PAD_LEFT
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['fullname'] ?? ''
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['programcode'] ?? ''
                                ) ?>
                            </td>

                            <td>
                                <?= $row['daterequested']
                                    ? date(
                                        'M d, Y',
                                        strtotime(
                                            $row['daterequested']
                                        )
                                    )
                                    : 'N/A' ?>
                            </td>

                            <td>

                                <span class="request-status">

                                    <?= htmlspecialchars(
                                        ucfirst(
                                            $row['status']
                                            ?? 'Unknown'
                                        )
                                    ) ?>


                                </span>

                            </td>
                            <td>
                                <a href="manage_request.php?id=<?= (int)$row['requestedid'] ?>"
                                    class="manage-btn">
                                    Manage
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="6"
                            style="text-align:center;">

                            No document requests found.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer>

        &copy; 2026 Credentia.
        Registrar Administrative Services.

    </footer>

</main>

<script>

    if (window.lucide) {
        lucide.createIcons();
    }

</script>


<script id="registrarAnalyticsData" type="application/json">
    <?= json_encode(
        $analyticsData,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE |
        JSON_THROW_ON_ERROR
    ) ?>
</script>

<script src="../assets/registrar_analytics.js"></script>


</body>

</html>