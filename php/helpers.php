<?php
// غيّري الاسم ده لو فولدر المشروع في htdocs اسمه غير Donora
const BASE_URL = '/Donora';

// عرض أي نص جاي من المستخدم بشكل آمن
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url)
{
    header('Location: ' . $url);
    exit;
}

// رسائل مؤقتة بتظهر مرة واحدة بعد الـ redirect
function flash_set(string $key, $value): void
{
    $_SESSION['flash'][$key] = $value;
}

function flash_get(string $key, $default = null)
{
    $value = $_SESSION['flash'][$key] ?? $default;
    unset($_SESSION['flash'][$key]);
    return $value;
}
