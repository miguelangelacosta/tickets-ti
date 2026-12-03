<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Usuario extends Model
{
    public int $id;
    public string $codigo;
    public string $nombre;
    public string $cargo;
    public string $area;
    public bool $activo;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->id = (int)($attributes['id'] ?? 0);
        $this->codigo = $attributes['codigo'] ?? '';
        $this->nombre = $attributes['nombre'] ?? '';
        $this->cargo = $attributes['cargo'] ?? '';
        $this->area = $attributes['area'] ?? '';
        $this->activo = (bool)($attributes['activo'] ?? false);
    }
}