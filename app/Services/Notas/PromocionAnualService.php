<?php

namespace App\Services\Notas;

use App\Enums\TipoAsignacionNota;
use App\Models\AnioEscolar;
use App\Models\Calificacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\EscalaLiteral;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\Institucion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Models\NotaMateriaPendiente;
use App\Models\PromocionAnual;
use App\Models\Reparacion;
use App\Models\Seccion;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Procesa por tanda (Año y Sección) la Promoción Anual oficial de Media General:
 * evalúa definitivas numéricas, cualitativas (OYC y Grupos Estables), resultados
 * de reparaciones y materias pendientes de años anteriores.
 */
class PromocionAnualService
{
    public function __construct(
        private readonly RedondeoNotaService $redondeo,
        private readonly NotaMateriaPendienteService $materiaPendienteService
    ) {}

    /**
     * Procesa y guarda automáticamente la promoción anual de todos los estudiantes
     * activos de una sección dentro de una transacción.
     *
     * @return array{procesados: int, promovidos: int, en_reparacion: int, promovidos_pendiente: int, reprobados: int}
     */
    public function procesarSeccion(AnioEscolar $anio, Seccion $seccion, User $usuario): array
    {
        $config = $this->obtenerConfiguracion($anio->id);
        $notaAprobatoria = (int) $config->nota_aprobatoria;
        $maxAreasPendientes = (int) ($config->max_areas_pendientes ?? 2);
        $maxMomentos = (int) ($config->momentos_quedada ?? 4);

        $inscripciones = Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
            ->where('anio_escolar_id', $anio->id)
            ->where('seccion_id', $seccion->id)
            ->whereIn('status', ['Activo', '1', 1])
            ->when(Schema::hasColumn('inscripcions', 'fecha_retiro'), fn ($q) => $q->whereNull('fecha_retiro'))
            ->get();

        if ($inscripciones->isEmpty()) {
            throw new DomainException('No hay estudiantes activos en la sección seleccionada para procesar.');
        }

        $lapsos = Lapso::where('anio_escolar_id', $anio->id)->orderBy('numero')->get();
        if ($lapsos->isEmpty()) {
            throw new DomainException('No existen lapsos registrados para este año escolar.');
        }

        $inscripcionIds = $inscripciones->pluck('id')->all();
        $lapsoIds = $lapsos->pluck('id')->all();
        $escalas = EscalaLiteral::delAnio($anio->id)->orderBy('letra')->get();
        $areasLiterales = $this->areasLiteralesDelGrado((int) $seccion->grado_id);

        // Precargar en lote (cero N+1)
        $notasPorInsc = NotaLapso::with(['areaFormacion', 'lapso:id,numero'])
            ->whereIn('inscripcion_id', $inscripcionIds)
            ->whereIn('lapso_id', $lapsoIds)
            ->get()
            ->groupBy('inscripcion_id');

        if ($notasPorInsc->isEmpty()) {
            throw new DomainException(
                'No se puede procesar la promoción anual de esta sección porque todavía no tiene notas oficiales de lapsos cerrados.'
            );
        }

        $gradosPorNumero = Grado::where('status', true)
            ->get()
            ->keyBy(fn (Grado $g) => (int) preg_replace('/\D+/', '', (string) $g->numero_grado));

        $califsCualPorInsc = Calificacion::with(['cargaAcademica.areaFormacion', 'cargaAcademica.grupoEstable', 'lapso:id,numero'])
            ->whereIn('inscripcion_id', $inscripcionIds)
            ->whereIn('lapso_id', $lapsoIds)
            ->whereNotNull('literal')
            ->where('literal', '!=', '')
            ->get()
            ->groupBy('inscripcion_id');

        $reparacionesPorInsc = Reparacion::whereIn('inscripcion_id', $inscripcionIds)
            ->get()
            ->groupBy('inscripcion_id');

        $pendientesPorInsc = NotaMateriaPendiente::with('areaFormacion')
            ->whereIn('inscripcion_id', $inscripcionIds)
            ->get()
            ->groupBy('inscripcion_id');

        $reporteSvc = new ReporteNotasService($this->redondeo, $this->materiaPendienteService);

        return DB::transaction(function () use (
            $anio,
            $seccion,
            $usuario,
            $inscripciones,
            $config,
            $notaAprobatoria,
            $maxAreasPendientes,
            $maxMomentos,
            $escalas,
            $areasLiterales,
            $notasPorInsc,
            $califsCualPorInsc,
            $reparacionesPorInsc,
            $pendientesPorInsc,
            $gradosPorNumero,
            $reporteSvc
        ): array {
            $ahora = now();
            $contadores = [
                'procesados' => 0,
                'promovidos' => 0,
                'en_reparacion' => 0,
                'promovidos_pendiente' => 0,
                'reprobados' => 0,
            ];

            foreach ($inscripciones as $insc) {
                $eval = $this->evaluarEstudiante(
                    $insc,
                    $notasPorInsc->get($insc->id) ?? collect(),
                    $califsCualPorInsc->get($insc->id) ?? collect(),
                    $reparacionesPorInsc->get($insc->id) ?? collect(),
                    $pendientesPorInsc->get($insc->id) ?? collect(),
                    $areasLiterales,
                    $escalas,
                    $config,
                    $notaAprobatoria,
                    $maxAreasPendientes,
                    $maxMomentos,
                    $gradosPorNumero,
                    $reporteSvc
                );

                PromocionAnual::updateOrCreate(
                    ['inscripcion_id' => $insc->id],
                    [
                        'anio_escolar_id' => $anio->id,
                        'grado_id' => $insc->grado_id,
                        'grado_destino_id' => $eval['grado_destino_id'],
                        'seccion_id' => $seccion->id,
                        'estatus' => $eval['estatus'],
                        'promedio_final' => $eval['promedio_final'],
                        'areas_aprobadas' => $eval['areas_aprobadas'],
                        'areas_reprobadas' => $eval['areas_reprobadas'],
                        'areas_cualitativas_aprobadas' => $eval['cual_aprobadas'],
                        'areas_cualitativas_reprobadas' => $eval['cual_reprobadas'],
                        'areas_pendientes_reprobadas' => $eval['mp_reprobadas'],
                        'detalle_areas_reprobadas' => $eval['detalle_reprobadas'],
                        'observacion' => $eval['observacion'],
                        'procesado_por_id' => $usuario->id,
                        'procesado_at' => $ahora,
                    ]
                );

                $contadores['procesados']++;
                match ($eval['estatus']) {
                    PromocionAnual::ESTATUS_PROMOVIDO => $contadores['promovidos']++,
                    PromocionAnual::ESTATUS_EN_REPARACION => $contadores['en_reparacion']++,
                    PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE => $contadores['promovidos_pendiente']++,
                    default => $contadores['reprobados']++,
                };
            }

            return $contadores;
        });
    }

    /**
     * Evalúa a un estudiante con todas sus áreas (numéricas + cualitativas + reparaciones + materia pendiente).
     */
    private function evaluarEstudiante(
        Inscripcion $insc,
        Collection $notasLapso,
        Collection $califsCualitativas,
        Collection $reparaciones,
        Collection $materiasPendientes,
        array $areasLiterales,
        Collection $escalas,
        ConfiguracionEvaluacion $config,
        int $notaAprobatoria,
        int $maxAreasPendientes,
        int $maxMomentos,
        Collection $gradosPorNumero,
        ReporteNotasService $reporteSvc
    ): array {
        $repPorArea = $reparaciones->keyBy('area_formacion_id');

        $areasAprobadas = 0;
        $areasReprobadasFinal = 0;
        $cualAprobadas = 0;
        $cualReprobadasFinal = 0;
        $tieneReparacionPendiente = false;
        $definitivasNumericas = [];
        $detalleReprobadas = [];

        // 1. Evaluar áreas de formación numéricas (nota_lapsos)
        $porArea = $notasLapso->groupBy('area_formacion_id');
        foreach ($porArea as $areaId => $grupo) {
            $areaIdInt = (int) $areaId;
            if (isset($areasLiterales[$areaIdInt])) {
                continue; // se evalúa en bloque cualitativo
            }

            $nombreArea = $grupo->first()?->areaFormacion?->nombre_area_formacion ?? "Área #{$areaIdInt}";
            $suma = $grupo->sum(fn (NotaLapso $n) => (int) $n->nota_lapso);
            $df = $this->redondeo->redondear(
                $suma / max(1, $grupo->count()),
                $config->regla_redondeo,
                (int) $config->nota_minima,
                (int) $config->nota_maxima
            );

            $rep = $repPorArea->get($areaIdInt);
            $notaFinalEfectiva = $df;

            if ($df >= $notaAprobatoria) {
                $areasAprobadas++;
            } elseif ($rep && $rep->estado === Reparacion::ESTADO_APROBADA && $rep->nota_reparacion !== null) {
                $notaFinalEfectiva = (int) $rep->nota_reparacion;
                $areasAprobadas++;
            } elseif ($rep && in_array($rep->estado, [Reparacion::ESTADO_REPROBADA, Reparacion::ESTADO_NO_PRESENTO], true)) {
                $areasReprobadasFinal++;
                $detalleReprobadas[] = [
                    'area_id' => $areaIdInt,
                    'area' => $nombreArea,
                    'tipo' => 'numerica',
                    'nota_previa' => $df,
                    'reparacion' => $rep->estado === Reparacion::ESTADO_NO_PRESENTO ? 'NP' : $rep->nota_reparacion,
                    'motivo' => $rep->etiquetaEstado(),
                ];
            } else {
                // Reprobó en lapsos y aún no concluye su reparación (convocado o sin registrar)
                $tieneReparacionPendiente = true;
                $areasReprobadasFinal++;
                $detalleReprobadas[] = [
                    'area_id' => $areaIdInt,
                    'area' => $nombreArea,
                    'tipo' => 'numerica',
                    'nota_previa' => $df,
                    'reparacion' => 'Pendiente',
                    'motivo' => 'Requiere evaluación de reparación',
                ];
            }

            $definitivasNumericas[] = $notaFinalEfectiva;
        }

        // 2. Evaluar áreas cualitativas (Orientación y Convivencia + Grupos Estables)
        $cualPorCarga = $califsCualitativas->groupBy('carga_academica_id');
        foreach ($cualPorCarga as $grupoCual) {
            $carga = $grupoCual->first()?->cargaAcademica;
            if (! $carga) {
                continue;
            }

            $letras = $grupoCual->sortBy(fn ($c) => $c->lapso?->numero ?? 0)->pluck('literal')->all();
            $dfLetra = $reporteSvc->calcularLiteralDefinitivo($letras, $escalas, $config);
            if ($dfLetra === null) {
                continue;
            }

            $esGrupo = $carga->tipo === TipoAsignacionNota::GrupoEstable;
            $nombreCual = $esGrupo
                ? 'Grupo Estable: ' . ($carga->grupoEstable?->nombre_grupo_estable ?? 'Sin nombre')
                : ($carga->areaFormacion?->nombre_area_formacion ?? 'Área Cualitativa');

            $rep = $carga->area_formacion_id ? $repPorArea->get((int) $carga->area_formacion_id) : null;
            $letraAprobada = strtoupper($dfLetra) !== 'E';

            if ($letraAprobada || ($rep && $rep->estado === Reparacion::ESTADO_APROBADA)) {
                $cualAprobadas++;
            } elseif ($rep && in_array($rep->estado, [Reparacion::ESTADO_REPROBADA, Reparacion::ESTADO_NO_PRESENTO], true)) {
                $cualReprobadasFinal++;
                $detalleReprobadas[] = [
                    'area_id' => $carga->area_formacion_id,
                    'area' => $nombreCual,
                    'tipo' => 'cualitativa',
                    'nota_previa' => $dfLetra,
                    'reparacion' => $rep->estado === Reparacion::ESTADO_NO_PRESENTO ? 'NP' : $rep->literal_reparacion,
                    'motivo' => $rep->etiquetaEstado(),
                ];
            } else {
                $tieneReparacionPendiente = true;
                $cualReprobadasFinal++;
                $detalleReprobadas[] = [
                    'area_id' => $carga->area_formacion_id,
                    'area' => $nombreCual,
                    'tipo' => 'cualitativa',
                    'nota_previa' => $dfLetra,
                    'reparacion' => 'Pendiente',
                    'motivo' => 'Literal reprobatorio (E) · Requiere reparación',
                ];
            }
        }

        // 3. Evaluar materias pendientes de años anteriores (4 momentos)
        $mpReprobadas = 0;
        foreach ($materiasPendientes->groupBy('area_formacion_id') as $areaMpId => $grupoMp) {
            $aprobadaMp = $grupoMp->contains(fn (NotaMateriaPendiente $r) => (int) $r->nota >= $notaAprobatoria);
            $agotoMomentos = $grupoMp->pluck('momento')->unique()->count() >= $maxMomentos
                || $grupoMp->contains(fn (NotaMateriaPendiente $r) => $r->estado === NotaMateriaPendiente::ESTADO_REPROBADA);

            if (! $aprobadaMp && $agotoMomentos) {
                $mpReprobadas++;
                $detalleReprobadas[] = [
                    'area_id' => (int) $areaMpId,
                    'area' => ($grupoMp->first()?->areaFormacion?->nombre_area_formacion ?? 'Área Pendiente') . ' (Materia Pendiente)',
                    'tipo' => 'materia_pendiente',
                    'nota_previa' => $grupoMp->max('nota'),
                    'reparacion' => '4 momentos agotados',
                    'motivo' => 'No aprobó la materia pendiente en sus 4 oportunidades',
                ];
            }
        }

        if (($areasAprobadas + $areasReprobadasFinal) === 0) {
            $per = $insc->alumno?->persona;
            $nomEst = trim(($per?->primer_apellido ?? '') . ' ' . ($per?->primer_nombre ?? '')) ?: "Inscripción #{$insc->id}";

            throw new DomainException(
                "No se puede procesar la promoción anual: el estudiante {$nomEst} no tiene notas oficiales registradas (cierra primero los lapsos de la sección)."
            );
        }

        $totalReprobadas = $areasReprobadasFinal + $cualReprobadasFinal;
        $promedioFinal = $definitivasNumericas !== []
            ? round(array_sum($definitivasNumericas) / count($definitivasNumericas), 2)
            : 0.00;

        // 4. Determinación oficial del estatus de promoción anual (Media General) y año destino
        $numGradoActual = (int) preg_replace('/\D+/', '', (string) ($insc->grado?->numero_grado ?? '0'));
        $nombreGradoActual = $insc->grado?->nombre_grado ?? 'el año actual';
        $gradoSiguiente = $numGradoActual > 0 ? $gradosPorNumero->get($numGradoActual + 1) : null;
        $esUltimoAnio = $numGradoActual >= 5 && ! $gradoSiguiente;
        $textoSiguiente = $gradoSiguiente
            ? $gradoSiguiente->nombre_grado
            : ($esUltimoAnio ? 'Egresado (Bachiller)' : 'el año siguiente');

        $gradoDestinoId = null;

        if ($mpReprobadas > 0) {
            $estatus = PromocionAnual::ESTATUS_REPROBADO;
            $gradoDestinoId = $insc->grado_id;
            $obs = "Reprobó {$mpReprobadas} área(s) pendiente(s) tras agotar los {$maxMomentos} momentos pedagógicos. Repite {$nombreGradoActual}.";
        } elseif ($totalReprobadas === 0) {
            $estatus = PromocionAnual::ESTATUS_PROMOVIDO;
            $gradoDestinoId = $gradoSiguiente?->id;
            $obs = $esUltimoAnio
                ? 'Aprobó la totalidad de sus áreas de formación (numéricas y cualitativas). Egresado de Educación Media General (Bachiller).'
                : "Aprobó la totalidad de sus áreas de formación (numéricas y cualitativas). Promovido a {$textoSiguiente}.";
        } elseif ($tieneReparacionPendiente) {
            $estatus = PromocionAnual::ESTATUS_EN_REPARACION;
            $gradoDestinoId = null;
            $obs = "Convocado a reparación en {$totalReprobadas} área(s) de formación antes del dictamen definitivo.";
        } elseif ($totalReprobadas <= $maxAreasPendientes) {
            $estatus = PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE;
            $gradoDestinoId = $gradoSiguiente?->id;
            $obs = $esUltimoAnio
                ? "Egresado pendiente por {$totalReprobadas} área(s) de formación (máximo permitido: {$maxAreasPendientes})."
                : "Promovido a {$textoSiguiente} con {$totalReprobadas} área(s) de formación pendiente(s) (máximo permitido: {$maxAreasPendientes}).";
        } else {
            $estatus = PromocionAnual::ESTATUS_REPROBADO;
            $gradoDestinoId = $insc->grado_id;
            $obs = "Reprobó {$totalReprobadas} áreas tras el proceso de reparación (supera el máximo de {$maxAreasPendientes} pendientes). Repite {$nombreGradoActual}.";
        }

        return [
            'estatus' => $estatus,
            'grado_destino_id' => $gradoDestinoId,
            'promedio_final' => $promedioFinal,
            'areas_aprobadas' => $areasAprobadas,
            'areas_reprobadas' => $areasReprobadasFinal,
            'cual_aprobadas' => $cualAprobadas,
            'cual_reprobadas' => $cualReprobadasFinal,
            'mp_reprobadas' => $mpReprobadas,
            'detalle_reprobadas' => $detalleReprobadas,
            'observacion' => $obs,
        ];
    }

    /**
     * Datos consolidados para el Listado Oficial (Web + PDF) de:
     * 1. Estudiantes convocados/evaluados en Reparación.
     * 2. Estudiantes cursantes de Áreas de Formación Pendientes de años anteriores.
     */
    public function datosListadoReparacionYPendientes(AnioEscolar $anio, ?int $seccionId = null, ?int $areaId = null): array
    {
        $config = $this->obtenerConfiguracion($anio->id);
        $notaAprobatoria = (int) $config->nota_aprobatoria;
        $maxMomentos = (int) ($config->momentos_quedada ?? 4);
        $institucion = Institucion::plantelActivo();

        $reparaciones = Reparacion::with([
            'inscripcion.alumno.persona',
            'inscripcion.grado',
            'inscripcion.seccion',
            'areaFormacion',
        ])
            ->where('anio_escolar_id', $anio->id)
            ->when($seccionId, fn ($q) => $q->whereHas('inscripcion', fn ($i) => $i->where('seccion_id', $seccionId)))
            ->when($areaId, fn ($q) => $q->where('area_formacion_id', $areaId))
            ->get()
            ->sortBy(function (Reparacion $r) {
                $p = $r->inscripcion?->alumno?->persona;

                return sprintf(
                    '%s_%s_%s',
                    mb_strtolower(($r->inscripcion?->grado?->nombre_grado ?? '') . ' ' . ($r->inscripcion?->seccion?->nombre ?? '')),
                    mb_strtolower(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? '')),
                    mb_strtolower($r->areaFormacion?->nombre_area_formacion ?? '')
                );
            })
            ->values();

        $registrosMp = NotaMateriaPendiente::with([
            'inscripcion.alumno.persona',
            'inscripcion.grado',
            'inscripcion.seccion',
            'areaFormacion',
            'gradoOrigen',
        ])
            ->whereHas('inscripcion', function ($q) use ($anio, $seccionId) {
                $q->where('anio_escolar_id', $anio->id);
                if ($seccionId) {
                    $q->where('seccion_id', $seccionId);
                }
            })
            ->when($areaId, fn ($q) => $q->where('area_formacion_id', $areaId))
            ->orderBy('momento')
            ->get();

        $pendientes = $registrosMp
            ->groupBy(fn ($r) => "{$r->inscripcion_id}_{$r->area_formacion_id}")
            ->map(function (Collection $grupo) use ($maxMomentos, $notaAprobatoria) {
                $primero = $grupo->first();
                $porMom = $grupo->keyBy('momento');
                $momAprob = $grupo->first(fn (NotaMateriaPendiente $r) => (int) $r->nota >= $notaAprobatoria)?->momento;

                $celdas = [];
                for ($m = 1; $m <= $maxMomentos; $m++) {
                    if ($momAprob !== null && $m > $momAprob) {
                        $celdas[$m] = '*';
                    } elseif ($porMom->has($m)) {
                        $celdas[$m] = str_pad((string) $porMom->get($m)->nota, 2, '0', STR_PAD_LEFT);
                    } else {
                        $celdas[$m] = '—';
                    }
                }

                $estado = $momAprob !== null
                    ? 'Aprobada'
                    : ($porMom->has($maxMomentos) ? 'Reprobada' : 'En curso');

                return [
                    'inscripcion' => $primero->inscripcion,
                    'area' => $primero->areaFormacion?->nombre_area_formacion ?? 'Área',
                    'grado_origen' => $primero->gradoOrigen?->nombre_grado ?? 'Año anterior',
                    'momentos' => $celdas,
                    'estado' => $estado,
                ];
            })
            ->values();

        return [
            'anio' => $anio,
            'institucion' => $institucion,
            'logo_path' => $this->resolverLogoPath($institucion),
            'nota_aprobatoria' => $notaAprobatoria,
            'max_momentos' => $maxMomentos,
            'reparaciones' => $reparaciones,
            'pendientes' => $pendientes,
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
        ];
    }

    private function obtenerConfiguracion(int $anioEscolarId): ConfiguracionEvaluacion
    {
        return ConfiguracionEvaluacion::where('anio_escolar_id', $anioEscolarId)->first()
            ?? new ConfiguracionEvaluacion([
                'nota_minima' => 1,
                'nota_maxima' => 20,
                'nota_aprobatoria' => 10,
                'regla_redondeo' => 'half_up',
                'momentos_quedada' => 4,
                'max_areas_pendientes' => 2,
            ]);
    }

    /** @return array<int, true> */
    private function areasLiteralesDelGrado(int $gradoId): array
    {
        $col = Schema::hasColumn('grado_area_formacions', 'tipo_escala') ? 'tipo_escala' : 'escala';
        if (! Schema::hasColumn('grado_area_formacions', $col)) {
            return [];
        }

        return GradoAreaFormacion::where('grado_id', $gradoId)
            ->whereRaw("LOWER({$col}) = 'literal'")
            ->pluck('area_formacion_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }

    private function resolverLogoPath(?Institucion $institucion): ?string
    {
        $candidatos = array_filter([
            $institucion?->logo_ruta ? public_path($institucion->logo_ruta) : null,
            public_path('images/logo-liceo.png'),
            public_path('img/Liceo_logo.png'),
        ]);

        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        return null;
    }
}
