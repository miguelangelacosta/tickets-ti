<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /**
     * Ruta registrada
     */
    private array $routes = [];

    /**
     * Parámetros extraídos de la última coincidencia
     */
    private array $lastParams = [];

    public function get(string $pattern, mixed $handler): void
    {
        $this->routes['GET'][$pattern] = $handler;
    }

    public function post(string $pattern, mixed $handler): void
    {
        $this->routes['POST'][$pattern] = $handler;
    }

    public function put(string $pattern, mixed $handler): void
    {
        $this->routes['PUT'][$pattern] = $handler;
    }

    public function patch(string $pattern, mixed $handler): void
    {
        $this->routes['PATCH'][$pattern] = $handler;
    }

    public function delete(string $pattern, mixed $handler): void
    {
        $this->routes['DELETE'][$pattern] = $handler;
    }

    public function dispatch(string $method, string $uri): ?array
    {
        $this->lastParams = [];

        $patterns = $this->routes[$method] ?? [];

        foreach ($patterns as $pattern => $handler) {
            $regex = $this->patternToRegex($pattern);
            if (preg_match($regex, $uri, $matches)) {
                // Eliminar coincidencias numéricas (capturas de grupos), mantener nombradas
                $params = [];
                foreach ($matches as $key => $value) {
                    if (!is_int($key)) {
                        $params[$key] = $value;
                    }
                }
                $this->lastParams = $params;
                return [$handler, null];
            }
        }

        return null;
    }

    public function getLastParams(): array
    {
        return $this->lastParams;
    }

    private function patternToRegex(string $pattern): string
    {
        $segments = explode('/', trim($pattern, '/'));
        $regexSegments = [];

        foreach ($segments as $segment) {
            if (preg_match('#^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$#', $segment, $m)) {
                // Parámetro de ruta: {nombre} -> (?P<nombre>[^/]+)
                $regexSegments[] = '(?P<' . $m[1] . '>[^/]+)';
            } else {
                // Segmento estático: escapar caracteres especiales de regex
                $regexSegments[] = preg_quote($segment, '#');
            }
        }

        return '#^/' . implode('\/', $regexSegments) . '$#';
    }
}