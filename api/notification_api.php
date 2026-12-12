<?php

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// CHECK ALUMNI SESSION

if (!isset($_SESSION['userid'])) {

    respond([
        'status' => 'error',
        'message' => 'Unauthorized access.'
    ], 401);

}

require_once __DIR__ . '/db_connection.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$userid = (int) $_SESSION['userid'];

if (empty($_SESSION['notification_csrf'])) {
    $_SESSION['notification_csrf'] =
        bin2hex(random_bytes(32));
}

try {

    $conn = Database::getInstance()->getConnection();

    // GET NOTIFICATIONS

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        $stmt = $conn->prepare("
            SELECT
                notificationid,
                requestedid,
                title,
                message,
                notification_type,
                is_read,
                datecreated
            FROM notifications
            WHERE userid = ?
            ORDER BY datecreated DESC,
                     notificationid DESC
            LIMIT 10
        ");

        $stmt->bind_param("i", $userid);
        $stmt->execute();

        $result = $stmt->get_result();

        $notifications = [];

        while ($row = $result->fetch_assoc()) {

            $row['is_read'] = (int) $row['is_read'];

            $notifications[] = $row;

        }

        $stmt->close();

        // COUNT UNREAD NOTIFICATIONS

        $stmt = $conn->prepare("
            SELECT COUNT(*) AS unread
            FROM notifications
            WHERE userid = ?
            AND is_read = 0
        ");

        $stmt->bind_param("i", $userid);
        $stmt->execute();

        $count = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        respond([
            'status' => 'success',
            'unread' => (int) $count['unread'],
            'notifications' => $notifications,
            'csrf_token' => $_SESSION['notification_csrf']
        ]);

    }

    // VALIDATE POST REQUEST

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

        respond([
            'status' => 'error',
            'message' => 'Method not allowed.'
        ], 405);

    }

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION['notification_csrf'],
            $token
        )
    ) {

        respond([
            'status' => 'error',
            'message' => 'Invalid security token.'
        ], 403);

    }

    $action = $_POST['action'] ?? '';

    // MARK ONE NOTIFICATION AS READ

    if ($action === 'mark_read') {

        $notificationid = filter_var(
            $_POST['notificationid'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$notificationid || $notificationid < 1) {

            respond([
                'status' => 'error',
                'message' => 'Invalid notification ID.'
            ], 400);

        }

        $stmt = $conn->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE notificationid = ?
            AND userid = ?
        ");

        $stmt->bind_param(
            "ii",
            $notificationid,
            $userid
        );

        $stmt->execute();
        $stmt->close();

        respond([
            'status' => 'success',
            'message' => 'Notification marked as read.'
        ]);

    }

    // MARK ALL NOTIFICATIONS AS READ

    if ($action === 'mark_all_read') {

        $stmt = $conn->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE userid = ?
            AND is_read = 0
        ");

        $stmt->bind_param("i", $userid);

        $stmt->execute();
        $stmt->close();

        respond([
            'status' => 'success',
            'message' => 'All notifications marked as read.'
        ]);

    }

    respond([
        'status' => 'error',
        'message' => 'Invalid action.'
    ], 400);

} catch (Throwable $e) {

    error_log($e->getMessage());

    respond([
        'status' => 'error',
        'message' => 'Unable to process notifications.'
    ], 500);

}