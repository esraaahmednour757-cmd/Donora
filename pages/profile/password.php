<?php
require __DIR__ . '/../../php/account.php';

$self = BASE_URL . '/pages/profile/password.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('errors', ['Your session expired. Please try again.']);
        redirect($self);
    }

    $current = $_POST['currentPassword'] ?? '';
    $new     = $_POST['newPassword'] ?? '';
    $confirm = $_POST['confirmPassword'] ?? '';

    $errors = [];

    if (!password_verify($current, $user['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    }
    if (strlen($new) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    }
    if ($current !== '' && $new === $current) {
        $errors[] = 'New password must be different from the current one.';
    }

    if ($errors) {
        flash_set('errors', $errors);
        redirect($self);
    }

    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);

    session_regenerate_id(true);

    flash_set('success', 'Your password has been changed successfully.');
    redirect($self);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Donora | Change Password</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>

        /* ================= GENERAL ================= */

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f8ff;
            color: #1e293b;
            margin: 0;
            min-height: 100vh;
        }


        /* ================= PASSWORD FORM ================= */

        .password-container {
            width: 100%;
            max-width: 795px;
            margin: 32px auto;
            padding: 0 15px;
        }

        .password-card {
            background-color: #ffffff;
            padding: 22px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 10px 35px rgba(15, 23, 42, 0.05);
        }


        /* Title */

        .password-card h2 {
            color: #1554a5;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 25px;
        }


        /* Labels */

        .password-card label {
            display: block;
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 10px;
        }


        /* Inputs */

        .password-card .form-control {
            width: 100%;
            height: 48px;
            padding: 10px 13px;
            font-size: 16px;
            color: #1e293b;
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            margin-bottom: 20px;
            background-color: #ffffff;
        }

        .password-card .form-control:focus {
            border-color: #86b7fe;
            outline: none;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
        }


        /* Button */

        .change-password-btn {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 8px;
            background-color: #2563eb;
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .change-password-btn:hover {
            background-color: #1d4ed8;
        }


        
        

    </style>

<link rel="stylesheet" href="../../css/layout.css">
<style>
        .flash{margin:0 0 18px;padding:12px 16px;border-radius:8px;font-size:14px;line-height:1.5;font-family:Arial,Helvetica,sans-serif}
        .flash-error{background:#FDECEA;color:#B71C1C;border:1px solid #F5C6CB}
        .flash-success{background:#E8F5E9;color:#1B5E20;border:1px solid #C8E6C9}
        .flash ul{margin:0;padding-left:18px}
</style>
</head>

<body>
<?php account_header(); account_tabs('password'); ?>
    <!-- ================= PASSWORD FORM ================= -->

    <main class="password-container">

        <div class="password-card">

            <h2>Change Password</h2>

            <?= flash_box() ?>

            <form action="password.php" method="post" autocomplete="off">
                <?= csrf_field() ?>

                <!-- Current Password -->
                <div class="form-group">
                    <label for="currentPassword">Current Password</label>
                    <input type="password" class="form-control" id="currentPassword"
                           name="currentPassword" autocomplete="current-password" required>
                </div>

                <!-- New Password -->
                <div class="form-group">
                    <label for="newPassword">New Password</label>
                    <input type="password" class="form-control" id="newPassword"
                           name="newPassword" minlength="8" autocomplete="new-password" required>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label for="confirmPassword">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirmPassword"
                           name="confirmPassword" minlength="8" autocomplete="new-password" required>
                </div>

                <!-- Button -->
                <button type="submit" class="change-password-btn">
                    <i class="bi bi-shield-lock"></i>
                    Change Password
                </button>

            </form>

        </div>

    </main>

<?php account_footer(); ?>
</body>

</html>
