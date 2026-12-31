<?php

namespace App\Services\Notas;

use App\Models\AnioEscolar;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\Institucion;
use App\Models\Lapso;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reporte analítico de estudiantes aplazados (reprobados) por sección, área de formación
 * y corte evaluativo, usando la nota efectiva del corte (COALESCE(nota_art_112, nota_corte)).
 * Optimizado con consultas SQL agregadas para responder en milisegundos.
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

        $baseQuery = function () use ($lapsoIds, $corteId, $seccionId, $areaId, $soloDocenteId) {
            $q = DB::table('corte_notas as cn')
                ->join('cargas_academicas as ca', 'ca.id', '=', 'cn.carga_academica_id')
                ->leftJoin('area_formacions as af', 'af.id', '=', 'ca.area_formacion_id')
                ->leftJoin('grado_seccion as gs', 'gs.id', '=', 'ca.grado_seccion_id')
                ->leftJoin('grados as g', 'g.id', '=', 'gs.grado_id')
                ->leftJoin('seccions as s', 's.id', '=', 'gs.seccion_id')
                ->leftJoin('docentes as d', 'd.id', '=', 'ca.docente_id')
                ->leftJoin('personas as pd', 'pd.id', '=', 'd.persona_id')
                ->join('lapsos as l', 'l.id', '=', 'cn.lapso_id')
                ->join('cortes as c', 'c.id', '=', 'cn.corte_id')
                ->whereIn('cn.lapso_id', $lapsoIds === [] ? [-1] : $lapsoIds)
                ->whereNotNull('cn.nota_corte');

            if ($corteId) {
                $q->where('cn.corte_id', $corteId);
            }
            if ($seccionId) {
                $q->where('gs.seccion_id', $seccionId);
            }
            if ($areaId) {
                $q->where('ca.area_formacion_id', $areaId);
            }
            if ($soloDocenteId !== null) {
                $q->where('ca.docente_id', $soloDocenteId);
            }

            return $q;
        };

        // 1. Consulta SQL agregada: resumen por (Carga + Corte) y total global de evaluaciones
        $filasAgrupadas = $baseQuery()
            ->selectRaw(
                'cn.carga_academica_id, cn.corte_id,
                COUNT(*) as evaluados,
                SUM(CASE WHEN COALESCE(cn.nota_art_112, cn.nota_corte) < ? THEN 1 ELSE 0 END) as aplazados,
                MAX(g.numero_grado) as numero_grado,
                MAX(s.nombre) as seccion_nombre,
                MAX(af.nombre_area_formacion) as area_nombre,
                MAX(pd.primer_nombre) as doc_pnom,
                MAX(pd.segundo_nombre) as doc_snom,
                MAX(pd.primer_apellido) as doc_pape,
                MAX(pd.segundo_apellido) as doc_sape,
                MAX(l.numero) as lapso_numero,
                MAX(c.numero) as corte_numero',
                [$notaAprobatoria]
            )
            ->groupBy('cn.carga_academica_id', 'cn.corte_id')
            ->get();

        $totalEvaluados = (int) $filasAgrupadas->sum('evaluados');

        $resumen = $filasAgrupadas
            ->filter(fn ($r) => (int) $r->aplazados > 0)
            ->map(function ($r) {
                $evaluados = (int) $r->evaluados;
                $aplazados = (int) $r->aplazados;
                $porcentaje = $evaluados > 0 ? round(($aplazados * 100) / $evaluados, 2) : 0.0;
                $docNombre = preg_replace('/\s+/', ' ', trim(
                    ($r->doc_pnom ?? '') . ' ' . ($r->doc_snom ?? '') . ' ' . ($r->doc_pape ?? '') . ' ' . ($r->doc_sape ?? '')
                ));

                return [
                    'seccion_etiqueta' => trim($this->formatearGrado($r->numero_grado) . ' ' . ($r->seccion_nombre ?? '')),
                    'area_nombre' => $r->area_nombre ?? 'Área',
                    'docente' => $docNombre !== '' ? $docNombre : '—',
                    'lapso_numero' => (int) ($r->lapso_numero ?? 0),
                    'corte_numero' => (int) ($r->corte_numero ?? 0),
                    'periodo_etiqueta' => 'Lapso ' . ($r->lapso_numero ?? '?') . ' / Corte ' . ($r->corte_numero ?? '?'),
                    'evaluados' => $evaluados,
                    'aplazados' => $aplazados,
                    'aprobados' => $evaluados - $aplazados,
                    'porcentaje_aplazados' => $porcentaje,
                ];
            })
            ->sortByDesc('porcentaje_aplazados')
            ->values();

        // 2. Consulta SQL solo de registros aplazados (sin hidratar modelos ni notas aprobadas)
        $filasDetalle = $baseQuery()
            ->join('inscripcions as i', 'i.id', '=', 'cn.inscripcion_id')
            ->leftJoin('alumnos as al', 'al.id', '=', 'i.alumno_id')
            ->leftJoin('personas as pe', 'pe.id', '=', 'al.persona_id')
            ->whereRaw('COALESCE(cn.nota_art_112, cn.nota_corte) < ?', [$notaAprobatoria])
            ->select([
                'cn.inscripcion_id',
                'cn.nota_corte',
                'cn.nota_art_112',
                'pe.numero_documento as cedula',
                'pe.primer_apellido as est_pape',
                'pe.segundo_apellido as est_sape',
                'pe.primer_nombre as est_pnom',
                'pe.segundo_nombre as est_snom',
                'g.numero_grado',
                's.nombre as seccion_nombre',
                'af.nombre_area_formacion as area_nombre',
                'pd.primer_nombre as doc_pnom',
                'pd.primer_apellido as doc_pape',
                'l.numero as lapso_numero',
                'c.numero as corte_numero',
            ])
            ->get();

        $detalleEstudiantes = $filasDetalle
            ->map(function ($r) {
                $apellidos = trim(($r->est_pape ?? '') . ' ' . ($r->est_sape ?? ''));
                $nombres = trim(($r->est_pnom ?? '') . ' ' . ($r->est_snom ?? ''));
                $nombreEst = trim($apellidos . ', ' . $nombres, ' ,');
                $docNombre = preg_replace('/\s+/', ' ', trim(($r->doc_pnom ?? '') . ' ' . ($r->doc_pape ?? '')));
                $notaCorte = (int) $r->nota_corte;
                $notaArt112 = $r->nota_art_112 !== null ? (int) $r->nota_art_112 : null;

                return [
                    'inscripcion_id' => (int) $r->inscripcion_id,
                    'cedula' => $r->cedula ?? '—',
                    'estudiante' => $nombreEst !== '' ? $nombreEst : '—',
                    'seccion' => trim($this->formatearGrado($r->numero_grado) . ' ' . ($r->seccion_nombre ?? '')),
                    'area' => $r->area_nombre ?? 'Área',
                    'docente' => $docNombre !== '' ? $docNombre : '—',
                    'lapso_numero' => (int) ($r->lapso_numero ?? 0),
                    'corte_numero' => (int) ($r->corte_numero ?? 0),
                    'periodo' => 'Lapso ' . ($r->lapso_numero ?? '?') . ' · Corte ' . ($r->corte_numero ?? '?'),
                    'nota_corte' => $notaCorte,
                    'nota_art_112' => $notaArt112,
                    'nota_efectiva' => $notaArt112 ?? $notaCorte,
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

    private function formatearGrado(?string $numeroGrado): string
    {
        $val = trim((string) ($numeroGrado ?? ''));
        if ($val === '') {
            return '';
        }

        return match ($val) {
            '1', '1er Año', '1ero', '1er' => '1er Año',
            '2', '2do Año', '2do' => '2do Año',
            '3', '3er Año', '3ero', '3er' => '3er Año',
            '4', '4to Año', '4to' => '4to Año',
            '5', '5to Año', '5to' => '5to Año',
            default => str_contains(mb_strtolower($val), 'año') || str_contains(mb_strtolower($val), 'grado')
                ? $val
                : $val . '° Año',
        };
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
