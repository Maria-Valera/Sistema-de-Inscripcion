<?php

namespace Tests\Feature;

use App\Actions\Usuarios\CorregirCorreoAction;
use App\Actions\Usuarios\CrearUsuarioParaPersonaAction;
use App\Actions\Usuarios\ReenviarAccesoAction;
use App\Mail\AccesoUsuarioMailable;
use App\Models\Genero;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SeguridadCorreosTest extends TestCase
{
    use RefreshDatabase;

    protected TipoDocumento $tipoV;
    protected Genero $genero;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->tipoV = TipoDocumento::firstOrCreate(
            ['id' => 1],
            ['nombre' => 'V', 'status' => 1]
        );

        $this->genero = Genero::firstOrCreate(
            ['id' => 1],
            ['genero' => 'Masculino', 'status' => 1]
        );
    }

    public function test_mailable_acceso_usuario_renderiza_correctamente(): void
    {
        $user = User::factory()->make([
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
        ]);

        $mailable = new AccesoUsuarioMailable($user, 'TempPass123!');
        $html = $mailable->render();

        $this->assertStringContainsString('ana@example.com', $html);
        $this->assertStringContainsString('TempPass123!', $html);
    }

    public function test_crear_usuario_admin_envia_correo_con_credenciales(): void
    {
        Mail::fake();

        $action = app(CrearUsuarioParaPersonaAction::class);
        $resultado = $action->ejecutar([
            'tipo_documento_id' => $this->tipoV->id,
            'numero_documento' => '20111222',
            'primer_nombre' => 'Carlos',
            'primer_apellido' => 'Rivas',
            'email' => 'carlos.rivas@example.com',
            'roles' => ['Admin'],
            'rol_principal' => 'Admin',
        ]);

        Mail::assertSent(AccesoUsuarioMailable::class, function (AccesoUsuarioMailable $mail) use ($resultado) {
            return $mail->hasTo('carlos.rivas@example.com')
                && $mail->passwordTemporal === $resultado['password_temporal'];
        });
    }

    public function test_crear_usuario_con_fallo_smtp_no_deberia_ocultar_fallo_silenciosamente(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $action = app(CrearUsuarioParaPersonaAction::class);
        $resultado = $action->ejecutar([
            'tipo_documento_id' => $this->tipoV->id,
            'numero_documento' => '20111333',
            'primer_nombre' => 'Laura',
            'primer_apellido' => 'Gómez',
            'email' => 'laura.gomez@example.com',
            'roles' => ['Admin'],
            'rol_principal' => 'Admin',
        ]);

        // Documenta si retorna indicador de correo_enviado
        $this->assertArrayHasKey('user', $resultado);
        $this->assertArrayHasKey('correo_enviado', $resultado);
        $this->assertFalse($resultado['correo_enviado']);
    }

    public function test_reenviar_acceso_envia_correo_cuando_smtp_funciona(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'docente.test@example.com',
            'activo' => true,
        ]);

        $action = app(ReenviarAccesoAction::class);
        $pass = $action->ejecutar($user);

        Mail::assertSent(AccesoUsuarioMailable::class, function (AccesoUsuarioMailable $mail) use ($pass) {
            return $mail->hasTo('docente.test@example.com')
                && $mail->passwordTemporal === $pass;
        });
    }

    public function test_reenviar_acceso_con_fallo_smtp_no_debe_lanzar_excepcion_no_capturada(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP connection refused'));

        $user = User::factory()->create([
            'email' => 'fallo.smtp@example.com',
            'activo' => true,
        ]);

        $action = app(ReenviarAccesoAction::class);
        $pass = $action->ejecutar($user);

        $this->assertNotEmpty($pass);
    }

    public function test_corregir_correo_invalida_verificacion_y_envia_notificacion(): void
    {
        Notification::fake();

        $persona = Persona::create([
            'tipo_documento_id' => $this->tipoV->id,
            'numero_documento' => '21999888',
            'primer_nombre' => 'Pedro',
            'primer_apellido' => 'Mendoza',
            'email' => 'viejo@example.com',
            'fecha_nacimiento' => '1990-01-01',
            'genero_id' => $this->genero->id,
            'status' => 1,
        ]);

        $user = User::factory()->create([
            'persona_id' => $persona->id,
            'email' => 'viejo@example.com',
            'email_verified_at' => now(),
        ]);

        app(CorregirCorreoAction::class)->ejecutar($persona, 'nuevo@example.com');

        $user->refresh();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_forgot_password_envia_notificacion_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'recuperar@example.com',
        ]);

        $response = $this->post('/password/email', [
            'email' => 'recuperar@example.com',
        ]);

        $response->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }
}
