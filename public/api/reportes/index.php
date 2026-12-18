<?php

declare(strict_types=1);

// API de cartera para Reportes gerenciales. Ver App\Controllers\ReportesApiController.
require_once dirname(__DIR__, 3) . '/app/autoload.php';

$request = \App\Http\Request::fromGlobals();
(new \App\Controllers\ReportesApiController($request))->handle();
