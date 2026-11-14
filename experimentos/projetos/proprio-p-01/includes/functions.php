<?php

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function take_flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function asset_version(string $file): string
{
    $path = __DIR__ . '/../public/' . $file;
    return is_file($path) ? substr(md5((string) filemtime($path)), 0, 8) : 'dev';
}

function format_date(string $date): string
{
    $time = strtotime($date);
    return $time === false ? '-' : date('d/m/Y H:i', $time);
}
