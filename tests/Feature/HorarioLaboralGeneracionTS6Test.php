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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class HorarioLaboralGeneracionTS6Test extends TestCase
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
    }

    private function crearPersonal(string $cedula, string $tipo, string $jornada = Personal::JORNADA_COMPLETA, ?int $bloquesDia = null, ?int $bloqueInicio = null): Personal
    {
        $persona = Persona::create([
            'tipo_documento_id' => $this->tipoDoc->id,
            'numero_documento'  => $cedula,
            'primer_nombre'     => 'Persona',
            'primer_apellido'   => $cedula,
            'genero_id'         => $this->genero->id,
            'fecha_nacimiento'  => '1988-01-01',
            'status'            => 1,
        ]);

        return Personal::create([
            'persona_id'      => $persona->id,
            'tipo'            => $tipo,
            'tipo_jornada'    => $jornada,
            'bloques_por_dia' => $bloquesDia,
            'bloque_inicio'   => $bloqueInicio,
            'status'          => true,
        ]);
    }

    public function test_1_generar_todos_faltantes_autocrea_plantillas_y_genera_para_todos(): void
    {
        $admin = $this->crearPersonal('21000001', Personal::TIPO_ADMINISTRATIVO);
        $obrero = $this->crearPersonal('21000002', Personal::TIPO_OBRERO);

        $resumen = app(HorarioLaboralService::class)->generarTodos($this->anioActivo->id, 'faltantes');

        $this->assertSame(2, $resumen['generadas']);
        $this->assertSame(0, $resumen['omitidas_por_edicion']);
        $this->assertSame(0, $resumen['omitidas_rotativa']);

        // 2 plantillas (30 bloques c/u) + 2 personas (30 bloques c/u) = 120
        $this->assertSame(30, HorarioLaboral::default()->delTipo(Personal::TIPO_ADMINISTRATIVO)->count());
        $this->assertSame(30, HorarioLaboral::default()->delTipo(Personal::TIPO_OBRERO)->count());
        $this->assertSame(30, HorarioLaboral::override()->where('personal_id', $admin->id)->count());
        $this->assertSame(30, HorarioLaboral::override()->where('personal_id', $obrero->id)->count());
    }

    public function test_2_modo_faltantes_omite_persona_que_ya_tiene_filas(): void
    {
        $p1 = $this->crearPersonal('21000003', Personal::TIPO_ADMINISTRATIVO);
        $p2 = $this->crearPersonal('21000004', Personal::TIPO_OBRERO);

        $service = app(HorarioLaboralService::class);
        $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $p1->id,
            'dia'             => 1,
            'bloque'          => 1,
            'turno'           => 'tarde',
        ]);

        $resumen = $service->generarTodos($this->anioActivo->id, 'faltantes');

        $this->assertSame(1, $resumen['generadas']);
        $this->assertSame(1, $resumen['omitidas_por_edicion']);
        $this->assertSame(1, HorarioLaboral::override()->where('personal_id', $p1->id)->count());
        $this->assertSame(30, HorarioLaboral::override()->where('personal_id', $p2->id)->count());
    }

    public function test_3_modo_sobrescribir_reemplaza_filas_existentes_por_plantilla(): void
    {
        $p1 = $this->crearPersonal('21000005', Personal::TIPO_ADMINISTRATIVO);

        $service = app(HorarioLaboralService::class);
        $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $p1->id,
            'dia'             => 1,
            'bloque'          => 1,
            'turno'           => 'noche',
        ]);

        $resumen = $service->generarTodos($this->anioActivo->id, 'sobrescribir');

        $this->assertSame(1, $resumen['generadas']);
        $this->assertSame(30, HorarioLaboral::override()->where('personal_id', $p1->id)->count());
        $this->assertDatabaseHas('horario_laborals', [
            'personal_id' => $p1->id,
            'dia'         => 1,
            'bloque'      => 1,
            'turno'       => 'mañana',
        ]);
    }

    public function test_4_jornada_parcial_con_4_bloques_por_dia_genera_20_filas(): void
    {
        $parcial = $this->crearPersonal('21000006', Personal::TIPO_ADMINISTRATIVO, Personal::JORNADA_PARCIAL, 4);

        $resumen = app(HorarioLaboralService::class)->generarTodos($this->anioActivo->id, 'faltantes');

        $this->assertSame(1, $resumen['generadas']);
        $this->assertSame(1, $resumen['parciales_ajustadas']);
        $this->assertSame(20, HorarioLaboral::override()->where('personal_id', $parcial->id)->count());
        $this->assertDatabaseMissing('horario_laborals', [
            'personal_id' => $parcial->id,
            'bloque'      => 5,
        ]);
    }

    public function test_5_jornada_rotativa_se_omite(): void
    {
        $rotativa = $this->crearPersonal('21000007', Personal::TIPO_OBRERO, Personal::JORNADA_ROTATIVA);

        $resumen = app(HorarioLaboralService::class)->generarTodos($this->anioActivo->id, 'faltantes');

        $this->assertSame(0, $resumen['generadas']);
        $this->assertSame(1, $resumen['omitidas_rotativa']);
        $this->assertSame(0, HorarioLaboral::override()->where('personal_id', $rotativa->id)->count());
    }

    public function test_6_restablecer_desde_plantilla_reemplaza_filas_propias(): void
    {
        $personal = $this->crearPersonal('21000008', Personal::TIPO_ADMINISTRATIVO);
        $service = app(HorarioLaboralService::class);

        $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $personal->id,
            'dia'             => 2,
            'bloque'          => 3,
            'turno'           => 'noche',
        ]);

        $creados = $service->restablecerDesdePlantilla($personal->id, $this->anioActivo->id);

        $this->assertSame(30, $creados);
        $this->assertSame(30, HorarioLaboral::override()->where('personal_id', $personal->id)->count());
        $this->assertDatabaseHas('horario_laborals', [
            'personal_id' => $personal->id,
            'dia'         => 2,
            'bloque'      => 3,
            'turno'       => 'mañana',
        ]);
    }

    public function test_7_post_generar_como_admin_y_sin_permiso_403(): void
    {
        $this->crearPersonal('21000009', Personal::TIPO_ADMINISTRATIVO);

        $sinPermiso = User::factory()->create(['activo' => true]);
        $this->actingAs($sinPermiso)
            ->post(route('admin.horario-laboral.generar'), ['modo' => 'faltantes'])
            ->assertStatus(403);

        $admin = User::factory()->create(['activo' => true]);
        $admin->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($admin)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->post(route('admin.horario-laboral.generar'), ['modo' => 'faltantes'])
            ->assertRedirect(route('admin.horario-laboral.index'))
            ->assertSessionHas('resumen_generacion');
    }

    public function test_8_pdf_individual_y_consolidado_con_tipo_devuelven_200_pdf(): void
    {
        $personal = $this->crearPersonal('21000010', Personal::TIPO_ADMINISTRATIVO);
        app(HorarioLaboralService::class)->generarTodos($this->anioActivo->id, 'faltantes');

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo('horario_laboral.ver');

        $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.pdf.individual', $personal->id))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.pdf.consolidado', ['tipo' => 'administrativo']))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_9_parcial_con_bloque_inicio_5_y_4_bloques_sobre_8_genera_b5_a_b8(): void
    {
        $this->configHorario->update(['numero_bloques' => 8]);
        $parcial = $this->crearPersonal('21000011', Personal::TIPO_ADMINISTRATIVO, Personal::JORNADA_PARCIAL, 4, 5);

        $resumen = app(HorarioLaboralService::class)->generarTodos($this->anioActivo->id, 'faltantes');

        $this->assertSame(1, $resumen['generadas']);
        $this->assertSame(0, $resumen['parciales_recortados']);
        $this->assertSame(20, HorarioLaboral::override()->where('personal_id', $parcial->id)->count());

        $bloquesCreados = HorarioLaboral::override()
            ->where('personal_id', $parcial->id)
            ->distinct()
            ->pluck('bloque')
            ->sort()
            ->values()
            ->all();

        $this->assertSame([5, 6, 7, 8], $bloquesCreados);
    }

    public function test_10_parcial_con_bloque_inicio_null_genera_desde_b1(): void
    {
        $this->configHorario->update(['numero_bloques' => 8]);
        $parcial = $this->crearPersonal('21000012', Personal::TIPO_ADMINISTRATIVO, Personal::JORNADA_PARCIAL, 4, null);

        app(HorarioLaboralService::class)->generarTodos($this->anioActivo->id, 'faltantes');

        $bloquesCreados = HorarioLaboral::override()
            ->where('personal_id', $parcial->id)
            ->distinct()
            ->pluck('bloque')
            ->sort()
            ->values()
            ->all();

        $this->assertSame([1, 2, 3, 4], $bloquesCreados);
    }

    public function test_11_parcial_con_bloque_inicio_7_y_4_bloques_recorta_a_b7_b8_y_reporta(): void
    {
        $this->configHorario->update(['numero_bloques' => 8]);
        $parcial = $this->crearPersonal('21000013', Personal::TIPO_OBRERO, Personal::JORNADA_PARCIAL, 4, 7);

        $resumen = app(HorarioLaboralService::class)->generarTodos($this->anioActivo->id, 'faltantes');

        $this->assertSame(1, $resumen['generadas']);
        $this->assertSame(1, $resumen['parciales_recortados']);
        $this->assertSame(10, HorarioLaboral::override()->where('personal_id', $parcial->id)->count());

        $bloquesCreados = HorarioLaboral::override()
            ->where('personal_id', $parcial->id)
            ->distinct()
            ->pluck('bloque')
            ->sort()
            ->values()
            ->all();

        $this->assertSame([7, 8], $bloquesCreados);
    }

    public function test_12_restablecer_desde_plantilla_en_parcial_con_bloque_inicio_5_vuelve_a_b5_b8(): void
    {
        $this->configHorario->update(['numero_bloques' => 8]);
        $parcial = $this->crearPersonal('21000014', Personal::TIPO_ADMINISTRATIVO, Personal::JORNADA_PARCIAL, 4, 5);
        $service = app(HorarioLaboralService::class);

        $service->asignar([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $parcial->id,
            'dia'             => 1,
            'bloque'          => 1,
            'turno'           => 'noche',
        ]);

        $creados = $service->restablecerDesdePlantilla($parcial->id, $this->anioActivo->id);

        $this->assertSame(20, $creados);
        $this->assertDatabaseMissing('horario_laborals', ['personal_id' => $parcial->id, 'bloque' => 1]);
        $this->assertDatabaseHas('horario_laborals', ['personal_id' => $parcial->id, 'bloque' => 5]);
        $this->assertDatabaseHas('horario_laborals', ['personal_id' => $parcial->id, 'bloque' => 8]);
    }

    public function test_13_store_personal_guarda_bloque_inicio_correctamente(): void
    {
        $this->configHorario->update(['numero_bloques' => 8]);

        $admin = User::factory()->create(['activo' => true]);
        $admin->givePermissionTo(['horario_laboral.ver', 'horario_laboral.gestionar']);

        $this->actingAs($admin)
            ->post(route('admin.horario-laboral.personal.store'), [
                'tipo_documento_id' => $this->tipoDoc->id,
                'numero_documento'  => '21000015',
                'primer_nombre'     => 'Marta',
                'primer_apellido'   => 'Ruiz',
                'tipo'              => Personal::TIPO_ADMINISTRATIVO,
                'tipo_jornada'      => Personal::JORNADA_PARCIAL,
                'bloques_por_dia'   => 4,
                'bloque_inicio'     => 5,
            ])
            ->assertRedirect(route('admin.horario-laboral.index'));

        $this->assertDatabaseHas('personal', [
            'tipo'            => Personal::TIPO_ADMINISTRATIVO,
            'tipo_jornada'    => Personal::JORNADA_PARCIAL,
            'bloques_por_dia' => 4,
            'bloque_inicio'   => 5,
        ]);
    }

    public function test_14_show_sin_generar_para_parcial_con_bloque_inicio_5_muestra_referencia_b5_b8_en_gris(): void
    {
        $this->configHorario->update(['numero_bloques' => 8]);
        $parcial = $this->crearPersonal('21000016', Personal::TIPO_ADMINISTRATIVO, Personal::JORNADA_PARCIAL, 4, 5);

        $service = app(HorarioLaboralService::class);
        $todos = [];
        for ($d = 1; $d <= 5; $d++) {
            for ($b = 1; $b <= 8; $b++) {
                $todos[] = ['dia' => $d, 'bloque' => $b, 'turno' => 'mañana'];
            }
        }
        $service->guardarDefault(Personal::TIPO_ADMINISTRATIVO, $this->anioActivo->id, $todos);

        $efectiva = $service->matrizEfectiva($parcial->id, $this->anioActivo->id);
        $this->assertSame('default', $efectiva['origen']);
        $this->assertArrayNotHasKey(1, $efectiva['matriz'][1]);
        $this->assertArrayHasKey(5, $efectiva['matriz'][1]);
        $this->assertArrayHasKey(8, $efectiva['matriz'][1]);

        $usuario = User::factory()->create(['activo' => true]);
        $usuario->givePermissionTo('horario_laboral.ver');

        $this->actingAs($usuario)
            ->withSession(['anio_escolar_id' => $this->anioActivo->id])
            ->get(route('admin.horario-laboral.show', $parcial->id))
            ->assertStatus(200)
            ->assertSee('B5–B8')
            ->assertSee('Sin generar')
            ->assertSee('Referencia');
    }
}
