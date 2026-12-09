<?php

namespace App\Services\Notas;

use App\Models\AlertaRendimiento;
use App\Models\CalificacionEvaluacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Evaluacion;
use App\Models\User;
use DomainException;

class AlertaRendimientoService
{
    /**
     * Evalúa el porcentaje de reprobados de una evaluación y crea/actualiza
     * una única alerta en `alertas_rendimiento` cuando alcanza o supera el umbral del año.
     */
    public function evaluar(Evaluacion $evaluacion): ?AlertaRendimiento
    {
        $evaluacion->loadMissing('corte.lapso');
        $anioId = $evaluacion->corte?->lapso?->anio_escolar_id;

        $config = $anioId
            ? ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->first()
            : null;

        $notaAprobatoria = (float) ($config?->nota_aprobatoria ?? 10);
        $umbral = (float) ($config?->porcentaje_alerta_reprobados ?? 30.00);

        $total = CalificacionEvaluacion::where('evaluacion_id', $evaluacion->id)->count();
        if ($total === 0) {
            return null;
        }

        $reprobados = CalificacionEvaluacion::where('evaluacion_id', $evaluacion->id)
            ->where('nota', '<', $notaAprobatoria)
            ->count();

        $porcentaje = round(($reprobados / $total) * 100, 2);

        if ($porcentaje + 0.0001 < $umbral) {
            return null;
        }

        // Regla TM5: una sola alerta por evaluación (unique evaluacion_id)
        return AlertaRendimiento::updateOrCreate(
            ['evaluacion_id' => $evaluacion->id],
            [
                'porcentaje_reprobados' => $porcentaje,
                'fecha_alerta' => now(),
            ]
        );
    }

    /**
     * Marca una alerta de rendimiento como atendida por Evaluación.
     */
    public function marcarAtendida(AlertaRendimiento $alerta, User $usuario): AlertaRendimiento
    {
        $alerta->loadMissing('evaluacion.corte.lapso.anioEscolar');

        $anio = $alerta->evaluacion?->corte?->lapso?->anioEscolar;
        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden atender alertas en un año escolar de solo lectura.');
        }

        if ($alerta->atendida) {
            throw new DomainException('Esta alerta de rendimiento ya fue marcada como atendida.');
        }

        $alerta->update([
            'atendida' => true,
            'atendida_por_id' => $usuario->id,
            'atendida_at' => now(),
        ]);

        return $alerta->fresh();
    }
}
