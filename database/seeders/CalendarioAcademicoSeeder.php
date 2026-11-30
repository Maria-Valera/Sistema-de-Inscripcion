<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AnioEscolar;
use App\Models\CalendarioAcademico;
use App\Models\CalendarioDia;
use App\Enums\EstadoCalendario;
use App\Enums\CategoriaDia;
use Carbon\Carbon;

class CalendarioAcademicoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Obtener dinámicamente el año escolar existente (prioriza el activo, o toma el primero)
        $anio = AnioEscolar::where('status', 'Activo')->first() ?? AnioEscolar::first();

        if (!$anio) {
            $this->command->error('No se encontró ningún año escolar registrado. Asegúrate de tener al menos un año escolar en la base de datos.');
            return;
        }

        // 2. Crear o actualizar el calendario académico asociado al año escolar
        $calendario = CalendarioAcademico::updateOrCreate(
            ['anio_escolar_id' => $anio->id],
            [
                'estado'             => EstadoCalendario::Confirmado,
                'fecha_confirmacion' => now(),
            ]
        );

        // 3. Obtener los años base para que las fechas caigan dentro del período escolar
        $anioInicio = Carbon::parse($anio->inicio_anio_escolar)->year;
        $anioFin    = Carbon::parse($anio->cierre_anio_escolar)->year;

        // 4. Lista de 5 eventos de prueba representativos
        $eventos = [
            [
                'texto_extraido'     => 'Reunión pedagógica',
                'fecha'              => "{$anioInicio}-10-15",
                'categoria'          => CategoriaDia::NoLaborable,
                'aplica_personal'    => true,
                'aplica_estudiantes' => false,
                'es_efemeride'       => false,
            ],
            [
                'texto_extraido'     => 'Día del estudiante',
                'fecha'              => "{$anioInicio}-11-21",
                'categoria'          => CategoriaDia::Laborable,
                'aplica_personal'    => true,
                'aplica_estudiantes' => true,
                'es_efemeride'       => true,
            ],
            [
                'texto_extraido'     => 'Feriado nacional',
                'fecha'              => "{$anioFin}-04-19",
                'categoria'          => CategoriaDia::NoLaborable,
                'aplica_personal'    => true,
                'aplica_estudiantes' => true,
                'es_efemeride'       => false,
            ],
            [
                'texto_extraido'     => 'Jornada de limpieza',
                'fecha'              => "{$anioFin}-05-08",
                'categoria'          => CategoriaDia::Laborable,
                'aplica_personal'    => true,
                'aplica_estudiantes' => true,
                'es_efemeride'       => false,
            ],
            [
                'texto_extraido'     => 'Acto cívico',
                'fecha'              => "{$anioFin}-05-25",
                'categoria'          => CategoriaDia::Laborable,
                'aplica_personal'    => true,
                'aplica_estudiantes' => true,
                'es_efemeride'       => false,
            ],
        ];

        // 5. Insertar o actualizar cada evento evitando duplicados
        foreach ($eventos as $evento) {
            $esNoLaborable = ($evento['categoria'] === CategoriaDia::NoLaborable);

            CalendarioDia::updateOrCreate(
                [
                    'calendario_id'  => $calendario->id,
                    'fecha'          => $evento['fecha'],
                    'texto_extraido' => $evento['texto_extraido'],
                ],
                [
                    'categoria'          => $evento['categoria'],
                    'aplica_personal'    => $evento['aplica_personal'],
                    'aplica_estudiantes' => $evento['aplica_estudiantes'],
                    'es_efemeride'       => $evento['es_efemeride'],
                    'color'              => CalendarioDia::determinarColor(
                        $esNoLaborable,
                        $evento['aplica_personal'],
                        $evento['aplica_estudiantes'],
                        $evento['es_efemeride'],
                        null
                    ),
                ]
            );
        }

        $this->command->info("Calendario académico (ID {$calendario->id}) y 5 eventos de prueba registrados correctamente para el año escolar {$anioInicio}-{$anioFin}.");
    }
}
