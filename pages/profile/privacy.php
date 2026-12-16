<?php
require __DIR__ . '/../../php/account.php';

$self    = BASE_URL . '/pages/profile/privacy.php';
$allowed = ['whatsapp', 'phone', 'email', 'website'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('errors', ['Your session expired. Please try again.']);
        redirect($self);
    }

    $posted   = $_POST['contactMethods'] ?? [];
    $methods  = array_values(array_intersect($allowed, is_array($posted) ? $posted : []));
    $waLink   = trim($_POST['whatsappLink'] ?? '');
    $showLast = isset($_POST['showLastActive']) ? 1 : 0;

    $errors = [];

    if (!$methods) {
        $errors[] = 'Please choose at least one contact method.';
    }

    if ($waLink !== '') {
        $isUsername = preg_match('/^@[A-Za-z0-9._]{2,50}$/', $waLink) === 1;
        $isLink     = mb_strlen($waLink) <= 255
            && preg_match('#^https://(wa\.me|api\.whatsapp\.com)/\S+$#i', $waLink) === 1
            && filter_var($waLink, FILTER_VALIDATE_URL) !== false;
        if (!$isUsername && !$isLink) {
            $errors[] = 'WhatsApp must be a username like @name or a wa.me link.';
        }
    }

    if ($errors) {
        flash_set('errors', $errors);
        flash_set('old', ['methods' => $methods, 'whatsappLink' => $waLink, 'showLast' => $showLast]);
        redirect($self);
    }

    try {
        $pdo->beginTransaction();

        $pdo->prepare('DELETE FROM user_contact_methods WHERE user_id = ?')->execute([$userId]);

        $ins = $pdo->prepare('INSERT INTO user_contact_methods (user_id, method, value) VALUES (?, ?, ?)');
        foreach ($methods as $method) {
            switch ($method) {
                case 'whatsapp': $value = $waLink !== '' ? $waLink : $user['phone']; break;
                case 'phone':    $value = $user['phone'];                          break;
                case 'email':    $value = $user['email'];                          break;
                default:         $value = null;                                    break; // website
            }
            $ins->execute([$userId, $method, $value]);
        }

        $pdo->prepare('UPDATE users SET show_last_active = ? WHERE id = ?')->execute([$showLast, $userId]);

        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Privacy update failed: ' . $ex->getMessage());
        flash_set('errors', ['Something went wrong. Please try again.']);
        redirect($self);
    }

    flash_set('success', 'Your privacy settings have been saved.');
    redirect($self);
}

// ---------- GET ----------
$old = flash_get('old', []);

if ($old) {
    $selected = $old['methods'];
    $waValue  = $old['whatsappLink'];
    $showLast = (int)$old['showLast'];
} else {
    $stmt = $pdo->prepare('SELECT method, value FROM user_contact_methods WHERE user_id = ?');
    $stmt->execute([$userId]);
    $rows     = $stmt->fetchAll();
    $selected = array_column($rows, 'method');
    $waValue  = '';
    foreach ($rows as $r) {
        // لو القيمة غير رقم التليفون يبقى المستخدم كاتب username/link
        if ($r['method'] === 'whatsapp' && $r['value'] !== null && $r['value'] !== $user['phone']) {
            $waValue = $r['value'];
        }
    }
    $showLast = (int)$user['show_last_active'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Donora | Privacy Settings</title>

    <!-- Bootstrap CSS -->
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


        /* ================= PRIVACY CONTAINER ================= */

        .privacy-container {
            width: 100%;
            max-width: 815px;
            margin: 32px auto;
            padding: 0 15px;
        }

        .privacy-card {
            background-color: #ffffff;
            padding: 22px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 10px 35px rgba(15, 23, 42, 0.05);
        }


        /* ================= TITLE ================= */

        .privacy-title {
            color: #1554a5;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 25px;
        }


        /* ================= FIELDSET ================= */

        .privacy-fieldset {
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .privacy-fieldset legend {
            float: none;
            width: auto;
            padding: 0 10px;
            font-size: 17px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 10px;
        }


        /* ================= CHECKBOXES ================= */

        .checkbox-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 20px;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-item label {
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            margin: 0;
        }

        .checkbox-item input {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #2563eb;
        }


        /* ================= INPUT ================= */

        .privacy-label {
            display: block;
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 10px;
        }

        .privacy-input {
            width: 100%;
            height: 48px;
            padding: 10px 13px;
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            font-size: 16px;
            margin-bottom: 15px;
            outline: none;
            transition: 0.2s;
        }

        .privacy-input:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
        }


        /* ================= DESCRIPTION ================= */

        .privacy-description {
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 0;
        }


        /* ================= LAST ACTIVE ================= */

        .last-active {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
        }

        .last-active input {
            width: 18px;
            height: 18px;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .last-active label {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
            cursor: pointer;
        }


        /* ================= INFO MESSAGE ================= */

        .info-message {
            background-color: #effaf7;
            border: 1px solid #d5e8e0;
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 30px;
            color: #0f766e;
            font-size: 15px;
        }

        .info-message i {
            margin-right: 8px;
        }


        /* ================= SAVE BUTTON ================= */

        .save-btn {
            width: 100%;
            height: 48px;
            background-color: #2563eb;
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .save-btn:hover {
            background-color: #1d4ed8;
        }


        /* ================= FOOTER ================= */

        .footer {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 35px 6%;
            margin-top: 50px;
        }

        .footer-logo {
            font-size: 26px;
            font-weight: 700;
            color: #1554a5;
        }

        .footer-logo i {
            color: #2563eb;
        }

        .footer p {
            color: #64748b;
            font-size: 16px;
        }

        .footer-links a {
            text-decoration: none;
            color: #64748b;
            margin: 0 10px;
            font-size: 16px;
        }

        .footer-links a:hover {
            color: #2563eb;
        }

        .social-links a {
            color: #64748b;
            font-size: 22px;
            margin: 0 8px;
            text-decoration: none;
        }

        .social-links a:hover {
            color: #2563eb;
        }

        .footer-bottom {
            border-top: 1px solid #cbd5e1;
            padding-top: 20px;
            margin-top: 25px;
            text-align: center;
            color: #64748b;
            font-size: 16px;
        }


        /* ================= RESPONSIVE ================= */

        @media (max-width: 768px) {

            .privacy-container {
                margin: 25px auto;
            }

            .privacy-card {
                padding: 20px;
            }

            .privacy-title {
                font-size: 23px;
            }

            .checkbox-group {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .privacy-fieldset {
                padding: 15px;
            }

            .footer {
                text-align: center;
            }

            .footer-links,
            .social-links {
                margin-top: 20px;
            }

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
<?php account_header(); account_tabs('privacy'); ?>
<!-- ================= PRIVACY FORM ================= -->
<main class="privacy-container">
    <div class="privacy-card">

        <h2 class="privacy-title">Privacy Settings</h2>

        <?= flash_box() ?>

        <form action="privacy.php" method="post">
            <?= csrf_field() ?>

            <!-- Contact Methods -->
            <fieldset class="privacy-fieldset">
                <legend>Available Contact Methods</legend>

                <div class="checkbox-group">

                    <div class="checkbox-item">
                        <input type="checkbox" id="whatsapp" name="contactMethods[]" value="whatsapp"
                               <?= in_array('whatsapp', $selected, true) ? 'checked' : '' ?>>
                        <label for="whatsapp">WhatsApp</label>
                    </div>

                    <div class="checkbox-item">
                        <input type="checkbox" id="phone" name="contactMethods[]" value="phone"
                               <?= in_array('phone', $selected, true) ? 'checked' : '' ?>>
                        <label for="phone">Phone Call</label>
                    </div>

                    <div class="checkbox-item">
                        <input type="checkbox" id="email" name="contactMethods[]" value="email"
                               <?= in_array('email', $selected, true) ? 'checked' : '' ?>>
                        <label for="email">Email</label>
                    </div>

                    <div class="checkbox-item">
                        <input type="checkbox" id="website" name="contactMethods[]" value="website"
                               <?= in_array('website', $selected, true) ? 'checked' : '' ?>>
                        <label for="website">Through Website</label>
                    </div>

                </div>

                <!-- WhatsApp Username -->
                <label for="whatsappLink" class="privacy-label">
                    Optional WhatsApp Username / Link
                </label>
                <input type="text" id="whatsappLink" name="whatsappLink" class="privacy-input"
                       maxlength="255" placeholder="@username or wa.me link"
                       value="<?= e($waValue) ?>">

                <p class="privacy-description">
                    If you choose phone or WhatsApp without a username/link,
                    your phone number will be shown to donors contacting you.
                </p>
            </fieldset>

            <!-- Last Active Status -->
            <div class="last-active">
                <input type="checkbox" id="showLastActive" name="showLastActive" <?= $showLast ? 'checked' : '' ?>>
                <label for="showLastActive">Show Last Active Status</label>
            </div>

            <!-- Information Message -->
            <div class="info-message">
                <i class="bi bi-info-circle"></i>
                Any contact method you don't select will not be displayed to visitors.
            </div>

            <!-- Save Button -->
            <button type="submit" class="save-btn">
                <i class="bi bi-check-circle"></i>
                Save Changes
            </button>

        </form>
    </div>
</main>

<?php account_footer(); ?>
</body>
</html>
