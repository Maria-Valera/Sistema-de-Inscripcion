<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Http\Requests\CerrarLapsoRequest;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Services\Notas\CierreLapsoService;
use App\Services\Notas\PromedioEstudianteService;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// TM4. Cierre de lapso por tanda (Año y Sección + Grupos Estables), notas oficiales y promedios para boletín.
class CierreLapsoController extends Controller
{
    public function index(
        Request $request,
        Lapso $lapso,
        PromedioEstudianteService $promediosService,
        SincronizacionCronogramaService $sync
    ): View {
        $anioSeleccionado = AnioEscolarSeleccionado::id();
        if ($anioSeleccionado && (int) $lapso->anio_escolar_id !== $anioSeleccionado) {
            abort(404, 'El lapso no corresponde al año escolar seleccionado.');
        }

        $lapso->load('anioEscolar');
        $sync->sincronizar($lapso->anioEscolar, auth()->user());
        $lapso->refresh()->load(['anioEscolar', 'cortes', 'cerradoPor']);

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->first();
        $user = auth()->user();

        $todasLasCargas = CargaAcademica::with([
            'docente.persona',
            'areaFormacion',
            'gradoSeccion.grado',
            'gradoSeccion.seccion',
            'grupoEstable',
        ])
            ->where('activa', true)
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id))
            ->when($user->esSoloDocente(), fn ($q) => $q->where('docente_id', $user->docente?->id ?? -1))
            ->orderBy('id')
            ->get();

        $cargaLapsos = CargaLapso::with('cerradaPor')
            ->where('lapso_id', $lapso->id)
            ->get()
            ->keyBy('carga_academica_id');

        // Construir las tandas ordenadas estrictamente por Año (1er Año -> 5to Año) y Sección (A, B, ...) + Grupos Estables
        $tandas = collect();

        $porSeccion = $todasLasCargas
            ->filter(fn (CargaAcademica $c) => $c->tipo !== TipoAsignacionNota::GrupoEstable && $c->gradoSeccion !== null)
            ->groupBy('grado_seccion_id');

        foreach ($porSeccion as $gsId => $grupoCargas) {
            $gs = $grupoCargas->first()->gradoSeccion;
            $numGrado = (int) preg_replace('/\D+/', '', (string) ($gs->grado?->numero_grado ?? '99'));
            $nomSeccion = (string) ($gs->seccion?->nombre ?? '');
            $cerradas = $grupoCargas->filter(fn ($c) => $cargaLapsos->get($c->id)?->estado === EstadoCarga::Cerrada)->count();

            $tandas->push([
                'clave' => 'gs_' . $gsId,
                'tipo' => 'seccion',
                'grado_seccion_id' => (int) $gsId,
                'seccion_id' => (int) $gs->seccion_id,
                'etiqueta' => trim(($gs->grado?->nombre_grado ?? '') . ' ' . $nomSeccion),
                'orden' => sprintf('%02d_%s', $numGrado, mb_strtolower($nomSeccion)),
                'total_cargas' => $grupoCargas->count(),
                'cerradas' => $cerradas,
                'completa' => $cerradas >= $grupoCargas->count(),
            ]);
        }

        $tandas = $tandas->sortBy('orden')->values();

        $cargasGrupos = $todasLasCargas->filter(fn (CargaAcademica $c) => $c->tipo === TipoAsignacionNota::GrupoEstable);
        if ($cargasGrupos->isNotEmpty()) {
            $cerradasG = $cargasGrupos->filter(fn ($c) => $cargaLapsos->get($c->id)?->estado === EstadoCarga::Cerrada)->count();
            $tandas->push([
                'clave' => 'grupos',
                'tipo' => 'grupos',
                'grado_seccion_id' => null,
                'seccion_id' => null,
                'etiqueta' => 'Grupos Estables / de Interés',
                'orden' => '99_grupos',
                'total_cargas' => $cargasGrupos->count(),
                'cerradas' => $cerradasG,
                'completa' => $cerradasG >= $cargasGrupos->count(),
            ]);
        }

        // Seleccionar tanda pedida o la primera tanda pendiente en orden (1er Año A -> 1er Año B -> ...)
        $tandaParam = $request->query('tanda');
        $tandaActual = $tandas->firstWhere('clave', $tandaParam)
            ?? $tandas->first(fn ($t) => ! $t['completa'])
            ?? $tandas->first();

        // Filtrar cargas, notas oficiales y promedios a la tanda seleccionada para evitar cuellos de botella
        $cargas = match ($tandaActual['tipo'] ?? null) {
            'seccion' => $todasLasCargas->where('grado_seccion_id', $tandaActual['grado_seccion_id'])->values(),
            'grupos' => $cargasGrupos->values(),
            default => $todasLasCargas,
        };

        $seccionIdActiva = $tandaActual['seccion_id'] ?? null;

        $cortesCerrados = $lapso->cortes->isNotEmpty()
            && $lapso->cortes->every(fn ($c) => $c->estado === EstadoCorte::Cerrado);

        $puedeCerrarLapso = $config !== null
            && $lapso->estado === EstadoLapso::Abierto
            && $cortesCerrados
            && AnioEscolarSeleccionado::esActual();

        $notasOficiales = NotaLapso::with([
            'inscripcion.alumno.persona',
            'inscripcion.grado',
            'inscripcion.seccion',
            'areaFormacion',
            'calificacion',
        ])
            ->where('lapso_id', $lapso->id)
            ->when($seccionIdActiva !== null, fn ($q) => $q->whereHas('inscripcion', fn ($iq) => $iq->where('seccion_id', $seccionIdActiva)))
            ->orderBy('inscripcion_id')
            ->orderBy('area_formacion_id')
            ->get();

        $promedios = $promediosService->resumenPorLapso($lapso, $seccionIdActiva);
        $promedioSeccion = $seccionIdActiva !== null
            ? $promediosService->promedioSeccion($lapso, $seccionIdActiva, $promedios)
            : null;
        $promediosPorArea = $seccionIdActiva !== null
            ? $promediosService->promediosSeccionPorArea($lapso, $seccionIdActiva)
            : collect();

        $tandasCompletas = $tandas->where('completa', true)->count();

        return view('admin.notas.cierre_lapso.index', compact(
            'lapso',
            'config',
            'tandas',
            'tandaActual',
            'tandasCompletas',
            'cargas',
            'cargaLapsos',
            'cortesCerrados',
            'puedeCerrarLapso',
            'notasOficiales',
            'promedios',
            'promedioSeccion',
            'promediosPorArea'
        ));
    }

    public function cerrarTanda(
        CerrarLapsoRequest $request,
        Lapso $lapso,
        CierreLapsoService $service
    ): RedirectResponse {
        $clave = (string) $request->input('tanda', '');
        $soloGrupos = $clave === 'grupos';
        $gradoSeccionId = str_starts_with($clave, 'gs_') ? (int) substr($clave, 3) : null;

        if (! $soloGrupos && ! $gradoSeccionId) {
            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with('error', 'Debes seleccionar una tanda válida (Año y Sección o Grupos Estables).');
        }

        try {
            $resumen = $service->cerrarTanda($lapso, $gradoSeccionId, $soloGrupos, auth()->user(), $request->ip());

            $extra = $resumen['lapso_cerrado']
                ? " Todas las tandas del año quedaron cerradas: Lapso {$lapso->numero} pasó automáticamente a Cerrado."
                : ' Continúa con la siguiente sección en orden.';

            return redirect()
                ->route('admin.cierre_lapso.index', ['lapso' => $lapso->id, 'tanda' => $clave])
                ->with(
                    'success',
                    "Tanda procesada correctamente en Lapso {$lapso->numero}. Cargas cerradas: {$resumen['cargas_cerradas']}, calificaciones: {$resumen['calificaciones']}, notas oficiales congeladas: {$resumen['notas_oficiales']}.{$extra}"
                );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.cierre_lapso.index', ['lapso' => $lapso->id, 'tanda' => $clave])
                ->with('error', $e->getMessage());
        }
    }

    public function cerrar(
        CerrarLapsoRequest $request,
        Lapso $lapso,
        CierreLapsoService $service
    ): RedirectResponse {
        try {
            $resumen = $service->cerrarLapso($lapso, auth()->user(), $request->ip());

            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with(
                    'success',
                    "Lapso {$lapso->numero} ({$lapso->nombre}) cerrado oficialmente. Cargas cerradas: {$resumen['cargas_cerradas']}, calificaciones: {$resumen['calificaciones']}, notas oficiales congeladas: {$resumen['notas_oficiales']}."
                );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with('error', $e->getMessage());
        }
    }
}
