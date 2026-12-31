<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotaMateriaPendienteRequest;
use App\Models\AreaFormacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Grado;
use App\Models\Inscripcion;
use App\Models\NotaMateriaPendiente;
use App\Models\Seccion;
use App\Services\Notas\NotaMateriaPendienteService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Carga de los 4 momentos pedagógicos de estudiantes con materia pendiente.
class NotaMateriaPendienteController extends Controller
{
    public function index(Request $request, NotaMateriaPendienteService $service): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $user = auth()->user();

        $config = $anio ? ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first() : null;
        $notaMin = (int) ($config?->nota_minima ?? 1);
        $notaMax = (int) ($config?->nota_maxima ?? 20);
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $maxMomentos = (int) ($config?->momentos_quedada ?? 4);
        $maxAreasPendientes = (int) ($config?->max_areas_pendientes ?? 2);

        $calendarioMomentos = $service->calendarioMomentos($config, $maxMomentos);
        $hayMomentoHabilitado = collect($calendarioMomentos)->contains(fn ($m) => $m['habilitado']);
        $mesActualNombre = ConfiguracionEvaluacion::nombreMes((int) now('America/Caracas')->month);

        $areasPermitidas = $anio ? $service->areasPermitidasParaUsuario($user, $anio->id) : [];

        $areas = AreaFormacion::where('status', true)
            ->when($areasPermitidas !== null, fn ($q) => $q->whereIn('id', $areasPermitidas === [] ? [-1] : $areasPermitidas))
            ->orderBy('nombre_area_formacion')
            ->get();

        $grados = Grado::where('status', true)
            ->orderBy('numero_grado')
            ->get();

        // Secciones activas de 2do a 5to Año (las únicas que pueden tener materias pendientes de años anteriores)
        $secciones = $anio
            ? Seccion::with('grado')
                ->whereHas('grado')
                ->whereIn('id', Inscripcion::where('anio_escolar_id', $anio->id)
                    ->whereIn('status', ['Activo', '1', 1])
                    ->distinct()
                    ->pluck('seccion_id'))
                ->get()
                ->filter(fn (Seccion $s) => (int) preg_replace('/\D+/', '', (string) ($s->grado?->numero_grado ?? '0')) > 1)
                ->sortBy(fn (Seccion $s) => sprintf('%02d_%s', (int) preg_replace('/\D+/', '', (string) ($s->grado?->numero_grado ?? '99')), mb_strtolower($s->nombre ?? '')))
                ->values()
            : collect();

        // Por defecto muestra todas las secciones y todas las áreas; el usuario puede acotar por tanda cuando lo necesite
        $seccionId = $request->query('seccion_id') ? (int) $request->query('seccion_id') : null;
        $areaId = $request->query('area_id') ? (int) $request->query('area_id') : null;

        $inscripciones = $anio
            ? Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
                ->where('anio_escolar_id', $anio->id)
                ->whereIn('status', ['Activo', '1', 1])
                ->when($seccionId, fn ($q) => $q->where('seccion_id', $seccionId))
                ->get()
                ->filter(fn (Inscripcion $i) => (int) preg_replace('/\D+/', '', (string) ($i->grado?->numero_grado ?? '0')) > 1)
                ->sortBy(function (Inscripcion $i) {
                    $p = $i->alumno?->persona;

                    return mb_strtolower(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                })
                ->values()
            : collect();

        $registros = $anio
            ? NotaMateriaPendiente::with([
                'inscripcion.alumno.persona',
                'inscripcion.grado',
                'inscripcion.seccion',
                'areaFormacion',
                'gradoOrigen',
                'cargadoPor',
            ])
                ->whereHas('inscripcion', function ($q) use ($anio, $seccionId) {
                    $q->where('anio_escolar_id', $anio->id)
                        ->when($seccionId, fn ($sq) => $sq->where('seccion_id', $seccionId));
                })
                ->when($areaId, fn ($q) => $q->where('area_formacion_id', $areaId))
                ->when($areasPermitidas !== null, fn ($q) => $q->whereIn('area_formacion_id', $areasPermitidas === [] ? [-1] : $areasPermitidas))
                ->orderBy('inscripcion_id')
                ->orderBy('area_formacion_id')
                ->orderBy('momento')
                ->get()
            : collect();

        // Agrupar por estudiante + área: muestra las notas tal cual y pinta '*' en los momentos posteriores a la aprobación
        $filas = $registros->groupBy(fn ($r) => $r->inscripcion_id . '_' . $r->area_formacion_id)
            ->map(function ($grupo) use ($maxMomentos, $notaAprobatoria) {
                $primero = $grupo->first();
                $porMomento = $grupo->keyBy('momento');
                $momentoAprobacion = $grupo
                    ->first(fn (NotaMateriaPendiente $r) => (int) $r->nota >= $notaAprobatoria)
                    ?->momento;

                $momentos = [];
                for ($m = 1; $m <= $maxMomentos; $m++) {
                    $momentos[$m] = $porMomento->get($m);
                }

                $estado = $primero->estado;
                if ($momentoAprobacion !== null) {
                    $estado = NotaMateriaPendiente::ESTADO_APROBADA;
                } elseif ($porMomento->has($maxMomentos)) {
                    $estado = NotaMateriaPendiente::ESTADO_REPROBADA;
                }

                return [
                    'inscripcion' => $primero->inscripcion,
                    'area' => $primero->areaFormacion,
                    'grado_origen' => $primero->gradoOrigen,
                    'estado' => $estado,
                    'momento_aprobacion' => $momentoAprobacion,
                    'observacion' => $primero->observacion,
                    'momentos' => $momentos,
                ];
            })
            ->values();

        $mapaPensum = $service->mapaPensumPorGrado();
        $gradoIdPorNumero = $grados->mapWithKeys(function (Grado $g) {
            return [(int) preg_replace('/\D+/', '', (string) $g->numero_grado) => $g->id];
        })->all();

        return view('admin.notas.materia_pendiente.index', compact(
            'anio',
            'notaMin',
            'notaMax',
            'notaAprobatoria',
            'maxMomentos',
            'maxAreasPendientes',
            'calendarioMomentos',
            'hayMomentoHabilitado',
            'mesActualNombre',
            'secciones',
            'seccionId',
            'areaId',
            'areas',
            'grados',
            'inscripciones',
            'filas',
            'mapaPensum',
            'gradoIdPorNumero'
        ));
    }

    public function guardar(NotaMateriaPendienteRequest $request, NotaMateriaPendienteService $service): RedirectResponse
    {
        $datos = $request->validated();
        $inscripcion = Inscripcion::with('alumno.persona')->findOrFail($datos['inscripcion_id']);
        $area = AreaFormacion::find($datos['area_formacion_id']);

        try {
            $resumen = $service->guardarMomentos(
                $inscripcion,
                (int) $datos['area_formacion_id'],
                $datos['momentos'],
                $datos['observacion'] ?? null,
                auth()->user(),
                isset($datos['grado_origen_id']) && $datos['grado_origen_id'] !== '' ? (int) $datos['grado_origen_id'] : null
            );

            $redirect = redirect()
                ->route('admin.materia_pendiente.index')
                ->with('success', "Notas de materia pendiente guardadas ({$resumen['guardados']} momento(s) registrados tal cual para el boletín).");

            $p = $inscripcion->alumno?->persona;
            $nombreEst = trim(($p?->primer_nombre ?? '') . ' ' . ($p?->primer_apellido ?? ''));
            $nombreArea = $area?->nombre_area_formacion ?? 'el área';

            if ($resumen['estado'] === NotaMateriaPendiente::ESTADO_APROBADA) {
                $mAprob = $resumen['momento_aprobacion'];
                $nAprob = $resumen['nota_aprobacion'];
                $notaAsteriscos = $mAprob < 4
                    ? ' Los momentos restantes quedan marcados con asterisco (*) en el boletín.'
                    : '';

                $redirect->with('alerta_mp_tipo', 'success')
                    ->with(
                        'alerta_mp_mensaje',
                        "¡Materia pendiente aprobada! {$nombreEst} aprobó {$nombreArea} en el {$mAprob}° momento con {$nAprob} puntos. La materia queda promovida.{$notaAsteriscos}"
                    );
            } elseif ($resumen['estado'] === NotaMateriaPendiente::ESTADO_REPROBADA) {
                $redirect->with('alerta_mp_tipo', 'danger')
                    ->with(
                        'alerta_mp_mensaje',
                        "Atención: {$nombreEst} agotó las oportunidades de {$nombreArea} sin aprobar. El estudiante pierde el año escolar y debe repetir con todas las materias."
                    );
            }

            return $redirect;
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(NotaMateriaPendiente $notaMateriaPendiente, NotaMateriaPendienteService $service): RedirectResponse
    {
        try {
            $service->eliminarMomento($notaMateriaPendiente, auth()->user());

            return redirect()
                ->route('admin.materia_pendiente.index')
                ->with('success', "Nota del momento {$notaMateriaPendiente->momento} eliminada correctamente.");
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.materia_pendiente.index')
                ->with('error', $e->getMessage());
        }
    }
}
