<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap_http.php';

$controller = new \App\Controllers\CuentaPerfilConfigController(\App\Http\Request::capture());
$controller->handle();

