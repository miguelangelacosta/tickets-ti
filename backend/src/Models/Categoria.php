<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Categoria extends Model
{
    public int $id;
    public string $nombre;
    public ?string $descripcion;
    public bool $activo;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->id = (int)($attributes['id'] ?? 0);
        $this->nombre = $attributes['nombre'] ?? '';
        $this->descripcion = isset($attributes['descripcion']) ? (string)$attributes['descripcion'] : null;
        $this->activo = (bool)($attributes['activo'] ?? false);
    }
}