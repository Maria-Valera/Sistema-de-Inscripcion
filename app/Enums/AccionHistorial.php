<?php

namespace App\Enums;

enum AccionHistorial: string
{
    case Creacion = 'creacion';
    case Modificacion = 'modificacion';
    case Anulacion = 'anulacion';
    case CorreccionAprobada = 'correccion_aprobada';

    public function label(): string
    {
        return match ($this) {
            self::Creacion => 'Creación',
            self::Modificacion => 'Modificación',
            self::Anulacion => 'Anulación',
            self::CorreccionAprobada => 'Corrección aprobada',
        };
    }
}
