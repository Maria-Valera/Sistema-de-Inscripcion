<?php

namespace App\Http\Controllers;

use App\Http\Requests\MallaCurricularRequest;
use App\Models\AreaFormacion;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\Pensum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Aula;
use App\Models\ConfiguracionEvaluacion;
use Illuminate\View\View;

class MallaCurricularController extends Controller
{
    /**
     * Muestra el listado de la malla curricular filtrado por pensum y grado.
     */
    public function index(Request $request): View
    {
        $pensums = Pensum::orderBy('codigo', 'asc')->get();
        $grados = Grado::orderBy('numero_grado', 'asc')->get();
        $areas = AreaFormacion::where('status', true)->orderBy('nombre_area_formacion', 'asc')->get();

        $pensumId = $request->input('pensum_id', $pensums->first()?->id);
        $gradoId = $request->input('grado_id');
        $busqueda = trim((string) $request->input('buscar'));

        $query = GradoAreaFormacion::with(['pensum', 'grado', 'area_formacion']);

        if (!empty($pensumId)) {
            $query->where('pensum_id', $pensumId);
        }

        if (!empty($gradoId)) {
            $query->where('grado_id', $gradoId);
        }

        if (!empty($busqueda)) {
            $query->whereHas('area_formacion', function ($q) use ($busqueda) {
                $q->where('nombre_area_formacion', 'like', "%{$busqueda}%")
                  ->orWhere('siglas', 'like', "%{$busqueda}%");
            });
        }

        // Organizado prioritariamente por año escolar (grado) y luego por secuencia oficial
        $mallas = $query->orderBy('grado_id', 'asc')
                        ->orderBy('orden', 'asc')
                        ->orderBy('id', 'asc')
                        ->paginate(50)
                        ->withQueryString();

        $pensumSeleccionado = $pensums->firstWhere('id', $pensumId);
        $configEval = $this->obtenerConfigEvaluacionActiva();
        $notaAprobatoriaDefault = (float) ($configEval?->nota_aprobatoria ?? 10);
        $notaMinimaEval = (float) ($configEval?->nota_minima ?? 1);
        $notaMaximaEval = (float) ($configEval?->nota_maxima ?? 20);

        return view('admin.maestros.jose.malla_curricular.index', compact(
            'mallas',
            'pensums',
            'grados',
            'areas',
            'pensumId',
            'gradoId',
            'busqueda',
            'pensumSeleccionado',
            'notaAprobatoriaDefault',
            'notaMinimaEval',
            'notaMaximaEval'
        ));
    }

    /**
     * Registra una nueva asignatura en la malla curricular.
     */
    public function store(MallaCurricularRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $datos['status'] = $request->boolean('status', true);

        if (empty($datos['horas'])) {
            $datos['horas'] = AreaFormacion::where('id', $datos['area_formacion_id'])->value('bloques_semanales');
        }

        GradoAreaFormacion::create($datos);

        $redirectTo = $request->input('_redirect_to');
        if ($redirectTo) {
            return redirect($redirectTo)->with('success', 'Asignatura agregada a la malla curricular exitosamente.');
        }

        return redirect()->route('admin.malla-curricular.index', [
            'pensum_id' => $datos['pensum_id'],
            'grado_id'  => $datos['grado_id'],
        ])->with('success', 'Asignatura agregada a la malla curricular exitosamente.');
    }

    /**
     * Actualiza la asignatura en la malla curricular.
     */
    public function update(MallaCurricularRequest $request, GradoAreaFormacion $mallaCurricular): RedirectResponse
    {
        $datos = $request->validated();
        $datos['status'] = $request->boolean('status', true);

        if (empty($datos['horas'])) {
            $datos['horas'] = AreaFormacion::where('id', $datos['area_formacion_id'])->value('bloques_semanales');
        }

        $mallaCurricular->update($datos);

        $redirectTo = $request->input('_redirect_to');
        if ($redirectTo) {
            return redirect($redirectTo)->with('success', 'Malla curricular actualizada exitosamente.');
        }

        return redirect()->route('admin.malla-curricular.index', [
            'pensum_id' => $datos['pensum_id'],
            'grado_id'  => $datos['grado_id'],
        ])->with('success', 'Malla curricular actualizada exitosamente.');
    }

    /**
     * Elimina o desactiva la asignatura de la malla.
     */
    public function destroy(Request $request, GradoAreaFormacion $mallaCurricular): RedirectResponse
    {
        $pensumId = $mallaCurricular->pensum_id;
        $gradoId = $mallaCurricular->grado_id;

        // Regla de integridad: No borrar si está en uso por estudiantes (materias de prosecución o historial)
        $enUsoProsecucion = DB::table('prosecucion_areas')->where('grado_area_formacion_id', $mallaCurricular->id)->exists();

        $redirectTo = $request->input('_redirect_to');

        if ($enUsoProsecucion) {
            $mallaCurricular->update(['status' => false]);

            if ($redirectTo) {
                return redirect($redirectTo)->with('warning', 'La asignatura está asociada a materias de prosecución de estudiantes. Ha sido desactivada para proteger el historial académico.');
            }

            return redirect()->route('admin.malla-curricular.index', [
                'pensum_id' => $pensumId,
                'grado_id'  => $gradoId,
            ])->with('warning', 'La asignatura está asociada a materias de prosecución de estudiantes. Ha sido desactivada para proteger el historial académico.');
        }

        $mallaCurricular->delete();

        if ($redirectTo) {
            return redirect($redirectTo)->with('success', 'Asignatura removida de la malla curricular.');
        }

        return redirect()->route('admin.malla-curricular.index', [
            'pensum_id' => $pensumId,
            'grado_id'  => $gradoId,
        ])->with('success', 'Asignatura removida de la malla curricular.');
    }

    /**
     * Muestra la malla curricular de un pensum específico (vista bloqueada).
     */
    public function showMalla(Request $request, Pensum $pensum): View
    {
        $grados = Grado::orderBy('numero_grado', 'asc')->get();
        $areas = AreaFormacion::where('status', true)->orderBy('nombre_area_formacion', 'asc')->get();
        $aulas = Aula::where('status', true)->orderBy('nombre_aula', 'asc')->get();

        $gradoId = $request->input('grado_id');
        $busqueda = trim((string) $request->input('buscar'));

        $query = GradoAreaFormacion::with(['pensum', 'grado', 'area_formacion'])
            ->where('pensum_id', $pensum->id);

        if (!empty($gradoId)) {
            $query->where('grado_id', $gradoId);
        }

        if (!empty($busqueda)) {
            $query->whereHas('area_formacion', function ($q) use ($busqueda) {
                $q->where('nombre_area_formacion', 'like', "%{$busqueda}%")
                  ->orWhere('siglas', 'like', "%{$busqueda}%");
            });
        }

        $mallas = $query->orderBy('grado_id', 'asc')
                        ->orderBy('orden', 'asc')
                        ->orderBy('id', 'asc')
                        ->paginate(50)
                        ->withQueryString();

        $configEval = $this->obtenerConfigEvaluacionActiva();
        $notaAprobatoriaDefault = (float) ($configEval?->nota_aprobatoria ?? 10);
        $notaMinimaEval = (float) ($configEval?->nota_minima ?? 1);
        $notaMaximaEval = (float) ($configEval?->nota_maxima ?? 20);

        return view('admin.maestros.jose.malla_curricular.show', compact(
            'mallas', 'pensum', 'grados', 'areas', 'aulas', 'gradoId', 'busqueda',
            'notaAprobatoriaDefault', 'notaMinimaEval', 'notaMaximaEval'
        ));
    }

    /**
     * Obtiene la configuración de evaluación del año escolar activo (o la más reciente).
     */
    private function obtenerConfigEvaluacionActiva(): ?ConfiguracionEvaluacion
    {
        return ConfiguracionEvaluacion::whereHas('anioEscolar', function ($q) {
            $q->whereIn('status', ['Activo', 'Extendido']);
        })->latest('id')->first() ?? ConfiguracionEvaluacion::latest('id')->first();
    }

    /**
     * Crea un nuevo Área de Formación desde la vista de malla de un pensum.
     */
    public function storeAreaFormacion(Request $request, Pensum $pensum): RedirectResponse
    {
        $validated = $request->validate([
            'nombre_area_formacion' => 'required|string|max:255',
            'codigo_area'           => 'required|numeric',
            'siglas'                => 'required|string|max:255',
            'bloques_semanales'     => 'required|integer|min:1|max:40',
            'aula_id'               => 'nullable|exists:aulas,id_aula',
        ]);

        $existe = AreaFormacion::where('nombre_area_formacion', $validated['nombre_area_formacion'])
            ->where('status', true)->exists();

        if ($existe) {
            return redirect()->route('admin.pensums.malla', $pensum)
                ->with('error', 'Ya existe un área de formación activa con este nombre.');
        }

        $area = new AreaFormacion();
        $area->nombre_area_formacion = $validated['nombre_area_formacion'];
        $area->codigo_area           = $validated['codigo_area'];
        $area->siglas                = $validated['siglas'];
        $area->bloques_semanales     = $validated['bloques_semanales'];
        $area->aula_id               = $validated['aula_id'] ?? null;
        $area->status                = true;
        $area->save();

        return redirect()->route('admin.pensums.malla', $pensum)
            ->with('success', 'Área de formación "' . $area->nombre_area_formacion . '" creada. Ya puedes asignarla a la malla.');
    }
}

