<?php

namespace App\Services\Notas;

use App\Models\ProcesoCierreLapso;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\AnioEscolar;
use App\Models\Calificacion;
use App\Models\CargaAcademica;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\Lapso;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Seguimiento en tiempo real de docentes con cargas de calificaciones pendientes
 * o fuera de plazo por sección, área de formación y corte/lapso (consultas en lote, sin N+1).
 */
class SeguimientoDocentesService
{
    public const ESTADO_FUERA_PLAZO = 'fuera_de_plazo';
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_PARCIAL = 'parcial';
    public const ESTADO_COMPLETA = 'completa';

    public function resumenSeguimiento(
        AnioEscolar $anio,
        ?int $lapsoId = null,
        ?int $corteId = null,
        ?int $seccionId = null,
        ?int $areaId = null,
        ?int $docenteId = null
    ): array {
        $lapsos = Lapso::where('anio_escolar_id', $anio->id)
            ->whereIn('estado', [EstadoLapso::Abierto->value, EstadoLapso::Cerrado->value])
            ->with([
                'cortes' => fn ($q) => $q
                    ->whereIn('estado', [EstadoCorte::Abierto->value, EstadoCorte::Cerrado->value])
                    ->orderBy('numero'),
            ])
            ->orderBy('numero')
            ->get();

        $lapsoSeleccionado = $lapsoId
            ? $lapsos->firstWhere('id', $lapsoId)
            : ($lapsos->first(fn ($l) => $l->estado === EstadoLapso::Abierto) ?? $lapsos->last());

        $cortesDelLapso = $lapsoSeleccionado ? $lapsoSeleccionado->cortes : collect();
        $corteSeleccionado = $corteId
            ? $cortesDelLapso->firstWhere('id', $corteId)
            : null;

        $cortesAEvaluar = $corteSeleccionado
            ? collect([$corteSeleccionado])
            : $cortesDelLapso;

        $cargas = CargaAcademica::with([
            'docente.persona',
            'areaFormacion',
            'gradoSeccion.grado',
            'gradoSeccion.seccion',
            'grupoEstable',
        ])
            ->where('activa', true)
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anio->id))
            ->when($seccionId, fn ($q) => $q->whereHas('gradoSeccion', fn ($gs) => $gs->where('seccion_id', $seccionId)))
            ->when($areaId, fn ($q) => $q->where('area_formacion_id', $areaId))
            ->when($docenteId, fn ($q) => $q->where('docente_id', $docenteId))
            ->orderBy('tipo')
            ->orderBy('id')
            ->get();

        if (! $lapsoSeleccionado || $cargas->isEmpty()) {
            return [
                'lapsos' => $lapsos,
                'lapso_seleccionado' => $lapsoSeleccionado,
                'cortes_del_lapso' => $cortesDelLapso,
                'corte_seleccionado' => $corteSeleccionado,
                'filas' => collect(),
                'kpis' => [
                    'total' => 0,
                    'fuera_de_plazo' => 0,
                    'pendientes' => 0,
                    'parciales' => 0,
                    'completas' => 0,
                    'docentes_pendientes' => 0,
                    'resumen_cortes' => collect(),
                    'docentes_alerta_cierre' => [],
                ],
            ];
        }

        // 1 consulta: estudiantes activos por sección
        $seccionIds = $cargas->map(fn ($c) => $c->gradoSeccion?->seccion_id)->filter()->unique()->values()->all();
        $inscripcionesBase = Inscripcion::where('anio_escolar_id', $anio->id)
            ->whereIn('status', ['Activo', '1', 1]);
        if (Schema::hasColumn('inscripcions', 'fecha_retiro')) {
            $inscripcionesBase->whereNull('fecha_retiro');
        }

        $totalEstPorSeccion = $seccionIds !== []
            ? (clone $inscripcionesBase)
                ->whereIn('seccion_id', $seccionIds)
                ->selectRaw('seccion_id, COUNT(*) as total')
                ->groupBy('seccion_id')
                ->pluck('total', 'seccion_id')
            : collect();

        // 1 consulta: áreas literales de los grados presentes
        $gradoIds = $cargas->map(fn ($c) => $c->gradoSeccion?->grado_id)->filter()->unique()->values()->all();
        $literalesPorGrado = $this->mapaAreasLiterales($gradoIds);

        $cargaIds = $cargas->pluck('id')->all();
        $corteIds = $cortesAEvaluar->pluck('id')->all();

        // 1 consulta: conteo de CorteNota y última fecha de carga por (carga, corte)
        $statsCortes = ($corteIds !== [])
            ? CorteNota::whereIn('carga_academica_id', $cargaIds)
                ->whereIn('corte_id', $corteIds)
                ->whereNotNull('nota_corte')
                ->where(function ($q) {
                    $q->where('nota_corte', '>', 0)
                        ->orWhereNull('observacion')
                        ->orWhere('observacion', 'not like', 'Sin nota al cerrar%');
                })
                ->selectRaw('carga_academica_id, corte_id, COUNT(*) as total, MAX(cargado_at) as ultima_carga')
                ->groupBy('carga_academica_id', 'corte_id')
                ->get()
                ->keyBy(fn ($r) => "{$r->carga_academica_id}_{$r->corte_id}")
            : collect();

        // 1 consulta: conteo de Calificacion cualitativas por carga en este lapso
        $statsLiterales = Calificacion::whereIn('carga_academica_id', $cargaIds)
            ->where('lapso_id', $lapsoSeleccionado->id)
            ->whereNotNull('literal')
            ->where('literal', '!=', '')
            ->selectRaw('carga_academica_id, COUNT(*) as total, MAX(cargado_at) as ultima_carga')
            ->groupBy('carga_academica_id')
            ->get()
            ->keyBy('carga_academica_id');

        $cargaService = new CargaNotasService();
        $ahora = now();
        $filas = collect();

        foreach ($cargas as $carga) {
            $esGrupo = $carga->tipo === TipoAsignacionNota::GrupoEstable;
            $gradoId = (int) ($carga->gradoSeccion?->grado_id ?? 0);
            $secId = $carga->gradoSeccion?->seccion_id;

            $esCualitativa = $esGrupo
                || ($carga->area_formacion_id && isset($literalesPorGrado[$gradoId][(int) $carga->area_formacion_id]));

            $esperadas = $esGrupo
                ? $cargaService->estudiantesElegibles($carga, $anio->id)->count()
                : (int) ($secId ? ($totalEstPorSeccion->get($secId) ?? 0) : 0);

            if ($esperadas <= 0) {
                continue;
            }

            $nombreArea = $esGrupo
                ? '[Grupo Estable] ' . ($carga->grupoEstable?->nombre_grupo_estable ?? 'Sin nombre')
                : ($carga->areaFormacion?->nombre_area_formacion ?? 'Área');

            $nombreSeccion = $carga->gradoSeccion
                ? trim(($carga->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion->seccion?->nombre ?? ''))
                : 'Grupo Estable';

                        $nombreDocente = preg_replace('/\s+/', ' ', trim($carga->docente?->nombre_completo ?? 'Sin docente'));
            $cedulaDocente = $carga->docente?->persona?->numero_documento ?? '—';

            if ($esCualitativa) {
                if ($corteSeleccionado !== null) {
                    continue;
                }

                $st = $statsLiterales->get($carga->id);
                $cargadas = (int) ($st?->total ?? 0);
                $ultimaCarga = $st?->ultima_carga ? Carbon::parse($st->ultima_carga) : null;
                $fechaLimite = $lapsoSeleccionado->fecha_limite_carga;
                $estaCerrado = $lapsoSeleccionado->estado === EstadoLapso::Cerrado;

                $filas->push($this->construirFila(
                    $carga,
                    $lapsoSeleccionado,
                    null,
                    $nombreDocente,
                    $cedulaDocente,
                    $nombreArea,
                    $nombreSeccion,
                    true,
                    $esperadas,
                    $cargadas,
                    $fechaLimite,
                    $estaCerrado,
                    $ultimaCarga,
                    $ahora
                ));
            } else {
                foreach ($cortesAEvaluar as $corte) {
                    $st = $statsCortes->get("{$carga->id}_{$corte->id}");
                    $cargadas = (int) ($st?->total ?? 0);
                    $ultimaCarga = $st?->ultima_carga ? Carbon::parse($st->ultima_carga) : null;
                    $fechaLimite = $corte->fecha_limite_carga;
                    $estaCerrado = $corte->estado === EstadoCorte::Cerrado;

                    $filas->push($this->construirFila(
                        $carga,
                        $lapsoSeleccionado,
                        $corte,
                        $nombreDocente,
                        $cedulaDocente,
                        $nombreArea,
                        $nombreSeccion,
                        false,
                        $esperadas,
                        $cargadas,
                        $fechaLimite,
                        $estaCerrado,
                        $ultimaCarga,
                        $ahora
                    ));
                }
            }
        }

        // Ordenar por urgencia: fuera de plazo -> pendiente -> parcial -> completa
        $prioridad = [
            self::ESTADO_FUERA_PLAZO => 1,
            self::ESTADO_PENDIENTE => 2,
            self::ESTADO_PARCIAL => 3,
            self::ESTADO_COMPLETA => 4,
        ];

        $filas = $filas->sortBy(function (array $f) use ($prioridad) {
            return sprintf(
                '%d_%04d_%s_%s',
                $prioridad[$f['estado']] ?? 9,
                9999 - $f['dias_atraso'],
                mb_strtolower($f['docente']),
                mb_strtolower($f['seccion'])
            );
        })->values();

        $docentesPendientes = $filas
            ->filter(fn ($f) => $f['pendientes'] > 0)
            ->pluck('docente_id')
            ->filter()
            ->unique()
            ->count();

        // Resumen específico de avance POR CORTE (Corte 1, Corte 2, Corte 3, Corte 4)
        $resumenCortes = $cortesDelLapso->map(function (Corte $c) use ($filas) {
            $delCorte = $filas->where('corte_id', $c->id);
            $total = $delCorte->count();
            $completas = $delCorte->where('estado', self::ESTADO_COMPLETA)->count();
            $pendientes = $total - $completas;
            $pct = $total > 0 ? round(($completas * 100) / $total, 1) : 0.0;

            return [
                'corte_id' => $c->id,
                'numero' => $c->numero,
                'nombre' => $c->nombre,
                'estado_corte' => $c->estado->label(),
                'fecha_limite' => $c->fecha_limite_carga,
                'total_cargas' => $total,
                'completas' => $completas,
                'pendientes' => $pendientes,
                'porcentaje' => $pct,
            ];
        })->values();

        // Conteo de cortes completados por cada carga (ej: "2 de 4 cortes completos")
        $cortesPorCarga = $filas->where('es_cualitativa', false)->groupBy('carga_id');
        $filas = $filas->map(function (array $f) use ($cortesPorCarga) {
            if ($f['es_cualitativa']) {
                $f['cortes_completos'] = $f['estado'] === self::ESTADO_COMPLETA ? 1 : 0;
                $f['cortes_totales'] = 1;
            } else {
                $g = $cortesPorCarga->get($f['carga_id']) ?? collect();
                $f['cortes_completos'] = $g->where('estado', self::ESTADO_COMPLETA)->count();
                $f['cortes_totales'] = max(1, $g->count());
            }

            return $f;
        });

        // Alerta oficial del último cierre del lapso seleccionado (si el lapso fue cerrado con docentes faltantes)
        $ultimoCierre = ProcesoCierreLapso::where('lapso_id', $lapsoSeleccionado->id)
            ->where('estado', ProcesoCierreLapso::ESTADO_COMPLETADO)
            ->latest('id')
            ->first();
        $docentesAlertaCierre = $ultimoCierre?->docentes_pendientes_json ?? [];

        return [
            'lapsos' => $lapsos,
            'lapso_seleccionado' => $lapsoSeleccionado,
            'cortes_del_lapso' => $cortesDelLapso,
            'corte_seleccionado' => $corteSeleccionado,
            'resumen_cortes' => $resumenCortes,
            'docentes_alerta_cierre' => $docentesAlertaCierre,
            'filas' => $filas,
            'kpis' => [
                'total' => $filas->count(),
                'fuera_de_plazo' => $filas->where('estado', self::ESTADO_FUERA_PLAZO)->count(),
                'pendientes' => $filas->where('estado', self::ESTADO_PENDIENTE)->count(),
                'parciales' => $filas->where('estado', self::ESTADO_PARCIAL)->count(),
                'completas' => $filas->where('estado', self::ESTADO_COMPLETA)->count(),
                'docentes_pendientes' => $docentesPendientes,
            ],
        ];
    }

    private function construirFila(
        CargaAcademica $carga,
        Lapso $lapso,
        ?Corte $corte,
        string $nombreDocente,
        string $cedulaDocente,
        string $nombreArea,
        string $nombreSeccion,
        bool $esCualitativa,
        int $esperadas,
        int $cargadas,
        ?Carbon $fechaLimite,
        bool $periodoCerrado,
        ?Carbon $ultimaCarga,
        Carbon $ahora
    ): array {
        $cargadasAcotadas = min($cargadas, $esperadas);
        $pendientes = max(0, $esperadas - $cargadasAcotadas);
        $pctAvance = $esperadas > 0 ? round(($cargadasAcotadas * 100) / $esperadas, 1) : 100.0;

        $plazoVencido = $fechaLimite !== null && $ahora->gt($fechaLimite);
        $fueraDePlazo = $pendientes > 0 && ($plazoVencido || $periodoCerrado);
        $diasAtraso = ($fueraDePlazo && $fechaLimite !== null && $ahora->gt($fechaLimite))
            ? (int) max(1, $fechaLimite->diffInDays($ahora))
            : 0;

        if ($pendientes === 0) {
            $estado = self::ESTADO_COMPLETA;
        } elseif ($fueraDePlazo) {
            $estado = self::ESTADO_FUERA_PLAZO;
        } elseif ($cargadasAcotadas === 0) {
            $estado = self::ESTADO_PENDIENTE;
        } else {
            $estado = self::ESTADO_PARCIAL;
        }

        return [
            'carga_id' => $carga->id,
            'docente_id' => $carga->docente_id,
            'docente' => $nombreDocente,
            'cedula_docente' => $cedulaDocente,
            'area' => $nombreArea,
            'seccion' => $nombreSeccion,
            'es_cualitativa' => $esCualitativa,
            'lapso_id' => $lapso->id,
            'lapso_numero' => $lapso->numero,
            'corte_id' => $corte?->id,
            'corte_numero' => $corte?->numero,
            'periodo_etiqueta' => $corte
            ? "Corte {$corte->numero} · Lapso {$lapso->numero}"
            : "Lapso {$lapso->numero} (Cualitativa)",
            'periodo_estado' => $corte ? $corte->estado->label() : $lapso->estado->label(),
            'esperadas' => $esperadas,
            'cargadas' => $cargadasAcotadas,
            'pendientes' => $pendientes,
            'porcentaje_avance' => $pctAvance,
            'fecha_limite' => $fechaLimite,
            'ultima_carga' => $ultimaCarga,
            'fuera_de_plazo' => $fueraDePlazo,
            'dias_atraso' => $diasAtraso,
            'estado' => $estado,
        ];
    }

    /** @return array<int, array<int, true>> */
    private function mapaAreasLiterales(array $gradoIds): array
    {
        if ($gradoIds === []) {
            return [];
        }

        $col = Schema::hasColumn('grado_area_formacions', 'tipo_escala') ? 'tipo_escala' : 'escala';
        if (! Schema::hasColumn('grado_area_formacions', $col)) {
            return [];
        }

        $mapa = [];
        GradoAreaFormacion::whereIn('grado_id', $gradoIds)
            ->whereRaw("LOWER({$col}) = 'literal'")
            ->get(['grado_id', 'area_formacion_id'])
            ->each(function ($row) use (&$mapa) {
                $mapa[(int) $row->grado_id][(int) $row->area_formacion_id] = true;
            });

        return $mapa;
    }
}
