<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StephaniaMaestrosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            InstitucionSeeder::class,
            EscalaLiteralSeeder::class,
            AutoridadFirmanteSeeder::class,
            CargaAcademicaTS0Seeder::class,
            InscripcionTS3Seeder::class,
            GrupoEstableTS1Seeder::class,
            PersonalDemoSeeder::class,
        ]);

        // TS4: 2 solicitudes de disponibilidad pendientes de prueba para el docente de prueba
        $anioActivo = \App\Models\AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        $calendarioId = $anioActivo
            ? \App\Models\CalendarioAcademico::where('anio_escolar_id', $anioActivo->id)->value('id')
            : null;
        $docentePrueba = \App\Models\Docente::whereHas('persona', fn ($q) => $q->where('email', 'docente@example.com'))->first()
            ?? \App\Models\Docente::first();

        if ($anioActivo && $docentePrueba) {
            foreach ([
                ['dia' => 2, 'bloque' => 1, 'tipo' => 'prohibido', 'motivo' => 'Cita médica los martes a primera hora'],
                ['dia' => 4, 'bloque' => 2, 'tipo' => 'no_preferente', 'motivo' => 'Reunión de coordinación externa'],
            ] as $item) {
                \App\Models\DocenteIndisponibilidad::firstOrCreate(
                    [
                        'docente_id' => $docentePrueba->id,
                        'anio_escolar_id' => $anioActivo->id,
                        'dia' => $item['dia'],
                        'bloque' => $item['bloque'],
                    ],
                    [
                        'calendario_academico_id' => $calendarioId,
                        'tipo' => $item['tipo'],
                        'estado' => 'pendiente',
                        'motivo' => $item['motivo'],
                    ]
                );
            }
        }
    }
}
