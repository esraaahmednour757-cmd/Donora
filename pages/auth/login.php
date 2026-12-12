<?php
require __DIR__ . '/../../php/session.php';

$error      = flash_get('error');
$success    = flash_get('success');
$oldId      = flash_get('old_identifier', '');
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Donora | Login</title>

    <link rel="stylesheet" href="../../css/auth-base.css">
    <link rel="stylesheet" href="../../css/login.css">
<link rel="stylesheet" href="../../css/layout.css">
</head>

<body>

    <!-- Header -->
    <header class="d-header"><a class="d-logo" href="../../index.html"><img src="../../images/logo.jpg" alt="Donora logo"><span>Donora</span></a><nav class="d-nav"><a href="../../index.html">Home</a><a href="../donation/find-donors.html">Find Donors</a><a href="../donation/requests.html">Blood Requests</a><a href="../articles/why-donate.html">Why Donate?</a><a href="../articles/articles.html">Medical Articles</a><a href="../profile/summary.html">My Account</a></nav><div class="d-actions"><a class="d-register" href="create-account.php">Create Account</a><a class="d-login" href="login.php">Login</a></div></header>


    <!-- Login Content -->
    <main class="login-main">

        <section class="login-section">

            <div class="login-card">

                <h1>Welcome Back!</h1>

                <p class="login-description">
                    Login to your Donora account
                </p>

                <?php if ($success): ?>
                    <p class="login-success" role="status"><?= e($success) ?></p>
                <?php endif; ?>

                <?php if ($error): ?>
                    <p class="login-error" role="alert"><?= e($error) ?></p>
                <?php endif; ?>

                <form action="../../php/auth/login.php" method="post">

                    <div class="login-form-group">
                        <label for="email">
                            Email Address or Phone Number
                        </label>

                        <input
                            type="text"
                            id="email"
                            name="email"
                            placeholder="Enter your email or phone number"
                            autocomplete="username"
                            value="<?= e($oldId) ?>"
                            required
                        >
                    </div>

                    <div class="login-form-group">
                        <label for="password">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <div class="forgot-password">
                        <a href="#">
                            Forgot Password?
                        </a>
                    </div>

                    <button type="submit" class="login-submit">
                        Login
                    </button>

                    <p class="signup-text">
                        New User?
                        <a href="create-account.php">Create Account</a>
                    </p>

                </form>

            </div>

        </section>

    </main>


    <!-- Footer -->
    <footer class="d-footer"><a class="d-logo" href="../../index.html"><img src="../../images/logo.jpg" alt="Donora logo"><span>Donora</span></a><p>Connecting donors and patients to save lives.</p><small>© 2026 Donora. All rights reserved.</small></footer>

</body>
</html>
