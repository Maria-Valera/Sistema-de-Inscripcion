<?php

namespace App\Http\Controllers;

use App\Enums\EstadoLapso;
use App\Models\AnioEscolar;
use App\Models\CargaAcademica;
use App\Models\Inscripcion;
use App\Models\NotaLapso;
use App\Models\Lapso;
use App\Models\Seccion;
use App\Services\Notas\CargaNotasService;
use App\Services\Notas\ConfiguracionReporteService;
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
        $anios = AnioEscolar::orderByDesc('inicio_anio_escolar')->get();
        $anioIdParam = $request->query('anio_escolar_id') ? (int) $request->query('anio_escolar_id') : null;
        $anio = $anioIdParam
            ? ($anios->firstWhere('id', $anioIdParam) ?? AnioEscolarSeleccionado::modelo())
            : (AnioEscolarSeleccionado::modelo() ?? $anios->first());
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

        $esSoloDocente = $user->esSoloDocente();

        $lapsos = $anio
            ? Lapso::where('anio_escolar_id', $anio->id)->orderBy('numero')->get()
            : collect();

        // Para boletines solo se muestran los lapsos que ya fueron cerrados oficialmente
        $lapsosCerrados = $lapsos
            ->filter(fn (Lapso $l) => $l->estado === EstadoLapso::Cerrado)
            ->values();

        $numerosCerrados = $lapsosCerrados->pluck('numero')->map(fn ($n) => (int) $n)->all();
        $lapsoSolicitado = (int) $request->query('lapso', 0);
        $hastaLapso = in_array($lapsoSolicitado, $numerosCerrados, true)
            ? $lapsoSolicitado
            : ($numerosCerrados !== [] ? max($numerosCerrados) : null);

        $estudiantes = (! $esSoloDocente && $anio && $seccionSeleccionada)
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
                ->when($esSoloDocente, fn ($q) => $q->where('docente_id', $user->docente?->id ?? -1))
                ->orderBy('tipo')
                ->orderBy('id')
                ->get()
            : collect();

        $estadosPlanilla = $anio
            ? $service->estadosPlanillaLote($cargasDocente, $lapsos, $anio->id)
            : [];

        return view('admin.notas.reportes.index', compact(
            'anios',
            'anio',
            'esSoloDocente',
            'secciones',
            'seccionSeleccionada',
            'lapsos',
            'lapsosCerrados',
            'hastaLapso',
            'estudiantes',
            'cargasDocente',
            'estadosPlanilla'
        ));
    }

    /** Boletín de Calificaciones PDF para un estudiante individual (solo lapsos cerrados; prohibido a rol Docente). */
    public function boletinIndividual(Request $request, Inscripcion $inscripcion, ReporteNotasService $service,ConfiguracionReporteService $cfgService): Response
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Los docentes no tienen acceso a los boletines de calificaciones.');

        $inscripcion->loadMissing(['anioEscolar', 'seccion.grado', 'alumno.persona']);
        $anio = $inscripcion->anioEscolar;
        $seccion = $inscripcion->seccion;

        abort_if(! $anio || ! $seccion, 404, 'No se encontró la sección o año escolar del estudiante.');

        $hastaLapso = $this->validarLapsoCerrado($anio->id, (int) $request->query('lapso', 0));
        $datos = $service->datosBoletinSeccion($anio, $seccion, $hastaLapso, $inscripcion->id);

        $cedula = $inscripcion->alumno?->persona?->numero_documento ?? $inscripcion->id;
        $nombreArchivo = "boletin_{$cedula}_lapso{$hastaLapso}.pdf";

              $datos = $cfgService->enriquecerDatos('boletin', $datos);

      return $cfgService->aplicarPapel(
          Pdf::loadView('admin.notas.reportes.pdf.boletin', $datos),
          $datos['cfgReporte']
      )->stream($nombreArchivo);
    }

    /** Boletines de Calificaciones PDF por tanda (solo lapsos cerrados; prohibido a rol Docente). */
    public function boletinSeccion(Request $request, Seccion $seccion, ReporteNotasService $service,ConfiguracionReporteService $cfgService): Response
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Los docentes no tienen acceso a los boletines de calificaciones.');

        $anio = $request->query('anio_escolar_id')
            ? AnioEscolar::findOrFail((int) $request->query('anio_escolar_id'))
            : AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $hastaLapso = $this->validarLapsoCerrado($anio->id, (int) $request->query('lapso', 0));
        $datos = $service->datosBoletinSeccion($anio, $seccion, $hastaLapso, null);

        $gradoSlug = preg_replace('/\W+/', '', $seccion->grado?->nombre_grado ?? 'grado');
        $nombreArchivo = "boletines_{$gradoSlug}_{$seccion->nombre}_lapso{$hastaLapso}.pdf";

              $datos = $cfgService->enriquecerDatos('boletin', $datos);

      return $cfgService->aplicarPapel(
          Pdf::loadView('admin.notas.reportes.pdf.boletin', $datos),
          $datos['cfgReporte']
      )->stream($nombreArchivo);
    }

    /** Verifica que el lapso solicitado exista y se encuentre cerrado antes de emitir el boletín. */
    private function validarLapsoCerrado(int $anioEscolarId, int $numeroLapso): int
    {
        $cerrados = Lapso::where('anio_escolar_id', $anioEscolarId)
            ->where('estado', EstadoLapso::Cerrado->value)
            ->orderBy('numero')
            ->pluck('numero')
            ->map(fn ($n) => (int) $n)
            ->all();

        abort_if(
            $cerrados === [],
            422,
            'No se puede emitir el boletín porque todavía no existe ningún lapso cerrado en este año escolar.'
        );

        $objetivo = $numeroLapso > 0 ? $numeroLapso : max($cerrados);

        abort_unless(
            in_array($objetivo, $cerrados, true),
            422,
            "No se puede emitir el boletín hasta el Lapso {$objetivo} porque ese lapso todavía no está cerrado."
        );

        return $objetivo;
    }

    /** Sábana de Notas PDF horizontal por Año y Sección. */
    public function sabana(Request $request, Seccion $seccion, ReporteNotasService $service, ConfiguracionReporteService $cfgService): Response
    {
        $anio = $request->query('anio_escolar_id')
            ? AnioEscolar::findOrFail((int) $request->query('anio_escolar_id'))
            : AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $datos = $service->datosSabanaSeccion($anio, $seccion);

        $gradoSlug = preg_replace('/\W+/', '', $seccion->grado?->nombre_grado ?? 'grado');
        $nombreArchivo = "sabana_notas_{$gradoSlug}_{$seccion->nombre}.pdf";

      $datos = $cfgService->enriquecerDatos('sabana', $datos);

      return $cfgService->aplicarPapel(
          Pdf::loadView('admin.notas.reportes.pdf.sabana', $datos),
          $datos['cfgReporte']
      )->stream($nombreArchivo);
    }

    /** Planilla del Docente ("Registro Informativo de los Procesos de Aprendizaje") en PDF. */
    public function planillaDocente(
        CargaAcademica $cargaAcademica,
        Lapso $lapso,
        ReporteNotasService $service,
        CargaNotasService $cargaService,
        ConfiguracionReporteService $cfgService
    ): Response {
        abort_unless($cargaService->puedeAcceder($cargaAcademica, auth()->user()), 403, 'Solo puedes descargar la planilla de tus propias cargas académicas.');

        $estado = $service->estadoPlanillaDocente($cargaAcademica, $lapso);
        abort_unless($estado['habilitada'], 422, $estado['motivo'] ?? 'La planilla aún no está disponible para emisión.');

        $datos = $service->datosPlanillaDocente($cargaAcademica, $lapso);

        $areaSlug = preg_replace('/\W+/', '', $cargaAcademica->areaFormacion?->siglas ?? $cargaAcademica->grupoEstable?->nombre_grupo_estable ?? 'carga');
        $nombreArchivo = "planilla_docente_{$areaSlug}_lapso{$lapso->numero}.pdf";

              $datos = $cfgService->enriquecerDatos('planilla_docente', $datos);

      return $cfgService->aplicarPapel(
          Pdf::loadView('admin.notas.reportes.pdf.planilla_docente', $datos),
          $datos['cfgReporte']
      )->stream($nombreArchivo);
    }

    /** Pantalla interactiva de Estadística de Promedios Académicos por Sección y Área. */
    public function estadistica(Request $request, ReporteNotasService $service): View
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Los docentes no tienen acceso a los reportes estadísticos.');

        $anios = AnioEscolar::orderByDesc('inicio_anio_escolar')->get();
        $anioIdParam = $request->query('anio_escolar_id') ? (int) $request->query('anio_escolar_id') : null;
        $anio = $anioIdParam
            ? ($anios->firstWhere('id', $anioIdParam) ?? AnioEscolarSeleccionado::modelo())
            : (AnioEscolarSeleccionado::modelo() ?? $anios->first());

        $lapsosAnio = $anio
            ? Lapso::where('anio_escolar_id', $anio->id)->orderBy('numero')->get()
            : collect();

        $lapsosConDatos = $lapsosAnio->isNotEmpty()
            ? NotaLapso::whereIn('lapso_id', $lapsosAnio->pluck('id'))
                ->distinct()
                ->pluck('lapso_id')
                ->map(fn ($id) => (int) ($lapsosAnio->firstWhere('id', $id)?->numero ?? 0))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all()
            : [];

        $hastaLapso = $request->has('lapso')
            ? max(1, min(3, (int) $request->query('lapso', 1)))
            : ($lapsosConDatos !== [] ? max($lapsosConDatos) : 1);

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

        if ($seccionId !== null && ! $secciones->contains('id', $seccionId)) {
            $seccionId = null;
        }

        $datos = $anio
            ? $service->datosEstadisticaPromedios($anio, $hastaLapso, $seccionId)
            : null;

        return view('admin.notas.reportes.estadistica', compact(
            'anios',
            'anio',
            'secciones',
            'seccionId',
            'hastaLapso',
            'lapsosConDatos',
            'datos'
        ));
    }

    public function estadisticaPdf(Request $request, ReporteNotasService $service, ConfiguracionReporteService $cfgService): Response
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Los docentes no tienen acceso a los reportes estadísticos.');

        $anio = $request->query('anio_escolar_id')
            ? AnioEscolar::findOrFail((int) $request->query('anio_escolar_id'))
            : AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $hastaLapso = max(1, min(3, (int) $request->query('lapso', 3)));
        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;

        $datos = $cfgService->enriquecerDatos(
            'estadistica_promedios',
            $service->datosEstadisticaPromedios($anio, $hastaLapso, $seccionId)
        );

        return $cfgService->aplicarPapel(
            Pdf::loadView('admin.notas.reportes.pdf.estadistica', $datos),
            $datos['cfgReporte']
        )->stream("estadistica_promedios_lapso{$hastaLapso}.pdf");
    }
}
