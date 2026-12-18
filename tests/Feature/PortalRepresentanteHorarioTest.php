<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\Aula;
use App\Models\BloqueReservado;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionHorario;
use App\Models\Docente;
use App\Models\Estado;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\HorarioAsignacion;
use App\Models\Inscripcion;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\Ocupacion;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\RecesoHorario;
use App\Models\Representante;
use App\Models\Seccion;
use App\Models\Talla;
use App\Models\TipoDocumento;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalRepresentanteHorarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);
    }

    private function crearRepresentanteConAlumno(bool $conInscripcion = true, bool $conClases = true): array
    {
        $tipoDoc = TipoDocumento::firstOrCreate(['id' => 1], ['nombre' => 'V', 'status' => 1]);
        $genero = Genero::firstOrCreate(['id' => 1], ['genero' => 'M', 'status' => 1]);
        $pais = Pais::firstOrCreate(['id' => 1], ['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => 1]);
        $estado = Estado::firstOrCreate(['id' => 1], ['nombre_estado' => 'Lara', 'pais_id' => $pais->id, 'status' => 1]);
        $municipio = Municipio::firstOrCreate(['id' => 1], ['nombre_municipio' => 'Iribarren', 'estado_id' => $estado->id, 'status' => 1]);
        $localidad = Localidad::firstOrCreate(['id' => 1], ['nombre_localidad' => 'Catedral', 'municipio_id' => $municipio->id, 'status' => 1]);
        $ocupacion = Ocupacion::firstOrCreate(['id' => 1], ['nombre_ocupacion' => 'Docente', 'status' => 1]);
        $talla = Talla::firstOrCreate(['id' => 1], ['nombre' => '10']);
        $tipoDocId = $tipoDoc->id;
        $generoId = $genero->id;

        $repPersona = Persona::create([
            'primer_nombre' => 'Ana',
            'primer_apellido' => 'Gómez',
            'numero_documento' => '15123456',
            'tipo_documento_id' => $tipoDocId,
            'genero_id' => $generoId,
            'localidad_id' => $localidad->id,
            'fecha_nacimiento' => '1980-01-01',
            'email' => 'ana.rep@ejemplo.com',
            'status' => true,
        ]);

        $user = User::factory()->create([
            'email' => 'ana.rep@ejemplo.com',
            'persona_id' => $repPersona->id,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'activo' => true,
        ]);
        $user->assignRole('Representante');

        $representante = Representante::create([
            'persona_id' => $repPersona->id,
            'pais_id' => $pais->id,
            'estado_id' => $estado->id,
            'municipio_id' => $municipio->id,
            'parroquia_id' => $localidad->id,
            'ocupacion_representante' => $ocupacion->id,
            'convivenciaestudiante_representante' => 'Si',
            'status' => 1,
        ]);

        $alumnoPersona = Persona::create([
            'primer_nombre' => 'Carlos',
            'primer_apellido' => 'Pérez',
            'numero_documento' => '32123456',
            'tipo_documento_id' => $tipoDocId,
            'genero_id' => $generoId,
            'localidad_id' => $localidad->id,
            'fecha_nacimiento' => '2012-05-10',
            'status' => true,
        ]);

        $alumno = Alumno::create([
            'persona_id' => $alumnoPersona->id,
            'peso' => 35,
            'estatura' => 1.40,
            'talla_zapato' => '34',
            'talla_camisa_id' => $talla->id,
            'talla_pantalon_id' => $talla->id,
            'status' => 'Activo',
        ]);

        $anioAnterior = AnioEscolar::create([
            'inicio_anio_escolar' => '2025-09-15',
            'cierre_anio_escolar' => '2026-07-15',
            'status' => 'Inactivo',
        ]);

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => 1]);
        $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => 1]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $grado->id, 'seccion_id' => $seccion->id]);

        // Inscripción histórica para vincular alumno al representante incluso sin inscripción en el año activo
        Inscripcion::create([
            'alumno_id' => $alumno->id,
            'padre_id' => $representante->id,
            'anio_escolar_id' => $anioAnterior->id,
            'grado_id' => $grado->id,
            'seccion_id' => $seccion->id,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => 'Inactivo',
        ]);

        $config = ConfiguracionHorario::create([
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 4,
            'duracion_bloque_min' => 45,
            'minutos_entre_bloques' => 0,
        ]);
        RecesoHorario::create([
            'configuracion_horario_id' => $config->id,
            'despues_de_bloque' => 2,
            'duracion_min' => 10,
        ]);

        if ($conInscripcion) {
            Inscripcion::create([
                'alumno_id' => $alumno->id,
                'padre_id' => $representante->id,
                'anio_escolar_id' => $anio->id,
                'grado_id' => $grado->id,
                'seccion_id' => $seccion->id,
                'numero_lista' => 1,
                'tipo_inscripcion' => 'prosecucion',
                'status' => 'Activo',
            ]);

            if ($conClases) {
                $calendario = CalendarioAcademico::create([
                    'anio_escolar_id' => $anio->id,
                    'fecha_inicio' => '2026-09-15',
                    'fecha_fin' => '2027-07-15',
                    'status' => 'Activo',
                ]);

                $docPersona = Persona::create([
                    'primer_nombre' => 'Luis',
                    'primer_apellido' => 'Rivas',
                    'numero_documento' => '18999888',
                    'tipo_documento_id' => $tipoDocId,
                    'genero_id' => $generoId,
                    'fecha_nacimiento' => '1985-04-04',
                    'status' => true,
                ]);
                $docente = Docente::create([
                    'persona_id' => $docPersona->id,
                    'anio_escolar_id' => $anio->id,
                    'codigo' => 'DOC-REP-01',
                    'horas_academicas' => 36,
                    'tipo_jornada' => 'completo',
                    'status' => true,
                ]);

                $area = AreaFormacion::create([
                    'nombre_area_formacion' => 'Matemáticas',
                    'codigo_area' => 'MAT-1',
                    'siglas' => 'MAT',
                    'bloques_semanales' => 2,
                    'status' => true,
                ]);

                $aula = Aula::create([
                    'nombre_aula' => 'Aula 101',
                    'tipo_aula' => Aula::TIPO_REGULAR,
                    'capacidad_maxima' => 35,
                    'status' => true,
                ]);

                $carga = CargaAcademica::create([
                    'calendario_academico_id' => $calendario->id,
                    'docente_id' => $docente->id,
                    'tipo' => 'area',
                    'area_formacion_id' => $area->id,
                    'grado_seccion_id' => $gs->id,
                    'activa' => true,
                ]);

                // Sesión doble consecutiva Lunes B1-B2
                HorarioAsignacion::create([
                    'anio_escolar_id' => $anio->id,
                    'carga_academica_id' => $carga->id,
                    'aula_id' => $aula->id_aula,
                    'dia' => 1,
                    'bloque' => 1,
                ]);
                HorarioAsignacion::create([
                    'anio_escolar_id' => $anio->id,
                    'carga_academica_id' => $carga->id,
                    'aula_id' => $aula->id_aula,
                    'dia' => 1,
                    'bloque' => 2,
                ]);

                BloqueReservado::create([
                    'anio_escolar_id' => $anio->id,
                    'dia' => 3,
                    'bloque' => 3,
                    'tipo' => 'orientacion',
                ]);
            }
        }

        return [$user, $alumno];
    }

    public function test_rejilla_horario_representado_muestra_dias_bloques_receso_sesion_doble_y_reservado(): void
    {
        [$user] = $this->crearRepresentanteConAlumno(conInscripcion: true, conClases: true);

        $response = $this->actingAs($user)->get(route('portal-representante.representados.index'));

        $response->assertStatus(200);
        $response->assertSee('Hora / Bloque');
        $response->assertSee('Lunes');
        $response->assertSee('Viernes');
        $response->assertSee('Bloque 1');
        $response->assertSee('07:00 - 07:45');
        $response->assertSee('RECESO (10 MIN)');
        $response->assertSee('Matemáticas');
        $response->assertSee('Luis Rivas');
        $response->assertSee('Aula 101');
        $response->assertSee('rowspan="2"', false);
        $response->assertSee('Reservado');
        $response->assertSee('2 bloques asignados');
    }

    public function test_rejilla_horario_representado_sin_clases_muestra_encabezados_y_bloques(): void
    {
        [$user] = $this->crearRepresentanteConAlumno(conInscripcion: true, conClases: false);

        $response = $this->actingAs($user)->get(route('portal-representante.representados.index'));

        $response->assertStatus(200);
        $response->assertSee('Hora / Bloque');
        $response->assertSee('Lunes');
        $response->assertSee('Bloque 1');
        $response->assertSee('0 bloques asignados');
    }

    public function test_representado_sin_inscripcion_activa_muestra_estado_en_tabla(): void
    {
        [$user] = $this->crearRepresentanteConAlumno(conInscripcion: false, conClases: false);

        $response = $this->actingAs($user)->get(route('portal-representante.representados.index'));

        $response->assertStatus(200);
        $response->assertSee('Carlos Pérez');
        $response->assertSee('Sin inscripción activa');
        $response->assertSee('Sin sección');
    }
}
