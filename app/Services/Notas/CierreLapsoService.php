<?php

namespace App\Services\Notas;

use App\Models\Inscripcion;
use Illuminate\Support\Facades\Schema;
use App\Models\ProcesoCierreLapso;
use Throwable;
use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\Calificacion;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\CorteNota;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Models\NotaLapsoHistorial;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CierreLapsoService
{
    public function __construct(
        private readonly RedondeoNotaService $redondeo,
        private readonly ?CargaNotasService $cargaNotas = null
    ) {}

    /**
     * Valida y crea el registro de proceso en servidor (pendiente) para cerrar el lapso completo
     * en segundo plano sin depender de la sesión del usuario.
     */
    public function iniciarProcesoCierre(Lapso $lapso, User $usuario, ?string $ip): ProcesoCierreLapso
    {
        $lapso->loadMissing(['anioEscolar', 'cortes']);

        $this->asegurarAnioActivo($lapso);
        $this->asegurarLapsoAbiertoYCortesCerrados($lapso);
        $this->asegurarPaso1Finalizado($lapso);
        $this->obtenerConfiguracion($lapso);

        if (ProcesoCierreLapso::hayCierreEnProceso()) {
            throw new DomainException('Ya hay un cierre de lapso en ejecución en el servidor.');
        }

        $cargas = CargaAcademica::where('activa', true)
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id))
            ->get(['id', 'tipo', 'grado_seccion_id']);

        $totalSecciones = $cargas
            ->filter(fn ($c) => $c->tipo !== TipoAsignacionNota::GrupoEstable && $c->grado_seccion_id !== null)
            ->pluck('grado_seccion_id')
            ->unique()
            ->count();
        $tieneGrupos = $cargas->contains(fn ($c) => $c->tipo === TipoAsignacionNota::GrupoEstable);
        $totalTandas = $totalSecciones + ($tieneGrupos ? 1 : 0);

        return ProcesoCierreLapso::create([
            'lapso_id' => $lapso->id,
            'estado' => ProcesoCierreLapso::ESTADO_PENDIENTE,
            'total_tandas' => max(1, $totalTandas),
            'tandas_procesadas' => 0,
            'total_cargas' => $cargas->count(),
            'cargas_procesadas' => 0,
            'total_calificaciones' => 0,
            'total_notas_oficiales' => 0,
            'porcentaje' => 0,
            'mensaje_actual' => 'Iniciando cierre completo del lapso en el servidor...',
            'iniciado_por_id' => $usuario->id,
            'ip_address' => $ip,
        ]);
    }

    /**
     * Ejecuta el cierre completo del lapso bloque por bloque (todas las secciones y grupos del año),
     * detecta docentes sin cargar notas para alerta, rellena vacíos con 0 y actualiza el progreso en BD.
     */
    public function ejecutarProcesoCierre(ProcesoCierreLapso $proceso): ProcesoCierreLapso
    {
        set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $proceso->update([
            'estado' => ProcesoCierreLapso::ESTADO_EN_PROCESO,
            'iniciado_at' => now(),
            'mensaje_actual' => 'Verificando docentes con notas pendientes...',
            'porcentaje' => 5,
        ]);

        $procesoId = $proceso->id;
        register_shutdown_function(static function () use ($procesoId): void {
            $err = error_get_last();
            if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                ProcesoCierreLapso::where('id', $procesoId)
                    ->whereIn('estado', [ProcesoCierreLapso::ESTADO_PENDIENTE, ProcesoCierreLapso::ESTADO_EN_PROCESO])
                    ->update([
                        'estado' => ProcesoCierreLapso::ESTADO_FALLIDO,
                        'mensaje_actual' => 'El proceso terminó por un error fatal en el servidor.',
                        'error_detalle' => $err['message'] . ' en ' . basename($err['file']) . ':' . $err['line'],
                        'finalizado_at' => now(),
                    ]);
            }
        });

        try {
            $lapso = Lapso::with(['anioEscolar', 'cortes'])->findOrFail($proceso->lapso_id);
            $usuario = User::find($proceso->iniciado_por_id) ?? User::firstOrFail();

            $this->asegurarAnioActivo($lapso);
            $this->asegurarLapsoAbiertoYCortesCerrados($lapso);
            $this->asegurarPaso1Finalizado($lapso);

            $config = $this->obtenerConfiguracion($lapso);
            $cantidadCortes = $lapso->cortes->count();

            $todasCargas = CargaAcademica::with([
                'docente.persona.prefijoTelefono',
                'areaFormacion',
                'grupoEstable',
                'gradoSeccion.grado',
                'gradoSeccion.seccion',
            ])
                ->where('activa', true)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id))
                ->orderBy('grado_seccion_id')
                ->orderBy('id')
                ->get();

            // 1. Detectar docentes que no cargaron notas completas antes de rellenar vacíos con 0
            $docentesPendientes = $this->detectarDocentesPendientes($lapso, $todasCargas);

            // 2. Rellenar con 0 cualquier celda numérica vacía que quedara en los cortes del lapso
            $this->rellenarCeldasVaciasConCero($lapso, $todasCargas, $usuario);

            // 3. Agrupar por sección (1er Año A -> 5to Año) + Grupos Estables para reportar avance real
            $bloques = [];
            foreach (
                $todasCargas
                    ->filter(fn ($c) => $c->tipo !== TipoAsignacionNota::GrupoEstable && $c->grado_seccion_id !== null)
                    ->groupBy('grado_seccion_id') as $grupoCargas
            ) {
                $gs = $grupoCargas->first()->gradoSeccion;
                $etiqueta = trim(($gs?->grado?->nombre_grado ?? '') . ' ' . ($gs?->seccion?->nombre ?? '')) ?: 'Sección';
                $bloques[] = ['etiqueta' => $etiqueta, 'cargas' => $grupoCargas];
            }

            $cargasGrupos = $todasCargas->filter(fn ($c) => $c->tipo === TipoAsignacionNota::GrupoEstable);
            if ($cargasGrupos->isNotEmpty()) {
                $bloques[] = ['etiqueta' => 'Grupos Estables', 'cargas' => $cargasGrupos];
            }

            $totalBloques = max(1, count($bloques));
            $proceso->update([
                'total_tandas' => $totalBloques,
                'total_cargas' => $todasCargas->count(),
                'docentes_pendientes_json' => $docentesPendientes,
                'porcentaje' => 10,
                'mensaje_actual' => "Procesando 0 de {$totalBloques} secciones...",
            ]);

            $cargasProc = 0;
            $califsTot = 0;
            $oficialesTot = 0;

            foreach ($bloques as $idx => $bloque) {
                $num = $idx + 1;
                $proceso->update([
                    'mensaje_actual' => "Procesando {$bloque['etiqueta']} ({$num} de {$totalBloques})...",
                ]);

                $res = DB::transaction(fn () => $this->procesarCargas(
                    $lapso,
                    $bloque['cargas'],
                    $config,
                    $cantidadCortes,
                    $usuario,
                    $proceso->ip_address
                ));

                $cargasProc += $res['cargas_cerradas'];
                $califsTot += $res['calificaciones'];
                $oficialesTot += $res['notas_oficiales'];

                $pct = min(95, round(10 + (($num / $totalBloques) * 85), 2));
                $proceso->update([
                    'tandas_procesadas' => $num,
                    'cargas_procesadas' => $cargasProc,
                    'total_calificaciones' => $califsTot,
                    'total_notas_oficiales' => $oficialesTot,
                    'porcentaje' => $pct,
                    'mensaje_actual' => "Completado {$bloque['etiqueta']} ({$num} de {$totalBloques})",
                ]);
            }

            $lapso->update([
                'estado' => EstadoLapso::Cerrado,
                'cerrado_por_id' => $usuario->id,
                'cerrado_at' => now(),
            ]);

            $proceso->update([
                'estado' => ProcesoCierreLapso::ESTADO_COMPLETADO,
                'tandas_procesadas' => $totalBloques,
                'cargas_procesadas' => $cargasProc,
                'total_calificaciones' => $califsTot,
                'total_notas_oficiales' => $oficialesTot,
                'porcentaje' => 100.00,
                'mensaje_actual' => "Lapso {$lapso->numero} cerrado oficialmente en su totalidad.",
                'finalizado_at' => now(),
            ]);
        } catch (Throwable $e) {
            $proceso->update([
                'estado' => ProcesoCierreLapso::ESTADO_FALLIDO,
                'mensaje_actual' => 'El proceso de cierre falló.',
                'error_detalle' => $e->getMessage(),
                'finalizado_at' => now(),
            ]);
        }

        return $proceso->fresh();
    }

    /** Compatibilidad directa: crea y ejecuta el cierre completo de inmediato. */
    public function cerrarLapso(Lapso $lapso, User $usuario, ?string $ip): array
    {
        $proceso = $this->iniciarProcesoCierre($lapso, $usuario, $ip);
        $resultado = $this->ejecutarProcesoCierre($proceso);

        if ($resultado->estado === ProcesoCierreLapso::ESTADO_FALLIDO) {
            throw new DomainException($resultado->error_detalle ?: 'No se pudo completar el cierre del lapso.');
        }

        return [
            'cargas_cerradas' => (int) $resultado->cargas_procesadas,
            'calificaciones' => (int) $resultado->total_calificaciones,
            'notas_oficiales' => (int) $resultado->total_notas_oficiales,
            'docentes_pendientes' => $resultado->docentes_pendientes_json ?? [],
        ];
    }

   /**
     * Detecta docentes que dejaron cortes/notas sin cargar (sin N+1, apto para cientos de cargas).
     *
     * @return array<int, array<string, mixed>>
     */
    public function detectarDocentesPendientes(Lapso $lapso, Collection $cargas): array
    {
        if ($cargas->isEmpty()) {
            return [];
        }

        $servicioCarga = $this->cargaNotas ?? new CargaNotasService();
        $cargaIds = $cargas->pluck('id')->all();
        $cortes = $lapso->cortes->sortBy('numero')->values();
        $inscripcionesPorSeccion = $this->inscripcionIdsActivosPorSeccion((int) $lapso->anio_escolar_id);

        // Notas reales cargadas por el docente (excluye los 0 automáticos generados al cerrar un corte sin nota)
        $realesPorCargaCorte = CorteNota::whereIn('carga_academica_id', $cargaIds)
            ->where('lapso_id', $lapso->id)
            ->where(function ($q) {
                $q->where('nota_corte', '>', 0)
                    ->orWhereNull('observacion')
                    ->orWhere('observacion', 'not like', 'Sin nota al cerrar corte%');
            })
            ->selectRaw('carga_academica_id, corte_id, COUNT(*) as total')
            ->groupBy('carga_academica_id', 'corte_id')
            ->get()
            ->keyBy(fn ($r) => "{$r->carga_academica_id}_{$r->corte_id}");

        $literalesPorCarga = Calificacion::whereIn('carga_academica_id', $cargaIds)
            ->where('lapso_id', $lapso->id)
            ->whereNotNull('literal')
            ->where('literal', '!=', '')
            ->selectRaw('carga_academica_id, COUNT(*) as total')
            ->groupBy('carga_academica_id')
            ->pluck('total', 'carga_academica_id');

        $pendientes = [];

        foreach ($cargas as $carga) {
            $esGrupo = $carga->tipo === TipoAsignacionNota::GrupoEstable;
            $secId = $carga->gradoSeccion?->seccion_id;
            $elegibles = $esGrupo
                ? $servicioCarga->estudiantesElegibles($carga, $lapso->anio_escolar_id)->count()
                : count($inscripcionesPorSeccion[$secId] ?? []);

            if ($elegibles <= 0) {
                continue;
            }

            $esCualitativa = $servicioCarga->esCargaCualitativa($carga);
            $cortesFaltantes = [];
            $totalFaltantes = 0;

            if ($esCualitativa) {
                $cargadas = (int) ($literalesPorCarga->get($carga->id) ?? 0);
                if ($cargadas < $elegibles) {
                    $faltan = $elegibles - $cargadas;
                    $totalFaltantes = $faltan;
                    $cortesFaltantes[] = "Lapso {$lapso->numero} literal (faltan {$faltan}/{$elegibles})";
                }
            } else {
                foreach ($cortes as $corte) {
                    $st = $realesPorCargaCorte->get("{$carga->id}_{$corte->id}");
                    $cargadas = (int) ($st?->total ?? 0);
                    if ($cargadas < $elegibles) {
                        $faltan = $elegibles - $cargadas;
                        $totalFaltantes += $faltan;
                        $cortesFaltantes[] = "Corte {$corte->numero} (faltan {$faltan}/{$elegibles})";
                    }
                }
            }

            if ($totalFaltantes > 0) {
                $persona = $carga->docente?->persona;
                $prefijo = $persona?->prefijoTelefono?->prefijo ?? '';
                $telefono = trim($prefijo . ' ' . ($persona?->telefono ?? ''));
                $area = $carga->areaFormacion?->nombre_area_formacion
                    ?? ('[Grupo] ' . ($carga->grupoEstable?->nombre_grupo_estable ?? 'Sin nombre'));
                $seccion = $carga->gradoSeccion
                    ? trim(($carga->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion->seccion?->nombre ?? ''))
                    : 'Grupo Estable';

                $pendientes[] = [
                    'carga_id' => $carga->id,
                    'docente_id' => $carga->docente_id,
                    'docente' => preg_replace('/\s+/', ' ', trim($carga->docente?->nombre_completo ?? 'Sin docente asignado')),
                    'cedula' => $persona?->numero_documento ?? '—',
                    'telefono' => $telefono !== '' ? $telefono : 'Sin teléfono',
                    'email' => $persona?->email ?? 'Sin correo',
                    'area' => $area,
                    'seccion' => $seccion,
                    'faltantes' => $totalFaltantes,
                    'cortes_faltantes' => $cortesFaltantes,
                ];
            }
        }

        return $pendientes;
    }

    /** Rellena con 0 cualquier celda numérica vacía en lote (sin N+1). */
    private function rellenarCeldasVaciasConCero(Lapso $lapso, Collection $cargas, User $usuario): void
    {
        $servicioCarga = $this->cargaNotas ?? new CargaNotasService();
        $cortes = $lapso->cortes;
        if ($cortes->isEmpty() || $cargas->isEmpty()) {
            return;
        }

        $ahora = now();
        $inscripcionesPorSeccion = $this->inscripcionIdsActivosPorSeccion((int) $lapso->anio_escolar_id);
        $existentes = CorteNota::where('lapso_id', $lapso->id)
            ->get(['carga_academica_id', 'corte_id', 'inscripcion_id'])
            ->mapWithKeys(fn ($r) => ["{$r->carga_academica_id}_{$r->corte_id}_{$r->inscripcion_id}" => true]);

        $lote = [];
        foreach ($cargas as $carga) {
            if ($servicioCarga->esCargaCualitativa($carga)) {
                continue;
            }
            $secId = $carga->gradoSeccion?->seccion_id;
            $inscIds = $carga->tipo === TipoAsignacionNota::GrupoEstable
                ? $servicioCarga->estudiantesElegibles($carga, $lapso->anio_escolar_id)->pluck('id')->all()
                : ($inscripcionesPorSeccion[$secId] ?? []);

            foreach ($cortes as $corte) {
                foreach ($inscIds as $inscId) {
                    if ($existentes->has("{$carga->id}_{$corte->id}_{$inscId}")) {
                        continue;
                    }
                    $lote[] = [
                        'carga_academica_id' => $carga->id,
                        'corte_id' => $corte->id,
                        'lapso_id' => $lapso->id,
                        'inscripcion_id' => $inscId,
                        'nota_corte' => 0,
                        'nota_art_112' => null,
                        'inasistencias' => null,
                        'observacion' => 'Sin nota al cerrar lapso (0 automático)',
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                        'calculado_at' => $ahora,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ];

                    if (count($lote) >= 500) {
                        CorteNota::insert($lote);
                        $lote = [];
                    }
                }
            }
        }

        if ($lote !== []) {
            CorteNota::insert($lote);
        }
    }

    /** @return array<int, array<int, int>> */
    private function inscripcionIdsActivosPorSeccion(int $anioEscolarId): array
    {
        $query = Inscripcion::where('anio_escolar_id', $anioEscolarId)
            ->whereIn('status', ['Activo', '1', 1]);

        if (Schema::hasColumn('inscripcions', 'fecha_retiro')) {
            $query->whereNull('fecha_retiro');
        }

        $mapa = [];
        foreach ($query->get(['id', 'seccion_id']) as $row) {
            if ($row->seccion_id) {
                $mapa[(int) $row->seccion_id][] = (int) $row->id;
            }
        }

        return $mapa;
    }

    /**
     * Procesa en bloque (optimizado sin N+1) las cargas recibidas:
     * 1. Calcula `calificacions` a partir de `corte_notas` (o conserva literales).
     * 2. Congela `nota_lapsos` con `nota_definitiva` acumulada y `nota_lapso_historials`.
     * 3. Marca `carga_lapsos` como `cerrada`.
     *
     * @param  Collection<int, CargaAcademica>  $cargas
     * @return array{cargas_cerradas: int, calificaciones: int, notas_oficiales: int}
     */
    private function procesarCargas(
        Lapso $lapso,
        Collection $cargas,
        ConfiguracionEvaluacion $config,
        int $cantidadCortes,
        User $usuario,
        ?string $ip
    ): array {
        $ahora = now();
        $cargaIds = $cargas->pluck('id')->all();
        $areaIds = $cargas->pluck('area_formacion_id')->filter()->unique()->values()->all();

        // Precargar clases impartidas de cada carga en este lapso (1 sola consulta)
        $clasesPorCarga = CargaLapso::whereIn('carga_academica_id', $cargaIds)
            ->where('lapso_id', $lapso->id)
            ->pluck('clases_impartidas', 'carga_academica_id');

        // Precargar todas las corte_notas de esta tanda en 1 sola consulta
        $corteNotasPorCarga = CorteNota::whereIn('carga_academica_id', $cargaIds)
            ->where('lapso_id', $lapso->id)
            ->get()
            ->groupBy('carga_academica_id');

        // Precargar notas de lapsos anteriores del mismo año escolar en 1 sola consulta
        $notasPreviasMapa = collect();
        if ($areaIds !== [] && $lapso->numero > 1) {
            $notasPreviasMapa = NotaLapso::whereIn('area_formacion_id', $areaIds)
                ->whereHas('lapso', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id)
                    ->where('numero', '<', $lapso->numero))
                ->get(['inscripcion_id', 'area_formacion_id', 'nota_lapso'])
                ->groupBy(fn ($nl) => $nl->inscripcion_id . '_' . $nl->area_formacion_id);
        }

        // Precargar nota_lapsos ya existentes de este lapso en 1 sola consulta
        $notasActualesMapa = $areaIds !== []
            ? NotaLapso::where('lapso_id', $lapso->id)
                ->whereIn('area_formacion_id', $areaIds)
                ->get()
                ->keyBy(fn ($nl) => $nl->inscripcion_id . '_' . $nl->area_formacion_id)
            : collect();

        $servicioCarga = $this->cargaNotas ?? new CargaNotasService();
        $totalCalificaciones = 0;
        $totalNotasOficiales = 0;

        foreach ($cargas as $carga) {
            $esCualitativa = $servicioCarga->esCargaCualitativa($carga);
            $clasesImpartidas = $clasesPorCarga->get($carga->id);
            $clasesImpartidas = $clasesImpartidas ? (int) $clasesImpartidas : null;

            if (! $esCualitativa) {
                $notasPorEstudiante = ($corteNotasPorCarga->get($carga->id) ?? collect())->groupBy('inscripcion_id');

                foreach ($notasPorEstudiante as $inscripcionId => $corteNotas) {
                    $sumaCortes = (float) $corteNotas->sum(fn (CorteNota $cn) => $cn->notaEfectiva());
                    $notaCalculada = round($sumaCortes / $cantidadCortes, 2);
                    $notaEntera = $this->redondeo->redondear(
                        $notaCalculada,
                        $config->regla_redondeo,
                        (int) $config->nota_minima,
                        (int) $config->nota_maxima
                    );

                    // Sumar inasistencias de todos los cortes del lapso y calcular % Ina. (null si tuvo 0)
                    $totalInasistencias = (int) $corteNotas->sum('inasistencias');
                    $porcentajeIna = CargaNotasService::calcularPorcentajeInasistencias($totalInasistencias, $clasesImpartidas);

                    Calificacion::updateOrCreate(
                        [
                            'carga_academica_id' => $carga->id,
                            'lapso_id' => $lapso->id,
                            'inscripcion_id' => $inscripcionId,
                        ],
                        [
                            'nota_calculada' => $notaCalculada,
                            'nota' => $notaEntera,
                            'inasistencias' => $totalInasistencias,
                            'porcentaje_inasistencias' => $porcentajeIna,
                            'cargado_por_id' => $usuario->id,
                            'cargado_at' => $ahora,
                        ]
                    );

                    $totalCalificaciones++;
                }
            } else {
                $califsCual = Calificacion::where('carga_academica_id', $carga->id)
                    ->where('lapso_id', $lapso->id)
                    ->get();

                if ($clasesImpartidas !== null) {
                    foreach ($califsCual as $cal) {
                        $cal->update([
                            'porcentaje_inasistencias' => CargaNotasService::calcularPorcentajeInasistencias(
                                (int) $cal->inasistencias,
                                $clasesImpartidas
                            ),
                        ]);
                    }
                }

                $totalCalificaciones += $califsCual->count();
            }

            // Copiar y congelar en nota_lapsos (solo cargas de área de formación)
            if ($carga->area_formacion_id !== null) {
                $calificaciones = Calificacion::where('carga_academica_id', $carga->id)
                    ->where('lapso_id', $lapso->id)
                    ->whereNotNull('nota')
                    ->get();

                foreach ($calificaciones as $calificacion) {
                    $clave = $calificacion->inscripcion_id . '_' . $carga->area_formacion_id;
                    $notaLapsoValor = (int) $calificacion->nota;

                    $previas = $notasPreviasMapa->get($clave) ?? collect();
                    $sumaLapsos = (int) $previas->sum('nota_lapso') + $notaLapsoValor;
                    $lapsosCursados = $previas->count() + 1;

                    $notaDefinitiva = $this->redondeo->redondear(
                        $sumaLapsos / $lapsosCursados,
                        $config->regla_redondeo,
                        (int) $config->nota_minima,
                        (int) $config->nota_maxima
                    );

                    $maxIna = $config->porcentajeMaxInasistencias();
                    $porcIna = $calificacion->porcentaje_inasistencias !== null
                        ? (float) $calificacion->porcentaje_inasistencias
                        : 0.0;
                    $aplazadoPorIna = $maxIna > 0 && $porcIna >= $maxIna;

                    $aprobada = $aplazadoPorIna
                        ? false
                        : ($notaDefinitiva >= (int) $config->nota_aprobatoria);

                    $obsOficial = $calificacion->observacion;
                    if ($aplazadoPorIna) {
                        $maxTxt = rtrim(rtrim(number_format($maxIna, 2, '.', ''), '0'), '.');
                        $notaIna = "Aplazado por superar el {$maxTxt}% de inasistencias (" . number_format($porcIna, 1) . '%)';
                        $obsOficial = $obsOficial ? "{$obsOficial} · {$notaIna}" : $notaIna;
                    }

                    $existente = $notasActualesMapa->get($clave);
                    $notaAnterior = $existente?->nota_lapso;

                    $notaOficial = NotaLapso::updateOrCreate(
                        [
                            'inscripcion_id' => $calificacion->inscripcion_id,
                            'area_formacion_id' => $carga->area_formacion_id,
                            'lapso_id' => $lapso->id,
                        ],
                        [
                            'calificacion_id' => $calificacion->id,
                            'inasistencias' => (int) $calificacion->inasistencias,
                            'porcentaje_inasistencias' => $calificacion->porcentaje_inasistencias,
                            'nota_lapso' => $notaLapsoValor,
                            'nota_definitiva' => $notaDefinitiva,
                            'aprobada' => $aprobada,
                            'observacion_cualitativa' => $obsOficial,
                            'origen' => OrigenNotaLapso::Docente,
                            'estado' => EstadoNotaLapso::Definitiva,
                            'cargado_por_id' => $usuario->id,
                            'registrada_at' => $ahora,
                        ]
                    );

                    NotaLapsoHistorial::create([
                        'nota_lapso_id' => $notaOficial->id,
                        'nota_anterior' => $notaAnterior,
                        'nota_nueva' => $notaLapsoValor,
                        'origen_nuevo' => OrigenNotaLapso::Docente,
                        'motivo' => 'Cierre oficial de lapso',
                        'user_id' => $usuario->id,
                        'ip_address' => $ip,
                        'created_at' => $ahora,
                    ]);

                    $totalNotasOficiales++;
                }
            }

            // Marcar el estado de la carga en este lapso como Cerrada
            $cargaLapso = CargaLapso::firstOrCreate(
                [
                    'carga_academica_id' => $carga->id,
                    'lapso_id' => $lapso->id,
                ],
                [
                    'estado' => EstadoCarga::Cerrada,
                    'entregada_at' => $ahora,
                    'cerrada_por_id' => $usuario->id,
                    'cerrada_at' => $ahora,
                ]
            );

            $cargaLapso->update([
                'estado' => EstadoCarga::Cerrada,
                'entregada_at' => $cargaLapso->entregada_at ?? $ahora,
                'cerrada_por_id' => $usuario->id,
                'cerrada_at' => $ahora,
            ]);
        }

        return [
            'cargas_cerradas' => $cargas->count(),
            'calificaciones' => $totalCalificaciones,
            'notas_oficiales' => $totalNotasOficiales,
        ];
    }

    private function asegurarAnioActivo(Lapso $lapso): void
    {
        $anio = $lapso->anioEscolar;

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden cerrar tandas ni lapsos en un año escolar de solo lectura.');
        }
    }

    private function asegurarLapsoAbiertoYCortesCerrados(Lapso $lapso): void
    {
        if ($lapso->estado !== EstadoLapso::Abierto) {
            throw new DomainException("Solo se puede operar sobre un lapso en estado Abierto (actual: {$lapso->estado->label()}).");
        }

        if ($lapso->cortes->isEmpty()) {
            throw new DomainException('El lapso no tiene cortes configurados.');
        }

        $noCerrados = $lapso->cortes
            ->filter(fn ($c) => $c->estado !== EstadoCorte::Cerrado)
            ->pluck('nombre')
            ->all();

        if ($noCerrados !== []) {
            throw new DomainException(
                'Todos los cortes del lapso deben estar cerrados antes de esta acción. Faltan: ' . implode(', ', $noCerrados) . '.'
            );
        }
    }

        private function asegurarPaso1Finalizado(Lapso $lapso): void
    {
        $ahoraVe = now('America/Caracas')->format('Y-m-d H:i:s');
        if ($lapso->fecha_limite_carga && $ahoraVe <= $lapso->fecha_limite_carga->format('Y-m-d H:i:s')) {
            throw new DomainException(
                'Paso 1 en curso (carga de notas): el plazo de carga vence el '
                . $lapso->fecha_limite_carga->format('d/m/Y H:i')
                . '. El cierre del lapso se habilita al concluir esa fecha.'
            );
        }
    }

    private function obtenerConfiguracion(Lapso $lapso): ConfiguracionEvaluacion
    {
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->first();

        if (! $config) {
            throw new DomainException('El año escolar no tiene configuración de evaluación registrada.');
        }

        return $config;
    }
}
