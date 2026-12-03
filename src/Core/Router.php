<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:callable}> */
    private array $routes = [];

    /** @var callable|null */
    private $fallback = null;

    public function fallback(callable $handler): void
    {
        $this->fallback = $handler;
    }

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function any(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, callable $handler): void
    {
        $pattern = preg_replace('#\{[a-zA-Z_]+\}#', '([^/]+)', trim($path, '/'));

        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

        // Aplikasi bisa berada di subfolder (/admin, /api): buang dulu
        // awalannya supaya pola rute tetap ditulis dari akar aplikasi.
        $prefix = defined('BASE_URL') ? BASE_URL : '';

        if ($prefix !== '' && ($uri === $prefix || str_starts_with($uri, $prefix . '/'))) {
            $uri = substr($uri, strlen($prefix));
        }

        $uri = trim($uri, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches) === 1) {
                array_shift($matches);
                ($route['handler'])(...$matches);

                return;
            }
        }

        if ($this->fallback !== null) {
            ($this->fallback)();
        }

        http_response_code(404);
        echo 'Halaman tidak ditemukan.';
    }
}
