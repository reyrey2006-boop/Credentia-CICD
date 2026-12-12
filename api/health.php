<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

header('Content-Type: application/json; charset=UTF-8');

try {
    require_once __DIR__ . '/db_connection.php';

    $conn = Database::getInstance()->getConnection();

    $result = $conn->query('SELECT 1');

    if ($result === false) {
        throw new RuntimeException('Database health check failed');
    }

    http_response_code(200);

    echo json_encode([
        'status' => 'healthy',
        'api' => 'Credentia',
        'database' => 'connected'
    ], JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(503);

    echo json_encode([
        'status' => 'unhealthy',
        'api' => 'Credentia',
        'database' => 'disconnected'
    ]);
}

exit;
