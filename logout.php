<?php

session_start();

// REMOVE ALUMNI SESSION INFORMATION

unset(
    $_SESSION['userid'],
    $_SESSION['fullname'],
    $_SESSION['emailaddress'],
    $_SESSION['csrf_token'],
    $_SESSION['claim_csrf'],
    $_SESSION['claim_message'],
    $_SESSION['password_csrf'],
    $_SESSION['notification_csrf']
);

// REGENERATE SESSION ID

session_regenerate_id(true);

// REDIRECT TO ROLE SELECTION PAGE

header("Location: welcome.php");

exit;