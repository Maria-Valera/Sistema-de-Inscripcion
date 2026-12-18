<?php

namespace App\Services\Academico;

use App\Models\CargaAcademica;
use App\Models\ConversionRegla;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\Pensum;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PensumMallaService
{
    public const MOMENTO_NUEVO_ANIO = 'nuevo_anio';
    public const MOMENTO_MITAD_ANIO = 'mitad_anio';

    /**
     * Activa un pensum asegurando que solo exista un pensum activo a la vez.
     * Distingue cambio al inicio de un nuevo año escolar vs. cambio a mitad de año,
     * protegiendo las cargas académicas e inscripciones generadas y exigiendo reglas de conversión.
     */
    public function activarPensum(Pensum $pensum, string $momentoCambio = self::MOMENTO_NUEVO_ANIO): array
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('No se permiten cambios de pensum en un año escolar de solo lectura.');
        }

        if (!in_array($momentoCambio, [self::MOMENTO_NUEVO_ANIO, self::MOMENTO_MITAD_ANIO], true)) {
            throw new DomainException('El momento de cambio de pensum debe ser "nuevo_anio" o "mitad_anio".');
        }

        $pensumAnterior = Pensum::where('id', '!=', $pensum->id)
            ->where('status', true)
            ->first();

        $anioId = AnioEscolarSeleccionado::id();
        $inscripcionesActivas = $anioId
            ? Inscripcion::where('anio_escolar_id', $anioId)->where('status', 'Activo')->count()
            : 0;
        $cargasActivas = $anioId
            ? CargaAcademica::where('activa', true)
                ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anioId))
                ->count()
            : 0;

        $reglasConversion = 0;

        if ($momentoCambio === self::MOMENTO_MITAD_ANIO) {
            if (!$pensum->mallas()->where('status', true)->exists()) {
                throw new DomainException('No se puede cambiar a mitad de año a un pensum sin asignaturas activas en su malla curricular.');
            }

            if ($pensumAnterior && ($inscripcionesActivas > 0 || $cargasActivas > 0)) {
                $reglasConversion = ConversionRegla::entrePlanes($pensumAnterior->id, $pensum->id)
                    ->where('status', true)
                    ->count();

                if ($reglasConversion === 0) {
                    throw new DomainException(
                        "Para cambiar de pensum ({$pensumAnterior->codigo} -> {$pensum->codigo}) a mitad de año con matrícula o cargas activas, debes registrar primero las reglas de conversión."
                    );
                }
            }
        }

        $pensumActualizado = DB::transaction(function () use ($pensum) {
            Pensum::where('id', '!=', $pensum->id)
                ->where('status', true)
                ->update(['status' => false]);

            $pensum->update([
                'status'   => true,
                'anio_fin' => null,
            ]);

            return $pensum->fresh();
        });

        return [
            'pensum_activo'            => $pensumActualizado,
            'pensum_anterior'          => $pensumAnterior,
            'momento'                  => $momentoCambio,
            'inscripciones_protegidas' => $inscripcionesActivas,
            'cargas_protegidas'        => $cargasActivas,
            'reglas_conversion'        => $reglasConversion,
        ];
    }

    /**
     * Valida que exista un único pensum activo y una única malla activa aplicable
     * para el grado al momento de inscribir o promover estudiantes.
     *
     * @return array{pensum: Pensum, malla: Collection<int, GradoAreaFormacion>}
     */
    public function validarMallaUnicaActivaAlInscribir(int $gradoId): array
    {
        $pensumsActivos = Pensum::where('status', true)->get();

        if ($pensumsActivos->isEmpty()) {
            throw new DomainException('No hay ningún Plan de Estudio (Pensum) activo configurado para realizar la inscripción.');
        }

        if ($pensumsActivos->count() > 1) {
            throw new DomainException('Existe más de un Plan de Estudio (Pensum) activo. Debe quedar exactamente un pensum activo.');
        }

        /** @var Pensum $pensumActivo */
        $pensumActivo = $pensumsActivos->first();

        $mallaGrado = GradoAreaFormacion::with('area_formacion')
            ->where('pensum_id', $pensumActivo->id)
            ->where('grado_id', $gradoId)
            ->where('status', true)
            ->orderBy('orden', 'asc')
            ->get();

        if ($mallaGrado->isEmpty()) {
            throw new DomainException(
                "El plan de estudio activo ({$pensumActivo->codigo}) no tiene asignaturas activas en la malla curricular para el grado seleccionado."
            );
        }

        return [
            'pensum' => $pensumActivo,
            'malla'  => $mallaGrado,
        ];
    }

    /**
     * Crea o actualiza una asignatura de la malla validando año activo y ventana de 5 días hábiles.
     */
    public function guardarAreaEnMalla(array $data, ?GradoAreaFormacion $registro = null): GradoAreaFormacion
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permite modificar la malla.');
        }

        return DB::transaction(function () use ($data, $registro) {
            if ($registro) {
                if (!$registro->puedeEditarse()) {
                    throw new DomainException('El plazo de 5 días hábiles para editar esta asignatura de la malla ha vencido.');
                }

                $pensumDestino = Pensum::find($data['pensum_id']);
                if ($pensumDestino && !$pensumDestino->puedeEditarse()) {
                    throw new DomainException('El plazo de 5 días hábiles para modificar la malla del pensum seleccionado ha vencido.');
                }

                $registro->update($data);

                return $registro->fresh();
            }

            $pensum = Pensum::find($data['pensum_id']);
            if ($pensum && !$pensum->puedeEditarse()) {
                throw new DomainException('El plazo de 5 días hábiles para modificar la malla de este pensum ha vencido.');
            }

            return GradoAreaFormacion::create($data);
        });
    }
}
