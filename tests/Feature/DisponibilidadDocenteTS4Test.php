<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\CalendarioAcademico;
use App\Models\Docente;
use App\Models\DocenteIndisponibilidad;
use App\Models\User;
use App\Services\GeneradorHorarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DisponibilidadDocenteTS4Test extends TestCase
{
    use RefreshDatabase;

    private AnioEscolar $anioEscolar;
    private CalendarioAcademico $calendario;
    private Docente $docente;
    private User $userDocente;
    private User $userSubdirectora;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\TipoDocumentoSeeder::class,
            \Database\Seeders\GeneroSeeder::class,
        ]);

        Permission::firstOrCreate(['name' => 'mi_disponibilidad.ver', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'solicitudes_disponibilidad.ver', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'solicitudes_disponibilidad.gestionar', 'guard_name' => 'web']);

        $rolDocente = Role::firstOrCreate(['name' => 'Docente', 'guard_name' => 'web']);
        $rolDocente->givePermissionTo('mi_disponibilidad.ver');

        $rolSubdirectora = Role::firstOrCreate(['name' => 'Subdirectora', 'guard_name' => 'web']);
        $rolSubdirectora->givePermissionTo(['solicitudes_disponibilidad.ver', 'solicitudes_disponibilidad.gestionar']);

        $this->anioEscolar = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-01',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        $this->calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'estado' => 'confirmado',
            'fecha_confirmacion' => now(),
            'fecha_apertura_disponibilidad' => now()->subDays(2)->toDateString(),
            'fecha_cierre_disponibilidad' => now()->addDays(5)->toDateString(),
        ]);

        $tipoDocId = DB::table('tipo_documentos')->value('id');
        $generoId = DB::table('generos')->value('id');

        $personaDocId = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Elena',
            'primer_apellido' => 'García',
            'numero_documento' => '18000001',
            'fecha_nacimiento' => '1988-04-12',
            'email' => 'elena.garcia@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->docente = Docente::create([
            'codigo' => 'DOC-TS4',
            'persona_id' => $personaDocId,
            'status' => true,
        ]);

        $this->userDocente = User::factory()->create([
            'persona_id' => $personaDocId,
            'rol_principal' => 'Docente',
            'email_verified_at' => now(),
        ]);
        $this->userDocente->assignRole($rolDocente);

        $this->userSubdirectora = User::factory()->create([
            'rol_principal' => 'Subdirectora',
            'email_verified_at' => now(),
        ]);
        $this->userSubdirectora->assignRole($rolSubdirectora);
    }

    public function test_docente_crea_solicitud_en_estado_pendiente_y_puede_cancelarla(): void
    {
        $this->actingAs($this->userDocente)
            ->get(route('admin.mi-disponibilidad.index'))
            ->assertStatus(200)
            ->assertSee('Mi Disponibilidad')
            ->assertSee('Nueva Solicitud');

        $this->actingAs($this->userDocente)
            ->get(route('admin.mi-disponibilidad.create'))
            ->assertStatus(200)
            ->assertSee('Nueva Solicitud de Disponibilidad')
            ->assertSee('Enviar Solicitudes');

        $this->actingAs($this->userDocente)
            ->post(route('admin.mi-disponibilidad.store'), [
                'solicitudes' => [
                    [
                        'dia' => 2,
                        'bloque' => 1,
                        'tipo' => 'prohibido',
                        'motivo' => 'Cita médica los martes',
                    ],
                    [
                        'dia' => 4,
                        'bloque' => 3,
                        'tipo' => 'no_preferente',
                        'motivo' => 'Coordinación externa',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.mi-disponibilidad.index'))
            ->assertSessionHas('success');

        $solicitud1 = DocenteIndisponibilidad::where('docente_id', $this->docente->id)
            ->where('dia', 2)
            ->where('bloque', 1)
            ->firstOrFail();

        $solicitud2 = DocenteIndisponibilidad::where('docente_id', $this->docente->id)
            ->where('dia', 4)
            ->where('bloque', 3)
            ->firstOrFail();

        $this->assertEquals('pendiente', $solicitud1->estado);
        $this->assertEquals('prohibido', $solicitud1->tipo);
        $this->assertEquals($this->calendario->id, $solicitud1->calendario_academico_id);
        $this->assertEquals($this->anioEscolar->id, $solicitud1->anio_escolar_id);

        $this->assertEquals('pendiente', $solicitud2->estado);
        $this->assertEquals('no_preferente', $solicitud2->tipo);

        // Puede cancelar mientras esté pendiente
        $this->actingAs($this->userDocente)
            ->delete(route('admin.mi-disponibilidad.destroy', $solicitud1->id))
            ->assertRedirect(route('admin.mi-disponibilidad.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('docente_indisponibilidad', ['id' => $solicitud1->id]);
        $this->assertDatabaseHas('docente_indisponibilidad', ['id' => $solicitud2->id]);
    }

    public function test_subdirectora_aprueba_y_rechaza_solicitudes_de_disponibilidad(): void
    {
        $solAprobar = DocenteIndisponibilidad::create([
            'docente_id' => $this->docente->id,
            'anio_escolar_id' => $this->anioEscolar->id,
            'calendario_academico_id' => $this->calendario->id,
            'dia' => 2,
            'bloque' => 1,
            'tipo' => 'prohibido',
            'estado' => 'pendiente',
            'motivo' => 'Postgrado martes',
        ]);

        $solRechazar = DocenteIndisponibilidad::create([
            'docente_id' => $this->docente->id,
            'anio_escolar_id' => $this->anioEscolar->id,
            'calendario_academico_id' => $this->calendario->id,
            'dia' => 3,
            'bloque' => 2,
            'tipo' => 'prohibido',
            'estado' => 'pendiente',
            'motivo' => 'Trámite personal',
        ]);

        $this->actingAs($this->userSubdirectora)
            ->get(route('admin.solicitudes-disponibilidad.index'))
            ->assertStatus(200)
            ->assertSee('Postgrado martes')
            ->assertSee('Trámite personal');

        $this->actingAs($this->userSubdirectora)
            ->post(route('admin.solicitudes-disponibilidad.aprobar', $solAprobar->id))
            ->assertSessionHas('success');

        $this->actingAs($this->userSubdirectora)
            ->post(route('admin.solicitudes-disponibilidad.rechazar', $solRechazar->id))
            ->assertSessionHas('success');

        $this->assertEquals('aprobada', $solAprobar->fresh()->estado);
        $this->assertEquals('rechazada', $solRechazar->fresh()->estado);

        // El docente NO puede cancelar una solicitud ya aprobada
        $this->actingAs($this->userDocente)
            ->delete(route('admin.mi-disponibilidad.destroy', $solAprobar->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('docente_indisponibilidad', ['id' => $solAprobar->id]);
    }

    public function test_generador_horario_solo_aplica_indisponibilidades_aprobadas(): void
    {
        // Pendiente: día 1, bloque 1 -> debe ser ignorada
        DocenteIndisponibilidad::create([
            'docente_id' => $this->docente->id,
            'anio_escolar_id' => $this->anioEscolar->id,
            'calendario_academico_id' => $this->calendario->id,
            'dia' => 1,
            'bloque' => 1,
            'tipo' => 'prohibido',
            'estado' => 'pendiente',
            'motivo' => 'Pendiente',
        ]);

        // Rechazada: día 2, bloque 2 -> debe ser ignorada
        DocenteIndisponibilidad::create([
            'docente_id' => $this->docente->id,
            'anio_escolar_id' => $this->anioEscolar->id,
            'calendario_academico_id' => $this->calendario->id,
            'dia' => 2,
            'bloque' => 2,
            'tipo' => 'prohibido',
            'estado' => 'rechazada',
            'motivo' => 'Rechazada',
        ]);

        // Aprobada: día 3, bloque 3 -> debe bloquearse en el generador
        DocenteIndisponibilidad::create([
            'docente_id' => $this->docente->id,
            'anio_escolar_id' => $this->anioEscolar->id,
            'calendario_academico_id' => $this->calendario->id,
            'dia' => 3,
            'bloque' => 3,
            'tipo' => 'prohibido',
            'estado' => 'aprobada',
            'motivo' => 'Aprobada',
        ]);

        $matrices = app(GeneradorHorarioService::class)->InicializarMatrices($this->anioEscolar->id);
        $docenteOcupado = $matrices['docenteOcupado'];

        $this->assertArrayNotHasKey($this->docente->id . '_1_1', $docenteOcupado);
        $this->assertArrayNotHasKey($this->docente->id . '_2_2', $docenteOcupado);
        $this->assertTrue($docenteOcupado[$this->docente->id . '_3_3'] ?? false);
    }

    public function test_ventana_disponibilidad_rechaza_antes_de_apertura_y_despues_de_cierre_y_permite_en_rango(): void
    {
        // 1. Antes de la apertura
        $this->calendario->update([
            'fecha_apertura_disponibilidad' => now()->addDays(2)->toDateString(),
            'fecha_cierre_disponibilidad' => now()->addDays(7)->toDateString(),
        ]);

        $this->actingAs($this->userDocente)
            ->get(route('admin.mi-disponibilidad.index'))
            ->assertStatus(200)
            ->assertDontSee('Nueva Solicitud');

        $this->actingAs($this->userDocente)
            ->get(route('admin.mi-disponibilidad.create'))
            ->assertRedirect(route('admin.mi-disponibilidad.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->userDocente)
            ->post(route('admin.mi-disponibilidad.store'), [
                'solicitudes' => [
                    ['dia' => 1, 'bloque' => 1, 'tipo' => 'prohibido', 'motivo' => 'Fuera de fecha'],
                ],
            ])
            ->assertRedirect(route('admin.mi-disponibilidad.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('docente_indisponibilidad', 0);

        // 2. Después del cierre
        $this->calendario->update([
            'fecha_apertura_disponibilidad' => now()->subDays(10)->toDateString(),
            'fecha_cierre_disponibilidad' => now()->subDays(2)->toDateString(),
        ]);

        $this->actingAs($this->userDocente)
            ->get(route('admin.mi-disponibilidad.create'))
            ->assertRedirect(route('admin.mi-disponibilidad.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->userDocente)
            ->post(route('admin.mi-disponibilidad.store'), [
                'solicitudes' => [
                    ['dia' => 1, 'bloque' => 1, 'tipo' => 'prohibido', 'motivo' => 'Ya cerró'],
                ],
            ])
            ->assertRedirect(route('admin.mi-disponibilidad.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('docente_indisponibilidad', 0);

        // 3. Dentro del rango permitido
        $this->calendario->update([
            'fecha_apertura_disponibilidad' => now()->subDay()->toDateString(),
            'fecha_cierre_disponibilidad' => now()->addDay()->toDateString(),
        ]);

        $this->actingAs($this->userDocente)
            ->get(route('admin.mi-disponibilidad.create'))
            ->assertStatus(200);

        $this->actingAs($this->userDocente)
            ->post(route('admin.mi-disponibilidad.store'), [
                'solicitudes' => [
                    ['dia' => 1, 'bloque' => 1, 'tipo' => 'prohibido', 'motivo' => 'En ventana activa'],
                ],
            ])
            ->assertRedirect(route('admin.mi-disponibilidad.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('docente_indisponibilidad', [
            'docente_id' => $this->docente->id,
            'dia' => 1,
            'bloque' => 1,
            'estado' => 'pendiente',
        ]);
    }
}
