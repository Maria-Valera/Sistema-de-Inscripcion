<?php

namespace Tests\Feature;

use App\Enums\EstadoCalendario;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\Docente;
use App\Models\Estado;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\GradoSeccion;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\Notas\ReporteAplazadosService;
use App\Services\Notas\SeguimientoDocentesService;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ControlDocentesYAplazadosTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $subdirectora;
    protected User $docenteUser;
    protected AnioEscolar $anio;
    protected Lapso $lapso;
    protected Corte $corteVencido;
    protected Corte $corteEnPlazo;
    protected CargaAcademica $carga;
    protected Inscripcion $insc1;
    protected Inscripcion $insc2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $tipoDoc = TipoDocumento::create(['nombre' => 'V', 'status' => true]);
        $genero = Genero::create(['genero' => 'Femenino', 'status' => true]);
        $pais = Pais::create(['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => true]);
        $estado = Estado::create(['nombre_estado' => 'Portuguesa', 'pais_id' => $pais->id, 'status' => true]);
        $municipio = Municipio::create(['nombre_municipio' => 'Araure', 'estado_id' => $estado->id, 'status' => true]);
        $localidad = Localidad::create(['nombre_localidad' => 'Baraure', 'municipio_id' => $municipio->id, 'status' => true]);

        $this->anio = AnioEscolar::create([
            'inicio_anio_escolar' => now()->subMonths(2)->toDateString(),
            'cierre_anio_escolar' => now()->addMonths(8)->toDateString(),
            'status' => 'Activo',
        ]);

        ConfiguracionEvaluacion::create([
            'anio_escolar_id' => $this->anio->id,
            'nota_minima' => 1,
            'nota_maxima' => 20,
            'nota_aprobatoria' => 10,
            'regla_redondeo' => 'half_up',
            'porcentaje_alerta_reprobados' => 30.00,
            'max_lapsos' => 3,
            'momentos_quedada' => 4,
            'max_areas_pendientes' => 2,
        ]);

        $calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $this->anio->id,
            'estado' => EstadoCalendario::Confirmado,
            'fecha_confirmacion' => now(),
        ]);

        $this->admin = $this->crearUsuario('Admin');
        $this->subdirectora = $this->crearUsuario('Subdirectora');

        $personaDoc = Persona::create([
            'primer_nombre' => 'Carolina',
            'primer_apellido' => 'Ramos',
            'numero_documento' => '15000010',
            'fecha_nacimiento' => '1986-03-10',
            'tipo_documento_id' => $tipoDoc->id,
            'genero_id' => $genero->id,
            'localidad_id' => $localidad->id,
            'email' => 'carolina.ctrl@test.com',
            'status' => true,
        ]);
        $docente = Docente::create(['anio_escolar_id' => $this->anio->id, 'persona_id' => $personaDoc->id, 'status' => true]);
        $this->docenteUser = $this->crearUsuario('Docente', $personaDoc->id);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 2, 'grado_id' => $grado->id, 'status' => true]);
        $gs = GradoSeccion::create(['grado_id' => $grado->id, 'seccion_id' => $seccion->id, 'status' => true]);
        $area = AreaFormacion::create(['nombre_area_formacion' => 'Matemáticas', 'codigo_area' => 3, 'siglas' => 'MAT', 'bloques_semanales' => 4, 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $grado->id, 'area_formacion_id' => $area->id, 'escala' => 'numerica', 'status' => true]);

        $this->carga = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
            'activa' => true,
        ]);

        $this->lapso = Lapso::create([
            'anio_escolar_id' => $this->anio->id,
            'calendario_academico_id' => $calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => now()->subDays(30)->toDateString(),
            'fecha_fin' => now()->addDays(40)->toDateString(),
            'fecha_limite_carga' => now()->addDays(42),
            'estado' => EstadoLapso::Abierto,
        ]);

        $this->corteVencido = Corte::create([
            'lapso_id' => $this->lapso->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20,
            'nota_minima_corte' => 10,
            'fecha_inicio' => now()->subDays(25)->toDateString(),
            'fecha_fin' => now()->subDays(5)->toDateString(),
            'fecha_limite_carga' => now()->subDays(3),
            'estado' => EstadoCorte::Abierto,
        ]);

        $this->corteEnPlazo = Corte::create([
            'lapso_id' => $this->lapso->id,
            'numero' => 2,
            'nombre' => 'Corte 2',
            'peso_lapso' => 20,
            'nota_minima_corte' => 10,
            'fecha_inicio' => now()->subDays(2)->toDateString(),
            'fecha_fin' => now()->addDays(15)->toDateString(),
            'fecha_limite_carga' => now()->addDays(17),
            'estado' => EstadoCorte::Abierto,
        ]);

        $this->insc1 = $this->crearInscripcion('Maria', 'Valera', '34001001', $grado->id, $seccion->id, $tipoDoc->id, $genero->id, $localidad->id);
        $this->insc2 = $this->crearInscripcion('Carlos', 'Perez', '34001002', $grado->id, $seccion->id, $tipoDoc->id, $genero->id, $localidad->id);

        session(['anio_escolar_id' => $this->anio->id]);
    }

    public function test_control_docentes_detecta_pendientes_y_fuera_de_plazo_y_restringe_al_docente(): void
    {
        // Corte 1 (vencido): solo 1 de 2 estudiantes cargado -> fuera_de_plazo
        CorteNota::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $this->corteVencido->id,
            'lapso_id' => $this->lapso->id,
            'inscripcion_id' => $this->insc1->id,
            'nota_corte' => 8,
            'cargado_por_id' => $this->docenteUser->id,
            'cargado_at' => now(),
        ]);

        // Corte 2 (en plazo): ambos estudiantes cargados -> completa
        foreach ([$this->insc1, $this->insc2] as $insc) {
            CorteNota::create([
                'carga_academica_id' => $this->carga->id,
                'corte_id' => $this->corteEnPlazo->id,
                'lapso_id' => $this->lapso->id,
                'inscripcion_id' => $insc->id,
                'nota_corte' => 15,
                'cargado_por_id' => $this->docenteUser->id,
                'cargado_at' => now(),
            ]);
        }

        $res = app(SeguimientoDocentesService::class)->resumenSeguimiento($this->anio);
        $this->assertSame(1, $res['kpis']['fuera_de_plazo']);
        $this->assertSame(1, $res['kpis']['completas']);
        $this->assertSame(1, $res['kpis']['docentes_pendientes']);

        $this->actingAs($this->admin)
            ->get(route('admin.control_docentes.index'))
            ->assertOk()
            ->assertSee('Control de Docentes')
            ->assertSee('Carolina Ramos');

        $this->actingAs($this->subdirectora)
            ->get(route('admin.control_docentes.index'))
            ->assertOk();

        // El rol Docente no tiene permiso control_docentes.ver
        $this->actingAs($this->docenteUser)
            ->get(route('admin.control_docentes.index'))
            ->assertForbidden();
    }

    public function test_reporte_aplazados_calcula_porcentaje_por_corte_respeta_art112_y_genera_pdf(): void
    {
        // En Corte 1: insc1 saca 07 (aplazado), insc2 saca 08 pero Art. 112 = 13 (aprobado!) -> 1 de 2 aplazado (50%)
        CorteNota::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $this->corteVencido->id,
            'lapso_id' => $this->lapso->id,
            'inscripcion_id' => $this->insc1->id,
            'nota_corte' => 7,
            'cargado_por_id' => $this->admin->id,
            'cargado_at' => now(),
        ]);

        CorteNota::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $this->corteVencido->id,
            'lapso_id' => $this->lapso->id,
            'inscripcion_id' => $this->insc2->id,
            'nota_corte' => 8,
            'nota_art_112' => 13,
            'cargado_por_id' => $this->admin->id,
            'cargado_at' => now(),
        ]);

        $datos = app(ReporteAplazadosService::class)->datosAplazados($this->anio, $this->admin);
        $this->assertSame(2, $datos['kpis']['total_evaluaciones']);
        $this->assertSame(1, $datos['kpis']['total_aplazados']);
        $this->assertSame(50.0, $datos['kpis']['porcentaje_global']);
        $this->assertSame('34001001', $datos['detalle'][0]['cedula']);

        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.aplazados'))
            ->assertOk()
            ->assertSee('Reporte de Estudiantes Aplazados')
            ->assertSee('Valera');

        $respPdf = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.aplazados_pdf'));
        $respPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $respPdf->getContent());
    }

    private function crearUsuario(string $rol, ?int $personaId = null): User
    {
        $u = User::factory()->create([
            'persona_id' => $personaId,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => $rol,
        ]);
        $u->assignRole($rol);

        return $u;
    }

    private function crearInscripcion(string $nom, string $ape, string $ced, int $gradoId, int $secId, int $tipoDocId, int $genId, int $locId): Inscripcion
    {
        $p = Persona::create([
            'primer_nombre' => $nom,
            'primer_apellido' => $ape,
            'numero_documento' => $ced,
            'fecha_nacimiento' => '2012-05-01',
            'tipo_documento_id' => $tipoDocId,
            'genero_id' => $genId,
            'localidad_id' => $locId,
            'email' => strtolower($ced) . '@est.test',
            'status' => true,
        ]);
        $a = Alumno::create(['persona_id' => $p->id, 'talla_zapato' => '37', 'peso' => 42, 'estatura' => 1.50, 'status' => 'Activo']);

        return Inscripcion::create([
            'anio_escolar_id' => $this->anio->id,
            'alumno_id' => $a->id,
            'grado_id' => $gradoId,
            'seccion_id' => $secId,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => 'Activo',
        ]);
    }
}
