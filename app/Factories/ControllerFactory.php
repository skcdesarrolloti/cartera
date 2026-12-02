<?php

declare(strict_types=1);

namespace App\Factories;

use App\Http\Request;
use InvalidArgumentException;
use ReflectionClass;

final class ControllerFactory
{
  public function __construct(
    private Request $request
  ) {}

  public function create(string $controllerClass): object
  {
    if (!class_exists($controllerClass)) {
      throw new InvalidArgumentException('Controlador no encontrado: ' . $controllerClass);
    }

    $reflection = new ReflectionClass($controllerClass);
    if (!$reflection->isInstantiable()) {
      throw new InvalidArgumentException('Controlador no instanciable: ' . $controllerClass);
    }

    $constructor = $reflection->getConstructor();
    if ($constructor === null || $constructor->getNumberOfParameters() === 0) {
      return $reflection->newInstance();
    }

    $paramCount = $constructor->getNumberOfParameters();
    if ($paramCount === 1) {
      return $reflection->newInstance($this->request);
    }

    throw new InvalidArgumentException('Firma de constructor no soportada en controlador: ' . $controllerClass);
  }
}
