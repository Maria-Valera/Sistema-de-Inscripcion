<?php

namespace App\Services\Notas;

use App\Enums\TipoAsignacionNota;
use App\Models\Calificacion;
use App\Models\CargaAcademica;
use App\Models\Exoneracion;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\User;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Support\Facades\DB;

class ExoneracionService
{
    /**
     * Registra una solicitud de exoneración (un lapso por estudiante, ya sea completo o de un área).
     */
    public function solicitar(array $datos, User $solicitante): Exoneracion
    {
        if (! AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permiten exoneraciones.');
        }

        $inscripcion = Inscripcion::findOrFail((int) $datos['inscripcion_id']);
        $lapso = Lapso::findOrFail((int) $datos['lapso_id']);

        if ((int) $inscripcion->anio_escolar_id !== (int) $lapso->anio_escolar_id) {
            throw new DomainException('La inscripción y el lapso deben pertenecer al mismo año escolar.');
        }

        $anioId = AnioEscolarSeleccionado::id();
        if ($anioId && (int) $lapso->anio_escolar_id !== $anioId) {
            throw new DomainException('El lapso seleccionado no pertenece al año escolar en curso.');
        }

        if ($inscripcion->fecha_retiro !== null) {
            throw new DomainException('No se puede exonerar a un estudiante retirado.');
        }

        if (Exoneracion::where('inscripcion_id', $inscripcion->id)
            ->where('lapso_id', $lapso->id)
            ->exists()) {
            throw new DomainException('Este estudiante ya posee una solicitud de exoneración registrada para ese lapso.');
        }

        $areaId = ! empty($datos['area_formacion_id']) ? (int) $datos['area_formacion_id'] : null;

        return Exoneracion::create([
            'anio_escolar_id' => $lapso->anio_escolar_id,
            'inscripcion_id' => $inscripcion->id,
            'lapso_id' => $lapso->id,
            'area_formacion_id' => $areaId,
            'motivo' => trim((string) $datos['motivo']),
            'documento_soporte' => ! empty($datos['documento_soporte']) ? trim((string) $datos['documento_soporte']) : null,
            'estado' => Exoneracion::ESTADO_SOLICITADA,
            'solicitado_por_id' => $solicitante->id,
            'solicitado_at' => now(),
        ]);
    }

    /**
     * Valida o rechaza una exoneración.
     * RF-10: Si exonera el lapso completo (sin área), quien valida debe ser distinto de quien la solicitó.
     */
    public function validar(
        Exoneracion $exoneracion,
        User $validador,
        string $decision,
        ?string $observacion = null
    ): Exoneracion {
        if (! AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permite validar exoneraciones.');
        }

        if ($exoneracion->estado !== Exoneracion::ESTADO_SOLICITADA) {
            throw new DomainException('Solo se pueden validar exoneraciones en estado solicitada.');
        }

        if (! in_array($decision, [Exoneracion::ESTADO_VALIDADA, Exoneracion::ESTADO_RECHAZADA], true)) {
            throw new DomainException('La decisión de validación debe ser validada o rechazada.');
        }

        if (
            $decision === Exoneracion::ESTADO_VALIDADA
            && $exoneracion->esLapsoCompleto()
            && (int) $validador->id === (int) $exoneracion->solicitado_por_id
        ) {
            throw new DomainException(
                'La exoneración de lapso completo requiere doble validación de una segunda persona distinta al solicitante (RF-10).'
            );
        }

        $exoneracion->update([
            'estado' => $decision,
            'validado_por_id' => $validador->id,
            'validado_at' => now(),
            'observacion_validacion' => $observacion ? trim($observacion) : null,
        ]);

        return $exoneracion->fresh();
    }

    /**
     * Aplica una exoneración validada marcando las calificaciones del estudiante en ese lapso con exoneracion_id.
     *
     * @return array{exoneracion: Exoneracion, calificaciones_marcadas: int}
     */
    public function aplicar(Exoneracion $exoneracion, User $aplicador): array
    {
        if (! AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permite aplicar exoneraciones.');
        }

        if ($exoneracion->estado !== Exoneracion::ESTADO_VALIDADA) {
            throw new DomainException('La exoneración debe estar validada antes de aplicarse.');
        }

        if (
            $exoneracion->esLapsoCompleto()
            && ($exoneracion->validado_por_id === null || (int) $exoneracion->validado_por_id === (int) $exoneracion->solicitado_por_id)
        ) {
            throw new DomainException('No cumple la doble validación requerida para lapso completo (RF-10).');
        }

        return DB::transaction(function () use ($exoneracion, $aplicador): array {
            $exoneracion->loadMissing('inscripcion');
            $inscripcion = $exoneracion->inscripcion;
            $ahora = now();

            $cargasQuery = CargaAcademica::where('activa', true)
                ->where('tipo', TipoAsignacionNota::Area->value)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $exoneracion->anio_escolar_id))
                ->whereHas('gradoSeccion', fn ($q) => $q->where('seccion_id', $inscripcion->seccion_id));

            if ($exoneracion->area_formacion_id !== null) {
                $cargasQuery->where('area_formacion_id', $exoneracion->area_formacion_id);
            }

            $cargas = $cargasQuery->get();
            $marcadas = 0;

            foreach ($cargas as $carga) {
                $calif = Calificacion::firstOrNew([
                    'carga_academica_id' => $carga->id,
                    'lapso_id' => $exoneracion->lapso_id,
                    'inscripcion_id' => $exoneracion->inscripcion_id,
                ]);

                $calif->exoneracion_id = $exoneracion->id;
                if (! $calif->observacion) {
                    $calif->observacion = 'Exonerado (EX): ' . $exoneracion->motivo;
                }
                if (! $calif->cargado_por_id) {
                    $calif->cargado_por_id = $aplicador->id;
                    $calif->cargado_at = $ahora;
                }
                $calif->save();
                $marcadas++;
            }

            // También marcar cualquier calificación ya cargada para este lapso que coincida con el alcance
            $queryExistentes = Calificacion::where('inscripcion_id', $exoneracion->inscripcion_id)
                ->where('lapso_id', $exoneracion->lapso_id)
                ->when(
                    $exoneracion->area_formacion_id !== null,
                    fn ($q) => $q->whereHas('cargaAcademica', fn ($c) => $c->where('area_formacion_id', $exoneracion->area_formacion_id))
                );

            $existentesSinMarcar = (clone $queryExistentes)->whereNull('exoneracion_id')->count();
            $queryExistentes->update(['exoneracion_id' => $exoneracion->id]);
            $marcadas += $existentesSinMarcar;

            $exoneracion->update([
                'estado' => Exoneracion::ESTADO_APLICADA,
                'aplicado_por_id' => $aplicador->id,
                'aplicado_at' => $ahora,
            ]);

            return [
                'exoneracion' => $exoneracion->fresh(),
                'calificaciones_marcadas' => $marcadas,
            ];
        });
    }
}
