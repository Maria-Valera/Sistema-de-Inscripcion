<?php

namespace App\Http\Controllers;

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
use App\Services\Notas\ReporteNotasService;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $cargaSeleccionada = $cargas->firstWhere('id', (int) $request->query('carga_id'))
            ?? $cargas->first();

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
            'estadoPlanilla'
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
                $clases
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
}
