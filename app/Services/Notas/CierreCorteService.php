<?php

namespace App\Services\Notas;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\CalificacionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\Evaluacion;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CierreCorteService
{
    /**
     * Abre un corte planificado para habilitar planificación y carga de notas.
     * Regla TM1: solo se abre un corte cuyo lapso esté abierto, y en año activo.
     */
    public function abrir(Corte $corte, User $usuario): Corte
    {
        $corte->loadMissing('lapso.anioEscolar');
        $this->asegurarAnioActivo($corte);

        if ($corte->lapso->estado !== EstadoLapso::Abierto) {
            throw new DomainException('Solo se puede abrir un corte cuando su lapso está en estado Abierto.');
        }

        if ($corte->estado === EstadoCorte::Abierto) {
            throw new DomainException("{$corte->nombre} ya se encuentra abierto.");
        }

        if ($corte->estado === EstadoCorte::Cerrado) {
            throw new DomainException("{$corte->nombre} ya está cerrado y no se puede volver a abrir.");
        }

        $corte->update([
            'estado' => EstadoCorte::Abierto,
            'abierto_por_id' => $usuario->id,
            'abierto_at' => now(),
        ]);

        return $corte->fresh();
    }

    /**
     * Cierra un corte abierto y calcula corte_notas = suma(nota * ponderacion / 20)
     * para cada carga académica con evaluaciones activas en ese corte.
     *
     * @return array{cargas_procesadas: int, notas_calculadas: int}
     */
    public function cerrar(Corte $corte, User $usuario): array
    {
        $corte->loadMissing('lapso.anioEscolar');
        $this->asegurarAnioActivo($corte);

        if ($corte->lapso->estado !== EstadoLapso::Abierto) {
            throw new DomainException('Solo se puede cerrar un corte cuyo lapso esté en estado Abierto.');
        }

        if ($corte->estado !== EstadoCorte::Abierto) {
            throw new DomainException("Solo se puede cerrar un corte en estado Abierto (estado actual: {$corte->estado->label()}).");
        }

        return DB::transaction(function () use ($corte, $usuario): array {
            $evaluacionesPorCarga = Evaluacion::with(['cargaAcademica.areaFormacion', 'cargaAcademica.grupoEstable'])
                ->where('corte_id', $corte->id)
                ->where('activa', true)
                ->get()
                ->groupBy('carga_academica_id');

            // 1. Validar antes de cerrar que toda carga con evaluaciones activas en este corte sume exactamente 20 pts
            $incompletas = [];
            foreach ($evaluacionesPorCarga as $cargaId => $evaluaciones) {
                $suma = round((float) $evaluaciones->sum('ponderacion'), 2);
                if (abs($suma - 20.0) > 0.001) {
                    $carga = $evaluaciones->first()->cargaAcademica;
                    $etiqueta = $carga?->areaFormacion?->nombre_area_formacion
                        ?? $carga?->grupoEstable?->nombre_grupo_estable
                        ?? "Carga #{$cargaId}";
                    $incompletas[] = "{$etiqueta} ({$suma}/20 pts)";
                }
            }

            if ($incompletas !== []) {
                throw new DomainException(
                    'No se puede cerrar el corte porque hay cargas cuya planificación no suma 20 puntos: '
                    . implode(', ', $incompletas) . '.'
                );
            }

            // 2. Calcular y guardar nota_corte = suma(nota * ponderacion / 20) por carga y estudiante
            $notasCalculadas = 0;
            $ahora = now();

            foreach ($evaluacionesPorCarga as $cargaId => $evaluaciones) {
                $evalIds = $evaluaciones->pluck('id')->all();
                $ponderaciones = $evaluaciones->pluck('ponderacion', 'id');

                $calificacionesPorEstudiante = CalificacionEvaluacion::whereIn('evaluacion_id', $evalIds)
                    ->get()
                    ->groupBy('inscripcion_id');

                foreach ($calificacionesPorEstudiante as $inscripcionId => $calificaciones) {
                    $notaCorte = 0.0;

                    foreach ($calificaciones as $calificacion) {
                        $ponderacion = (float) ($ponderaciones[$calificacion->evaluacion_id] ?? 0);
                        $notaCorte += (float) $calificacion->nota * ($ponderacion / 20);
                    }

                    $notaCorte = round(min(20.0, max(0.0, $notaCorte)), 2);

                    CorteNota::updateOrCreate(
                        [
                            'carga_academica_id' => $cargaId,
                            'corte_id' => $corte->id,
                            'inscripcion_id' => $inscripcionId,
                        ],
                        [
                            'lapso_id' => $corte->lapso_id,
                            'nota_corte' => $notaCorte,
                            'calculado_at' => $ahora,
                        ]
                    );

                    $notasCalculadas++;
                }
            }

            // 3. Congelar el corte
            $corte->update([
                'estado' => EstadoCorte::Cerrado,
                'cerrado_por_id' => $usuario->id,
                'cerrado_at' => $ahora,
            ]);

            return [
                'cargas_procesadas' => $evaluacionesPorCarga->count(),
                'notas_calculadas' => $notasCalculadas,
            ];
        });
    }

    /** Defensa en profundidad: nunca abrir ni cerrar cortes en años de solo lectura. */
    private function asegurarAnioActivo(Corte $corte): void
    {
        $anio = $corte->lapso?->anioEscolar;

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden abrir ni cerrar cortes en un año escolar de solo lectura.');
        }
    }
}
