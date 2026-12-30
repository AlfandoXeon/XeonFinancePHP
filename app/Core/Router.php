<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var list<array{method: string, pattern: string, regex: string, handler: callable|array}> */
    private array $routes = [];

    /** @var callable|null */
    private $notFoundHandler = null;

    public function get(string $path, callable|array $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    public function setNotFoundHandler(callable $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    private function addRoute(string $method, string $path, callable|array $handler): void
    {
        $normalized = '/' . trim($path, '/');
        if ($normalized === '') {
            $normalized = '/';
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $regex = '#^' . $regex . '$#';

        $this->routes[] = [
            'method' => $method,
            'pattern' => $normalized,
            'regex' => $regex,
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches) === 1) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$object, $methodName] = $handler;
                    $object->$methodName($request, $params);
                    return;
                }
                $handler($request, $params);
                return;
            }
        }

        http_response_code(404);
        if ($this->notFoundHandler !== null) {
            ($this->notFoundHandler)($request);
            return;
        }
        echo '404 Not Found';
    }
}
