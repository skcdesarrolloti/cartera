<?php

declare(strict_types=1);

// API de cartera para Reportes gerenciales. Ver App\Controllers\ReportesApiController.
// Valida su propia clave (X-Reportes-Clave) antes de tocar la base de datos, por eso no exige
// la sesión de usuario de cartera ni la abre.
define('CARTERA_API_OWN_AUTH', true);
define('APP_HTTP_NO_SESSION', true);
require_once dirname(__DIR__, 3) . '/app/autoload.php';

$request = \App\Http\Request::fromGlobals();
(new \App\Controllers\ReportesApiController($request))->handle();
