<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\ConfiguracionHorario;
use App\Models\Genero;
use App\Models\HorarioLaboral;
use App\Models\Persona;
use App\Models\Personal;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\HorarioLaboralService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class HorarioLaboralTS6Test extends TestCase
{
    use RefreshDatabase;

    protected AnioEscolar $anioActivo;
    protected ConfiguracionHorario $configHorario;
    protected TipoDocumento $tipoDoc;
    protected Genero $genero;

    protected function setUp(): void
    {
        parent::setUp();

        $this->anioActivo = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $this->configHorario = ConfiguracionHorario::create([
            'hora_inicio' => '07:00',
            'numero_bloques' => 6,
            'duracion_bloque_min' => 80,
            'minutos_entre_bloques' => 5,
        ]);

        $this->tipoDoc = TipoDocumento::firstOrCreate(
            ['id' => 1],
            ['nombre' => 'V', 'status' => 1]
        );

        $this->genero = Genero::firstOrCreate(
            ['id' => 1],
            ['genero' => 'Femenino', 'status' => 1]
        );

        Permission::firstOrCreate(['name' => 'horario_laboral.ver', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'horario_laboral.gestionar', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'solicitudes_disponibilidad.ver', 'guard_name' => 'web']);
    }

    private function crearPersona(string $cedula): Persona
    {
        return Persona::create([
            'tipo_documento_id' => $this->tipoDoc->id,
            'numero_documento'  => $cedula,
            'primer_nombre'     => 'Nombre' . $cedula,
            'primer_apellido'   => 'Apellido' . $cedula,
            'fecha_nacimiento'  => '1990-05-10',
            'genero_id'         => $this->genero->id,
            'status'            => 1,
        ]);
    }

    public function test_crear_personal_y_rechazar_duplicado_persona_tipo(): void
    {
        $persona = $this->crearPersona('20111001');

        $admin = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $this->assertDatabaseHas('personal', [
            'id'         => $admin->id,
            'persona_id' => $persona->id,
            'tipo'       => 'administrativo',
            'status'     => 1,
        ]);

        $obrero = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_OBRERO,
            'status'     => true,
        ]);
        $this->assertNotEquals($admin->id, $obrero->id);
        $this->assertDatabaseCount('personal', 2);

        $lanzoError = false;
        try {
            Personal::create([
                'persona_id' => $persona->id,
                'tipo'       => Personal::TIPO_ADMINISTRATIVO,
                'status'     => true,
            ]);
        } catch (QueryException $e) {
            $lanzoError = true;
        }

        $this->assertTrue($lanzoError, 'El índice único (persona_id, tipo) debió rechazar el duplicado.');
        $this->assertSame(
            1,
            Personal::where('persona_id', $persona->id)->where('tipo', Personal::TIPO_ADMINISTRATIVO)->count()
        );
        $this->assertDatabaseCount('personal', 2);
    }

    public function test_asignar_bloque_laboral_y_respetar_indice_unico(): void
    {
        $persona = $this->crearPersona('20111002');
        $personal = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $registro = $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 1,
            'bloque'          => 2,
            'turno'           => 'mañana',
            'responsabilidad' => 'Control de Estudios',
        ]);

        $this->assertDatabaseHas('horario_laborals', [
            'id'              => $registro->id,
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 1,
            'bloque'          => 2,
            'turno'           => 'mañana',
            'responsabilidad' => 'Control de Estudios',
        ]);
        $this->assertDatabaseCount('horario_laborals', 1);

        $lanzoError = false;
        try {
            HorarioLaboral::create([
                'anio_escolar_id' => $this->anioActivo->id,
                'personal_id'     => $personal->id,
                'dia'             => 1,
                'bloque'          => 2,
                'turno'           => 'tarde',
            ]);
        } catch (QueryException $e) {
            $lanzoError = true;
        }

        $this->assertTrue($lanzoError, 'El índice único (anio_escolar_id, personal_id, dia, bloque) debió rechazar el duplicado.');
        $this->assertDatabaseCount('horario_laborals', 1);
    }

    public function test_asignar_dos_veces_mismo_dia_y_bloque_a_misma_persona_lanza_error(): void
    {
        $persona = $this->crearPersona('20111003');
        $personalAdmin = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);
        $personalObrero = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_OBRERO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $primero = $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personalAdmin->id,
            'dia'             => 3,
            'bloque'          => 1,
            'turno'           => 'mañana',
        ]);

        $this->assertDatabaseHas('horario_laborals', ['id' => $primero->id]);

        $errorCapturado = null;
        try {
            $service->asignar([
                'anio_escolar_id' => $this->anioActivo->id,
                'personal_id'     => $personalObrero->id,
                'dia'             => 3,
                'bloque'          => 1,
                'turno'           => 'mañana',
            ]);
        } catch (ValidationException $e) {
            $errorCapturado = $e;
        }

        $this->assertInstanceOf(ValidationException::class, $errorCapturado);
        $this->assertArrayHasKey('bloque', $errorCapturado->errors());
        $this->assertStringContainsString('mismo día y bloque', $errorCapturado->errors()['bloque'][0]);
        $this->assertDatabaseCount('horario_laborals', 1);
    }

    public function test_bloque_fuera_de_rango_numero_bloques_lanza_error(): void
    {
        $persona = $this->crearPersona('20111004');
        $personal = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_OBRERO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);

        // Caso 1: bloque = 0
        $errorCero = null;
        try {
            $service->asignar([
                'anio_escolar_id' => $this->anioActivo->id,
                'personal_id'     => $personal->id,
                'dia'             => 2,
                'bloque'          => 0,
                'turno'           => 'tarde',
            ]);
        } catch (ValidationException $e) {
            $errorCero = $e;
        }

        $this->assertInstanceOf(ValidationException::class, $errorCero);
        $this->assertArrayHasKey('bloque', $errorCero->errors());
        $this->assertStringContainsString('fuera del rango configurado', $errorCero->errors()['bloque'][0]);

        // Caso 2: bloque = N + 1 (7 > 6)
        $errorSuperior = null;
        try {
            $service->asignar([
                'anio_escolar_id' => $this->anioActivo->id,
                'personal_id'     => $personal->id,
                'dia'             => 2,
                'bloque'          => 7,
                'turno'           => 'tarde',
            ]);
        } catch (ValidationException $e) {
            $errorSuperior = $e;
        }

        $this->assertInstanceOf(ValidationException::class, $errorSuperior);
        $this->assertArrayHasKey('bloque', $errorSuperior->errors());
        $this->assertStringContainsString('fuera del rango configurado', $errorSuperior->errors()['bloque'][0]);
        $this->assertDatabaseCount('horario_laborals', 0);
    }

    public function test_asignar_bloque_a_persona_sin_registro_en_personal_lanza_error(): void
    {
        $persona = $this->crearPersona('20111005');
        $service = app(HorarioLaboralService::class);

        $errorCapturado = null;
        try {
            $service->asignar([
                'anio_escolar_id' => $this->anioActivo->id,
                'persona_id'      => $persona->id,
                'tipo'            => Personal::TIPO_ADMINISTRATIVO,
                'dia'             => 1,
                'bloque'          => 1,
                'turno'           => 'mañana',
            ]);
        } catch (ValidationException $e) {
            $errorCapturado = $e;
        }

        $this->assertInstanceOf(ValidationException::class, $errorCapturado);
        $this->assertArrayHasKey('personal_id', $errorCapturado->errors());
        $this->assertStringContainsString('registro activo en personal', $errorCapturado->errors()['personal_id'][0]);
        $this->assertDatabaseCount('horario_laborals', 0);
    }

    public function test_misma_persona_mismo_dia_y_bloque_en_distinto_anio_escolar_es_permitido(): void
    {
        $persona = $this->crearPersona('20111006');
        $personal = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $otroAnio = AnioEscolar::create([
            'inicio_anio_escolar' => '2027-09-15',
            'cierre_anio_escolar' => '2028-07-15',
            'status' => 'Inactivo',
        ]);

        $service = app(HorarioLaboralService::class);

        $regAnio1 = $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 4,
            'bloque'          => 3,
            'turno'           => 'mañana',
            'responsabilidad' => 'Archivo 2026-2027',
        ]);

        $regAnio2 = $service->asignar([
            'anio_escolar_id' => $otroAnio->id,
            'personal_id'     => $personal->id,
            'dia'             => 4,
            'bloque'          => 3,
            'turno'           => 'mañana',
            'responsabilidad' => 'Archivo 2027-2028',
        ]);

        $this->assertDatabaseHas('horario_laborals', [
            'id'              => $regAnio1->id,
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 4,
            'bloque'          => 3,
        ]);
        $this->assertDatabaseHas('horario_laborals', [
            'id'              => $regAnio2->id,
            'anio_escolar_id' => $otroAnio->id,
            'personal_id'     => $personal->id,
            'dia'             => 4,
            'bloque'          => 3,
        ]);
        $this->assertDatabaseCount('horario_laborals', 2);
    }

    public function test_index_requiere_permiso_horario_laboral_ver(): void
    {
        $persona = $this->crearPersona('20111007');
        Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $sinPermiso = User::factory()->create(['activo' => true]);
        $this->actingAs($sinPermiso)
            ->get(route('admin.horario-laboral.index'))
            ->assertStatus(403);

        $conPermiso = User::factory()->create(['activo' => true]);
        $conPermiso->givePermissionTo('horario_laboral.ver');

        $this->actingAs($conPermiso)
            ->get(route('admin.horario-laboral.index'))
            ->assertStatus(200)
            ->assertSee('Nombre20111007');
    }

    public function test_show_carga_persona_y_solo_bloques_del_anio_activo(): void
    {
        $persona = $this->crearPersona('20111008');
        $personal = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_OBRERO,
            'status'     => true,
        ]);

        $otroAnio = AnioEscolar::create([
            'inicio_anio_escolar' => '2025-09-15',
            'cierre_anio_escolar' => '2026-07-15',
            'status' => 'Inactivo',
        ]);

        HorarioLaboral::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 1,
            'bloque'          => 1,
            'turno'           => 'mañana',
        ]);

        HorarioLaboral::create([
            'anio_escolar_id' => $otroAnio->id,
            'personal_id'     => $personal->id,
            'dia'             => 2,
            'bloque'          => 2,
            'turno'           => 'noche',
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo('horario_laboral.ver');

        $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.show', $personal->id))
            ->assertStatus(200)
            ->assertSee('Nombre20111008')
            ->assertSee('1 bloque asignado')
            ->assertSee('Mañana')
            ->assertDontSee('Noche');
    }

    public function test_asignar_con_permiso_crea_bloque_y_sin_permiso_retorna_403(): void
    {
        $persona = $this->crearPersona('20111009');
        $personal = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $sinPermiso = User::factory()->create(['activo' => true]);
        $this->actingAs($sinPermiso)
            ->post(route('admin.horario-laboral.asignar', $personal->id), [
                'dia'    => 2,
                'bloque' => 3,
                'turno'  => 'tarde',
            ])
            ->assertStatus(403);
        $this->assertDatabaseCount('horario_laborals', 0);

        $conPermiso = User::factory()->create(['activo' => true]);
        $conPermiso->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($conPermiso)
            ->post(route('admin.horario-laboral.asignar', $personal->id), [
                'dia'    => 2,
                'bloque' => 3,
                'turno'  => 'tarde',
            ])
            ->assertRedirect(route('admin.horario-laboral.show', $personal->id));

        $this->assertDatabaseHas('horario_laborals', [
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 2,
            'bloque'          => 3,
            'turno'           => 'tarde',
        ]);
        $this->assertDatabaseCount('horario_laborals', 1);
    }

    public function test_liberar_elimina_bloque_correcto_y_sin_permiso_retorna_403(): void
    {
        $persona = $this->crearPersona('20111010');
        $personal = Personal::create([
            'persona_id' => $persona->id,
            'tipo'       => Personal::TIPO_OBRERO,
            'status'     => true,
        ]);

        $bloque1 = HorarioLaboral::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 1,
            'bloque'          => 1,
            'turno'           => 'mañana',
            'responsabilidad' => 'Limpieza Patio',
        ]);
        $bloque2 = HorarioLaboral::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 1,
            'bloque'          => 2,
            'turno'           => 'mañana',
            'responsabilidad' => 'Portería',
        ]);

        $sinPermiso = User::factory()->create(['activo' => true]);
        $this->actingAs($sinPermiso)
            ->delete(route('admin.horario-laboral.liberar', $bloque1->id))
            ->assertStatus(403);
        $this->assertDatabaseCount('horario_laborals', 2);

        $conPermiso = User::factory()->create(['activo' => true]);
        $conPermiso->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($conPermiso)
            ->delete(route('admin.horario-laboral.liberar', $bloque1->id))
            ->assertRedirect(route('admin.horario-laboral.show', $personal->id));

        $this->assertDatabaseMissing('horario_laborals', ['id' => $bloque1->id]);
        $this->assertDatabaseHas('horario_laborals', ['id' => $bloque2->id]);
        $this->assertDatabaseCount('horario_laborals', 1);
    }

    public function test_store_personal_crea_persona_y_rechaza_duplicado_tipo(): void
    {
        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($usuario)
            ->post(route('admin.horario-laboral.personal.store'), [
                'tipo_documento_id' => $this->tipoDoc->id,
                'numero_documento'  => '21000099',
                'primer_nombre'     => 'Elena',
                'primer_apellido'   => 'Salazar',
                'telefono'          => '04141234567',
                'tipo'              => Personal::TIPO_ADMINISTRATIVO,
            ])
            ->assertRedirect(route('admin.horario-laboral.index'));

        $this->assertDatabaseHas('personas', [
            'numero_documento' => '21000099',
            'primer_nombre'    => 'Elena',
            'primer_apellido'  => 'Salazar',
        ]);
        $personaCreada = Persona::where('numero_documento', '21000099')->first();
        $this->assertDatabaseHas('personal', [
            'persona_id' => $personaCreada->id,
            'tipo'       => 'administrativo',
        ]);

        // Intentar registrar nuevamente con el mismo tipo debe fallar
        $this->actingAs($usuario)
            ->post(route('admin.horario-laboral.personal.store'), [
                'tipo_documento_id' => $this->tipoDoc->id,
                'numero_documento'  => '21000099',
                'tipo'              => Personal::TIPO_ADMINISTRATIVO,
            ])
            ->assertSessionHasErrors('tipo');

        $this->assertDatabaseCount('personal', 1);
    }

    public function test_cedula_mostrada_no_duplica_prefijo_v_v(): void
    {
        $personaConPrefijo = $this->crearPersona('V-21000048');
        $personal = Personal::create([
            'persona_id' => $personaConPrefijo->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo('horario_laboral.ver');

        $this->actingAs($usuario)
            ->get(route('admin.horario-laboral.index'))
            ->assertStatus(200)
            ->assertSee('V-21000048')
            ->assertDontSee('V-V-');

        $this->actingAs($usuario)
            ->get(route('admin.horario-laboral.show', $personal->id))
            ->assertStatus(200)
            ->assertSee('V-21000048')
            ->assertDontSee('V-V-');
    }

    public function test_store_personal_guarda_tipo_jornada_bloques_por_dia_y_cargo(): void
    {
        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        // Si tipo_jornada = parcial sin bloques_por_dia debe fallar validación
        $this->actingAs($usuario)
            ->post(route('admin.horario-laboral.personal.store'), [
                'tipo_documento_id' => $this->tipoDoc->id,
                'numero_documento'  => '21000115',
                'primer_nombre'     => 'Marta',
                'primer_apellido'   => 'Rojas',
                'tipo'              => Personal::TIPO_ADMINISTRATIVO,
                'tipo_jornada'      => Personal::JORNADA_PARCIAL,
                'cargo'             => 'Secretaria',
            ])
            ->assertSessionHasErrors('bloques_por_dia');

        // Registro válido con jornada parcial y cargo
        $this->actingAs($usuario)
            ->post(route('admin.horario-laboral.personal.store'), [
                'tipo_documento_id' => $this->tipoDoc->id,
                'numero_documento'  => '21000115',
                'primer_nombre'     => 'Marta',
                'primer_apellido'   => 'Rojas',
                'tipo'              => Personal::TIPO_ADMINISTRATIVO,
                'tipo_jornada'      => Personal::JORNADA_PARCIAL,
                'bloques_por_dia'   => 4,
                'cargo'             => 'Secretaria',
            ])
            ->assertRedirect(route('admin.horario-laboral.index'));

        $persona = Persona::where('numero_documento', '21000115')->firstOrFail();
        $this->assertDatabaseHas('personal', [
            'persona_id'      => $persona->id,
            'tipo'            => 'administrativo',
            'tipo_jornada'    => 'parcial',
            'bloques_por_dia' => 4,
            'cargo'           => 'Secretaria',
        ]);
    }

    public function test_asignar_bloque_funciona_sin_responsabilidad(): void
    {
        $personal = Personal::create([
            'persona_id'   => $this->crearPersona('20111018')->id,
            'tipo'         => Personal::TIPO_OBRERO,
            'tipo_jornada' => Personal::JORNADA_ROTATIVA,
            'cargo'        => 'Personal de limpieza',
            'status'       => true,
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($usuario)
            ->post(route('admin.horario-laboral.asignar', $personal->id), [
                'dia'    => 4,
                'bloque' => 2,
                'turno'  => 'tarde',
            ])
            ->assertRedirect(route('admin.horario-laboral.show', $personal->id));

        $this->assertDatabaseHas('horario_laborals', [
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 4,
            'bloque'          => 2,
            'turno'           => 'tarde',
            'responsabilidad' => null,
        ]);
    }

    public function test_solicitudes_disponibilidad_no_duplica_prefijo_v_v(): void
    {
        $persona = $this->crearPersona('V-21000048');
        $docente = \App\Models\Docente::create([
            'anio_escolar_id'  => $this->anioActivo->id,
            'codigo'           => 'DOC-TEST-VV',
            'dependencia'      => 'Nacional',
            'horas_academicas' => 12,
            'status'           => true,
            'persona_id'       => $persona->id,
        ]);

        \App\Models\DocenteIndisponibilidad::create([
            'docente_id'      => $docente->id,
            'anio_escolar_id' => $this->anioActivo->id,
            'dia'             => 1,
            'bloque'          => 1,
            'tipo'            => 'prohibido',
            'estado'          => 'pendiente',
            'motivo'          => 'Prueba formato cédula',
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo('solicitudes_disponibilidad.ver');

        $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.solicitudes-disponibilidad.index'))
            ->assertStatus(200)
            ->assertSee('V-21000048')
            ->assertDontSee('V-V-');
    }

    public function test_a_guardar_default_crea_filas_con_personal_id_null_y_tipo_personal(): void
    {
        $service = app(HorarioLaboralService::class);
        $creados = $service->guardarDefault(Personal::TIPO_ADMINISTRATIVO, $this->anioActivo->id, [
            ['dia' => 1, 'bloque' => 1, 'turno' => 'mañana'],
            ['dia' => 1, 'bloque' => 2, 'turno' => 'mañana'],
            ['dia' => 2, 'bloque' => 1, 'turno' => 'tarde'],
        ]);

        $this->assertSame(3, $creados);
        $this->assertDatabaseCount('horario_laborals', 3);
        $this->assertDatabaseHas('horario_laborals', [
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => null,
            'tipo_personal'   => Personal::TIPO_ADMINISTRATIVO,
            'dia'             => 1,
            'bloque'          => 1,
            'turno'           => 'mañana',
        ]);
    }

    public function test_b_matriz_efectiva_de_administrativo_sin_override_usa_default(): void
    {
        $personal = Personal::create([
            'persona_id' => $this->crearPersona('20222001')->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $service->guardarDefault(Personal::TIPO_ADMINISTRATIVO, $this->anioActivo->id, [
            ['dia' => 1, 'bloque' => 1, 'turno' => 'mañana'],
            ['dia' => 3, 'bloque' => 2, 'turno' => null],
        ]);

        $efectiva = $service->matrizEfectiva($personal->id, $this->anioActivo->id);

        $this->assertSame('default', $efectiva['origen']);
        $this->assertArrayHasKey(1, $efectiva['matriz'][1]);
        $this->assertArrayHasKey(2, $efectiva['matriz'][3]);
    }

    public function test_c_tras_asignar_manual_matriz_efectiva_devuelve_personalizado(): void
    {
        $personal = Personal::create([
            'persona_id' => $this->crearPersona('20222002')->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $service->guardarDefault(Personal::TIPO_ADMINISTRATIVO, $this->anioActivo->id, [
            ['dia' => 1, 'bloque' => 1],
        ]);

        $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 2,
            'bloque'          => 3,
            'turno'           => 'tarde',
        ]);

        $efectiva = $service->matrizEfectiva($personal->id, $this->anioActivo->id);

        $this->assertSame('personalizado', $efectiva['origen']);
        $this->assertArrayHasKey(3, $efectiva['matriz'][2]);
        $this->assertArrayNotHasKey(1, $efectiva['matriz']);
    }

    public function test_d_limpiar_override_borra_filas_personales_y_vuelve_a_default(): void
    {
        $personal = Personal::create([
            'persona_id' => $this->crearPersona('20222003')->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $service->guardarDefault(Personal::TIPO_ADMINISTRATIVO, $this->anioActivo->id, [
            ['dia' => 1, 'bloque' => 1],
        ]);
        $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 4,
            'bloque'          => 2,
        ]);

        $eliminados = $service->limpiarOverride($personal->id, $this->anioActivo->id);

        $this->assertSame(1, $eliminados);
        $this->assertDatabaseMissing('horario_laborals', ['personal_id' => $personal->id]);

        $efectiva = $service->matrizEfectiva($personal->id, $this->anioActivo->id);
        $this->assertSame('default', $efectiva['origen']);
        $this->assertArrayHasKey(1, $efectiva['matriz'][1]);
    }

    public function test_e_persona_obrero_sin_default_devuelve_sin_horario(): void
    {
        $obrero = Personal::create([
            'persona_id' => $this->crearPersona('20222004')->id,
            'tipo'       => Personal::TIPO_OBRERO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $service->guardarDefault(Personal::TIPO_ADMINISTRATIVO, $this->anioActivo->id, [
            ['dia' => 1, 'bloque' => 1],
        ]);

        $efectiva = $service->matrizEfectiva($obrero->id, $this->anioActivo->id);

        $this->assertSame('sin_horario', $efectiva['origen']);
        $this->assertEmpty($efectiva['matriz']);
    }

    public function test_f_check_rechaza_ambos_null_o_ambos_set(): void
    {
        $personal = Personal::create([
            'persona_id' => $this->crearPersona('20222005')->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $ambosNull = false;
        try {
            HorarioLaboral::create([
                'anio_escolar_id' => $this->anioActivo->id,
                'personal_id'     => null,
                'tipo_personal'   => null,
                'dia'             => 1,
                'bloque'          => 1,
            ]);
        } catch (QueryException $e) {
            $ambosNull = true;
        }
        $this->assertTrue($ambosNull, 'CHECK debió rechazar personal_id=NULL y tipo_personal=NULL');

        $ambosSet = false;
        try {
            HorarioLaboral::create([
                'anio_escolar_id' => $this->anioActivo->id,
                'personal_id'     => $personal->id,
                'tipo_personal'   => Personal::TIPO_ADMINISTRATIVO,
                'dia'             => 1,
                'bloque'          => 2,
            ]);
        } catch (QueryException $e) {
            $ambosSet = true;
        }
        $this->assertTrue($ambosSet, 'CHECK debió rechazar personal_id y tipo_personal ambos con valor');
    }

    public function test_g_pdf_individual_de_persona_con_override_devuelve_200_pdf(): void
    {
        $personal = Personal::create([
            'persona_id' => $this->crearPersona('20333001')->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 1,
            'bloque'          => 1,
            'turno'           => 'mañana',
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo('horario_laboral.ver');

        $response = $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.pdf.individual', $personal->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_h_pdf_consolidado_con_tipo_administrativo_devuelve_200_pdf(): void
    {
        $admin = Personal::create([
            'persona_id' => $this->crearPersona('20333002')->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $service->guardarDefault(Personal::TIPO_ADMINISTRATIVO, $this->anioActivo->id, [
            ['dia' => 1, 'bloque' => 1, 'turno' => 'mañana'],
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo('horario_laboral.ver');

        $response = $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.pdf.consolidado', ['tipo' => 'administrativo']));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_i_guardar_default_desde_controlador_crea_default_y_se_refleja_en_matriz_efectiva(): void
    {
        $personal = Personal::create([
            'persona_id' => $this->crearPersona('20333003')->id,
            'tipo'       => Personal::TIPO_ADMINISTRATIVO,
            'status'     => true,
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->post(route('admin.horario-laboral.default.guardar', 'administrativo'), [
                'celdas' => ['1_1', '1_2', '2_1'],
            ])
            ->assertRedirect(route('admin.horario-laboral.index'));

        $this->assertDatabaseHas('horario_laborals', [
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => null,
            'tipo_personal'   => Personal::TIPO_ADMINISTRATIVO,
            'dia'             => 1,
            'bloque'          => 2,
        ]);

        $efectiva = app(HorarioLaboralService::class)->matrizEfectiva($personal->id, $this->anioActivo->id);
        $this->assertSame('default', $efectiva['origen']);
        $this->assertArrayHasKey(2, $efectiva['matriz'][1]);
    }

    public function test_j_limpiar_override_desde_controlador_devuelve_persona_al_default(): void
    {
        $personal = Personal::create([
            'persona_id' => $this->crearPersona('20333004')->id,
            'tipo'       => Personal::TIPO_OBRERO,
            'status'     => true,
        ]);

        $service = app(HorarioLaboralService::class);
        $service->guardarDefault(Personal::TIPO_OBRERO, $this->anioActivo->id, [
            ['dia' => 1, 'bloque' => 1],
        ]);
        $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 3,
            'bloque'          => 2,
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->post(route('admin.horario-laboral.limpiar-override', $personal->id))
            ->assertRedirect(route('admin.horario-laboral.show', $personal->id));

        $this->assertDatabaseMissing('horario_laborals', ['personal_id' => $personal->id]);

        $efectiva = $service->matrizEfectiva($personal->id, $this->anioActivo->id);
        $this->assertSame('default', $efectiva['origen']);
        $this->assertArrayHasKey(1, $efectiva['matriz'][1]);
    }
}
