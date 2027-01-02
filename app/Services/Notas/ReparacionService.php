<?php

namespace App\Services\Notas;

use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\AnioEscolar;
use App\Models\Calificacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\EscalaLiteral;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Models\PromocionAnual;
use App\Models\Reparacion;
use App\Models\Seccion;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Convoca automáticamente a los estudiantes que reprobaron áreas al cierre anual
 * y registra sus calificaciones de reparación (numéricas 1-20, literales A-E o No Presentó).
 */
class ReparacionService
{
    public function __construct(
        private readonly RedondeoNotaService $redondeo,
        private readonly NotaMateriaPendienteService $materiaPendienteService,
        private readonly PromocionAnualService $promocionService
    ) {}

        /**
     * Valida si el módulo de Reparaciones está habilitado:
     * exige año escolar activo y el último lapso del año (3er lapso por defecto) en estado Cerrado.
     *
     * @return array{habilitado: bool, motivo: ?string, ultimo_lapso: int, tercer_lapso_cerrado: bool}
     */
    public function estadoHabilitacion(AnioEscolar $anio): array
    {
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first();
        $ultimoNumero = (int) ($config?->max_lapsos ?? 3);

        $esActivo = in_array($anio->status, ['Activo', 'Extendido'], true);

        $ultimoLapso = Lapso::where('anio_escolar_id', $anio->id)
            ->where('numero', $ultimoNumero)
            ->first();

        $tercerCerrado = $ultimoLapso !== null && $ultimoLapso->estado === EstadoLapso::Cerrado;
        $hayLapsosAbiertos = Lapso::where('anio_escolar_id', $anio->id)
            ->where('estado', EstadoLapso::Abierto->value)
            ->exists();

        if (! $esActivo) {
            return [
                'habilitado' => false,
                'motivo' => 'El año escolar seleccionado no está activo (modo solo consulta).',
                'ultimo_lapso' => $ultimoNumero,
                'tercer_lapso_cerrado' => $tercerCerrado,
            ];
        }

        if (! $tercerCerrado || $hayLapsosAbiertos) {
            return [
                'habilitado' => false,
                'motivo' => "El módulo de Reparaciones se habilita únicamente después de cerrar el {$ultimoNumero}° lapso del año escolar activo.",
                'ultimo_lapso' => $ultimoNumero,
                'tercer_lapso_cerrado' => false,
            ];
        }

        return [
            'habilitado' => true,
            'motivo' => null,
            'ultimo_lapso' => $ultimoNumero,
            'tercer_lapso_cerrado' => true,
        ];
    }

    /**
     * Detecta y convoca automáticamente a todos los estudiantes de una sección
     * que cerraron el año con áreas reprobadas (numéricas < nota_aprobatoria o cualitativas E).
     *
     * @return array{convocados_nuevos: int, ya_existentes: int}
     */
    public function convocarDesdeSeccion(AnioEscolar $anio, Seccion $seccion, User $usuario): array
    {
                $hab = $this->estadoHabilitacion($anio);
        if (! $hab['habilitado']) {
            throw new DomainException($hab['motivo']);
        }
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first()
            ?? new ConfiguracionEvaluacion([
                'nota_minima' => 1,
                'nota_maxima' => 20,
                'nota_aprobatoria' => 10,
                'regla_redondeo' => 'half_up',
            ]);
        $notaAprobatoria = (int) $config->nota_aprobatoria;

        $inscripciones = Inscripcion::where('anio_escolar_id', $anio->id)
            ->where('seccion_id', $seccion->id)
            ->whereIn('status', ['Activo', '1', 1])
            ->when(Schema::hasColumn('inscripcions', 'fecha_retiro'), fn ($q) => $q->whereNull('fecha_retiro'))
            ->pluck('id')
            ->all();

        if ($inscripciones === []) {
            throw new DomainException('No hay estudiantes activos en esta sección.');
        }

        $lapsoIds = Lapso::where('anio_escolar_id', $anio->id)
            ->where('estado', EstadoLapso::Cerrado->value)
            ->pluck('id')
            ->all();

        if ($lapsoIds === []) {
            throw new DomainException(
                'No se puede convocar a reparación porque todavía no hay lapsos cerrados en este año escolar.'
            );
        }

        $escalas = EscalaLiteral::delAnio($anio->id)->orderBy('letra')->get();
        $reporteSvc = new ReporteNotasService($this->redondeo, $this->materiaPendienteService);

        $col = Schema::hasColumn('grado_area_formacions', 'tipo_escala') ? 'tipo_escala' : 'escala';
        $areasLiterales = Schema::hasColumn('grado_area_formacions', $col)
            ? GradoAreaFormacion::where('grado_id', $seccion->grado_id)
                ->whereRaw("LOWER({$col}) = 'literal'")
                ->pluck('area_formacion_id')
                ->mapWithKeys(fn ($id) => [(int) $id => true])
                ->all()
            : [];

        $notas = NotaLapso::whereIn('inscripcion_id', $inscripciones)
            ->whereIn('lapso_id', $lapsoIds)
            ->get()
            ->groupBy(fn ($n) => "{$n->inscripcion_id}_{$n->area_formacion_id}");

        $califsCual = Calificacion::with('cargaAcademica')
            ->whereIn('inscripcion_id', $inscripciones)
            ->whereIn('lapso_id', $lapsoIds)
            ->whereNotNull('literal')
            ->where('literal', '!=', '')
            ->get()
            ->filter(fn ($c) => $c->cargaAcademica?->area_formacion_id !== null && $c->cargaAcademica?->tipo === TipoAsignacionNota::Area)
            ->groupBy(fn ($c) => "{$c->inscripcion_id}_{$c->cargaAcademica->area_formacion_id}");

        if ($notas->isEmpty() && $califsCual->isEmpty()) {
            throw new DomainException(
                'No se puede convocar a reparación para esta sección porque todavía no tiene notas oficiales de lapsos cerrados.'
            );
        }

        return DB::transaction(function () use (
            $anio,
            $config,
            $notaAprobatoria,
            $areasLiterales,
            $escalas,
            $reporteSvc,
            $notas,
            $califsCual,
            $usuario
        ): array {
            $nuevos = 0;
            $existentes = 0;

            foreach ($notas as $grupo) {
                $primero = $grupo->first();
                $areaId = (int) $primero->area_formacion_id;
                if (isset($areasLiterales[$areaId])) {
                    continue;
                }

                $df = $this->redondeo->redondear(
                    $grupo->sum('nota_lapso') / max(1, $grupo->count()),
                    $config->regla_redondeo,
                    (int) $config->nota_minima,
                    (int) $config->nota_maxima
                );

                $maxIna = $config->porcentajeMaxInasistencias();
                $reprobadaPorIna = $maxIna > 0 && $grupo->contains(
                    fn (NotaLapso $n) => ! (bool) $n->aprobada
                        && $n->porcentaje_inasistencias !== null
                        && (float) $n->porcentaje_inasistencias >= $maxIna
                );

                if ($df < $notaAprobatoria || $reprobadaPorIna) {
                    $maxTxt = rtrim(rtrim(number_format($maxIna, 2, '.', ''), '0'), '.');
                    $rep = Reparacion::firstOrCreate(
                        [
                            'inscripcion_id' => $primero->inscripcion_id,
                            'area_formacion_id' => $areaId,
                        ],
                        [
                            'anio_escolar_id' => $anio->id,
                            'nota_definitiva_previa' => $df,
                            'es_cualitativa' => false,
                            'estado' => Reparacion::ESTADO_CONVOCADO,
                            'observacion' => $reprobadaPorIna
                                ? "Convocado por superar el {$maxTxt}% de inasistencias"
                                : null,
                            'registrado_por_id' => $usuario->id,
                            'registrado_at' => now(),
                        ]
                    );
                    $rep->wasRecentlyCreated ? $nuevos++ : $existentes++;
                }
            }

            foreach ($califsCual as $grupo) {
                $primero = $grupo->first();
                $areaId = (int) $primero->cargaAcademica->area_formacion_id;
                $dfLetra = $reporteSvc->calcularLiteralDefinitivo($grupo->pluck('literal')->all(), $escalas, $config);

                if ($dfLetra !== null && strtoupper($dfLetra) === 'E') {
                    $rep = Reparacion::firstOrCreate(
                        [
                            'inscripcion_id' => $primero->inscripcion_id,
                            'area_formacion_id' => $areaId,
                        ],
                        [
                            'anio_escolar_id' => $anio->id,
                            'literal_previo' => 'E',
                            'es_cualitativa' => true,
                            'estado' => Reparacion::ESTADO_CONVOCADO,
                            'registrado_por_id' => $usuario->id,
                            'registrado_at' => now(),
                        ]
                    );
                    $rep->wasRecentlyCreated ? $nuevos++ : $existentes++;
                }
            }

            return ['convocados_nuevos' => $nuevos, 'ya_existentes' => $existentes];
        });
    }

    /**
     * Registra o actualiza la calificación de reparación de un estudiante en un área
     * y, si la sección ya tenía Promoción Anual procesada, la recalcula automáticamente.
     */
    public function registrarResultado(
        Inscripcion $inscripcion,
        int $areaFormacionId,
        ?int $notaReparacion,
        ?string $literalReparacion,
        bool $noPresento,
        ?string $fechaEvaluacion,
        ?string $observacion,
        User $usuario
    ): Reparacion {
        $inscripcion->loadMissing(['anioEscolar', 'seccion']);
        $anio = $inscripcion->anioEscolar;

                $hab = $this->estadoHabilitacion($anio);
        if (! $hab['habilitado']) {
            throw new DomainException($hab['motivo']);
        }

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first();
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);

        $esCualitativa = $literalReparacion !== null && trim($literalReparacion) !== '';
        $literalLimpio = $esCualitativa ? strtoupper(trim($literalReparacion)) : null;

        if ($noPresento) {
            $estado = Reparacion::ESTADO_NO_PRESENTO;
            $notaReparacion = null;
            $literalLimpio = null;
        } elseif ($esCualitativa) {
            $estado = $literalLimpio !== 'E' ? Reparacion::ESTADO_APROBADA : Reparacion::ESTADO_REPROBADA;
        } elseif ($notaReparacion !== null) {
            $estado = $notaReparacion >= $notaAprobatoria ? Reparacion::ESTADO_APROBADA : Reparacion::ESTADO_REPROBADA;
        } else {
            $estado = Reparacion::ESTADO_CONVOCADO;
        }

        return DB::transaction(function () use (
            $inscripcion,
            $anio,
            $areaFormacionId,
            $esCualitativa,
            $notaReparacion,
            $literalLimpio,
            $estado,
            $fechaEvaluacion,
            $observacion,
            $usuario
        ): Reparacion {
            $reparacion = Reparacion::updateOrCreate(
                [
                    'inscripcion_id' => $inscripcion->id,
                    'area_formacion_id' => $areaFormacionId,
                ],
                [
                    'anio_escolar_id' => $anio->id,
                    'es_cualitativa' => $esCualitativa,
                    'nota_reparacion' => $notaReparacion,
                    'literal_reparacion' => $literalLimpio,
                    'estado' => $estado,
                    'fecha_evaluacion' => $fechaEvaluacion ?: now('America/Caracas')->toDateString(),
                    'observacion' => $observacion ? trim($observacion) : null,
                    'registrado_por_id' => $usuario->id,
                    'registrado_at' => now(),
                ]
            );

            // Si ya existía un registro de Promoción Anual para este estudiante, recalcular automáticamente su sección
            if ($inscripcion->seccion && PromocionAnual::where('inscripcion_id', $inscripcion->id)->exists()) {
                $this->promocionService->procesarSeccion($anio, $inscripcion->seccion, $usuario);
            }

            return $reparacion;
        });
    }
}
