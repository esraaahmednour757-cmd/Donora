<?php
// اعملي require للملف ده في أول أي ملف PHP
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// حطيها في أول أي صفحة محتاجة تسجيل دخول
function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect(BASE_URL . '/pages/auth/login.php');
    }
}
