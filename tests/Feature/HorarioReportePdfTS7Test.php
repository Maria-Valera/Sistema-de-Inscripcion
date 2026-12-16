<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\Aula;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionHorario;
use App\Models\Docente;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\HorarioAsignacion;
use App\Models\HorarioLaboral;
use App\Models\Persona;
use App\Models\Personal;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class HorarioReportePdfTS7Test extends TestCase
{
    use RefreshDatabase;

    protected AnioEscolar $anioActivo;
    protected ConfiguracionHorario $configHorario;
    protected TipoDocumento $tipoDoc;
    protected Genero $genero;
    protected User $userConPermiso;
    protected User $userSinPermiso;

    protected Grado $grado;
    protected Seccion $seccion;
    protected Docente $docente;
    protected Aula $aula;
    protected Personal $personalAdmin;
    protected Personal $personalObrero;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'horarios.ver', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'horario_laboral.ver', 'guard_name' => 'web']);

        $this->userConPermiso = User::factory()->create([
            'email_verified_at'     => now(),
            'debe_cambiar_password' => false,
            'activo'                => true,
        ]);
        $this->userConPermiso->givePermissionTo(['horarios.ver', 'horario_laboral.ver']);

        $this->userSinPermiso = User::factory()->create([
            'email_verified_at'     => now(),
            'debe_cambiar_password' => false,
            'activo'                => true,
        ]);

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

        $this->grado = Grado::create([
            'numero_grado'  => 1,
            'capacidad_max' => 35,
            'min_seccion'   => 1,
            'max_seccion'   => 3,
            'status'        => true,
        ]);

        $this->seccion = Seccion::create([
            'nombre'          => 'A',
            'grado_id'        => $this->grado->id,
            'cantidad_actual' => 25,
            'status'          => 1,
        ]);

        $gradoSeccion = GradoSeccion::firstOrCreate([
            'grado_id'   => $this->grado->id,
            'seccion_id' => $this->seccion->id,
        ]);

        $area = AreaFormacion::create([
            'nombre_area_formacion' => 'Matemática',
            'codigo_area'           => 'MAT-1',
            'siglas'                => 'MAT',
            'bloques_semanales'     => 4,
            'status'                => 1,
        ]);

        $personaDoc = Persona::create([
            'tipo_documento_id' => $this->tipoDoc->id,
            'numero_documento'  => '20111222',
            'primer_nombre'     => 'Ana',
            'primer_apellido'   => 'Gómez',
            'genero_id'         => $this->genero->id,
            'fecha_nacimiento'  => '1985-05-10',
            'status'            => 1,
        ]);

        $this->docente = Docente::create([
            'persona_id'       => $personaDoc->id,
            'horas_academicas' => 36,
            'status'           => 1,
        ]);

        $calendario = CalendarioAcademico::firstOrCreate([
            'anio_escolar_id' => $this->anioActivo->id,
        ]);

        $carga = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id'              => $this->docente->id,
            'area_formacion_id'       => $area->id,
            'grado_seccion_id'        => $gradoSeccion->id,
            'tipo'                    => 'area',
        ]);

        $this->aula = Aula::create([
            'nombre_aula'      => 'Aula 101',
            'tipo_aula'        => Aula::TIPO_REGULAR,
            'capacidad_maxima' => 35,
            'status'           => 1,
        ]);

        HorarioAsignacion::create([
            'anio_escolar_id'    => $this->anioActivo->id,
            'carga_academica_id' => $carga->id,
            'aula_id'            => $this->aula->id_aula,
            'dia'                => 1,
            'bloque'             => 1,
        ]);

        $personaAdmin = Persona::create([
            'tipo_documento_id' => $this->tipoDoc->id,
            'numero_documento'  => '18333444',
            'primer_nombre'     => 'Luis',
            'primer_apellido'   => 'Pérez',
            'genero_id'         => $this->genero->id,
            'fecha_nacimiento'  => '1980-01-01',
            'status'            => true,
        ]);

        $this->personalAdmin = Personal::create([
            'persona_id'   => $personaAdmin->id,
            'tipo'         => Personal::TIPO_ADMINISTRATIVO,
            'tipo_jornada' => Personal::JORNADA_COMPLETA,
            'cargo'        => 'Secretario',
            'status'       => true,
        ]);

        $personaObrero = Persona::create([
            'tipo_documento_id' => $this->tipoDoc->id,
            'numero_documento'  => '17555666',
            'primer_nombre'     => 'Pedro',
            'primer_apellido'   => 'Rojas',
            'genero_id'         => $this->genero->id,
            'fecha_nacimiento'  => '1982-02-02',
            'status'            => true,
        ]);

        $this->personalObrero = Personal::create([
            'persona_id'      => $personaObrero->id,
            'tipo'            => Personal::TIPO_OBRERO,
            'tipo_jornada'    => Personal::JORNADA_PARCIAL,
            'bloques_por_dia' => 3,
            'cargo'           => 'Mantenimiento',
            'status'          => true,
        ]);

        HorarioLaboral::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $this->personalAdmin->id,
            'dia'             => 1,
            'bloque'          => 1,
            'turno'           => 'mañana',
        ]);

        HorarioLaboral::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'personal_id'     => $this->personalObrero->id,
            'dia'             => 2,
            'bloque'          => 2,
            'turno'           => 'tarde',
        ]);
    }

    public function test_pdf_por_seccion_con_permiso_devuelve_pdf(): void
    {
        $response = $this->actingAs($this->userConPermiso)
            ->get(route('admin.horario.pdf.seccion', [
                'grado_id'   => $this->grado->id,
                'seccion_id' => $this->seccion->id,
            ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_por_seccion_sin_permiso_devuelve_403(): void
    {
        $response = $this->actingAs($this->userSinPermiso)
            ->get(route('admin.horario.pdf.seccion', [
                'grado_id'   => $this->grado->id,
                'seccion_id' => $this->seccion->id,
            ]));

        $response->assertStatus(403);
    }

    public function test_pdf_por_docente_devuelve_pdf(): void
    {
        $response = $this->actingAs($this->userConPermiso)
            ->get(route('admin.horario.pdf.docente', [
                'docente_id' => $this->docente->id,
            ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_por_aula_devuelve_pdf(): void
    {
        $response = $this->actingAs($this->userConPermiso)
            ->get(route('admin.horario.pdf.aula', [
                'aula_id' => $this->aula->id_aula,
            ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_individual_horario_laboral_devuelve_pdf(): void
    {
        $response = $this->actingAs($this->userConPermiso)
            ->get(route('admin.horario-laboral.pdf.individual', $this->personalAdmin->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_consolidado_con_filtro_tipo_administrativo_devuelve_pdf(): void
    {
        $response = $this->actingAs($this->userConPermiso)
            ->get(route('admin.horario-laboral.pdf.consolidado', [
                'tipo' => 'administrativo',
            ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_consolidado_sin_filtro_devuelve_pdf(): void
    {
        $response = $this->actingAs($this->userConPermiso)
            ->get(route('admin.horario-laboral.pdf.consolidado'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_filtros_invalidos_seccion_inexistente_devuelve_error_controlado(): void
    {
        $response = $this->actingAs($this->userConPermiso)
            ->get(route('admin.horario.pdf.seccion', [
                'grado_id'   => $this->grado->id,
                'seccion_id' => 999999,
            ]));

        $this->assertTrue(in_array($response->status(), [404, 422], true));

        $responseFaltante = $this->actingAs($this->userConPermiso)
            ->get(route('admin.horario.pdf.seccion'));

        $this->assertTrue(in_array($responseFaltante->status(), [404, 422], true));
    }
}
