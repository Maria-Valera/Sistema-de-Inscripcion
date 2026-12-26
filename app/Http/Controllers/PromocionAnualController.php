<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcesarPromocionRequest;
use App\Models\AnioEscolar;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Inscripcion;
use App\Models\PromocionAnual;
use App\Models\Seccion;
use App\Services\Notas\PromocionAnualService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Gestión y procesamiento automático (por tanda y año completo) de la Promoción Anual + paso al nuevo año escolar.
class PromocionAnualController extends Controller
{
    public function index(Request $request, PromocionAnualService $service): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $config = $anio ? ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first() : null;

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

        $seccionSeleccionada = $secciones->firstWhere('id', (int) $request->query('seccion_id'))
            ?? $secciones->first();

        $promociones = ($anio && $seccionSeleccionada)
            ? PromocionAnual::with([
                'inscripcion.alumno.persona',
                'grado',
                'gradoDestino',
                'anioDestino',
                'seccionDestino.grado',
                'seccion',
                'procesadoPor',
            ])
                ->where('anio_escolar_id', $anio->id)
                ->where('seccion_id', $seccionSeleccionada->id)
                ->get()
                ->sortBy(function (PromocionAnual $p) {
                    $per = $p->inscripcion?->alumno?->persona;

                    return mb_strtolower(($per?->primer_apellido ?? '') . ' ' . ($per?->primer_nombre ?? ''));
                })
                ->values()
            : collect();

        $alumnoIds = $promociones->pluck('inscripcion.alumno_id')->filter()->unique()->values()->all();
        $trayectorias = $service->trayectoriasPorAlumnos($alumnoIds);

        // Años escolares posteriores disponibles para inscribir automáticamente a los promovidos
        $aniosDestino = $anio
            ? AnioEscolar::where('id', '!=', $anio->id)
                ->where('inicio_anio_escolar', '>', $anio->inicio_anio_escolar)
                ->orderBy('inicio_anio_escolar')
                ->get()
            : collect();

        $kpis = [
            'total' => $promociones->count(),
            'promovidos' => $promociones->where('estatus', PromocionAnual::ESTATUS_PROMOVIDO)->count(),
            'en_reparacion' => $promociones->where('estatus', PromocionAnual::ESTATUS_EN_REPARACION)->count(),
            'promovidos_pendiente' => $promociones->where('estatus', PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE)->count(),
            'reprobados' => $promociones->where('estatus', PromocionAnual::ESTATUS_REPROBADO)->count(),
        ];

        // Por defecto se ocultan los estudiantes ya promovidos y se muestran solo pendientes / en reparación / reprobados
        $filtroEstatus = in_array($request->query('filtro_estatus'), ['pendientes', 'promovidos', 'todos'], true)
            ? (string) $request->query('filtro_estatus')
            : 'pendientes';

        $promocionesVisibles = match ($filtroEstatus) {
            'promovidos' => $promociones->where('estatus', PromocionAnual::ESTATUS_PROMOVIDO)->values(),
            'todos' => $promociones,
            default => $promociones->where('estatus', '!=', PromocionAnual::ESTATUS_PROMOVIDO)->values(),
        };

        return view('admin.notas.promocion.index', compact(
            'anio',
            'config',
            'secciones',
            'seccionSeleccionada',
            'promociones',
            'promocionesVisibles',
            'filtroEstatus',
            'trayectorias',
            'aniosDestino',
            'kpis'
        ));
    }

    public function procesar(ProcesarPromocionRequest $request, PromocionAnualService $service): RedirectResponse
    {
        $anio = AnioEscolarSeleccionado::modelo();
        if (! $anio) {
            return back()->with('error', 'No hay un año escolar seleccionado.');
        }

        $seccion = Seccion::with('grado')->findOrFail($request->validated()['seccion_id']);

        try {
            $res = $service->procesarSeccion($anio, $seccion, auth()->user());

            return redirect()
                ->route('admin.promocion_anual.index', ['seccion_id' => $seccion->id])
                ->with(
                    'success',
                    "Promoción anual procesada para {$seccion->grado?->nombre_grado} {$seccion->nombre} ({$res['procesados']} estudiante(s): {$res['promovidos']} promovido(s), {$res['en_reparacion']} en reparación, {$res['promovidos_pendiente']} con materia pendiente, {$res['reprobados']} reprobado(s))."
                );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Procesa automáticamente TODAS las secciones del año escolar con notas cerradas (rápido para 500+ estudiantes). */
    public function procesarTodo(PromocionAnualService $service): RedirectResponse
    {
        $anio = AnioEscolarSeleccionado::modelo();
        if (! $anio) {
            return back()->with('error', 'No hay un año escolar seleccionado.');
        }

        if (! AnioEscolarSeleccionado::esActual()) {
            return back()->with('error', 'Solo se puede procesar la promoción automática sobre el año escolar activo.');
        }

        try {
            $res = $service->procesarAnioCompleto($anio, auth()->user());

            return redirect()
                ->route('admin.promocion_anual.index')
                ->with(
                    'success',
                    "Promoción automática completada en {$res['secciones_procesadas']} sección(es) ({$res['procesados']} estudiante(s): {$res['promovidos']} promovido(s), {$res['en_reparacion']} en reparación, {$res['promovidos_pendiente']} con materia pendiente, {$res['reprobados']} reprobado(s)"
                    . ($res['secciones_omitidas'] > 0 ? "; {$res['secciones_omitidas']} sección(es) omitida(s) por notas faltantes" : '') . ').'
                );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Inscribe en lote en el año escolar destino a los estudiantes ya dictaminados (sección o todo el año). */
    public function promoverSiguienteAnio(Request $request, PromocionAnualService $service): RedirectResponse
    {
        $anio = AnioEscolarSeleccionado::modelo();
        if (! $anio) {
            return back()->with('error', 'No hay un año escolar seleccionado.');
        }

        $datos = $request->validate([
            'anio_destino_id' => ['required', 'integer', 'exists:anio_escolars,id'],
            'seccion_id' => ['nullable', 'integer', 'exists:seccions,id'],
        ], [
            'anio_destino_id.required' => 'Selecciona el año escolar destino.',
        ]);

        $anioDestino = AnioEscolar::findOrFail($datos['anio_destino_id']);
        $seccion = ! empty($datos['seccion_id']) ? Seccion::findOrFail($datos['seccion_id']) : null;

        try {
            $res = $service->promoverAlSiguienteAnio($anio, $anioDestino, $seccion, auth()->user());
            $alcance = $seccion ? "{$seccion->grado?->nombre_grado} {$seccion->nombre}" : 'todo el año escolar';
            $etiqDest = $anioDestino->inicio_anio_escolar->format('Y') . '-' . $anioDestino->cierre_anio_escolar->format('Y');

            return redirect()
                ->route('admin.promocion_anual.index', array_filter(['seccion_id' => $seccion?->id]))
                ->with(
                    'success',
                    "Paso al año escolar {$etiqDest} ejecutado ({$alcance}): {$res['inscritos_nuevos']} inscrito(s) nuevo(s), {$res['ya_inscritos']} ya inscrito(s), {$res['egresados']} egresado(s), {$res['en_espera_reparacion']} en espera de reparación. El historial del año anterior se conserva intacto."
                );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
