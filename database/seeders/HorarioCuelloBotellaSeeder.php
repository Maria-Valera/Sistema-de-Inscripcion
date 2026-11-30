<?php

namespace Database\Seeders;

use App\Enums\Dia;
use App\Enums\EstadoCalendario;
use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\AreaFormacionPosicion;
use App\Models\Aula;
use App\Models\BloqueReservado;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionHorario;
use App\Models\Docente;
use App\Models\DocenteIndisponibilidad;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\GrupoEstable;
use App\Models\HorarioAsignacion;
use App\Models\Inscripcion;
use App\Models\Localidad;
use App\Models\Persona;
use App\Models\RecesoHorario;
use App\Models\RepresentanteLegal;
use App\Models\Seccion;
use App\Models\seccion_aula;
use App\Models\TipoDocumento;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HorarioCuelloBotellaSeeder extends Seeder
{
    /**
     * Identificadores únicos para rollback e idempotencia
     */
    public const DOCENTES_PREFIX = 'DOC-CUELLO-';
    public const ESTUDIANTES_DOC_PREFIX = 'V-880000';
    public const GRUPO_ESTABLE_CODIGO = 'GE-MUSICA';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command?->info('================================================================');
        $this->command?->info('  Iniciando Seeder de Escenario con Cuellos de Botella (Horario)');
        $this->command?->info('================================================================');

        // Limpieza controlada previa para garantizar idempotencia total
        $this->down();

        // ---------------------------------------------------------------------
        // 0. AÑO ESCOLAR Y CALENDARIO ACADÉMICO (Fijado al periodo 2026-2027)
        // ---------------------------------------------------------------------
        $anio = AnioEscolar::where('inicio_anio_escolar', 'like', '2026%')->first()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first()
            ?? AnioEscolar::latest('id')->first();

        if (!$anio) {
            $anio = AnioEscolar::create([
                'inicio_anio_escolar' => '2026-09-01',
                'cierre_anio_escolar' => '2027-07-31',
                'status' => 'Activo',
            ]);
            $this->command?->info("Año escolar creado: ID {$anio->id}");
        } else {
            // Asegurar que el año 2026-2027 esté marcado como Activo
            if ($anio->status !== 'Activo') {
                AnioEscolar::where('status', 'Activo')->update(['status' => 'Inactivo']);
                $anio->update(['status' => 'Activo']);
            }
            $this->command?->info("Reutilizando Año escolar: ID {$anio->id} ({$anio->inicio_anio_escolar?->format('Y')} - {$anio->cierre_anio_escolar?->format('Y')}) [{$anio->status}]");
        }

        $calendario = CalendarioAcademico::firstOrCreate(
            ['anio_escolar_id' => $anio->id],
            [
                'estado' => EstadoCalendario::Confirmado,
                'fecha_confirmacion' => now()->toDateString(),
            ]
        );
        $this->command?->info("Calendario Académico confirmado: ID {$calendario->id}");

        // ---------------------------------------------------------------------
        // 1. CONFIGURACIÓN DE HORARIO
        // ---------------------------------------------------------------------
        $config = ConfiguracionHorario::first() ?? new ConfiguracionHorario();
        $config->hora_inicio = '07:00:00';
        $config->numero_bloques = 6;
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
            'despues_de_bloque' => 4,
            'duracion_min' => 20,
        ]);
        $this->command?->info('1. Configuración de horario: 6 bloques de 45 min, inicio 07:00, recesos en bloques 2 y 4 (20 min).');

        // ---------------------------------------------------------------------
        // 2. AULAS (4 requeridas)
        // ---------------------------------------------------------------------
        $aula101 = Aula::updateOrCreate(
            ['nombre_aula' => 'Aula 101'],
            ['tipo_aula' => 'Aula Regular', 'capacidad_maxima' => 35, 'status' => true]
        );
        $aula102 = Aula::updateOrCreate(
            ['nombre_aula' => 'Aula 102'],
            ['tipo_aula' => 'Aula Regular', 'capacidad_maxima' => 35, 'status' => true]
        );
        $labCiencias = Aula::updateOrCreate(
            ['nombre_aula' => 'Laboratorio de Ciencias'],
            ['tipo_aula' => 'Laboratorio', 'capacidad_maxima' => 30, 'status' => true]
        );
        $cancha = Aula::updateOrCreate(
            ['nombre_aula' => 'Cancha Deportiva'],
            ['tipo_aula' => 'Cancha Deportiva', 'capacidad_maxima' => 60, 'status' => true]
        );
        $this->command?->info('2. Aulas verificadas/creadas: Aula 101, Aula 102, Laboratorio de Ciencias, Cancha Deportiva.');

        // ---------------------------------------------------------------------
        // 3. GRADOS Y SECCIONES
        // ---------------------------------------------------------------------
        $grado1 = Grado::firstOrCreate(
            ['numero_grado' => '1'],
            ['status' => true, 'capacidad_max' => 100, 'max_seccion' => 5, 'min_seccion' => 1]
        );
        $grado2 = Grado::firstOrCreate(
            ['numero_grado' => '2'],
            ['status' => true, 'capacidad_max' => 100, 'max_seccion' => 30, 'min_seccion' => 25]
        );

        $sec1A = Seccion::firstOrCreate(['nombre' => 'A', 'grado_id' => $grado1->id], ['cantidad_actual' => 0, 'status' => true]);
        $sec1B = Seccion::firstOrCreate(['nombre' => 'B', 'grado_id' => $grado1->id], ['cantidad_actual' => 0, 'status' => true]);
        $sec2A = Seccion::firstOrCreate(['nombre' => 'A', 'grado_id' => $grado2->id], ['cantidad_actual' => 0, 'status' => true]);
        $sec2B = Seccion::firstOrCreate(['nombre' => 'B', 'grado_id' => $grado2->id], ['cantidad_actual' => 0, 'status' => true]);

        $gs1A = GradoSeccion::firstOrCreate(['grado_id' => $grado1->id, 'seccion_id' => $sec1A->id], ['status' => true]);
        $gs1B = GradoSeccion::firstOrCreate(['grado_id' => $grado1->id, 'seccion_id' => $sec1B->id], ['status' => true]);
        $gs2A = GradoSeccion::firstOrCreate(['grado_id' => $grado2->id, 'seccion_id' => $sec2A->id], ['status' => true]);
        $gs2B = GradoSeccion::firstOrCreate(['grado_id' => $grado2->id, 'seccion_id' => $sec2B->id], ['status' => true]);

        // Secciones comparten aulas regulares
        seccion_aula::updateOrCreate(['id_seccion' => $sec1A->id], ['id_aula' => $aula101->id_aula, 'status' => true]);
        seccion_aula::updateOrCreate(['id_seccion' => $sec1B->id], ['id_aula' => $aula102->id_aula, 'status' => true]);
        seccion_aula::updateOrCreate(['id_seccion' => $sec2A->id], ['id_aula' => $aula101->id_aula, 'status' => true]);
        seccion_aula::updateOrCreate(['id_seccion' => $sec2B->id], ['id_aula' => $aula102->id_aula, 'status' => true]);
        $this->command?->info('3. Grados y Secciones vinculados (1A y 2A comparten Aula 101, 1B y 2B comparten Aula 102).');

        // ---------------------------------------------------------------------
        // 4. ÁREAS DE FORMACIÓN
        // ---------------------------------------------------------------------
        $areaMat = AreaFormacion::where('nombre_area_formacion', 'like', '%Matemática%')->first()
            ?? AreaFormacion::create(['nombre_area_formacion' => 'Matemáticas', 'siglas' => 'MAT', 'status' => true]);
        $areaMat->update(['bloques_semanales' => 3, 'aula_id' => null, 'status' => true]);

        $areaCas = AreaFormacion::where('nombre_area_formacion', 'like', '%Castellano%')->first()
            ?? AreaFormacion::create(['nombre_area_formacion' => 'Castellano', 'siglas' => 'CAS', 'status' => true]);
        $areaCas->update(['bloques_semanales' => 3, 'aula_id' => null, 'status' => true]);

        $areaIng = AreaFormacion::where('nombre_area_formacion', 'like', '%Inglés%')->first()
            ?? AreaFormacion::create(['nombre_area_formacion' => 'Inglés', 'siglas' => 'ING', 'status' => true]);
        $areaIng->update(['bloques_semanales' => 3, 'aula_id' => null, 'status' => true]);

        $areaCN = AreaFormacion::where('nombre_area_formacion', 'like', '%Ciencias Naturales%')->first()
            ?? AreaFormacion::create(['nombre_area_formacion' => 'Ciencias Naturales', 'siglas' => 'CN', 'status' => true]);
        $areaCN->update(['bloques_semanales' => 4, 'aula_id' => $labCiencias->id_aula, 'status' => true]);

        $areaEF = AreaFormacion::where('nombre_area_formacion', 'like', '%Educación Física%')->first()
            ?? AreaFormacion::create(['nombre_area_formacion' => 'Educación Física', 'siglas' => 'EF', 'status' => true]);
        $areaEF->update(['bloques_semanales' => 2, 'aula_id' => null, 'status' => true]);

        $areaGHC = AreaFormacion::where('nombre_area_formacion', 'like', '%Geografía%')->first()
            ?? AreaFormacion::create(['nombre_area_formacion' => 'Geografía, Historia y Ciudadanía', 'siglas' => 'GHC', 'status' => true]);
        $areaGHC->update(['bloques_semanales' => 2, 'aula_id' => null, 'status' => true]);

        foreach ([$areaMat, $areaCas, $areaIng, $areaCN, $areaEF, $areaGHC] as $area) {
            foreach ([$grado1, $grado2] as $g) {
                DB::table('grado_area_formacions')->updateOrInsert(
                    ['grado_id' => $g->id, 'area_formacion_id' => $area->id],
                    ['codigo' => "{$g->numero_grado}-{$area->siglas}", 'status' => true, 'updated_at' => now()]
                );
            }
        }
        $this->command?->info('4. Áreas de formación configuradas con sus bloques semanales y aulas especializadas.');

        // ---------------------------------------------------------------------
        // 5. DOCENTES (5 docentes con cargas desbalanceadas)
        // ---------------------------------------------------------------------
        $tipoDoc = TipoDocumento::first()?->id ?? 1;
        $generoM = Genero::where('genero', 'like', '%Masc%')->value('id') ?? 1;
        $generoF = Genero::where('genero', 'like', '%Fem%')->value('id') ?? 2;
        $localidad = Localidad::first()?->id ?? 1;

        $docentesConfig = [
            'A' => ['nombre' => 'Carlos', 'apellido' => 'Mendoza (Docente A)', 'cedula' => 'V-99000001', 'genero' => $generoM],
            'B' => ['nombre' => 'Beatriz', 'apellido' => 'Paredes (Docente B)', 'cedula' => 'V-99000002', 'genero' => $generoF],
            'C' => ['nombre' => 'César', 'apellido' => 'Gómez (Docente C)', 'cedula' => 'V-99000003', 'genero' => $generoM],
            'D' => ['nombre' => 'Daniel', 'apellido' => 'Ríos (Docente D)', 'cedula' => 'V-99000004', 'genero' => $generoM],
            'E' => ['nombre' => 'Elena', 'apellido' => 'Salazar (Docente E)', 'cedula' => 'V-99000005', 'genero' => $generoF],
        ];

        $docentes = [];
        foreach ($docentesConfig as $key => $dData) {
            $persona = Persona::updateOrCreate(
                ['numero_documento' => $dData['cedula']],
                [
                    'primer_nombre' => $dData['nombre'],
                    'primer_apellido' => $dData['apellido'],
                    'tipo_documento_id' => $tipoDoc,
                    'genero_id' => $dData['genero'],
                    'localidad_id' => $localidad,
                    'fecha_nacimiento' => '1985-06-15',
                    'direccion' => 'Barquisimeto, Lara',
                    'email' => "docente_{$key}@liceoiribarren.edu.ve",
                    'telefono' => '0414000000' . $key,
                    'status' => true,
                ]
            );

            $docentes[$key] = Docente::updateOrCreate(
                ['codigo' => self::DOCENTES_PREFIX . $key],
                [
                    'persona_id' => $persona->id,
                    'anio_escolar_id' => $anio->id,
                    'dependencia' => 'Liceo General Juan Guillermo Iribarren',
                    'horas_academicas' => 36, // Tope de 18 bloques en el generador
                    'status' => true,
                ]
            );
        }

        // Cargas académicas
        $cargasPlan = [
            // Docente A: Matemáticas (4 cargas -> 20 bloques/sem) -> SOBRECARGADO
            ['docente' => $docentes['A'], 'area' => $areaMat, 'gs' => $gs1A],
            ['docente' => $docentes['A'], 'area' => $areaMat, 'gs' => $gs1B],
            ['docente' => $docentes['A'], 'area' => $areaMat, 'gs' => $gs2A],
            ['docente' => $docentes['A'], 'area' => $areaMat, 'gs' => $gs2B],

            // Docente B: Castellano (4 cargas -> 20 bloques/sem) -> SOBRECARGADO
            ['docente' => $docentes['B'], 'area' => $areaCas, 'gs' => $gs1A],
            ['docente' => $docentes['B'], 'area' => $areaCas, 'gs' => $gs1B],
            ['docente' => $docentes['B'], 'area' => $areaCas, 'gs' => $gs2A],
            ['docente' => $docentes['B'], 'area' => $areaCas, 'gs' => $gs2B],

            // Docente C: Inglés (2 cargas -> 8 bloques/sem) -> POCAS HORAS
            ['docente' => $docentes['C'], 'area' => $areaIng, 'gs' => $gs1A],
            ['docente' => $docentes['C'], 'area' => $areaIng, 'gs' => $gs1B],

            // Docente D: CNAT (1A, 1B = 8 bloques) + EF (1A = 3 bloques) -> 11 bloques/sem -> POCAS HORAS
            ['docente' => $docentes['D'], 'area' => $areaCN, 'gs' => $gs1A],
            ['docente' => $docentes['D'], 'area' => $areaCN, 'gs' => $gs1B],
            ['docente' => $docentes['D'], 'area' => $areaEF, 'gs' => $gs1A],

            // Docente E: GHC (2A = 4 bloques/sem) -> MUY POCAS HORAS
            ['docente' => $docentes['E'], 'area' => $areaGHC, 'gs' => $gs2A],
        ];

        $cargasCreadas = [];
        foreach ($cargasPlan as $item) {
            // Evitar duplicar docentes en la misma materia y sección si ya existía otra carga
            CargaAcademica::where('calendario_academico_id', $calendario->id)
                ->where('area_formacion_id', $item['area']->id)
                ->where('grado_seccion_id', $item['gs']->id)
                ->where('docente_id', '!=', $item['docente']->id)
                ->delete();

            $carga = CargaAcademica::updateOrCreate(
                [
                    'calendario_academico_id' => $calendario->id,
                    'docente_id' => $item['docente']->id,
                    'area_formacion_id' => $item['area']->id,
                    'grado_seccion_id' => $item['gs']->id,
                ],
                [
                    'tipo' => TipoAsignacionNota::Area,
                    'activa' => true,
                ]
            );
            $key = $item['docente']->id . '_' . $item['area']->id . '_' . $item['gs']->id;
            $cargasCreadas[$key] = $carga;
        }

        // Reasignar posibles secciones de Física asignadas a docentes de Castellano por fallback
        $docFisica = Docente::whereHas('persona', fn($q) => $q->where('primer_nombre', 'Héctor'))->first();
        if ($docFisica) {
            CargaAcademica::whereHas('docente.persona', fn($q) => $q->where('primer_nombre', 'Pedro'))
                ->whereHas('areaFormacion', fn($q) => $q->where('nombre_area_formacion', 'Física'))
                ->whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anio->id))
                ->update(['docente_id' => $docFisica->id]);
        }
        $this->command?->info('5. Docentes y cargas académicas creadas (desbalance deliberado para cuello de botella).');

        // ---------------------------------------------------------------------
        // 6. DISPONIBILIDAD DOCENTE (Restricciones y conflictos)
        // ---------------------------------------------------------------------
        // Docente A: prohibido martes bloque 1 y 2 (reunión de departamento)
        foreach ([1, 2] as $bloque) {
            DocenteIndisponibilidad::updateOrCreate(
                [
                    'docente_id' => $docentes['A']->id,
                    'anio_escolar_id' => $anio->id,
                    'dia' => Dia::Martes,
                    'bloque' => $bloque,
                ],
                [
                    'tipo' => 'prohibido',
                    'estado' => 'aprobada',
                    'motivo' => 'Reunión de departamento',
                ]
            );
        }

        // Docente B: no_preferente viernes bloque 6
        DocenteIndisponibilidad::updateOrCreate(
            [
                'docente_id' => $docentes['B']->id,
                'anio_escolar_id' => $anio->id,
                'dia' => Dia::Viernes,
                'bloque' => 6,
            ],
            [
                'tipo' => 'no_preferente',
                'estado' => 'aprobada',
                'motivo' => 'No preferente viernes bloque 6',
            ]
        );

        // Docente C: prohibido lunes completo (bloques 1 a 6)
        for ($b = 1; $b <= 6; $b++) {
            DocenteIndisponibilidad::updateOrCreate(
                [
                    'docente_id' => $docentes['C']->id,
                    'anio_escolar_id' => $anio->id,
                    'dia' => Dia::Lunes,
                    'bloque' => $b,
                ],
                [
                    'tipo' => 'prohibido',
                    'estado' => 'aprobada',
                    'motivo' => 'Solo trabaja de martes a viernes',
                ]
            );
        }

        // Docente E: prohibido viernes bloque 5 y 6
        foreach ([5, 6] as $bloque) {
            DocenteIndisponibilidad::updateOrCreate(
                [
                    'docente_id' => $docentes['E']->id,
                    'anio_escolar_id' => $anio->id,
                    'dia' => Dia::Viernes,
                    'bloque' => $bloque,
                ],
                [
                    'tipo' => 'prohibido',
                    'estado' => 'aprobada',
                    'motivo' => 'No disponible viernes tarde',
                ]
            );
        }
        $this->command?->info('6. Disponibilidad docente registrada con restricciones aprobadas.');

        // ---------------------------------------------------------------------
        // 7. BLOQUES RESERVADOS Y GRUPOS ESTABLES
        // ---------------------------------------------------------------------
        $grupoMusica = GrupoEstable::updateOrCreate(
            ['codigo' => self::GRUPO_ESTABLE_CODIGO],
            ['nombre_grupo_estable' => 'Grupo de Música', 'status' => true]
        );

        CargaAcademica::updateOrCreate(
            [
                'calendario_academico_id' => $calendario->id,
                'docente_id' => $docentes['C']->id,
                'grupo_estable_id' => $grupoMusica->id,
            ],
            [
                'tipo' => TipoAsignacionNota::GrupoEstable,
                'activa' => true,
            ]
        );

        $reservas = [
            ['dia' => Dia::Miercoles, 'bloque' => 5],
            ['dia' => Dia::Miercoles, 'bloque' => 6],
            ['dia' => Dia::Viernes, 'bloque' => 6],
        ];
        foreach ($reservas as $res) {
            BloqueReservado::firstOrCreate([
                'anio_escolar_id' => $anio->id,
                'dia' => $res['dia'],
                'bloque' => $res['bloque'],
            ]);
        }
        $this->command?->info('7. Bloques reservados creados (Miércoles 5 y 6, Viernes 6) y Grupo de Música vinculado.');

        // ---------------------------------------------------------------------
        // 8. AREA_FORMACION_POSICIONES
        // ---------------------------------------------------------------------
        // Educación Física: prohibido bloques 1 y 2 (no a primera hora)
        for ($d = 1; $d <= 5; $d++) {
            foreach ([1, 2] as $bloque) {
                AreaFormacionPosicion::updateOrCreate(
                    [
                        'area_formacion_id' => $areaEF->id,
                        'grado_id' => null,
                        'dia' => $d,
                        'bloque' => $bloque,
                    ],
                    [
                        'tipo' => 'prohibido',
                    ]
                );
            }
        }

        // Matemáticas: no_preferente_fuerte bloque 6
        for ($d = 1; $d <= 5; $d++) {
            AreaFormacionPosicion::updateOrCreate(
                [
                    'area_formacion_id' => $areaMat->id,
                    'grado_id' => null,
                    'dia' => $d,
                    'bloque' => 6,
                ],
                [
                    'tipo' => 'no_preferente_fuerte',
                ]
            );
        }
        $this->command?->info('8. Reglas pedagógicas de posiciones de materia registradas (EF y Matemáticas).');

        // ---------------------------------------------------------------------
        // 9. HORARIO_ASIGNACIONES (Asignaciones manuales con fijada = true)
        // ---------------------------------------------------------------------
        // Limpiar cualquier asignación preexistente en estas celdas fijadas para evitar choques
        HorarioAsignacion::where('anio_escolar_id', $anio->id)
            ->where(function ($q) use ($aula101, $aula102, $labCiencias) {
                $q->where(fn($sub) => $sub->where('dia', Dia::Lunes->value)->where('bloque', 1)->where('aula_id', $aula101->id_aula))
                  ->orWhere(fn($sub) => $sub->where('dia', Dia::Lunes->value)->where('bloque', 2)->where('aula_id', $aula102->id_aula))
                  ->orWhere(fn($sub) => $sub->where('dia', Dia::Martes->value)->where('bloque', 3)->where('aula_id', $labCiencias->id_aula));
            })->delete();

        // Matemáticas 1A - Lunes Bloque 1 (Docente A, Aula 101) fijada
        $cargaMat1A = $cargasCreadas[$docentes['A']->id . '_' . $areaMat->id . '_' . $gs1A->id];
        HorarioAsignacion::updateOrCreate(
            [
                'anio_escolar_id' => $anio->id,
                'carga_academica_id' => $cargaMat1A->id,
                'dia' => Dia::Lunes->value,
                'bloque' => 1,
            ],
            [
                'aula_id' => $aula101->id_aula,
                'fijada' => true,
                'conflicto_manual' => false,
            ]
        );

        // Castellano 1B - Lunes Bloque 2 (Docente B, Aula 102) fijada
        $cargaCas1B = $cargasCreadas[$docentes['B']->id . '_' . $areaCas->id . '_' . $gs1B->id];
        HorarioAsignacion::updateOrCreate(
            [
                'anio_escolar_id' => $anio->id,
                'carga_academica_id' => $cargaCas1B->id,
                'dia' => Dia::Lunes->value,
                'bloque' => 2,
            ],
            [
                'aula_id' => $aula102->id_aula,
                'fijada' => true,
                'conflicto_manual' => false,
            ]
        );

        // Ciencias Naturales 1A - Martes Bloque 3 (Docente D, Lab Ciencias) fijada
        $cargaCN1A = $cargasCreadas[$docentes['D']->id . '_' . $areaCN->id . '_' . $gs1A->id];
        HorarioAsignacion::updateOrCreate(
            [
                'anio_escolar_id' => $anio->id,
                'carga_academica_id' => $cargaCN1A->id,
                'dia' => Dia::Martes->value,
                'bloque' => 3,
            ],
            [
                'aula_id' => $labCiencias->id_aula,
                'fijada' => true,
                'conflicto_manual' => false,
            ]
        );
        $this->command?->info('9. Asignaciones fijadas de prueba creadas (3 bloques con fijada = true).');

        // ---------------------------------------------------------------------
        // 10. INSCRIPCIONES DE PRUEBA (20 estudiantes distribuidos en las 4 secciones)
        // ---------------------------------------------------------------------
        $repLegal = RepresentanteLegal::first();
        $seccionesDistribucion = [
            $sec1A, $sec1A, $sec1A, $sec1A, $sec1A, // 5 en 1A
            $sec1B, $sec1B, $sec1B, $sec1B, $sec1B, // 5 en 1B
            $sec2A, $sec2A, $sec2A, $sec2A, $sec2A, // 5 en 2A
            $sec2B, $sec2B, $sec2B, $sec2B, $sec2B, // 5 en 2B
        ];

        for ($i = 1; $i <= 20; $i++) {
            $numDoc = self::ESTUDIANTES_DOC_PREFIX . sprintf('%02d', $i);
            $seccionAsignada = $seccionesDistribucion[$i - 1];

            $personaEstudiante = Persona::updateOrCreate(
                ['numero_documento' => $numDoc],
                [
                    'primer_nombre' => 'Estudiante ' . sprintf('%02d', $i),
                    'primer_apellido' => 'CuelloBotella',
                    'tipo_documento_id' => $tipoDoc,
                    'genero_id' => ($i % 2 === 0) ? $generoF : $generoM,
                    'localidad_id' => $localidad,
                    'fecha_nacimiento' => '2012-03-20',
                    'direccion' => 'Comunidad Iribarren, Barquisimeto',
                    'status' => true,
                ]
            );

            $alumno = Alumno::updateOrCreate(
                ['persona_id' => $personaEstudiante->id],
                [
                    'talla_zapato' => '38',
                    'peso' => 45,
                    'estatura' => 1.55,
                    'status' => 'Activo',
                ]
            );

            Inscripcion::updateOrCreate(
                [
                    'anio_escolar_id' => $anio->id,
                    'alumno_id' => $alumno->id,
                ],
                [
                    'grado_id' => $seccionAsignada->grado_id,
                    'seccion_id' => $seccionAsignada->id,
                    'representante_legal_id' => $repLegal?->id,
                    'tipo_inscripcion' => 'nuevo_ingreso',
                    'documentos' => ['partida_nacimiento', 'copia_cedula_representante'],
                    'estado_documentos' => 'Completo',
                    'observaciones' => 'Estudiante de prueba para cuadrante de horario',
                    'acepta_normas_contrato' => true,
                    'status' => 'Activo',
                ]
            );
        }

        // Actualizar ocupación en secciones
        $sec1A->update(['cantidad_actual' => 5]);
        $sec1B->update(['cantidad_actual' => 5]);
        $sec2A->update(['cantidad_actual' => 5]);
        $sec2B->update(['cantidad_actual' => 5]);
        $this->command?->info('10. 20 inscripciones de prueba generadas (5 alumnos por sección con ocupación visible).');

        // ---------------------------------------------------------------------
        // RESUMEN Y REPORTES DE CUELLOS DE BOTELLA EN CONSOLA
        // ---------------------------------------------------------------------
        $this->command?->newLine();
        $this->command?->info('================================================================');
        $this->command?->info('         RESUMEN DE CUELLOS DE BOTELLA GENERADOS                ');
        $this->command?->info('================================================================');

        $this->command?->warn('Docentes sobrecargados (> 18 bloques/sem): Docente A (20), Docente B (20)');
        $this->command?->warn('Docentes con pocas horas (< 8 bloques/sem): Docente C (8), Docente E (4)');
        $this->command?->warn('Aulas con más demanda que bloques disponibles: Aula 101 (usada por 1A y 2A = 2 secciones × 6 bloques = 12 bloques potenciales en 6 bloques disponibles → CONFLICTO)');
        $this->command?->warn('Aulas con más demanda que bloques disponibles: Aula 102 (usada por 1B y 2B = 2 secciones × 6 bloques = 12 bloques potenciales en 6 bloques disponibles → CONFLICTO)');
        $this->command?->info('Bloques reservados: Miércoles 5, Miércoles 6, Viernes 6');
        $this->command?->info('Restricciones docentes activas:');
        $this->command?->line('  - Docente A: Prohibido Martes bloques 1 y 2 (Reunión)');
        $this->command?->line('  - Docente B: No preferente Viernes bloque 6');
        $this->command?->line('  - Docente C: Prohibido Lunes completo (Bloques 1 al 6)');
        $this->command?->line('  - Docente E: Prohibido Viernes bloques 5 y 6');
        $this->command?->newLine();
    }

    /**
     * Limpia y revierte todos los datos generados por este seeder.
     */
    public function down(): void
    {
        // 1. Eliminar asignaciones manuales vinculadas a las cargas creadas
        $docentesIds = Docente::where('codigo', 'like', self::DOCENTES_PREFIX . '%')->pluck('id');
        $cargasIds = CargaAcademica::whereIn('docente_id', $docentesIds)->pluck('id');

        HorarioAsignacion::whereIn('carga_academica_id', $cargasIds)->delete();

        // 2. Eliminar cargas académicas
        CargaAcademica::whereIn('id', $cargasIds)->delete();
        $grupoMusica = GrupoEstable::where('codigo', self::GRUPO_ESTABLE_CODIGO)->first();
        if ($grupoMusica) {
            CargaAcademica::where('grupo_estable_id', $grupoMusica->id)->delete();
        }

        // 3. Eliminar restricciones de disponibilidad docente
        DocenteIndisponibilidad::whereIn('docente_id', $docentesIds)->delete();

        // 4. Eliminar bloques reservados de prueba
        $anio = AnioEscolar::where('inicio_anio_escolar', 'like', '2026%')->first()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first()
            ?? AnioEscolar::latest('id')->first();
        if ($anio) {
            BloqueReservado::where('anio_escolar_id', $anio->id)
                ->where(function ($q) {
                    $q->where(fn($sub) => $sub->where('dia', Dia::Miercoles)->whereIn('bloque', [5, 6]))
                      ->orWhere(fn($sub) => $sub->where('dia', Dia::Viernes)->where('bloque', 6));
                })->delete();
        }

        // 5. Eliminar reglas pedagógicas creadas por este seeder
        $areaEF = AreaFormacion::where('nombre_area_formacion', 'like', '%Educación Física%')->first();
        if ($areaEF) {
            AreaFormacionPosicion::where('area_formacion_id', $areaEF->id)->whereIn('bloque', [1, 2])->delete();
        }
        $areaMat = AreaFormacion::where('nombre_area_formacion', 'like', '%Matemática%')->first();
        if ($areaMat) {
            AreaFormacionPosicion::where('area_formacion_id', $areaMat->id)->where('bloque', 6)->delete();
        }

        // 6. Eliminar estudiantes de prueba y sus inscripciones
        $personasEstudiantes = Persona::where('numero_documento', 'like', self::ESTUDIANTES_DOC_PREFIX . '%')->get();
        foreach ($personasEstudiantes as $pEst) {
            $alumno = Alumno::where('persona_id', $pEst->id)->first();
            if ($alumno) {
                Inscripcion::where('alumno_id', $alumno->id)->forceDelete();
                $alumno->delete();
            }
            $pEst->delete();
        }

        // 7. Eliminar docentes y personas creadas
        $personasDocentes = Persona::whereIn('id', Docente::whereIn('id', $docentesIds)->pluck('persona_id'))->get();
        Docente::whereIn('id', $docentesIds)->delete();
        foreach ($personasDocentes as $pDoc) {
            $pDoc->delete();
        }

        // 8. Eliminar grupo estable de prueba
        if ($grupoMusica) {
            $grupoMusica->delete();
        }
    }
}
