<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UsuarioRepository;
use RuntimeException;

class UsuarioService
{
    private UsuarioRepository $usuarioRepo;

    public function __construct(UsuarioRepository $usuarioRepository)
    {
        $this->usuarioRepo = $usuarioRepository;
    }

    public function obtenerUsuario(string $codigo): array
    {
        $codigo = trim($codigo);
        if (!preg_match('/^[A-Z]+-\d{3}$/', $codigo)) {
            throw new RuntimeException(
                'El código de usuario tiene un formato inválido. Use el formato EMP-001 (letras, guión y 3 dígitos).',
                400
            );
        }

        $usuario = $this->usuarioRepo->getByCodigo($codigo);
        if ($usuario === null) {
            throw new RuntimeException('Usuario no encontrado', 404);
        }
        if (!$usuario->activo) {
            throw new RuntimeException('El usuario está inactivo', 400);
        }

        return [
            'codigo' => $usuario->codigo,
            'nombre' => $usuario->nombre,
            'cargo' => $usuario->cargo,
            'area' => $usuario->area,
            'activo' => $usuario->activo,
        ];
    }
}
