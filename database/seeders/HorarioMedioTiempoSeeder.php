<?php

namespace Database\Seeders;

use App\Enums\EstadoCalendario;
use App\Enums\TipoAsignacionNota;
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
use App\Models\HorarioAsignacion;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\seccion_aula;
use App\Models\TipoDocumento;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HorarioMedioTiempoSeeder extends Seeder
{
    public const DOCENTES_PREFIX = 'DOC-MT-';

    public function run(): void
    {
        $this->command?->info('================================================================');
        $this->command?->info('  Iniciando HorarioMedioTiempoSeeder (4 secciones, 8 docentes)');
        $this->command?->info('================================================================');

        // 1. Limpieza previa idempotente de registros DOC-MT-*
        $this->down();

        // 2. Año Escolar 2026-2027 y CalendarioAcademico activo
        $anio = AnioEscolar::where('inicio_anio_escolar', 'like', '2026%')->first()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first()
            ?? AnioEscolar::latest('id')->first();

        if (! $anio) {
            $anio = AnioEscolar::create([
                'inicio_anio_escolar' => '2026-09-01',
                'cierre_anio_escolar' => '2027-07-31',
                'status'              => 'Activo',
            ]);
        } elseif ($anio->status !== 'Activo') {
            AnioEscolar::where('status', 'Activo')->update(['status' => 'Inactivo']);
            $anio->update(['status' => 'Activo']);
        }

        $calendario = CalendarioAcademico::firstOrCreate(
            ['anio_escolar_id' => $anio->id],
            [
                'estado'             => EstadoCalendario::Confirmado,
                'fecha_confirmacion' => now()->toDateString(),
            ]
        );

        // 3. ConfiguracionHorario global: 8 x 45min, 07:00, pausa 0, bloque_fin_manana = 4, receso B2 (10 min)
        $config = ConfiguracionHorario::first() ?? new ConfiguracionHorario();
        $config->hora_inicio = '07:00:00';
        $config->numero_bloques = 8;
        $config->duracion_bloque_min = 45;
        $config->minutos_entre_bloques = 0;
        $config->bloque_fin_manana = 4;
        $config->save();

        if ($config->recesos()->count() === 0) {
            $config->recesos()->create([
                'despues_de_bloque' => 2,
                'duracion_min'      => 10,
            ]);
        }

        // 4. Reutilizar las 4 secciones: 1er Año A,B y 2do Año A,B
        $grado1 = Grado::firstOrCreate(
            ['numero_grado' => '1'],
            ['status' => true, 'capacidad_max' => 150, 'max_seccion' => 5, 'min_seccion' => 1]
        );
        $grado2 = Grado::firstOrCreate(
            ['numero_grado' => '2'],
            ['status' => true, 'capacidad_max' => 150, 'max_seccion' => 5, 'min_seccion' => 1]
        );

        $seccionesTarget = [];
        foreach (['1' => $grado1, '2' => $grado2] as $numGrado => $grado) {
            foreach (['A', 'B'] as $letra) {
                $seccion = Seccion::where('grado_id', $grado->id)
                    ->where('nombre', $letra)
                    ->where('status', true)
                    ->orderBy('id')
                    ->first()
                    ?? Seccion::create([
                        'nombre'          => $letra,
                        'grado_id'        => $grado->id,
                        'cantidad_actual' => 0,
                        'status'          => true,
                    ]);

                $gs = GradoSeccion::firstOrCreate(
                    ['grado_id' => $grado->id, 'seccion_id' => $seccion->id],
                    ['status' => true]
                );

                $seccionesTarget[] = [
                    'label'   => "{$numGrado}{$letra}",
                    'grado'   => $grado,
                    'seccion' => $seccion,
                    'gs'      => $gs,
                ];
            }
        }

        // Asegurar aulas regulares asignadas por seccion_aula si alguna sección no tiene (reutilizando existentes)
        $aulasRegulares = Aula::where('status', true)
            ->where('tipo_aula', 'like', '%Regular%')
            ->orderBy('id_aula')
            ->get();

        if ($aulasRegulares->isEmpty()) {
            $aulasRegulares = Aula::where('status', true)->orderBy('id_aula')->get();
        }

        if ($aulasRegulares->isEmpty()) {
            foreach (['Aula 101', 'Aula 102', 'Aula 103', 'Aula 104', 'Aula 105', 'Aula 106', 'Aula 107', 'Aula 108'] as $nombreAula) {
                $aulasRegulares->push(Aula::firstOrCreate(
                    ['nombre_aula' => $nombreAula],
                    ['tipo_aula' => Aula::TIPO_REGULAR, 'capacidad_maxima' => 35, 'status' => true]
                ));
            }
        }

        foreach ($seccionesTarget as $idx => $secInfo) {
            $tieneAula = seccion_aula::where('id_seccion', $secInfo['seccion']->id)->where('status', true)->exists();
            if (! $tieneAula && $aulasRegulares->isNotEmpty()) {
                $aula = $aulasRegulares[$idx % $aulasRegulares->count()];
                seccion_aula::updateOrCreate(
                    ['id_seccion' => $secInfo['seccion']->id],
                    ['id_aula' => $aula->id_aula, 'status' => true]
                );
            }
        }

        // 5. Resolver las 9 áreas reales del pensum sin sobrescribir bloques_semanales ni aula_id
        $areasCatalogo = [
            'MAT' => ['codigo' => '5',  'nombre' => 'Matemáticas',                        'bloques' => 4],
            'CAS' => ['codigo' => '1',  'nombre' => 'Castellano',                         'bloques' => 4],
            'ING' => ['codigo' => '7',  'nombre' => 'Inglés y otras lenguas extranjeras', 'bloques' => 4],
            'ART' => ['codigo' => '2',  'nombre' => 'Arte y Patrimonio',                  'bloques' => 4],
            'CIN' => ['codigo' => '3',  'nombre' => 'Ciencias Naturales',                 'bloques' => 4],
            'GHC' => ['codigo' => '8',  'nombre' => 'Geografía, Historia y Ciudadanía',   'bloques' => 4],
            'EDF' => ['codigo' => '6',  'nombre' => 'Educación Física',                   'bloques' => 4],
            'FSN' => ['codigo' => '12', 'nombre' => 'Formación para la Soberania Nacional', 'bloques' => 2],
            'OYC' => ['codigo' => '13', 'nombre' => 'Orientación y Convivencia',          'bloques' => 2],
        ];

        $areasPorClave = [];
        foreach ($areasCatalogo as $clave => $meta) {
            $area = AreaFormacion::where('codigo_area', $meta['codigo'])->first()
                ?? AreaFormacion::where('nombre_area_formacion', $meta['nombre'])->first()
                ?? AreaFormacion::create([
                    'nombre_area_formacion' => $meta['nombre'],
                    'codigo_area'           => $meta['codigo'],
                    'siglas'                => $clave,
                    'bloques_semanales'     => $meta['bloques'],
                    'status'                => true,
                ]);

            foreach ([$grado1, $grado2] as $g) {
                $existeMalla = DB::table('grado_area_formacions')
                    ->where('grado_id', $g->id)
                    ->where('area_formacion_id', $area->id)
                    ->exists();
                if (! $existeMalla) {
                    DB::table('grado_area_formacions')->insert([
                        'codigo'            => "{$meta['codigo']}-00{$g->numero_grado}-{$clave}",
                        'grado_id'          => $g->id,
                        'area_formacion_id' => $area->id,
                        'status'            => true,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            }

            $areasPorClave[$clave] = $area;
        }

        // 6. Crear 6 Personas y 6 Docentes DOC-MT-01..06
        $tipoDocId = TipoDocumento::first()?->id
            ?? DB::table('tipo_documentos')->insertGetId(['nombre' => 'V', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoM = Genero::where('genero', 'like', '%Masc%')->value('id')
            ?? Genero::first()?->id
            ?? DB::table('generos')->insertGetId(['genero' => 'Masculino', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoF = Genero::where('genero', 'like', '%Fem%')->value('id') ?? $generoM;

        $docentesDef = [
            '01' => [
                'cedula'       => 'V-99000010',
                'nombre'       => 'Marcos',
                'apellido'     => 'Herrera',
                'genero'       => $generoM,
                'tipo_jornada' => 'parcial_manana',
                'areas'        => ['MAT'],
            ],
            '02' => [
                'cedula'       => 'V-99000011',
                'nombre'       => 'Valeria',
                'apellido'     => 'Mendoza',
                'genero'       => $generoF,
                'tipo_jornada' => 'parcial_manana',
                'areas'        => ['CAS'],
            ],
            '03' => [
                'cedula'       => 'V-99000012',
                'nombre'       => 'Rafael',
                'apellido'     => 'Cordero',
                'genero'       => $generoM,
                'tipo_jornada' => 'parcial_tarde',
                'areas'        => ['ING'],
            ],
            '04' => [
                'cedula'       => 'V-99000013',
                'nombre'       => 'Gabriela',
                'apellido'     => 'Salazar',
                'genero'       => $generoF,
                'tipo_jornada' => 'parcial_tarde',
                'areas'        => ['ART'],
            ],
            '05' => [
                'cedula'       => 'V-99000014',
                'nombre'       => 'Andrés',
                'apellido'     => 'Quintero',
                'genero'       => $generoM,
                'tipo_jornada' => 'completo',
                'areas'        => ['CIN'],
            ],
            '06' => [
                'cedula'       => 'V-99000015',
                'nombre'       => 'Camila',
                'apellido'     => 'Navarro',
                'genero'       => $generoF,
                'tipo_jornada' => 'completo',
                'areas'        => ['GHC'],
            ],
            '07' => [
                'cedula'       => 'V-99000016',
                'nombre'       => 'Sofía',
                'apellido'     => 'Vargas',
                'genero'       => $generoF,
                'tipo_jornada' => 'completo',
                'areas'        => ['EDF'],
            ],
            '08' => [
                'cedula'       => 'V-99000017',
                'nombre'       => 'Diego',
                'apellido'     => 'Morales',
                'genero'       => $generoM,
                'tipo_jornada' => 'completo',
                'areas'        => ['FSN', 'OYC'],
            ],
        ];

        $estudioDefault = EstudiosRealizado::firstOrCreate(
            ['estudios' => 'Profesor en Educación Integral'],
            ['status' => true]
        );

        $totalCargas = 0;
        $resumenDocentes = [];

        foreach ($docentesDef as $num => $def) {
            $persona = Persona::firstOrCreate(
                ['numero_documento' => $def['cedula']],
                [
                    'primer_nombre'     => $def['nombre'],
                    'primer_apellido'   => $def['apellido'],
                    'tipo_documento_id' => $tipoDocId,
                    'genero_id'         => $def['genero'],
                    'fecha_nacimiento'  => '1986-04-12',
                    'direccion'         => 'Barquisimeto, Lara',
                    'email'             => "docente.mt{$num}@liceoiribarren.edu.ve",
                    'telefono'          => '041499000' . $num,
                    'status'            => true,
                ]
            );

            $docente = Docente::updateOrCreate(
                ['codigo' => self::DOCENTES_PREFIX . $num],
                [
                    'persona_id'       => $persona->id,
                    'anio_escolar_id'  => $anio->id,
                    'dependencia'      => 'Liceo General Juan Guillermo Iribarren',
                    'horas_academicas' => 36,
                    'tipo_jornada'     => $def['tipo_jornada'],
                    'status'           => true,
                ]
            );

            $detalleEstudio = DetalleDocenteEstudio::firstOrCreate(
                ['docente_id' => $docente->id, 'estudios_id' => $estudioDefault->id],
                ['status' => true]
            );

            $cargasDocente = 0;
            $bloquesDocente = 0;
            $nombresAreas = [];

            foreach ($def['areas'] as $claveArea) {
                $area = $areasPorClave[$claveArea];
                $nombresAreas[] = $area->nombre_area_formacion;

                $areaEstudio = AreaEstudioRealizado::firstOrCreate(
                    ['area_formacion_id' => $area->id, 'estudios_id' => $estudioDefault->id],
                    ['status' => true]
                );

                foreach ($seccionesTarget as $secInfo) {
                    $dag = DocenteAreaGrado::updateOrCreate(
                        [
                            'docente_estudio_realizado_id' => $detalleEstudio->id,
                            'area_estudio_realizado_id'    => $areaEstudio->id,
                            'grado_id'                     => $secInfo['grado']->id,
                            'seccion_id'                   => $secInfo['seccion']->id,
                        ],
                        ['status' => true]
                    );

                    // Limpiar carga previa en la misma materia + sección del año para evitar choques de docente
                    CargaAcademica::where('calendario_academico_id', $calendario->id)
                        ->where('area_formacion_id', $area->id)
                        ->where('grado_seccion_id', $secInfo['gs']->id)
                        ->where('docente_id', '!=', $docente->id)
                        ->delete();

                    CargaAcademica::updateOrCreate(
                        [
                            'calendario_academico_id' => $calendario->id,
                            'docente_id'              => $docente->id,
                            'area_formacion_id'       => $area->id,
                            'grado_seccion_id'        => $secInfo['gs']->id,
                        ],
                        [
                            'tipo'                  => TipoAsignacionNota::Area,
                            'docente_area_grado_id' => $dag->id,
                            'activa'                => true,
                            'sincronizada_at'       => now(),
                        ]
                    );

                    $cargasDocente++;
                    $totalCargas++;
                    $bloquesDocente += (int) $area->bloques_semanales;
                }
            }

            $capacidadFranja = $def['tipo_jornada'] === 'completo' ? 40 : 20;
            $porcentaje = (int) round(($bloquesDocente / $capacidadFranja) * 100);

            $resumenDocentes[] = [
                'codigo'     => self::DOCENTES_PREFIX . $num,
                'jornada'    => $def['tipo_jornada'],
                'areas'      => implode(' + ', $nombresAreas),
                'cargas'     => $cargasDocente,
                'bloques'    => $bloquesDocente,
                'capacidad'  => $capacidadFranja,
                'porcentaje' => $porcentaje,
            ];
        }

        // 7. Resumen legible en consola
        $this->command?->newLine();
        $this->command?->info('----------------------------------------------------------------');
        $this->command?->info("ConfiguracionHorario: 8 bloques x 45min | inicio 07:00 | receso B2 (10 min) | bloque_fin_manana = 4");
        $this->command?->info("Secciones: 4 (1A, 1B, 2A, 2B) | Cargas creadas: {$totalCargas}");
        $this->command?->info('----------------------------------------------------------------');
        foreach ($resumenDocentes as $r) {
            $this->command?->line(sprintf(
                '  %s (%s) -> %d cargas | %d/%d bloques (%d%%) [%s]',
                $r['codigo'],
                $r['jornada'],
                $r['cargas'],
                $r['bloques'],
                $r['capacidad'],
                $r['porcentaje'],
                $r['areas']
            ));
        }
        $this->command?->info('----------------------------------------------------------------');
    }

    public function down(): void
    {
        $docentesIds = Docente::where('codigo', 'like', self::DOCENTES_PREFIX . '%')->pluck('id');

        if ($docentesIds->isNotEmpty()) {
            $cargasIds = CargaAcademica::whereIn('docente_id', $docentesIds)->pluck('id');
            if ($cargasIds->isNotEmpty()) {
                HorarioAsignacion::whereIn('carga_academica_id', $cargasIds)->delete();
                CargaAcademica::whereIn('id', $cargasIds)->delete();
            }

            $detallesIds = DetalleDocenteEstudio::whereIn('docente_id', $docentesIds)->pluck('id');
            if ($detallesIds->isNotEmpty()) {
                DocenteAreaGrado::whereIn('docente_estudio_realizado_id', $detallesIds)->delete();
                DetalleDocenteEstudio::whereIn('id', $detallesIds)->delete();
            }

            Docente::whereIn('id', $docentesIds)->delete();
        }
    }
}
