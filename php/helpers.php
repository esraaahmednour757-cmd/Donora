<?php
const BASE_URL = '/Donora';

function e($value): string    //no payload
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url)
{
    header('Location: ' . $url);
    exit;
}

function flash_set(string $key, $value): void   // store flash msg
{
    $_SESSION['flash'][$key] = $value;
}

function flash_get(string $key, $default = null)
{
    $value = $_SESSION['flash'][$key] ?? $default;
    unset($_SESSION['flash'][$key]);  //remove msg from session
    return $value;
}
