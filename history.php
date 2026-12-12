<?php
session_start();

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/api/db_connection.php';

$conn = Database::getInstance()->getConnection();

$userid = (int) $_SESSION['userid'];
$fullname = $_SESSION['fullname'] ?? 'Alumni';

// DOCUMENT CLAIMING ACKNOWLEDGMENT

if (empty($_SESSION['claim_csrf'])) {
    $_SESSION['claim_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['confirm_claim'])) {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['claim_csrf'], $token)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $requestid = (int) ($_POST['requestedid'] ?? 0);

    $claim = $conn->prepare("
        UPDATE credentials_request
        SET status = 'claimed',
            claimeddate = NOW(),
            claimedacknowledge = 1
        WHERE requestedid = ?
        AND userid = ?
        AND status = 'scheduled'
        AND scheduleddate IS NOT NULL
        AND scheduleddate <= NOW()
    ");

    $claim->bind_param("ii", $requestid, $userid);
    $claim->execute();

    $_SESSION['claim_message'] =
        $claim->affected_rows === 1
        ? 'Document receipt successfully confirmed!'
        : 'This request cannot be confirmed.';

    $claim->close();

    header("Location: history.php");
    exit;
}

// GET ALL REQUESTS OF THE LOGGED-IN USER
$stmt = $conn->prepare("
    SELECT
        r.requestedid,
        r.status,
        r.daterequested,
        r.scheduleddate,
        r.claimeddate,
        r.remarks,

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
        r.daterequested,
        r.scheduleddate,
        r.claimeddate,
        r.remarks

    ORDER BY r.daterequested DESC,
             r.requestedid DESC
");

$stmt->bind_param("i", $userid);
$stmt->execute();

$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

// STATISTICS
$total = count($requests);
$pending = 0;
$completed = 0;

foreach ($requests as $request) {

    $status = strtolower(trim($request['status'] ?? 'pending'));

    if ($status === 'pending') {
        $pending++;
    }

    if (in_array($status, ['completed', 'released', 'claimed'])) {
        $completed++;
    }
}

// TRACKING PROGRESS
function getProgress($status) {

    $status = strtolower(trim($status ?? 'pending'));

    switch ($status) {

        case 'under review':
        case 'approved':
            return 2;

        case 'processing':
        case 'scheduled':
            return 3;

        case 'released':
        case 'completed':
        case 'claimed':
            return 4;

        case 'pending':
        case 'submitted':
            return 1;

        default:
            return 0;
    }
}

function safe($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Request History | Credentia</title>

    <link rel="stylesheet" href="assets/dashboard.css">
    <link rel="stylesheet" href="assets/history.css">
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

        <a href="index.php" class="nav-link">
            <i data-lucide="layout-dashboard"></i>
            Overview
        </a>

        <a href="request.php" class="nav-link">
            <i data-lucide="file-plus"></i>
            Document Requests
        </a>

        <a href="history.php" class="nav-link active">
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
            <small>Workspace / Request History</small>
            <h2>Request History</h2>
        </div>

        <div class="topbar-actions">

            <?php require __DIR__ . '/components/notification_bell.php'; ?>

            <?php require __DIR__ . '/components/alumni_profile.php'; ?>

        </div>

    </header>

    <section class="history-banner">

        <div>

            <span class="eyebrow">
                YOUR DOCUMENT JOURNEY
            </span>

            <h1>Your Requests.</h1>

            <p>
                Monitor, review and track your academic
                document requests in one place.
            </p>

        </div>

        <a href="request.php" class="primary-btn">
            <i data-lucide="plus"></i>
            New Request
        </a>

    </section>

    <section class="stats-grid">

        <article class="stat-card">
            <i data-lucide="files"></i>
            <p>All Requests</p>
            <h2><?= $total ?></h2>
        </article>

        <article class="stat-card">
            <i data-lucide="clock"></i>
            <p>Pending</p>
            <h2><?= $pending ?></h2>
        </article>

        <article class="stat-card">
            <i data-lucide="circle-check"></i>
            <p>Completed</p>
            <h2><?= $completed ?></h2>
        </article>

    </section>

    <section class="history-toolbar">

        <div class="history-search">

            <i data-lucide="search"></i>

            <input
                type="search"
                id="searchRequest"
                placeholder="Search your requests..."
                aria-label="Search requests">

        </div>

        <select id="statusFilter" aria-label="Filter by status">

            <option value="all">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="processing">Processing</option>
            <option value="scheduled">Scheduled</option>
            <option value="claimed">Claimed</option>

        </select>

    </section>

    <div class="section-heading">

        <h2>Document Requests</h2>

        <small><?= $total ?> total request(s)</small>

    </div>

    <?php if (isset($_SESSION['claim_message'])): ?>

        <div class="claim-notice" role="status">
            <?= safe($_SESSION['claim_message']) ?>
        </div>

        <?php unset($_SESSION['claim_message']); ?>

    <?php endif; ?>

    <section id="requestContainer">

        <?php foreach ($requests as $request): ?>

            <?php
                $status = strtolower(
                    trim($request['status'] ?? 'pending')
                );

                $progress = getProgress($status);
            ?>

            <article
                class="history-request"
                data-status="<?= safe($status) ?>">

                <div class="history-request-header">

                    <div class="document-icon">
                        <i data-lucide="file-text"></i>
                    </div>

                    <div class="document-info">

                        <small>
                            REQUEST #<?= (int) $request['requestedid'] ?>
                        </small>

                        <h3>
                            <?= safe($request['documents'] ?? 'Document Request') ?>
                        </h3>

                        <p>
                            <?= safe($request['purposes'] ?? 'Not specified') ?>
                        </p>

                    </div>

                    <span class="history-status <?= safe($status) ?>">
                        <?= safe(ucwords($status)) ?>
                    </span>

                </div>

                <div class="request-meta">

                    <div>

                        <small>Date Submitted</small>

                        <strong>
                            <?= $request['daterequested']
                                ? date('M d, Y', strtotime($request['daterequested']))
                                : 'Not available' ?>
                        </strong>

                    </div>

                    <div>

                        <small>Scheduled Date</small>

                        <strong>
                            <?= $request['scheduleddate']
                                ? date('M d, Y - h:i A', strtotime($request['scheduleddate']))
                                : 'Not yet scheduled' ?>
                        </strong>

                    </div>

                    <div>

                        <small>Total Fee</small>

                        <strong class="fee-text">
                            ₱<?= number_format((float) $request['total_fee'], 2) ?>
                        </strong>

                    </div>

                </div>

                <?php if ($progress > 0): ?>

                <div class="tracking-section">

                    <h4>Request Progress</h4>

                    <div class="tracking-grid">

                        <?php
                        $stages = [
                            'Submitted',
                            'Under Review',
                            'Processing',
                            'Released'
                        ];

                        foreach ($stages as $index => $stage):
                        ?>

                            <div class="tracking-step
                                <?= ($index + 1 <= $progress) ? 'reached' : '' ?>">

                                <div class="tracking-line"></div>

                                <span><?= safe($stage) ?></span>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

                <?php endif; ?>

                <?php if (!empty($request['remarks'])): ?>

                    <div class="request-remarks">

                        <strong>Registrar Remarks</strong>

                        <p><?= safe($request['remarks']) ?></p>

                    </div>

                <?php endif; ?>

                <?php if ($status === 'scheduled'): ?>

                    <form method="POST" class="claim-form"
                        onsubmit="return confirm('Have you received your requested documents?');">

                        <input type="hidden"
                            name="requestedid"
                            value="<?= (int)$request['requestedid'] ?>">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= safe($_SESSION['claim_csrf']) ?>">

                        <button type="submit"
                                name="confirm_claim"
                                class="claim-btn">

                            <i data-lucide="circle-check"></i>
                            Confirm Document Received

                        </button>

                    </form>

                <?php elseif ($status === 'claimed'): ?>

                    <div class="claim-success">

                        <i data-lucide="circle-check"></i>

                        <div>
                            <strong>Document Received</strong>

                            <p>
                                <?= $request['claimeddate']
                                    ? date(
                                        'M d, Y - h:i A',
                                        strtotime($request['claimeddate'])
                                    )
                                    : 'Receipt confirmed' ?>
                            </p>
                        </div>

                    </div>

                <?php endif; ?>

            </article>

        <?php endforeach; ?>

        <div class="empty-state"
             id="emptyHistory"
             <?= $total > 0 ? 'hidden' : '' ?>>

            <i data-lucide="inbox"></i>

            <h3>No requests found</h3>

            <p>
                Your matching document requests
                will appear here.
            </p>

        </div>

    </section>

    <footer>
        &copy; 2026 Credentia. Digital Academic Services.
    </footer>

</main>

<script>

    if (window.lucide) {
        lucide.createIcons();
    }

    const search = document.getElementById('searchRequest');
    const filter = document.getElementById('statusFilter');
    const cards = document.querySelectorAll('.history-request');
    const empty = document.getElementById('emptyHistory');

    function filterRequests() {

        const keyword = search.value.toLowerCase().trim();
        const status = filter.value;

        let visible = 0;

        cards.forEach(function(card) {

            const matchesSearch =
                card.textContent.toLowerCase().includes(keyword);

            const matchesStatus =
                status === 'all' ||
                card.dataset.status === status;

            const show = matchesSearch && matchesStatus;

            card.hidden = !show;

            if (show) {
                visible++;
            }

        });

        empty.hidden = visible !== 0;
    }

    search.addEventListener('input', filterRequests);
    filter.addEventListener('change', filterRequests);

</script>

<script src="assets/notifications.js"></script>

</body>
</html>
