<?php

namespace App\Http\Controllers;

use App\Models\AreaFormacion;
use App\Models\Docente;
use App\Models\Inscripcion;
use App\Models\Seccion;
use App\Services\Notas\SeguimientoDocentesService;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Control en tiempo real de docentes con calificaciones pendientes o fuera de plazo.
class ControlDocentesController extends Controller
{
    public function index(
        Request $request,
        SeguimientoDocentesService $service,
        SincronizacionCronogramaService $sync
    ): View {
        $anio = AnioEscolarSeleccionado::modelo();
        $sync->sincronizar($anio, auth()->user());

        $lapsoId = $request->query('lapso_id') ? (int) $request->query('lapso_id') : null;
        $corteId = $request->query('corte_id') ? (int) $request->query('corte_id') : null;
        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;
        $areaId = $request->query('area_id') ? (int) $request->query('area_id') : null;
        $docenteId = $request->query('docente_id') ? (int) $request->query('docente_id') : null;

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

        $docentes = $anio
            ? Docente::with('persona')
                ->where('anio_escolar_id', $anio->id)
                ->where('status', true)
                ->get()
                ->sortBy(fn (Docente $d) => mb_strtolower($d->nombre_completo ?? ''))
                ->values()
            : collect();

        $datos = $anio
            ? $service->resumenSeguimiento($anio, $lapsoId, $corteId, $seccionId, $areaId, $docenteId)
            : null;

        return view('admin.notas.control_docentes.index', compact(
            'anio',
            'secciones',
            'areas',
            'docentes',
            'lapsoId',
            'corteId',
            'seccionId',
            'areaId',
            'docenteId',
            'datos'
        ));
    }
}
