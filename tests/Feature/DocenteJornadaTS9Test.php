<?php

namespace Tests\Feature;

use App\Enums\Dia;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\Aula;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionHorario;
use App\Models\Docente;
use App\Models\DocenteIndisponibilidad;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\HorarioAsignacion;
use App\Models\Seccion;
use App\Models\seccion_aula;
use App\Models\User;
use App\Services\GeneradorHorarioService;
use App\Services\ValidadorHorarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DocenteJornadaTS9Test extends TestCase
{
    use RefreshDatabase;

    private GeneradorHorarioService $service;
    private int $tipoDocId;
    private int $generoId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(GeneradorHorarioService::class);

        $this->tipoDocId = DB::table('tipo_documentos')->insertGetId([
            'nombre'     => 'CI',
            'status'     => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->generoId = DB::table('generos')->insertGetId([
            'genero'     => 'M',
            'status'     => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('dias_semana')->insertOrIgnore([
            ['id' => 1, 'nombre_dia' => 'Lunes', 'status' => 1],
            ['id' => 2, 'nombre_dia' => 'Martes', 'status' => 1],
            ['id' => 3, 'nombre_dia' => 'Miércoles', 'status' => 1],
            ['id' => 4, 'nombre_dia' => 'Jueves', 'status' => 1],
            ['id' => 5, 'nombre_dia' => 'Viernes', 'status' => 1],
        ]);

        for ($b = 1; $b <= 8; $b++) {
            DB::table('bloque_horarios')->insertOrIgnore([
                'id'          => $b,
                'hora_inicio' => sprintf('%02d:00:00', 6 + $b),
                'hora_fin'    => sprintf('%02d:45:00', 6 + $b),
                'status'      => 1,
            ]);
        }
    }

    private function crearEscenarioBase(?int $bloqueFinManana = null, int $numeroBloques = 8): array
    {
        $config = ConfiguracionHorario::create([
            'hora_inicio'           => '07:00:00',
            'numero_bloques'        => $numeroBloques,
            'bloque_fin_manana'     => $bloqueFinManana,
            'duracion_bloque_min'   => 90,
            'minutos_entre_bloques' => 0,
        ]);

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status'              => 'Activo',
        ]);

        $calendario = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 30, 'min_seccion' => 1, 'max_seccion' => 2, 'status' => 1]);
        $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => 1]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $grado->id, 'seccion_id' => $seccion->id]);

        $aula = Aula::create([
            'nombre_aula'      => 'Aula 101',
            'tipo_aula'        => Aula::TIPO_REGULAR,
            'capacidad_maxima' => 40,
            'status'           => 1,
        ]);
        seccion_aula::create([
            'id_seccion' => $seccion->id,
            'id_aula'    => $aula->id_aula,
            'status'     => 1,
        ]);

        return compact('config', 'anio', 'calendario', 'grado', 'seccion', 'gs', 'aula');
    }

    private function crearDocente(AnioEscolar $anio, string $cedula, ?string $tipoJornada = 'completo'): Docente
    {
        $personaId = DB::table('personas')->insertGetId([
            'primer_nombre'     => 'Docente',
            'primer_apellido'   => $cedula,
            'numero_documento'  => $cedula,
            'tipo_documento_id' => $this->tipoDocId,
            'genero_id'         => $this->generoId,
            'fecha_nacimiento'  => '1985-05-15',
            'status'            => 1,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        $data = [
            'anio_escolar_id'  => $anio->id,
            'persona_id'       => $personaId,
            'horas_academicas' => 36,
            'status'           => true,
        ];
        if ($tipoJornada !== null) {
            $data['tipo_jornada'] = $tipoJornada;
        }

        return Docente::create($data);
    }

    private function crearMateriaYCarga(
        CalendarioAcademico $calendario,
        GradoSeccion $gs,
        Docente $docente,
        string $nombre = 'Matemática',
        int $bloquesSemanales = 5
    ): CargaAcademica {
        $area = AreaFormacion::create([
            'nombre_area_formacion' => $nombre,
            'codigo_area'           => substr(md5($nombre), 0, 4),
            'siglas'                => strtoupper(substr(md5($nombre), 0, 3)),
            'bloques_semanales'     => $bloquesSemanales,
            'status'                => 1,
        ]);

        return CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'tipo'                    => 'area',
            'docente_id'              => $docente->id,
            'area_formacion_id'       => $area->id,
            'grado_seccion_id'        => $gs->id,
        ]);
    }

    public function test_1_docente_parcial_manana_no_recibe_clases_en_la_tarde(): void
    {
        $esc = $this->crearEscenarioBase(bloqueFinManana: 4, numeroBloques: 8);
        $this->assertSame(4, $esc['config']->bloqueFinMananaEfectivo());

        $docente = $this->crearDocente($esc['anio'], 'V90000001', 'parcial_manana');
        $this->crearMateriaYCarga($esc['calendario'], $esc['gs'], $docente, 'Matemática', 5);

        $this->service->generar($esc['anio']->id, totalDias: 5, totalBloques: 8);

        $asignaciones = HorarioAsignacion::where('anio_escolar_id', $esc['anio']->id)->get();
        $this->assertCount(5, $asignaciones);
        foreach ($asignaciones as $asig) {
            $this->assertLessThanOrEqual(4, (int) $asig->bloque);
        }
    }

    public function test_2_docente_parcial_tarde_no_recibe_clases_en_la_manana(): void
    {
        $esc = $this->crearEscenarioBase(bloqueFinManana: 4, numeroBloques: 8);
        $docente = $this->crearDocente($esc['anio'], 'V90000002', 'parcial_tarde');
        $this->crearMateriaYCarga($esc['calendario'], $esc['gs'], $docente, 'Historia', 5);

        $this->service->generar($esc['anio']->id, totalDias: 5, totalBloques: 8);

        $asignaciones = HorarioAsignacion::where('anio_escolar_id', $esc['anio']->id)->get();
        $this->assertCount(5, $asignaciones);
        foreach ($asignaciones as $asig) {
            $this->assertGreaterThanOrEqual(5, (int) $asig->bloque);
        }
    }

    public function test_3_docente_completo_sin_restriccion_de_franja(): void
    {
        $esc = $this->crearEscenarioBase(bloqueFinManana: null, numeroBloques: 8);
        $docente = $this->crearDocente($esc['anio'], 'V90000003', 'completo');

        $matrices = $this->service->InicializarMatrices($esc['anio']->id);
        for ($dia = 1; $dia <= 5; $dia++) {
            for ($bloque = 1; $bloque <= 8; $bloque++) {
                $this->assertArrayNotHasKey("{$docente->id}_{$dia}_{$bloque}", $matrices['docenteOcupado']);
            }
        }

        // Si bloqueamos B1..B4 con indisponibilidad aprobada, el docente completo sí puede recibir clases en B5..B8
        for ($dia = 1; $dia <= 5; $dia++) {
            for ($bloque = 1; $bloque <= 4; $bloque++) {
                DocenteIndisponibilidad::create([
                    'docente_id'      => $docente->id,
                    'anio_escolar_id' => $esc['anio']->id,
                    'dias_semana_id'  => $dia,
                    'id_bloque_hora'  => $bloque,
                    'dia'             => Dia::from($dia),
                    'bloque'          => $bloque,
                    'tipo'            => 'prohibido',
                    'estado'          => 'aprobada',
                ]);
            }
        }

        $this->crearMateriaYCarga($esc['calendario'], $esc['gs'], $docente, 'Física', 4);
        $this->service->generar($esc['anio']->id, totalDias: 5, totalBloques: 8);

        $asignaciones = HorarioAsignacion::where('anio_escolar_id', $esc['anio']->id)->get();
        $this->assertCount(4, $asignaciones);
        foreach ($asignaciones as $asig) {
            $this->assertGreaterThanOrEqual(5, (int) $asig->bloque);
        }
    }

    public function test_4_bloque_fin_manana_personalizado_en_6_separa_manana_y_tarde(): void
    {
        $esc = $this->crearEscenarioBase(bloqueFinManana: 6, numeroBloques: 8);
        $this->assertSame(6, $esc['config']->bloqueFinMananaEfectivo());

        $docManana = $this->crearDocente($esc['anio'], 'V90000004', 'parcial_manana');
        $docTarde = $this->crearDocente($esc['anio'], 'V90000005', 'parcial_tarde');

        $matrices = $this->service->InicializarMatrices($esc['anio']->id);
        for ($dia = 1; $dia <= 5; $dia++) {
            for ($b = 1; $b <= 6; $b++) {
                $this->assertArrayNotHasKey("{$docManana->id}_{$dia}_{$b}", $matrices['docenteOcupado']);
                $this->assertArrayHasKey("{$docTarde->id}_{$dia}_{$b}", $matrices['docenteOcupado']);
            }
            for ($b = 7; $b <= 8; $b++) {
                $this->assertArrayHasKey("{$docManana->id}_{$dia}_{$b}", $matrices['docenteOcupado']);
                $this->assertArrayNotHasKey("{$docTarde->id}_{$dia}_{$b}", $matrices['docenteOcupado']);
            }
        }
    }

    public function test_5_indisponibilidad_aprobada_se_suma_a_tipo_jornada(): void
    {
        $esc = $this->crearEscenarioBase(bloqueFinManana: 4, numeroBloques: 8);
        $docente = $this->crearDocente($esc['anio'], 'V90000006', 'parcial_manana');

        DocenteIndisponibilidad::create([
            'docente_id'      => $docente->id,
            'anio_escolar_id' => $esc['anio']->id,
            'dias_semana_id'  => 1,
            'id_bloque_hora'  => 1,
            'dia'             => Dia::Lunes,
            'bloque'          => 1,
            'tipo'            => 'prohibido',
            'estado'          => 'aprobada',
        ]);

        $matrices = $this->service->InicializarMatrices($esc['anio']->id);
        // Bloqueado por indisponibilidad aprobada
        $this->assertArrayHasKey("{$docente->id}_1_1", $matrices['docenteOcupado']);
        // Libre en su franja de mañana
        $this->assertArrayNotHasKey("{$docente->id}_1_2", $matrices['docenteOcupado']);
        // Bloqueado por jornada parcial_manana
        $this->assertArrayHasKey("{$docente->id}_1_5", $matrices['docenteOcupado']);
    }

    public function test_6_docente_sin_tipo_jornada_explicito_usa_default_completo(): void
    {
        $esc = $this->crearEscenarioBase(bloqueFinManana: null, numeroBloques: 8);
        $docente = $this->crearDocente($esc['anio'], 'V90000007', null);
        $docente->refresh();

        $this->assertSame('completo', $docente->tipo_jornada);

        $matrices = $this->service->InicializarMatrices($esc['anio']->id);
        for ($dia = 1; $dia <= 5; $dia++) {
            for ($bloque = 1; $bloque <= 8; $bloque++) {
                $this->assertArrayNotHasKey("{$docente->id}_{$dia}_{$bloque}", $matrices['docenteOcupado']);
            }
        }
    }

    public function test_7_reasignacion_y_intercambio_respetan_tipo_jornada(): void
    {
        $esc = $this->crearEscenarioBase(bloqueFinManana: 4, numeroBloques: 8);
        $docManana = $this->crearDocente($esc['anio'], 'V90000008', 'parcial_manana');
        $docTarde = $this->crearDocente($esc['anio'], 'V90000009', 'parcial_tarde');

        // Ocupamos toda la mañana (B1..B4 x Lunes..Viernes) excepto la celda actual (1,1)
        $asignacionesExistentes = [];
        for ($d = 1; $d <= 5; $d++) {
            for ($b = 1; $b <= 4; $b++) {
                $asignacionesExistentes[] = [
                    'docente_id' => $docManana->id,
                    'seccion_id' => $esc['gs']->seccion_id,
                    'aula_id'    => $esc['aula']->id_aula,
                    'dia'        => $d,
                    'bloque'     => $b,
                ];
            }
        }

        // buscarHuecoLibre NO debe mover a docManana a B5..B8 aunque estén vacíos
        $hueco = $this->service->buscarHuecoLibre(
            $docManana->id,
            $esc['gs']->seccion_id,
            $esc['aula']->id_aula,
            1,
            1,
            $asignacionesExistentes,
            25,
            5,
            8,
            $esc['anio']->id
        );
        $this->assertNull($hueco);

        // intercambiarConOtraClase NO debe intercambiar docManana (B1) con docTarde (B5)
        $asignacionesIntercambio = [
            [
                'docente_id' => $docManana->id,
                'seccion_id' => $esc['gs']->seccion_id,
                'aula_id'    => $esc['aula']->id_aula,
                'dia'        => 1,
                'bloque'     => 1,
            ],
            [
                'docente_id' => $docTarde->id,
                'seccion_id' => 999,
                'aula_id'    => 999,
                'dia'        => 1,
                'bloque'     => 5,
            ],
        ];

        $intercambio = $this->service->intercambiarConOtraClase(
            $docManana->id,
            $esc['gs']->seccion_id,
            $esc['aula']->id_aula,
            1,
            1,
            $asignacionesIntercambio,
            25,
            5,
            8,
            $esc['anio']->id
        );
        $this->assertNull($intercambio);
    }

    public function test_8_validador_calcula_espacios_libres_segun_tipo_jornada(): void
    {
        $esc = $this->crearEscenarioBase(bloqueFinManana: 4, numeroBloques: 8);
        $validador = app(ValidadorHorarioService::class);

        $docManana = $this->crearDocente($esc['anio'], 'V90000010', 'parcial_manana');
        for ($i = 1; $i <= 4; $i++) {
            $this->crearMateriaYCarga($esc['calendario'], $esc['gs'], $docManana, "Materia M{$i}", 5);
        }

        // 20 bloques requeridos <= 20 espacios libres (B1..B4 x 5 días) -> sin error de espacios insuficientes
        $res20 = $validador->validar($esc['anio']->id);
        $codigos20 = array_column($res20['errores'], 'codigo');
        $this->assertNotContains('docente_sin_espacios_suficientes', $codigos20);

        // +2 bloques -> 22 > 20 -> dispara docente_sin_espacios_suficientes
        $this->crearMateriaYCarga($esc['calendario'], $esc['gs'], $docManana, 'Materia M5', 2);
        $res22 = $validador->validar($esc['anio']->id);
        $codigos22 = array_column($res22['errores'], 'codigo');
        $this->assertContains('docente_sin_espacios_suficientes', $codigos22);

        // Parcial tarde con > 20 bloques también dispara docente_sin_espacios_suficientes
        $docTarde = $this->crearDocente($esc['anio'], 'V90000011', 'parcial_tarde');
        for ($i = 1; $i <= 4; $i++) {
            $this->crearMateriaYCarga($esc['calendario'], $esc['gs'], $docTarde, "Materia T{$i}", 5);
        }
        $this->crearMateriaYCarga($esc['calendario'], $esc['gs'], $docTarde, 'Materia T5', 2);
        $resTarde = $validador->validar($esc['anio']->id);
        $erroresEspaciosTarde = array_filter(
            $resTarde['errores'],
            fn ($e) => $e['codigo'] === 'docente_sin_espacios_suficientes' && str_contains($e['mensaje'], 'V90000011')
        );
        $this->assertNotEmpty($erroresEspaciosTarde);
    }

    private function crearUsuarioConPermisos(array $permisos): User
    {
        foreach ($permisos as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $user = User::factory()->create([
            'email_verified_at'     => now(),
            'debe_cambiar_password' => false,
            'activo'                => true,
        ]);
        $user->givePermissionTo($permisos);

        return $user;
    }

    public function test_9_docente_create_renderiza_select_tipo_jornada_con_parcial_manana_por_defecto(): void
    {
        $this->crearEscenarioBase();
        $user = $this->crearUsuarioConPermisos(['personal.gestionar']);

        $response = $this->actingAs($user)->get(route('admin.docente.create'));
        $response->assertStatus(200);
        $response->assertSee('name="tipo_jornada"', false);
        $response->assertSee('Parcial - Solo mañanas');
        $response->assertSee('<option value="parcial_manana" selected>', false);
    }

    public function test_10_docente_edit_preselecciona_tipo_jornada_actual(): void
    {
        $esc = $this->crearEscenarioBase();
        $docente = $this->crearDocente($esc['anio'], 'V90000012', 'parcial_tarde');
        $user = $this->crearUsuarioConPermisos(['personal.gestionar']);

        $response = $this->actingAs($user)->get(route('admin.docente.edit', $docente->id));
        $response->assertStatus(200);
        $response->assertSee('name="tipo_jornada"', false);
        $response->assertSee('<option value="parcial_tarde" selected>', false);
    }

    public function test_11_docente_store_guarda_tipo_jornada(): void
    {
        $this->crearEscenarioBase();
        $user = $this->crearUsuarioConPermisos(['personal.gestionar']);

        $response = $this->actingAs($user)->post(route('admin.docente.store'), [
            'tipo_documento_id' => $this->tipoDocId,
            'numero_documento'  => '21999888',
            'primer_nombre'     => 'Ana',
            'primer_apellido'   => 'Gomez',
            'genero'            => $this->generoId,
            'fecha_nacimiento'  => '1990-01-15',
            'correo'            => 'ana.gomez@example.com',
            'direccion'         => 'Calle Principal',
            'codigo'            => '9099',
            'dependencia'       => 'Matemáticas',
            'horas_academicas'  => 20,
            'tipo_jornada'      => 'parcial_manana',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('docentes', [
            'codigo'       => '9099',
            'tipo_jornada' => 'parcial_manana',
        ]);
    }

    public function test_12_configuracion_horario_renderiza_y_persiste_bloque_fin_manana(): void
    {
        $this->crearEscenarioBase();
        $user = $this->crearUsuarioConPermisos(['horarios.gestionar']);

        $getResp = $this->actingAs($user)->get(route('admin.horario.configuracion'));
        $getResp->assertStatus(200);
        $getResp->assertSee('name="bloque_fin_manana"', false);

        // Con bloque_fin_manana=6
        $this->actingAs($user)->put(route('admin.horario.configuracion.update'), [
            'hora_inicio'           => '07:00',
            'numero_bloques'        => 8,
            'bloque_fin_manana'     => 6,
            'duracion_bloque_min'   => 90,
            'minutos_entre_bloques' => 0,
        ])->assertRedirect(route('admin.horario.configuracion'));

        $config = ConfiguracionHorario::firstOrFail();
        $this->assertSame(6, $config->bloque_fin_manana);
        $this->assertSame(6, $config->bloqueFinMananaEfectivo());

        // Sin bloque_fin_manana -> null en BD, efectivo = numero_bloques (8 = todo turno mañana)
        $this->actingAs($user)->put(route('admin.horario.configuracion.update'), [
            'hora_inicio'           => '07:00',
            'numero_bloques'        => 8,
            'bloque_fin_manana'     => null,
            'duracion_bloque_min'   => 90,
            'minutos_entre_bloques' => 0,
        ])->assertRedirect(route('admin.horario.configuracion'));

        $config->refresh();
        $this->assertNull($config->bloque_fin_manana);
        $this->assertSame(8, $config->bloqueFinMananaEfectivo());
    }
}
