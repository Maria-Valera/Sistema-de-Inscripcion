<?php

namespace App\Services\Notas;

use App\Enums\ReglaRedondeo;

class RedondeoNotaService
{
    /**
     * Aplica la regla de redondeo configurada en el año escolar y acota al rango [min, max].
     */
    public function redondear(float $valor, ReglaRedondeo $regla, int $min = 1, int $max = 20): int
    {
        // Pequeña corrección de precisión binaria (ej. 16.999999999999996 -> 17.0)
        $normalizado = round($valor, 6);

        $entero = match ($regla) {
            ReglaRedondeo::HalfUp => (int) round($normalizado, 0, PHP_ROUND_HALF_UP),
            ReglaRedondeo::Truncar => (int) floor($normalizado),
            ReglaRedondeo::Techo => (int) ceil($normalizado),
        };

        return max($min, min($max, $entero));
    }
}
