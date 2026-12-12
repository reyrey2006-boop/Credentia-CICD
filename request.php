<?php
session_start();

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/api/db_connection.php';
require_once __DIR__ . '/api/operating_hours.php';

$isServiceOpen = isRequestServiceOpen();

$conn = Database::getInstance()->getConnection();

$userid = (int) $_SESSION['userid'];
$activeStmt = $conn->prepare("SELECT requestedid FROM credentials_request WHERE userid = ? AND (status IS NULL OR LOWER(status) <> 'claimed') LIMIT 1");
$activeStmt->bind_param("i", $userid); $activeStmt->execute();
$hasActiveRequest = $activeStmt->get_result()->num_rows > 0; $activeStmt->close();

// Retrieve registered alumni information
$stmt = $conn->prepare(
    "SELECT idno, fullname, yeargraduated, programcode
     FROM userinfo
     WHERE userid = ?
     LIMIT 1"
);

$stmt->bind_param("i", $userid);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$user) {
    exit("Alumni information not found.");
}

// Retrieve request purposes
$purposes = $conn->query(
    "SELECT typeid, typename
     FROM credentials_request_type
     ORDER BY typeid"
)->fetch_all(MYSQLI_ASSOC);

// Retrieve available documents
$documents = $conn->query(
    "SELECT docid, document, fee
     FROM credentials_doc
     ORDER BY docid"
)->fetch_all(MYSQLI_ASSOC);

// Retrieve purpose-document mappings
$mappings = $conn->query(
    "SELECT typeid, credentials_docs
     FROM credentials_request_type_doc"
)->fetch_all(MYSQLI_ASSOC);

function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>New Request | Credentia</title>

    <link rel="stylesheet" href="assets/request.css?v=3">
    <link rel="stylesheet" href="assets/notifications.css">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

</head>

<body>

<header class="topbar">

    <a href="index.php" class="brand">
        <i data-lucide="layers"></i>
        CREDENTIA.
    </a>

    <div class="topbar-actions">

        <?php require __DIR__ . '/components/notification_bell.php'; ?>

        <?php require __DIR__ . '/components/alumni_profile.php'; ?>

    </div>

</header>

<main class="request-layout">

    <aside class="request-sidebar">

        <span class="eyebrow">
            DIGITAL ACADEMIC SERVICES
        </span>

        <h1>
            Your documents.
            <span>Simplified.</span>
        </h1>

        <p>
            Request your academic credentials
            in four simple steps.
        </p>

        <div class="steps">

            <div class="step active">
                <div class="step-number">01</div>
                <div>
                    <strong>Personal Information</strong>
                    <small>Your alumni details</small>
                </div>
            </div>

            <div class="step">
                <div class="step-number">02</div>
                <div>
                    <strong>Request Purpose</strong>
                    <small>Tell us what you need</small>
                </div>
            </div>

            <div class="step">
                <div class="step-number">03</div>
                <div>
                    <strong>Select Documents</strong>
                    <small>Choose your credentials</small>
                </div>
            </div>

            <div class="step">
                <div class="step-number">04</div>
                <div>
                    <strong>Review Request</strong>
                    <small>Confirm your information</small>
                </div>
            </div>

        </div>

        <a href="index.php" class="back-link">
            <i data-lucide="arrow-left"></i>
            Back to dashboard
        </a>

    </aside>

    <section class="request-content">

        <?php if (!$isServiceOpen): ?>

            <div class="operating-hours-panel">

                <div class="operating-hours-icon">
                    <i data-lucide="clock"></i>
                </div>

                <span class="operating-hours-badge">
                    CURRENTLY CLOSED
                </span>

                <h2>Request Submission is Closed</h2>

                <p>
                    Our online credential request service
                    is available during official operating hours.
                </p>

                <div class="operating-hours-schedule">

                    <small>OFFICIAL OPERATING HOURS</small>

                    <h3>Monday – Thursday</h3>

                    <strong>8:00 AM – 5:00 PM</strong>

                    <p>Friday – Sunday: Closed</p>

                    <small>Philippine Standard Time</small>

                </div>

                <a href="history.php" class="primary-btn">
                    <i data-lucide="history"></i>
                    View My Requests
                </a>

                <a href="index.php" class="secondary-btn">
                    <i data-lucide="arrow-left"></i>
                    Back to Dashboard
                </a>

            </div>

        <?php elseif ($hasActiveRequest): ?>
<div class="operating-hours-panel"><h2>You have an active request</h2><p>Claim your existing documents before submitting another request.</p><a class="primary-btn" href="history.php">View My Requests</a></div>
<?php else: ?>

        <div class="progress-header">

            <span id="stepLabel">
                STEP 01 / 04
            </span>

            <span id="progressPercent">
                25%
            </span>

        </div>

        <div class="progress-track">
            <div id="progressBar"></div>
        </div>

        <form id="requestForm" method="post">
<aside class="operating-hours-schedule" style="max-width:none;margin-bottom:20px"><strong style="font-size:16px">Important Reminders</strong><p>Requests are accepted Monday–Thursday, 8 AM–5 PM. Verify your details, select documents for each purpose, and claim your existing request before submitting another.</p></aside>

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escape($_SESSION['csrf_token']) ?>">

            <!-- STEP 1: PERSONAL INFORMATION -->

            <section class="form-step active">

                <span class="eyebrow">
                    YOUR INFORMATION
                </span>

                <h2>Let's start with your details.</h2>

                <p class="subtitle">
                    Your academic information is
                    automatically retrieved.
                </p>

                <div class="form-grid">

                    <div class="field">
                        <label for="fullname">Full Name</label>

                        <input type="text"
                               id="fullname"
                               value="<?= escape($user['fullname']) ?>"
                               readonly>
                    </div>

                    <div class="field">
                        <label for="idno">Student ID</label>

                        <input type="text"
                               id="idno"
                               value="<?= escape($user['idno']) ?>"
                               readonly>
                    </div>

                    <div class="field">
                        <label for="programcode">Program Code</label>

                        <input type="text"
                               id="programcode"
                               value="<?= escape($user['programcode']) ?>"
                               readonly>
                    </div>

                    <div class="field">
                        <label for="yeargraduated">Year Graduated</label>

                        <input type="text"
                               id="yeargraduated"
                               value="<?= escape($user['yeargraduated']) ?>"
                               readonly>
                    </div>

                    <div class="field">
                        <label for="mobileno">Mobile Number</label>

                        <input type="tel"
                               id="mobileno"
                               name="mobileno"
                               placeholder="09XXXXXXXXX"
                               pattern="09[0-9]{9}"
                               maxlength="11"
                               required>
                    </div>

                    <div class="field">
                        <label for="messengername">Messenger Name</label>

                        <input type="text"
                               id="messengername"
                               name="messengername"
                               placeholder="Your Messenger name"
                               required>
                    </div>

                </div>

                <div class="field">

                    <label for="comments">Additional Comments</label>

                    <textarea
                        id="comments"
                        name="comments"
                        placeholder="Anything else we should know?"
                        rows="3"></textarea>

                </div>

                <div class="form-actions">

                    <a href="index.php"
                       class="secondary-btn">
                        Cancel
                    </a>

                    <button type="button"
                            class="primary-btn next-step">
                        Continue
                        <i data-lucide="arrow-right"></i>
                    </button>

                </div>

            </section>

            <!-- STEP 2: REQUEST PURPOSE -->

            <section class="form-step" hidden>

                <span class="eyebrow">
                    REQUEST PURPOSE
                </span>

                <h2>What is your request for?</h2>

                <p class="subtitle">
                    Select one or more purposes of your request.
                </p>

                <div class="purpose-list">

                    <?php foreach ($purposes as $purpose): ?>

                        <label class="purpose-card">

                            <input
                                type="checkbox"
                                name="typeid[]"
                                value="<?= (int) $purpose['typeid'] ?>">

                            <div class="purpose-icon">
                                <i data-lucide="file-check"></i>
                            </div>

                            <div class="purpose-info">

                                <strong>
                                    <?= escape($purpose['typename']) ?>
                                </strong>

                                <small>
                                    View available credentials
                                </small>

                            </div>

                        </label>

                    <?php endforeach; ?>

                </div>

                <div class="form-actions">

                    <button type="button"
                            class="secondary-btn prev-step">
                        Previous
                    </button>

                    <button type="button"
                            class="primary-btn next-step">
                        Continue
                        <i data-lucide="arrow-right"></i>
                    </button>

                </div>

            </section>

            <!-- STEP 3: DOCUMENT SELECTION -->

            <section class="form-step" hidden>

                <span class="eyebrow">
                    DOCUMENT SELECTION
                </span>

                <h2>Choose your documents.</h2>

                <p class="subtitle">
                    Available documents are based
                    on your selected purpose.
                </p>

                <div id="documentList"
                     class="document-list">
                </div>

                <div class="fee-summary">

                    <div>
                        <small>Estimated total fee</small>
                        <h2 id="totalFee">₱0.00</h2>
                    </div>

                    <i data-lucide="wallet"></i>

                </div>

                <div class="form-actions">

                    <button type="button"
                            class="secondary-btn prev-step">
                        Previous
                    </button>

                    <button type="button"
                            class="primary-btn next-step">
                        Review Request
                        <i data-lucide="arrow-right"></i>
                    </button>

                </div>

            </section>

            <!-- STEP 4: REVIEW -->

            <section class="form-step" hidden>

                <span class="eyebrow">
                    FINAL REVIEW
                </span>

                <h2>Everything looks good?</h2>

                <p class="subtitle">
                    Review your request before submitting.
                </p>

                <div id="reviewDetails"
                     class="review-card">
                </div>

                <div class="fee-summary">

                    <div>
                        <small>Estimated total fee</small>
                        <h2 id="reviewTotal">₱0.00</h2>
                    </div>

                    <i data-lucide="receipt"></i>

                </div>

                <label class="confirmation">

                    <input type="checkbox"
                           id="confirmRequest" name="consent" value="1"
                           required>

                    I confirm my information is correct and consent to the processing of my personal information for credential request verification, processing and release.

                </label>

                <div id="requestMessage"
                     role="status">
                </div>

                <div class="form-actions">

                    <button type="button"
                            class="secondary-btn prev-step">
                        Previous
                    </button>

                    <button type="submit"
                            id="submitRequest"
                            class="primary-btn"
                            disabled>

                        Submit Request
                        <i data-lucide="send"></i>

                    </button>

                </div>

            </section>

        </form>
        <?php endif; ?>

    </section>

</main>

<script>

    const requestData = <?= json_encode(
        [
            'purposes' => $purposes,
            'documents' => $documents,
            'mappings' => $mappings
        ],
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE |
        JSON_THROW_ON_ERROR
    ) ?>;

</script>

<?php if ($isServiceOpen && !$hasActiveRequest): ?>

    <script src="assets/request.js"></script>

<?php endif; ?>

<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>

<script src="assets/notifications.js"></script>

</body>
</html>