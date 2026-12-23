<?php

namespace App\Services\Notas;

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
     * Procesa y cierra una tanda específica del lapso:
     * - Si `$soloGruposEstables = true`: cierra las cargas de tipo `grupo_estable`.
     * - Si `$gradoSeccionId !== null`: cierra las cargas de ese Año y Sección (ej. 1er Año A).
     * Si tras cerrar esta tanda ya todas las cargas activas del año quedaron cerradas,
     * cierra automáticamente el lapso completo.
     *
     * @return array{cargas_cerradas: int, calificaciones: int, notas_oficiales: int, lapso_cerrado: bool}
     */
    public function cerrarTanda(
        Lapso $lapso,
        ?int $gradoSeccionId,
        bool $soloGruposEstables,
        User $usuario,
        ?string $ip
    ): array {
        $lapso->loadMissing(['anioEscolar', 'cortes']);

        $this->asegurarAnioActivo($lapso);
        $this->asegurarLapsoAbiertoYCortesCerrados($lapso);

        $config = $this->obtenerConfiguracion($lapso);
        $cantidadCortes = $lapso->cortes->count();

        $cargas = CargaAcademica::with('gradoSeccion.seccion')
            ->where('activa', true)
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id))
            ->when(
                $soloGruposEstables,
                fn ($q) => $q->where('tipo', TipoAsignacionNota::GrupoEstable->value),
                fn ($q) => $q->where('grado_seccion_id', $gradoSeccionId)
            )
            ->orderBy('id')
            ->get();

        if ($cargas->isEmpty()) {
            throw new DomainException('No hay cargas académicas activas en la tanda seleccionada.');
        }

        return DB::transaction(function () use ($lapso, $cargas, $usuario, $ip, $config, $cantidadCortes): array {
            $resumen = $this->procesarCargas($lapso, $cargas, $config, $cantidadCortes, $usuario, $ip);

            // Verificar si todas las cargas activas del año escolar ya quedaron cerradas en este lapso
            $totalActivas = CargaAcademica::where('activa', true)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id))
                ->count();

            $totalCerradas = CargaLapso::where('lapso_id', $lapso->id)
                ->where('estado', EstadoCarga::Cerrada->value)
                ->count();

            $lapsoCerrado = false;
            if ($totalActivas > 0 && $totalCerradas >= $totalActivas) {
                $lapso->update([
                    'estado' => EstadoLapso::Cerrado,
                    'cerrado_por_id' => $usuario->id,
                    'cerrado_at' => now(),
                ]);
                $lapsoCerrado = true;
            }

            return [
                'cargas_cerradas' => $resumen['cargas_cerradas'],
                'calificaciones' => $resumen['calificaciones'],
                'notas_oficiales' => $resumen['notas_oficiales'],
                'lapso_cerrado' => $lapsoCerrado,
            ];
        });
    }

    /**
     * Cierra oficialmente todo el lapso dentro de DB::transaction (procesa cualquier carga pendiente
     * con precarga en lote para evitar cuello de botella y marca el lapso como Cerrado).
     *
     * @return array{cargas_cerradas: int, calificaciones: int, notas_oficiales: int}
     */
    public function cerrarLapso(Lapso $lapso, User $usuario, ?string $ip): array
    {
        $lapso->loadMissing(['anioEscolar', 'cortes']);

        $this->asegurarAnioActivo($lapso);
        $this->asegurarLapsoAbiertoYCortesCerrados($lapso);

        $config = $this->obtenerConfiguracion($lapso);
        $cantidadCortes = $lapso->cortes->count();

        return DB::transaction(function () use ($lapso, $usuario, $ip, $config, $cantidadCortes): array {
            $cargas = CargaAcademica::with('gradoSeccion.seccion')
                ->where('activa', true)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id))
                ->orderBy('grado_seccion_id')
                ->orderBy('id')
                ->get();

            $resumen = $this->procesarCargas($lapso, $cargas, $config, $cantidadCortes, $usuario, $ip);

            $lapso->update([
                'estado' => EstadoLapso::Cerrado,
                'cerrado_por_id' => $usuario->id,
                'cerrado_at' => now(),
            ]);

            return $resumen;
        });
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

    private function obtenerConfiguracion(Lapso $lapso): ConfiguracionEvaluacion
    {
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->first();

        if (! $config) {
            throw new DomainException('El año escolar no tiene configuración de evaluación registrada.');
        }

        return $config;
    }
}
