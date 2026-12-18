<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExoneracionStoreRequest;
use App\Http\Requests\ExoneracionValidarRequest;
use App\Models\AreaFormacion;
use App\Models\Exoneracion;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Services\Notas\ExoneracionService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ExoneracionController extends Controller
{
    public function index(Request $request): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $anioId = $anio?->id;
        $estado = $request->query('estado');

        $exoneraciones = $anioId
            ? Exoneracion::with([
                'inscripcion.alumno.persona',
                'inscripcion.grado',
                'inscripcion.seccion',
                'lapso',
                'areaFormacion',
                'solicitadoPor',
                'validadoPor',
                'aplicadoPor',
            ])
                ->where('anio_escolar_id', $anioId)
                ->when($estado, fn ($q) => $q->where('estado', $estado))
                ->orderByDesc('id')
                ->get()
            : collect();

        $inscripciones = $anioId
            ? Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
                ->where('anio_escolar_id', $anioId)
                ->whereIn('status', ['Activo', '1', 1])
                ->when(Schema::hasColumn('inscripcions', 'fecha_retiro'), fn ($q) => $q->whereNull('fecha_retiro'))
                ->orderBy('grado_id')
                ->get()
            : collect();

        $lapsos = $anioId
            ? Lapso::where('anio_escolar_id', $anioId)->orderBy('numero')->get()
            : collect();

        $areas = AreaFormacion::where('status', true)->orderBy('nombre_area_formacion')->get();

        return view('admin.maestros.jose.exoneracions.index', compact(
            'anio',
            'exoneraciones',
            'inscripciones',
            'lapsos',
            'areas',
            'estado'
        ));
    }

    public function store(ExoneracionStoreRequest $request, ExoneracionService $service): RedirectResponse
    {
        try {
            $service->solicitar($request->validated(), auth()->user());

            return redirect()
                ->route('admin.exoneraciones.index')
                ->with('success', 'Solicitud de exoneración registrada correctamente.');
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('_modal', 'modalCrearExoneracion')
                ->with('error', $e->getMessage());
        }
    }

    public function validar(
        ExoneracionValidarRequest $request,
        Exoneracion $exoneracion,
        ExoneracionService $service
    ): RedirectResponse {
        $datos = $request->validated();

        try {
            $res = $service->validar(
                $exoneracion,
                auth()->user(),
                $datos['decision'],
                $datos['observacion_validacion'] ?? null
            );

            $msg = $res->estado === Exoneracion::ESTADO_VALIDADA
                ? 'Exoneración validada (RF-10). Ya puede aplicarse a las calificaciones.'
                : 'Exoneración rechazada.';

            return redirect()
                ->route('admin.exoneraciones.index')
                ->with('success', $msg);
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('_modal', 'modalValidarExoneracion' . $exoneracion->id)
                ->with('error', $e->getMessage());
        }
    }

    public function aplicar(Exoneracion $exoneracion, ExoneracionService $service): RedirectResponse
    {
        try {
            $res = $service->aplicar($exoneracion, auth()->user());

            return redirect()
                ->route('admin.exoneraciones.index')
                ->with('success', "Exoneración aplicada correctamente ({$res['calificaciones_marcadas']} calificación(es) marcadas).");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
