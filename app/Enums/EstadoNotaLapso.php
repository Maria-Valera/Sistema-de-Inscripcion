<?php

namespace App\Enums;

enum EstadoNotaLapso: string
{
    case Borrador = 'borrador';
    case Definitiva = 'definitiva';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Definitiva => 'Definitiva',
        };
    }
}
