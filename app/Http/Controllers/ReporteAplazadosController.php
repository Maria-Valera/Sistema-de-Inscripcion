<?php

namespace App\Http\Controllers;

use App\Services\Notas\ConfiguracionReporteService;
use App\Models\AreaFormacion;
use App\Models\Inscripcion;
use App\Models\Seccion;
use App\Services\Notas\ReporteAplazadosService;
use App\Support\AnioEscolarSeleccionado;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

// Reporte analítico y descarga PDF de estudiantes aplazados por sección, área y corte.
class ReporteAplazadosController extends Controller
{
    public function index(Request $request, ReporteAplazadosService $service): View
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Los docentes no tienen acceso a los reportes estadísticos.');
        $anio = AnioEscolarSeleccionado::modelo();

        $lapsoId = $request->query('lapso_id') ? (int) $request->query('lapso_id') : null;
        $corteId = $request->query('corte_id') ? (int) $request->query('corte_id') : null;
        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;
        $areaId = $request->query('area_id') ? (int) $request->query('area_id') : null;

        $secciones = $anio
            ? Seccion::with('grado')
                ->whereHas('grado')
                ->whereIn('id', Inscripcion::where('anio_escolar_id', $anio->id)
                    ->whereIn('status', ['Activo', '1', 1])
                    ->distinct()
                    ->pluck('seccion_id'))
                ->get()
                ->sortBy(fn (Seccion $s) => sprintf('%02d_%s', (int) preg_replace('/\D+/', '', (string) ($s->grado?->numero_grado ?? '99')), mb_strtolower($s->nombre ?? '')))
                ->values()
            : collect();

        $areas = AreaFormacion::where('status', true)->orderBy('nombre_area_formacion')->get();

        $datos = $anio
            ? $service->datosAplazados($anio, auth()->user(), $lapsoId, $corteId, $seccionId, $areaId)
            : null;

        $cortesDisponibles = $datos
            ? ($lapsoId
                ? ($datos['lapsos']->firstWhere('id', $lapsoId)?->cortes ?? collect())
                : $datos['lapsos']->flatMap(fn ($l) => $l->cortes->each(fn ($c) => $c->setRelation('lapso', $l))))
            : collect();

        return view('admin.notas.reportes.aplazados', compact(
            'anio',
            'secciones',
            'areas',
            'cortesDisponibles',
            'lapsoId',
            'corteId',
            'seccionId',
            'areaId',
            'datos'
        ));
    }

    public function pdf(Request $request, ReporteAplazadosService $service,ConfiguracionReporteService $cfgService): Response
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Los docentes no tienen acceso a los reportes estadísticos.');
        $anio = AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $lapsoId = $request->query('lapso_id') ? (int) $request->query('lapso_id') : null;
        $corteId = $request->query('corte_id') ? (int) $request->query('corte_id') : null;
        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;
        $areaId = $request->query('area_id') ? (int) $request->query('area_id') : null;

        $datos = $service->datosAplazados($anio, auth()->user(), $lapsoId, $corteId, $seccionId, $areaId);

        $datos = $cfgService->enriquecerDatos('aplazados', $service->datosAplazados($anio, auth()->user(), $lapsoId, $corteId, $seccionId, $areaId));

        return $cfgService->aplicarPapel(
            Pdf::loadView('admin.notas.reportes.pdf.aplazados', $datos),
            $datos['cfgReporte']
        )->stream('reporte_estudiantes_aplazados.pdf');
    }
}
