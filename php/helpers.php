<?php
// بيحسب مسار المشروع لوحده أيًا كان مكانه في htdocs
$root    = str_replace('\\', '/', dirname(__DIR__));
$docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/');
define('BASE_URL', str_replace(' ', '%20', substr($root, strlen($docRoot))));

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