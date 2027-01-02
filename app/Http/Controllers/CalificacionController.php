<?php

namespace App\Http\Controllers;

use App\Models\ProcesoCierreLapso;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Http\Requests\CargaNotasCorteRequest;
use App\Http\Requests\CargaNotasLiteralRequest;
use App\Models\Calificacion;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\EscalaLiteral;
use App\Models\Lapso;
use App\Services\Notas\CargaNotasService;
use App\Services\Notas\ImportadorNotasService;
use App\Services\Notas\ReporteNotasService;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

// TM3 redefinido: carga directa de notas enteras por corte (numéricas) o letras por lapso (cualitativas).
class CalificacionController extends Controller
{
    public function index(
        Request $request,
        CargaNotasService $service,
        SincronizacionCronogramaService $sync,
        ReporteNotasService $reporteService
    ): View {
        $anio = AnioEscolarSeleccionado::modelo();
        $user = auth()->user();

        $sync->sincronizar($anio, $user);

        $config = $anio ? ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first() : null;
        $notaMin = (int) ($config?->nota_minima ?? 1);
        $notaMax = (int) ($config?->nota_maxima ?? 20);
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);

        $escalas = $anio
            ? EscalaLiteral::delAnio($anio->id)->orderBy('letra')->get()
            : collect();

        // Mostrar únicamente lapsos y cortes Abiertos o Cerrados (nunca Planificados)
        $lapsos = $anio
            ? Lapso::where('anio_escolar_id', $anio->id)
                ->whereIn('estado', [EstadoLapso::Abierto->value, EstadoLapso::Cerrado->value])
                ->with([
                    'cortes' => fn ($q) => $q
                        ->whereIn('estado', [EstadoCorte::Abierto->value, EstadoCorte::Cerrado->value])
                        ->orderBy('numero'),
                ])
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
                ->orderBy('tipo')
                ->orderBy('id')
                ->get()
            : collect();

        $esSoloDocente = $user->esSoloDocente();
        $cargasTotales = $cargas;

        // 1. Filtro por Docente (por Cédula o Nombre normalizado, o selección directa)
        $cedulaDocenteBuscada = trim((string) $request->query('cedula_docente', ''));
        $docenteFiltroId = $request->query('docente_id') ? (int) $request->query('docente_id') : null;
        $busquedaDocenteSinResultado = false;

        $normalizarTexto = static fn (string $v): string => trim(
            preg_replace('/\s+/', ' ', mb_strtolower(Str::ascii($v))) ?? ''
        );

        if (! $esSoloDocente && $cedulaDocenteBuscada !== '') {
            $cedLimpia = preg_replace('/\D+/', '', $cedulaDocenteBuscada);
            $textoBuscado = $normalizarTexto($cedulaDocenteBuscada);
            $palabras = array_values(array_filter(explode(' ', $textoBuscado)));

            $docMatch = $cargasTotales->first(function (CargaAcademica $c) use ($cedLimpia, $textoBuscado, $palabras, $normalizarTexto) {
                $ced = preg_replace('/\D+/', '', (string) ($c->docente?->persona?->numero_documento ?? ''));
                if ($cedLimpia !== '' && str_contains($ced, $cedLimpia)) {
                    return true;
                }

                $nomNorm = $normalizarTexto((string) ($c->docente?->nombre_completo ?? ''));
                if ($textoBuscado !== '' && str_contains($nomNorm, $textoBuscado)) {
                    return true;
                }

                if ($palabras !== []) {
                    foreach ($palabras as $pal) {
                        if (! str_contains($nomNorm, $pal)) {
                            return false;
                        }
                    }

                    return true;
                }

                return false;
            });

            if ($docMatch) {
                $docenteFiltroId = (int) $docMatch->docente_id;
            } else {
                $docenteFiltroId = null;
                $busquedaDocenteSinResultado = true;
            }
        }

        // Si viene carga_id directo (ej. enlace desde Control de Docentes), respetar su docente y sección
        $cargaDirecta = ($cedulaDocenteBuscada === '' && $request->query('carga_id'))
            ? $cargasTotales->firstWhere('id', (int) $request->query('carga_id'))
            : null;
        if ($cargaDirecta && ! $request->has('docente_id') && ! $request->has('seccion_filtro')) {
            $docenteFiltroId = (int) $cargaDirecta->docente_id;
        }

        $docentesFiltro = $cargasTotales
            ->pluck('docente')
            ->filter()
            ->unique('id')
            ->sortBy(fn ($d) => $normalizarTexto((string) ($d->nombre_completo ?? '')))
            ->values();

        if ($esSoloDocente) {
            $docenteFiltroId = $user->docente?->id;
        }

        $cargasPorDocente = $docenteFiltroId
            ? $cargasTotales->where('docente_id', $docenteFiltroId)->values()
            : $cargasTotales;

        // 2. Filtro en cascada por Año y Sección (unificado por grado + nombre de sección para evitar duplicados)
        $claveSeccionDe = static function (CargaAcademica $c): string {
            if ($c->tipo === \App\Enums\TipoAsignacionNota::GrupoEstable || ! $c->gradoSeccion) {
                return 'grupos';
            }
            $gradoId = (int) ($c->gradoSeccion->grado_id ?? 0);
            $nomS = mb_strtolower(trim((string) ($c->gradoSeccion->seccion?->nombre ?? '')));

            return "sec_{$gradoId}_{$nomS}";
        };

        $seccionesFiltro = $cargasPorDocente->map(function (CargaAcademica $c) use ($claveSeccionDe) {
            $clave = $claveSeccionDe($c);
            if ($clave === 'grupos') {
                return ['clave' => 'grupos', 'etiqueta' => 'Grupos Estables / de Interés', 'orden' => '99_grupos'];
            }
            $numG = (int) preg_replace('/\D+/', '', (string) ($c->gradoSeccion->grado?->numero_grado ?? '99'));
            $nomS = trim((string) ($c->gradoSeccion->seccion?->nombre ?? ''));

            return [
                'clave' => $clave,
                'etiqueta' => trim(($c->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . $nomS),
                'orden' => sprintf('%02d_%s', $numG, mb_strtolower($nomS)),
            ];
        })->unique('clave')->sortBy('orden')->values();

        $seccionFiltroKey = (string) $request->query('seccion_filtro', '');
        if ($seccionFiltroKey === '' && $cargaDirecta) {
            $seccionFiltroKey = $claveSeccionDe($cargaDirecta);
        }
        if ($seccionFiltroKey !== '' && ! $seccionesFiltro->contains('clave', $seccionFiltroKey)) {
            $seccionFiltroKey = '';
        }

        // 3. Cargas filtradas (Áreas de Formación / Grupos de ese docente y esa sección)
        $cargas = $cargasPorDocente->filter(function (CargaAcademica $c) use ($seccionFiltroKey, $claveSeccionDe) {
            if ($seccionFiltroKey === '') {
                return true;
            }

            return $claveSeccionDe($c) === $seccionFiltroKey;
        })->values();

        $cargaSeleccionada = ($cedulaDocenteBuscada === '' && $request->query('carga_id'))
            ? ($cargas->firstWhere('id', (int) $request->query('carga_id')) ?? $cargas->first())
            : $cargas->first();

        $esCualitativa = $cargaSeleccionada ? $service->esCargaCualitativa($cargaSeleccionada) : false;

        // Autoseleccionar por defecto el lapso Abierto (o el último Cerrado si es solo consulta)
        $lapsoSeleccionado = $lapsos->firstWhere('id', (int) $request->query('lapso_id'))
            ?? $lapsos->first(fn ($l) => $l->estado === EstadoLapso::Abierto)
            ?? $lapsos->last();

        // Autoseleccionar por defecto el corte Abierto (o el último Cerrado del lapso si no hay abierto)
        $corteSeleccionado = $cortes->firstWhere('id', (int) $request->query('corte_id'))
            ?? $cortes->first(fn ($c) => $c->estado === EstadoCorte::Abierto)
            ?? ($lapsoSeleccionado ? $lapsoSeleccionado->cortes->last() : $cortes->last());

        if ($corteSeleccionado && ! $esCualitativa) {
            $lapsoSeleccionado = $corteSeleccionado->lapso;
        }

        $estudiantes = collect();
        $notasActuales = collect();
        $inasistenciasOtrosCortes = collect();
        $clasesImpartidas = null;
        $puedeEditar = false;

        if ($anio && $cargaSeleccionada) {
            $estudiantes = $service->estudiantesElegibles($cargaSeleccionada, $anio->id);

            if ($lapsoSeleccionado) {
                $clasesImpartidas = CargaLapso::where('carga_academica_id', $cargaSeleccionada->id)
                    ->where('lapso_id', $lapsoSeleccionado->id)
                    ->value('clases_impartidas');
            }

            if ($esCualitativa && $lapsoSeleccionado) {
                $notasActuales = Calificacion::with(['cargadoPor', 'historiales.user'])
                    ->where('carga_academica_id', $cargaSeleccionada->id)
                    ->where('lapso_id', $lapsoSeleccionado->id)
                    ->get()
                    ->keyBy('inscripcion_id');

                $puedeEditar = $lapsoSeleccionado->estado === EstadoLapso::Abierto
                    && AnioEscolarSeleccionado::esActual();
            } elseif (! $esCualitativa && $corteSeleccionado) {
                $notasActuales = CorteNota::with(['cargadoPor', 'historiales.user'])
                    ->where('carga_academica_id', $cargaSeleccionada->id)
                    ->where('corte_id', $corteSeleccionado->id)
                    ->get()
                    ->keyBy('inscripcion_id');

                $inasistenciasOtrosCortes = CorteNota::where('carga_academica_id', $cargaSeleccionada->id)
                    ->where('lapso_id', $corteSeleccionado->lapso_id)
                    ->where('corte_id', '!=', $corteSeleccionado->id)
                    ->get(['inscripcion_id', 'inasistencias'])
                    ->groupBy('inscripcion_id')
                    ->map(fn ($g) => (int) $g->sum('inasistencias'));

                $puedeEditar = $corteSeleccionado->estado === EstadoCorte::Abierto
                    && $corteSeleccionado->lapso->estado === EstadoLapso::Abierto
                    && AnioEscolarSeleccionado::esActual();
            }
        }        if (ProcesoCierreLapso::hayCierreEnProceso()) {
            $puedeEditar = false;
        }

        $estadoPlanilla = ($cargaSeleccionada && $lapsoSeleccionado)
            ? $reporteService->estadoPlanillaDocente($cargaSeleccionada, $lapsoSeleccionado)
            : ['habilitada' => false, 'motivo' => 'Selecciona una carga y un lapso.'];

        return view('admin.notas.calificaciones.index', compact(
            'anio',
            'config',
            'notaMin',
            'notaMax',
            'notaAprobatoria',
            'escalas',
            'lapsos',
            'cortes',
            'cargas',
            'cargaSeleccionada',
            'esCualitativa',
            'lapsoSeleccionado',
            'corteSeleccionado',
            'estudiantes',
            'notasActuales',
            'inasistenciasOtrosCortes',
            'clasesImpartidas',
            'puedeEditar',
            'estadoPlanilla',
            'esSoloDocente',
            'docentesFiltro',
            'docenteFiltroId',
            'cedulaDocenteBuscada',
            'busquedaDocenteSinResultado',
            'seccionesFiltro',
            'seccionFiltroKey',
        ));
    }

    public function guardarCorte(
        CargaNotasCorteRequest $request,
        CargaAcademica $cargaAcademica,
        Corte $corte,
        CargaNotasService $service
    ): RedirectResponse {
        $datos = $request->validated();
        $clases = isset($datos['clases_impartidas']) && $datos['clases_impartidas'] !== ''
            ? (int) $datos['clases_impartidas']
            : null;

        try {
            $resumen = $service->guardarNotasCorte(
                $cargaAcademica,
                $corte,
                $datos['notas'],
                auth()->user(),
                $request->ip(),
                $clases,
                $request->boolean('rellenar_vacios_cero')
            );

            return redirect()
                ->route('admin.calificaciones.index', [
                    'carga_id' => $cargaAcademica->id,
                    'corte_id' => $corte->id,
                ])
                ->with(
                    'success',
                    "Notas del corte guardadas ({$resumen['creadas']} nuevas, {$resumen['modificadas']} modificadas)."
                );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function guardarLiteral(
        CargaNotasLiteralRequest $request,
        CargaAcademica $cargaAcademica,
        Lapso $lapso,
        CargaNotasService $service
    ): RedirectResponse {
        $datos = $request->validated();
        $clases = isset($datos['clases_impartidas']) && $datos['clases_impartidas'] !== ''
            ? (int) $datos['clases_impartidas']
            : null;

        try {
            $resumen = $service->guardarNotasLiteralesLapso(
                $cargaAcademica,
                $lapso,
                $datos['notas'],
                auth()->user(),
                $request->ip(),
                $clases
            );

            return redirect()
                ->route('admin.calificaciones.index', [
                    'carga_id' => $cargaAcademica->id,
                    'lapso_id' => $lapso->id,
                ])
                ->with(
                    'success',
                    "Calificaciones cualitativas guardadas ({$resumen['creadas']} nuevas, {$resumen['modificadas']} modificadas)."
                );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

        /** Descarga la plantilla Excel (.xlsx) precargada con los estudiantes activos de la carga. */
    public function descargarPlantillaExcel(
        Request $request,
        CargaAcademica $cargaAcademica,
        ImportadorNotasService $importador
    ): Response|RedirectResponse {
        $corte = $request->query('corte_id') ? Corte::with('lapso')->find($request->query('corte_id')) : null;
        $lapso = $corte?->lapso
            ?? ($request->query('lapso_id') ? Lapso::find($request->query('lapso_id')) : null);

        if (! $lapso) {
            return back()->with('error', 'Selecciona un lapso o corte válido para descargar la plantilla.');
        }

        try {
            $res = $importador->generarPlantilla($cargaAcademica, $lapso, $corte, auth()->user());

            return response($res['contenido'], 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $res['archivo'] . '"',
            ]);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Importa notas numéricas (1-20), Art. 112 e inasistencias de un corte desde Excel/CSV. */
    public function importarExcelCorte(
        Request $request,
        CargaAcademica $cargaAcademica,
        Corte $corte,
        ImportadorNotasService $importador
    ): RedirectResponse {
        $datos = $request->validate([
            'archivo_excel' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
            'clases_impartidas' => ['nullable', 'integer', 'min:1', 'max:200'],
        ], [
            'archivo_excel.required' => 'Debes seleccionar un archivo Excel (.xlsx) o CSV (.csv).',
            'archivo_excel.mimes' => 'Solo se admiten archivos Excel (.xlsx) o CSV (.csv).',
            'archivo_excel.max' => 'El archivo no puede superar 10 MB.',
        ]);

        $archivo = $request->file('archivo_excel');
        $clases = isset($datos['clases_impartidas']) && $datos['clases_impartidas'] !== ''
            ? (int) $datos['clases_impartidas']
            : null;

        try {
            $res = $importador->importarCorteNumerico(
                $archivo->getRealPath(),
                (string) $archivo->getClientOriginalExtension(),
                $cargaAcademica,
                $corte,
                auth()->user(),
                $request->ip(),
                $clases
            );

            $msg = "Importación Excel completada ({$res['creadas']} nuevas, {$res['modificadas']} modificadas, {$res['sin_cambios']} sin cambios"
                . ($res['omitidas'] > 0 ? ", {$res['omitidas']} fila(s) omitidas" : '') . ').';
            if ($res['advertencias'] !== []) {
                $msg .= ' Avisos: ' . implode(' | ', $res['advertencias']);
            }

            return redirect()
                ->route('admin.calificaciones.index', [
                    'carga_id' => $cargaAcademica->id,
                    'corte_id' => $corte->id,
                ])
                ->with('success', $msg);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Importa literales (A-E) e inasistencias de un lapso desde Excel/CSV. */
    public function importarExcelLiteral(
        Request $request,
        CargaAcademica $cargaAcademica,
        Lapso $lapso,
        ImportadorNotasService $importador
    ): RedirectResponse {
        $datos = $request->validate([
            'archivo_excel' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
            'clases_impartidas' => ['nullable', 'integer', 'min:1', 'max:200'],
        ], [
            'archivo_excel.required' => 'Debes seleccionar un archivo Excel (.xlsx) o CSV (.csv).',
            'archivo_excel.mimes' => 'Solo se admiten archivos Excel (.xlsx) o CSV (.csv).',
        ]);

        $archivo = $request->file('archivo_excel');
        $clases = isset($datos['clases_impartidas']) && $datos['clases_impartidas'] !== ''
            ? (int) $datos['clases_impartidas']
            : null;

        try {
            $res = $importador->importarLapsoCualitativo(
                $archivo->getRealPath(),
                (string) $archivo->getClientOriginalExtension(),
                $cargaAcademica,
                $lapso,
                auth()->user(),
                $request->ip(),
                $clases
            );

            $msg = "Importación Excel cualitativa completada ({$res['creadas']} nuevas, {$res['modificadas']} modificadas, {$res['sin_cambios']} sin cambios).";
            if ($res['advertencias'] !== []) {
                $msg .= ' Avisos: ' . implode(' | ', $res['advertencias']);
            }

            return redirect()
                ->route('admin.calificaciones.index', [
                    'carga_id' => $cargaAcademica->id,
                    'lapso_id' => $lapso->id,
                ])
                ->with('success', $msg);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
