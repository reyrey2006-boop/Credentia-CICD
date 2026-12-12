<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/operating_hours.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function respond($status, $message)
{
    echo json_encode([
        "status" => $status,
        "message" => $message
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond("error", "Invalid request method.");
}

try {
    $conn = Database::getInstance()->getConnection();

    // =====================================
    // REGISTRATION
    // =====================================

    if (isset($_POST['register'])) {

        $idno = trim($_POST['idno'] ?? '');
        $fullname = trim($_POST['fullname'] ?? '');
        $bdate = trim($_POST['bdate'] ?? '');
        $yeargraduated = trim($_POST['yeargraduated'] ?? '');
        $programcode = trim($_POST['programcode'] ?? '');
        $emailaddress = trim($_POST['emailaddress'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validate required fields
        if (
            $idno === '' ||
            $fullname === '' ||
            $bdate === '' ||
            $yeargraduated === '' ||
            $programcode === '' ||
            $emailaddress === '' ||
            $password === ''
        ) {
            respond("error", "Please complete all fields.");
        }

        // Validate email
        if (!filter_var($emailaddress, FILTER_VALIDATE_EMAIL)
            || strlen($emailaddress) > 100) {
            respond("error", "Invalid email address.");
        }

        // Validate password
        if (strlen($password) < 8 || strlen($password) > 72) {
            respond("error", "Password must be 8 to 72 bytes long.");
        }

        // Validate graduation year
        if (!preg_match('/^[0-9]{4}$/', $yeargraduated)) {
            respond("error", "Invalid graduation year.");
        }

        // Validate birth date
        $date = DateTime::createFromFormat('!Y-m-d', $bdate);

        if (!$date || $date->format('Y-m-d') !== $bdate
            || $date > new DateTime('today')) {
            respond("error", "Invalid birth date.");
        }

        // Check duplicate email
        $check = $conn->prepare(
            "SELECT userid FROM user
             WHERE emailaddress = ?"
        );

        $check->bind_param("s", $emailaddress);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            respond("exists", "Email address already registered.");
        }

        $check->close();

        // Check duplicate ID number
        $checkID = $conn->prepare(
            "SELECT userinfoid FROM userinfo
             WHERE idno = ?"
        );

        $checkID->bind_param("s", $idno);
        $checkID->execute();
        $checkID->store_result();

        if ($checkID->num_rows > 0) {
            respond("exists", "ID number already registered.");
        }

        $checkID->close();

        // Secure password hashing
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Start database transaction
        $conn->begin_transaction();

        try {

            // Insert account into user table
            $stmt = $conn->prepare(
                "INSERT INTO user
                (emailaddress, password, status)
                VALUES (?, ?, 1)"
            );

            $stmt->bind_param(
                "ss",
                $emailaddress,
                $hashedPassword
            );

            $stmt->execute();

            // Get newly created user ID
            $userid = $conn->insert_id;

            $stmt->close();

            // Insert alumni information
            $stmtInfo = $conn->prepare(
                "INSERT INTO userinfo
                (userid, idno, fullname, bdate,
                 yeargraduated, programcode)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmtInfo->bind_param(
                "isssss",
                $userid,
                $idno,
                $fullname,
                $bdate,
                $yeargraduated,
                $programcode
            );

            $stmtInfo->execute();
            $stmtInfo->close();

            $conn->commit();

            respond(
                "success",
                "Account created successfully!"
            );

        } catch (Throwable $e) {

            $conn->rollback();

            if ($e->getCode() === 1062) {
                respond("exists", "Email or ID already registered.");
            }

            throw $e;
        }
    }

    // =====================================
    // CREATE DOCUMENT REQUEST
    // =====================================

    elseif (isset($_POST['create_request'])) {

        if (!isset($_SESSION['userid'])) {
            respond("error", "Please sign in first.");
        }

        // CHECK OFFICIAL OPERATING HOURS

        if (!isRequestServiceOpen()) {
            respond(
                "error",
                "Request submission is only available Monday to Thursday, 8:00 AM to 5:00 PM."
            );
        }

        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            respond("error", "Invalid security token.");
        }

        $userid = (int) $_SESSION['userid'];

        $mobileno = trim($_POST['mobileno'] ?? '');
        $messengername = trim($_POST['messengername'] ?? '');
        $comments = trim($_POST['comments'] ?? '');

        $types = $_POST['typeid'] ?? [];
        $groups = $_POST['documents'] ?? [];
        if (!preg_match('/^09[0-9]{9}$/', $mobileno) || $messengername === '' ||
            ($_POST['consent'] ?? '') !== '1' || !is_array($types) || !$types || !is_array($groups)) {
            respond("error", "Complete all fields and accept the data protection clause.");
        }
        $selections = [];
        foreach ($types as $type) {
            if (!is_scalar($type) || !ctype_digit((string)$type) || (int)$type < 1) respond("error", "Invalid purpose.");
            $typeid = (int)$type;
            $docs = $groups[$typeid] ?? [];
            if (!is_array($docs) || !$docs) respond("error", "Select documents for every purpose.");
            foreach ($docs as $doc) {
                if (!is_scalar($doc) || !ctype_digit((string)$doc) || (int)$doc < 1) respond("error", "Invalid document.");
            }
            $selections[$typeid] = array_unique(array_map('intval', $docs));
        }

        // Retrieve alumni information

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
            respond("error", "Alumni information not found.");
        }

        foreach ($selections as $typeid => $documents) {
        // Validate request purpose and allowed documents

        $stmt = $conn->prepare(
            "SELECT m.credentials_docs
            FROM credentials_request_type_doc m
            INNER JOIN credentials_request_type t
            ON m.typeid = t.typeid
            WHERE m.typeid = ?"
        );

        $stmt->bind_param("i", $typeid);
        $stmt->execute();

        $result = $stmt->get_result();

        $allowedDocs = [];

        while ($row = $result->fetch_assoc()) {
            $allowedDocs = array_merge(
                $allowedDocs,
                array_map(
                    'intval',
                    explode(',', $row['credentials_docs'])
                )
            );
        }

        $stmt->close();

        foreach ($documents as $docid) {

            if (!in_array($docid, $allowedDocs, true)) {
                respond(
                    "error",
                    "A selected document is not allowed."
                );
            }
        }

        }

        // Start transaction

        $conn->begin_transaction();

        $stage = "Saving main request";

        try {

            // Serialize submissions for this alumni account.
            $lock = $conn->prepare("SELECT userid FROM user WHERE userid = ? FOR UPDATE");
            $lock->bind_param("i", $userid); $lock->execute(); $lock->get_result()->fetch_assoc(); $lock->close();
            $active = $conn->prepare("SELECT requestedid FROM credentials_request WHERE userid = ? AND (status IS NULL OR LOWER(status) <> 'claimed') LIMIT 1 FOR UPDATE");
            $active->bind_param("i", $userid); $active->execute();
            $hasActive = $active->get_result()->num_rows > 0; $active->close();
            if ($hasActive) { $conn->rollback(); respond("error", "Claim your existing request before submitting another."); }
            // Save main request

            $stmt = $conn->prepare(
                "INSERT INTO credentials_request
                (
                    userid,
                    idno,
                    fullname,
                    mobileno,
                    messengername,
                    yeargraduated,
                    programcode,
                    comments,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
            );

            $stmt->bind_param(
                "isssssss",
                $userid,
                $user['idno'],
                $user['fullname'],
                $mobileno,
                $messengername,
                $user['yeargraduated'],
                $user['programcode'],
                $comments
            );

            $stmt->execute();

            $requestedid = $conn->insert_id;

            $stmt->close();

            foreach ($selections as $typeid => $documents) {
            // Save request purpose
            $stage = "Saving request purpose";

            $stmt = $conn->prepare(
                "INSERT INTO credentials_request_purpose
                (requestidid, typeid)
                VALUES (?, ?)"
            );

            $stmt->bind_param(
                "ii",
                $requestedid,
                $typeid
            );

            $stmt->execute();

            $requestpurposeid = $conn->insert_id;

            $stmt->close();

            // Save selected documents using database fees
            $stage = "Saving selected documents";

            $getFee = $conn->prepare(
                "SELECT fee
                FROM credentials_doc
                WHERE docid = ?"
            );

            $insertDoc = $conn->prepare(
                "INSERT INTO credentials_request_document
                (requestpurposeid, docid, fee)
                VALUES (?, ?, ?)"
            );

            foreach ($documents as $docid) {

                $getFee->bind_param("i", $docid);
                $getFee->execute();

                $document = $getFee
                    ->get_result()
                    ->fetch_assoc();

                if (!$document || $document['fee'] === null) {
                    throw new Exception("Invalid document fee.");
                }

                $fee = $document['fee'];

                $insertDoc->bind_param(
                    "iis",
                    $requestpurposeid,
                    $docid,
                    $fee
                );

                $insertDoc->execute();
            }

            $getFee->close();
            $insertDoc->close();
            }

            $conn->commit();

            respond(
                "success",
                "Request submitted successfully!"
            );

        } catch (Throwable $e) {

            $conn->rollback();

            error_log($stage . ": " . $e->getMessage());

            respond(
                "error",
                "Unable to submit your request. Please try again."
            );
        }
    }

    // =====================================
    // LOGIN
    // =====================================

    elseif (isset($_POST['login'])) {

        $emailaddress = trim(
            $_POST['emailaddress'] ?? ''
        );

        $password = $_POST['password'] ?? '';

        if ($emailaddress === '' || $password === '') {
            respond(
                "error",
                "Please enter your email and password."
            );
        }

        $stmt = $conn->prepare(
            "SELECT u.userid,
                    u.emailaddress,
                    u.password,
                    u.status,
                    ui.fullname
             FROM user u
             INNER JOIN userinfo ui
             ON u.userid = ui.userid
             WHERE u.emailaddress = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $emailaddress);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (
                password_verify(
                    $password,
                    $user['password']
                )
                && (int)$user['status'] === 1
            ) {

                session_regenerate_id(true);
                unset($_SESSION['registrarid'], $_SESSION['registrar_fullname'], $_SESSION['registrar_email'], $_SESSION['registrar_csrf']);

                $_SESSION['userid'] = $user['userid'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['emailaddress'] = $user['emailaddress'];

                respond(
                    "success",
                    "Login successful!"
                );
            }
        }

        respond("error", "Invalid credentials or inactive account.");
    }

    else {
        respond("error", "Invalid request.");
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    respond(
        "error",
        "An unexpected error occurred. Please try again."
    );
}