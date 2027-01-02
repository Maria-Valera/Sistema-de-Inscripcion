<?php

namespace App\Services\Calendario;

use App\Enums\CategoriaDia;
use App\Models\CalendarioAcademico;
use App\Models\CalendarioDia;
use App\Models\EventoAnual;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Administra el catálogo de Eventos Anuales y Feriados Nacionales configurables
 * y los sincroniza automáticamente con TODOS los calendarios (pasados, activos y futuros).
 */
class EventoAnualService
{
    /**
     * Catálogo predeterminado de los 14 feriados nacionales oficiales de Venezuela.
     *
     * @return array<int, array<string, mixed>>
     */
    public function definicionesPredeterminadas(): array
    {
        return [
            ['nombre' => 'Año Nuevo', 'mes' => 1, 'dia' => 1, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Lunes de Carnaval', 'mes' => null, 'dia' => null, 'es_movil' => true, 'clave_movil' => 'lunes_carnaval'],
            ['nombre' => 'Martes de Carnaval', 'mes' => null, 'dia' => null, 'es_movil' => true, 'clave_movil' => 'martes_carnaval'],
            ['nombre' => 'Jueves Santo', 'mes' => null, 'dia' => null, 'es_movil' => true, 'clave_movil' => 'jueves_santo'],
            ['nombre' => 'Viernes Santo', 'mes' => null, 'dia' => null, 'es_movil' => true, 'clave_movil' => 'viernes_santo'],
            ['nombre' => 'Declaración de la Independencia', 'mes' => 4, 'dia' => 19, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Día Internacional del Trabajador y la Trabajadora', 'mes' => 5, 'dia' => 1, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Batalla de Carabobo', 'mes' => 6, 'dia' => 24, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Día de la Independencia de Venezuela', 'mes' => 7, 'dia' => 5, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Natalicio del Libertador Simón Bolívar', 'mes' => 7, 'dia' => 24, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Día de la Resistencia Indígena', 'mes' => 10, 'dia' => 12, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Nochebuena', 'mes' => 12, 'dia' => 24, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Día de Navidad', 'mes' => 12, 'dia' => 25, 'es_movil' => false, 'clave_movil' => null],
            ['nombre' => 'Fin de Año', 'mes' => 12, 'dia' => 31, 'es_movil' => false, 'clave_movil' => null],
        ];
    }

    /** Si la tabla aún está vacía, siembra automáticamente los 14 feriados oficiales de Venezuela. */
    public function asegurarPredeterminados(): void
    {
        if (! Schema::hasTable('eventos_anuales') || EventoAnual::query()->exists()) {
            return;
        }

        $this->restaurarPredeterminados(false);
    }

    /** Restaura cualquier feriado nacional oficial faltante y sincroniza todos los calendarios. */
    public function restaurarPredeterminados(bool $sincronizarCalendarios = true): int
    {
        $creados = 0;

        foreach ($this->definicionesPredeterminadas() as $def) {
            $existe = $def['es_movil']
                ? EventoAnual::where('clave_movil', $def['clave_movil'])->exists()
                : EventoAnual::where('es_movil', false)
                    ->where('mes', $def['mes'])
                    ->where('dia', $def['dia'])
                    ->where('nombre', $def['nombre'])
                    ->exists();

            if ($existe) {
                continue;
            }

            $ev = EventoAnual::create([
                'nombre' => $def['nombre'],
                'mes' => $def['mes'],
                'dia' => $def['dia'],
                'es_movil' => $def['es_movil'],
                'clave_movil' => $def['clave_movil'],
                'categoria' => CategoriaDia::NoLaborable,
                'es_efemeride' => false,
                'aplica_personal' => true,
                'aplica_estudiantes' => true,
                'color' => CalendarioDia::determinarColor(true, true, true, false, null),
                'programacion' => 'Feriado Nacional',
                'es_predeterminado' => true,
                'activo' => true,
            ]);

            if ($sincronizarCalendarios) {
                $this->sincronizarEventoEnTodosLosCalendarios($ev);
            }
            $creados++;
        }

        return $creados;
    }

    /**
     * Pobla un calendario específico (nuevo o existente) con todos los eventos anuales activos
     * cuyas fechas caigan dentro de su año escolar.
     */
    public function sincronizarCalendario(CalendarioAcademico $calendario): int
    {
        if (! Schema::hasTable('eventos_anuales')) {
            return 0;
        }

        $this->asegurarPredeterminados();

        $calendario->loadMissing('anioEscolar');
        $anio = $calendario->anioEscolar;

        if (! $anio || ! $anio->inicio_anio_escolar || ! $anio->cierre_anio_escolar) {
            return 0;
        }

        $eventos = EventoAnual::where('activo', true)->orderBy('id')->get();
        $total = 0;

        foreach ($eventos as $evento) {
            $total += $this->sincronizarEventoEnCalendario($evento, $calendario);
        }

        return $total;
    }

    /**
     * Propaga un evento anual (creado o editado) a TODOS los calendarios existentes (pasados, activos y futuros).
     *
     * @return array{calendarios: int, dias_actualizados: int}
     */
    public function sincronizarEventoEnTodosLosCalendarios(EventoAnual $evento): array
    {
        $calendarios = CalendarioAcademico::with('anioEscolar')->get();
        $actualizados = 0;

        DB::transaction(function () use ($evento, $calendarios, &$actualizados): void {
            // Quitar instancias anteriores ligadas a este evento anual antes de regenerar con los datos nuevos
            CalendarioDia::where('evento_anual_id', $evento->id)->delete();

            if (! $evento->activo) {
                return;
            }

            foreach ($calendarios as $cal) {
                $actualizados += $this->sincronizarEventoEnCalendario($evento, $cal);
            }
        });

        return [
            'calendarios' => $calendarios->count(),
            'dias_actualizados' => $actualizados,
        ];
    }

    /** Elimina un evento anual y limpia sus días propagados en todos los calendarios. */
    public function eliminarEventoGlobal(EventoAnual $evento): void
    {
        DB::transaction(function () use ($evento): void {
            CalendarioDia::where('evento_anual_id', $evento->id)->delete();
            $evento->delete();
        });
    }

    /** Calcula las fechas concretas (YYYY-MM-DD) de un evento anual dentro de [$inicio, $fin]. */
    public function fechasDeEventoEnRango(EventoAnual $evento, Carbon $inicio, Carbon $fin): array
    {
        $fechas = [];

        foreach (range($inicio->year, $fin->year) as $anioNum) {
            $fecha = null;

            if ($evento->es_movil && $evento->clave_movil) {
                $pascua = $this->domingoDePascua($anioNum);
                $fecha = match ($evento->clave_movil) {
                    'lunes_carnaval' => $pascua->copy()->subDays(48),
                    'martes_carnaval' => $pascua->copy()->subDays(47),
                    'jueves_santo' => $pascua->copy()->subDays(3),
                    'viernes_santo' => $pascua->copy()->subDays(2),
                    default => null,
                };
            } elseif ($evento->mes && $evento->dia) {
                $mes = (int) $evento->mes;
                $diaMax = Carbon::create($anioNum, $mes, 1)->daysInMonth;
                $fecha = Carbon::create($anioNum, $mes, min((int) $evento->dia, $diaMax));
            }

            if ($fecha) {
                $iso = $fecha->toDateString();
                if ($iso >= $inicio->toDateString() && $iso <= $fin->toDateString()) {
                    $fechas[] = $iso;
                }
            }
        }

        return array_values(array_unique($fechas));
    }

    private function sincronizarEventoEnCalendario(EventoAnual $evento, CalendarioAcademico $calendario): int
    {
        $anio = $calendario->anioEscolar;
        if (! $anio || ! $anio->inicio_anio_escolar || ! $anio->cierre_anio_escolar) {
            return 0;
        }

        $fechas = $this->fechasDeEventoEnRango($evento, $anio->inicio_anio_escolar, $anio->cierre_anio_escolar);
        $color = $evento->colorEfectivo();
        $contador = 0;

        foreach ($fechas as $fechaIso) {
            // Reutiliza si ya existía un feriado previo con la misma (calendario_id, fecha, texto_extraido) para evitar UNIQUE conflict
            $existente = CalendarioDia::where('calendario_id', $calendario->id)
                ->whereDate('fecha', $fechaIso)
                ->where('texto_extraido', $evento->nombre)
                ->first();

            $payload = [
                'calendario_id' => $calendario->id,
                'evento_anual_id' => $evento->id,
                'fecha' => $fechaIso,
                'texto_extraido' => $evento->nombre,
                'programacion' => $evento->programacion,
                'categoria' => $evento->categoria,
                'es_efemeride' => $evento->es_efemeride,
                'aplica_personal' => $evento->aplica_personal,
                'aplica_estudiantes' => $evento->aplica_estudiantes,
                'color' => $color,
            ];

            if ($existente) {
                $existente->update($payload);
            } else {
                CalendarioDia::create($payload);
            }
            $contador++;
        }

        return $contador;
    }

    /** Algoritmo de Meeus/Jones/Butcher para calcular el Domingo de Pascua de cualquier año. */
    public function domingoDePascua(int $anio): Carbon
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
