<?php

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/autoload.php';

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$request = \App\Http\Request::fromGlobals();
$controller = new \App\Controllers\WaccSupuestosApiController($request);
$controller->handle();
