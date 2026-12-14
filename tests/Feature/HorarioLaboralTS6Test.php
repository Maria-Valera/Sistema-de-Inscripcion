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
            'responsabilidad' => 'Responsabilidad Anio Activo',
        ]);

        HorarioLaboral::create([
            'anio_escolar_id' => $otroAnio->id,
            'personal_id'     => $personal->id,
            'dia'             => 2,
            'bloque'          => 2,
            'turno'           => 'tarde',
            'responsabilidad' => 'Responsabilidad Anio Pasado',
        ]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo('horario_laboral.ver');

        $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.show', $personal->id))
            ->assertStatus(200)
            ->assertSee('Nombre20111008')
            ->assertSee('Responsabilidad Anio Activo')
            ->assertDontSee('Responsabilidad Anio Pasado');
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
                'dia'             => 2,
                'bloque'          => 3,
                'turno'           => 'tarde',
                'responsabilidad' => 'Archivo Central',
            ])
            ->assertStatus(403);
        $this->assertDatabaseCount('horario_laborals', 0);

        $conPermiso = User::factory()->create(['activo' => true]);
        $conPermiso->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($conPermiso)
            ->post(route('admin.horario-laboral.asignar', $personal->id), [
                'dia'             => 2,
                'bloque'          => 3,
                'turno'           => 'tarde',
                'responsabilidad' => 'Archivo Central',
            ])
            ->assertRedirect(route('admin.horario-laboral.show', $personal->id));

        $this->assertDatabaseHas('horario_laborals', [
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 2,
            'bloque'          => 3,
            'turno'           => 'tarde',
            'responsabilidad' => 'Archivo Central',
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
}
