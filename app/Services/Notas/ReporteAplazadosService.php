<?php

namespace App\Services\Notas;

use App\Models\AnioEscolar;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\Institucion;
use App\Models\Lapso;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Reporte analítico de estudiantes aplazados (reprobados) por sección, área de formación
 * y corte evaluativo, usando la nota efectiva del corte (nota_art_112 ?? nota_corte).
 */
class ReporteAplazadosService
{
    public function datosAplazados(
        AnioEscolar $anio,
        ?User $usuario = null,
        ?int $lapsoId = null,
        ?int $corteId = null,
        ?int $seccionId = null,
        ?int $areaId = null
    ): array {
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first();
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $institucion = Institucion::plantelActivo();
        $logoPath = $this->resolverLogoPath($institucion);

        $soloDocenteId = ($usuario && $usuario->esSoloDocente())
            ? ($usuario->docente?->id ?? -1)
            : null;

        $lapsos = Lapso::where('anio_escolar_id', $anio->id)
            ->with(['cortes' => fn ($q) => $q->orderBy('numero')])
            ->orderBy('numero')
            ->get();

        $lapsoIds = $lapsoId ? [$lapsoId] : $lapsos->pluck('id')->all();

        $query = CorteNota::with([
            'cargaAcademica.areaFormacion',
            'cargaAcademica.gradoSeccion.grado',
            'cargaAcademica.gradoSeccion.seccion',
            'cargaAcademica.docente.persona',
            'lapso',
            'corte',
            'inscripcion.alumno.persona',
        ])
            ->whereIn('lapso_id', $lapsoIds === [] ? [-1] : $lapsoIds)
            ->whereNotNull('nota_corte');

        if ($corteId) {
            $query->where('corte_id', $corteId);
        }

        if ($seccionId || $areaId || $soloDocenteId !== null) {
            $query->whereHas('cargaAcademica', function ($q) use ($seccionId, $areaId, $soloDocenteId) {
                if ($seccionId) {
                    $q->whereHas('gradoSeccion', fn ($gs) => $gs->where('seccion_id', $seccionId));
                }
                if ($areaId) {
                    $q->where('area_formacion_id', $areaId);
                }
                if ($soloDocenteId !== null) {
                    $q->where('docente_id', $soloDocenteId);
                }
            });
        }

        $todasNotas = $query->get();

        // 1. Resumen agrupado por (Sección + Área + Lapso + Corte)
        $resumen = $todasNotas
            ->groupBy(fn (CorteNota $cn) => "{$cn->carga_academica_id}_{$cn->corte_id}")
            ->map(function (Collection $grupo) use ($notaAprobatoria) {
                /** @var CorteNota $primero */
                $primero = $grupo->first();
                $carga = $primero->cargaAcademica;
                $seccion = $carga?->gradoSeccion?->seccion;
                $grado = $carga?->gradoSeccion?->grado;

                $evaluados = $grupo->count();
                $aplazados = $grupo->filter(fn (CorteNota $cn) => $cn->notaEfectiva() < $notaAprobatoria)->count();
                $aprobados = $evaluados - $aplazados;
                $porcentaje = $evaluados > 0 ? round(($aplazados * 100) / $evaluados, 2) : 0.0;

                return [
                    'seccion_etiqueta' => trim(($grado?->nombre_grado ?? '') . ' ' . ($seccion?->nombre ?? '')),
                    'area_nombre' => $carga?->areaFormacion?->nombre_area_formacion ?? 'Área',
                    'docente' => $carga?->docente?->nombre_completo ?? '—',
                    'lapso_numero' => $primero->lapso?->numero ?? 0,
                    'corte_numero' => $primero->corte?->numero ?? 0,
                    'periodo_etiqueta' => 'Lapso ' . ($primero->lapso?->numero ?? '?') . ' / Corte ' . ($primero->corte?->numero ?? '?'),
                    'evaluados' => $evaluados,
                    'aplazados' => $aplazados,
                    'aprobados' => $aprobados,
                    'porcentaje_aplazados' => $porcentaje,
                ];
            })
            ->filter(fn (array $r) => $r['aplazados'] > 0)
            ->sortByDesc('porcentaje_aplazados')
            ->values();

        // 2. Relación nominal detallada de cada estudiante aplazado y en qué corte aplazó
        $detalleEstudiantes = $todasNotas
            ->filter(fn (CorteNota $cn) => $cn->notaEfectiva() < $notaAprobatoria)
            ->map(function (CorteNota $cn) {
                $carga = $cn->cargaAcademica;
                $p = $cn->inscripcion?->alumno?->persona;
                $nombreEst = trim(
                    ($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ', ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? '')
                );

                return [
                    'inscripcion_id' => $cn->inscripcion_id,
                    'cedula' => $p?->numero_documento ?? '—',
                    'estudiante' => $nombreEst,
                    'seccion' => trim(($carga?->gradoSeccion?->grado?->nombre_grado ?? '') . ' ' . ($carga?->gradoSeccion?->seccion?->nombre ?? '')),
                    'area' => $carga?->areaFormacion?->nombre_area_formacion ?? 'Área',
                    'docente' => $carga?->docente?->nombre_completo ?? '—',
                    'lapso_numero' => $cn->lapso?->numero ?? 0,
                    'corte_numero' => $cn->corte?->numero ?? 0,
                    'periodo' => 'Lapso ' . ($cn->lapso?->numero ?? '?') . ' · Corte ' . ($cn->corte?->numero ?? '?'),
                    'nota_corte' => (int) $cn->nota_corte,
                    'nota_art_112' => $cn->nota_art_112 !== null ? (int) $cn->nota_art_112 : null,
                    'nota_efectiva' => $cn->notaEfectiva(),
                ];
            })
            ->sortBy(fn (array $d) => sprintf(
                '%s_%02d_%02d_%s',
                mb_strtolower($d['seccion']),
                $d['lapso_numero'],
                $d['corte_numero'],
                mb_strtolower($d['estudiante'])
            ))
            ->values();

        $totalEvaluados = $todasNotas->count();
        $totalAplazados = $detalleEstudiantes->count();
        $estudiantesUnicos = $detalleEstudiantes->pluck('inscripcion_id')->unique()->count();
        $pctGlobal = $totalEvaluados > 0 ? round(($totalAplazados * 100) / $totalEvaluados, 2) : 0.0;

        return [
            'anio' => $anio,
            'institucion' => $institucion,
            'logo_path' => $logoPath,
            'nota_aprobatoria' => $notaAprobatoria,
            'lapsos' => $lapsos,
            'lapso_filtro' => $lapsoId ? $lapsos->firstWhere('id', $lapsoId) : null,
            'corte_filtro' => $corteId ? Corte::with('lapso')->find($corteId) : null,
            'resumen' => $resumen,
            'detalle' => $detalleEstudiantes,
            'kpis' => [
                'total_evaluaciones' => $totalEvaluados,
                'total_aplazados' => $totalAplazados,
                'estudiantes_unicos' => $estudiantesUnicos,
                'porcentaje_global' => $pctGlobal,
                'area_critica' => $resumen->first(),
            ],
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
        ];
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
