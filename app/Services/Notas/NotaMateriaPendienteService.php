<?php

namespace App\Services\Notas;

use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Inscripcion;
use App\Models\NotaMateriaPendiente;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotaMateriaPendienteService
{
    /**
     * IDs de áreas de formación que imparte el docente en el año escolar indicado.
     * Si el usuario no es solo docente (Admin/Subdirectora), retorna null (acceso a todas).
     *
     * @return array<int, int>|null
     */
    public function areasPermitidasParaUsuario(User $usuario, int $anioEscolarId): ?array
    {
        if (! $usuario->esSoloDocente()) {
            return null;
        }

        $docenteId = $usuario->docente?->id;
        if (! $docenteId) {
            return [];
        }

        return CargaAcademica::where('docente_id', $docenteId)
            ->where('activa', true)
            ->whereNotNull('area_formacion_id')
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anioEscolarId))
            ->pluck('area_formacion_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Guarda las notas definitivas enteras (1..20) de los momentos (1..4) de un estudiante
     * en un área pendiente. Estas notas NO se suman ni se promedian; quedan tal cual para el boletín.
     *
     * @param  array<int, int|string|null>  $momentos  Mapa [1 => 5, 2 => 7, 3 => 1, 4 => 1]
     * @return array{guardados: int}
     */
    public function guardarMomentos(
        Inscripcion $inscripcion,
        int $areaFormacionId,
        array $momentos,
        ?string $observacion,
        User $usuario
    ): array {
        $inscripcion->loadMissing('anioEscolar');
        $anio = $inscripcion->anioEscolar;

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden cargar notas de materia pendiente en un año escolar de solo lectura.');
        }

        $areasPermitidas = $this->areasPermitidasParaUsuario($usuario, $anio->id);
        if ($areasPermitidas !== null && ! in_array($areaFormacionId, $areasPermitidas, true)) {
            throw new DomainException('Solo puedes cargar notas de materia pendiente en las áreas de formación que impartes.');
        }

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first();
        $notaMin = (int) ($config?->nota_minima ?? 1);
        $notaMax = (int) ($config?->nota_maxima ?? 20);
        $maxMomentos = (int) ($config?->momentos_quedada ?? 4);
        $maxAreasPendientes = (int) ($config?->max_areas_pendientes ?? 2);

        // Validar máximo de áreas pendientes distintas por estudiante en el año escolar (1 o 2)
        $otrasAreas = NotaMateriaPendiente::where('inscripcion_id', $inscripcion->id)
            ->where('area_formacion_id', '!=', $areaFormacionId)
            ->distinct('area_formacion_id')
            ->count('area_formacion_id');

        if ($otrasAreas >= $maxAreasPendientes) {
            throw new DomainException(
                "El estudiante ya alcanzó el máximo permitido de {$maxAreasPendientes} áreas pendientes en este año escolar."
            );
        }

        // Buscar carga académica asociada (opcional, ayuda a trazar al docente del área)
        $cargaId = CargaAcademica::where('area_formacion_id', $areaFormacionId)
            ->where('activa', true)
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anio->id))
            ->when($usuario->esSoloDocente(), fn ($q) => $q->where('docente_id', $usuario->docente?->id ?? -1))
            ->value('id');

        $obsLimpia = $observacion !== null && trim($observacion) !== '' ? trim($observacion) : null;

        return DB::transaction(function () use (
            $inscripcion,
            $areaFormacionId,
            $momentos,
            $obsLimpia,
            $usuario,
            $cargaId,
            $notaMin,
            $notaMax,
            $maxMomentos
        ): array {
            $guardados = 0;
            $ahora = now();

            foreach ($momentos as $numMomento => $valor) {
                $m = (int) $numMomento;
                if ($valor === null || trim((string) $valor) === '') {
                    continue;
                }

                if ($m < 1 || $m > $maxMomentos) {
                    throw new DomainException("El momento #{$m} supera el máximo configurado ({$maxMomentos}).");
                }

                $nota = (int) $valor;
                if ($nota < $notaMin || $nota > $notaMax) {
                    throw new DomainException("La nota del momento {$m} debe estar entre {$notaMin} y {$notaMax}.");
                }

                NotaMateriaPendiente::updateOrCreate(
                    [
                        'inscripcion_id' => $inscripcion->id,
                        'area_formacion_id' => $areaFormacionId,
                        'momento' => $m,
                    ],
                    [
                        'carga_academica_id' => $cargaId,
                        'nota' => $nota,
                        'observacion' => $obsLimpia,
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                    ]
                );

                $guardados++;
            }

            if ($guardados === 0) {
                throw new DomainException('Debes ingresar al menos la nota de un momento.');
            }

            return ['guardados' => $guardados];
        });
    }

    /**
     * Elimina el registro de un momento específico (solo en año escolar activo).
     */
    public function eliminarMomento(NotaMateriaPendiente $registro, User $usuario): void
    {
        $registro->loadMissing('inscripcion.anioEscolar');
        $anio = $registro->inscripcion?->anioEscolar;

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden eliminar notas de materia pendiente en un año escolar de solo lectura.');
        }

        $areasPermitidas = $this->areasPermitidasParaUsuario($usuario, $anio->id);
        if ($areasPermitidas !== null && ! in_array((int) $registro->area_formacion_id, $areasPermitidas, true)) {
            throw new DomainException('Solo puedes gestionar materias pendientes de tus propias áreas de formación.');
        }

        $registro->delete();
    }

    /**
     * Estructura lista para el boletín: por cada área pendiente del estudiante devuelve
     * exactamente los 4 momentos tal cual [1 => nota|null, 2 => ..., 3 => ..., 4 => ...], sin promediar.
     */
    public function boletinPorInscripcion(Inscripcion $inscripcion, int $maxMomentos = 4): Collection
    {
        $registros = NotaMateriaPendiente::with('areaFormacion')
            ->where('inscripcion_id', $inscripcion->id)
            ->orderBy('area_formacion_id')
            ->orderBy('momento')
            ->get()
            ->groupBy('area_formacion_id');

        return $registros->map(function (Collection $grupo) use ($maxMomentos) {
            $porMomento = $grupo->keyBy('momento');
            $momentos = [];
            for ($m = 1; $m <= $maxMomentos; $m++) {
                $momentos[$m] = $porMomento->get($m)?->nota;
            }

            return [
                'area' => $grupo->first()->areaFormacion,
                'momentos' => $momentos,
            ];
        })->values();
    }
}
