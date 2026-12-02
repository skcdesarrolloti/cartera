<?php

declare(strict_types=1);

define('APP_HTTP_NO_SESSION', true);
$request = require dirname(__DIR__) . '/app/bootstrap_http.php';
$controller = new \App\Controllers\PingController($request);
$controller->handle();

