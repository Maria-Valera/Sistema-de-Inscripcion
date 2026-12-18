<?php

namespace App\Enums;

enum EstadoCarga: string
{
    case Planificacion = 'planificacion';
    case EnCarga = 'en_carga';
    case Entregada = 'entregada';
    case Cerrada = 'cerrada';

    public function label(): string
    {
        return match ($this) {
            self::Planificacion => 'En planificación',
            self::EnCarga => 'En carga',
            self::Entregada => 'Entregada',
            self::Cerrada => 'Cerrada',
        };
    }
}
