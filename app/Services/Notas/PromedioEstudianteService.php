<?php

namespace App\Services\Notas;

use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class PromedioEstudianteService
{
    /**
     * Promedio del estudiante en un lapso específico (2 decimales).
     * Suma las notas definitivas de ese lapso de todas las áreas NUMÉRICAS y divide entre la cantidad de áreas numéricas.
     * Excluye áreas de escala literal (ej. Orientación y Convivencia) y grupos estables.
     *
     * @return array{suma: int, cantidad_areas: int, promedio: float}
     */
    public function promedioLapso(Inscripcion $inscripcion, Lapso $lapso): array
    {
        $areasLiterales = $this->areasLiteralesDelGrado((int) $inscripcion->grado_id);

        $notas = NotaLapso::where('inscripcion_id', $inscripcion->id)
            ->where('lapso_id', $lapso->id)
            ->when($areasLiterales !== [], fn ($q) => $q->whereNotIn('area_formacion_id', $areasLiterales))
            ->pluck('nota_lapso');

        $cantidad = $notas->count();
        $suma = (int) $notas->sum();
        $promedio = $cantidad > 0 ? round($suma / $cantidad, 2) : 0.00;

        return [
            'suma' => $suma,
            'cantidad_areas' => $cantidad,
            'promedio' => $promedio,
        ];
    }

    /**
     * Promedio general del estudiante (2 decimales) usando las notas finales (`nota_definitiva`)
     * de todas sus áreas NUMÉRICAS en el último lapso cursado (o hasta `$hastaLapso`).
     *
     * @return array{suma: int, cantidad_areas: int, promedio: float}
     */
    public function promedioGeneral(Inscripcion $inscripcion, ?Lapso $hastaLapso = null): array
    {
        $areasLiterales = $this->areasLiteralesDelGrado((int) $inscripcion->grado_id);

        $query = NotaLapso::with('lapso')
            ->where('inscripcion_id', $inscripcion->id)
            ->whereHas('lapso', function ($q) use ($inscripcion, $hastaLapso) {
                $q->where('anio_escolar_id', $inscripcion->anio_escolar_id);
                if ($hastaLapso) {
                    $q->where('numero', '<=', $hastaLapso->numero);
                }
            })
            ->when($areasLiterales !== [], fn ($q) => $q->whereNotIn('area_formacion_id', $areasLiterales))
            ->get();

        // Por cada área numérica tomamos el registro del último lapso cursado (que contiene la nota_definitiva acumulada)
        $ultimasPorArea = $query
            ->sortByDesc(fn (NotaLapso $nl) => $nl->lapso?->numero ?? 0)
            ->unique('area_formacion_id');

        $cantidad = $ultimasPorArea->count();
        $suma = (int) $ultimasPorArea->sum('nota_definitiva');
        $promedio = $cantidad > 0 ? round($suma / $cantidad, 2) : 0.00;

        return [
            'suma' => $suma,
            'cantidad_areas' => $cantidad,
            'promedio' => $promedio,
        ];
    }

    /**
     * Resumen de promedios por estudiante para un lapso dado (usado en la pantalla de Cierre de Lapso y Boletín).
     *
     * @return Collection<int, array{inscripcion: Inscripcion, lapso: array, general: array}>
     */
    public function resumenPorLapso(Lapso $lapso): Collection
    {
        $inscripcionIds = NotaLapso::where('lapso_id', $lapso->id)
            ->distinct()
            ->pluck('inscripcion_id');

        if ($inscripcionIds->isEmpty()) {
            return collect();
        }

        $inscripciones = Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
            ->whereIn('id', $inscripcionIds)
            ->get()
            ->sortBy(function (Inscripcion $i) {
                $p = $i->alumno?->persona;

                return mb_strtolower(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
            });

        return $inscripciones->map(fn (Inscripcion $inscripcion) => [
            'inscripcion' => $inscripcion,
            'lapso' => $this->promedioLapso($inscripcion, $lapso),
            'general' => $this->promedioGeneral($inscripcion, $lapso),
        ])->values();
    }

    /**
     * IDs de áreas de formación marcadas como escala 'literal' para un grado (se excluyen del promedio numérico).
     *
     * @return array<int, int>
     */
    private function areasLiteralesDelGrado(int $gradoId): array
    {
        if ($gradoId <= 0) {
            return [];
        }

        $columnaEscala = Schema::hasColumn('grado_area_formacions', 'tipo_escala') ? 'tipo_escala' : 'escala';
        if (! Schema::hasColumn('grado_area_formacions', $columnaEscala)) {
            return [];
        }

        return GradoAreaFormacion::where('grado_id', $gradoId)
            ->whereRaw("LOWER({$columnaEscala}) = 'literal'")
            ->pluck('area_formacion_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
