<?php

// ALUMNI TOPBAR PROFILE COMPONENT

$avatarUserid = (int) ($_SESSION['userid'] ?? 0);

$avatarName = $_SESSION['fullname'] ?? 'Alumni';

$avatarPath = '';

if ($avatarUserid > 0) {

    $avatarStmt = $conn->prepare("
        SELECT profile_picture
        FROM userinfo
        WHERE userid = ?
        LIMIT 1
    ");

    $avatarStmt->bind_param("i", $avatarUserid);

    $avatarStmt->execute();

    $avatarUser = $avatarStmt
        ->get_result()
        ->fetch_assoc();

    $avatarStmt->close();

    $avatarFile = $avatarUser['profile_picture'] ?? '';

    if (
        preg_match('/^[a-f0-9]{32}\.jpg$/D', $avatarFile)
        &&
        is_file(
            dirname(__DIR__) .
            '/uploads/profiles/' .
            $avatarFile
        )
    ) {
        $avatarPath =
            'uploads/profiles/' . $avatarFile;
    }
}

?>

<a href="profile.php"
   class="alumni-topbar-profile">

    <div class="topbar-avatar">

        <?php if ($avatarPath !== ''): ?>

            <img
                src="<?= htmlspecialchars(
                    $avatarPath,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                alt="Profile picture">

        <?php else: ?>

            <i data-lucide="user-round"></i>

        <?php endif; ?>

    </div>

    <div class="topbar-user-details">

        <strong>
            <?= htmlspecialchars(
                $avatarName,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </strong>

        <small>Alumni Account</small>

    </div>

    <i data-lucide="chevron-right"
       class="topbar-profile-arrow"></i>

</a>