<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    /** @var array<string, mixed> */
    private array $query;
    /** @var array<string, mixed> */
    private array $post;
    /** @var array<string, mixed> */
    private array $server;
    /** @var array<string, mixed> */
    private array $files;
    /** @var array<string, mixed> */
    private array $cookies;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     * @param array<string, mixed> $files
     * @param array<string, mixed> $cookies
     */
    private function __construct(array $query, array $post, array $server, array $files, array $cookies)
    {
        $this->query = $query;
        $this->post = $post;
        $this->server = $server;
        $this->files = $files;
        $this->cookies = $cookies;
    }

    public static function fromGlobals(): self
    {
        return new self($_GET, $_POST, $_SERVER, $_FILES, $_COOKIE);
    }

    public function method(): string
    {
        $method = strtoupper((string)($this->server['REQUEST_METHOD'] ?? 'GET'));
        return $method === '' ? 'GET' : $method;
    }

    public function path(): string
    {
        $rawPath = parse_url((string)($this->server['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($rawPath) && $rawPath !== '' ? $rawPath : '/';

        $scriptName = str_replace('\\', '/', (string)($this->server['SCRIPT_NAME'] ?? ''));
        $baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        if ($baseDir !== '' && $baseDir !== '.' && str_starts_with($path, $baseDir)) {
            $path = substr($path, strlen($baseDir));
            if ($path === '') {
                $path = '/';
            }
        }

        return '/' . ltrim($path, '/');
    }

    /**
     * @return array<string, mixed>
     */
    public function allQuery(): array
    {
        return $this->query;
    }

    /**
     * @return array<string, mixed>
     */
    public function allPost(): array
    {
        return $this->post;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        return $this->query[$key] ?? $default;
    }

    public function server(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function allFiles(): array
    {
        return $this->files;
    }

    /**
     * @return array<string, mixed>
     */
    public function allCookies(): array
    {
        return $this->cookies;
    }
}
