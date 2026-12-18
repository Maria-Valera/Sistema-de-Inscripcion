<?php

namespace App\Services\Notas;

use App\Models\Calificacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\ConversionRegla;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\NotaCertificada;
use App\Models\NotaLapso;
use App\Models\Pensum;
use App\Models\Reparacion;
use App\Models\User;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotaCertificadaService
{
    public function __construct(
        private readonly RedondeoNotaService $redondeo
    ) {}

    /**
     * Genera o actualiza las notas certificadas de un estudiante para un año escolar,
     * copiando definitivas del último lapso (o revisión) y aplicando reglas de conversión si cambia de pensum.
     * No cambia la fecha ni el tipo de evaluación original (Circular 01, punto 2).
     *
     * @return Collection<int, NotaCertificada>
     */
    public function generarParaEstudiante(
        Inscripcion $inscripcion,
        Pensum $pensumDestino,
        User $usuario,
        ?int $pensumOrigenId = null
    ): Collection {
        if (! AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permite emitir notas certificadas.');
        }

        $inscripcion->loadMissing(['seccion', 'grado']);
        $origenId = $pensumOrigenId
            ?? $inscripcion->pensum_id
            ?? $inscripcion->seccion?->pensum_id
            ?? Pensum::activoActual()?->id;

        if (! $origenId) {
            throw new DomainException('No se pudo determinar el pensum de origen del estudiante.');
        }

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $inscripcion->anio_escolar_id)->first()
            ?? new ConfiguracionEvaluacion([
                'nota_minima' => 1,
                'nota_maxima' => 20,
                'nota_aprobatoria' => 10,
                'regla_redondeo' => 'half_up',
            ]);

        $lapsosAnio = Lapso::where('anio_escolar_id', $inscripcion->anio_escolar_id)
            ->orderByDesc('numero')
            ->get();

        $ultimoLapso = $lapsosAnio->first(function (Lapso $lapso) use ($inscripcion) {
            return NotaLapso::where('inscripcion_id', $inscripcion->id)
                ->where('lapso_id', $lapso->id)
                ->exists()
                || Calificacion::where('inscripcion_id', $inscripcion->id)
                    ->where('lapso_id', $lapso->id)
                    ->exists();
        }) ?? $lapsosAnio->first();

        if (! $ultimoLapso) {
            throw new DomainException('No existen lapsos registrados en el año escolar del estudiante.');
        }

        $fuentesPorArea = $this->resolverNotasOrigenPorArea($inscripcion, $ultimoLapso);

        if ($fuentesPorArea->isEmpty()) {
            throw new DomainException('El estudiante no tiene calificaciones definitivas o de revisión registradas para certificar.');
        }

        return DB::transaction(function () use (
            $inscripcion,
            $origenId,
            $pensumDestino,
            $fuentesPorArea,
            $config,
            $usuario
        ): Collection {
            $ahora = now();
            $emitidas = collect();

            // Si coincide el pensum origen y destino: copia directa sin regla de conversión
            if ((int) $origenId === (int) $pensumDestino->id) {
                foreach ($fuentesPorArea as $areaId => $fuente) {
                    $cert = NotaCertificada::updateOrCreate(
                        [
                            'inscripcion_id' => $inscripcion->id,
                            'pensum_destino_id' => $pensumDestino->id,
                            'grado_id' => $inscripcion->grado_id,
                            'area_formacion_id' => $areaId,
                        ],
                        [
                            'anio_escolar_id' => $inscripcion->anio_escolar_id,
                            'pensum_origen_id' => $origenId,
                            'conversion_regla_id' => null,
                            'tipo_resultado' => $fuente['tipo_resultado'],
                            'nota_certificada' => $fuente['nota'],
                            'literal_certificado' => $fuente['literal'],
                            'tipo_evaluacion_original' => $fuente['tipo_evaluacion'],
                            'fecha_evaluacion_original' => $fuente['fecha_evaluacion'],
                            'observacion' => 'Copia certificada directa del año escolar',
                            'emitida_por_id' => $usuario->id,
                            'emitida_at' => $ahora,
                        ]
                    );
                    $emitidas->push($cert);
                }

                return $emitidas;
            }

            $reglas = ConversionRegla::with('origenes')
                ->entrePlanes($origenId, $pensumDestino->id)
                ->where('grado_destino_id', $inscripcion->grado_id)
                ->where('status', true)
                ->get();

            if ($reglas->isEmpty()) {
                throw new DomainException('No existen reglas de conversión activas entre el pensum de origen y el pensum destino para este grado.');
            }

            foreach ($reglas as $regla) {
                // Regla no_cuenta: no pasa al pensum destino
                if ($regla->tipo_regla === 'no_cuenta' || $regla->area_destino_id === null) {
                    continue;
                }

                if ($regla->tipo_regla === 'exonerada') {
                    $cert = NotaCertificada::updateOrCreate(
                        [
                            'inscripcion_id' => $inscripcion->id,
                            'pensum_destino_id' => $pensumDestino->id,
                            'grado_id' => $inscripcion->grado_id,
                            'area_formacion_id' => $regla->area_destino_id,
                        ],
                        [
                            'anio_escolar_id' => $inscripcion->anio_escolar_id,
                            'pensum_origen_id' => $origenId,
                            'conversion_regla_id' => $regla->id,
                            'tipo_resultado' => NotaCertificada::TIPO_EXONERADA,
                            'nota_certificada' => null,
                            'literal_certificado' => 'EX',
                            'tipo_evaluacion_original' => 'exonerada',
                            'fecha_evaluacion_original' => null,
                            'observacion' => $regla->observacion ?? 'Exonerada según Circular N° 01',
                            'emitida_por_id' => $usuario->id,
                            'emitida_at' => $ahora,
                        ]
                    );
                    $emitidas->push($cert);
                    continue;
                }

                $origenes = $regla->origenes
                    ->map(fn ($orig) => $fuentesPorArea->get((int) $orig->area_origen_id))
                    ->filter()
                    ->values();

                if ($origenes->isEmpty()) {
                    continue;
                }

                if ($regla->tipo_regla === 'directa') {
                    $fuente = $origenes->first();
                    $cert = NotaCertificada::updateOrCreate(
                        [
                            'inscripcion_id' => $inscripcion->id,
                            'pensum_destino_id' => $pensumDestino->id,
                            'grado_id' => $inscripcion->grado_id,
                            'area_formacion_id' => $regla->area_destino_id,
                        ],
                        [
                            'anio_escolar_id' => $inscripcion->anio_escolar_id,
                            'pensum_origen_id' => $origenId,
                            'conversion_regla_id' => $regla->id,
                            'tipo_resultado' => $fuente['tipo_resultado'],
                            'nota_certificada' => $fuente['nota'],
                            'literal_certificado' => $fuente['literal'],
                            'tipo_evaluacion_original' => $fuente['tipo_evaluacion'],
                            'fecha_evaluacion_original' => $fuente['fecha_evaluacion'],
                            'observacion' => $regla->observacion,
                            'emitida_por_id' => $usuario->id,
                            'emitida_at' => $ahora,
                        ]
                    );
                    $emitidas->push($cert);
                    continue;
                }

                if ($regla->tipo_regla === 'promedio') {
                    $notasNumericas = $origenes->pluck('nota')->filter(fn ($n) => $n !== null);
                    if ($notasNumericas->isEmpty()) {
                        continue;
                    }

                    $promedio = $notasNumericas->avg();
                    $notaRedondeada = $this->redondeo->redondear(
                        (float) $promedio,
                        $config->regla_redondeo,
                        (int) $config->nota_minima,
                        (int) $config->nota_maxima
                    );

                    // Preserva el tipo de evaluación y fecha originales (si alguna vino de revisión, se conserva)
                    $fuenteRef = $origenes->firstWhere('tipo_evaluacion', 'revision') ?? $origenes->last();

                    $cert = NotaCertificada::updateOrCreate(
                        [
                            'inscripcion_id' => $inscripcion->id,
                            'pensum_destino_id' => $pensumDestino->id,
                            'grado_id' => $inscripcion->grado_id,
                            'area_formacion_id' => $regla->area_destino_id,
                        ],
                        [
                            'anio_escolar_id' => $inscripcion->anio_escolar_id,
                            'pensum_origen_id' => $origenId,
                            'conversion_regla_id' => $regla->id,
                            'tipo_resultado' => NotaCertificada::TIPO_NUMERICA,
                            'nota_certificada' => $notaRedondeada,
                            'literal_certificado' => null,
                            'tipo_evaluacion_original' => $fuenteRef['tipo_evaluacion'],
                            'fecha_evaluacion_original' => $fuenteRef['fecha_evaluacion'],
                            'observacion' => $regla->observacion,
                            'emitida_por_id' => $usuario->id,
                            'emitida_at' => $ahora,
                        ]
                    );
                    $emitidas->push($cert);
                }
            }

            return $emitidas;
        });
    }

    /**
     * Obtiene la definitiva del último lapso o de revisión (reparación) por área para el estudiante.
     *
     * @return Collection<int, array{tipo_resultado: string, nota: ?int, literal: ?string, tipo_evaluacion: string, fecha_evaluacion: ?string}>
     */
    private function resolverNotasOrigenPorArea(Inscripcion $inscripcion, Lapso $ultimoLapso): Collection
    {
        $resultado = collect();

        $reparaciones = Reparacion::where('inscripcion_id', $inscripcion->id)
            ->get()
            ->keyBy('area_formacion_id');

        $notasLapso = NotaLapso::where('inscripcion_id', $inscripcion->id)
            ->where('lapso_id', $ultimoLapso->id)
            ->get()
            ->keyBy('area_formacion_id');

        $califs = Calificacion::with('cargaAcademica')
            ->where('inscripcion_id', $inscripcion->id)
            ->where('lapso_id', $ultimoLapso->id)
            ->get()
            ->filter(fn (Calificacion $c) => $c->cargaAcademica?->area_formacion_id !== null)
            ->keyBy(fn (Calificacion $c) => (int) $c->cargaAcademica->area_formacion_id);

        $areaIds = $reparaciones->keys()
            ->merge($notasLapso->keys())
            ->merge($califs->keys())
            ->unique();

        foreach ($areaIds as $areaId) {
            $rep = $reparaciones->get($areaId);
            $nl = $notasLapso->get($areaId);
            $cal = $califs->get($areaId);

            if ($cal && $cal->exoneracion_id !== null) {
                $resultado->put((int) $areaId, [
                    'tipo_resultado' => NotaCertificada::TIPO_EXONERADA,
                    'nota' => null,
                    'literal' => 'EX',
                    'tipo_evaluacion' => 'exonerada',
                    'fecha_evaluacion' => $cal->cargado_at?->toDateString(),
                ]);
                continue;
            }

            if ($rep && ($rep->nota_reparacion !== null || $rep->literal_reparacion !== null)) {
                $esLit = $rep->es_cualitativa || $rep->literal_reparacion !== null;
                $resultado->put((int) $areaId, [
                    'tipo_resultado' => $esLit ? NotaCertificada::TIPO_LITERAL : NotaCertificada::TIPO_NUMERICA,
                    'nota' => $esLit ? null : (int) $rep->nota_reparacion,
                    'literal' => $esLit ? strtoupper((string) $rep->literal_reparacion) : null,
                    'tipo_evaluacion' => 'revision',
                    'fecha_evaluacion' => ($rep->fecha_evaluacion ?? $rep->registrado_at)?->toDateString(),
                ]);
                continue;
            }

            if ($nl) {
                $resultado->put((int) $areaId, [
                    'tipo_resultado' => NotaCertificada::TIPO_NUMERICA,
                    'nota' => (int) $nl->nota_definitiva,
                    'literal' => null,
                    'tipo_evaluacion' => 'final',
                    'fecha_evaluacion' => ($nl->registrada_at ?? $ultimoLapso->cerrado_at)?->toDateString(),
                ]);
                continue;
            }

            if ($cal && ($cal->literal !== null || $cal->nota !== null)) {
                $esLit = $cal->literal !== null && $cal->literal !== '';
                $resultado->put((int) $areaId, [
                    'tipo_resultado' => $esLit ? NotaCertificada::TIPO_LITERAL : NotaCertificada::TIPO_NUMERICA,
                    'nota' => $esLit ? null : (int) $cal->nota,
                    'literal' => $esLit ? strtoupper((string) $cal->literal) : null,
                    'tipo_evaluacion' => 'final',
                    'fecha_evaluacion' => ($cal->cargado_at ?? $ultimoLapso->cerrado_at)?->toDateString(),
                ]);
            }
        }

        return $resultado;
    }
}
