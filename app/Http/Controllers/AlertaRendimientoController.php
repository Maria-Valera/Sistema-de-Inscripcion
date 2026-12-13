<?php

namespace App\Http\Controllers;

use App\Http\Requests\AtenderAlertaRequest;
use App\Models\AlertaRendimiento;
use App\Models\ConfiguracionEvaluacion;
use App\Services\Notas\AlertaRendimientoService;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// TM5. Alertas de rendimiento por carga académica y corte (RF-09).
class AlertaRendimientoController extends Controller
{
    public function index(SincronizacionCronogramaService $sync): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $sync->sincronizar($anio, auth()->user());
        $config = $anio ? ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first() : null;

        $alertas = $anio
            ? AlertaRendimiento::with([
                'corte.lapso',
                'cargaAcademica.docente.persona',
                'cargaAcademica.areaFormacion',
                'cargaAcademica.gradoSeccion.grado',
                'cargaAcademica.gradoSeccion.seccion',
                'cargaAcademica.grupoEstable',
                'atendidaPor',
            ])
                ->whereHas('corte.lapso', fn ($q) => $q->where('anio_escolar_id', $anio->id))
                ->orderBy('atendida')
                ->orderByDesc('fecha_alerta')
                ->get()
            : collect();

        $pendientes = $alertas->where('atendida', false)->count();
        $atendidas = $alertas->where('atendida', true)->count();

        return view('admin.notas.alertas.index', compact('anio', 'config', 'alertas', 'pendientes', 'atendidas'));
    }

    public function atender(
        AtenderAlertaRequest $request,
        AlertaRendimiento $alertaRendimiento,
        AlertaRendimientoService $service
    ): RedirectResponse {
        try {
            $service->marcarAtendida($alertaRendimiento, auth()->user());

            return redirect()
                ->route('admin.alertas_rendimiento.index')
                ->with('success', 'Alerta de rendimiento marcada como atendida.');
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.alertas_rendimiento.index')
                ->with('error', $e->getMessage());
        }
    }
}
