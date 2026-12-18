<?php

namespace App\Services\Notas;

use App\Models\AlertaRendimiento;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;

class AlertaRendimientoService
{
    /**
     * Evalúa y sincroniza ambos tipos de alertas de rendimiento (solo consulta):
     * 1) `seccion_corte`: cuando el % de reprobados (< nota_aprobatoria) de la sección en un corte
     *    alcanza o supera `porcentaje_alerta_reprobados` (ej. 30%).
     * 2) `estudiante_cortes`: cuando un estudiante individual reprueba 2 o más cortes
     *    (< nota_aprobatoria) en esa carga académica dentro del lapso.
     *
     * @return array{alerta_seccion: ?AlertaRendimiento, alertas_estudiantes: int}
     */
    public function evaluarCorte(CargaAcademica $carga, Corte $corte): array
    {
        $corte->loadMissing('lapso');
        $lapso = $corte->lapso;
        $anioId = $lapso?->anio_escolar_id;

        $config = $anioId
            ? ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->first()
            : null;

        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $umbral = (float) ($config?->porcentaje_alerta_reprobados ?? 30.00);
        $ahora = now();

        // ----- 1. Alerta por sección/corte (>= umbral% reprobados) -----
        $alertaSeccion = null;
        $notasCorte = CorteNota::where('carga_academica_id', $carga->id)
            ->where('corte_id', $corte->id)
            ->get(['inscripcion_id', 'nota_corte']);

        $total = $notasCorte->count();
        if ($total > 0) {
            $reprobados = $notasCorte->filter(fn ($n) => (int) $n->nota_corte < $notaAprobatoria)->count();
            $porcentaje = round(($reprobados / $total) * 100, 2);

            if ($porcentaje + 0.0001 >= $umbral) {
                $alertaSeccion = AlertaRendimiento::updateOrCreate(
                    [
                        'tipo' => AlertaRendimiento::TIPO_SECCION_CORTE,
                        'carga_academica_id' => $carga->id,
                        'corte_id' => $corte->id,
                    ],
                    [
                        'lapso_id' => $corte->lapso_id,
                        'inscripcion_id' => null,
                        'porcentaje_reprobados' => $porcentaje,
                        'cortes_reprobados' => null,
                        'detalle' => "{$reprobados} de {$total} estudiantes ({$porcentaje}%) con nota menor a {$notaAprobatoria} en {$corte->nombre}.",
                        'fecha_alerta' => $ahora,
                    ]
                );
            } else {
                // Si tras corregir notas el porcentaje bajó del umbral, eliminar alerta previa del corte
                AlertaRendimiento::where('tipo', AlertaRendimiento::TIPO_SECCION_CORTE)
                    ->where('carga_academica_id', $carga->id)
                    ->where('corte_id', $corte->id)
                    ->delete();
            }
        }

        // ----- 2. Alertas individuales: estudiante con >= 2 cortes reprobados en el lapso -----
        $notasLapsoPorEst = CorteNota::with('corte:id,numero,nombre')
            ->where('carga_academica_id', $carga->id)
            ->where('lapso_id', $corte->lapso_id)
            ->get()
            ->groupBy('inscripcion_id');

        $alertasEstudiantes = 0;
        $inscripcionesConAlerta = [];

        foreach ($notasLapsoPorEst as $inscripcionId => $notasEst) {
            $reprobadosEst = $notasEst->filter(fn ($n) => (int) $n->nota_corte < $notaAprobatoria);
            $cantidad = $reprobadosEst->count();

            if ($cantidad >= 2) {
                $numeros = $reprobadosEst
                    ->map(fn ($n) => 'C' . ($n->corte?->numero ?? '?') . ' (' . str_pad((string) $n->nota_corte, 2, '0', STR_PAD_LEFT) . ')')
                    ->sort()
                    ->values()
                    ->implode(', ');

                AlertaRendimiento::updateOrCreate(
                    [
                        'tipo' => AlertaRendimiento::TIPO_ESTUDIANTE_CORTES,
                        'carga_academica_id' => $carga->id,
                        'lapso_id' => $corte->lapso_id,
                        'inscripcion_id' => (int) $inscripcionId,
                    ],
                    [
                        'corte_id' => null,
                        'porcentaje_reprobados' => null,
                        'cortes_reprobados' => $cantidad,
                        'detalle' => "Reprobó {$cantidad} cortes (< {$notaAprobatoria}) en Lapso {$lapso->numero}: {$numeros}.",
                        'fecha_alerta' => $ahora,
                    ]
                );

                $inscripcionesConAlerta[] = (int) $inscripcionId;
                $alertasEstudiantes++;
            }
        }

        // Limpiar alertas individuales de esta carga/lapso si algún estudiante corrigió y ya tiene < 2 reprobados
        AlertaRendimiento::where('tipo', AlertaRendimiento::TIPO_ESTUDIANTE_CORTES)
            ->where('carga_academica_id', $carga->id)
            ->where('lapso_id', $corte->lapso_id)
            ->when($inscripcionesConAlerta !== [], fn ($q) => $q->whereNotIn('inscripcion_id', $inscripcionesConAlerta))
            ->delete();

        return [
            'alerta_seccion' => $alertaSeccion,
            'alertas_estudiantes' => $alertasEstudiantes,
        ];
    }
}
