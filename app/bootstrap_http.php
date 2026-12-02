<?php

declare(strict_types=1);

require_once __DIR__ . '/autoload.php';

$skipSession = defined('APP_HTTP_NO_SESSION') && APP_HTTP_NO_SESSION === true;
if (!$skipSession && PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] === '') {
    $_SERVER['REQUEST_METHOD'] = 'GET';
}
if (!isset($_SERVER['REQUEST_URI']) || $_SERVER['REQUEST_URI'] === '') {
    $_SERVER['REQUEST_URI'] = '/';
}
if (!isset($_SERVER['SCRIPT_NAME']) || $_SERVER['SCRIPT_NAME'] === '') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}

return \App\Http\Request::fromGlobals();
