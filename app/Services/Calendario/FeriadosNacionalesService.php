<?php

namespace App\Services\Calendario;

use App\Enums\CategoriaDia;
use App\Models\CalendarioAcademico;
use App\Models\CalendarioDia;
use Carbon\Carbon;

/**
 * Calcula y registra por defecto todos los feriados nacionales de Venezuela
 * (fijos y móviles: Carnaval y Semana Santa) dentro del rango del año escolar de un calendario.
 */
class FeriadosNacionalesService
{
    /**
     * Registra automáticamente (de forma idempotente) los feriados nacionales en `calendario_dias`.
     */
    public function poblarFeriadosPorDefecto(CalendarioAcademico $calendario): int
    {
        $calendario->loadMissing('anioEscolar');
        $anio = $calendario->anioEscolar;

        if (! $anio || ! $anio->inicio_anio_escolar || ! $anio->cierre_anio_escolar) {
            return 0;
        }

        $feriados = $this->feriadosEntre($anio->inicio_anio_escolar, $anio->cierre_anio_escolar);
        $existentes = CalendarioDia::where('calendario_id', $calendario->id)
            ->get(['fecha', 'texto_extraido'])
            ->mapWithKeys(fn (CalendarioDia $dia) => [
                $dia->fecha->toDateString() . '|' . $dia->texto_extraido => true,
            ]);

        $creados = 0;

        foreach ($feriados as $fecha => $nombre) {
            $clave = $fecha . '|' . $nombre;

            if ($existentes->has($clave)) {
                continue;
            }

            CalendarioDia::create([
                'calendario_id' => $calendario->id,
                'fecha' => $fecha,
                'texto_extraido' => $nombre,
                'categoria' => CategoriaDia::NoLaborable,
                'es_efemeride' => false,
                'aplica_personal' => true,
                'aplica_estudiantes' => true,
                'color' => CalendarioDia::determinarColor(true, true, true, false, null),
            ]);

            $existentes->put($clave, true);
            $creados++;
        }

        return $creados;
    }

    /**
     * Devuelve un mapa ['YYYY-MM-DD' => 'Nombre del feriado'] con todos los feriados
     * nacionales oficiales de Venezuela que caen entre `$inicio` y `$fin`.
     *
     * @return array<string, string>
     */
    public function feriadosEntre(Carbon $inicio, Carbon $fin): array
    {
        $feriados = [];

        foreach (range($inicio->year, $fin->year) as $anio) {
            $fijos = [
                "{$anio}-01-01" => 'Año Nuevo',
                "{$anio}-04-19" => 'Declaración de la Independencia',
                "{$anio}-05-01" => 'Día Internacional del Trabajador y la Trabajadora',
                "{$anio}-06-24" => 'Batalla de Carabobo',
                "{$anio}-07-05" => 'Día de la Independencia de Venezuela',
                "{$anio}-07-24" => 'Natalicio del Libertador Simón Bolívar',
                "{$anio}-10-12" => 'Día de la Resistencia Indígena',
                "{$anio}-12-24" => 'Nochebuena',
                "{$anio}-12-25" => 'Día de Navidad',
                "{$anio}-12-31" => 'Fin de Año',
            ];

            $pascua = $this->domingoDePascua($anio);
            $moviles = [
                $pascua->copy()->subDays(48)->toDateString() => 'Lunes de Carnaval',
                $pascua->copy()->subDays(47)->toDateString() => 'Martes de Carnaval',
                $pascua->copy()->subDays(3)->toDateString() => 'Jueves Santo',
                $pascua->copy()->subDays(2)->toDateString() => 'Viernes Santo',
            ];

            foreach ($fijos + $moviles as $fecha => $nombre) {
                if ($fecha >= $inicio->toDateString() && $fecha <= $fin->toDateString()) {
                    $feriados[$fecha] = $nombre;
                }
            }
        }

        ksort($feriados);

        return $feriados;
    }

    /** Algoritmo de Meeus/Jones/Butcher para calcular el Domingo de Pascua de cualquier año. */
    private function domingoDePascua(int $anio): Carbon
    {
        $a = $anio % 19;
        $b = intdiv($anio, 100);
        $c = $anio % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($anio, $mes, $dia);
    }
}
