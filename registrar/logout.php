<?php

session_start();

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_SESSION['registrar_csrf']) ||
    !hash_equals(
        $_SESSION['registrar_csrf'],
        $_POST['csrf_token'] ?? ''
    )
) {
    http_response_code(403);
    exit('Invalid request.');
}

unset(
    $_SESSION['registrarid'],
    $_SESSION['registrar_fullname'],
    $_SESSION['registrar_email'],
    $_SESSION['registrar_csrf']
);

session_regenerate_id(true);

header("Location: ../welcome.php");
exit;