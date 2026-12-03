<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $method;
    private string $uri;
    private array $query = [];
    private array $body = [];
    private array $headers = [];

    private function __construct(string $method, string $uri, array $query = [], array $body = [], array $headers = [])
    {
        $this->method = $method;
        $this->uri = $uri;
        $this->query = $query;
        $this->body = $body;
        $this->headers = $headers;
    }

    public static function createFromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Soportar método enviado por header X-HTTP-Method-Override (para PATCH desde formularios/fetch limitado)
        $override = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '';
        if ($override !== '') {
            $method = strtoupper($override);
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = parse_url($requestUri, PHP_URL_PATH) ?? '/';

        $query = [];
        if (($qs = parse_url($requestUri, PHP_URL_QUERY)) !== null) {
            parse_str($qs, $query);
        }

        $body = [];
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';

        if ($method === 'GET' || $method === 'DELETE') {
            $body = $_REQUEST ?? [];
        } else {
            $input = file_get_contents('php://input');
            if ($input !== false && $input !== '') {
                $trimmed = ltrim($input);
                if (str_contains($contentType, 'application/json') || ($trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '['))) {
                    $decoded = json_decode($input, true);
                    $body = is_array($decoded) ? $decoded : [];
                } elseif (str_contains($contentType, 'application/x-www-form-urlencoded')) {
                    parse_str($input, $body);
                }
            }
        }

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$headerName] = $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
        }
        if (isset($_SERVER['CONTENT_LENGTH'])) {
            $headers['Content-Length'] = $_SERVER['CONTENT_LENGTH'];
        }

        return new self($method, $uri, $query, $body, $headers);
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getQuery(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function getBody(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function getHeader(string $key, mixed $default = null): mixed
    {
        return $this->headers[$key] ?? $default;
    }

    public function allBody(): array
    {
        return $this->body;
    }
}