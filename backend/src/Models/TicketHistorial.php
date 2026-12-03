<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class TicketHistorial extends Model
{
    public int $id;
    public string $ticket_numero;
    public string $fecha_hora;
    public ?string $estado_anterior;
    public ?string $estado_nuevo;
    public ?string $observacion;
    public ?int $tecnico_id;
    public string $tipo_cambio;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->id = (int)($attributes['id'] ?? 0);
        $this->ticket_numero = $attributes['ticket_numero'] ?? '';
        $this->fecha_hora = $attributes['fecha_hora'] ?? '';
        $this->estado_anterior = isset($attributes['estado_anterior']) ? (string)$attributes['estado_anterior'] : null;
        $this->estado_nuevo = isset($attributes['estado_nuevo']) ? (string)$attributes['estado_nuevo'] : null;
        $this->observacion = isset($attributes['observacion']) ? (string)$attributes['observacion'] : null;
        $this->tecnico_id = isset($attributes['tecnico_id']) ? (int)$attributes['tecnico_id'] : null;
        $this->tipo_cambio = $attributes['tipo_cambio'] ?? '';
    }
}