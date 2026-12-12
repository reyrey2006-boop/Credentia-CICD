<?php
session_start();

require_once __DIR__ . '/../api/db_connection.php';


$error = '';

if (empty($_SESSION['registrar_csrf'])) {
    $_SESSION['registrar_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['emailaddress'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals(
        $_SESSION['registrar_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {

        $error = "Invalid request. Please refresh the page.";

    } elseif ($email === '' || $password === '') {

        $error = "Please complete all fields.";

    } else {

        try {

            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $conn = Database::getInstance()
                ->getConnection();

            $stmt = $conn->prepare(
                "SELECT registrarid, fullname,
                        emailaddress, password, status
                 FROM registrar
                 WHERE emailaddress = ?
                 LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();
            $registrar = $result->fetch_assoc();

            if (
                $registrar &&
                password_verify(
                    $password,
                    $registrar['password']
                ) &&
                (int)$registrar['status'] === 1
            ) {

                session_regenerate_id(true);

                unset(
                    $_SESSION['userid'],
                    $_SESSION['fullname'],
                    $_SESSION['emailaddress'],
                    $_SESSION['csrf_token'],
                    $_SESSION['claim_csrf'],
                    $_SESSION['notification_csrf'],
                    $_SESSION['password_csrf'],
                    $_SESSION['registrar_csrf']
                );

                $_SESSION['registrar_csrf'] = bin2hex(random_bytes(32));

                $_SESSION['registrarid'] =
                    $registrar['registrarid'];

                $_SESSION['registrar_fullname'] =
                    $registrar['fullname'];

                $_SESSION['registrar_email'] =
                    $registrar['emailaddress'];

                header("Location: index.php");
                exit;

            } else {

                $error = "Invalid credentials or inactive account.";

            }

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $error = "Database or server error.";

        }

    }

}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Registrar Access | Credentia</title>

    <link rel="stylesheet" href="../assets/theme.css">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

</head>

<body>

<main class="auth-layout">

    <section class="brand-panel">

        <div class="brand">
            <div class="brand-icon">
                <i data-lucide="layers"></i>
            </div>
            CREDENTIA.
        </div>

        <div class="hero-content">

            <span class="eyebrow">
                ADMINISTRATIVE WORKSPACE
            </span>

            <h1>
                Academic services.<br>

                <span class="gradient-text">
                    Simplified.
                </span>
            </h1>

            <p>
                Manage document requests, review academic
                credentials, and deliver efficient
                registrar services.
            </p>

        </div>

        <div class="brand-footer">
            CREDENTIA &bull; REGISTRAR PORTAL
        </div>

    </section>

    <section class="form-panel">

        <div class="auth-card">

            <span class="eyebrow">
                AUTHORIZED PERSONNEL ONLY
            </span>

            <h2>Registrar Access.</h2>

            <p class="subtitle">
                Sign in to your administrative workspace.
            </p>

            <?php if ($error !== ''): ?>

                <p style="color:#f87171;">
                    <?= htmlspecialchars($error) ?>
                </p>

            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['registrar_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="field">

                    <label for="emailaddress">
                        Email address
                    </label>

                    <div class="input-wrapper">

                        <i data-lucide="mail"></i>

                        <input
                            type="email"
                            id="emailaddress"
                            name="emailaddress"
                            placeholder="Enter your staff email"
                            autocomplete="username"
                            required>

                    </div>

                </div>

                <div class="field">

                    <label for="password">
                        Password
                    </label>

                    <div class="input-wrapper">

                        <i data-lucide="lock-keyhole"></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required>

                    </div>

                </div>

                <button type="submit"
                        class="primary-btn">

                    Access Workspace

                    <i data-lucide="arrow-right"></i>

                </button>

            </form>

            <div class="auth-footer">

                <a href="../welcome.php">
                    Back to portal selection
                </a>

            </div>

        </div>

    </section>

</main>

<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>

</body>
</html>