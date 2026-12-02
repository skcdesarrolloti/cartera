<?php

declare(strict_types=1);

$runController = require dirname(__DIR__) . '/app/bootstrap_controller.php';
$runController(\App\Controllers\ReporteIngresosAnioDetalleController::class);
