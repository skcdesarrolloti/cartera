<?php
declare(strict_types=1);

function logoutStartSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

logoutStartSession();
unset($_SESSION['cartera_auth']);
session_regenerate_id(true);

$base = '';
$script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
if ($script !== '') {
    $norm = str_replace('\\', '/', $script);
    $idx = stripos($norm, '/public/');
    if ($idx !== false) {
        $base = rtrim(substr($norm, 0, $idx + 7), '/');
    } elseif (substr($norm, -7) === '/public') {
        $base = rtrim($norm, '/');
    } else {
        $dir = rtrim((string)dirname($norm), '/');
        if ($dir !== '' && $dir !== '.') $base = $dir;
    }
}

$next = trim((string)($_GET['next'] ?? ''));
if ($next === '' || $next[0] !== '/') {
    $next = ($base !== '' ? $base : '') . '/login.php';
}

header('Location: ' . $next);
exit;
