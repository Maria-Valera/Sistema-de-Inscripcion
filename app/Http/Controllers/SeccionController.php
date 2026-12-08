<?php

namespace App\Http\Controllers;

use App\Models\CargaAcademica;
use App\Models\Grado;
use App\Models\Inscripcion;
use App\Models\Seccion;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Http\Request;

class SeccionController extends Controller
{
    public function apiIndex()
    {
        $registros = Seccion::where('status', true)->get();

        return response()->json($registros);
    }

    /**
     * Dashboard general de secciones del año escolar seleccionado.
     */
    public function index(Request $request)
    {
        $anioId = AnioEscolarSeleccionado::id();
        $anioModelo = AnioEscolarSeleccionado::modelo();

        $gradoId = $request->get('grado_id');
        $estado = $request->get('estado');
        $buscar = trim((string) $request->get('buscar', ''));

        $grados = Grado::where('status', true)
            ->orderBy('numero_grado', 'asc')
            ->get();

        $secciones = Seccion::with(['grado', 'aulaFija.aula'])
            ->where('status', true)
            ->when($anioId, function ($q) use ($anioId) {
                $q->where(function ($qq) use ($anioId) {
                    $qq->whereHas('ejecucion', fn($e) => $e->where('anio_escolar_id', $anioId))
                        ->orWhereNull('ejecucion_percentil_id');
                });
            })
            ->when($gradoId, fn($q) => $q->where('grado_id', $gradoId))
            ->when($estado, fn($q) => $q->where('estado', $estado))
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($qq) use ($buscar) {
                    $qq->where('nombre', 'like', "%{$buscar}%")
                        ->orWhereHas('grado', fn($g) => $g->where('numero_grado', 'like', "%{$buscar}%"))
                        ->orWhereHas('aulaFija.aula', fn($a) => $a->where('nombre_aula', 'like', "%{$buscar}%"));
                });
            })
            ->withCount(['inscripciones as inscripciones_activas_count' => function ($q) use ($anioId) {
                $q->activos()
                    ->where('status', '!=', 'Retirado')
                    ->when($anioId, fn($qq) => $qq->where('anio_escolar_id', $anioId));
            }])
            ->orderBy('grado_id', 'asc')
            ->orderBy('nombre', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.maestros.stephania.secciones.index', [
            'secciones' => $secciones,
            'grados' => $grados,
            'anioModelo' => $anioModelo,
            'gradoId' => $gradoId,
            'estado' => $estado,
            'buscar' => $buscar,
        ]);
    }

    /**
     * Detalle de una sección: aula, docente guía, lista de estudiantes y cargas académicas.
     */
    public function show(Request $request, $id)
    {
        $anioId = AnioEscolarSeleccionado::id();
        $anioModelo = AnioEscolarSeleccionado::modelo();
        $mostrarRetirados = $request->boolean('mostrar_retirados', false);

        $seccion = Seccion::with(['grado', 'aulaFija.aula', 'mencion', 'pensum'])
            ->findOrFail($id);

        $estudiantes = Inscripcion::with(['alumno.persona.tipoDocumento'])
            ->where('seccion_id', $seccion->id)
            ->when($anioId, fn($q) => $q->where('anio_escolar_id', $anioId))
            ->when(!$mostrarRetirados, fn($q) => $q->activos())
            ->orderByRaw('CASE WHEN numero_lista IS NULL THEN 1 ELSE 0 END')
            ->orderBy('numero_lista', 'asc')
            ->get();

        $cargasAcademicas = CargaAcademica::with(['areaFormacion', 'docente.persona', 'grupoEstable', 'calendarioAcademico'])
            ->where('activa', true)
            ->whereHas('gradoSeccion', fn($q) => $q->where('seccion_id', $seccion->id))
            ->when($anioId, function ($q) use ($anioId) {
                $q->whereHas('calendarioAcademico', fn($c) => $c->where('anio_escolar_id', $anioId));
            })
            ->get();

        $docenteGuia = method_exists($seccion, 'docenteGuia') ? $seccion->docenteGuia : null;

        return view('admin.maestros.stephania.secciones.show', [
            'seccion' => $seccion,
            'estudiantes' => $estudiantes,
            'cargasAcademicas' => $cargasAcademicas,
            'docenteGuia' => $docenteGuia,
            'anioModelo' => $anioModelo,
            'mostrarRetirados' => $mostrarRetirados,
        ]);
    }
}
