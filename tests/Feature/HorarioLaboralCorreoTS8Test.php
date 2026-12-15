<?php

namespace Tests\Feature;

use App\Mail\HorarioLaboralMailable;
use App\Models\AnioEscolar;
use App\Models\ConfiguracionHorario;
use App\Models\Genero;
use App\Models\Persona;
use App\Models\Personal;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\HorarioLaboralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class HorarioLaboralCorreoTS8Test extends TestCase
{
    use RefreshDatabase;

    protected AnioEscolar $anioActivo;
    protected ConfiguracionHorario $configHorario;
    protected TipoDocumento $tipoDoc;
    protected Genero $genero;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->anioActivo = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status'              => 'Activo',
        ]);

        $this->configHorario = ConfiguracionHorario::create([
            'hora_inicio'           => '07:00',
            'numero_bloques'        => 6,
            'duracion_bloque_min'   => 80,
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

        $this->adminUser = User::factory()->create([
            'email_verified_at'     => now(),
            'debe_cambiar_password' => false,
            'activo'                => true,
        ]);
        $this->adminUser->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);
    }

    private function crearPersonal(string $cedula, ?string $emailPersona = null, ?string $emailUser = null): Personal
    {
        $persona = Persona::create([
            'tipo_documento_id' => $this->tipoDoc->id,
            'numero_documento'  => $cedula,
            'primer_nombre'     => 'Persona',
            'primer_apellido'   => $cedula,
            'email'             => $emailPersona,
            'genero_id'         => $this->genero->id,
            'fecha_nacimiento'  => '1988-01-01',
            'status'            => 1,
        ]);

        if ($emailUser !== null) {
            User::factory()->create([
                'email'                 => $emailUser,
                'persona_id'            => $persona->id,
                'email_verified_at'     => now(),
                'debe_cambiar_password' => false,
                'activo'                => true,
            ]);
        }

        return Personal::create([
            'persona_id'   => $persona->id,
            'tipo'         => Personal::TIPO_ADMINISTRATIVO,
            'tipo_jornada' => Personal::JORNADA_COMPLETA,
            'status'       => true,
        ]);
    }

    public function test_1_enviar_correo_con_persona_email_adjunta_pdf(): void
    {
        Mail::fake();

        $personal = $this->crearPersonal('22000001', 'carolina@example.com');
        app(HorarioLaboralService::class)->generarTodos($this->anioActivo->id, 'faltantes');

        $response = $this->actingAs($this->adminUser)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->post(route('admin.horario-laboral.enviar-correo', $personal->id));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Horario enviado a carolina@example.com.');

        Mail::assertSent(HorarioLaboralMailable::class, function (HorarioLaboralMailable $m) {
            $attachments = $m->attachments();
            $hasPdf = collect($attachments)->contains(fn ($att) => $att->mime === 'application/pdf');

            return $m->hasTo('carolina@example.com') && count($attachments) >= 1 && $hasPdf;
        });
    }

    public function test_2_persona_sin_email_usa_fallback_user_email(): void
    {
        Mail::fake();

        $personal = $this->crearPersonal('22000002', null, 'usuario.admin@example.com');

        $response = $this->actingAs($this->adminUser)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->post(route('admin.horario-laboral.enviar-correo', $personal->id));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Horario enviado a usuario.admin@example.com.');

        Mail::assertSent(HorarioLaboralMailable::class, fn (HorarioLaboralMailable $m) => $m->hasTo('usuario.admin@example.com'));
    }

    public function test_3_persona_sin_email_ni_user_devuelve_error_y_no_envia(): void
    {
        Mail::fake();

        $personal = $this->crearPersonal('22000003', null, null);

        $response = $this->actingAs($this->adminUser)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->post(route('admin.horario-laboral.enviar-correo', $personal->id));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        Mail::assertNothingSent();
    }

    public function test_4_enviar_correos_masivo_envia_solo_a_quienes_tienen_correo(): void
    {
        Mail::fake();

        $this->crearPersonal('22000004', 'p1@example.com');
        $this->crearPersonal('22000005', null, 'p2@example.com');
        $this->crearPersonal('22000006', null, null);

        $response = $this->actingAs($this->adminUser)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->post(route('admin.horario-laboral.enviar-correos-masivo'));

        $response->assertRedirect(route('admin.horario-laboral.index'));
        $response->assertSessionMissing('success');
        $response->assertSessionHas('envio_masivo_resumen', [
            'enviados'   => 2,
            'sin_correo' => 1,
            'errores'    => 0,
        ]);

        Mail::assertSentCount(2);
    }

    public function test_5_enviar_correo_sin_permiso_retorna_403(): void
    {
        $personal = $this->crearPersonal('22000007', 'p7@example.com');
        $sinPermiso = User::factory()->create(['activo' => true]);

        $this->actingAs($sinPermiso)
            ->post(route('admin.horario-laboral.enviar-correo', $personal->id))
            ->assertStatus(403);
    }

    public function test_6_enviar_correos_masivo_sin_permiso_retorna_403(): void
    {
        $sinPermiso = User::factory()->create(['activo' => true]);

        $this->actingAs($sinPermiso)
            ->post(route('admin.horario-laboral.enviar-correos-masivo'))
            ->assertStatus(403);
    }

    public function test_7_fallo_smtp_captura_excepcion_y_devuelve_flash_error_sin_500(): void
    {
        $personal = $this->crearPersonal('22000008', 'p8@example.com');

        Mail::shouldReceive('to')
            ->once()
            ->with('p8@example.com')
            ->andThrow(new \RuntimeException('SMTP connection refused'));

        $response = $this->actingAs($this->adminUser)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->post(route('admin.horario-laboral.enviar-correo', $personal->id));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Error al enviar el correo: SMTP connection refused');
    }

    public function test_8_show_renderiza_boton_enviar_por_correo_habilitado_cuando_tiene_email(): void
    {
        $personal = $this->crearPersonal('22000009', 'habilitado@example.com');

        $response = $this->actingAs($this->adminUser)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.show', $personal->id));

        $response->assertStatus(200);
        $response->assertSee('Enviar por correo');
        $response->assertSee('modalConfirmarEnvioCorreo');
        $response->assertSee('habilitado@example.com');
    }

    public function test_9_show_marca_boton_deshabilitado_cuando_no_tiene_email(): void
    {
        $personal = $this->crearPersonal('22000010', null, null);

        $response = $this->actingAs($this->adminUser)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.show', $personal->id));

        $response->assertStatus(200);
        $response->assertSee('Enviar por correo');
        $response->assertSee('Sin correo registrado. Agrégalo en el registro de personal o en su usuario.');
        $response->assertDontSee('id="modalConfirmarEnvioCorreo"', false);
    }

    public function test_10_store_personal_guarda_valida_y_no_sobrescribe_email_existente(): void
    {
        // 1. Crea persona con email válido
        $this->actingAs($this->adminUser)
            ->post(route('admin.horario-laboral.personal.store'), [
                'tipo_documento_id' => $this->tipoDoc->id,
                'numero_documento'  => '22000011',
                'primer_nombre'     => 'Lucia',
                'primer_apellido'   => 'Mendoza',
                'email'             => 'lucia@example.com',
                'tipo'              => Personal::TIPO_ADMINISTRATIVO,
                'tipo_jornada'      => Personal::JORNADA_COMPLETA,
            ])
            ->assertRedirect(route('admin.horario-laboral.index'));

        $this->assertDatabaseHas('personas', [
            'numero_documento' => '22000011',
            'email'            => 'lucia@example.com',
        ]);

        // 2. Email inválido devuelve 422 JSON
        $this->actingAs($this->adminUser)
            ->postJson(route('admin.horario-laboral.personal.store'), [
                'tipo_documento_id' => $this->tipoDoc->id,
                'numero_documento'  => '22000012',
                'primer_nombre'     => 'Juan',
                'primer_apellido'   => 'Diaz',
                'email'             => 'no-es-un-correo',
                'tipo'              => Personal::TIPO_OBRERO,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // 3. Persona existente con email no se sobrescribe si email viene vacío/null al registrar otro tipo
        $this->actingAs($this->adminUser)
            ->post(route('admin.horario-laboral.personal.store'), [
                'tipo_documento_id' => $this->tipoDoc->id,
                'numero_documento'  => '22000011',
                'email'             => null,
                'tipo'              => Personal::TIPO_OBRERO,
                'tipo_jornada'      => Personal::JORNADA_COMPLETA,
            ])
            ->assertRedirect(route('admin.horario-laboral.index'));

        $this->assertDatabaseHas('personas', [
            'numero_documento' => '22000011',
            'email'            => 'lucia@example.com',
        ]);
    }

    public function test_11_bulk_desde_index_muestra_resumen_en_toast_sin_doble_alerta(): void
    {
        Mail::fake();

        $this->crearPersonal('22000013', 'bulk1@example.com');
        $this->crearPersonal('22000014', null, null);

        $response = $this->actingAs($this->adminUser)
            ->from(route('admin.horario-laboral.index'))
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->followingRedirects()
            ->post(route('admin.horario-laboral.enviar-correos-masivo'));

        $response->assertStatus(200);
        $response->assertSee('id="toastEnvioMasivo"', false);
        $response->assertSee('Resumen de envío');
        $response->assertSee('Enviados: 1');
        $response->assertSee('Sin correo: 1');
        $response->assertSee('Errores: 0');
        $response->assertDontSee('alert-success');
        $response->assertDontSee('alert-info');
    }
}
