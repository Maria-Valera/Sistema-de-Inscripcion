<?php

namespace Tests\Feature;

use App\Livewire\Admin\Auditoria\IndexAuditoria;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\Auditoria;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditoriaBitacoraTS5Test extends TestCase
{
    use RefreshDatabase;

    protected AnioEscolar $anioActivo;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->anioActivo = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status'              => 'Activo',
        ]);

        Permission::firstOrCreate(['name' => 'usuarios_accesos.ver', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'usuarios_accesos.gestionar', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'auditoria.ver', 'guard_name' => 'web']);

        $this->adminUser = User::factory()->create([
            'email_verified_at'     => now(),
            'debe_cambiar_password' => false,
            'activo'                => true,
        ]);
        $this->adminUser->givePermissionTo([
            'usuarios_accesos.ver',
            'usuarios_accesos.gestionar',
            'auditoria.ver',
        ]);
    }

    public function test_1_role_store_crea_auditoria_crear_rol(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.roles.modales.store'), [
                'name'                   => 'Coordinador',
                'permisos_seleccionados' => ['auditoria.ver'],
            ]);

        $response->assertRedirect(route('admin.roles.index'));

        $role = Role::where('name', 'Coordinador')->firstOrFail();

        $this->assertDatabaseHas('auditorias', [
            'accion'         => 'crear_rol',
            'auditable_type' => Role::class,
            'auditable_id'   => $role->id,
        ]);

        $auditoria = Auditoria::where('accion', 'crear_rol')
            ->where('auditable_id', $role->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Coordinador', $auditoria->valores_nuevos['name']);
        $this->assertSame(['auditoria.ver'], $auditoria->valores_nuevos['permissions']);
    }

    public function test_2_role_update_registra_sincronizar_permisos_rol_con_diff(): void
    {
        $role = Role::create(['name' => 'Supervisor', 'guard_name' => 'web']);
        $role->syncPermissions(['auditoria.ver']);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.roles.modales.update', $role->id), [
                'name'                   => 'Supervisor',
                'permisos_seleccionados' => ['usuarios_accesos.ver', 'auditoria.ver'],
            ]);

        $response->assertRedirect(route('admin.roles.index'));

        $auditoria = Auditoria::where('accion', 'sincronizar_permisos_rol')
            ->where('auditable_type', Role::class)
            ->where('auditable_id', $role->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertSame(['auditoria.ver'], $auditoria->valores_anteriores['permissions']);
        $this->assertSame(['auditoria.ver', 'usuarios_accesos.ver'], $auditoria->valores_nuevos['permissions']);
    }

    public function test_3_role_destroy_registra_eliminar_rol(): void
    {
        $role = Role::create(['name' => 'Temporal', 'guard_name' => 'web']);
        $role->syncPermissions(['auditoria.ver']);
        $roleId = $role->id;

        $response = $this->actingAs($this->adminUser)
            ->delete(route('admin.roles.destroy', $roleId));

        $response->assertRedirect(route('admin.roles.index'));

        $auditoria = Auditoria::where('accion', 'eliminar_rol')
            ->where('auditable_type', Role::class)
            ->where('auditable_id', $roleId)
            ->latest('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertSame('Temporal', $auditoria->valores_anteriores['name']);
        $this->assertSame(['auditoria.ver'], $auditoria->valores_anteriores['permissions']);
    }

    public function test_4_regresion_actualizar_user_email_genera_auditoria_por_trait(): void
    {
        $user = User::factory()->create([
            'email'                 => 'antes@example.com',
            'email_verified_at'     => now(),
            'debe_cambiar_password' => false,
            'activo'                => true,
        ]);

        $this->actingAs($this->adminUser);
        $user->email = 'despues@example.com';
        $user->save();

        $auditoria = Auditoria::where('accion', 'actualizar')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertSame('antes@example.com', $auditoria->valores_anteriores['email']);
        $this->assertSame('despues@example.com', $auditoria->valores_nuevos['email']);
    }

    public function test_5_regresion_crear_inscripcion_genera_auditoria_por_trait(): void
    {
        $tipoDoc = TipoDocumento::firstOrCreate(['id' => 1], ['nombre' => 'V', 'status' => 1]);
        $genero = Genero::firstOrCreate(['id' => 1], ['genero' => 'Femenino', 'status' => 1]);

        $persona = Persona::create([
            'tipo_documento_id' => $tipoDoc->id,
            'numero_documento'  => '30111222',
            'primer_nombre'     => 'Carlos',
            'primer_apellido'   => 'Pérez',
            'genero_id'         => $genero->id,
            'fecha_nacimiento'  => '2012-03-10',
            'status'            => 1,
        ]);

        $alumno = Alumno::create([
            'persona_id'   => $persona->id,
            'talla_zapato' => '36',
            'peso'         => 45,
            'estatura'     => 1.50,
            'status'       => 1,
        ]);

        $grado = Grado::create([
            'numero_grado'  => 1,
            'capacidad_max' => 35,
            'min_seccion'   => 1,
            'max_seccion'   => 3,
            'status'        => 1,
        ]);

        $seccion = Seccion::create([
            'nombre'          => 'A',
            'grado_id'        => $grado->id,
            'cantidad_actual' => 1,
            'status'          => 1,
        ]);

        $this->actingAs($this->adminUser);

        $inscripcion = Inscripcion::create([
            'anio_escolar_id'  => $this->anioActivo->id,
            'alumno_id'        => $alumno->id,
            'grado_id'         => $grado->id,
            'seccion_id'       => $seccion->id,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status'           => 'Activo',
        ]);

        $this->assertDatabaseHas('auditorias', [
            'accion'         => 'crear',
            'auditable_type' => Inscripcion::class,
            'auditable_id'   => $inscripcion->id,
        ]);
    }

    public function test_6_exportar_pdf_con_permiso_devuelve_200_pdf(): void
    {
        Auditoria::registrar('crear_rol', null, null, ['name' => 'Test'], 'Prueba PDF');

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.auditoria.export.pdf'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_7_exportar_csv_con_permiso_devuelve_200_csv_con_bom(): void
    {
        Auditoria::registrar('crear_rol', null, null, ['name' => 'TestCsv'], 'Prueba CSV');

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.auditoria.export.csv'));

        $response->assertStatus(200);
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));

        $contenido = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('Prueba CSV', $contenido);
    }

    public function test_8_filtro_fecha_desde_hasta_reduce_filas_en_csv(): void
    {
        DB::table('auditorias')->whereNotNull('id')->delete();

        DB::table('auditorias')->insert([
            [
                'user_id'       => $this->adminUser->id,
                'usuario_email' => $this->adminUser->email,
                'accion'        => 'crear',
                'descripcion'   => 'Evento Octubre 01',
                'created_at'    => '2026-10-01 10:00:00',
            ],
            [
                'user_id'       => $this->adminUser->id,
                'usuario_email' => $this->adminUser->email,
                'accion'        => 'crear',
                'descripcion'   => 'Evento Octubre 15',
                'created_at'    => '2026-10-15 10:00:00',
            ],
            [
                'user_id'       => $this->adminUser->id,
                'usuario_email' => $this->adminUser->email,
                'accion'        => 'crear',
                'descripcion'   => 'Evento Octubre 30',
                'created_at'    => '2026-10-30 10:00:00',
            ],
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.auditoria.export.csv', [
                'fechaDesde' => '2026-10-10',
                'fechaHasta' => '2026-10-20',
            ]));

        $response->assertStatus(200);
        $contenido = trim($response->streamedContent());
        $lineas = preg_split('/\r\n|\r|\n/', $contenido);

        // 1 cabecera + 1 fila filtrada = 2 líneas
        $this->assertCount(2, $lineas);
        $this->assertStringContainsString('Evento Octubre 15', $contenido);
        $this->assertStringNotContainsString('Evento Octubre 01', $contenido);
        $this->assertStringNotContainsString('Evento Octubre 30', $contenido);
    }

    public function test_9_filtro_accion_reduce_csv_solo_a_esa_accion(): void
    {
        DB::table('auditorias')->whereNotNull('id')->delete();

        Auditoria::registrar('crear', null, null, null, 'SoloCrear');
        Auditoria::registrar('eliminar', null, null, null, 'SoloEliminar');

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.auditoria.export.csv', [
                'filtroAccion' => 'crear',
            ]));

        $response->assertStatus(200);
        $contenido = trim($response->streamedContent());
        $lineas = preg_split('/\r\n|\r|\n/', $contenido);

        $this->assertCount(2, $lineas);
        $this->assertStringContainsString('SoloCrear', $contenido);
        $this->assertStringNotContainsString('SoloEliminar', $contenido);
    }

    public function test_10_sin_permiso_auditoria_ver_retorna_403_en_pdf_y_csv(): void
    {
        $sinPermiso = User::factory()->create([
            'email_verified_at'     => now(),
            'debe_cambiar_password' => false,
            'activo'                => true,
        ]);

        $this->actingAs($sinPermiso)
            ->get(route('admin.auditoria.export.pdf'))
            ->assertStatus(403);

        $this->actingAs($sinPermiso)
            ->get(route('admin.auditoria.export.csv'))
            ->assertStatus(403);
    }

    public function test_11_livewire_index_auditoria_renderiza_botones_exportacion(): void
    {
        $this->actingAs($this->adminUser);

        Auditoria::registrar('crear_rol', null, null, null, 'RegistroRoleTest');
        Auditoria::registrar('eliminar_rol', null, null, null, 'RegistroEliminarTest');

        Livewire::test(IndexAuditoria::class)
            ->assertStatus(200)
            ->assertSee('Exportar PDF')
            ->assertSee('Exportar CSV')
            ->set('filtroAccion', 'crear_rol')
            ->assertSee('RegistroRoleTest')
            ->assertDontSee('RegistroEliminarTest');
    }

    public function test_12_role_update_cambio_de_nombre_genera_actualizar_rol(): void
    {
        $role = Role::create(['name' => 'NombreViejo', 'guard_name' => 'web']);

        $this->actingAs($this->adminUser)
            ->post(route('admin.roles.modales.update', $role->id), [
                'name'                   => 'NombreNuevo',
                'permisos_seleccionados' => [],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $auditoria = Auditoria::where('accion', 'actualizar_rol')
            ->where('auditable_type', Role::class)
            ->where('auditable_id', $role->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertSame('NombreViejo', $auditoria->valores_anteriores['name']);
        $this->assertSame('NombreNuevo', $auditoria->valores_nuevos['name']);
    }

    public function test_13_livewire_muestra_diff_de_permisos_agregados_y_quitados(): void
    {
        Permission::firstOrCreate(['name' => 'horarios.ver', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'horarios.gestionar', 'guard_name' => 'web']);

        $role = Role::create(['name' => 'Docente', 'guard_name' => 'web']);
        $role->syncPermissions(['auditoria.ver', 'horarios.ver']);

        $this->actingAs($this->adminUser)
            ->post(route('admin.roles.modales.update', $role->id), [
                'name'                   => 'Docente',
                'permisos_seleccionados' => ['auditoria.ver', 'horarios.gestionar'],
            ])
            ->assertRedirect(route('admin.roles.index'));

        Livewire::test(IndexAuditoria::class)
            ->assertStatus(200)
            ->assertSee('Permisos del rol actualizados')
            ->assertSee('Rol Docente — Permisos actualizados')
            ->assertSee('+ Agregados: horarios.gestionar')
            ->assertSee('− Quitados: horarios.ver');
    }
}
