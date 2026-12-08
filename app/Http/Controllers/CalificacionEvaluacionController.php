<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Http\Requests\CargaNotasEvaluacionRequest;
use App\Models\CalificacionEvaluacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Evaluacion;
use App\Services\Notas\CargaNotasService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// TM3. Carga de notas de evaluaciones (individual o sección completa) + historial.
class CalificacionEvaluacionController extends Controller
{
    public function index(Evaluacion $evaluacion, CargaNotasService $service): View
    {
        $evaluacion->load([
            'cargaAcademica.docente.persona',
            'cargaAcademica.areaFormacion',
            'cargaAcademica.gradoSeccion.grado',
            'cargaAcademica.gradoSeccion.seccion',
            'cargaAcademica.grupoEstable',
            'corte.lapso.anioEscolar',
        ]);

        // Aislamiento de docente: si es docente, solo puede ver sus propias cargas
        if (! $service->puedeAcceder($evaluacion, auth()->user())) {
            abort(403, 'Solo puedes consultar y cargar notas de tus propias cargas académicas.');
        }

        // Filtro por año escolar seleccionado
        $anioSeleccionado = AnioEscolarSeleccionado::id();
        if ($anioSeleccionado && (int) $evaluacion->corte->lapso->anio_escolar_id !== $anioSeleccionado) {
            abort(404, 'La evaluación no corresponde al año escolar seleccionado.');
        }

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $evaluacion->corte->lapso->anio_escolar_id)->first();
        $notaMin = (float) ($config?->nota_minima ?? 1);
        $notaMax = (float) ($config?->nota_maxima ?? 20);
        $notaAprobatoria = (float) ($config?->nota_aprobatoria ?? 10);

        $estudiantes = $service->estudiantesElegibles($evaluacion);

        $calificaciones = CalificacionEvaluacion::with(['cargadoPor', 'historiales.user'])
            ->where('evaluacion_id', $evaluacion->id)
            ->get()
            ->keyBy('inscripcion_id');

        $puedeEditar = $evaluacion->activa
            && $evaluacion->corte->estado === EstadoCorte::Abierto
            && $evaluacion->corte->lapso->estado === EstadoLapso::Abierto
            && AnioEscolarSeleccionado::esActual();

        return view('admin.notas.calificaciones.index', compact(
            'evaluacion',
            'config',
            'notaMin',
            'notaMax',
            'notaAprobatoria',
            'estudiantes',
            'calificaciones',
            'puedeEditar'
        ));
    }

    public function guardar(
        CargaNotasEvaluacionRequest $request,
        Evaluacion $evaluacion,
        CargaNotasService $service
    ): RedirectResponse {
        try {
            $resumen = $service->guardarNotas(
                $evaluacion,
                $request->validated()['notas'],
                auth()->user(),
                $request->ip()
            );

            $mensaje = "Notas guardadas correctamente ({$resumen['creadas']} nuevas, {$resumen['modificadas']} modificadas";
            if ($resumen['sin_cambios'] > 0) {
                $mensaje .= ", {$resumen['sin_cambios']} sin cambios";
            }
            $mensaje .= ').';

            return redirect()
                ->route('admin.calificaciones.index', $evaluacion)
                ->with('success', $mensaje);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
