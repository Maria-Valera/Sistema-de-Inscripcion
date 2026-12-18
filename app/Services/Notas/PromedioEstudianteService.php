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
    /** Cache en memoria por grado para evitar consultas repetidas en tablas largas. */
    private array $cacheAreasLiterales = [];

    /**
     * Promedio del estudiante en un lapso específico (2 decimales).
     * Incluye el desglose completo de áreas numéricas y su total.
     * Excluye áreas de escala literal (ej. Orientación y Convivencia) y grupos estables.
     *
     * @return array{suma: int, cantidad_areas: int, promedio: float, areas: array<int, array{nombre: string, nota: int}>}
     */
    public function promedioLapso(Inscripcion $inscripcion, Lapso $lapso): array
    {
        $areasLiterales = $this->areasLiteralesDelGrado((int) $inscripcion->grado_id);

        $registros = NotaLapso::with('areaFormacion:id,nombre_area_formacion')
            ->where('inscripcion_id', $inscripcion->id)
            ->where('lapso_id', $lapso->id)
            ->when($areasLiterales !== [], fn ($q) => $q->whereNotIn('area_formacion_id', $areasLiterales))
            ->get()
            ->sortBy(fn (NotaLapso $nl) => mb_strtolower($nl->areaFormacion?->nombre_area_formacion ?? ''))
            ->values();

        $cantidad = $registros->count();
        $suma = (int) $registros->sum('nota_lapso');
        $promedio = $cantidad > 0 ? round($suma / $cantidad, 2) : 0.00;

        $areas = $registros->map(fn (NotaLapso $nl) => [
            'nombre' => $nl->areaFormacion?->nombre_area_formacion ?? 'Área',
            'nota' => (int) $nl->nota_lapso,
        ])->all();

        return [
            'suma' => $suma,
            'cantidad_areas' => $cantidad,
            'promedio' => $promedio,
            'areas' => $areas,
        ];
    }

    /**
     * Promedio general del estudiante (2 decimales) usando las notas finales (`nota_definitiva`)
     * de todas sus áreas NUMÉRICAS hasta `$hastaLapso`.
     *
     * @return array{suma: int, cantidad_areas: int, promedio: float, areas: array<int, array{nombre: string, nota: int}>}
     */
    public function promedioGeneral(Inscripcion $inscripcion, ?Lapso $hastaLapso = null): array
    {
        $areasLiterales = $this->areasLiteralesDelGrado((int) $inscripcion->grado_id);

        $query = NotaLapso::with(['lapso:id,numero', 'areaFormacion:id,nombre_area_formacion'])
            ->where('inscripcion_id', $inscripcion->id)
            ->whereHas('lapso', function ($q) use ($inscripcion, $hastaLapso) {
                $q->where('anio_escolar_id', $inscripcion->anio_escolar_id);
                if ($hastaLapso) {
                    $q->where('numero', '<=', $hastaLapso->numero);
                }
            })
            ->when($areasLiterales !== [], fn ($q) => $q->whereNotIn('area_formacion_id', $areasLiterales))
            ->get();

        // Por cada área numérica tomamos el registro del último lapso cursado (contiene la nota_definitiva acumulada)
        $ultimasPorArea = $query
            ->sortByDesc(fn (NotaLapso $nl) => $nl->lapso?->numero ?? 0)
            ->unique('area_formacion_id')
            ->sortBy(fn (NotaLapso $nl) => mb_strtolower($nl->areaFormacion?->nombre_area_formacion ?? ''))
            ->values();

        $cantidad = $ultimasPorArea->count();
        $suma = (int) $ultimasPorArea->sum('nota_definitiva');
        $promedio = $cantidad > 0 ? round($suma / $cantidad, 2) : 0.00;

        $areas = $ultimasPorArea->map(fn (NotaLapso $nl) => [
            'nombre' => $nl->areaFormacion?->nombre_area_formacion ?? 'Área',
            'nota' => (int) $nl->nota_definitiva,
        ])->all();

        return [
            'suma' => $suma,
            'cantidad_areas' => $cantidad,
            'promedio' => $promedio,
            'areas' => $areas,
        ];
    }

    /**
     * Resumen de promedios por estudiante para un lapso (opcionalmente filtrado por sección).
     *
     * @return Collection<int, array{inscripcion: Inscripcion, lapso: array, general: array}>
     */
    public function resumenPorLapso(Lapso $lapso, ?int $seccionId = null): Collection
    {
        $inscripcionIds = NotaLapso::where('lapso_id', $lapso->id)
            ->when($seccionId !== null, fn ($q) => $q->whereHas('inscripcion', fn ($iq) => $iq->where('seccion_id', $seccionId)))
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
     * Promedio de la sección (2 decimales):
     * Suma todos los promedios finales (`general['promedio']`) de los estudiantes de esa sección
     * y divide entre la cantidad de estudiantes de esa sección.
     *
     * @param  Collection<int, array{inscripcion: Inscripcion, lapso: array, general: array}>|null  $resumenSeccion
     * @return array{cantidad_estudiantes: int, suma_promedios: float, promedio_seccion: float, promedio_lapso_seccion: float}
     */
    public function promedioSeccion(Lapso $lapso, int $seccionId, ?Collection $resumenSeccion = null): array
    {
        $filas = $resumenSeccion ?? $this->resumenPorLapso($lapso, $seccionId);

        // Cantidad total de estudiantes evaluados en esa sección (o activos inscritos si hay más)
        $cantidad = $filas->count();
        if ($cantidad === 0) {
            return [
                'cantidad_estudiantes' => 0,
                'suma_promedios' => 0.00,
                'promedio_seccion' => 0.00,
                'promedio_lapso_seccion' => 0.00,
            ];
        }

        $sumaFinales = round((float) $filas->sum(fn ($f) => (float) $f['general']['promedio']), 2);
        $sumaLapso = round((float) $filas->sum(fn ($f) => (float) $f['lapso']['promedio']), 2);

        return [
            'cantidad_estudiantes' => $cantidad,
            'suma_promedios' => $sumaFinales,
            'promedio_seccion' => round($sumaFinales / $cantidad, 2),
            'promedio_lapso_seccion' => round($sumaLapso / $cantidad, 2),
        ];
    }

    /**
     * Promedio de la sección discriminado por cada área de formación NUMÉRICA (2 decimales):
     * Para cada área suma las notas de todos los estudiantes de esa sección y divide entre la cantidad de estudiantes.
     *
     * @return Collection<int, array{area_id: int, area_nombre: string, cantidad_estudiantes: int, suma_lapso: int, promedio_lapso: float, suma_final: int, promedio_final: float}>
     */
    public function promediosSeccionPorArea(Lapso $lapso, int $seccionId): Collection
    {
        $gradoId = (int) (Inscripcion::where('anio_escolar_id', $lapso->anio_escolar_id)
            ->where('seccion_id', $seccionId)
            ->value('grado_id') ?? 0);

        $areasLiterales = $this->areasLiteralesDelGrado($gradoId);

        $notas = NotaLapso::with('areaFormacion:id,nombre_area_formacion')
            ->where('lapso_id', $lapso->id)
            ->whereHas('inscripcion', fn ($q) => $q->where('seccion_id', $seccionId))
            ->when($areasLiterales !== [], fn ($q) => $q->whereNotIn('area_formacion_id', $areasLiterales))
            ->get();

        return $notas
            ->groupBy('area_formacion_id')
            ->map(function (Collection $grupo, $areaId) {
                $cantidad = $grupo->count();
                $sumaLapso = (int) $grupo->sum('nota_lapso');
                $sumaFinal = (int) $grupo->sum('nota_definitiva');

                return [
                    'area_id' => (int) $areaId,
                    'area_nombre' => $grupo->first()?->areaFormacion?->nombre_area_formacion ?? 'Área',
                    'cantidad_estudiantes' => $cantidad,
                    'suma_lapso' => $sumaLapso,
                    'promedio_lapso' => $cantidad > 0 ? round($sumaLapso / $cantidad, 2) : 0.00,
                    'suma_final' => $sumaFinal,
                    'promedio_final' => $cantidad > 0 ? round($sumaFinal / $cantidad, 2) : 0.00,
                ];
            })
            ->sortBy(fn ($row) => mb_strtolower($row['area_nombre']))
            ->values();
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

        if (isset($this->cacheAreasLiterales[$gradoId])) {
            return $this->cacheAreasLiterales[$gradoId];
        }

        $columnaEscala = Schema::hasColumn('grado_area_formacions', 'tipo_escala') ? 'tipo_escala' : 'escala';
        if (! Schema::hasColumn('grado_area_formacions', $columnaEscala)) {
            return $this->cacheAreasLiterales[$gradoId] = [];
        }

        return $this->cacheAreasLiterales[$gradoId] = GradoAreaFormacion::where('grado_id', $gradoId)
            ->whereRaw("LOWER({$columnaEscala}) = 'literal'")
            ->pluck('area_formacion_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
