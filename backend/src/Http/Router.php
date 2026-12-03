<?php

declare(strict_types=1);

namespace App\Http;

use App\Exceptions\ApiException;

/**
 * REST router supporting {param} placeholders and declarative route security metadata.
 */
final class Router
{
    /** @var list<array{method: string, pattern: string, handler: callable, options: array<string, mixed>}> */
    private array $routes = [];

    /** @var callable(Request, array<string, mixed>, callable): void|null */
    private $guard = null;

    /** @param callable(Request, array<string, mixed>, callable): void $guard */
    public function setGuard(callable $guard): void
    {
        $this->guard = $guard;
    }

    /** @param array<string, mixed> $options */
    public function get(string $pattern, callable $handler, array $options = []): void
    {
        $this->add('GET', $pattern, $handler, $options);
    }

    /** @param array<string, mixed> $options */
    public function post(string $pattern, callable $handler, array $options = []): void
    {
        $this->add('POST', $pattern, $handler, $options);
    }

    /** @param array<string, mixed> $options */
    public function put(string $pattern, callable $handler, array $options = []): void
    {
        $this->add('PUT', $pattern, $handler, $options);
    }

    /** @param array<string, mixed> $options */
    public function patch(string $pattern, callable $handler, array $options = []): void
    {
        $this->add('PATCH', $pattern, $handler, $options);
    }

    /** @param array<string, mixed> $options */
    public function delete(string $pattern, callable $handler, array $options = []): void
    {
        $this->add('DELETE', $pattern, $handler, $options);
    }

    /** @param array<string, mixed> $options */
    public function add(string $method, string $pattern, callable $handler, array $options = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
            'options' => $options,
        ];
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }

            $params = $this->match($route['pattern'], $request->path);
            if ($params === null) {
                continue;
            }

            $request->routeParams = $params;
            if ($this->guard !== null) {
                ($this->guard)($request, $route['options'], $route['handler']);
                return;
            }

            ($route['handler'])($request);
            return;
        }

        throw new ApiException('NOT_FOUND', 'Endpoint not found.', 404, [
            'method' => $request->method,
            'path' => $request->path,
        ]);
    }

    /** @return array<string, string>|null */
    private function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
        if ($regex === null) {
            return null;
        }

        if (preg_match('#^' . $regex . '$#', $path, $matches) !== 1) {
            return null;
        }

        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;
            }
        }

        return $params;
    }
}
