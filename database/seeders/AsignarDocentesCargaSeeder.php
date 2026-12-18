<?php

namespace Database\Seeders;

use App\Enums\TipoAsignacionNota;
use App\Models\AnioEscolar;
use App\Models\AreaEstudioRealizado;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\DetalleDocenteEstudio;
use App\Models\Docente;
use App\Models\DocenteAreaGrado;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\Pensum;
use App\Models\Seccion;
use Illuminate\Database\Seeder;

class AsignarDocentesCargaSeeder extends Seeder
{
    /**
     * Asigna docentes activos de forma balanceada (<= 18 bloques/semana)
     * a todas las secciones y áreas de formación del pensum vigente,
     * sincronizando docente_area_grados y cargas_academicas.
     */
    public function run(): void
    {
        $anio = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first()
            ?? AnioEscolar::latest('id')->first();

        if (!$anio) {
            $this->command?->warn('No se encontró un Año Escolar activo.');
            return;
        }

        $calendario = CalendarioAcademico::firstOrCreate(
            ['anio_escolar_id' => $anio->id],
            ['estado' => 'confirmado', 'fecha_confirmacion' => now()]
        );

        $pensumVigenteId = Pensum::whereNull('anio_fin')
            ->where('status', true)
            ->orderByDesc('anio_inicio')
            ->value('id');

        $docentes = Docente::where('status', true)
            ->whereHas('persona', fn($q) => $q->where('status', true))
            ->orderBy('id')
            ->get();

        if ($docentes->isEmpty()) {
            $this->command?->warn('No hay docentes activos registrados.');
            return;
        }

        // Limpiar cargas de área previas de este calendario para evitar duplicados acumulados
        CargaAcademica::where('calendario_academico_id', $calendario->id)
            ->where('tipo', TipoAsignacionNota::Area)
            ->delete();

        $bloquesPorDocente = [];
        foreach ($docentes as $d) {
            $bloquesPorDocente[$d->id] = 0;
        }

        $grados = Grado::where('status', true)
            ->with(['gradoAreaFormacion' => fn($q) => $q->where('status', true)->with('area_formacion')])
            ->get()
            ->keyBy('id');

        $secciones = Seccion::where('status', true)->orderBy('grado_id')->orderBy('nombre')->get();
        $asignadas = 0;

        foreach ($secciones as $seccion) {
            $grado = $grados->get($seccion->grado_id);
            if (!$grado) {
                continue;
            }

            $pensumId = $seccion->pensum_id ?? $pensumVigenteId;
            $gafs = $pensumId
                ? $grado->gradoAreaFormacion->where('pensum_id', $pensumId)
                : $grado->gradoAreaFormacion;

            if ($gafs->isEmpty()) {
                $gafs = $grado->gradoAreaFormacion;
            }

            $gs = GradoSeccion::firstOrCreate(
                ['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id],
                ['status' => true]
            );

            foreach ($gafs as $gaf) {
                $af = $gaf->area_formacion;
                if (!$af || !$af->status) {
                    continue;
                }

                $bloques = max(1, (int) ($af->bloques_semanales ?? 2));

                // Elegir el docente con menor carga acumulada que no supere 18 bloques
                asort($bloquesPorDocente);
                $docenteId = null;
                foreach ($bloquesPorDocente as $dId => $actual) {
                    if (($actual + $bloques) <= 18) {
                        $docenteId = $dId;
                        $bloquesPorDocente[$dId] += $bloques;
                        break;
                    }
                }

                if (!$docenteId) {
                    continue;
                }

                $detalleEstudio = DetalleDocenteEstudio::where('docente_id', $docenteId)->where('status', true)->first();
                $areaEstudio = $detalleEstudio
                    ? AreaEstudioRealizado::firstOrCreate(
                        ['area_formacion_id' => $af->id, 'estudios_id' => $detalleEstudio->estudios_id],
                        ['status' => true]
                    )
                    : null;

                $dag = null;
                if ($detalleEstudio && $areaEstudio) {
                    $dag = DocenteAreaGrado::updateOrCreate(
                        [
                            'docente_estudio_realizado_id' => $detalleEstudio->id,
                            'area_estudio_realizado_id' => $areaEstudio->id,
                            'grado_id' => $seccion->grado_id,
                            'seccion_id' => $seccion->id,
                        ],
                        ['tipo_asignacion' => 'area', 'status' => true]
                    );
                }

                CargaAcademica::updateOrCreate(
                    [
                        'calendario_academico_id' => $calendario->id,
                        'docente_id' => $docenteId,
                        'area_formacion_id' => $af->id,
                        'grado_seccion_id' => $gs->id,
                        'grupo_estable_id' => null,
                    ],
                    [
                        'tipo' => TipoAsignacionNota::Area,
                        'docente_area_grado_id' => $dag?->id,
                        'activa' => true,
                        'sincronizada_at' => now(),
                    ]
                );

                $asignadas++;
            }
        }

        $this->command?->info("✓ AsignarDocentesCargaSeeder: {$asignadas} cargas académicas asignadas y balanceadas (<= 18 bloques/docente).");
    }
}
