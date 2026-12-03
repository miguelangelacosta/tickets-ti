<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    private int $code;
    private array $data;
    private array $headers;

    private function __construct(int $code, array $data = [], array $headers = [])
    {
        $this->code = $code;
        $this->data = $data;
        $this->headers = $headers;
    }

    public static function json(array $data = [], int $code = 200, array $headers = []): self
    {
        return new self($code, $data, $headers);
    }

    public function send(): void
    {
        http_response_code($this->code);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        foreach ($this->headers as $name => $value) {
            header(sprintf('%s: %s', $name, $value));
        }

        echo json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}