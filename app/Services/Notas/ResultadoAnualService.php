<?php

namespace App\Services\Notas;

use App\Enums\TipoAsignacionNota;
use App\Models\AnioEscolar;
use App\Models\Calificacion;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\InscripcionProsecucion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Models\NotaMateriaPendiente;
use App\Models\PromocionAnual;
use App\Models\ProsecucionArea;
use App\Models\Reparacion;
use App\Models\Seccion;
use App\Models\User;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResultadoAnualService
{
    public const MAX_AREAS_QUEDADAS = 2;

    /**
     * Evalúa el resultado anual de todos los estudiantes activos de una sección
     * con la definitiva >= 10 del último lapso (o reparación), aplicando el límite de máximo 2 áreas quedadas,
     * y registra cada área en `prosecucion_areas`.
     *
     * @return array{procesados: int, promovidos: int, promovidos_pendiente: int, reprobados: int}
     */
    public function procesarResultadoSeccion(AnioEscolar $anio, Seccion $seccion, User $usuario): array
    {
        if (! AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permite procesar el resultado anual.');
        }

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first();
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $maxQuedadas = (int) ($config?->max_areas_pendientes ?? self::MAX_AREAS_QUEDADAS);

        $inscripciones = Inscripcion::with(['prosecucion', 'grado'])
            ->where('anio_escolar_id', $anio->id)
            ->where('seccion_id', $seccion->id)
            ->whereIn('status', ['Activo', '1', 1])
            ->when(Schema::hasColumn('inscripcions', 'fecha_retiro'), fn ($q) => $q->whereNull('fecha_retiro'))
            ->get();

        if ($inscripciones->isEmpty()) {
            throw new DomainException('No hay estudiantes activos en la sección seleccionada.');
        }

        $inscripcionIds = $inscripciones->pluck('id')->all();

        $ultimoLapso = $this->resolverUltimoLapsoConNotas($anio->id, $inscripcionIds);

        if (! $ultimoLapso) {
            throw new DomainException('No existen lapsos configurados en este año escolar.');
        }

        $mallasPorArea = GradoAreaFormacion::where('grado_id', $seccion->grado_id)
            ->when($seccion->pensum_id, fn ($q) => $q->where('pensum_id', $seccion->pensum_id))
            ->where('status', true)
            ->get()
            ->keyBy('area_formacion_id');

        if ($mallasPorArea->isEmpty()) {
            $mallasPorArea = GradoAreaFormacion::where('grado_id', $seccion->grado_id)
                ->where('status', true)
                ->get()
                ->keyBy('area_formacion_id');
        }

        $cargasPorArea = CargaAcademica::where('activa', true)
            ->where('tipo', TipoAsignacionNota::Area->value)
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anio->id))
            ->whereHas('gradoSeccion', fn ($q) => $q->where('seccion_id', $seccion->id))
            ->get()
            ->keyBy('area_formacion_id');

        $notasUltimoLapso = NotaLapso::whereIn('inscripcion_id', $inscripcionIds)
            ->where('lapso_id', $ultimoLapso->id)
            ->get()
            ->groupBy('inscripcion_id');

        $califsUltimoLapso = Calificacion::with('cargaAcademica')
            ->whereIn('inscripcion_id', $inscripcionIds)
            ->where('lapso_id', $ultimoLapso->id)
            ->get()
            ->groupBy('inscripcion_id');

        $reparacionesPorInsc = Reparacion::whereIn('inscripcion_id', $inscripcionIds)
            ->get()
            ->groupBy('inscripcion_id');

        return DB::transaction(function () use (
            $inscripciones,
            $mallasPorArea,
            $cargasPorArea,
            $notasUltimoLapso,
            $califsUltimoLapso,
            $reparacionesPorInsc,
            $notaAprobatoria,
            $maxQuedadas,
            $anio,
            $seccion,
            $usuario
        ): array {
            $resumen = [
                'procesados' => 0,
                'promovidos' => 0,
                'promovidos_pendiente' => 0,
                'reprobados' => 0,
            ];

            foreach ($inscripciones as $insc) {
                $notasEst = ($notasUltimoLapso->get($insc->id) ?? collect())->keyBy('area_formacion_id');
                $califsEst = ($califsUltimoLapso->get($insc->id) ?? collect())
                    ->filter(fn (Calificacion $c) => $c->cargaAcademica?->area_formacion_id !== null)
                    ->keyBy(fn (Calificacion $c) => (int) $c->cargaAcademica->area_formacion_id);
                $repsEst = ($reparacionesPorInsc->get($insc->id) ?? collect())->keyBy('area_formacion_id');

                $areasEvaluadas = [];
                $quedadasCount = 0;

                foreach ($mallasPorArea as $areaId => $gaf) {
                    $notaLapso = $notasEst->get($areaId);
                    $calif = $califsEst->get($areaId);
                    $rep = $repsEst->get($areaId);
                    $carga = $cargasPorArea->get($areaId);

                    if ($calif && $calif->exoneracion_id !== null) {
                        $areasEvaluadas[] = [
                            'gaf' => $gaf,
                            'carga_id' => $carga?->id ?? $calif->carga_academica_id,
                            'status' => 'aprobada',
                            'condicion' => ProsecucionArea::CONDICION_EXONERADA,
                            'tipo_proceso' => ProsecucionArea::PROCESO_REGULAR,
                            'nota_resultado' => null,
                        ];
                        continue;
                    }

                    // Verificar si es escala literal (solo si tiene calificación o reparación registrada)
                    if (strtolower((string) $gaf->escala) === 'literal') {
                        $literalRaw = $rep?->literal_reparacion ?? $calif?->literal;
                        if ($literalRaw === null || trim((string) $literalRaw) === '') {
                            continue;
                        }
                        $literal = strtoupper(trim((string) $literalRaw));
                        $aprobadaLit = $literal !== 'E';
                        if (! $aprobadaLit) {
                            $quedadasCount++;
                        }
                        $areasEvaluadas[] = [
                            'gaf' => $gaf,
                            'carga_id' => $carga?->id ?? $calif?->carga_academica_id,
                            'status' => $aprobadaLit ? 'aprobada' : 'pendiente',
                            'condicion' => $aprobadaLit ? ProsecucionArea::CONDICION_APROBADA : ProsecucionArea::CONDICION_QUEDADA,
                            'tipo_proceso' => $rep ? ProsecucionArea::PROCESO_REVISION : ProsecucionArea::PROCESO_REGULAR,
                            'nota_resultado' => null,
                        ];
                        continue;
                    }

                    // Numérica: definitiva del último lapso o de reparación si la presentó
                    $notaDef = $rep && $rep->nota_reparacion !== null
                        ? (int) $rep->nota_reparacion
                        : (int) ($notaLapso?->nota_definitiva ?? $calif?->nota ?? 0);

                    if ($notaDef <= 0) {
                        continue;
                    }

                    $aprobada = $notaDef >= $notaAprobatoria;
                    if (! $aprobada) {
                        $quedadasCount++;
                    }

                    $areasEvaluadas[] = [
                        'gaf' => $gaf,
                        'carga_id' => $carga?->id ?? $calif?->carga_academica_id,
                        'status' => $aprobada ? 'aprobada' : 'pendiente',
                        'condicion' => $aprobada ? ProsecucionArea::CONDICION_APROBADA : ProsecucionArea::CONDICION_QUEDADA,
                        'tipo_proceso' => $rep && $rep->nota_reparacion !== null
                            ? ProsecucionArea::PROCESO_REVISION
                            : ProsecucionArea::PROCESO_REGULAR,
                        'nota_resultado' => max(1, min(20, $notaDef)),
                    ];
                }

                $pierdeAnio = $quedadasCount > $maxQuedadas;
                $estatusFinal = $pierdeAnio
                    ? PromocionAnual::ESTATUS_REPROBADO
                    : ($quedadasCount > 0 ? PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE : PromocionAnual::ESTATUS_PROMOVIDO);

                $prosecucion = InscripcionProsecucion::firstOrCreate(
                    ['inscripcion_id' => $insc->id],
                    [
                        'anio_escolar_id' => $anio->id,
                        'grado_id' => $insc->grado_id,
                        'seccion_id' => $seccion->id,
                        'promovido' => ! $pierdeAnio,
                        'repite_grado' => $pierdeAnio,
                        'observaciones' => 'Resultado anual consolidado',
                        'acepta_normas_contrato' => true,
                        'status' => 'Activo',
                    ]
                );

                $prosecucion->update([
                    'promovido' => ! $pierdeAnio,
                    'repite_grado' => $pierdeAnio,
                ]);

                foreach ($areasEvaluadas as $ev) {
                    $statusArea = $pierdeAnio && $ev['condicion'] === ProsecucionArea::CONDICION_QUEDADA
                        ? 'reprobada'
                        : $ev['status'];
                    $condicionArea = $pierdeAnio && $ev['condicion'] === ProsecucionArea::CONDICION_QUEDADA
                        ? ProsecucionArea::CONDICION_REPROBADA
                        : $ev['condicion'];

                    ProsecucionArea::updateOrCreate(
                        [
                            'inscripcion_prosecucion_id' => $prosecucion->id,
                            'grado_area_formacion_id' => $ev['gaf']->id,
                        ],
                        [
                            'inscripcion_id' => $insc->id,
                            'status' => $statusArea,
                            'condicion' => $condicionArea,
                            'tipo_proceso' => $ev['tipo_proceso'],
                            'nota_resultado' => $ev['nota_resultado'],
                            'carga_academica_id' => $ev['carga_id'],
                        ]
                    );
                }

                $promocion = $this->sincronizarPromocionDesdeProsecucion(
                    $insc,
                    $prosecucion,
                    $anio->id,
                    $seccion->id,
                    $maxQuedadas,
                    $usuario->id
                );

                $resumen['procesados']++;
                match ($promocion->estatus) {
                    PromocionAnual::ESTATUS_PROMOVIDO => $resumen['promovidos']++,
                    PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE => $resumen['promovidos_pendiente']++,
                    default => $resumen['reprobados']++,
                };
            }

            return $resumen;
        });
    }

    /**
     * Registra la evaluación de un momento (oct, dic, ene, jun) para un área quedada en `prosecucion_areas`.
     * Si agota el 4to momento (jun) sin aprobar (>= 10), el estudiante pierde el año.
     *
     * @return array{prosecucion_area: ProsecucionArea, aprobada: bool, pierde_anio: bool}
     */
    public function registrarMomentoAreaQuedada(
        ProsecucionArea $prosecucionArea,
        ?string $momento,
        int $nota,
        ?int $cargaAcademicaId,
        User $usuario
    ): array {
        if (! AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permiten cambios en áreas quedadas.');
        }

        if (! $momento || ! in_array($momento, ProsecucionArea::MOMENTOS_VALIDOS, true)) {
            throw new DomainException('El momento (oct, dic, ene, jun) es obligatorio cuando el proceso es área quedada.');
        }

        if ($nota < 1 || $nota > 20) {
            throw new DomainException('La nota del área quedada debe estar entre 1 y 20.');
        }

        $prosecucionArea->loadMissing(['inscripcionProsecucion.inscripcion', 'gradoAreaFormacion']);
        $insc = $prosecucionArea->inscripcion ?? $prosecucionArea->inscripcionProsecucion?->inscripcion;
        $anioId = $insc?->anio_escolar_id ?? AnioEscolarSeleccionado::id();
        $notaAprobatoria = (int) (ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->value('nota_aprobatoria') ?? 10);

        if ($prosecucionArea->condicion === ProsecucionArea::CONDICION_APROBADA || $prosecucionArea->status === 'aprobada') {
            throw new DomainException('Esta área quedada ya fue aprobada anteriormente.');
        }

        return DB::transaction(function () use ($prosecucionArea, $momento, $nota, $cargaAcademicaId, $notaAprobatoria, $insc, $usuario): array {
            $aprobada = $nota >= $notaAprobatoria;
            $agotoCuatroMomentos = ! $aprobada && $momento === 'jun';

            $nuevoStatus = $aprobada
                ? 'aprobada'
                : ($agotoCuatroMomentos ? 'reprobada' : 'pendiente');
            $nuevaCondicion = $aprobada
                ? ProsecucionArea::CONDICION_APROBADA
                : ($agotoCuatroMomentos ? ProsecucionArea::CONDICION_REPROBADA : ProsecucionArea::CONDICION_QUEDADA);

            $prosecucionArea->update([
                'inscripcion_id' => $prosecucionArea->inscripcion_id ?? $insc?->id,
                'status' => $nuevoStatus,
                'condicion' => $nuevaCondicion,
                'tipo_proceso' => ProsecucionArea::PROCESO_AREA_QUEDADA,
                'momento' => $momento,
                'nota_resultado' => $nota,
                'carga_academica_id' => $cargaAcademicaId ?? $prosecucionArea->carga_academica_id,
            ]);

            if ($insc && $prosecucionArea->inscripcionProsecucion) {
                $maxQuedadas = (int) (ConfiguracionEvaluacion::where('anio_escolar_id', $insc->anio_escolar_id)->value('max_areas_pendientes') ?? self::MAX_AREAS_QUEDADAS);
                $observacion = $agotoCuatroMomentos
                    ? 'Agotó los 4 momentos (hasta junio) en área quedada sin aprobar.'
                    : null;

                $this->sincronizarPromocionDesdeProsecucion(
                    $insc,
                    $prosecucionArea->inscripcionProsecucion,
                    $insc->anio_escolar_id,
                    $insc->seccion_id,
                    $maxQuedadas,
                    $usuario->id,
                    $observacion,
                    $agotoCuatroMomentos
                );
            }

            // Sincronizar en nota_materia_pendientes si hay inscripción y área
            if ($insc && $prosecucionArea->gradoAreaFormacion) {
                $numMomento = array_search($momento, ProsecucionArea::MOMENTOS_VALIDOS, true) + 1;
                NotaMateriaPendiente::updateOrCreate(
                    [
                        'inscripcion_id' => $insc->id,
                        'area_formacion_id' => $prosecucionArea->gradoAreaFormacion->area_formacion_id,
                        'momento' => $numMomento,
                    ],
                    [
                        'grado_origen_id' => $prosecucionArea->gradoAreaFormacion->grado_id,
                        'carga_academica_id' => $cargaAcademicaId ?? $prosecucionArea->carga_academica_id,
                        'nota' => $nota,
                        'estado' => $aprobada
                            ? NotaMateriaPendiente::ESTADO_APROBADA
                            : ($agotoCuatroMomentos ? NotaMateriaPendiente::ESTADO_REPROBADA : NotaMateriaPendiente::ESTADO_EN_CURSO),
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => now(),
                    ]
                );
            }

            return [
                'prosecucion_area' => $prosecucionArea->fresh(),
                'aprobada' => $aprobada,
                'pierde_anio' => $agotoCuatroMomentos,
            ];
        });
    }

    /**
     * Obtiene el último lapso del año que realmente tiene notas cargadas para las inscripciones dadas.
     */
    private function resolverUltimoLapsoConNotas(int $anioEscolarId, array $inscripcionIds): ?Lapso
    {
        $lapsos = Lapso::where('anio_escolar_id', $anioEscolarId)
            ->orderByDesc('numero')
            ->get();

        foreach ($lapsos as $lapso) {
            $tieneNotas = NotaLapso::where('lapso_id', $lapso->id)
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->exists()
                || Calificacion::where('lapso_id', $lapso->id)
                    ->whereIn('inscripcion_id', $inscripcionIds)
                    ->exists();

            if ($tieneNotas) {
                return $lapso;
            }
        }

        return $lapsos->first();
    }

    /**
     * Mantiene sincronizados ambos listados (Resumen en `promocion_anuals` y Detalle en `prosecucion_areas`).
     */
    private function sincronizarPromocionDesdeProsecucion(
        Inscripcion $insc,
        InscripcionProsecucion $prosecucion,
        int $anioEscolarId,
        int $seccionId,
        int $maxQuedadas,
        int $usuarioId,
        ?string $observacion = null,
        bool $forzarReprobado = false
    ): PromocionAnual {
        $areas = ProsecucionArea::where('inscripcion_prosecucion_id', $prosecucion->id)->get();

        $aprobadasCount = $areas->filter(function (ProsecucionArea $a) {
            return in_array($a->condicion, [ProsecucionArea::CONDICION_APROBADA, ProsecucionArea::CONDICION_EXONERADA], true)
                || ($a->condicion === null && $a->status === 'aprobada');
        })->count();

        $quedadasCount = $areas->filter(function (ProsecucionArea $a) {
            return in_array($a->condicion, [ProsecucionArea::CONDICION_QUEDADA, ProsecucionArea::CONDICION_REPROBADA], true)
                || ($a->condicion === null && in_array($a->status, ['pendiente', 'reprobada'], true));
        })->count();

        $tieneReprobadaDefinitiva = $forzarReprobado
            || $areas->contains(fn (ProsecucionArea $a) => $a->condicion === ProsecucionArea::CONDICION_REPROBADA || $a->status === 'reprobada');

        $pierdeAnio = $tieneReprobadaDefinitiva || $quedadasCount > $maxQuedadas;
        $estatus = $pierdeAnio
            ? PromocionAnual::ESTATUS_REPROBADO
            : ($quedadasCount > 0 ? PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE : PromocionAnual::ESTATUS_PROMOVIDO);

        $prosecucion->update([
            'promovido' => ! $pierdeAnio,
            'repite_grado' => $pierdeAnio,
        ]);

        return PromocionAnual::updateOrCreate(
            ['inscripcion_id' => $insc->id],
            [
                'anio_escolar_id' => $anioEscolarId,
                'grado_id' => $insc->grado_id,
                'seccion_id' => $seccionId,
                'estatus' => $estatus,
                'areas_aprobadas' => $aprobadasCount,
                'areas_reprobadas' => $quedadasCount,
                'observacion' => $observacion,
                'procesado_por_id' => $usuarioId,
                'procesado_at' => now(),
            ]
        );
    }
}
