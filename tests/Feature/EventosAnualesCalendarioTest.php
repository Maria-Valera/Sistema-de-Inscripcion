<?php

namespace Tests\Feature;

use App\Enums\EstadoCalendario;
use App\Enums\EstadoLapso;
use App\Models\AnioEscolar;
use App\Models\CalendarioAcademico;
use App\Models\CalendarioDia;
use App\Models\EventoAnual;
use App\Models\Lapso;
use App\Models\User;
use App\Services\Calendario\ReporteCalendarioService;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EventosAnualesCalendarioTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create([
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Admin',
        ]);
        $this->admin->assignRole('Admin');
    }

    public function test_eventos_anuales_precargan_feriados_y_sincronizan_calendarios_pasados_activos_y_futuros_y_cronograma(): void
    {
        // Crear 2 calendarios existentes (pasado 2025-2026 y activo 2026-2027)
        $anioPasado = AnioEscolar::create([
            'inicio_anio_escolar' => '2025-09-15',
            'cierre_anio_escolar' => '2026-07-31',
            'status' => 'Inactivo',
        ]);
        $anioActivo = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        $calPasado = CalendarioAcademico::create([
            'anio_escolar_id' => $anioPasado->id,
            'estado' => EstadoCalendario::Confirmado,
            'fecha_confirmacion' => now(),
        ]);
        $calActivo = CalendarioAcademico::create([
            'anio_escolar_id' => $anioActivo->id,
            'estado' => EstadoCalendario::Confirmado,
            'fecha_confirmacion' => now(),
        ]);

        session(['anio_escolar_id' => $anioActivo->id]);

        // 1. La vista carga los 14 feriados oficiales de Venezuela por defecto
        $this->actingAs($this->admin)
            ->get(route('admin.calendario_academico.eventos_anuales.index'))
            ->assertOk()
            ->assertSee('Eventos Anuales y Feriados Configurables')
            ->assertSee('Batalla de Carabobo')
            ->assertSee('Lunes de Carnaval');

        $this->assertSame(14, EventoAnual::count());

        // 2. Crear un evento anual personalizado (15 de Enero: Día del Maestro) -> se propaga a pasado y activo
        $this->actingAs($this->admin)
            ->post(route('admin.calendario_academico.eventos_anuales.store'), [
                'nombre' => 'Día del Maestro',
                'mes' => 1,
                'dia' => 15,
                'categoria' => 'laborable',
                'es_efemeride' => 1,
                'aplica_personal' => 1,
                'aplica_estudiantes' => 1,
                'programacion' => 'Acto cultural docente institucional',
            ])
            ->assertRedirect(route('admin.calendario_academico.eventos_anuales.index'))
            ->assertSessionHas('success');

        $evento = EventoAnual::where('nombre', 'Día del Maestro')->firstOrFail();

        $this->assertDatabaseHas('calendario_dias', [
            'calendario_id' => $calPasado->id,
            'evento_anual_id' => $evento->id,
            'texto_extraido' => 'Día del Maestro',
            'programacion' => 'Acto cultural docente institucional',
        ]);
        $this->assertDatabaseHas('calendario_dias', [
            'calendario_id' => $calActivo->id,
            'evento_anual_id' => $evento->id,
            'texto_extraido' => 'Día del Maestro',
        ]);

        // 3. Se refleja en el Cronograma de Actividades PDF (Lapso 2 abarca Enero)
        $lapso2 = Lapso::create([
            'anio_escolar_id' => $anioActivo->id,
            'calendario_academico_id' => $calActivo->id,
            'numero' => 2,
            'nombre' => 'Lapso 2',
            'fecha_inicio' => '2027-01-07',
            'fecha_fin' => '2027-03-31',
            'fecha_limite_carga' => '2027-04-05 23:59:59',
            'estado' => EstadoLapso::Abierto,
        ]);

        $datosCrono = app(ReporteCalendarioService::class)->datosCronogramaPdf($calActivo, $lapso2);
        $this->assertTrue(
            collect($datosCrono['semanas'])->contains(fn ($s) => str_contains($s['programacion'], 'Acto cultural docente institucional'))
        );

        // 4. Un calendario FUTURO nuevo hereda automáticamente el evento anual creado
        $anioFuturo = AnioEscolar::create([
            'inicio_anio_escolar' => '2027-09-15',
            'cierre_anio_escolar' => '2028-07-31',
            'status' => 'Inactivo',
        ]);
        $calFuturo = CalendarioAcademico::create([
            'anio_escolar_id' => $anioFuturo->id,
            'estado' => EstadoCalendario::PendienteRevision,
        ]);

        $this->assertDatabaseHas('calendario_dias', [
            'calendario_id' => $calFuturo->id,
            'evento_anual_id' => $evento->id,
            'texto_extraido' => 'Día del Maestro',
        ]);

        // 5. Eliminar el evento anual lo limpia de todos los calendarios
        $this->actingAs($this->admin)
            ->delete(route('admin.calendario_academico.eventos_anuales.destroy', $evento))
            ->assertRedirect(route('admin.calendario_academico.eventos_anuales.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, CalendarioDia::where('evento_anual_id', $evento->id)->count());
    }
}
