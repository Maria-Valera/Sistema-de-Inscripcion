<?php

namespace Database\Seeders;

use App\Enums\TipoAsignacionNota;
use App\Models\AnioEscolar;
use App\Models\AreaEstudioRealizado;
use App\Models\AreaFormacion;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\DetalleDocenteEstudio;
use App\Models\Docente;
use App\Models\DocenteAreaGrado;
use App\Models\EstudiosRealizado;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\Pensum;
use App\Models\Seccion;
use Illuminate\Database\Seeder;

class DocenteAreaGradoSeeder extends Seeder
{
    public function run(): void
    {
        // Obtener todos los grados activos (1° a 5° año)
        $grados = Grado::where('status', true)
            ->with('gradoAreaFormacion.area_formacion')
            ->get();

        if ($grados->isEmpty()) {
            $this->command?->warn('No se encontraron grados activos.');
            return;
        }

        $pensumVigenteId = Pensum::whereNull('anio_fin')
            ->where('status', true)
            ->orderByDesc('anio_inicio')
            ->value('id');

        $detallesDocente = DetalleDocenteEstudio::where('status', true)->get();
        if ($detallesDocente->isEmpty()) {
            $estudioDefault = EstudiosRealizado::firstOrCreate(
                ['estudios' => 'Profesor en Educación Integral'],
                ['status' => true]
            );
            $docentes = Docente::where('status', true)->get();
            foreach ($docentes as $doc) {
                $detallesDocente->push(
                    DetalleDocenteEstudio::firstOrCreate(
                        ['docente_id' => $doc->id, 'estudios_id' => $estudioDefault->id],
                        ['status' => true]
                    )
                );
            }
        }

        if ($detallesDocente->isEmpty()) {
            $this->command?->warn('No hay docentes disponibles para asignar en Primer Año.');
            return;
        }

        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first()
            ?? AnioEscolar::latest('id')->first();

        $calendario = $anioActivo
            ? CalendarioAcademico::firstOrCreate(
                ['anio_escolar_id' => $anioActivo->id],
                ['estado' => 'confirmado', 'fecha_confirmacion' => now()]
            )
            : null;

        $contadorDag = 0;
        $contadorCarga = 0;
        $indiceDocente = 0;
        $totalDocentes = $detallesDocente->count();

        foreach ($grados as $grado) {
            $secciones = Seccion::where('grado_id', $grado->id)
                ->where('status', true)
                ->get();

            foreach ($secciones as $seccion) {
                $pensumSeccionId = $seccion->pensum_id ?? $pensumVigenteId;
                $gafs = $pensumSeccionId
                    ? $grado->gradoAreaFormacion->where('pensum_id', $pensumSeccionId)
                    : $grado->gradoAreaFormacion;

                if ($gafs->isEmpty()) {
                    $gafs = $grado->gradoAreaFormacion;
                }

                $materias = $gafs->pluck('area_formacion')->filter();
                if ($materias->isEmpty()) {
                    $materias = AreaFormacion::where('status', true)->get();
                }

                $gradoSeccion = GradoSeccion::firstOrCreate(
                    ['grado_id' => $grado->id, 'seccion_id' => $seccion->id],
                    ['status' => true]
                );

                foreach ($materias as $area) {
                    $detalle = $detallesDocente[$indiceDocente % $totalDocentes];
                    $indiceDocente++;

                    $areaEstudio = AreaEstudioRealizado::firstOrCreate(
                        [
                            'area_formacion_id' => $area->id,
                            'estudios_id' => $detalle->estudios_id,
                        ],
                        ['status' => true]
                    );

                    $dag = DocenteAreaGrado::updateOrCreate(
                        [
                            'docente_estudio_realizado_id' => $detalle->id,
                            'area_estudio_realizado_id' => $areaEstudio->id,
                            'grado_id' => $grado->id,
                            'seccion_id' => $seccion->id,
                        ],
                        [
                            'tipo_asignacion' => 'area',
                            'status' => true,
                        ]
                    );
                    $contadorDag++;

                    if ($calendario && $detalle->docente_id) {
                        CargaAcademica::updateOrCreate(
                            [
                                'calendario_academico_id' => $calendario->id,
                                'docente_id' => $detalle->docente_id,
                                'area_formacion_id' => $area->id,
                                'grado_seccion_id' => $gradoSeccion->id,
                                'grupo_estable_id' => null,
                            ],
                            [
                                'tipo' => TipoAsignacionNota::Area,
                                'docente_area_grado_id' => $dag->id,
                                'activa' => true,
                                'sincronizada_at' => now(),
                            ]
                        );
                        $contadorCarga++;
                    }
                }
            }
        }

        $this->command?->info("Asignaciones para todos los años completadas: {$contadorDag} registros DocenteAreaGrado y {$contadorCarga} registros CargaAcademica.");
    }
}
