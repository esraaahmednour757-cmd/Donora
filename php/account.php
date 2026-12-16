<?php
// اعملي require للملف ده في أول أي صفحة من صفحات الحساب (pages/profile/*.php)
// بيعمل: session + db + require_login + تحميل بيانات المستخدم في $user
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';

date_default_timezone_set('Africa/Cairo');

require_login();

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT u.*, g.name AS governorate_name
       FROM users u
       JOIN governorates g ON g.id = u.governorate_id
      WHERE u.id = ? LIMIT 1'
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    // الحساب اتمسح أو السيشن قديمة
    $_SESSION = [];
    session_destroy();
    redirect(BASE_URL . '/pages/auth/login.php');
}

// لو فترة "Stop Availability" خلصت، رجّعي المستخدم متاح تلقائيًا
if ((int)$user['is_available'] === 0
    && $user['unavailable_until'] !== null
    && $user['unavailable_until'] < date('Y-m-d')) {
    $pdo->prepare('UPDATE users SET is_available = 1, unavailable_until = NULL WHERE id = ?')
        ->execute([$userId]);
    $user['is_available']      = 1;
    $user['unavailable_until'] = null;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

// ---------- رسائل النجاح / الأخطاء ----------
function flash_box(): string
{
    $html    = '';
    $success = flash_get('success');
    $errors  = flash_get('errors', []);

    if ($success) {
        $html .= '<div class="flash flash-success" role="status">' . e($success) . '</div>';
    }
    if ($errors) {
        $html .= '<div class="flash flash-error" role="alert"><ul>';
        foreach ((array)$errors as $err) {
            $html .= '<li>' . e($err) . '</li>';
        }
        $html .= '</ul></div>';
    }
    return $html;
}

// ---------- الهيدر والفوتر المشتركين ----------
function account_header(): void
{
    $b = BASE_URL;
    echo <<<HTML
<header class="d-header"><a class="d-logo" href="{$b}/index.php"><img src="{$b}/images/logo.jpg" alt="Donora logo"><span>Donora</span></a><nav class="d-nav"><a href="{$b}/index.php">Home</a><a href="{$b}/pages/donation/find-donors.php">Find Donors</a><a href="{$b}/pages/donation/requests.php">Blood Requests</a><a href="{$b}/pages/articles/why-donate.php">Why Donate?</a><a href="{$b}/pages/articles/articles.php">Medical Articles</a><a href="{$b}/pages/profile/summary.php" class="active">My Account</a></nav><div class="d-actions"><a class="d-login" href="{$b}/php/auth/logout.php">Logout</a></div></header>
HTML;
}

function account_footer(): void
{
    $b = BASE_URL;
    echo <<<HTML
<footer class="d-footer"><a class="d-logo" href="{$b}/index.php"><img src="{$b}/images/logo.jpg" alt="Donora logo"><span>Donora</span></a><p>Connecting donors and patients to save lives.</p><small>© 2026 Donora. All rights reserved.</small></footer>
HTML;
}
// ---------- شريط التنقل بين صفحات الحساب ----------
// استخدمي: account_tabs('summary') بعد account_header() في كل صفحة بروفايل
function account_tabs(string $active): void
{
    $tabs = [
        'summary'       => ['Overview',      'summary.php'],
        'profile'       => ['Profile',       'profile.php'],
        'password'      => ['Password',      'password.php'],
        'privacy'       => ['Privacy',       'privacy.php'],
        'availability'  => ['Availability',  'availability.php'],
        'last-donation' => ['Last Donation', 'last-donation.php'],
        'my-requests'   => ['My Requests',   'my-requests.php'],
    ];
    $base = BASE_URL . '/pages/profile/';

    echo '<style>
.acct-tabs{display:flex;justify-content:center;flex-wrap:wrap;gap:10px;padding:22px 15px 6px;font-family:Arial,Helvetica,sans-serif}
.acct-tabs a{background:#fff;border:1px solid #E2E8F0;border-radius:30px;padding:9px 16px;font-size:14px;color:#263238;text-decoration:none;transition:.2s}
.acct-tabs a:hover{color:#1565C0;border-color:#1565C0}
.acct-tabs a.active{background:#E3F2FD;color:#1565C0;border-color:#1565C0;font-weight:600}
</style><nav class="acct-tabs">';

    foreach ($tabs as $key => [$label, $file]) {
        $cls = ($key === $active) ? ' class="active"' : '';
        echo '<a href="' . e($base . $file) . '"' . $cls . '>' . e($label) . '</a>';
    }
    echo '</nav>';
}
