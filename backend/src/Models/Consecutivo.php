<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Consecutivo extends Model
{
    public int $anio;
    public int $ultimo_valor;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->anio = (int)($attributes['anio'] ?? 0);
        $this->ultimo_valor = (int)($attributes['ultimo_valor'] ?? 0);
    }
}