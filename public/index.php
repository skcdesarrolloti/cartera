<?php

declare(strict_types=1);

[$router, $request] = require dirname(__DIR__) . '/app/bootstrap.php';
$router->dispatch($request->method(), $request->path());
