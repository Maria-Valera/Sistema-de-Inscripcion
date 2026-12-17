<?php

namespace App\Enums;

enum OrigenNotaLapso: string
{
    case Docente = 'docente';
    case Ajustada = 'ajustada';

    public function label(): string
    {
        return match ($this) {
            self::Docente => 'Docente',
            self::Ajustada => 'Ajustada por Control de Estudios',
        };
    }
}
