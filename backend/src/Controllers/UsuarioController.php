<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\UsuarioRepository;
use App\Services\UsuarioService;
use RuntimeException;

class UsuarioController extends Controller
{
    private UsuarioService $usuarioService;

    public function __construct(UsuarioRepository $usuarioRepository)
    {
        $this->usuarioService = new UsuarioService($usuarioRepository);
    }

    public function show(Request $request, string $codigo): array|\App\Core\Response
    {
        try {
            $data = $this->usuarioService->obtenerUsuario($codigo);
            return ['error' => false, 'data' => $data];
        } catch (RuntimeException $e) {
            $code = $e->getCode() === 0 ? 404 : $e->getCode();
            return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => $code], $code);
        }
    }
}
