<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, params: array<int, string>, handler: callable, guards: array<int, string>}> */
    private array $routes = [];

    /**
     * @param array<int, string> $guards
     */
    public function get(string $pattern, callable $handler, array $guards = []): void
    {
        $this->add('GET', $pattern, $handler, $guards);
    }

    /**
     * @param array<int, string> $guards
     */
    public function post(string $pattern, callable $handler, array $guards = []): void
    {
        $this->add('POST', $pattern, $handler, $guards);
    }

    /**
     * @param array<int, string> $guards
     */
    public function add(string $method, string $pattern, callable $handler, array $guards = []): void
    {
        $normalized = $pattern !== '/' && str_ends_with($pattern, '/')
            ? rtrim($pattern, '/')
            : $pattern;

        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $matches) use (&$params): string {
            $params[] = $matches[1];
            return '([^/]+)';
        }, $normalized);

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'params' => $params,
            'handler' => $handler,
            'guards' => $guards,
        ];
    }

    /**
     * @return array{handler: callable, params: array<string, string>, guards: array<int, string>}|null
     */
    public function match(string $method, string $path): ?array
    {
        $method = strtoupper($method);
        $normalized = $path !== '/' && str_ends_with($path, '/')
            ? rtrim($path, '/')
            : $path;

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['regex'], $normalized, $matches) === 1) {
                array_shift($matches);
                $params = [];
                foreach ($route['params'] as $index => $name) {
                    $params[$name] = urldecode((string) ($matches[$index] ?? ''));
                }

                return [
                    'handler' => $route['handler'],
                    'params' => $params,
                    'guards' => $route['guards'],
                ];
            }
        }

        return null;
    }
}
