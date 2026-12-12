<?php

session_start();

if (!isset($_SESSION['registrarid'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../api/db_connection.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = Database::getInstance()->getConnection();

$fullname = $_SESSION['registrar_fullname'] ?? 'Registrar';

if (empty($_SESSION['registrar_csrf'])) {
    $_SESSION['registrar_csrf'] = bin2hex(random_bytes(32));
}

date_default_timezone_set('Asia/Manila');

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// GET SEARCH AND FILTER VALUES

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$program = trim($_GET['program'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;


// VALIDATE DATE FILTERS

function validDate($value) {

    $date = DateTime::createFromFormat('!Y-m-d', $value);

    return $date && $date->format('Y-m-d') === $value;

}

if (!validDate($dateFrom)) {
    $dateFrom = '';
}

if (!validDate($dateTo)) {
    $dateTo = '';
}


// GET DASHBOARD STATISTICS

$stats = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'pending'), 0) AS pending,
        COALESCE(SUM(status IN (
            'processing', 'approved', 'under review'
        )), 0) AS processing,
        COALESCE(SUM(status = 'claimed'), 0) AS claimed
    FROM credentials_request
")->fetch_assoc();


// GET AVAILABLE PROGRAMS

$programs = $conn->query("
    SELECT DISTINCT programcode
    FROM credentials_request
    WHERE programcode IS NOT NULL
      AND TRIM(programcode) <> ''
    ORDER BY programcode ASC
")->fetch_all(MYSQLI_ASSOC);


// GET AVAILABLE STATUSES

$statuses = $conn->query("
    SELECT DISTINCT status
    FROM credentials_request
    WHERE status IS NOT NULL
      AND TRIM(status) <> ''
    ORDER BY status ASC
")->fetch_all(MYSQLI_ASSOC);


// BUILD DYNAMIC FILTERS

$conditions = [];
$params = [];
$types = '';

if ($search !== '') {

    $conditions[] = "(
        fullname LIKE ?
        OR idno LIKE ?
        OR CAST(requestedid AS CHAR) LIKE ?
    )";

    $keyword = '%' . $search . '%';

    $requestKeyword = '%' .
        ltrim(ltrim($search, '#'), '0') . '%';

    if (trim($requestKeyword, '%') === '') {
        $requestKeyword = $keyword;
    }

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $requestKeyword;

    $types .= 'sss';

}

if ($status !== '') {

    $conditions[] = "status = ?";
    $params[] = $status;
    $types .= 's';

}

if ($program !== '') {

    $conditions[] = "programcode = ?";
    $params[] = $program;
    $types .= 's';

}

if ($dateFrom !== '') {

    $conditions[] = "daterequested >= ?";
    $params[] = $dateFrom . ' 00:00:00';
    $types .= 's';

}

if ($dateTo !== '') {

    $conditions[] = "daterequested < DATE_ADD(?, INTERVAL 1 DAY)";
    $params[] = $dateTo;
    $types .= 's';

}

$where = '';

if (!empty($conditions)) {

    $where = ' WHERE ' . implode(' AND ', $conditions);

}


// COUNT FILTERED REQUESTS

$countSql = "
    SELECT COUNT(*) AS total
    FROM credentials_request
    $where
";

$stmt = $conn->prepare($countSql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$totalFiltered = (int)$stmt
    ->get_result()
    ->fetch_assoc()['total'];

$stmt->close();


// PAGINATION

$totalPages = max(
    1,
    (int)ceil($totalFiltered / $limit)
);

$page = min($page, $totalPages);

$offset = ($page - 1) * $limit;


// SORTING

$order = $sort === 'oldest'
    ? 'daterequested ASC, requestedid ASC'
    : 'daterequested DESC, requestedid DESC';


// GET FILTERED REQUESTS

$sql = "
    SELECT
        requestedid,
        idno,
        fullname,
        programcode,
        status,
        daterequested,
        scheduleddate
    FROM credentials_request
    $where
    ORDER BY $order
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);

$queryParams = $params;

$queryParams[] = $limit;
$queryParams[] = $offset;

$queryTypes = $types . 'ii';

$stmt->bind_param(
    $queryTypes,
    ...$queryParams
);

$stmt->execute();

$requests = $stmt
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$stmt->close();


// KEEP FILTERS DURING PAGINATION

function pageUrl($pageNumber) {

    $query = $_GET;

    $query['page'] = $pageNumber;

    return 'requests.php?' . http_build_query($query);

}


// STATUS COLOR CLASS

function statusClass($status) {

    return match (strtolower(trim((string)$status))) {

        'pending' => 'status-pending',

        'under review',
        'processing' => 'status-processing',

        'approved' => 'status-approved',

        'completed',
        'released', 'scheduled' => 'status-released',

        'claimed' => 'status-claimed',

        'rejected',
        'cancelled' => 'status-rejected',

        default => 'status-default'

    };

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Document Requests | Credentia</title>

    <link rel="stylesheet"
          href="../assets/dashboard.css">

    <link rel="stylesheet"
          href="../assets/registrar.css?v=2">

    <link rel="stylesheet"
          href="../assets/registrar_requests.css?v=1">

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

        <a href="requests.php" class="nav-link active">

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

            <small>Workspace / Document Management</small>

            <h2>Document Requests</h2>

        </div>

        <div class="profile">

            <i data-lucide="shield-check"></i>

            <?= e($fullname) ?>

        </div>

    </header>


    <!-- PAGE INTRODUCTION -->

    <section class="request-page-intro">

        <div>

            <span class="request-eyebrow">

                REQUEST MANAGEMENT CENTER

            </span>

            <h1>Document Requests</h1>

            <p>
                Review, monitor, and manage academic
                credential applications in one workspace.
            </p>

        </div>

        <div class="intro-icon">

            <i data-lucide="folder-open"></i>

        </div>

    </section>


    <!-- STATISTICS -->

    <section class="request-summary-grid">

        <article class="request-summary-card">

            <div class="summary-icon purple">

                <i data-lucide="files"></i>

            </div>

            <p>All Requests</p>

            <h2><?= (int)$stats['total'] ?></h2>

        </article>

        <article class="request-summary-card">

            <div class="summary-icon yellow">

                <i data-lucide="clock"></i>

            </div>

            <p>Pending</p>

            <h2><?= (int)$stats['pending'] ?></h2>

        </article>

        <article class="request-summary-card">

            <div class="summary-icon blue">

                <i data-lucide="loader-circle"></i>

            </div>

            <p>Processing</p>

            <h2><?= (int)$stats['processing'] ?></h2>

        </article>

        <article class="request-summary-card">

            <div class="summary-icon green">

                <i data-lucide="circle-check"></i>

            </div>

            <p>Claimed</p>

            <h2><?= (int)$stats['claimed'] ?></h2>

        </article>

    </section>


    <!-- REQUEST DIRECTORY -->

    <section class="request-directory">
<div style="display:flex;gap:12px;flex-wrap:wrap;padding:20px">
<?php foreach (['pending','processing','scheduled','claimed'] as $tab): ?>
<a class="primary-btn" href="?status=<?= e($tab) ?>" <?= $status === $tab ? 'aria-current="page"' : '' ?>><?= e(ucfirst($tab)) ?></a>
<?php endforeach; ?>
</div>

        <div class="directory-heading">

            <div>

                <h2>Request Directory</h2>

                <p>
                    Search and filter submitted applications.
                </p>

            </div>

            <span class="directory-count">

                <?= $totalFiltered ?> Results

            </span>

        </div>


        <!-- SEARCH AND FILTER FORM -->

        <form method="GET"
              action="requests.php"
              class="request-filter-form">

            <div class="search-field">

                <label for="search">

                    Search Requests

                </label>

                <div class="search-input-wrapper">

                    <i data-lucide="search"></i>

                    <input type="text"
                           id="search"
                           name="search"
                           value="<?= e($search) ?>"
                           placeholder="Applicant name, student ID, or request ID">

                </div>

            </div>


            <div class="request-filter-grid">

                <div class="filter-field">

                    <label for="status">

                        Request Status

                    </label>

                    <select id="status" name="status">

                        <option value="">All Statuses</option>

                        <?php foreach ($statuses as $item): ?>

                            <option
                                value="<?= e($item['status']) ?>"
                                <?= $status === $item['status']
                                    ? 'selected' : '' ?>>

                                <?= e(ucwords($item['status'])) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="filter-field">

                    <label for="program">

                        Academic Program

                    </label>

                    <select id="program" name="program">

                        <option value="">All Programs</option>

                        <?php foreach ($programs as $item): ?>

                            <option
                                value="<?= e($item['programcode']) ?>"
                                <?= $program === $item['programcode']
                                    ? 'selected' : '' ?>>

                                <?= e($item['programcode']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="filter-field">

                    <label for="date_from">Date From</label>

                    <input type="date"
                           id="date_from"
                           name="date_from"
                           value="<?= e($dateFrom) ?>">

                </div>


                <div class="filter-field">

                    <label for="date_to">Date To</label>

                    <input type="date"
                           id="date_to"
                           name="date_to"
                           value="<?= e($dateTo) ?>">

                </div>


                <div class="filter-field">

                    <label for="sort">Sort By</label>

                    <select id="sort" name="sort">

                        <option value="newest"
                            <?= $sort !== 'oldest'
                                ? 'selected' : '' ?>>

                            Newest First

                        </option>

                        <option value="oldest"
                            <?= $sort === 'oldest'
                                ? 'selected' : '' ?>>

                            Oldest First

                        </option>

                    </select>

                </div>

            </div>


            <div class="filter-actions">

                <button type="submit"
                        class="apply-filter-btn">

                    <i data-lucide="list-filter"></i>

                    Apply Filters

                </button>

                <a href="requests.php"
                   class="reset-filter-btn">

                    <i data-lucide="refresh-cw"></i>

                    Reset Filters

                </a>

            </div>

        </form>


        <!-- REQUEST TABLE -->

        <div class="table-wrapper">

            <table class="registrar-table request-directory-table">

                <thead>

                    <tr>

                        <th>Request ID</th>
                        <th>Applicant</th>
                        <th>Program</th>
                        <th>Date Requested</th>
                        <th>Claiming Schedule</th>
                        <th>Status</th>
                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (!empty($requests)): ?>

                    <?php foreach ($requests as $row): ?>

                        <tr>

                            <td class="request-number">

                                #<?= str_pad(
                                    (string)$row['requestedid'],
                                    4,
                                    '0',
                                    STR_PAD_LEFT
                                ) ?>

                            </td>

                            <td>

                                <div class="applicant-cell">

                                    <div class="applicant-avatar">

                                        <i data-lucide="user-round"></i>

                                    </div>

                                    <div>

                                        <strong>
                                            <?= e($row['fullname']) ?>
                                        </strong>

                                        <small>
                                            ID: <?= e($row['idno']) ?>
                                        </small>

                                    </div>

                                </div>

                            </td>

                            <td>

                                <?= e($row['programcode']) ?>

                            </td>

                            <td>

                                <?= $row['daterequested']
                                    ? date(
                                        'M d, Y',
                                        strtotime($row['daterequested'])
                                    )
                                    : 'N/A' ?>

                            </td>

                            <td>

                                <?php if (!empty($row['scheduleddate'])): ?>

                                    <?= date(
                                        'M d, Y',
                                        strtotime($row['scheduleddate'])
                                    ) ?>

                                <?php else: ?>

                                    <span class="not-scheduled">

                                        Not Scheduled

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <span class="directory-status <?= statusClass($row['status']) ?>">

                                    <?= e(ucwords(
                                        $row['status'] ?? 'Unknown'
                                    )) ?>

                                </span>

                            </td>

                            <td>

                                <a href="manage_request.php?id=<?= (int)$row['requestedid'] ?>"
                                   class="manage-btn">

                                    Manage

                                    <i data-lucide="arrow-up-right"></i>

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7">

                            <div class="directory-empty">

                                <i data-lucide="search-x"></i>

                                <h3>No matching requests found</h3>

                                <p>
                                    Try changing your search
                                    or filter settings.
                                </p>

                                <a href="requests.php">

                                    Clear all filters

                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- PAGINATION -->

        <div class="directory-pagination">

            <p>

                Showing

                <?= $totalFiltered > 0 ? $offset + 1 : 0 ?>

                to

                <?= min($offset + $limit, $totalFiltered) ?>

                of <?= $totalFiltered ?> requests

            </p>

            <div class="pagination-buttons">

                <?php if ($page > 1): ?>

                    <a href="<?= e(pageUrl($page - 1)) ?>">

                        <i data-lucide="chevron-left"></i>

                    </a>

                <?php endif; ?>

                <?php for (
                    $i = max(1, $page - 2);
                    $i <= min($totalPages, $page + 2);
                    $i++
                ): ?>

                    <a href="<?= e(pageUrl($i)) ?>"
                       class="<?= $i === $page
                           ? 'current-page' : '' ?>">

                        <?= $i ?>

                    </a>

                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>

                    <a href="<?= e(pageUrl($page + 1)) ?>">

                        <i data-lucide="chevron-right"></i>

                    </a>

                <?php endif; ?>

            </div>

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

</body>

</html>
