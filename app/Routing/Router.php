<?php

declare(strict_types=1);

namespace App\Routing;

final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $normalizedPath = $this->normalizePath($path);

        $handler = $this->routes[$method][$normalizedPath] ?? null;
        if ($handler === null && $normalizedPath !== '/') {
            $handler = $this->routes[$method]['/'] ?? null;
        }

        if ($handler === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Ruta no encontrada.';
            return;
        }

        $handler();
    }

    private function addRoute(string $method, string $path, callable $handler): void
    {
        $method = strtoupper($method);
        $normalizedPath = $this->normalizePath($path);
        $this->routes[$method][$normalizedPath] = $handler;
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '/';
        }

        $path = '/' . ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }
}
