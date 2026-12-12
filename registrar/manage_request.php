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

if (empty($_SESSION['registrar_csrf'])) {
    $_SESSION['registrar_csrf'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit;
}

$error = '';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$allowedStatuses = ['pending','processing','scheduled','claimed'];
$transitions = ['pending'=>['processing'], 'processing'=>['pending','scheduled'], 'scheduled'=>['processing','claimed'], 'claimed'=>[]];

// UPDATE REQUEST

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $status = $_POST['status'] ?? '';
    $scheduleddate = $_POST['scheduleddate'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');

    if (!is_string($token) ||
        !hash_equals($_SESSION['registrar_csrf'], $token)) {

        $error = 'Invalid security token.';

    } elseif (!in_array($status, $allowedStatuses, true)) {

        $error = 'Invalid request status.';

    } else {

        $schedule = null;

        if ($scheduleddate !== '') {

            $parsedDate = DateTime::createFromFormat(
                'Y-m-d\TH:i',
                $scheduleddate
            );

            if (!$parsedDate ||
                $parsedDate->format('Y-m-d\TH:i') !== $scheduleddate) {

                $error = 'Invalid scheduled date.';

            } else {

                $schedule = $parsedDate->format('Y-m-d H:i:s');

            }
        }

        if ($error === '') {

            try {

                // START DATABASE TRANSACTION

                $conn->begin_transaction();

                // GET ORIGINAL REQUEST INFORMATION

                $stmt = $conn->prepare("
                    SELECT
                        userid,
                        status,
                        scheduleddate,
                        remarks
                    FROM credentials_request
                    WHERE requestedid = ?
                    FOR UPDATE
                ");

                $stmt->bind_param("i", $id);
                $stmt->execute();

                $oldRequest = $stmt
                    ->get_result()
                    ->fetch_assoc();

                $stmt->close();

                if (!$oldRequest) {
                    throw new RuntimeException(
                        'Request not found.'
                    );
                }

                $oldStatus = strtolower($oldRequest['status']);
                if ($status !== $oldStatus && !in_array($status, $transitions[$oldStatus] ?? [], true)) throw new DomainException('Invalid status transition.');
                if ($status === 'scheduled' && !$schedule) throw new DomainException('A claiming schedule is required.');
                if ($status === 'claimed' && $oldStatus !== 'claimed') throw new DomainException('The alumni must acknowledge receipt in Request History.');
                if ($status === 'claimed') throw new DomainException('Claimed requests are final.');
                if (in_array($status, ['pending','processing'], true)) $schedule = null;
                $alumniUserid = (int) $oldRequest['userid'];

                // DETECT ACTUAL CHANGES

                $statusChanged =
                    $oldRequest['status'] !== $status;

                $oldSchedule =
                    $oldRequest['scheduleddate'] ?: null;

                $scheduleChanged =
                    $oldSchedule !== $schedule;

                $remarksChanged =
                    trim($oldRequest['remarks'] ?? '') !== $remarks;

                // UPDATE REQUEST

                $stmt = $conn->prepare("
                    UPDATE credentials_request
                    SET status = ?,
                        scheduleddate = ?,
                        remarks = ?
                    WHERE requestedid = ?
                ");

                $stmt->bind_param(
                    "sssi",
                    $status,
                    $schedule,
                    $remarks,
                    $id
                );

                $stmt->execute();
                $stmt->close();

                // PREPARE NOTIFICATIONS

                $newNotifications = [];

                // STATUS NOTIFICATION

                if ($statusChanged) {

                    $statusTitles = [

                        'pending' =>
                            'Request Status Updated',

                        'under review' =>
                            'Request Under Review',

                        'approved' =>
                            'Request Approved',

                        'processing' =>
                            'Documents Being Processed',

                        'completed' =>
                            'Document Processing Completed',

                        'scheduled' =>
                            'Ready for Claiming',

                        'claimed' =>
                            'Document Claimed'

                    ];

                    $title = $statusTitles[$status]
                        ?? 'Request Updated';

                    $message =
                        "Your document request #{$id} "
                        . "has been updated to "
                        . ucwords($status) . ".";

                    $newNotifications[] = [
                        'title' => $title,
                        'message' => $message,
                        'type' => str_replace(' ', '_', $status)
                    ];

                }

                // CLAIMING SCHEDULE NOTIFICATION

                if ($scheduleChanged) {

                    if ($schedule !== null) {

                        $formattedSchedule = date(
                            'F d, Y \a\t h:i A',
                            strtotime($schedule)
                        );

                        $title = $oldSchedule === null
                            ? 'Claiming Schedule Available'
                            : 'Claiming Schedule Updated';

                        $message =
                            "Your document request #{$id} "
                            . "is scheduled for claiming on "
                            . $formattedSchedule . ".";

                    } else {

                        $title = 'Claiming Schedule Removed';

                        $message =
                            "The claiming schedule for request "
                            . "#{$id} has been removed. "
                            . "Please wait for further updates.";

                    }

                    $newNotifications[] = [
                        'title' => $title,
                        'message' => $message,
                        'type' => 'scheduled'
                    ];

                }

                // REGISTRAR REMARKS NOTIFICATION

                if ($remarksChanged) {

                    $newNotifications[] = [

                        'title' => 'Registrar Remarks Updated',

                        'message' =>
                            "The registrar updated the remarks "
                            . "for your request #{$id}. "
                            . "Please check your Request History.",

                        'type' => 'general'

                    ];

                }

                // SAVE NOTIFICATIONS

                if (!empty($newNotifications)) {

                    $notificationStmt = $conn->prepare("
                        INSERT INTO notifications (
                            userid,
                            requestedid,
                            title,
                            message,
                            notification_type
                        )
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    foreach ($newNotifications as $notification) {

                        $notificationTitle =
                            $notification['title'];

                        $notificationMessage =
                            $notification['message'];

                        $notificationType =
                            $notification['type'];

                        $notificationStmt->bind_param(
                            "iisss",
                            $alumniUserid,
                            $id,
                            $notificationTitle,
                            $notificationMessage,
                            $notificationType
                        );

                        $notificationStmt->execute();

                    }

                    $notificationStmt->close();

                }

                // SAVE ALL DATABASE CHANGES

                $conn->commit();

                header(
                    "Location: manage_request.php?id="
                    . $id . "&saved=1"
                );

                exit;

            } catch (Throwable $ex) {

                $conn->rollback();

                error_log($ex->getMessage());

                $error = $ex instanceof DomainException ? $ex->getMessage() : 'Unable to update request. Check the server log.';

            }
        }
    }
}

// GET REQUEST INFORMATION

$stmt = $conn->prepare(
    "SELECT *
     FROM credentials_request
     WHERE requestedid = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$request = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$request) {
    http_response_code(404);
    exit('Request not found.');
}

// GET REQUEST PURPOSE AND DOCUMENTS

$stmt = $conn->prepare(
    "SELECT
        t.typename,
        c.document,
        d.fee
     FROM credentials_request_purpose p
     JOIN credentials_request_type t
        ON p.typeid = t.typeid
     LEFT JOIN credentials_request_document d
        ON p.requestpurposeid = d.requestpurposeid
     LEFT JOIN credentials_doc c
        ON d.docid = c.docid
     WHERE p.requestidid = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$documents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

$totalFee = 0;

foreach ($documents as $doc) {
    $totalFee += (float)($doc['fee'] ?? 0);
}

$scheduleValue = '';

if (!empty($request['scheduleddate'])) {
    $scheduleValue = date(
        'Y-m-d\TH:i',
        strtotime($request['scheduleddate'])
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Request | Credentia</title>

    <link rel="stylesheet" href="../assets/dashboard.css">
    <link rel="stylesheet" href="../assets/registrar.css">
    <link rel="stylesheet" href="../assets/manage_request.css">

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

        <a href="index.php#requests" class="nav-link active">
            <i data-lucide="files"></i>
            Recent Requests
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

            <button type="submit" class="nav-link logout-btn">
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
            <small>Workspace / Request Management</small>
            <h2>Manage Request</h2>
        </div>

        <div class="profile">
            <i data-lucide="shield-check"></i>
            <?= e($_SESSION['registrar_fullname'] ?? 'Registrar') ?>
        </div>

    </header>

    <a href="requests.php" class="back-link">
        <i data-lucide="arrow-left"></i>
        Back to Document Requests
    </a>

    <section class="manage-heading">

        <span class="eyebrow">DOCUMENT REQUEST MANAGEMENT</span>

        <h1>
            Request #<?= str_pad((string)$id, 4, '0', STR_PAD_LEFT) ?>
        </h1>

        <p>Review applicant information and manage document processing.</p>

    </section>

    <?php if (isset($_GET['saved'])): ?>

        <div class="success-message">
            Request updated successfully!
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="error-message">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <div class="manage-grid">

        <section class="manage-card">

            <h2>
                <i data-lucide="user-round"></i>
                Applicant Information
            </h2>

            <div class="detail-grid">

                <div>
                    <small>Full Name</small>
                    <strong><?= e($request['fullname']) ?></strong>
                </div>

                <div>
                    <small>Student ID</small>
                    <strong><?= e($request['idno']) ?></strong>
                </div>

                <div>
                    <small>Program</small>
                    <strong><?= e($request['programcode']) ?></strong>
                </div>

                <div>
                    <small>Year Graduated</small>
                    <strong><?= e($request['yeargraduated']) ?></strong>
                </div>

                <div>
                    <small>Mobile Number</small>
                    <strong><?= e($request['mobileno']) ?></strong>
                </div>

                <div>
                    <small>Messenger Name</small>
                    <strong><?= e($request['messengername']) ?></strong>
                </div>

                <div>
                    <small>Current Status</small>
                    <strong class="request-status">
                        <?= e(ucfirst($request['status'] ?? 'pending')) ?>
                    </strong>
                </div>

                <div>
                    <small>Date Requested</small>
                    <strong>
                        <?= e($request['daterequested']) ?>
                    </strong>
                </div>

            </div>

            <div class="comments-box">

                <small>Applicant Comments</small>

                <p><?= e($request['comments'] ?: 'No additional comments.') ?></p>

            </div>

        </section>

        <section class="manage-card">

            <h2>
                <i data-lucide="file-text"></i>
                Requested Documents
            </h2>

            <?php foreach ($documents as $doc): ?>

                <div class="document-item">

                    <div>

                        <small><?= e($doc['typename']) ?></small>

                        <strong>
                            <?= e($doc['document'] ?? 'No document selected') ?>
                        </strong>

                    </div>

                    <span>
                        ₱<?= number_format((float)($doc['fee'] ?? 0), 2) ?>
                    </span>

                </div>

            <?php endforeach; ?>

            <?php if (empty($documents)): ?>

                <p>No document details found.</p>

            <?php endif; ?>

            <div class="fee-box">

                <small>Total Document Fee</small>

                <h2>₱<?= number_format($totalFee, 2) ?></h2>

            </div>

        </section>

    </div>

    <section class="manage-card update-card">

        <h2>
            <i data-lucide="settings"></i>
            Request Management
        </h2>

        <p>Update the request status and provide releasing instructions.</p>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($_SESSION['registrar_csrf']) ?>">

            <div class="form-grid">

                <div class="form-group">

                    <label for="status">Request Status</label>

                    <select name="status" id="status" required>

                        <?php foreach (array_merge([$request['status']], array_diff($transitions[$request['status']] ?? [], ['claimed'])) as $status): ?>

                            <option value="<?= e($status) ?>"
                                <?= $request['status'] === $status ? 'selected' : '' ?>>

                                <?= e(ucwords($status)) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="scheduleddate">
                        Scheduled Releasing Date
                    </label>

                    <input type="datetime-local"
                           id="scheduleddate"
                           name="scheduleddate"
                           value="<?= e($scheduleValue) ?>">

                </div>

            </div>

            <div class="form-group">

                <label for="remarks">Registrar Remarks</label>

                <textarea name="remarks"
                          id="remarks"
                          rows="5"
                          placeholder="Enter instructions for the applicant..."><?= e($request['remarks'] ?? '') ?></textarea>

            </div>

            <button type="submit" class="save-btn">
                <i data-lucide="save"></i>
                Save Changes
            </button>

        </form>

    </section>

    <footer>
        &copy; 2026 Credentia. Registrar Administrative Services.
    </footer>

</main>

<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>

</body>
</html>
