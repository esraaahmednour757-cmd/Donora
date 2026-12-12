<?php
require __DIR__ . '/../../php/session.php';
require __DIR__ . '/../../php/db.php';

$errors = flash_get('errors', []);
$old    = flash_get('old', []);

$governorates = $pdo->query('SELECT id, name FROM governorates ORDER BY name')->fetchAll();
$bloodTypes   = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$oldMethods   = (array)($old['contactMethod'] ?? []);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Donora | Create Account</title>

    <!-- Main Website CSS -->
    <link rel="stylesheet" href="../../css/auth-base.css">

    <!-- Signup Page CSS -->
    <link rel="stylesheet" href="../../css/signup.css">
<link rel="stylesheet" href="../../css/layout.css">
</head>

<body>

    <!-- Header -->
    <header class="d-header"><a class="d-logo" href="../../index.html"><img src="../../images/logo.jpg" alt="Donora logo"><span>Donora</span></a><nav class="d-nav"><a href="../../index.html">Home</a><a href="../donation/find-donors.html">Find Donors</a><a href="../donation/requests.html">Blood Requests</a><a href="../articles/why-donate.html">Why Donate?</a><a href="../articles/articles.html">Medical Articles</a><a href="../profile/summary.html">My Account</a></nav><div class="d-actions"><a class="d-register" href="create-account.php">Create Account</a><a class="d-login" href="login.php">Login</a></div></header>

    <!-- Signup Form -->
    <main class="signup-main">

        <section class="signup-section">

            <div class="signup-card">

                <h1>Create Account</h1>

                <p class="signup-description">
                    Join Donora and help save lives.
                </p>

                <?php if ($errors): ?>
                    <div class="signup-errors" role="alert">
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="../../php/auth/register.php" method="post" enctype="multipart/form-data">

                    <!-- Full Name -->
                    <div class="signup-form-group">
                        <label for="name">Full Name</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="Enter your full name"
                            autocomplete="name"
                            value="<?= e($old['name'] ?? '') ?>"
                            required>
                    </div>

                    <!-- Email -->
                    <div class="signup-form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email"
                            autocomplete="email"
                            value="<?= e($old['email'] ?? '') ?>"
                            required>
                    </div>

                    <!-- Passwords -->
                    <div class="signup-form-row">

                        <div class="signup-form-group">
                            <label for="password">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="new-password"
                                minlength="8"
                                required>
                        </div>

                        <div class="signup-form-group">
                            <label for="confirmPassword">Confirm Password</label>
                            <input
                                type="password"
                                id="confirmPassword"
                                name="confirmPassword"
                                placeholder="Confirm your password"
                                autocomplete="new-password"
                                minlength="8"
                                required>
                        </div>

                    </div>

                    <!-- Phone -->
                    <div class="signup-form-group">
                        <label for="phone">Phone Number</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder="Enter your phone number"
                            autocomplete="tel"
                            value="<?= e($old['phone'] ?? '') ?>"
                            required>
                    </div>

                    <!-- Blood Type -->
                    <div class="signup-form-group">
                        <label for="bloodType">Blood Type</label>

                        <select id="bloodType" name="bloodType" required>
                            <option value="">Select your blood type</option>
                            <?php foreach ($bloodTypes as $bt): ?>
                                <option value="<?= e($bt) ?>" <?= ($old['bloodType'] ?? '') === $bt ? 'selected' : '' ?>><?= e($bt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Governorate (loaded from the database) -->
                    <div class="signup-form-group">
                        <label for="governorate">Governorate</label>

                        <select id="governorate" name="governorate" required>
                            <option value="">Select governorate</option>
                            <?php foreach ($governorates as $g): ?>
                                <option value="<?= (int)$g['id'] ?>" <?= (int)($old['governorate'] ?? 0) === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- City -->
                    <div class="signup-form-group">
                        <label for="city">City / Center</label>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            placeholder="Enter your city or center"
                            value="<?= e($old['city'] ?? '') ?>"
                            required>
                    </div>

                    <!-- Profile Picture -->
                    <div class="signup-form-group">
                        <label for="photo">Profile Picture (Optional)</label>
                        <input
                            type="file"
                            id="photo"
                            name="photo"
                            accept="image/*">
                    </div>

                    <!-- Preferred Contact Method -->
                    <fieldset class="signup-contact-group">
                        <legend>Preferred Contact Method</legend>

                        <label class="signup-check">
                            <input
                                type="checkbox"
                                name="contactMethod[]"
                                value="WhatsApp"
                                <?= in_array('WhatsApp', $oldMethods, true) ? 'checked' : '' ?>>
                            <span>WhatsApp</span>
                        </label>

                        <label class="signup-check">
                            <input
                                type="checkbox"
                                name="contactMethod[]"
                                value="Email"
                                <?= in_array('Email', $oldMethods, true) ? 'checked' : '' ?>>
                            <span>Email</span>
                        </label>

                        <label class="signup-check">
                            <input
                                type="checkbox"
                                name="contactMethod[]"
                                value="Phone Call"
                                <?= in_array('Phone Call', $oldMethods, true) ? 'checked' : '' ?>>
                            <span>Phone Call</span>
                        </label>
                    </fieldset>

                    <!-- Terms -->
                    <label class="signup-check signup-agreement">
                        <input type="checkbox" name="terms" required>
                        <span>I agree to the Terms and Conditions</span>
                    </label>

                    <!-- Privacy -->
                    <label class="signup-check signup-agreement">
                        <input type="checkbox" name="privacy" required>
                        <span>I agree to the Privacy Policy</span>
                    </label>

                    <!-- Submit -->
                    <button type="submit" class="signup-submit">
                        Create Account
                    </button>

                    <p class="signup-login-text">
                        Already have an account?
                        <a href="login.php">Login</a>
                    </p>

                </form>

            </div>

        </section>

    </main>

    <!-- Footer -->
    <footer class="d-footer"><a class="d-logo" href="../../index.html"><img src="../../images/logo.jpg" alt="Donora logo"><span>Donora</span></a><p>Connecting donors and patients to save lives.</p><small>© 2026 Donora. All rights reserved.</small></footer>

</body>
</html>
