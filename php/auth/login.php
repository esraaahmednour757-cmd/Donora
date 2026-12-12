<?php
require __DIR__ . '/../session.php';
require __DIR__ . '/../db.php';

$loginUrl = BASE_URL . '/pages/auth/login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($loginUrl);
}

// الحقل بيقبل إيميل أو رقم تليفون
$identifier = trim($_POST['email'] ?? '');
$password   = $_POST['password'] ?? '';

if (strpos($identifier, '@') !== false) {
    $identifier = strtolower($identifier);
} else {
    $identifier = preg_replace('/[\s\-]/', '', $identifier);
}

$user = null;
if ($identifier !== '' && $password !== '') {
    $stmt = $pdo->prepare('SELECT id, password_hash, role FROM users WHERE email = ? OR phone = ? LIMIT 1');
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();
}

if ($user && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];

    $pdo->prepare('UPDATE users SET last_active_at = NOW() WHERE id = ?')->execute([$user['id']]);

    // غيّري الصفحة دي لما صفحة البروفايل تتعمل
    redirect(BASE_URL . '/pages/profile/profile.php');
}

flash_set('error', 'Incorrect email/phone or password.');
flash_set('old_identifier', $identifier);
redirect($loginUrl);
