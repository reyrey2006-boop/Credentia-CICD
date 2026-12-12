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

$uploadDir = __DIR__ . '/uploads/profiles/';

function finishPhoto($message, $success = false) {

    $_SESSION['photo_message'] = $message;
    $_SESSION['photo_success'] = $success;

    header("Location: profile.php");
    exit;
}

function deletePhoto($directory, $filename) {

    if (
        is_string($filename) &&
        preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $filename)
    ) {
        $path = $directory . $filename;

        if (is_file($path)) {
            unlink($path);
        }
    }
}

// VALIDATE REQUEST

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: profile.php");
    exit;
}

$token = $_POST['photo_csrf'] ?? '';

if (
    empty($_SESSION['photo_csrf']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['photo_csrf'], $token)
) {
    finishPhoto("Invalid security token.");
}

$newFile = null;

try {

    // GET CURRENT PROFILE PICTURE

    $stmt = $conn->prepare("
        SELECT i.profile_picture
        FROM userinfo i
        INNER JOIN `user` u ON i.userid = u.userid
        WHERE i.userid = ? AND u.status = 1
        LIMIT 1
    ");

    $stmt->bind_param("i", $userid);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$user) {
        finishPhoto("Account not found or inactive.");
    }

    $oldPhoto = $user['profile_picture'];

    // REMOVE PROFILE PICTURE

    if (isset($_POST['remove_photo'])) {

        $stmt = $conn->prepare("
            UPDATE userinfo
            SET profile_picture = NULL
            WHERE userid = ?
        ");

        $stmt->bind_param("i", $userid);
        $stmt->execute();
        $stmt->close();

        deletePhoto($uploadDir, $oldPhoto);

        finishPhoto(
            "Profile picture removed successfully!",
            true
        );
    }

    // UPLOAD PROFILE PICTURE

    if (!isset($_POST['upload_photo'])) {
        finishPhoto("Invalid request.");
    }

    if (
        !isset($_FILES['profile_picture']) ||
        $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK
    ) {
        finishPhoto("Please select a valid image.");
    }

    $file = $_FILES['profile_picture'];

    if (
        !is_uploaded_file($file['tmp_name']) ||
        $file['size'] > 2 * 1024 * 1024 ||
        $file['size'] <= 0
    ) {
        finishPhoto("Image must not exceed 2 MB.");
    }

    // VALIDATE ACTUAL IMAGE FORMAT

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mime = $finfo->file($file['tmp_name']);

    $allowed = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!in_array($mime, $allowed, true)) {
        finishPhoto("Only JPG, PNG and WEBP are allowed.");
    }

    $imageInfo = @getimagesize($file['tmp_name']);

    if (
        !$imageInfo ||
        $imageInfo['mime'] !== $mime ||
        $imageInfo[0] < 1 ||
        $imageInfo[1] < 1 ||
        $imageInfo[0] > 4096 ||
        $imageInfo[1] > 4096
    ) {
        finishPhoto("Invalid image or image dimensions.");
    }

    // DECODE IMAGE USING GD

    $image = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
        'image/png' => @imagecreatefrompng($file['tmp_name']),
        'image/webp' => @imagecreatefromwebp($file['tmp_name'])
    };

    if (!$image) {
        finishPhoto("Unable to process the image.");
    }

    // CREATE A SQUARE PROFILE IMAGE

    $width = imagesx($image);
    $height = imagesy($image);

    $cropSize = min($width, $height);

    $sourceX = (int)(($width - $cropSize) / 2);
    $sourceY = (int)(($height - $cropSize) / 2);

    $canvas = imagecreatetruecolor(400, 400);

    $background = imagecolorallocate($canvas, 25, 19, 34);

    imagefill($canvas, 0, 0, $background);

    imagecopyresampled(
        $canvas,
        $image,
        0,
        0,
        $sourceX,
        $sourceY,
        400,
        400,
        $cropSize,
        $cropSize
    );

    // GENERATE SAFE RANDOM FILENAME

    $filename = bin2hex(random_bytes(16)) . '.jpg';

    $newFile = $uploadDir . $filename;

    if (!imagejpeg($canvas, $newFile, 90)) {

        if (is_file($newFile)) {
            unlink($newFile);
        }

        finishPhoto("Unable to save profile picture.");
    }

    // UPDATE DATABASE

    $stmt = $conn->prepare("
        UPDATE userinfo
        SET profile_picture = ?
        WHERE userid = ?
    ");

    $stmt->bind_param("si", $filename, $userid);

    $stmt->execute();

    $newFile = null;

    $stmt->close();

    // REMOVE OLD IMAGE

    deletePhoto($uploadDir, $oldPhoto);

    finishPhoto(
        "Profile picture updated successfully!",
        true
    );

} catch (Throwable $e) {

    if ($newFile !== null && is_file($newFile)) {
        unlink($newFile);
    }

    error_log($e->getMessage());

    finishPhoto("Unable to update profile picture.");
}