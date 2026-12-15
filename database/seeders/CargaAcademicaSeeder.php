<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\AreaEstudioRealizado;
use App\Models\AreaFormacion;
use App\Models\Aula;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionHorario;
use App\Models\DetalleDocenteEstudio;
use App\Models\Docente;
use App\Models\DocenteAreaGrado;
use App\Models\EstudiosRealizado;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\Localidad;
use App\Models\Persona;
use App\Models\PrefijoTelefono;
use App\Models\Seccion;
use App\Models\seccion_aula;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Enums\TipoAsignacionNota;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CargaAcademicaSeeder extends Seeder
{
    /**
     * Llena las cargas académicas, docentes calificados con títulos,
     * aulas fijas y configuración global de horario para garantizar
     * que la generación de horarios sea 100% viable y sin errores de validación.
     */
    public function run(): void
    {
        $this->command?->info('Iniciando CargaAcademicaSeeder...');

        // 1. Identificar todos los años escolares destino a poblar:
        //    - Años activos o extendidos
        //    - Año seleccionado en la sesión actual
        //    - Fallback al último año registrado
        $targetYears = collect();

        foreach (AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->get() as $a) {
            $targetYears->put($a->id, $a);
        }

        if ($sessId = AnioEscolarSeleccionado::id()) {
            if (!$targetYears->has($sessId)) {
                $a = AnioEscolar::find($sessId);
                if ($a) {
                    $targetYears->put($a->id, $a);
                }
            }
        }

        if ($targetYears->isEmpty()) {
            $ultimo = AnioEscolar::latest('id')->first();
            if ($ultimo) {
                $targetYears->put($ultimo->id, $ultimo);
            }
        }

        if ($targetYears->isEmpty()) {
            $this->command?->warn('No se encontró ningún año escolar en el sistema para poblar.');
            return;
        }

        // 2. Garantizar la Configuración Global de Horario (07:00 AM, 8 bloques de 45 min, turno mañana único, receso B2 de 10 min)
        $configHorario = ConfiguracionHorario::firstOrCreate(
            [],
            [
                'hora_inicio' => '07:00:00',
                'numero_bloques' => 8,
                'bloque_fin_manana' => 8,
                'duracion_bloque_min' => 45,
                'minutos_entre_bloques' => 0,
            ]
        );
        if ($configHorario->recesos()->count() === 0) {
            $configHorario->recesos()->create([
                'despues_de_bloque' => 2,
                'duracion_min' => 10,
            ]);
        }

        // 3. Ajustar bloques semanales por área según el Pensum MPPE 31059
        // (En bloques de 45 min: 5° Año suma exactamente 40 bloques semanales)
        $bloquesDefecto = [
            'Castellano' => 3,
            'Lengua y Literatura' => 4,
            'Arte y Patrimonio' => 4,
            'Ciencias Naturales' => 4,
            'Biología' => 4,
            'Matemática' => 4,
            'Educación Física' => 4,
            'Inglés' => 3,
            'Idiomas' => 4,
            'Geografía, Historia' => 4,
            'Ciencias de la Tierra' => 2,
            'Física' => 4,
            'Química' => 4,
            'Formación para la Soberania' => 2,
            'Orientación' => 2,
            'Innovación Tecnológica' => 4,
            'Participación en los Grupos' => 4,
        ];

        foreach ($bloquesDefecto as $nombreArea => $bloques) {
            AreaFormacion::where('nombre_area_formacion', 'LIKE', "%{$nombreArea}%")
                ->update(['bloques_semanales' => $bloques]);
        }

        // 4. Aulas: garantizar aulas regulares y laboratorios suficientes
        Aula::query()->whereNull('capacidad_maxima')->orWhere('capacidad_maxima', '<', 35)->update([
            'capacidad_maxima' => 35,
        ]);

        for ($lab = 1; $lab <= 8; $lab++) {
            Aula::firstOrCreate(
                ['nombre_aula' => "Laboratorio {$lab}"],
                [
                    'tipo_aula' => 'Laboratorio',
                    'capacidad_maxima' => 35,
                    'status' => true,
                ]
            );
        }

        $letras = ['A', 'B', 'C', 'D', 'E'];
        for ($g = 1; $g <= 5; $g++) {
            foreach ($letras as $idx => $letra) {
                $numAula = ($g * 100) + ($idx + 1);
                Aula::firstOrCreate(
                    ['nombre_aula' => "Aula {$numAula}"],
                    [
                        'tipo_aula' => 'Aula Regular',
                        'capacidad_maxima' => 35,
                        'status' => true,
                    ]
                );
            }
        }

        $aulasRegulares = Aula::where('tipo_aula', 'Aula Regular')
            ->where('status', true)
            ->orderBy('id_aula')
            ->get();

        $seccionesActivas = Seccion::where('status', true)->with('grado')->get();
        foreach ($seccionesActivas as $index => $seccion) {
            $aulaAsignada = $aulasRegulares[$index % $aulasRegulares->count()];
            seccion_aula::updateOrCreate(
                ['id_seccion' => $seccion->id],
                ['id_aula' => $aulaAsignada->id_aula, 'status' => true]
            );
        }

        // 5. Títulos y Especialidades de Estudio
        $titulosBase = [
            'Lengua y Literatura' => ['estudios' => 'Profesor en Lengua y Literatura', 'areas' => ['Castellano', 'Lengua y Literatura']],
            'Matemáticas' => ['estudios' => 'Profesor en Matemáticas', 'areas' => ['Matemática']],
            'Ciencias Naturales' => ['estudios' => 'Profesor en Ciencias Naturales', 'areas' => ['Ciencias Naturales', 'Biología', 'Ciencias de la Tierra']],
            'Educación Física' => ['estudios' => 'Profesor en Educación Física', 'areas' => ['Educación Física']],
            'Idiomas Modernos' => ['estudios' => 'Profesor en Idiomas Modernos (Inglés)', 'areas' => ['Inglés', 'Idiomas']],
            'Geografía e Historia' => ['estudios' => 'Profesor en Geografía e Historia', 'areas' => ['Geografía, Historia', 'Formación para la Soberania']],
            'Física y Química' => ['estudios' => 'Profesor en Física y Química', 'areas' => ['Física', 'Química']],
            'Arte y Música' => ['estudios' => 'Profesor en Artes Plásticas y Música', 'areas' => ['Arte y Patrimonio', 'Participación en los Grupos']],
            'Educación Integral' => ['estudios' => 'Profesor en Educación Integral', 'areas' => ['Orientación', 'Formación para la Soberania', 'Innovación Tecnológica']],
        ];

        $titulosMap = [];
        foreach ($titulosBase as $clave => $tData) {
            $estudio = EstudiosRealizado::firstOrCreate(
                ['estudios' => $tData['estudios']],
                ['status' => true]
            );
            $titulosMap[$clave] = $estudio;

            foreach ($tData['areas'] as $nomArea) {
                $af = AreaFormacion::where('nombre_area_formacion', 'LIKE', "%{$nomArea}%")->first();
                if ($af) {
                    AreaEstudioRealizado::firstOrCreate(
                        [
                            'area_formacion_id' => $af->id,
                            'estudios_id' => $estudio->id,
                        ],
                        ['status' => true]
                    );
                }
            }
        }

        // 6. Docentes calificados: pool de docentes para cubrir sobradamente todas las materias (Plan 31059 y 31060)
        $tipoDoc = TipoDocumento::first()?->id ?? 1;
        $generoM = Genero::where('genero', 'LIKE', '%M%')->first()?->id ?? 1;
        $generoF = Genero::where('genero', 'LIKE', '%F%')->first()?->id ?? 2;
        $prefijo = PrefijoTelefono::first()?->id ?? 1;
        $localidad = Localidad::first()?->id ?? 1;

        $docentesData = [
            // Lengua y Literatura / Castellano (5 docentes)
            ['Lengua y Literatura', 'Lengua y Literatura', 'Carlos', 'Pérez', 'M'],
            ['Lengua y Literatura', 'Lengua y Literatura', 'Elena', 'González', 'F'],
            ['Lengua y Literatura', 'Lengua y Literatura', 'Pedro', 'Martínez', 'M'],
            ['Lengua y Literatura', 'Lengua y Literatura', 'Laura', 'Sánchez', 'F'],
            ['Lengua y Literatura', 'Lengua y Literatura', 'Guillermo', 'Morales', 'M'],
            // Matemática (5 docentes)
            ['Matemática', 'Matemáticas', 'José', 'Rodríguez', 'M'],
            ['Matemática', 'Matemáticas', 'María', 'López', 'F'],
            ['Matemática', 'Matemáticas', 'Roberto', 'Díaz', 'M'],
            ['Matemática', 'Matemáticas', 'Carmen', 'Torres', 'F'],
            ['Matemática', 'Matemáticas', 'Ignacio', 'Rivas', 'M'],
            // Biología, Ambiente y Tecnología / Ciencias Naturales (6 docentes)
            ['Biología', 'Ciencias Naturales', 'Luis', 'Hernández', 'M'],
            ['Biología', 'Ciencias Naturales', 'Sofía', 'Gómez', 'F'],
            ['Biología', 'Ciencias Naturales', 'Ricardo', 'Flores', 'M'],
            ['Biología', 'Ciencias Naturales', 'Beatriz', 'Ramírez', 'F'],
            ['Biología', 'Ciencias Naturales', 'Jorge', 'Benítez', 'M'],
            ['Biología', 'Ciencias Naturales', 'Teresa', 'Acosta', 'F'],
            // Educación Física (4 docentes)
            ['Educación Física', 'Educación Física', 'Fernando', 'Álvarez', 'M'],
            ['Educación Física', 'Educación Física', 'Patricia', 'Ruiz', 'F'],
            ['Educación Física', 'Educación Física', 'Andrés', 'Castro', 'M'],
            ['Educación Física', 'Educación Física', 'Sergio', 'Guzmán', 'M'],
            // Idiomas / Inglés (5 docentes)
            ['Idiomas', 'Idiomas Modernos', 'Javier', 'Romero', 'M'],
            ['Idiomas', 'Idiomas Modernos', 'Daniela', 'Contreras', 'F'],
            ['Idiomas', 'Idiomas Modernos', 'Diego', 'Navarro', 'M'],
            ['Idiomas', 'Idiomas Modernos', 'Valentina', 'Mendoza', 'F'],
            ['Idiomas', 'Idiomas Modernos', 'Carolina', 'Pacheco', 'F'],
            // Geografía, Historia y Soberanía Nacional (4 docentes)
            ['Geografía, Historia', 'Geografía e Historia', 'Francisco', 'Gutiérrez', 'M'],
            ['Geografía, Historia', 'Geografía e Historia', 'Mónica', 'Salazar', 'F'],
            ['Geografía, Historia', 'Geografía e Historia', 'Alejandro', 'Vargas', 'M'],
            ['Geografía, Historia', 'Geografía e Historia', 'Victoria', 'Castillo', 'F'],
            // Física y Química (6 docentes)
            ['Física', 'Física y Química', 'Héctor', 'Morales', 'M'],
            ['Física', 'Física y Química', 'Rosa', 'Medina', 'F'],
            ['Física', 'Física y Química', 'Víctor', 'Rojas', 'M'],
            ['Química', 'Física y Química', 'Manuel', 'Herrera', 'M'],
            ['Química', 'Física y Química', 'Isabel', 'Suárez', 'F'],
            ['Química', 'Física y Química', 'Natalia', 'Ortiz', 'F'],
            // Participación en los Grupos / Arte (7 docentes)
            ['Participación en los Grupos', 'Arte y Música', 'Gabriel', 'Ortiz', 'M'],
            ['Participación en los Grupos', 'Arte y Música', 'Claudia', 'Silva', 'F'],
            ['Participación en los Grupos', 'Arte y Música', 'Víctor', 'Ríos', 'M'],
            ['Participación en los Grupos', 'Arte y Música', 'Sandra', 'Campos', 'F'],
            ['Participación en los Grupos', 'Arte y Música', 'Miguel', 'Vega', 'M'],
            ['Participación en los Grupos', 'Arte y Música', 'Andrea', 'Núñez', 'F'],
            ['Participación en los Grupos', 'Arte y Música', 'Ricardo', 'Navas', 'M'],
            // Innovación Tecnológica y Orientación Vocacional (6 docentes)
            ['Innovación Tecnológica', 'Educación Integral', 'Raúl', 'Campos', 'M'],
            ['Innovación Tecnológica', 'Educación Integral', 'Adriana', 'Giménez', 'F'],
            ['Innovación Tecnológica', 'Educación Integral', 'Humberto', 'Silva', 'M'],
            ['Orientación', 'Educación Integral', 'Enrique', 'Pereira', 'M'],
            ['Orientación', 'Educación Integral', 'Lucía', 'Castillo', 'F'],
            ['Orientación', 'Educación Integral', 'Carolina', 'Ramos', 'F'],
        ];

        $docentesPlantilla = [];
        $primerAnioId = $targetYears->first()->id;

        foreach ($docentesData as $idx => [$areaClave, $tituloClave, $nombre, $apellido, $gen]) {
            $numDoc = $idx + 1;
            $cedula = 'V-' . (21000000 + $numDoc);
            $email = "docente.mppe.{$numDoc}@liceo.edu.ve";
            $generoId = ($gen === 'M') ? $generoM : $generoF;

            $persona = Persona::firstOrCreate(
                ['numero_documento' => $cedula],
                [
                    'primer_nombre' => $nombre,
                    'primer_apellido' => $apellido,
                    'fecha_nacimiento' => '1985-05-15',
                    'direccion' => 'Comunidad Iribarren',
                    'email' => $email,
                    'telefono' => '04121234567',
                    'genero_id' => $generoId,
                    'tipo_documento_id' => $tipoDoc,
                    'prefijo_id' => $prefijo,
                    'localidad_id' => $localidad,
                    'status' => true,
                ]
            );

            $docente = Docente::firstOrCreate(
                ['persona_id' => $persona->id],
                [
                    'codigo' => 'DOC-' . (21000000 + $numDoc),
                    'dependencia' => 'Liceo General Juan Guillermo Iribarren',
                    'horas_academicas' => 36,
                    'anio_escolar_id' => $primerAnioId,
                    'status' => true,
                ]
            );
            $docente->update(['status' => true]);

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => "{$nombre} {$apellido}",
                    'password' => Hash::make('12345678'),
                    'persona_id' => $persona->id,
                    'rol_principal' => 'Docente',
                    'activo' => true,
                    'debe_cambiar_password' => false,
                    'email_verified_at' => now(),
                ]
            );
            if (method_exists($user, 'syncRoles')) {
                $user->syncRoles(['Docente']);
            }

            $titulo = $titulosMap[$tituloClave] ?? null;
            $detalleEstudio = null;
            if ($titulo) {
                $detalleEstudio = DetalleDocenteEstudio::firstOrCreate(
                    [
                        'docente_id' => $docente->id,
                        'estudios_id' => $titulo->id,
                    ],
                    ['status' => true]
                );
            }

            $afModel = AreaFormacion::where('nombre_area_formacion', 'LIKE', "%{$areaClave}%")->first();
            $areaId = $afModel?->id;

            $docentesPlantilla[] = [
                'docente' => $docente,
                'detalle_estudio' => $detalleEstudio,
                'area_id' => $areaId,
            ];
        }

        // 7. Poblar cargas académicas para CADA año escolar destino
        $pensumVigenteId = \App\Models\Pensum::whereNull('anio_fin')
            ->where('status', true)
            ->orderByDesc('anio_inicio')
            ->value('id');
        $grados = Grado::where('status', true)->with('gradoAreaFormacion.area_formacion')->get();
        $totalCargasCreadas = 0;

        // Limpiar cargas académicas previas de los años destino y luego los DocenteAreaGrado huérfanos
        // para que seeders posteriores (como CargaAcademicaTS0Seeder) no re-generen cargas sobrecargadas
        $calendariosIds = [];
        foreach ($targetYears as $anioItem) {
            $calendarioAnio = CalendarioAcademico::firstOrCreate(
                ['anio_escolar_id' => $anioItem->id],
                [
                    'estado' => 'confirmado',
                    'fecha_confirmacion' => now(),
                ]
            );
            $calendariosIds[$anioItem->id] = $calendarioAnio->id;
        }

        CargaAcademica::whereIn('calendario_academico_id', array_values($calendariosIds))
            ->whereNull('grupo_estable_id')
            ->delete();

        $dagsEnUso = CargaAcademica::whereNotNull('docente_area_grado_id')
            ->pluck('docente_area_grado_id')
            ->all();

        DocenteAreaGrado::where('tipo_asignacion', 'area')
            ->when(!empty($dagsEnUso), fn($q) => $q->whereNotIn('id', $dagsEnUso))
            ->delete();

        foreach ($targetYears as $anioItem) {

            $docentesPorArea = [];
            foreach ($docentesPlantilla as $p) {
                $docentesPorArea[$p['area_id']][] = [
                    'docente' => $p['docente'],
                    'detalle_estudio' => $p['detalle_estudio'],
                    'bloques_actuales' => 0,
                ];
            }

            $cargasEsteAnio = 0;

            foreach ($seccionesActivas as $seccion) {
                $grado = $grados->firstWhere('id', $seccion->grado_id);
                if (!$grado) {
                    continue;
                }

                $pensumSeccionId = $seccion->pensum_id ?? $pensumVigenteId;
                $gafsGrado = $pensumSeccionId
                    ? $grado->gradoAreaFormacion->where('pensum_id', $pensumSeccionId)
                    : $grado->gradoAreaFormacion;
                if ($gafsGrado->isEmpty()) {
                    $gafsGrado = $grado->gradoAreaFormacion;
                }
                $materiasRequeridas = $gafsGrado->pluck('area_formacion')->filter();
                if ($materiasRequeridas->isEmpty()) {
                    $materiasRequeridas = AreaFormacion::where('status', true)->get();
                }

                foreach ($materiasRequeridas as $area) {
                    $bloquesMateria = (int) ($area->bloques_semanales ?? 2);
                    if ($bloquesMateria <= 0) {
                        $bloquesMateria = 2;
                    }

                    if (!isset($docentesPorArea[$area->id])) {
                        $docentesPorArea[$area->id] = [];
                    }
                    $candidatos = &$docentesPorArea[$area->id];
                    $docenteAsignado = null;
                    $detalleEstudioAsignado = null;

                    if (!empty($candidatos)) {
                        usort($candidatos, fn($a, $b) => $a['bloques_actuales'] <=> $b['bloques_actuales']);

                        foreach ($candidatos as &$cand) {
                            if (($cand['bloques_actuales'] + $bloquesMateria) <= 16) {
                                $docenteAsignado = $cand['docente'];
                                $detalleEstudioAsignado = $cand['detalle_estudio'];
                                $cand['bloques_actuales'] += $bloquesMateria;
                                break;
                            }
                        }
                        unset($cand);
                    }

                    // Fallback 1: Cualquier docente del área hasta 18 bloques
                    if (!$docenteAsignado && !empty($candidatos)) {
                        foreach ($candidatos as &$cand) {
                            if (($cand['bloques_actuales'] + $bloquesMateria) <= 18) {
                                $docenteAsignado = $cand['docente'];
                                $detalleEstudioAsignado = $cand['detalle_estudio'];
                                $cand['bloques_actuales'] += $bloquesMateria;
                                break;
                            }
                        }
                        unset($cand);
                    }

                    // Fallback 2: Docente de cualquier otra área hasta 18 bloques
                    if (!$docenteAsignado) {
                        foreach ($docentesPorArea as &$grupo) {
                            if (!is_array($grupo)) {
                                continue;
                            }
                            foreach ($grupo as &$cand) {
                                if (($cand['bloques_actuales'] + $bloquesMateria) <= 18) {
                                    $docenteAsignado = $cand['docente'];
                                    $detalleEstudioAsignado = $cand['detalle_estudio'];
                                    $cand['bloques_actuales'] += $bloquesMateria;
                                    break 2;
                                }
                            }
                        }
                        unset($grupo, $cand);
                    }

                    if ($docenteAsignado) {
                        $calendarioItem = CalendarioAcademico::firstOrCreate(
                            ['anio_escolar_id' => $anioItem->id],
                            [
                                'estado' => 'confirmado',
                                'fecha_confirmacion' => now(),
                            ]
                        );

                        $gsItem = GradoSeccion::firstOrCreate(
                            [
                                'grado_id' => $seccion->grado_id,
                                'seccion_id' => $seccion->id,
                            ],
                            ['status' => true]
                        );

                        $dagItem = null;
                        if ($detalleEstudioAsignado) {
                            $areaEstudio = AreaEstudioRealizado::where('area_formacion_id', $area->id)
                                ->where('estudios_id', $detalleEstudioAsignado->estudios_id)
                                ->first();

                            if (!$areaEstudio) {
                                $areaEstudio = AreaEstudioRealizado::firstOrCreate(
                                    [
                                        'area_formacion_id' => $area->id,
                                        'estudios_id' => $detalleEstudioAsignado->estudios_id,
                                    ],
                                    ['status' => true]
                                );
                            }

                            $dagItem = DocenteAreaGrado::updateOrCreate(
                                [
                                    'docente_estudio_realizado_id' => $detalleEstudioAsignado->id,
                                    'area_estudio_realizado_id' => $areaEstudio->id,
                                    'grado_id' => $seccion->grado_id,
                                    'seccion_id' => $seccion->id,
                                ],
                                [
                                    'tipo_asignacion' => 'area',
                                    'status' => true,
                                ]
                            );
                        }

                        CargaAcademica::updateOrCreate(
                            [
                                'calendario_academico_id' => $calendarioItem->id,
                                'docente_id' => $docenteAsignado->id,
                                'area_formacion_id' => $area->id,
                                'grado_seccion_id' => $gsItem->id,
                                'grupo_estable_id' => null,
                            ],
                            [
                                'tipo' => TipoAsignacionNota::Area,
                                'docente_area_grado_id' => $dagItem?->id,
                                'activa' => true,
                                'sincronizada_at' => now(),
                            ]
                        );

                        $cargasEsteAnio++;
                    }
                }
            }

            $totalCargasCreadas += $cargasEsteAnio;
            $this->command?->info("  - Año ID {$anioItem->id} ({$anioItem->status}): {$cargasEsteAnio} cargas académicas verificadas.");
        }

        $this->command?->info("✓ CargaAcademicaSeeder completado con éxito:");
        $this->command?->info("  - Total años poblados: " . $targetYears->count());
        $this->command?->info("  - Secciones atendidas: " . $seccionesActivas->count());
        $this->command?->info("  - Total cargas académicas: {$totalCargasCreadas}");
        $this->command?->info("  - Docentes registrados con títulos: " . count($docentesPlantilla));
    }
}
