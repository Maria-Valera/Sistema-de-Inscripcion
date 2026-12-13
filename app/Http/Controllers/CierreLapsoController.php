<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Http\Requests\CerrarLapsoRequest;
use App\Http\Requests\EntregarCargaLapsoRequest;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Services\Notas\CierreLapsoService;
use App\Services\Notas\PromedioEstudianteService;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// TM4. Semáforo de entrega de cargas, cierre oficial de lapso, notas oficiales y promedios para boletín.
class CierreLapsoController extends Controller
{
    public function index(
        Lapso $lapso,
        PromedioEstudianteService $promediosService,
        SincronizacionCronogramaService $sync
    ): View {
        $anioSeleccionado = AnioEscolarSeleccionado::id();
        if ($anioSeleccionado && (int) $lapso->anio_escolar_id !== $anioSeleccionado) {
            abort(404, 'El lapso no corresponde al año escolar seleccionado.');
        }

        $lapso->load('anioEscolar');
        $sync->sincronizar($lapso->anioEscolar, auth()->user());
        $lapso->refresh()->load(['anioEscolar', 'cortes', 'cerradoPor']);
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->first();
        $user = auth()->user();

        $cargas = CargaAcademica::with([
            'docente.persona',
            'areaFormacion',
            'gradoSeccion.grado',
            'gradoSeccion.seccion',
            'grupoEstable',
        ])
            ->where('activa', true)
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id))
            ->when($user->esSoloDocente(), fn ($q) => $q->where('docente_id', $user->docente?->id ?? -1))
            ->orderBy('id')
            ->get();

        $cargaLapsos = CargaLapso::with('cerradaPor')
            ->where('lapso_id', $lapso->id)
            ->get()
            ->keyBy('carga_academica_id');

        $cortesCerrados = $lapso->cortes->isNotEmpty()
            && $lapso->cortes->every(fn ($c) => $c->estado === EstadoCorte::Cerrado);

        $puedeCerrarLapso = $config !== null
            && $lapso->estado === EstadoLapso::Abierto
            && $cortesCerrados
            && AnioEscolarSeleccionado::esActual();

        $notasOficiales = NotaLapso::with([
            'inscripcion.alumno.persona',
            'inscripcion.grado',
            'inscripcion.seccion',
            'areaFormacion',
            'calificacion',
        ])
            ->where('lapso_id', $lapso->id)
            ->orderBy('inscripcion_id')
            ->orderBy('area_formacion_id')
            ->get();

        $promedios = $promediosService->resumenPorLapso($lapso);

        return view('admin.notas.cierre_lapso.index', compact(
            'lapso',
            'config',
            'cargas',
            'cargaLapsos',
            'cortesCerrados',
            'puedeCerrarLapso',
            'notasOficiales',
            'promedios'
        ));
    }

    public function entregar(
        EntregarCargaLapsoRequest $request,
        Lapso $lapso,
        CargaAcademica $cargaAcademica,
        CierreLapsoService $service
    ): RedirectResponse {
        try {
            $resumen = $service->entregarCarga($cargaAcademica, $lapso, auth()->user());

            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with('success', "Carga entregada correctamente ({$resumen['calificaciones_calculadas']} notas de lapso calculadas).");
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with('error', $e->getMessage());
        }
    }

    public function cerrar(
        CerrarLapsoRequest $request,
        Lapso $lapso,
        CierreLapsoService $service
    ): RedirectResponse {
        try {
            $resumen = $service->cerrarLapso($lapso, auth()->user(), $request->ip());

            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with(
                    'success',
                    "{$lapso->nombre} cerrado oficialmente. Cargas cerradas: {$resumen['cargas_cerradas']}, calificaciones: {$resumen['calificaciones']}, notas oficiales congeladas: {$resumen['notas_oficiales']}."
                );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with('error', $e->getMessage());
        }
    }
}
