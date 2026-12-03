<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Ticket extends Model
{
    public string $numero;
    public string $usuario_codigo;
    public int $categoria_id;
    public ?int $tecnico_id;
    public string $estado;
    public string $prioridad;
    public string $titulo;
    public string $descripcion;
    public string $fecha_creacion;
    public string $fecha_limite_sla;
    public ?string $fecha_cierre;
    public ?string $solucion;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->numero = $attributes['numero'] ?? '';
        $this->usuario_codigo = $attributes['usuario_codigo'] ?? '';
        $this->categoria_id = (int)($attributes['categoria_id'] ?? 0);
        $this->tecnico_id = isset($attributes['tecnico_id']) ? (int)$attributes['tecnico_id'] : null;
        $this->estado = $attributes['estado'] ?? '';
        $this->prioridad = $attributes['prioridad'] ?? '';
        $this->titulo = $attributes['titulo'] ?? '';
        $this->descripcion = $attributes['descripcion'] ?? '';
        $this->fecha_creacion = $attributes['fecha_creacion'] ?? '';
        $this->fecha_limite_sla = $attributes['fecha_limite_sla'] ?? '';
        $this->fecha_cierre = isset($attributes['fecha_cierre']) ? (string)$attributes['fecha_cierre'] : null;
        $this->solucion = isset($attributes['solucion']) ? (string)$attributes['solucion'] : null;
    }

    public function slaVencido(): bool
    {
        if ($this->estado === 'CERRADO') {
            return false;
        }
        return new \DateTime($this->fecha_limite_sla) < new \DateTime('now');
    }

    public function slaPorVencer(): bool
    {
        if ($this->estado === 'CERRADO') {
            return false;
        }

        // Calcular el 25% del tiempo total de SLA según la prioridad
        $horasTotales = match ($this->prioridad) {
            App\Config\App::PRIORIDAD_ALTA => App\Config\App::SLA_ALTA_HORAS,      // 4h
            App\Config\App::PRIORIDAD_MEDIA => App\Config\App::SLA_MEDIA_HORAS,   // 24h
            App\Config\App::PRIORIDAD_BAJA => App\Config\App::SLA_BAJA_HORAS,     // 72h
            default => App\Config\App::SLA_MEDIA_HORAS,
        };

        // 25% del tiempo total de SLA
        $horasUmbral = (int)ceil($horasTotales * 0.25);

        $limite = new \DateTime($this->fecha_limite_sla);
        $ahora = new \DateTime('now');
        $futuro = (clone $ahora)->modify(sprintf('+%d hours', $horasUmbral));
        return $ahora < $limite && $limite <= $futuro;
    }
}