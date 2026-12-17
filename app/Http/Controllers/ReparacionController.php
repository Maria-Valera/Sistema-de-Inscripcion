<?php

namespace App\Http\Controllers;

use App\Services\Notas\ConfiguracionReporteService;
use App\Http\Requests\ReparacionRequest;
use App\Models\AreaFormacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\EscalaLiteral;
use App\Models\Inscripcion;
use App\Models\Reparacion;
use App\Models\Seccion;
use App\Services\Notas\PromocionAnualService;
use App\Services\Notas\ReparacionService;
use App\Support\AnioEscolarSeleccionado;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

// Gestión de Reparaciones y emisión del Listado Oficial de Reparación y Áreas Pendientes (PDF).
class ReparacionController extends Controller
{
    public function index(Request $request, PromocionAnualService $promService): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;
        $areaId = $request->query('area_id') ? (int) $request->query('area_id') : null;

        $config = $anio ? ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first() : null;
        $notaMin = (int) ($config?->nota_minima ?? 1);
        $notaMax = (int) ($config?->nota_maxima ?? 20);
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $escalas = $anio ? EscalaLiteral::delAnio($anio->id)->orderBy('letra')->get() : collect();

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

        $inscripciones = $anio
            ? Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
                ->where('anio_escolar_id', $anio->id)
                ->whereIn('status', ['Activo', '1', 1])
                ->when($seccionId, fn ($q) => $q->where('seccion_id', $seccionId))
                ->get()
                ->sortBy(fn (Inscripcion $i) => mb_strtolower(($i->alumno?->persona?->primer_apellido ?? '') . ' ' . ($i->alumno?->persona?->primer_nombre ?? '')))
                ->values()
            : collect();

        $datosListado = $anio
            ? $promService->datosListadoReparacionYPendientes($anio, $seccionId, $areaId)
            : null;

        return view('admin.notas.reparaciones.index', compact(
            'anio',
            'secciones',
            'areas',
            'inscripciones',
            'escalas',
            'seccionId',
            'areaId',
            'notaMin',
            'notaMax',
            'notaAprobatoria',
            'datosListado'
        ));
    }

    /** Convoca automáticamente a los estudiantes de una sección que reprobaron áreas en sus definitivas anuales. */
    public function convocar(Request $request, ReparacionService $service): RedirectResponse
    {
        $anio = AnioEscolarSeleccionado::modelo();
        if (! $anio) {
            return back()->with('error', 'No hay un año escolar seleccionado.');
        }

        $datos = $request->validate([
            'seccion_id' => ['required', 'integer', 'exists:seccions,id'],
        ], [
            'seccion_id.required' => 'Debes seleccionar una sección para detectar convocados a reparación.',
        ]);

        $seccion = Seccion::with('grado')->findOrFail($datos['seccion_id']);

        try {
            $res = $service->convocarDesdeSeccion($anio, $seccion, auth()->user());

            return redirect()
                ->route('admin.reparaciones.index', ['seccion_id' => $seccion->id])
                ->with(
                    'success',
                    "Convocatoria ejecutada para {$seccion->grado?->nombre_grado} {$seccion->nombre}: {$res['convocados_nuevos']} nuevo(s) convocado(s), {$res['ya_existentes']} ya registrado(s)."
                );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Registra o actualiza la calificación de reparación (numérica, literal o No Presentó). */
    public function guardar(ReparacionRequest $request, ReparacionService $service): RedirectResponse
    {
        $datos = $request->validated();
        $inscripcion = Inscripcion::findOrFail($datos['inscripcion_id']);

        $nota = isset($datos['nota_reparacion']) && $datos['nota_reparacion'] !== '' ? (int) $datos['nota_reparacion'] : null;
        $literal = isset($datos['literal_reparacion']) && trim((string) $datos['literal_reparacion']) !== '' ? trim((string) $datos['literal_reparacion']) : null;
        $noPresento = (bool) ($datos['no_presento'] ?? false);

        $rep = $service->registrarResultado(
            $inscripcion,
            (int) $datos['area_formacion_id'],
            $nota,
            $literal,
            $noPresento,
            $datos['fecha_evaluacion'] ?? null,
            $datos['observacion'] ?? null,
            auth()->user()
        );

        return redirect()
            ->route('admin.reparaciones.index', ['seccion_id' => $inscripcion->seccion_id])
            ->with('success', "Reparación registrada correctamente ({$rep->etiquetaEstado()}).");
    }

    public function destroy(Reparacion $reparacion): RedirectResponse
    {
        $seccionId = $reparacion->inscripcion?->seccion_id;
        $reparacion->delete();

        return redirect()
            ->route('admin.reparaciones.index', array_filter(['seccion_id' => $seccionId]))
            ->with('success', 'Registro de reparación eliminado.');
    }

    /** Descarga PDF oficial del Listado de Estudiantes en Reparación y Áreas de Formación Pendientes. */
    public function listadoPdf(Request $request, PromocionAnualService $promService,ConfiguracionReporteService $cfgService): Response
    {
        $anio = AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;
        $areaId = $request->query('area_id') ? (int) $request->query('area_id') : null;

        $datos = $promService->datosListadoReparacionYPendientes($anio, $seccionId, $areaId);

        $datos = $cfgService->enriquecerDatos('reparaciones_listado', $promService->datosListadoReparacionYPendientes($anio, $seccionId, $areaId));

        return $cfgService->aplicarPapel(
            Pdf::loadView('admin.notas.reparaciones.pdf.listado', $datos),
            $datos['cfgReporte']
        )->stream('listado_reparacion_y_areas_pendientes.pdf');
    }
}
