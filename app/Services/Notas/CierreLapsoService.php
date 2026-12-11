<?php

namespace App\Services\Notas;

use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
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
use Illuminate\Support\Facades\DB;

class CierreLapsoService
{
    public function __construct(
        private readonly RedondeoNotaService $redondeo,
        private readonly ?CargaNotasService $cargaNotas = null
    ) {}

    /**
     * Permite al docente (o admin) entregar una carga del lapso:
     * calcula sus registros en `calificacions` y marca `carga_lapsos` como `entregada`.
     *
     * @return array{calificaciones_calculadas: int, carga_lapso: CargaLapso}
     */
    public function entregarCarga(CargaAcademica $carga, Lapso $lapso, User $usuario): array
    {
        $lapso->loadMissing(['anioEscolar', 'cortes']);
        $carga->loadMissing('calendarioAcademico');

        $this->asegurarAnioActivo($lapso);
        $this->asegurarLapsoAbiertoYCortesCerrados($lapso);

        if ((int) $carga->calendarioAcademico?->anio_escolar_id !== (int) $lapso->anio_escolar_id) {
            throw new DomainException('La carga académica no pertenece al mismo año escolar del lapso.');
        }

        if ($usuario->esSoloDocente() && (int) $carga->docente_id !== (int) ($usuario->docente?->id ?? -1)) {
            throw new DomainException('Solo puedes entregar tus propias cargas académicas.');
        }

        $config = $this->obtenerConfiguracion($lapso);
        $cantidadCortes = $lapso->cortes->count();

        return DB::transaction(function () use ($carga, $lapso, $usuario, $config, $cantidadCortes): array {
            $calculadas = $this->calcularCalificacionesDeCarga($carga, $lapso, $config, $cantidadCortes, $usuario);

            $cargaLapso = CargaLapso::updateOrCreate(
                [
                    'carga_academica_id' => $carga->id,
                    'lapso_id' => $lapso->id,
                ],
                [
                    'estado' => EstadoCarga::Entregada,
                    'entregada_at' => now(),
                ]
            );

            return [
                'calificaciones_calculadas' => $calculadas,
                'carga_lapso' => $cargaLapso,
            ];
        });
    }

    /**
     * Cierra oficialmente un lapso dentro de DB::transaction:
     * 1. Calcula/actualiza `calificacions` para todas las cargas activas del lapso.
     * 2. Calcula `nota_definitiva` acumulada y `aprobada`, congela en `nota_lapsos` (estado = definitiva, origen = docente)
     *    e inserta rastro en `nota_lapso_historials`.
     * 3. Marca todas las `carga_lapsos` como `cerrada` y el `lapso` como `cerrado`.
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
            $ahora = now();

            $cargas = CargaAcademica::where('activa', true)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id))
                ->get();

            $totalCalificaciones = 0;
            $totalNotasOficiales = 0;

            foreach ($cargas as $carga) {
                $totalCalificaciones += $this->calcularCalificacionesDeCarga($carga, $lapso, $config, $cantidadCortes, $usuario);

                // Copiar y congelar en nota_lapsos (solo cargas de área de formación)
                if ($carga->area_formacion_id !== null) {
                    $calificaciones = Calificacion::where('carga_academica_id', $carga->id)
                        ->where('lapso_id', $lapso->id)
                        ->whereNotNull('nota')
                        ->get();

                    foreach ($calificaciones as $calificacion) {
                        $notaLapsoValor = (int) $calificacion->nota;

                        // Buscar notas de lapsos anteriores ya registradas del mismo estudiante, área y año escolar
                        $notasPrevias = NotaLapso::where('inscripcion_id', $calificacion->inscripcion_id)
                            ->where('area_formacion_id', $carga->area_formacion_id)
                            ->where('lapso_id', '!=', $lapso->id)
                            ->whereHas('lapso', fn ($q) => $q->where('anio_escolar_id', $lapso->anio_escolar_id)
                                ->where('numero', '<', $lapso->numero))
                            ->pluck('nota_lapso');

                        $sumaLapsos = $notasPrevias->sum() + $notaLapsoValor;
                        $lapsosCursados = $notasPrevias->count() + 1;

                        $notaDefinitiva = $this->redondeo->redondear(
                            $sumaLapsos / $lapsosCursados,
                            $config->regla_redondeo,
                            (int) $config->nota_minima,
                            (int) $config->nota_maxima
                        );

                        $aprobada = $notaDefinitiva >= (int) $config->nota_aprobatoria;

                        $existente = NotaLapso::where('inscripcion_id', $calificacion->inscripcion_id)
                            ->where('area_formacion_id', $carga->area_formacion_id)
                            ->where('lapso_id', $lapso->id)
                            ->first();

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
                                'nota_lapso' => $notaLapsoValor,
                                'nota_definitiva' => $notaDefinitiva,
                                'aprobada' => $aprobada,
                                'observacion_cualitativa' => $calificacion->observacion,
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

                // Cerrar el semáforo carga_lapsos de esta carga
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

            // Cerrar oficialmente el lapso
            $lapso->update([
                'estado' => EstadoLapso::Cerrado,
                'cerrado_por_id' => $usuario->id,
                'cerrado_at' => $ahora,
            ]);

            return [
                'cargas_cerradas' => $cargas->count(),
                'calificaciones' => $totalCalificaciones,
                'notas_oficiales' => $totalNotasOficiales,
            ];
        });
    }

    /**
     * Calcula y guarda `calificacions` a partir de `corte_notas`:
     * nota_calculada = suma(nota_corte) / cantidadCortes; nota = redondeo(nota_calculada).
     * Si la carga es cualitativa (grupo estable o área literal), conserva sus `calificacions` ya cargadas por lapso.
     */
    private function calcularCalificacionesDeCarga(
        CargaAcademica $carga,
        Lapso $lapso,
        ConfiguracionEvaluacion $config,
        int $cantidadCortes,
        User $usuario
    ): int {
        $servicioCarga = $this->cargaNotas ?? new CargaNotasService();
        if ($servicioCarga->esCargaCualitativa($carga)) {
            return Calificacion::where('carga_academica_id', $carga->id)
                ->where('lapso_id', $lapso->id)
                ->count();
        }

        $notasPorEstudiante = CorteNota::where('carga_academica_id', $carga->id)
            ->where('lapso_id', $lapso->id)
            ->get()
            ->groupBy('inscripcion_id');

        $contador = 0;
        $ahora = now();

        foreach ($notasPorEstudiante as $inscripcionId => $corteNotas) {
            $sumaCortes = (float) $corteNotas->sum('nota_corte');
            $notaCalculada = round($sumaCortes / $cantidadCortes, 2);
            $notaEntera = $this->redondeo->redondear(
                $notaCalculada,
                $config->regla_redondeo,
                (int) $config->nota_minima,
                (int) $config->nota_maxima
            );

            Calificacion::updateOrCreate(
                [
                    'carga_academica_id' => $carga->id,
                    'lapso_id' => $lapso->id,
                    'inscripcion_id' => $inscripcionId,
                ],
                [
                    'nota_calculada' => $notaCalculada,
                    'nota' => $notaEntera,
                    'cargado_por_id' => $usuario->id,
                    'cargado_at' => $ahora,
                ]
            );

            $contador++;
        }

        return $contador;
    }

    private function asegurarAnioActivo(Lapso $lapso): void
    {
        $anio = $lapso->anioEscolar;

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden entregar cargas ni cerrar lapsos en un año escolar de solo lectura.');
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
