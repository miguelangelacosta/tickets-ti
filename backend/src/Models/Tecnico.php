<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Tecnico extends Model
{
    public int $id;
    public int $usuario_id;
    public string $usuario_codigo;
    public string $nombre;
    public string $cargo;
    public string $area;
    public ?string $especialidad;
    public bool $activo;
    public int $carga_abierta;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->id = (int)($attributes['id'] ?? 0);
        $this->usuario_id = (int)($attributes['usuario_id'] ?? 0);
        $this->usuario_codigo = $attributes['usuario_codigo'] ?? '';
        $this->nombre = $attributes['nombre'] ?? '';
        $this->cargo = $attributes['cargo'] ?? '';
        $this->area = $attributes['area'] ?? '';
        $this->especialidad = isset($attributes['especialidad']) ? (string)$attributes['especialidad'] : null;
        $this->activo = (bool)($attributes['activo'] ?? false);
        $this->carga_abierta = (int)($attributes['carga_abierta'] ?? 0);
    }

    public function tieneCargaDisponible(int $maximo = 5): bool
    {
        return $this->carga_abierta < $maximo;
    }
}