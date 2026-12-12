<?php
session_start();

if (!isset($_SESSION['userid'])) {
    header("Location: welcome.php");
    exit;
}

require_once __DIR__ . '/api/db_connection.php';

$fullname = $_SESSION['fullname'] ?? 'Alumni';
$userid = (int) $_SESSION['userid'];

$conn = Database::getInstance()->getConnection();

// DASHBOARD STATISTICS
$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_requests,

        COALESCE(SUM(
            LOWER(status) IN (
                'pending',
                'processing',
                'under review',
                'scheduled',
                'approved'
            )
        ), 0) AS in_progress,

        COALESCE(SUM(
            LOWER(status) IN (
                'completed',
                'released',
                'claimed'
            )
        ), 0) AS completed

    FROM credentials_request
    WHERE userid = ?
");

$stmt->bind_param("i", $userid);
$stmt->execute();

$stats = $stmt->get_result()->fetch_assoc();

$totalRequests = $stats['total_requests'];
$inProgress = $stats['in_progress'];
$completed = $stats['completed'];

$stmt->close();

// RECENT REQUESTS
$stmt = $conn->prepare("
    SELECT
        r.requestedid,
        r.status,
        r.daterequested,

        GROUP_CONCAT(
            DISTINCT t.typename
            SEPARATOR ', '
        ) AS purposes,

        GROUP_CONCAT(
            DISTINCT c.document
            SEPARATOR ', '
        ) AS documents,

        COALESCE(SUM(d.fee), 0) AS total_fee

    FROM credentials_request r

    LEFT JOIN credentials_request_purpose p
        ON r.requestedid = p.requestidid

    LEFT JOIN credentials_request_type t
        ON p.typeid = t.typeid

    LEFT JOIN credentials_request_document d
        ON p.requestpurposeid = d.requestpurposeid

    LEFT JOIN credentials_doc c
        ON d.docid = c.docid

    WHERE r.userid = ?

    GROUP BY
        r.requestedid,
        r.status,
        r.daterequested

    ORDER BY r.daterequested DESC,
             r.requestedid DESC

    LIMIT 5
");

$stmt->bind_param("i", $userid);
$stmt->execute();

$recentRequests = $stmt->get_result();
$stmt->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Credentia</title>

    <link rel="stylesheet" href="assets/dashboard.css">
    <link rel="stylesheet" href="assets/notifications.css">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
</head>

<body>

<aside class="sidebar">

    <div class="brand">
        <i data-lucide="layers"></i>
        CREDENTIA.
    </div>

    <p class="nav-label">WORKSPACE</p>

    <nav>
        <a href="index.php" class="nav-link active">
            <i data-lucide="layout-dashboard"></i>
            Overview
        </a>

        <a href="#requests" class="nav-link">
            <i data-lucide="file-plus"></i>
            Document Requests
        </a>

        <a href="history.php" class="nav-link">
            <i data-lucide="history"></i>
            Request History
        </a>
    </nav>

    <p class="nav-label">ACCOUNT</p>

    <nav>
        <a href="profile.php" class="nav-link">
            <i data-lucide="user"></i>
            My Profile
        </a>

        <a href="logout.php" class="nav-link">
            <i data-lucide="log-out"></i>
            Sign Out
        </a>
    </nav>

    <div class="sidebar-footer">
        DIGITAL ACADEMIC SERVICES
    </div>

</aside>

<main class="main-content">

    <header class="topbar">
        <div>
            <small>Workspace / Overview</small>
            <h2>Dashboard</h2>
        </div>

        <div class="topbar-actions">

            <?php require __DIR__ . '/components/notification_bell.php'; ?>

            <?php require __DIR__ . '/components/alumni_profile.php'; ?>

        </div>

    </header>

    <section class="hero" id="requests">

        <span class="eyebrow">
            YOUR DIGITAL ACADEMIC WORKSPACE
        </span>

        <h1>
            Welcome back,<br>
            <span>
                <?php echo htmlspecialchars($fullname); ?>.
            </span>
        </h1>

        <p>
            Your academic records, simplified.
            Manage your credentials in one digital workspace.
        </p>

        <a href="request.php" class="primary-btn">
            <i data-lucide="plus"></i>
            Create New Request
        </a>

        <p id="requestMessage" role="status"></p>

    </section>

    <div class="section-heading">
        <h2>Request Overview</h2>
        <small>Live request statistics</small>
    </div>

    
    <section class="stats-grid">

        <article class="stat-card">
            <i data-lucide="files"></i>
            <p>Total Requests</p>
            <h2><?php echo (int) $totalRequests; ?></h2>
        </article>

        <article class="stat-card">
            <i data-lucide="clock"></i>
            <p>In Progress</p>
            <h2><?php echo (int) $inProgress; ?></h2>
        </article>

        <article class="stat-card">
            <i data-lucide="circle-check"></i>
            <p>Completed</p>
            <h2><?php echo (int) $completed; ?></h2>
        </article>

    </section>


    <section class="journey-card">

        <h2>Request Journey</h2>
        <p>Understand the document request process.</p>

        <div class="journey">

            <div class="journey-step">
                <i data-lucide="file-plus"></i>
                <span>Submitted</span>
            </div>

            <div class="journey-step">
                <i data-lucide="search"></i>
                <span>Under Review</span>
            </div>

            <div class="journey-step">
                <i data-lucide="file-check"></i>
                <span>Processing</span>
            </div>

            <div class="journey-step">
                <i data-lucide="circle-check"></i>
                <span>Released</span>
            </div>

        </div>

    </section>

    
    <section class="history-card" id="history">

        <h2>Recent Requests</h2>

        <?php if ($recentRequests->num_rows > 0): ?>

            <div class="request-list">

                <?php while ($request = $recentRequests->fetch_assoc()): ?>

                    <article class="request-item">

                        <div class="request-icon">
                            <i data-lucide="file-text"></i>
                        </div>

                        <div class="request-details">

                            <h3>
                                <?php echo htmlspecialchars(
                                    $request['documents'] ?? 'Document Request'
                                ); ?>
                            </h3>

                            <p>
                                <?php echo htmlspecialchars(
                                    $request['purposes'] ?? 'Not specified'
                                ); ?>
                            </p>

                            <small>
                                Request #<?php echo (int) $request['requestedid']; ?>
                                &bull;
                                <?php echo date(
                                    'M d, Y',
                                    strtotime($request['daterequested'])
                                ); ?>
                            </small>

                        </div>

                        <div class="request-summary">

                            <span class="request-status">
                                <?php echo htmlspecialchars(
                                    ucfirst($request['status'] ?? 'pending')
                                ); ?>
                            </span>

                            <strong>
                                ₱<?php echo number_format(
                                    (float) $request['total_fee'], 2
                                ); ?>
                            </strong>

                        </div>

                    </article>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <i data-lucide="inbox"></i>
                <h3>No requests yet</h3>
                <p>Your document requests will appear here.</p>
            </div>

        <?php endif; ?>

    </section>


    <footer>
        &copy; 2026 Credentia. Digital Academic Services.
    </footer>

</main>

<script src="assets/dashboard.js"></script>
<script src="assets/notifications.js"></script>

</body>
</html>