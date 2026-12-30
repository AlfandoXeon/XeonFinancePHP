<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query,
        private readonly array $post,
        private readonly string $basePath = ''
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        $basePath = '';
        if ($scriptDir !== '' && $scriptDir !== '/') {
            if (str_starts_with($uri, $scriptDir)) {
                $basePath = $scriptDir;
                $uri = substr($uri, strlen($scriptDir));
            } else {
                // Support XAMPP root rewrite (/XeonFinancePHP -> /XeonFinancePHP/public/index.php)
                $parentDir = rtrim(dirname($scriptDir), '/');
                if ($parentDir !== '' && $parentDir !== '/' && str_starts_with($uri, $parentDir)) {
                    $basePath = $parentDir;
                    $uri = substr($uri, strlen($parentDir));
                }
            }
        }

        $path = '/' . trim($uri, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return new self($method, $path, $_GET, $_POST, $basePath);
    }

    public static function fake(string $method, string $path, array $query = [], array $post = []): self
    {
        $normalized = '/' . trim($path, '/');
        return new self(strtoupper($method), $normalized === '' ? '/' : $normalized, $query, $post, '');
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function allPost(): array
    {
        return $this->post;
    }

    public function allQuery(): array
    {
        return $this->query;
    }
}
