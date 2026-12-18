<?php

namespace Tests\Feature;

use App\Models\Pensum;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PensumTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $userSinPermiso;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->adminUser = User::factory()->create([
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Admin',
        ]);
        $this->adminUser->assignRole('Admin');

        $this->userSinPermiso = User::factory()->create([
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Docente',
        ]);
        $this->userSinPermiso->assignRole('Docente');
    }

    public function test_admin_puede_ver_listado_de_pensums(): void
    {
        Pensum::create([
            'codigo'      => '31059',
            'nombre'      => 'Educación Media General',
            'anio_inicio' => 2017,
            'status'      => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pensums.index'));

        $response->assertStatus(200);
        $response->assertSee('31059');
        $response->assertSee('Educación Media General');
    }

    public function test_usuario_sin_permiso_no_puede_ver_pensums(): void
    {
        $response = $this->actingAs($this->userSinPermiso)
            ->get(route('admin.pensums.index'));

        $response->assertStatus(403);
    }

    public function test_admin_puede_crear_un_pensum(): void
    {
        $data = [
            'codigo'      => '31060',
            'nombre'      => 'Ciencia y Tecnología',
            'anio_inicio' => 2023,
            'status'      => '1',
        ];

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.pensums.store'), $data);

        $response->assertRedirect(route('admin.pensums.index'));
        $this->assertDatabaseHas('pensums', [
            'codigo' => '31060',
            'nombre' => 'Ciencia y Tecnología',
        ]);
    }

    public function test_codigo_de_pensum_debe_ser_unico(): void
    {
        Pensum::create([
            'codigo'      => '31059',
            'nombre'      => 'Existente',
            'anio_inicio' => 2017,
            'status'      => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.pensums.store'), [
                'codigo'      => '31059',
                'nombre'      => 'Duplicado',
                'anio_inicio' => 2024,
                'status'      => '1',
            ]);

        $response->assertSessionHasErrors(['codigo']);
    }

    public function test_admin_puede_actualizar_un_pensum(): void
    {
        $pensum = Pensum::create([
            'codigo'      => '31059',
            'nombre'      => 'Nombre Original',
            'anio_inicio' => 2017,
            'status'      => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->put(route('admin.pensums.update', $pensum), [
                'codigo'      => '31059',
                'nombre'      => 'Nombre Modificado',
                'anio_inicio' => 2017,
                'status'      => '1',
            ]);

        $response->assertRedirect(route('admin.pensums.index'));
        $this->assertDatabaseHas('pensums', [
            'id'     => $pensum->id,
            'nombre' => 'Nombre Modificado',
        ]);
    }

    public function test_no_se_puede_editar_ni_eliminar_pensum_despues_de_5_dias_habiles(): void
    {
        $pensum = Pensum::create([
            'codigo'      => '31059',
            'nombre'      => 'Nombre Bloqueado',
            'anio_inicio' => 2017,
            'status'      => true,
        ]);

        $pensum->forceFill(['created_at' => now()->subWeekdays(6)])->saveQuietly();

        $updateResponse = $this->actingAs($this->adminUser)
            ->put(route('admin.pensums.update', $pensum), [
                'codigo'      => '31059',
                'nombre'      => 'Intento Tardío',
                'anio_inicio' => 2017,
                'status'      => '1',
            ]);

        $updateResponse->assertRedirect(route('admin.pensums.index'));
        $updateResponse->assertSessionHas('error');

        $deleteResponse = $this->actingAs($this->adminUser)
            ->delete(route('admin.pensums.destroy', $pensum));

        $deleteResponse->assertRedirect(route('admin.pensums.index'));
        $deleteResponse->assertSessionHas('error');

        $this->assertDatabaseHas('pensums', [
            'id'     => $pensum->id,
            'nombre' => 'Nombre Bloqueado',
            'status' => true,
        ]);
    }

    public function test_solo_puede_haber_un_pensum_activo_a_la_vez(): void
    {
        $pensum1 = Pensum::create([
            'codigo'      => '31059',
            'nombre'      => 'Educación Media General',
            'anio_inicio' => 2017,
            'status'      => true,
        ]);

        $this->actingAs($this->adminUser)
            ->post(route('admin.pensums.store'), [
                'codigo'      => '31060',
                'nombre'      => 'Ciencia y Tecnología',
                'anio_inicio' => 2024,
                'status'      => '1',
            ])
            ->assertRedirect(route('admin.pensums.index'));

        $this->assertFalse($pensum1->fresh()->status);
        $this->assertSame(1, Pensum::where('status', true)->count());
        $this->assertSame('31060', Pensum::activoActual()?->codigo);
    }

    public function test_cambio_de_pensum_a_mitad_de_anio_exige_malla_y_reglas(): void
    {
        $pensum1 = Pensum::create([
            'codigo'      => '31059',
            'nombre'      => 'Plan Origen',
            'anio_inicio' => 2017,
            'status'      => true,
        ]);

        $pensum2 = Pensum::create([
            'codigo'      => '31060',
            'nombre'      => 'Plan Destino Sin Malla',
            'anio_inicio' => 2024,
            'status'      => false,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.pensums.activar', $pensum2), [
                'momento_cambio' => 'mitad_anio',
            ]);

        $response->assertRedirect(route('admin.pensums.index'));
        $response->assertSessionHas('error');
        $this->assertTrue($pensum1->fresh()->status);
        $this->assertFalse($pensum2->fresh()->status);
    }

    public function test_bloqueo_de_cambios_de_pensum_en_anio_escolar_de_solo_lectura(): void
    {
        \App\Models\AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-31',
            'status'              => 'Activo',
        ]);

        $anioPasado = \App\Models\AnioEscolar::create([
            'inicio_anio_escolar' => '2025-09-15',
            'cierre_anio_escolar' => '2026-07-31',
            'status'              => 'Inactivo',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->withSession(['anio_escolar_id' => $anioPasado->id])
            ->post(route('admin.pensums.store'), [
                'codigo'      => '31061',
                'nombre'      => 'Bloqueado Solo Lectura',
                'anio_inicio' => 2025,
                'status'      => '1',
            ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('pensums', ['codigo' => '31061']);
    }
}
