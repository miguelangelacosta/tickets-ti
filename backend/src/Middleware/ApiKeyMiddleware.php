<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;

final class ApiKeyMiddleware
{
    private string $apiKey;

    public function __construct(string $apiKey)
    {
        $this->apiKey = $apiKey;
    }

    public function handle(Request $request): void
    {
        $provided = $request->getHeader('X-Api-Key') ?? $request->getHeader('X-API-Key') ?? '';

        if ($this->apiKey === '' || $provided !== $this->apiKey) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => true,
                'message' => 'No autorizado: API Key requerida o inválida',
                'code' => 401,
            ]);
            exit;
        }
    }
}
