<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcesarPromocionRequest;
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

// Gestión y procesamiento automático por tanda (Año y Sección) de la Promoción Anual.
class PromocionAnualController extends Controller
{
    public function index(Request $request): View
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
            ? PromocionAnual::with(['inscripcion.alumno.persona', 'grado', 'gradoDestino', 'seccion', 'procesadoPor'])
                ->where('anio_escolar_id', $anio->id)
                ->where('seccion_id', $seccionSeleccionada->id)
                ->get()
                ->sortBy(function (PromocionAnual $p) {
                    $per = $p->inscripcion?->alumno?->persona;

                    return mb_strtolower(($per?->primer_apellido ?? '') . ' ' . ($per?->primer_nombre ?? ''));
                })
                ->values()
            : collect();

        $kpis = [
            'total' => $promociones->count(),
            'promovidos' => $promociones->where('estatus', PromocionAnual::ESTATUS_PROMOVIDO)->count(),
            'en_reparacion' => $promociones->where('estatus', PromocionAnual::ESTATUS_EN_REPARACION)->count(),
            'promovidos_pendiente' => $promociones->where('estatus', PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE)->count(),
            'reprobados' => $promociones->where('estatus', PromocionAnual::ESTATUS_REPROBADO)->count(),
        ];

        return view('admin.notas.promocion.index', compact(
            'anio',
            'config',
            'secciones',
            'seccionSeleccionada',
            'promociones',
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
}
