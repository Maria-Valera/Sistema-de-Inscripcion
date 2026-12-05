<?php

namespace Database\Seeders;

use App\Enums\Dia;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\AreaFormacionPosicion;
use App\Models\BloqueReservado;
use App\Models\ConfiguracionHorario;
use App\Models\Docente;
use App\Models\DocenteIndisponibilidad;
use App\Models\HorarioAsignacion;
use App\Models\RecesoHorario;
use Illuminate\Database\Seeder;

class HorarioStressTestSeeder extends Seeder
{
    /**
     * Seeder de prueba de estrés máximo para el Generador de Horarios:
     * - Configuración de 8 bloques diarios + 2 recesos
     * - Bloques reservados institucionales
     * - Posiciones pedagógicas (preferente, no_preferente, prohibido)
     * - Restricciones masivas de disponibilidad en docentes activos
     */
    public function run(): void
    {
        $this->command?->info('================================================================');
        $this->command?->info('  Iniciando HorarioStressTestSeeder (Prueba de Estrés Máximo)');
        $this->command?->info('================================================================');

        $anio = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first()
            ?? AnioEscolar::latest('id')->first();

        if (!$anio) {
            $this->command?->error('No se encontró ningún Año Escolar activo.');
            return;
        }

        // 1. Configuración de Horario (8 bloques, 45 min, 2 recesos)
        $config = ConfiguracionHorario::first() ?? new ConfiguracionHorario();
        $config->hora_inicio = '07:00:00';
        $config->numero_bloques = 8;
        $config->duracion_bloque_min = 45;
        $config->minutos_entre_bloques = 5;
        $config->save();

        RecesoHorario::where('configuracion_horario_id', $config->id)->delete();
        RecesoHorario::create([
            'configuracion_horario_id' => $config->id,
            'despues_de_bloque' => 2,
            'duracion_min' => 20,
        ]);
        RecesoHorario::create([
            'configuracion_horario_id' => $config->id,
            'despues_de_bloque' => 5,
            'duracion_min' => 20,
        ]);

        // 2. Bloques Reservados Institucionales
        BloqueReservado::where('anio_escolar_id', $anio->id)->delete();
        $reservados = [
            ['dia' => Dia::Lunes->value, 'bloque' => 1, 'motivo' => 'Acto Cívico Institucional'],
            ['dia' => Dia::Miercoles->value, 'bloque' => 8, 'motivo' => 'Consejo Técnico Docente'],
            ['dia' => Dia::Viernes->value, 'bloque' => 8, 'motivo' => 'Cierre Semanal / Mantenimiento'],
        ];
        foreach ($reservados as $r) {
            BloqueReservado::create([
                'anio_escolar_id' => $anio->id,
                'dia' => $r['dia'],
                'bloque' => $r['bloque'],
            ]);
        }

        // 3. Posiciones Pedagógicas por Área de Formación
        AreaFormacionPosicion::query()->delete();
        $posicionesCount = 0;

        $reglasAreas = [
            'Matemática' => [
                ['tipo' => 'preferente', 'bloques' => [1, 2, 3]],
                ['tipo' => 'no_preferente', 'bloques' => [7, 8]],
            ],
            'Castellano' => [
                ['tipo' => 'preferente', 'bloques' => [1, 2, 3]],
            ],
            'Educación Física' => [
                ['tipo' => 'prohibido', 'bloques' => [1, 2]],
                ['tipo' => 'preferente', 'bloques' => [5, 6, 7]],
            ],
            'Física' => [
                ['tipo' => 'prohibido', 'bloques' => [8]],
                ['tipo' => 'preferente', 'bloques' => [2, 3, 4]],
            ],
            'Química' => [
                ['tipo' => 'prohibido', 'bloques' => [8]],
                ['tipo' => 'preferente', 'bloques' => [2, 3, 4]],
            ],
            'Inglés' => [
                ['tipo' => 'no_preferente', 'bloques' => [8]],
            ],
        ];

        foreach ($reglasAreas as $nombreLike => $reglas) {
            $areas = AreaFormacion::where('nombre_area_formacion', 'LIKE', "%{$nombreLike}%")
                ->where('status', true)
                ->get();

            foreach ($areas as $area) {
                foreach (Dia::cases() as $dia) {
                    foreach ($reglas as $regla) {
                        foreach ($regla['bloques'] as $b) {
                            AreaFormacionPosicion::updateOrCreate(
                                [
                                    'area_formacion_id' => $area->id,
                                    'grado_id' => null,
                                    'dia' => $dia->value,
                                    'bloque' => $b,
                                ],
                                ['tipo' => $regla['tipo']]
                            );
                            $posicionesCount++;
                        }
                    }
                }
            }
        }

        // 4. Restricciones Masivas de Disponibilidad Docente
        DocenteIndisponibilidad::where('anio_escolar_id', $anio->id)->delete();
        $docentes = Docente::where('status', true)->orderBy('id')->get();
        $restriccionesCount = 0;

        foreach ($docentes as $idx => $docente) {
            $perfil = $idx % 7;
            $items = [];

            switch ($perfil) {
                case 0: // Lunes completo prohibido
                    for ($b = 1; $b <= 8; $b++) {
                        $items[] = [Dia::Lunes->value, $b, 'prohibida', 'Día libre / Otro plantel'];
                    }
                    break;
                case 1: // Mañanas Martes y Jueves prohibidas
                    foreach ([Dia::Martes->value, Dia::Jueves->value] as $d) {
                        foreach ([1, 2, 3] as $b) {
                            $items[] = [$d, $b, 'prohibida', 'Estudios de postgrado'];
                        }
                    }
                    break;
                case 2: // Tardes Miércoles y Viernes prohibidas
                    foreach ([Dia::Miercoles->value, Dia::Viernes->value] as $d) {
                        foreach ([6, 7, 8] as $b) {
                            $items[] = [$d, $b, 'prohibida', 'Jornada vespertina externa'];
                        }
                    }
                    break;
                case 3: // Bloques extremos (1 y 8) prohibidos toda la semana
                    foreach (Dia::cases() as $d) {
                        $items[] = [$d->value, 1, 'prohibida', 'Traslado matutino'];
                        $items[] = [$d->value, 8, 'prohibida', 'Traslado vespertino'];
                    }
                    break;
                case 4: // Viernes completo prohibido + Miércoles 1-2 no preferente
                    for ($b = 1; $b <= 8; $b++) {
                        $items[] = [Dia::Viernes->value, $b, 'prohibida', 'Investigación / Planificación'];
                    }
                    $items[] = [Dia::Miercoles->value, 1, 'no_preferente', 'Preferencia horaria'];
                    $items[] = [Dia::Miercoles->value, 2, 'no_preferente', 'Preferencia horaria'];
                    break;
                case 5: // Bloques 4 y 5 prohibidos Lunes, Miércoles, Viernes
                    foreach ([Dia::Lunes->value, Dia::Miercoles->value, Dia::Viernes->value] as $d) {
                        $items[] = [$d, 4, 'prohibida', 'Almuerzo / Reunión'];
                        $items[] = [$d, 5, 'prohibida', 'Almuerzo / Reunión'];
                    }
                    break;
                case 6: // Últimos bloques (7 y 8) no preferentes toda la semana
                    foreach (Dia::cases() as $d) {
                        $items[] = [$d->value, 7, 'no_preferente', 'Baja disponibilidad'];
                        $items[] = [$d->value, 8, 'no_preferente', 'Baja disponibilidad'];
                    }
                    break;
            }

            foreach ($items as [$diaVal, $bloqueVal, $tipoVal, $motivoVal]) {
                DocenteIndisponibilidad::create([
                    'docente_id' => $docente->id,
                    'anio_escolar_id' => $anio->id,
                    'dia' => $diaVal,
                    'bloque' => $bloqueVal,
                    'tipo' => $tipoVal,
                    'estado' => 'aprobada',
                    'motivo' => $motivoVal,
                ]);
                $restriccionesCount++;
            }
        }

        // 5. Limpiar asignaciones previas para probar generación desde cero
        HorarioAsignacion::where('anio_escolar_id', $anio->id)->delete();

        $this->command?->info("✓ Configuración: 8 bloques de 45 min + 2 recesos.");
        $this->command?->info("✓ Bloques reservados: " . count($reservados));
        $this->command?->info("✓ Posiciones pedagógicas creadas: {$posicionesCount}");
        $this->command?->info("✓ Restricciones docentes creadas: {$restriccionesCount} (sobre {$docentes->count()} docentes)");
        $this->command?->info("✓ HorarioAsignacion limpiado para el año {$anio->id}.");
    }
}
