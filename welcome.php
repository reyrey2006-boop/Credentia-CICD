<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Welcome | Credentia</title>

    <link rel="stylesheet" href="assets/welcome.css">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

</head>

<body>

    <header class="welcome-header">

        <a href="welcome.php" class="brand">
            <i data-lucide="layers"></i>
            CREDENTIA.
        </a>

        <div class="secure-label">
            <i data-lucide="shield-check"></i>
            Secure Portal
        </div>

    </header>

    <main class="welcome-main">

        <section class="welcome-intro">

            <span class="eyebrow">
                ACADEMIC CREDENTIAL MANAGEMENT SYSTEM
            </span>

            <h1>
                Your credentials.
                <span>Your future.</span>
            </h1>

            <p>
                Welcome to Credentia. Select your account
                type to continue to your workspace.
            </p>

        </section>

        <section class="role-grid">

            <!-- ALUMNI ACCESS -->

            <a href="login.php"
               class="role-card">

                <div class="role-icon">
                    <i data-lucide="graduation-cap"></i>
                </div>

                <span class="role-label">
                    STUDENT SERVICES
                </span>

                <h2>Alumni</h2>

                <p>
                    Request, track, and claim your
                    academic credentials conveniently.
                </p>

                <div class="role-features">

                    <span>
                        <i data-lucide="file-text"></i>
                        Document Requests
                    </span>

                    <span>
                        <i data-lucide="clock"></i>
                        Request Tracking
                    </span>

                    <span>
                        <i data-lucide="bell"></i>
                        Real-time Updates
                    </span>

                </div>

                <div class="role-action">

                    Continue as Alumni

                    <i data-lucide="arrow-right"></i>

                </div>

            </a>

            <!-- REGISTRAR ACCESS -->

            <a href="registrar/login.php"
               class="role-card">

                <div class="role-icon">
                    <i data-lucide="shield-check"></i>
                </div>

                <span class="role-label">
                    ADMINISTRATIVE SERVICES
                </span>

                <h2>Registrar</h2>

                <p>
                    Manage academic document requests,
                    schedules, and document releasing.
                </p>

                <div class="role-features">

                    <span>
                        <i data-lucide="files"></i>
                        Request Management
                    </span>

                    <span>
                        <i data-lucide="calendar-days"></i>
                        Claiming Schedules
                    </span>

                    <span>
                        <i data-lucide="layout-dashboard"></i>
                        Administrative Dashboard
                    </span>

                </div>

                <div class="role-action">

                    Continue as Registrar

                    <i data-lucide="arrow-right"></i>

                </div>

            </a>

        </section>

        <div class="security-note">

            <i data-lucide="lock-keyhole"></i>

            Protected and authorized access.

        </div>

    </main>

    <footer class="welcome-footer">

        &copy; 2026 Credentia.
        Academic Credential Services.

    </footer>

    <script>
        if (window.lucide) {
            lucide.createIcons();
        }
    </script>

</body>

</html>
