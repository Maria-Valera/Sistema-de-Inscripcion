<?php

namespace App\Services\Notas;

use App\Enums\AccionHistorial;
use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\CalificacionEvaluacion;
use App\Models\CalificacionHistorial;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Evaluacion;
use App\Models\Inscripcion;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CargaNotasService
{
    public function __construct(
        private readonly ?AlertaRendimientoService $alertaService = null
    ) {}

    /**
     * Retorna las inscripciones activas elegibles para calificar en esta evaluación:
     * - Si la carga es tipo 'area': inscritos activos de esa sección en ese año escolar (excluyendo retirados).
     * - Si la carga es tipo 'grupo_estable': miembros activos del grupo (tabla asignacion_nota_miembros de TS1).
     */
    public function estudiantesElegibles(Evaluacion $evaluacion): Collection
    {
        $evaluacion->loadMissing(['cargaAcademica.gradoSeccion', 'corte.lapso']);
        $carga = $evaluacion->cargaAcademica;
        $anioId = $evaluacion->corte->lapso->anio_escolar_id;

        $query = Inscripcion::with('alumno.persona')
            ->where('anio_escolar_id', $anioId)
            ->whereIn('status', ['Activo', '1', 1]);

        // Compatibilidad automática con TS3 (fecha_retiro) cuando Stephania la integre
        if (Schema::hasColumn('inscripcions', 'fecha_retiro')) {
            $query->whereNull('fecha_retiro');
        }

        if ($carga->tipo === TipoAsignacionNota::GrupoEstable) {
            if (! Schema::hasTable('asignacion_nota_miembros')) {
                return collect();
            }

            $inscripcionIds = DB::table('asignacion_nota_miembros')
                ->where('carga_academica_id', $carga->id)
                ->whereNull('fecha_retiro')
                ->pluck('inscripcion_id');

            $query->whereIn('id', $inscripcionIds);
        } else {
            $seccionId = $carga->gradoSeccion?->seccion_id;
            if (! $seccionId) {
                return collect();
            }
            $query->where('seccion_id', $seccionId);
        }

        $inscripciones = $query->get();

        // Ordenar por numero_lista (si existe de TS3) o alfabéticamente por apellido y nombre
        return $inscripciones->sortBy(function (Inscripcion $insc) {
            $numLista = $insc->numero_lista ?? 99999;
            $apellido = mb_strtolower($insc->alumno?->persona?->primer_apellido ?? '');
            $nombre = mb_strtolower($insc->alumno?->persona?->primer_nombre ?? '');

            return sprintf('%05d_%s_%s', (int) $numLista, $apellido, $nombre);
        })->values();
    }

    /**
     * Guarda una nota individual o la planilla completa de una sección dentro de DB::transaction,
     * insertando siempre el rastro en calificacion_historials por cada alta o cambio.
     *
     * @param  array<int, array{inscripcion_id: int, nota: float|int|string, observacion?: ?string, motivo?: ?string}>  $items
     * @return array{creadas: int, modificadas: int, sin_cambios: int}
     */
    public function guardarNotas(Evaluacion $evaluacion, array $items, User $usuario, ?string $ip): array
    {
        $evaluacion->loadMissing(['corte.lapso.anioEscolar', 'cargaAcademica.gradoSeccion']);

        $this->validarContextoEditable($evaluacion, $usuario);

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $evaluacion->corte->lapso->anio_escolar_id)->first();
        $notaMin = (float) ($config?->nota_minima ?? 1);
        $notaMax = (float) ($config?->nota_maxima ?? 20);

        $elegiblesIds = $this->estudiantesElegibles($evaluacion)->pluck('id')->flip();

        return DB::transaction(function () use ($evaluacion, $items, $usuario, $ip, $notaMin, $notaMax, $elegiblesIds): array {
            $creadas = 0;
            $modificadas = 0;
            $sinCambios = 0;
            $ahora = now();

            foreach ($items as $item) {
                $inscripcionId = (int) $item['inscripcion_id'];

                if (! $elegiblesIds->has($inscripcionId)) {
                    throw new DomainException("La inscripción #{$inscripcionId} no es un estudiante activo elegible para esta evaluación.");
                }

                $notaNueva = round((float) $item['nota'], 2);
                if ($notaNueva < $notaMin || $notaNueva > $notaMax) {
                    throw new DomainException("Las notas deben estar entre {$notaMin} y {$notaMax}.");
                }

                $observacion = isset($item['observacion']) && trim((string) $item['observacion']) !== ''
                    ? trim((string) $item['observacion'])
                    : null;

                $existente = CalificacionEvaluacion::where('evaluacion_id', $evaluacion->id)
                    ->where('inscripcion_id', $inscripcionId)
                    ->first();

                if ($existente) {
                    $notaAnterior = round((float) $existente->nota, 2);

                    if (abs($notaAnterior - $notaNueva) < 0.001 && $existente->observacion === $observacion) {
                        $sinCambios++;
                        continue;
                    }

                    $existente->update([
                        'nota' => $notaNueva,
                        'observacion' => $observacion,
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                    ]);

                    CalificacionHistorial::create([
                        'calificacion_evaluacion_id' => $existente->id,
                        'accion' => AccionHistorial::Modificacion,
                        'nota_anterior' => $notaAnterior,
                        'nota_nueva' => $notaNueva,
                        'motivo' => $item['motivo'] ?? 'Actualización de nota en corte abierto',
                        'user_id' => $usuario->id,
                        'ip_address' => $ip,
                        'created_at' => $ahora,
                    ]);

                    $modificadas++;
                } else {
                    $nueva = CalificacionEvaluacion::create([
                        'evaluacion_id' => $evaluacion->id,
                        'inscripcion_id' => $inscripcionId,
                        'nota' => $notaNueva,
                        'observacion' => $observacion,
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                    ]);

                    CalificacionHistorial::create([
                        'calificacion_evaluacion_id' => $nueva->id,
                        'accion' => AccionHistorial::Creacion,
                        'nota_anterior' => null,
                        'nota_nueva' => $notaNueva,
                        'motivo' => $item['motivo'] ?? 'Carga inicial de nota',
                        'user_id' => $usuario->id,
                        'ip_address' => $ip,
                        'created_at' => $ahora,
                    ]);

                    $creadas++;
                }
            }

            // Actualizar semáforo de carga_lapsos a en_carga si estaba en planificacion
            $cargaLapso = CargaLapso::firstOrCreate(
                [
                    'carga_academica_id' => $evaluacion->carga_academica_id,
                    'lapso_id' => $evaluacion->corte->lapso_id,
                ],
                [
                    'estado' => EstadoCarga::EnCarga,
                ]
            );

            if ($cargaLapso->estado === EstadoCarga::Planificacion) {
                $cargaLapso->update(['estado' => EstadoCarga::EnCarga]);
            }

            // TM5: evaluar umbral de reprobados de la evaluación dentro de la misma transacción
            $alerta = ($this->alertaService ?? new AlertaRendimientoService())->evaluar($evaluacion);

            return [
                'creadas' => $creadas,
                'modificadas' => $modificadas,
                'sin_cambios' => $sinCambios,
                'alerta_generada' => $alerta !== null,
            ];
        });
    }

    /** Verifica permisos de acceso del docente (también usado en GET). */
    public function puedeAcceder(Evaluacion $evaluacion, User $usuario): bool
    {
        if (! $usuario->esSoloDocente()) {
            return true;
        }

        $docenteId = $usuario->docente?->id;

        return $docenteId !== null && (int) $evaluacion->cargaAcademica?->docente_id === (int) $docenteId;
    }

    private function validarContextoEditable(Evaluacion $evaluacion, User $usuario): void
    {
        $anio = $evaluacion->corte?->lapso?->anioEscolar;
        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden cargar notas en un año escolar de solo lectura.');
        }

        if (! $evaluacion->activa) {
            throw new DomainException('Esta evaluación no está activa.');
        }

        if ($evaluacion->corte->lapso->estado !== EstadoLapso::Abierto || $evaluacion->corte->estado !== EstadoCorte::Abierto) {
            throw new DomainException('Solo se pueden cargar o modificar notas mientras el lapso y el corte estén abiertos.');
        }

        if (! $this->puedeAcceder($evaluacion, $usuario)) {
            throw new DomainException('Solo puedes cargar notas en tus propias cargas académicas.');
        }
    }
}
