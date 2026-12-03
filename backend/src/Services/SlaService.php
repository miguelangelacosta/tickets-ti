<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\App;

class SlaService
{
    public function calcularFechaLimite(string $prioridad, string $fechaCreacion): string
    {
        $horas = match ($prioridad) {
            App::PRIORIDAD_ALTA => App::SLA_ALTA_HORAS,
            App::PRIORIDAD_MEDIA => App::SLA_MEDIA_HORAS,
            App::PRIORIDAD_BAJA => App::SLA_BAJA_HORAS,
            default => App::SLA_MEDIA_HORAS,
        };

        $fecha = new \DateTime($fechaCreacion);
        $fecha->modify(sprintf('+%d hours', $horas));
        return $fecha->format('Y-m-d H:i:s');
    }

    public function obtenerHorasPorPrioridad(string $prioridad): int
    {
        return match ($prioridad) {
            App::PRIORIDAD_ALTA => App::SLA_ALTA_HORAS,
            App::PRIORIDAD_MEDIA => App::SLA_MEDIA_HORAS,
            App::PRIORIDAD_BAJA => App::SLA_BAJA_HORAS,
            default => App::SLA_MEDIA_HORAS,
        };
    }
}