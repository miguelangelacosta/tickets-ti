<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\App;
use App\Repositories\TecnicoRepository;
use RuntimeException;

class TecnicoService
{
    private TecnicoRepository $tecnicoRepo;

    public function __construct(TecnicoRepository $tecnicoRepository)
    {
        $this->tecnicoRepo = $tecnicoRepository;
    }

    public function listarActivosConCarga(): array
    {
        $tecnicos = $this->tecnicoRepo->getConCarga();
        return array_map(function ($t) {
            return [
                'id' => $t->id,
                'usuario_codigo' => $t->usuario_codigo,
                'nombre' => $t->nombre,
                'cargo' => $t->cargo,
                'area' => $t->area,
                'especialidad' => $t->especialidad,
                'activo' => $t->activo,
                'carga_abierta' => $t->carga_abierta,
                'disponible' => $t->carga_abierta < App::MAX_TICKETS_POR_TECNICO,
            ];
        }, $tecnicos);
    }

    public function sugerirMenorCarga(): ?array
    {
        $tecnicos = $this->tecnicoRepo->getConCarga();
        if (empty($tecnicos)) {
            return null;
        }
        // Ya ordenados por carga ascendente
        $t = $tecnicos[0];
        return [
            'id' => $t->id,
            'usuario_codigo' => $t->usuario_codigo,
            'nombre' => $t->nombre,
            'cargo' => $t->cargo,
            'area' => $t->area,
            'especialidad' => $t->especialidad,
            'carga_abierta' => $t->carga_abierta,
        ];
    }

    public function validarPuedeAsignar(int $tecnicoId): void
    {
        $tecnico = $this->tecnicoRepo->getById($tecnicoId);
        if ($tecnico === null) {
            throw new RuntimeException('Técnico no encontrado o inactivo', 404);
        }
        if ($tecnico->carga_abierta >= App::MAX_TICKETS_POR_TECNICO) {
            throw new RuntimeException(
                sprintf('El técnico ha alcanzado el máximo de %d tickets abiertos/en curso', App::MAX_TICKETS_POR_TECNICO),
                400
            );
        }
    }
}
