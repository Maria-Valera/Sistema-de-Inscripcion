<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotaMateriaPendienteRequest;
use App\Models\AreaFormacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Inscripcion;
use App\Models\NotaMateriaPendiente;
use App\Services\Notas\NotaMateriaPendienteService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Carga de los 4 momentos de estudiantes con materia pendiente (sin promediar ni sumar; se reflejan tal cual en el boletín).
class NotaMateriaPendienteController extends Controller
{
    public function index(NotaMateriaPendienteService $service): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $user = auth()->user();

        $config = $anio ? ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first() : null;
        $notaMin = (int) ($config?->nota_minima ?? 1);
        $notaMax = (int) ($config?->nota_maxima ?? 20);
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $maxMomentos = (int) ($config?->momentos_quedada ?? 4);
        $maxAreasPendientes = (int) ($config?->max_areas_pendientes ?? 2);

        $areasPermitidas = $anio ? $service->areasPermitidasParaUsuario($user, $anio->id) : [];

        $areas = AreaFormacion::where('status', true)
            ->when($areasPermitidas !== null, fn ($q) => $q->whereIn('id', $areasPermitidas === [] ? [-1] : $areasPermitidas))
            ->orderBy('nombre_area_formacion')
            ->get();

        $inscripciones = $anio
            ? Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
                ->where('anio_escolar_id', $anio->id)
                ->whereIn('status', ['Activo', '1', 1])
                ->get()
                ->sortBy(function (Inscripcion $i) {
                    $p = $i->alumno?->persona;

                    return mb_strtolower(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                })
                ->values()
            : collect();

        $registros = $anio
            ? NotaMateriaPendiente::with([
                'inscripcion.alumno.persona',
                'inscripcion.grado',
                'inscripcion.seccion',
                'areaFormacion',
                'cargadoPor',
            ])
                ->whereHas('inscripcion', fn ($q) => $q->where('anio_escolar_id', $anio->id))
                ->when($areasPermitidas !== null, fn ($q) => $q->whereIn('area_formacion_id', $areasPermitidas === [] ? [-1] : $areasPermitidas))
                ->orderBy('inscripcion_id')
                ->orderBy('area_formacion_id')
                ->orderBy('momento')
                ->get()
            : collect();

        // Agrupar por estudiante + área para mostrar en una sola fila los 4 momentos tal cual
        $filas = $registros->groupBy(fn ($r) => $r->inscripcion_id . '_' . $r->area_formacion_id)
            ->map(function ($grupo) use ($maxMomentos) {
                $primero = $grupo->first();
                $porMomento = $grupo->keyBy('momento');
                $momentos = [];
                for ($m = 1; $m <= $maxMomentos; $m++) {
                    $momentos[$m] = $porMomento->get($m);
                }

                return [
                    'inscripcion' => $primero->inscripcion,
                    'area' => $primero->areaFormacion,
                    'observacion' => $primero->observacion,
                    'momentos' => $momentos,
                ];
            })
            ->values();

        return view('admin.notas.materia_pendiente.index', compact(
            'anio',
            'notaMin',
            'notaMax',
            'notaAprobatoria',
            'maxMomentos',
            'maxAreasPendientes',
            'areas',
            'inscripciones',
            'filas'
        ));
    }

    public function guardar(NotaMateriaPendienteRequest $request, NotaMateriaPendienteService $service): RedirectResponse
    {
        $datos = $request->validated();
        $inscripcion = Inscripcion::findOrFail($datos['inscripcion_id']);

        try {
            $resumen = $service->guardarMomentos(
                $inscripcion,
                (int) $datos['area_formacion_id'],
                $datos['momentos'],
                $datos['observacion'] ?? null,
                auth()->user()
            );

            return redirect()
                ->route('admin.materia_pendiente.index')
                ->with('success', "Notas de materia pendiente guardadas ({$resumen['guardados']} momentos registrados tal cual para el boletín).");
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(NotaMateriaPendiente $notaMateriaPendiente, NotaMateriaPendienteService $service): RedirectResponse
    {
        try {
            $service->eliminarMomento($notaMateriaPendiente, auth()->user());

            return redirect()
                ->route('admin.materia_pendiente.index')
                ->with('success', "Nota del momento {$notaMateriaPendiente->momento} eliminada correctamente.");
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.materia_pendiente.index')
                ->with('error', $e->getMessage());
        }
    }
}
