<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Sign In | Credentia</title>

    <link rel="stylesheet" href="assets/theme.css">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
</head>

<body>

<main class="auth-layout">

    <!-- LEFT BRANDING SECTION -->
    <section class="brand-panel">

        <div class="brand">
            <div class="brand-icon">
                <i data-lucide="layers"></i>
            </div>
            CREDENTIA.
        </div>

        <div class="hero-content">

            <span class="eyebrow">
                The future of academic services
            </span>

            <h1>
                Your credentials.<br>
                <span class="gradient-text">
                    Reimagined.
                </span>
            </h1>

            <p>
                Request, track and access your academic
                documents in one seamless digital
                experience.
            </p>

        </div>

        <div class="brand-footer">
            DIGITAL ACADEMIC SERVICES &bull; 2026
        </div>

    </section>

    <!-- RIGHT LOGIN SECTION -->
    <section class="form-panel">

        <div class="auth-card">

            <span class="eyebrow">
                Your digital workspace
            </span>

            <h2>Welcome back.</h2>

            <p class="subtitle">
                Sign in to continue to your account.
            </p>

            <div id="loginMessage" role="status"></div>

            <form id="loginForm" method="post">

                <div class="field">

                    <label for="loginemail">
                        Email address
                    </label>

                    <div class="input-wrapper">

                        <i data-lucide="mail"></i>

                        <input
                            type="email"
                            id="loginemail"
                            name="emailaddress"
                            placeholder="Enter your email address"
                            autocomplete="email"
                            required>

                    </div>

                </div>

                <div class="field">

                    <label for="loginpassword">
                        Password
                    </label>

                    <div class="input-wrapper">

                        <i data-lucide="lock-keyhole"></i>

                        <input
                            type="password"
                            id="loginpassword"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required>

                        <button
                            type="button"
                            class="icon-button"
                            id="togglePassword"
                            aria-label="Show password"
                            aria-pressed="false">

                            <i data-lucide="eye"></i>

                        </button>

                    </div>

                </div>

                <button type="submit"
                        class="primary-btn"
                        id="loginbtn">

                    Sign in
                    <i data-lucide="arrow-right"></i>

                </button>

            </form>

            <div class="auth-footer"><a href="welcome.php">Back to portal selection</a></div>
            <div class="auth-footer">

                New here?

                <a href="register.php">
                    Create an account
                </a>

            </div>

        </div>

    </section>

</main>

<script>
    if (window.lucide) {
        lucide.createIcons();
    }

    const password = document.getElementById(
        'loginpassword'
    );

    const toggle = document.getElementById(
        'togglePassword'
    );

    toggle.addEventListener('click', function () {

        const hidden = password.type === 'password';

        password.type = hidden ? 'text' : 'password';

        toggle.setAttribute(
            'aria-label',
            hidden ? 'Hide password' : 'Show password'
        );

        toggle.setAttribute(
            'aria-pressed',
            String(hidden)
        );

        toggle.innerHTML = hidden
            ? '<i data-lucide="eye-off"></i>'
            : '<i data-lucide="eye"></i>';

        if (window.lucide) {
            lucide.createIcons();
        }

    });


document.getElementById('loginForm')
    .addEventListener('submit', async function (e) {

        e.preventDefault();

        const email = document.getElementById(
            'loginemail'
        ).value.trim();

        const password = document.getElementById(
            'loginpassword'
        ).value;

        const message = document.getElementById(
            'loginMessage'
        );

        const button = document.getElementById(
            'loginbtn'
        );

        const originalText = button.innerHTML;

        message.style.color = '#c084fc';
        message.textContent = 'Signing in...';

        button.disabled = true;
        button.textContent = 'Please wait...';

        try {

            const response = await fetch(
                'api/api_controller.php',
                {
                    method: 'POST',

                    body: new URLSearchParams({
                        login: '1',
                        emailaddress: email,
                        password: password
                    })
                }
            );

            const result = await response.json();

            if (result.status === 'success') {

                message.style.color = '#86efac';

                message.textContent =
                    'Login successful! Redirecting...';

                setTimeout(function () {

                    window.location.href = 'request.php';

                }, 1000);

            } else {

                message.style.color = '#f87171';

                message.textContent =
                    result.message || 'Invalid credentials.';

                button.disabled = false;
                button.innerHTML = originalText;

                if (window.lucide) {
                    lucide.createIcons();
                }
            }

        } catch (error) {

            message.style.color = '#f87171';

            message.textContent =
                'Server error. Please try again.';

            button.disabled = false;
            button.innerHTML = originalText;

            if (window.lucide) {
                lucide.createIcons();
            }

            console.error(error);
        }

    });

</script>

</body>
</html>
