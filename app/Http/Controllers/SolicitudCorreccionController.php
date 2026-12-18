<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Http\Requests\SolicitudCorreccionResolverRequest;
use App\Http\Requests\SolicitudCorreccionStoreRequest;
use App\Models\Calificacion;
use App\Models\CorteNota;
use App\Models\SolicitudCorreccion;
use App\Services\Notas\SolicitudCorreccionService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SolicitudCorreccionController extends Controller
{
    public function index(Request $request): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $anioId = $anio?->id;
        $user = auth()->user();
        $esDocente = $user->esSoloDocente();
        $docenteId = $user->docente?->id ?? -1;

        $estado = $request->query('estado');
        $buscar = trim((string) $request->query('buscar', ''));

        $solicitudes = $anioId
            ? SolicitudCorreccion::with([
                'calificacion.cargaAcademica.areaFormacion',
                'calificacion.cargaAcademica.gradoSeccion.grado',
                'calificacion.cargaAcademica.gradoSeccion.seccion',
                'calificacion.inscripcion.alumno.persona',
                'calificacion.lapso',
                'corteNota.cargaAcademica.areaFormacion',
                'corteNota.cargaAcademica.gradoSeccion.grado',
                'corteNota.cargaAcademica.gradoSeccion.seccion',
                'corteNota.inscripcion.alumno.persona',
                'corteNota.corte',
                'corteNota.lapso',
                'solicitadoPor',
                'resueltoPor',
            ])
                ->where('anio_escolar_id', $anioId)
                ->when($estado, fn ($q) => $q->where('estado', $estado))
                ->when($esDocente, fn ($q) => $q->where(function ($sub) use ($docenteId) {
                    $sub->whereHas('corteNota.cargaAcademica', fn ($c) => $c->where('docente_id', $docenteId))
                        ->orWhereHas('calificacion.cargaAcademica', fn ($c) => $c->where('docente_id', $docenteId));
                }))
                ->orderByDesc('id')
                ->get()
            : collect();

        $corteNotasCerradas = $anioId
            ? CorteNota::with([
                'corte',
                'lapso',
                'cargaAcademica.areaFormacion',
                'cargaAcademica.gradoSeccion.grado',
                'cargaAcademica.gradoSeccion.seccion',
                'inscripcion.alumno.persona',
            ])
                ->whereHas('corte', fn ($q) => $q->where('estado', EstadoCorte::Cerrado->value))
                ->whereHas('lapso', fn ($q) => $q->where('anio_escolar_id', $anioId))
                ->when($esDocente, fn ($q) => $q->whereHas('cargaAcademica', fn ($c) => $c->where('docente_id', $docenteId)))
                ->orderByDesc('id')
                ->limit(150)
                ->get()
            : collect();

        $calificacionesCerradas = $anioId
            ? Calificacion::with([
                'lapso',
                'cargaAcademica.areaFormacion',
                'cargaAcademica.gradoSeccion.grado',
                'cargaAcademica.gradoSeccion.seccion',
                'inscripcion.alumno.persona',
            ])
                ->whereHas('lapso', fn ($q) => $q
                    ->where('anio_escolar_id', $anioId)
                    ->where('estado', EstadoLapso::Cerrado->value))
                ->when($esDocente, fn ($q) => $q->whereHas('cargaAcademica', fn ($c) => $c->where('docente_id', $docenteId)))
                ->orderByDesc('id')
                ->limit(150)
                ->get()
            : collect();

        return view('admin.maestros.jose.solicitud_correccions.index', compact(
            'anio',
            'solicitudes',
            'corteNotasCerradas',
            'calificacionesCerradas',
            'estado',
            'buscar'
        ));
    }

    public function store(SolicitudCorreccionStoreRequest $request, SolicitudCorreccionService $service): RedirectResponse
    {
        try {
            $service->solicitar($request->validated(), auth()->user());

            return redirect()
                ->route('admin.solicitud-correcciones.index')
                ->with('success', 'Solicitud de corrección registrada correctamente y enviada a Control de Estudios.');
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('_modal', 'modalSolicitarCorreccion')
                ->with('error', $e->getMessage());
        }
    }

    public function resolver(
        SolicitudCorreccionResolverRequest $request,
        SolicitudCorreccion $solicitudCorreccion,
        SolicitudCorreccionService $service
    ): RedirectResponse {
        $datos = $request->validated();

        try {
            $resuelta = $service->resolver(
                $solicitudCorreccion,
                $datos['decision'],
                auth()->user(),
                $datos['comentario_resolucion'] ?? null,
                $request->ip()
            );

            $msg = $resuelta->estado === SolicitudCorreccion::ESTADO_APROBADA
                ? 'Corrección aprobada. Se actualizó la nota y se registró en el historial oficial.'
                : 'Solicitud de corrección rechazada.';

            return redirect()
                ->route('admin.solicitud-correcciones.index')
                ->with('success', $msg);
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('_modal', 'modalResolverCorreccion' . $solicitudCorreccion->id)
                ->with('error', $e->getMessage());
        }
    }
}
