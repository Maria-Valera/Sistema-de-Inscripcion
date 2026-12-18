<?php

namespace App\Http\Controllers;

use App\Models\AlertaRendimiento;
use App\Models\ConfiguracionEvaluacion;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\View\View;

// TM5. Alertas de rendimiento (estrictamente solo consulta).
class AlertaRendimientoController extends Controller
{
    public function index(SincronizacionCronogramaService $sync): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $sync->sincronizar($anio, auth()->user());
        $config = $anio ? ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first() : null;

        $alertas = $anio
            ? AlertaRendimiento::with([
                'lapso',
                'corte',
                'inscripcion.alumno.persona',
                'cargaAcademica.docente.persona',
                'cargaAcademica.areaFormacion',
                'cargaAcademica.gradoSeccion.grado',
                'cargaAcademica.gradoSeccion.seccion',
                'cargaAcademica.grupoEstable',
            ])
                ->whereHas('lapso', fn ($q) => $q->where('anio_escolar_id', $anio->id))
                ->orderByDesc('fecha_alerta')
                ->orderBy('tipo')
                ->get()
            : collect();

        $totalSeccion = $alertas->where('tipo', AlertaRendimiento::TIPO_SECCION_CORTE)->count();
        $totalIndividuales = $alertas->where('tipo', AlertaRendimiento::TIPO_ESTUDIANTE_CORTES)->count();

        return view('admin.notas.alertas.index', compact(
            'anio',
            'config',
            'alertas',
            'totalSeccion',
            'totalIndividuales'
        ));
    }
}
