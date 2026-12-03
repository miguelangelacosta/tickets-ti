<?php
declare(strict_types=1);

namespace App\Config;

final class App
{
    public const API_KEY_HEADER = 'X-API-Key';
    public const MAX_TICKETS_POR_TECNICO = 5;

    public const ESTADO_ABIERTO = 'ABIERTO';
    public const ESTADO_EN_CURSO = 'EN CURSO';
    public const ESTADO_CERRADO = 'CERRADO';

    public const PRIORIDAD_ALTA = 'Alta';
    public const PRIORIDAD_MEDIA = 'Media';
    public const PRIORIDAD_BAJA = 'Baja';

    public const SLA_ALTA_HORAS = 4;
    public const SLA_MEDIA_HORAS = 24;
    public const SLA_BAJA_HORAS = 72;

    public const TIPO_CAMBIO_CREACION = 'creacion';
    public const TIPO_CAMBIO_ESTADO = 'estado';
    public const TIPO_CAMBIO_ASIGNACION = 'asignacion';

    // Transiciones permitidas: estado_origen => [estados_destino_validos]
    public const TRANSICIONES_VALIDAS = [
        self::ESTADO_ABIERTO => [self::ESTADO_EN_CURSO],
        self::ESTADO_EN_CURSO => [self::ESTADO_CERRADO],
        self::ESTADO_CERRADO => [],
    ];
}