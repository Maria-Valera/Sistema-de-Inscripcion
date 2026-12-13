<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Http\Requests\CorteRequest;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\Lapso;
use App\Services\Notas\CierreCorteService;
use App\Services\Notas\SincronizacionCronogramaService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// M5 + TM1. Cortes de un lapso: gestión, apertura y cierre con cálculo de corte_notas.
class CorteController extends Controller
{
    public function index(Lapso $lapso, SincronizacionCronogramaService $sync): View
    {
        $lapso->load('anioEscolar');
        $sync->sincronizar($lapso->anioEscolar, auth()->user());
        $lapso->refresh();

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->first();
        $cortes = $lapso->cortes()
            ->with(['abiertoPor', 'cerradoPor'])
            ->withCount('corteNotas')
            ->get();

                // Total del lapso: la suma de los puntos de sus cortes (4 × 20 = 80).
        $totalLapso = (float) $cortes->sum('peso_lapso');

        // Con el lapso abierto o cerrado ya no se agregan cortes: la nota del lapso se divide entre los que tiene.
        $puedeCrear = $config
            && $lapso->estado === EstadoLapso::Planificado
            && $cortes->count() < Corte::MAXIMO_POR_LAPSO;
        $siguienteNumero = collect(range(1, Corte::MAXIMO_POR_LAPSO))->diff($cortes->pluck('numero'))->first();

        // Puntos que se proponen al crear: la nota máxima de la configuración (20).
        $pesoSugerido = $config?->nota_maxima ?? Corte::PUNTOS_POR_DEFECTO;

        return view('admin.cortes.index', compact('lapso', 'config', 'cortes', 'totalLapso', 'puedeCrear', 'siguienteNumero', 'pesoSugerido'));
    }

    public function store(CorteRequest $request, Lapso $lapso): RedirectResponse
    {
        $datos = $this->prepararDatos($request->validated(), null);
        $lapso->cortes()->create($datos);

        return redirect()->route('admin.cortes.index', $lapso)->with('success', 'Corte creado correctamente.');
    }

    public function update(CorteRequest $request, Lapso $lapso, Corte $corte): RedirectResponse
    {
        if ($corte->estado === EstadoCorte::Cerrado) {
            return redirect()
                ->route('admin.cortes.index', $lapso)
                ->with('error', "No se puede editar {$corte->nombre}: el corte ya está cerrado.");
        }

        $corte->update($this->prepararDatos($request->validated(), $corte));

        return redirect()->route('admin.cortes.index', $lapso)->with('success', 'Corte actualizado correctamente.');
    }

    /** TM1: Abrir un corte planificado (solo si su lapso está abierto). */
    public function abrir(Lapso $lapso, Corte $corte, CierreCorteService $service): RedirectResponse
    {
        try {
            $service->abrir($corte, auth()->user());

            return redirect()
                ->route('admin.cortes.index', $lapso)
                ->with('success', "{$corte->nombre} abierto correctamente. Los docentes ya pueden cargar las notas definitivas del corte.");
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.cortes.index', $lapso)
                ->with('error', $e->getMessage());
        }
    }

    /** TM1: Cerrar un corte abierto y congelar corte_notas dentro de DB::transaction. */
    public function cerrar(Lapso $lapso, Corte $corte, CierreCorteService $service): RedirectResponse
    {
        try {
            $resumen = $service->cerrar($corte, auth()->user());
            $extra = $resumen['siguiente_corte_abierto']
                ? " Se abrió automáticamente {$resumen['siguiente_corte_abierto']}."
                : '';

            return redirect()
                ->route('admin.cortes.index', $lapso)
                ->with(
                    'success',
                    "{$corte->nombre} cerrado correctamente. Se congelaron {$resumen['notas_congeladas']} notas de corte en {$resumen['cargas_con_notas']} cargas.{$extra}"
                );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.cortes.index', $lapso)
                ->with('error', $e->getMessage());
        }
    }

    public function destroy(Lapso $lapso, Corte $corte): RedirectResponse
    {
        if ($lapso->estado !== EstadoLapso::Planificado) {
            return redirect()
                ->route('admin.cortes.index', $lapso)
                ->with('error', "No se puede eliminar {$corte->nombre}: el lapso ya está abierto y sus cortes no se pueden quitar.");
        }

        if ($corte->estado !== EstadoCorte::Planificado) {
            return redirect()
                ->route('admin.cortes.index', $lapso)
                ->with('error', "No se puede eliminar {$corte->nombre}: solo se eliminan cortes en estado Planificado.");
        }

        $corte->delete();

        return redirect()->route('admin.cortes.index', $lapso)->with('success', 'Corte eliminado correctamente.');
    }

    /** La fecha límite es hasta el final del día; abrir y cerrar guardan quién y cuándo. */
    private function prepararDatos(array $datos, ?Corte $corte): array
    {
        $datos['fecha_limite_carga'] = Carbon::parse($datos['fecha_limite_carga'])->endOfDay();
        $estado = EstadoCorte::from($datos['estado']);

        // Abierto o cerrado: alguien lo abrió. Planificado: se borra el registro de apertura.
        if ($estado === EstadoCorte::Planificado) {
            $datos['abierto_por_id'] = null;
            $datos['abierto_at'] = null;
        } else {
            $datos['abierto_por_id'] = $corte?->abierto_por_id ?? auth()->id();
            $datos['abierto_at'] = $corte?->abierto_at ?? now();
        }

        if ($estado === EstadoCorte::Cerrado) {
            $datos['cerrado_por_id'] = $corte?->cerrado_por_id ?? auth()->id();
            $datos['cerrado_at'] = $corte?->cerrado_at ?? now();
        } else {
            $datos['cerrado_por_id'] = null;
            $datos['cerrado_at'] = null;
        }

        return $datos;
    }
}
