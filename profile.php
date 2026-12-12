<?php
session_start();

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/api/db_connection.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = Database::getInstance()->getConnection();

$userid = (int) $_SESSION['userid'];

// PROFILE PICTURE SECURITY

if (empty($_SESSION['photo_csrf'])) {
    $_SESSION['photo_csrf'] =
        bin2hex(random_bytes(32));
}

$photoMessage = $_SESSION['photo_message'] ?? '';

$photoSuccess = $_SESSION['photo_success'] ?? false;

unset(
    $_SESSION['photo_message'],
    $_SESSION['photo_success']
);

// CHANGE PASSWORD FUNCTIONALITY

if (empty($_SESSION['password_csrf'])) {
    $_SESSION['password_csrf'] = bin2hex(random_bytes(32));
}

$passwordMessage = '';
$passwordSuccess = false;

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['change_password'])
) {
    $token = $_POST['csrf_token'] ?? '';
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['password_csrf'], $token)
    ) {
        $passwordMessage = 'Invalid security token.';

    } elseif (
        !is_string($current) ||
        !is_string($new) ||
        !is_string($confirm) ||
        $current === '' ||
        $new === '' ||
        $confirm === ''
    ) {
        $passwordMessage = 'Please complete all fields.';

    } elseif (strlen($new) < 12 || strlen($new) > 72 ||
              str_contains($new, "\0")) {
        $passwordMessage =
            'New password must be 12 to 72 bytes long.';

    } elseif ($new !== $confirm) {
        $passwordMessage = 'New passwords do not match.';

    } elseif ($current === $new) {
        $passwordMessage =
            'Please choose a different password.';

    } else {

        try {
            $check = $conn->prepare("
                SELECT password
                FROM `user`
                WHERE userid = ? AND status = 1
                LIMIT 1
            ");

            $check->bind_param("i", $userid);
            $check->execute();

            $account = $check->get_result()->fetch_assoc();
            $check->close();

            if (
                !$account ||
                !password_verify($current, $account['password'])
            ) {
                $passwordMessage =
                    'Current password is incorrect.';

            } else {

                $hashedPassword = password_hash(
                    $new,
                    PASSWORD_DEFAULT
                );

                $update = $conn->prepare("
                    UPDATE `user`
                    SET password = ?
                    WHERE userid = ?
                    AND password = ?
                    AND status = 1
                ");

                $update->bind_param(
                    "sis",
                    $hashedPassword,
                    $userid,
                    $account['password']
                );

                $update->execute();

                $changed = $update->affected_rows === 1;
                $update->close();

                if ($changed) {
                    session_regenerate_id(true);

                    $_SESSION['password_csrf'] =
                        bin2hex(random_bytes(32));

                    $passwordSuccess = true;
                    $passwordMessage =
                        'Password updated successfully!';
                } else {
                    $passwordMessage =
                        'Password was not updated. Please try again.';
                }
            }

        } catch (Throwable $e) {
            error_log($e->getMessage());

            $passwordMessage =
                'Unable to update password. Please try again.';
        }
    }
}

// GET ALUMNI PROFILE

$stmt = $conn->prepare("
    SELECT
        u.userid,
        u.emailaddress,
        u.status,
        i.idno,
        i.fullname,
        i.bdate,
        i.yeargraduated,
        i.programcode,
        i.datecreated,
        i.profile_picture
    FROM `user` u
    LEFT JOIN userinfo i
        ON u.userid = i.userid
    WHERE u.userid = ?
    LIMIT 1
");

$stmt->bind_param("i", $userid);
$stmt->execute();

$profile = $stmt->get_result()->fetch_assoc();

if (!$profile) {
    header("Location: login.php");
    exit;
}

$stmt->close();

// GET REQUEST STATISTICS

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status IN (
            'pending', 'processing',
            'approved', 'under review', 'released'
        )), 0) AS ongoing,
        COALESCE(SUM(status = 'claimed'), 0)
            AS claimed
    FROM credentials_request
    WHERE userid = ?
");

$stmt->bind_param("i", $userid);
$stmt->execute();

$stats = $stmt->get_result()->fetch_assoc();

$stmt->close();

function safe($value) {
    return htmlspecialchars(
        (string)($value ?? 'Not provided'),
        ENT_QUOTES,
        'UTF-8'
    );
}

$fullname = $profile['fullname'] ?? 'Alumni';

$photoName = $profile['profile_picture'] ?? '';

$photoPath = '';

if (
    preg_match('/^[a-f0-9]{32}\.jpg$/D', $photoName) &&
    is_file(__DIR__ . '/uploads/profiles/' . $photoName)
) {
    $photoPath = 'uploads/profiles/' . $photoName;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Profile | Credentia</title>

    <link rel="stylesheet" href="assets/dashboard.css">
    <link rel="stylesheet" href="assets/profile.css">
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

        <a href="history.php" class="nav-link">
            <i data-lucide="history"></i>
            Request History
        </a>

    </nav>

    <p class="nav-label">ACCOUNT</p>

    <nav>

        <a href="profile.php" class="nav-link active">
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
            <small>Account / Personal Workspace</small>
            <h2>My Profile</h2>
        </div>

        <div class="topbar-actions">

            <?php require __DIR__ . '/components/notification_bell.php'; ?>

            <?php require __DIR__ . '/components/alumni_profile.php'; ?>

        </div>

    </header>

    <section class="profile-banner">

        <div class="profile-avatar">

            <?php if ($photoPath !== ''): ?>

                <img
                    src="<?= safe($photoPath) ?>"
                    alt="Alumni profile picture"
                    class="avatar-image">

            <?php else: ?>

                <i data-lucide="user-round"></i>

            <?php endif; ?>

        </div>

        <div class="profile-identity">

            <span class="eyebrow">
                YOUR ALUMNI IDENTITY
            </span>

            <h1><?= safe($fullname) ?></h1>

            <p><?= safe($profile['emailaddress']) ?></p>

            <span class="account-badge">

                <i data-lucide="shield-check"></i>

                <?= (int)$profile['status'] === 1
                    ? 'Active Account'
                    : 'Inactive Account' ?>

            </span>

        </div>

    </section>
    
    <!-- PROFILE PICTURE MANAGEMENT -->

    <section class="profile-panel photo-panel">

        <div class="panel-heading">

            <i data-lucide="camera"></i>

            <div>
                <h2>Profile Picture</h2>
                <p>Personalize your alumni identity.</p>
            </div>

        </div>

        <?php if ($photoMessage !== ''): ?>

            <div role="status"
                class="password-message <?= $photoSuccess
                    ? 'password-success'
                    : 'password-error' ?>">

                <?= safe($photoMessage) ?>

            </div>

        <?php endif; ?>

        <form action="profile_photo.php"
            method="POST"
            enctype="multipart/form-data">

            <input type="hidden"
                name="photo_csrf"
                value="<?= safe($_SESSION['photo_csrf']) ?>">

            <div class="photo-upload-area">

                <div class="photo-preview">

                    <img id="imagePreview"
                        alt="Selected profile picture"
                        hidden>

                    <i id="previewIcon"
                    data-lucide="image-plus"></i>

                </div>

                <label for="profilePicture"
                    class="photo-label">

                    Choose a profile picture

                </label>

                <p>JPG, PNG or WEBP — Maximum 2 MB</p>

                <input type="file"
                    id="profilePicture"
                    name="profile_picture"
                    accept="image/jpeg,image/png,image/webp"
                    required>

            </div>

            <button type="submit"
                    name="upload_photo"
                    class="password-btn">

                <i data-lucide="upload"></i>
                Save Photo

            </button>

        </form>

        <?php if ($photoPath !== ''): ?>

            <form action="profile_photo.php"
                method="POST"
                class="remove-photo-form"
                onsubmit="return confirm('Remove your profile picture?');">

                <input type="hidden"
                    name="photo_csrf"
                    value="<?= safe($_SESSION['photo_csrf']) ?>">

                <button type="submit"
                        name="remove_photo"
                        class="remove-photo-btn">

                    <i data-lucide="trash-2"></i>
                    Remove Photo

                </button>

            </form>

        <?php endif; ?>

    </section>

    <div class="profile-grid">

        <!-- PERSONAL INFORMATION -->

        <section class="profile-panel">

            <div class="panel-heading">

                <i data-lucide="contact-round"></i>

                <div>
                    <h2>Personal Information</h2>
                    <p>Your registered account details.</p>
                </div>

            </div>

            <div class="info-field">
                <small>Full Name</small>
                <strong><?= safe($profile['fullname']) ?></strong>
            </div>

            <div class="info-field">
                <small>Email Address</small>
                <strong><?= safe($profile['emailaddress']) ?></strong>
            </div>

            <div class="info-field">
                <small>Date of Birth</small>

                <strong>
                    <?= !empty($profile['bdate'])
                        ? date(
                            'F d, Y',
                            strtotime($profile['bdate'])
                        )
                        : 'Not provided' ?>
                </strong>

            </div>

            <div class="info-field">
                <small>Member Since</small>

                <strong>
                    <?= !empty($profile['datecreated'])
                        ? date(
                            'F d, Y',
                            strtotime($profile['datecreated'])
                        )
                        : 'Not provided' ?>
                </strong>

            </div>

        </section>

        <!-- ACADEMIC INFORMATION -->

        <section class="profile-panel">

            <div class="panel-heading">

                <i data-lucide="graduation-cap"></i>

                <div>
                    <h2>Academic Identity</h2>
                    <p>Your registered academic details.</p>
                </div>

            </div>

            <div class="info-field">
                <small>Student ID</small>
                <strong><?= safe($profile['idno']) ?></strong>
            </div>

            <div class="info-field">
                <small>Academic Program</small>
                <strong><?= safe($profile['programcode']) ?></strong>
            </div>

            <div class="info-field">
                <small>Year Graduated</small>
                <strong><?= safe($profile['yeargraduated']) ?></strong>
            </div>

            <div class="academic-note">

                <i data-lucide="info"></i>

                <p>
                    Contact the registrar if your academic
                    information needs correction.
                </p>

            </div>

        </section>

    </div>

    <!-- REQUEST ACTIVITY -->

    <section class="profile-panel activity-panel">

        <div class="panel-heading">

            <i data-lucide="chart-no-axes-column"></i>

            <div>
                <h2>Request Activity</h2>
                <p>Your academic document request summary.</p>
            </div>

        </div>

        <div class="activity-grid">

            <div class="activity-item">

                <i data-lucide="files"></i>

                <h2><?= (int)$stats['total'] ?></h2>

                <p>Total Requests</p>

            </div>

            <div class="activity-item">

                <i data-lucide="clock"></i>

                <h2><?= (int)$stats['ongoing'] ?></h2>

                <p>In Progress</p>

            </div>

            <div class="activity-item">

                <i data-lucide="circle-check"></i>

                <h2><?= (int)$stats['claimed'] ?></h2>

                <p>Claimed Documents</p>

            </div>

        </div>

        <a href="history.php" class="profile-action">

            View Request History

            <i data-lucide="arrow-up-right"></i>

        </a>

    </section>

    <!-- ACCOUNT SECURITY -->

    <section class="profile-panel security-panel"
            id="security">

        <div class="panel-heading">

            <i data-lucide="shield-check"></i>

            <div>
                <h2>Account Security</h2>
                <p>Manage and protect your account.</p>
            </div>

        </div>

        <h3>Change Password</h3>

        <p class="security-description">
            Update your password to keep your account secure.
        </p>

        <?php if ($passwordMessage !== ''): ?>

            <div role="status"
                class="password-message <?= $passwordSuccess
                    ? 'password-success'
                    : 'password-error' ?>">

                <?= safe($passwordMessage) ?>

            </div>

        <?php endif; ?>

        <form method="POST"
            action="profile.php#security"
            class="password-form">

            <input type="hidden"
                name="csrf_token"
                value="<?= safe($_SESSION['password_csrf']) ?>">

            <div class="password-field">

                <label for="current_password">
                    Current Password
                </label>

                <input type="password"
                    id="current_password"
                    name="current_password"
                    placeholder="Enter current password"
                    autocomplete="current-password"
                    required>

            </div>

            <div class="password-field">

                <label for="new_password">
                    New Password
                </label>

                <input type="password"
                    id="new_password"
                    name="new_password"
                    placeholder="Enter new password"
                    autocomplete="new-password"
                    minlength="12"
                    maxlength="72"
                    required>

            </div>

            <div class="password-field">

                <label for="confirm_password">
                    Confirm New Password
                </label>

                <input type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm new password"
                    autocomplete="new-password"
                    minlength="12"
                    maxlength="72"
                    required>

            </div>

            <p class="password-hint">
                Use at least 12 characters for your new password.
            </p>

            <button type="submit"
                    name="change_password"
                    class="password-btn">

                <i data-lucide="shield-check"></i>
                Update Password

            </button>

        </form>

    </section>

    <footer>
        &copy; 2026 Credentia. Digital Academic Services.
    </footer>

</main>

<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>

<script>

    const photoInput =
        document.getElementById('profilePicture');

    const imagePreview =
        document.getElementById('imagePreview');

    const previewIcon =
        document.getElementById('previewIcon');

    let previewURL = null;

    photoInput.addEventListener('change', function () {

        if (previewURL) {
            URL.revokeObjectURL(previewURL);
            previewURL = null;
        }

        imagePreview.hidden = true;
        imagePreview.removeAttribute('src');
        previewIcon.style.display = '';

        const file = this.files[0];

        if (!file) {
            return;
        }

        const allowed = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowed.includes(file.type)) {

            alert('Only JPG, PNG and WEBP are allowed.');

            this.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {

            alert('Image must not exceed 2 MB.');

            this.value = '';
            return;
        }

        previewURL = URL.createObjectURL(file);

        imagePreview.src = previewURL;

        imagePreview.hidden = false;

        previewIcon.style.display = 'none';

    });

</script>

<script src="assets/notifications.js"></script>

</body>
</html>