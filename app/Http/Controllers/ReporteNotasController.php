<?php

namespace App\Http\Controllers;

use App\Models\CargaAcademica;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\Seccion;
use App\Services\Notas\CargaNotasService;
use App\Services\Notas\ReporteNotasService;
use App\Support\AnioEscolarSeleccionado;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

// Reportes PDF de María: Boletín, Sábana, Planilla del Docente (4 cortes) y Estadística de Promedios.
class ReporteNotasController extends Controller
{
    public function index(Request $request, ReporteNotasService $service): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $user = auth()->user();

        $secciones = $anio
            ? Seccion::with('grado')
                ->whereHas('grado')
                ->whereIn('id', Inscripcion::where('anio_escolar_id', $anio->id)
                    ->whereIn('status', ['Activo', '1', 1])
                    ->distinct()
                    ->pluck('seccion_id'))
                ->get()
                ->sortBy(function (Seccion $s) {
                    $numG = (int) preg_replace('/\D+/', '', (string) ($s->grado?->numero_grado ?? '99'));

                    return sprintf('%02d_%s', $numG, mb_strtolower($s->nombre ?? ''));
                })
                ->values()
            : collect();

        $seccionSeleccionada = $secciones->firstWhere('id', (int) $request->query('seccion_id'))
            ?? $secciones->first();

        $lapsos = $anio
            ? Lapso::where('anio_escolar_id', $anio->id)->orderBy('numero')->get()
            : collect();

        $hastaLapso = (int) $request->query('lapso', $lapsos->max('numero') ?? 3);
        $hastaLapso = max(1, min(3, $hastaLapso));

        $estudiantes = ($anio && $seccionSeleccionada)
            ? Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
                ->where('anio_escolar_id', $anio->id)
                ->where('seccion_id', $seccionSeleccionada->id)
                ->whereIn('status', ['Activo', '1', 1])
                ->get()
                ->sortBy(function (Inscripcion $i) {
                    $numLista = $i->numero_lista ?? 99999;
                    $p = $i->alumno?->persona;

                    return sprintf('%05d_%s_%s', (int) $numLista, mb_strtolower($p?->primer_apellido ?? ''), mb_strtolower($p?->primer_nombre ?? ''));
                })
                ->values()
            : collect();

        // Cargas por tanda (solo la Año y Sección seleccionada + Grupos Estables del año/docente) para evitar cuellos de botella
        $cargasDocente = ($anio && $seccionSeleccionada)
            ? CargaAcademica::with(['docente.persona', 'areaFormacion', 'gradoSeccion.grado', 'gradoSeccion.seccion', 'grupoEstable'])
                ->where('activa', true)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anio->id))
                ->where(function ($q) use ($seccionSeleccionada) {
                    $q->whereHas('gradoSeccion', fn ($gs) => $gs->where('seccion_id', $seccionSeleccionada->id))
                        ->orWhere(function ($qg) {
                            $qg->where('tipo', \App\Enums\TipoAsignacionNota::GrupoEstable->value)
                                ->whereNull('grado_seccion_id');
                        });
                })
                ->when($user->esSoloDocente(), fn ($q) => $q->where('docente_id', $user->docente?->id ?? -1))
                ->orderBy('tipo')
                ->orderBy('id')
                ->get()
            : collect();

        $estadosPlanilla = $anio
            ? $service->estadosPlanillaLote($cargasDocente, $lapsos, $anio->id)
            : [];

        return view('admin.notas.reportes.index', compact(
            'anio',
            'secciones',
            'seccionSeleccionada',
            'lapsos',
            'hastaLapso',
            'estudiantes',
            'cargasDocente',
            'estadosPlanilla'
        ));
    }

    /** Boletín de Calificaciones PDF para un estudiante individual. */
    public function boletinIndividual(Request $request, Inscripcion $inscripcion, ReporteNotasService $service): Response
    {
        $inscripcion->loadMissing(['anioEscolar', 'seccion.grado', 'alumno.persona']);
        $anio = $inscripcion->anioEscolar;
        $seccion = $inscripcion->seccion;

        abort_if(! $anio || ! $seccion, 404, 'No se encontró la sección o año escolar del estudiante.');

        $hastaLapso = max(1, min(3, (int) $request->query('lapso', 3)));
        $datos = $service->datosBoletinSeccion($anio, $seccion, $hastaLapso, $inscripcion->id);

        $cedula = $inscripcion->alumno?->persona?->numero_documento ?? $inscripcion->id;
        $nombreArchivo = "boletin_{$cedula}_lapso{$hastaLapso}.pdf";

        return Pdf::loadView('admin.notas.reportes.pdf.boletin', $datos)
            ->setPaper('letter', 'landscape')
            ->stream($nombreArchivo);
    }

    /** Boletines de Calificaciones PDF por tanda (todos los estudiantes de la sección, 1 página por estudiante). */
    public function boletinSeccion(Request $request, Seccion $seccion, ReporteNotasService $service): Response
    {
        $anio = AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $hastaLapso = max(1, min(3, (int) $request->query('lapso', 3)));
        $datos = $service->datosBoletinSeccion($anio, $seccion, $hastaLapso, null);

        $gradoSlug = preg_replace('/\W+/', '', $seccion->grado?->nombre_grado ?? 'grado');
        $nombreArchivo = "boletines_{$gradoSlug}_{$seccion->nombre}_lapso{$hastaLapso}.pdf";

        return Pdf::loadView('admin.notas.reportes.pdf.boletin', $datos)
            ->setPaper('letter', 'landscape')
            ->stream($nombreArchivo);
    }

    /** Sábana de Notas PDF horizontal por Año y Sección. */
    public function sabana(Seccion $seccion, ReporteNotasService $service): Response
    {
        $anio = AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $datos = $service->datosSabanaSeccion($anio, $seccion);

        $gradoSlug = preg_replace('/\W+/', '', $seccion->grado?->nombre_grado ?? 'grado');
        $nombreArchivo = "sabana_notas_{$gradoSlug}_{$seccion->nombre}.pdf";

        return Pdf::loadView('admin.notas.reportes.pdf.sabana', $datos)
            ->setPaper('legal', 'landscape')
            ->stream($nombreArchivo);
    }

    /** Planilla del Docente ("Registro Informativo de los Procesos de Aprendizaje") en PDF. */
    public function planillaDocente(
        CargaAcademica $cargaAcademica,
        Lapso $lapso,
        ReporteNotasService $service,
        CargaNotasService $cargaService
    ): Response {
        abort_unless($cargaService->puedeAcceder($cargaAcademica, auth()->user()), 403, 'Solo puedes descargar la planilla de tus propias cargas académicas.');

        $estado = $service->estadoPlanillaDocente($cargaAcademica, $lapso);
        abort_unless($estado['habilitada'], 422, $estado['motivo'] ?? 'La planilla aún no está disponible para emisión.');

        $datos = $service->datosPlanillaDocente($cargaAcademica, $lapso);

        $areaSlug = preg_replace('/\W+/', '', $cargaAcademica->areaFormacion?->siglas ?? $cargaAcademica->grupoEstable?->nombre_grupo_estable ?? 'carga');
        $nombreArchivo = "planilla_docente_{$areaSlug}_lapso{$lapso->numero}.pdf";

        return Pdf::loadView('admin.notas.reportes.pdf.planilla_docente', $datos)
            ->setPaper('legal', 'landscape')
            ->stream($nombreArchivo);
    }

    /** Pantalla interactiva de Estadística de Promedios Académicos por Sección y Área. */
    public function estadistica(Request $request, ReporteNotasService $service): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $hastaLapso = max(1, min(3, (int) $request->query('lapso', 3)));
        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;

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

        $datos = $anio
            ? $service->datosEstadisticaPromedios($anio, $hastaLapso, $seccionId)
            : null;

        return view('admin.notas.reportes.estadistica', compact(
            'anio',
            'secciones',
            'seccionId',
            'hastaLapso',
            'datos'
        ));
    }

    /** Exportación PDF del Reporte Estadístico de Promedios Académicos. */
    public function estadisticaPdf(Request $request, ReporteNotasService $service): Response
    {
        $anio = AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $hastaLapso = max(1, min(3, (int) $request->query('lapso', 3)));
        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;

        $datos = $service->datosEstadisticaPromedios($anio, $hastaLapso, $seccionId);

        return Pdf::loadView('admin.notas.reportes.pdf.estadistica', $datos)
            ->setPaper('letter', 'portrait')
            ->stream("estadistica_promedios_lapso{$hastaLapso}.pdf");
    }
}
