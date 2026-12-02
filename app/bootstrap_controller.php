<?php

declare(strict_types=1);

$request = require __DIR__ . '/bootstrap_http.php';
$factory = new \App\Factories\ControllerFactory(
  $request
);

return static function (string $controllerClass) use ($factory): void {
  $controller = $factory->create($controllerClass);
  if (!method_exists($controller, 'handle')) {
    throw new RuntimeException('El controlador no expone el metodo handle(): ' . $controllerClass);
  }
  $controller->handle();
};
