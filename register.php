<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Credentia</title>

    <link rel="stylesheet" href="assets/theme.css">
</head>

<body class="registration-page">

<div class="registration-container">

    <!-- LEFT SIDEBAR -->
    <aside class="registration-sidebar">

        <div class="registration-brand">
            ◈ CREDENTIA.
        </div>

        <div class="registration-intro">
            <h1>Your journey<br>
                <span>starts here.</span>
            </h1>

            <p>Your academic records, one digital workspace.</p>
        </div>

        <div class="registration-steps">

            <div class="step active">
                <div class="step-number">01</div>
                <div>
                    <strong>Personal Information</strong>
                    <small>Tell us about yourself</small>
                </div>
            </div>

            <div class="step">
                <div class="step-number">02</div>
                <div>
                    <strong>Academic Information</strong>
                    <small>Your educational background</small>
                </div>
            </div>

            <div class="step">
                <div class="step-number">03</div>
                <div>
                    <strong>Account Security</strong>
                    <small>Secure your account</small>
                </div>
            </div>

        </div>

        <div class="registration-footer">
            Already have an account?
            <a href="login.php">Sign in</a>
        </div>

    </aside>

    <!-- RIGHT SIDE -->
    <main class="registration-content">

        <div id="stepLabel">STEP 01 / 03</div>

        <div class="registration-progress">
            <div id="progressBar"></div>
        </div>

        <form id="registerForm" method="post">

            <!-- STEP 1 -->
            <section class="form-step active">

                <h2>Personal information.</h2>

                <p>Let's start with your basic information.</p>

                <div class="reg-field">
                    <label for="idno">ID Number</label>

                    <input type="text"
                        id="idno"
                        name="idno"
                        placeholder="Enter your student ID"
                        required>

                    <small id="idno_error"></small>
                </div>

                <div class="reg-field">
                    <label for="fullname">Full Name</label>

                    <input type="text"
                        id="fullname"
                        name="fullname"
                        placeholder="Enter your full name"
                        required>

                    <small id="fullname_error"></small>
                </div>

                <div class="reg-field">
                    <label for="bdate">Birth Date</label>

                    <input type="date"
                        id="bdate"
                        name="bdate"
                        required>

                    <small id="bdate_error"></small>
                </div>

                <div class="registration-actions">

                    <button type="button" class="next-step">
                        Continue →
                    </button>

                </div>

            </section>

            <!-- STEP 2 -->
            <section class="form-step">

                <h2>Academic information.</h2>

                <p>Tell us about your educational background.</p>

                <div class="reg-field">
                    <label for="yeargraduated">
                        Year Graduated
                    </label>

                    <input type="text"
                        id="yeargraduated"
                        name="yeargraduated"
                        maxlength="4"
                        pattern="[0-9]{4}"
                        placeholder="Example: 2026"
                        required>

                    <small id="yeargraduated_error"></small>
                </div>

                <div class="reg-field">
                    <label for="programcode">
                        Program Code
                    </label>

                    <input type="text"
                        id="programcode"
                        name="programcode"
                        placeholder="Example: BSIT"
                        required>

                    <small id="programcode_error"></small>
                </div>

                <div class="registration-actions">

                    <button type="button" class="prev-step">
                        ← Previous
                    </button>

                    <button type="button" class="next-step">
                        Continue →
                    </button>

                </div>

            </section>

            <!-- STEP 3 -->
            <section class="form-step">

                <h2>Account security.</h2>

                <p>Create your secure digital account.</p>

                <div class="reg-field">
                    <label for="emailaddress">
                        Email Address
                    </label>

                    <input type="email"
                        id="emailaddress"
                        name="emailaddress"
                        placeholder="Enter your email address"
                        required>

                    <small id="emailaddress_error"></small>
                </div>

                <div class="reg-field">
                    <label for="password">Password</label>

                    <div class="reg-password-wrapper">

                        <input type="password"
                            id="password"
                            name="password"
                            placeholder="At least 8 characters"
                            autocomplete="new-password"
                            minlength="8"
                            required>

                        <button type="button" id="togglePassword">
                            Show
                        </button>

                    </div>

                    <small id="password_error"></small>
                </div>

                <div class="reg-field">

                    <label for="confirmPassword">
                        Confirm Password
                    </label>

                    <input type="password"
                        id="confirmPassword"
                        placeholder="Re-enter your password"
                        autocomplete="new-password"
                        required>

                </div>

                <div id="message" role="status"></div>

                <div class="registration-actions">

                    <button type="button" class="prev-step">
                        ← Previous
                    </button>

                    <button type="submit" id="registerbtn">
                        Create Account →
                    </button>

                </div>

            </section>

        </form>

    </main>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/script.js"></script>

</body>
</html>
