<?php

namespace App\Services\Notas;

use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\Corte;
use App\Models\Evaluacion;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PlanificacionEvaluacionService
{
    public function crear(array $datos, User $usuario): Evaluacion
    {
        $corte = Corte::with('lapso.anioEscolar')->findOrFail($datos['corte_id']);
        $carga = CargaAcademica::with('calendarioAcademico')->findOrFail($datos['carga_academica_id']);

        $this->validarContextoEditable($carga, $corte, $usuario);

        return DB::transaction(function () use ($datos, $usuario, $carga, $corte): Evaluacion {
            $evaluacion = Evaluacion::create([
                'carga_academica_id' => $carga->id,
                'corte_id' => $corte->id,
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'fecha_evaluacion' => $datos['fecha_evaluacion'],
                'ponderacion' => round((float) $datos['ponderacion'], 2),
                'activa' => true,
                'creado_por_id' => $usuario->id,
            ]);

            CargaLapso::firstOrCreate(
                [
                    'carga_academica_id' => $carga->id,
                    'lapso_id' => $corte->lapso_id,
                ],
                [
                    'estado' => EstadoCarga::Planificacion,
                ]
            );

            return $evaluacion;
        });
    }

    public function actualizar(Evaluacion $evaluacion, array $datos, User $usuario): Evaluacion
    {
        $evaluacion->loadMissing(['corte.lapso.anioEscolar', 'cargaAcademica.calendarioAcademico']);
        $this->validarContextoEditable($evaluacion->cargaAcademica, $evaluacion->corte, $usuario);

        return DB::transaction(function () use ($evaluacion, $datos): Evaluacion {
            $evaluacion->update([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'fecha_evaluacion' => $datos['fecha_evaluacion'],
                'ponderacion' => round((float) $datos['ponderacion'], 2),
            ]);

            return $evaluacion->fresh();
        });
    }

    public function eliminar(Evaluacion $evaluacion, User $usuario): void
    {
        $evaluacion->loadMissing(['corte.lapso.anioEscolar', 'cargaAcademica.calendarioAcademico']);
        $this->validarContextoEditable($evaluacion->cargaAcademica, $evaluacion->corte, $usuario);

        if ($evaluacion->calificaciones()->exists()) {
            throw new DomainException(
                "No se puede eliminar \"{$evaluacion->nombre}\" porque ya tiene calificaciones cargadas."
            );
        }

        if ($evaluacion->alertaRendimiento()->exists()) {
            throw new DomainException(
                "No se puede eliminar \"{$evaluacion->nombre}\" porque tiene una alerta de rendimiento asociada."
            );
        }

        DB::transaction(function () use ($evaluacion): void {
            $evaluacion->delete();
        });
    }

    /**
     * Regla TM2: al confirmar la planificación de una carga en un corte,
     * las ponderaciones de sus evaluaciones activas deben sumar exactamente 20.
     */
    public function confirmarPlan(CargaAcademica $carga, Corte $corte, User $usuario): CargaLapso
    {
        $corte->loadMissing('lapso.anioEscolar');
        $carga->loadMissing('calendarioAcademico');

        $this->validarContextoEditable($carga, $corte, $usuario);

        return DB::transaction(function () use ($carga, $corte): CargaLapso {
            $evaluaciones = Evaluacion::where('carga_academica_id', $carga->id)
                ->where('corte_id', $corte->id)
                ->where('activa', true)
                ->get();

            if ($evaluaciones->isEmpty()) {
                throw new DomainException('Debes registrar al menos una evaluación antes de confirmar la planificación.');
            }

            $suma = round((float) $evaluaciones->sum('ponderacion'), 2);
            if (abs($suma - 20.0) > 0.001) {
                throw new DomainException(
                    "Las ponderaciones deben sumar exactamente 20 puntos para confirmar la planificación (actual: {$suma} pts)."
                );
            }

            $cargaLapso = CargaLapso::firstOrCreate(
                [
                    'carga_academica_id' => $carga->id,
                    'lapso_id' => $corte->lapso_id,
                ],
                [
                    'estado' => EstadoCarga::EnCarga,
                ]
            );

            if ($cargaLapso->estado === EstadoCarga::Planificacion) {
                $cargaLapso->update(['estado' => EstadoCarga::EnCarga]);
            }

            return $cargaLapso->fresh();
        });
    }

    private function validarContextoEditable(CargaAcademica $carga, Corte $corte, User $usuario): void
    {
        $anio = $corte->lapso?->anioEscolar;
        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se puede planificar evaluaciones en un año escolar de solo lectura.');
        }

        if (! $carga->activa) {
            throw new DomainException('La carga académica seleccionada no está activa.');
        }

        if ((int) $carga->calendarioAcademico?->anio_escolar_id !== (int) $corte->lapso?->anio_escolar_id) {
            throw new DomainException('La carga académica no pertenece al mismo año escolar del corte.');
        }

        if ($corte->lapso->estado !== EstadoLapso::Abierto || $corte->estado !== EstadoCorte::Abierto) {
            throw new DomainException('Solo se permite planificar evaluaciones cuando el lapso y el corte están abiertos.');
        }

        if ($usuario->esSoloDocente()) {
            $docenteId = $usuario->docente?->id;
            if (! $docenteId || (int) $carga->docente_id !== (int) $docenteId) {
                throw new DomainException('Solo puedes gestionar evaluaciones de tus propias cargas académicas.');
            }
        }
    }
}
