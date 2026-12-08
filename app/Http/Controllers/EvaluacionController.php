<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCorte;
use App\Http\Requests\EvaluacionRequest;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\Corte;
use App\Models\Evaluacion;
use App\Models\Lapso;
use App\Services\Notas\PlanificacionEvaluacionService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// TM2. Planificación de evaluaciones por carga académica y corte.
class EvaluacionController extends Controller
{
    public function index(Request $request): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $user = auth()->user();

        $lapsos = $anio
            ? Lapso::where('anio_escolar_id', $anio->id)
                ->with(['cortes' => fn ($q) => $q->orderBy('numero')])
                ->orderBy('numero')
                ->get()
            : collect();

        $cortes = $lapsos->flatMap(fn ($l) => $l->cortes->each(fn ($c) => $c->setRelation('lapso', $l)));

        $cargas = $anio
            ? CargaAcademica::with([
                'docente.persona',
                'areaFormacion',
                'gradoSeccion.grado',
                'gradoSeccion.seccion',
                'grupoEstable',
            ])
                ->where('activa', true)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anio->id))
                ->when($user->esSoloDocente(), fn ($q) => $q->where('docente_id', $user->docente?->id ?? -1))
                ->orderBy('id')
                ->get()
            : collect();

        $cargaSeleccionada = $cargas->firstWhere('id', (int) $request->query('carga_id'))
            ?? $cargas->first();

        $corteSeleccionado = $cortes->firstWhere('id', (int) $request->query('corte_id'))
            ?? $cortes->first(fn ($c) => $c->estado === EstadoCorte::Abierto)
            ?? $cortes->first();

        $evaluaciones = collect();
        $sumaPonderacion = 0.0;
        $cargaLapso = null;

        if ($cargaSeleccionada && $corteSeleccionado) {
            $evaluaciones = Evaluacion::where('carga_academica_id', $cargaSeleccionada->id)
                ->where('corte_id', $corteSeleccionado->id)
                ->where('activa', true)
                ->withCount('calificaciones')
                ->orderBy('fecha_evaluacion')
                ->orderBy('id')
                ->get();

            $sumaPonderacion = round((float) $evaluaciones->sum('ponderacion'), 2);

            $cargaLapso = CargaLapso::where('carga_academica_id', $cargaSeleccionada->id)
                ->where('lapso_id', $corteSeleccionado->lapso_id)
                ->first();
        }

        $restante = max(0.0, round(20.0 - $sumaPonderacion, 2));
        $planCompleto = abs($sumaPonderacion - 20.0) <= 0.001;
        $puedeEditar = $cargaSeleccionada
            && $corteSeleccionado
            && $corteSeleccionado->estado === EstadoCorte::Abierto
            && AnioEscolarSeleccionado::esActual();

        return view('admin.notas.evaluaciones.index', compact(
            'anio',
            'lapsos',
            'cortes',
            'cargas',
            'cargaSeleccionada',
            'corteSeleccionado',
            'evaluaciones',
            'sumaPonderacion',
            'restante',
            'planCompleto',
            'cargaLapso',
            'puedeEditar'
        ));
    }

    public function store(EvaluacionRequest $request, PlanificacionEvaluacionService $service): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $service->crear($datos, auth()->user());

            return redirect()
                ->route('admin.evaluaciones.index', [
                    'carga_id' => $datos['carga_academica_id'],
                    'corte_id' => $datos['corte_id'],
                ])
                ->with('success', 'Evaluación registrada correctamente.');
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(EvaluacionRequest $request, Evaluacion $evaluacion, PlanificacionEvaluacionService $service): RedirectResponse
    {
        try {
            $service->actualizar($evaluacion, $request->validated(), auth()->user());

            return redirect()
                ->route('admin.evaluaciones.index', [
                    'carga_id' => $evaluacion->carga_academica_id,
                    'corte_id' => $evaluacion->corte_id,
                ])
                ->with('success', 'Evaluación actualizada correctamente.');
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(Evaluacion $evaluacion, PlanificacionEvaluacionService $service): RedirectResponse
    {
        $params = [
            'carga_id' => $evaluacion->carga_academica_id,
            'corte_id' => $evaluacion->corte_id,
        ];

        try {
            $service->eliminar($evaluacion, auth()->user());

            return redirect()
                ->route('admin.evaluaciones.index', $params)
                ->with('success', 'Evaluación eliminada correctamente.');
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.evaluaciones.index', $params)
                ->with('error', $e->getMessage());
        }
    }

    public function confirmar(CargaAcademica $cargaAcademica, Corte $corte, PlanificacionEvaluacionService $service): RedirectResponse
    {
        $params = [
            'carga_id' => $cargaAcademica->id,
            'corte_id' => $corte->id,
        ];

        try {
            $service->confirmarPlan($cargaAcademica, $corte, auth()->user());

            return redirect()
                ->route('admin.evaluaciones.index', $params)
                ->with('success', 'Planificación confirmada (20/20 pts). La carga pasó a estado En carga.');
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.evaluaciones.index', $params)
                ->with('error', $e->getMessage());
        }
    }
}
