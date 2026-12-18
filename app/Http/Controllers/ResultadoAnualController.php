<?php

namespace App\Http\Controllers;

use App\Http\Requests\AreaQuedadaMomentoRequest;
use App\Http\Requests\ResultadoAnualProcesarRequest;
use App\Models\CargaAcademica;
use App\Models\Inscripcion;
use App\Models\PromocionAnual;
use App\Models\ProsecucionArea;
use App\Models\Seccion;
use App\Services\Notas\ResultadoAnualService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResultadoAnualController extends Controller
{
    public function index(Request $request): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $anioId = $anio?->id;
        $user = auth()->user();
        $esDocente = $user->esSoloDocente();
        $docenteId = $user->docente?->id ?? -1;

        $secciones = $anioId
            ? Seccion::with('grado')
                ->whereHas('grado')
                ->whereIn('id', Inscripcion::where('anio_escolar_id', $anioId)
                    ->whereIn('status', ['Activo', '1', 1])
                    ->distinct()
                    ->pluck('seccion_id'))
                ->when($esDocente, fn ($q) => $q->whereHas('gradoSecciones.cargasAcademicas', fn ($c) => $c
                    ->where('docente_id', $docenteId)
                    ->where('activa', true)))
                ->orderBy('grado_id')
                ->orderBy('nombre')
                ->get()
            : collect();

        $seccionSeleccionada = $secciones->firstWhere('id', (int) $request->query('seccion_id'))
            ?? $secciones->first();

        $promociones = ($anioId && $seccionSeleccionada)
            ? PromocionAnual::with(['inscripcion.alumno.persona', 'grado', 'seccion'])
                ->where('anio_escolar_id', $anioId)
                ->where('seccion_id', $seccionSeleccionada->id)
                ->get()
            : collect();

        $prosecucionAreas = ($anioId && $seccionSeleccionada)
            ? ProsecucionArea::with([
                'inscripcionProsecucion.inscripcion.alumno.persona',
                'inscripcion.alumno.persona',
                'gradoAreaFormacion.area_formacion',
                'gradoAreaFormacion.grado',
                'cargaAcademica',
            ])
                ->whereHas('inscripcionProsecucion.inscripcion', fn ($q) => $q
                    ->where('anio_escolar_id', $anioId)
                    ->where('seccion_id', $seccionSeleccionada->id))
                ->orderByDesc('id')
                ->get()
            : collect();

        $resumenPorInscripcion = $prosecucionAreas->groupBy(function (ProsecucionArea $pa) {
            return (int) ($pa->inscripcion_id ?? $pa->inscripcionProsecucion?->inscripcion_id);
        });

        foreach ($promociones as $prom) {
            $areasEst = $resumenPorInscripcion->get((int) $prom->inscripcion_id);
            if ($areasEst && $areasEst->isNotEmpty()) {
                $aprobadas = $areasEst->filter(fn (ProsecucionArea $a) => in_array($a->condicion, [ProsecucionArea::CONDICION_APROBADA, ProsecucionArea::CONDICION_EXONERADA], true)
                    || ($a->condicion === null && $a->status === 'aprobada'))->count();
                $quedadas = $areasEst->filter(fn (ProsecucionArea $a) => in_array($a->condicion, [ProsecucionArea::CONDICION_QUEDADA, ProsecucionArea::CONDICION_REPROBADA], true)
                    || ($a->condicion === null && in_array($a->status, ['pendiente', 'reprobada'], true)))->count();
                $tieneReprobada = $areasEst->contains(fn (ProsecucionArea $a) => $a->condicion === ProsecucionArea::CONDICION_REPROBADA || $a->status === 'reprobada');

                $prom->areas_aprobadas = $aprobadas;
                $prom->areas_reprobadas = $quedadas;
                $prom->estatus = ($tieneReprobada || $quedadas > 2)
                    ? PromocionAnual::ESTATUS_REPROBADO
                    : ($quedadas > 0 ? PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE : PromocionAnual::ESTATUS_PROMOVIDO);
            }
        }

        $cargasAnio = $anioId
            ? CargaAcademica::with(['areaFormacion', 'gradoSeccion.grado', 'gradoSeccion.seccion'])
                ->where('activa', true)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anioId))
                ->get()
            : collect();

        return view('admin.maestros.jose.resultado_anual.index', compact(
            'anio',
            'secciones',
            'seccionSeleccionada',
            'promociones',
            'prosecucionAreas',
            'cargasAnio'
        ));
    }

    public function procesar(ResultadoAnualProcesarRequest $request, ResultadoAnualService $service): RedirectResponse
    {
        $anio = AnioEscolarSeleccionado::modelo();
        if (! $anio) {
            return back()->with('error', 'No hay un año escolar seleccionado.');
        }

        $seccion = Seccion::findOrFail((int) $request->validated()['seccion_id']);

        try {
            $res = $service->procesarResultadoSeccion($anio, $seccion, auth()->user());

            return redirect()
                ->route('admin.resultado-anual.index', ['seccion_id' => $seccion->id])
                ->with(
                    'success',
                    "Resultado anual procesado ({$res['procesados']} estudiante(s): {$res['promovidos']} promovido(s), {$res['promovidos_pendiente']} con áreas quedadas, {$res['reprobados']} reprobado(s))."
                );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function registrarMomento(AreaQuedadaMomentoRequest $request, ResultadoAnualService $service): RedirectResponse
    {
        $datos = $request->validated();
        $pa = ProsecucionArea::findOrFail((int) $datos['prosecucion_area_id']);

        try {
            $res = $service->registrarMomentoAreaQuedada(
                $pa,
                $datos['momento'],
                (int) $datos['nota_resultado'],
                ! empty($datos['carga_academica_id']) ? (int) $datos['carga_academica_id'] : null,
                auth()->user()
            );

            $msg = $res['aprobada']
                ? 'Momento registrado: área quedada aprobada.'
                : ($res['pierde_anio']
                    ? 'Se agotaron los 4 momentos (hasta junio) sin aprobar: el estudiante pierde el año.'
                    : 'Momento registrado. El estudiante continúa al siguiente momento.');

            return back()->with('success', $msg);
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('_modal', 'modalMomentoArea' . $pa->id)
                ->with('error', $e->getMessage());
        }
    }
}
