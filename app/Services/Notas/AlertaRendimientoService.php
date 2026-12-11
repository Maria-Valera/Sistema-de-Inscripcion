<?php

namespace App\Services\Notas;

use App\Models\AlertaRendimiento;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\User;
use DomainException;

class AlertaRendimientoService
{
    /**
     * Evalúa el porcentaje de reprobados (< nota_aprobatoria) de una carga académica en un corte
     * y crea/actualiza una única alerta en `alertas_rendimiento` si alcanza o supera el umbral del año.
     */
    public function evaluarCorte(CargaAcademica $carga, Corte $corte): ?AlertaRendimiento
    {
        $corte->loadMissing('lapso');
        $anioId = $corte->lapso?->anio_escolar_id;

        $config = $anioId
            ? ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->first()
            : null;

        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $umbral = (float) ($config?->porcentaje_alerta_reprobados ?? 30.00);

        $total = CorteNota::where('carga_academica_id', $carga->id)
            ->where('corte_id', $corte->id)
            ->count();

        if ($total === 0) {
            return null;
        }

        $reprobados = CorteNota::where('carga_academica_id', $carga->id)
            ->where('corte_id', $corte->id)
            ->where('nota_corte', '<', $notaAprobatoria)
            ->count();

        $porcentaje = round(($reprobados / $total) * 100, 2);

        if ($porcentaje + 0.0001 < $umbral) {
            return null;
        }

        // Regla TM5: una sola alerta por carga académica y corte
        return AlertaRendimiento::updateOrCreate(
            [
                'carga_academica_id' => $carga->id,
                'corte_id' => $corte->id,
            ],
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
        $alerta->loadMissing('corte.lapso.anioEscolar');

        $anio = $alerta->corte?->lapso?->anioEscolar;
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
