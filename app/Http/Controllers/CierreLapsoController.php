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
use App\Models\ProcesoCierreLapso;
use App\Services\Notas\CierreLapsoService;
use App\Services\Notas\PromedioEstudianteService;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// TM4. Cierre completo de lapso en el servidor (segundo plano), notas oficiales y promedios.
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

        // Filtro de consulta por Año y Sección (solo visualización, el cierre siempre es completo)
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

        $tandaParam = $request->query('tanda');
        $tandaActual = $tandas->firstWhere('clave', $tandaParam) ?? $tandas->first();

        $cargas = match ($tandaActual['tipo'] ?? null) {
            'seccion' => $todasLasCargas->where('grado_seccion_id', $tandaActual['grado_seccion_id'])->values(),
            'grupos' => $cargasGrupos->values(),
            default => $todasLasCargas,
        };

        $seccionIdActiva = $tandaActual['seccion_id'] ?? null;

        $cortesCerrados = $lapso->cortes->isNotEmpty()
            && $lapso->cortes->every(fn ($c) => $c->estado === EstadoCorte::Cerrado);

        // Validación en 2 pasos: Paso 1 es la fecha límite de carga; Paso 2 (cierre) se habilita después
        $ahoraVe = now('America/Caracas')->format('Y-m-d H:i:s');
        $paso1Finalizado = ! $lapso->fecha_limite_carga
            || $ahoraVe > $lapso->fecha_limite_carga->format('Y-m-d H:i:s');

        $procesoActual = ProcesoCierreLapso::with('iniciadoPor')
            ->where('lapso_id', $lapso->id)
            ->latest('id')
            ->first();

        $hayCierreEnProceso = ProcesoCierreLapso::hayCierreEnProceso();
        $docentesPendientesCierre = $procesoActual?->docentes_pendientes_json ?? [];

        $puedeCerrarLapso = $config !== null
            && $lapso->estado === EstadoLapso::Abierto
            && $cortesCerrados
            && $paso1Finalizado
            && ! $hayCierreEnProceso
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
            'paso1Finalizado',
            'procesoActual',
            'hayCierreEnProceso',
            'docentesPendientesCierre',
            'puedeCerrarLapso',
            'notasOficiales',
            'promedios',
            'promedioSeccion',
            'promediosPorArea'
        ));
    }

    /**
     * Inicia el cierre completo del lapso en el servidor (en segundo plano, independiente de la sesión).
     */
    public function cerrar(
        CerrarLapsoRequest $request,
        Lapso $lapso,
        CierreLapsoService $service
    ): RedirectResponse {
        try {
            $proceso = $service->iniciarProcesoCierre($lapso, auth()->user(), $request->ip());

            if (app()->runningUnitTests()) {
                $resultado = $service->ejecutarProcesoCierre($proceso);
                if ($resultado->estado === ProcesoCierreLapso::ESTADO_FALLIDO) {
                    return redirect()
                        ->route('admin.cierre_lapso.index', $lapso)
                        ->with('error', $resultado->error_detalle ?: 'No se pudo completar el cierre del lapso.');
                }

                return redirect()
                    ->route('admin.cierre_lapso.index', $lapso)
                    ->with(
                        'success',
                        "Lapso {$lapso->numero} ({$lapso->nombre}) cerrado oficialmente. Cargas cerradas: {$resultado->cargas_procesadas}, calificaciones: {$resultado->total_calificaciones}, notas oficiales congeladas: {$resultado->total_notas_oficiales}."
                    );
            }

            // Lanzar proceso independiente en el servidor para que siga aunque se cierre sesión o navegador
            $this->lanzarProcesoEnSegundoPlano($proceso->id);

            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with(
                    'success',
                    "Cierre completo de {$lapso->nombre} iniciado en el servidor. Puedes cerrar sesión o cambiar de pestaña y el proceso continuará ejecutándose hasta finalizar."
                );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.cierre_lapso.index', $lapso)
                ->with('error', $e->getMessage());
        }
    }

    /** Devuelve en tiempo real el progreso del cierre en el servidor (JSON para la barra de progreso). */
    public function estadoProceso(Lapso $lapso): JsonResponse
    {
        $proceso = ProcesoCierreLapso::where('lapso_id', $lapso->id)->latest('id')->first();

        if (! $proceso) {
            return response()->json([
                'existe' => false,
                'estado' => null,
                'porcentaje' => 0,
            ]);
        }

        $faltanTandas = max(0, (int) $proceso->total_tandas - (int) $proceso->tandas_procesadas);

        return response()->json([
            'existe' => true,
            'id' => $proceso->id,
            'estado' => $proceso->estado,
            'activo' => $proceso->estaActivo(),
            'porcentaje' => (float) $proceso->porcentaje,
            'tandas_procesadas' => (int) $proceso->tandas_procesadas,
            'total_tandas' => (int) $proceso->total_tandas,
            'faltan_tandas' => $faltanTandas,
            'cargas_procesadas' => (int) $proceso->cargas_procesadas,
            'total_cargas' => (int) $proceso->total_cargas,
            'total_notas_oficiales' => (int) $proceso->total_notas_oficiales,
            'mensaje_actual' => $proceso->mensaje_actual,
            'docentes_pendientes_count' => count($proceso->docentes_pendientes_json ?? []),
            'error_detalle' => $proceso->error_detalle,
        ]);
    }

    /** Permite a un administrador liberar un proceso de cierre atascado si se interrumpió el servidor. */
    public function cancelarProceso(Lapso $lapso): RedirectResponse
    {
        $liberados = ProcesoCierreLapso::where('lapso_id', $lapso->id)
            ->whereIn('estado', [ProcesoCierreLapso::ESTADO_PENDIENTE, ProcesoCierreLapso::ESTADO_EN_PROCESO])
            ->update([
                'estado' => ProcesoCierreLapso::ESTADO_FALLIDO,
                'mensaje_actual' => 'Proceso cancelado manualmente por un administrador.',
                'error_detalle' => 'Cancelado manualmente desde la pantalla de cierre.',
                'finalizado_at' => now(),
            ]);

        return redirect()
            ->route('admin.cierre_lapso.index', $lapso)
            ->with(
                'success',
                $liberados > 0
                    ? 'Proceso de cierre liberado. El modo solo consulta ha sido desactivado.'
                    : 'No había procesos activos para liberar.'
            );
    }

    /** Ejecuta `php artisan notas:ejecutar-cierre {id}` desacoplado del proceso web HTTP. */
    private function lanzarProcesoEnSegundoPlano(int $procesoId): void
    {
        $php = $this->resolverBinarioPhpCli();
        $artisan = base_path('artisan');
        $log = storage_path('logs/cierre_lapso.log');

        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = 'cmd /c start /B "" "' . $php . '" "' . $artisan . '" notas:ejecutar-cierre ' . $procesoId . ' >> "' . $log . '" 2>&1';
            $handle = @popen($cmd, 'r');
            if (is_resource($handle)) {
                pclose($handle);
            }
        } else {
            $cmd = escapeshellarg($php) . ' ' . escapeshellarg($artisan) . ' notas:ejecutar-cierre ' . $procesoId . ' >> ' . escapeshellarg($log) . ' 2>&1 &';
            exec($cmd);
        }
    }

    private function resolverBinarioPhpCli(): string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return PHP_BINARY;
        }

        $bin = PHP_BINARY;
        $base = strtolower(basename($bin));
        if ($base === 'php.exe') {
            return $bin;
        }

        // Bajo Apache/Laragon PHP_BINARY puede apuntar a httpd.exe o php-cgi.exe -> buscar php.exe real
        $candidato = dirname($bin) . DIRECTORY_SEPARATOR . 'php.exe';
        if (is_file($candidato)) {
            return $candidato;
        }

        return 'php';
    }
}
