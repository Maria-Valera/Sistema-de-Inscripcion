<?php

namespace Tests\Feature;

use App\Enums\AccionHistorial;
use App\Enums\EstadoCalendario;
use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\CalendarioAcademico;
use App\Models\CalificacionEvaluacion;
use App\Models\CalificacionHistorial;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\Docente;
use App\Models\Estado;
use App\Models\Evaluacion;
use App\Models\Genero;
use App\Models\Grado;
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
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotasTM1TM2TM3Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $docenteUser;
    protected User $otroDocenteUser;
    protected Docente $docente;
    protected Docente $otroDocente;
    protected AnioEscolar $anio;
    protected CalendarioAcademico $calendario;
    protected Lapso $lapso;
    protected Corte $corte;
    protected CargaAcademica $carga;
    protected CargaAcademica $otraCarga;
    protected Seccion $seccion;
    protected Seccion $otraSeccion;
    protected Grado $grado;
    protected Inscripcion $inscripcion1;
    protected Inscripcion $inscripcion2;
    protected Inscripcion $inscripcionInactiva;
    protected Inscripcion $inscripcionOtraSeccion;
    protected TipoDocumento $tipoDoc;
    protected Genero $genero;
    protected Localidad $localidad;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->tipoDoc = TipoDocumento::create(['nombre' => 'V', 'status' => true]);
        $this->genero = Genero::create(['genero' => 'Femenino', 'status' => true]);
        $pais = Pais::create(['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => true]);
        $estado = Estado::create(['nombre_estado' => 'Lara', 'pais_id' => $pais->id, 'status' => true]);
        $municipio = Municipio::create(['nombre_municipio' => 'Iribarren', 'estado_id' => $estado->id, 'status' => true]);
        $this->localidad = Localidad::create(['nombre_localidad' => 'Catedral', 'municipio_id' => $municipio->id, 'status' => true]);

        $this->anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-31',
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

        $this->calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $this->anio->id,
            'estado' => EstadoCalendario::Confirmado,
            'fecha_confirmacion' => now(),
        ]);

        $this->admin = User::factory()->create([
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Admin',
        ]);
        $this->admin->assignRole('Admin');

        [$this->docenteUser, $this->docente] = $this->crearDocente('Carlos', 'Docente', 'doc1@test.com', '15000001');
        [$this->otroDocenteUser, $this->otroDocente] = $this->crearDocente('Laura', 'Otra', 'doc2@test.com', '15000002');

        $this->grado = Grado::create([
            'numero_grado' => '1',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 4,
            'status' => true,
        ]);
        $this->seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 2, 'grado_id' => $this->grado->id, 'status' => true]);
        $this->otraSeccion = Seccion::create(['nombre' => 'B', 'cantidad_actual' => 1, 'grado_id' => $this->grado->id, 'status' => true]);

        $gs1 = GradoSeccion::create(['grado_id' => $this->grado->id, 'seccion_id' => $this->seccion->id, 'status' => true]);
        $gs2 = GradoSeccion::create(['grado_id' => $this->grado->id, 'seccion_id' => $this->otraSeccion->id, 'status' => true]);

        $area = AreaFormacion::create([
            'nombre_area_formacion' => 'Matemática',
            'codigo_area' => 101,
            'siglas' => 'MAT',
            'bloques_semanales' => 4,
            'status' => true,
        ]);

        $this->carga = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $this->docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs1->id,
            'activa' => true,
        ]);

        $this->otraCarga = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $this->otroDocente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs2->id,
            'activa' => true,
        ]);

        $this->lapso = Lapso::create([
            'anio_escolar_id' => $this->anio->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2026-12-15',
            'fecha_limite_carga' => '2026-12-20 23:59:59',
            'estado' => EstadoLapso::Abierto,
        ]);

        $this->corte = Corte::create([
            'lapso_id' => $this->lapso->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20.00,
            'nota_minima_corte' => 10.00,
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2026-10-15',
            'fecha_limite_carga' => '2026-10-20 23:59:59',
            'estado' => EstadoCorte::Abierto,
            'abierto_por_id' => $this->admin->id,
            'abierto_at' => now(),
        ]);

        $this->inscripcion1 = $this->crearInscripcion('Ana', 'Perez', '30000001', $this->seccion->id, 'Activo');
        $this->inscripcion2 = $this->crearInscripcion('Luis', 'Gomez', '30000002', $this->seccion->id, 'Activo');
        $this->inscripcionInactiva = $this->crearInscripcion('Pedro', 'Retirado', '30000003', $this->seccion->id, 'Inactivo');
        $this->inscripcionOtraSeccion = $this->crearInscripcion('Sofia', 'Otra', '30000004', $this->otraSeccion->id, 'Activo');
    }

    private function crearDocente(string $nombre, string $apellido, string $email, string $ced): array
    {
        $persona = Persona::create([
            'primer_nombre' => $nombre,
            'primer_apellido' => $apellido,
            'numero_documento' => $ced,
            'fecha_nacimiento' => '1988-05-05',
            'tipo_documento_id' => $this->tipoDoc->id,
            'genero_id' => $this->genero->id,
            'localidad_id' => $this->localidad->id,
            'email' => $email,
            'status' => true,
        ]);

        $docente = Docente::create([
            'anio_escolar_id' => $this->anio->id,
            'persona_id' => $persona->id,
            'status' => true,
        ]);

        $user = User::create([
            'name' => "{$nombre} {$apellido}",
            'persona_id' => $persona->id,
            'email' => $email,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Docente',
        ]);
        $user->assignRole('Docente');

        return [$user, $docente];
    }

    private function crearInscripcion(string $nombre, string $apellido, string $ced, int $seccionId, string $status): Inscripcion
    {
        $persona = Persona::create([
            'primer_nombre' => $nombre,
            'primer_apellido' => $apellido,
            'numero_documento' => $ced,
            'fecha_nacimiento' => '2012-03-10',
            'tipo_documento_id' => $this->tipoDoc->id,
            'genero_id' => $this->genero->id,
            'localidad_id' => $this->localidad->id,
            'email' => strtolower($ced) . '@alumno.test',
            'status' => true,
        ]);

        $alumno = Alumno::create([
            'persona_id' => $persona->id,
            'talla_zapato' => '38',
            'peso' => 45,
            'estatura' => 1.55,
            'status' => 'Activo',
        ]);

        return Inscripcion::create([
            'anio_escolar_id' => $this->anio->id,
            'alumno_id' => $alumno->id,
            'grado_id' => $this->grado->id,
            'seccion_id' => $seccionId,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => $status,
        ]);
    }

    // ===================== TM1: Apertura y cierre de cortes =====================

    public function test_tm1_solo_se_abre_corte_de_lapso_abierto_y_valida_nota_minima(): void
    {
        $lapsoPlanificado = Lapso::create([
            'anio_escolar_id' => $this->anio->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 2,
            'nombre' => 'Lapso 2',
            'fecha_inicio' => '2027-01-10',
            'fecha_fin' => '2027-04-10',
            'fecha_limite_carga' => '2027-04-15 23:59:59',
            'estado' => EstadoLapso::Planificado,
        ]);

        $cortePlan = Corte::create([
            'lapso_id' => $lapsoPlanificado->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20.00,
            'nota_minima_corte' => 10.00,
            'fecha_limite_carga' => '2027-02-15 23:59:59',
            'estado' => EstadoCorte::Planificado,
        ]);

        // No debe abrir si el lapso está planificado
        $this->actingAs($this->admin)
            ->post(route('admin.cortes.abrir', [$lapsoPlanificado, $cortePlan]))
            ->assertSessionHas('error');
        $this->assertSame(EstadoCorte::Planificado, $cortePlan->fresh()->estado);

        // No permite nota_minima_corte > peso_lapso
        $this->actingAs($this->admin)
            ->put(route('admin.cortes.update', [$lapsoPlanificado, $cortePlan]), [
                'numero' => 1,
                'nombre' => 'Corte 1',
                'peso_lapso' => 20,
                'nota_minima_corte' => 25,
                'fecha_limite_carga' => '2027-02-15',
                'estado' => 'planificado',
            ])
            ->assertSessionHasErrors('nota_minima_corte');

        // Al abrir el lapso, sí permite abrir el corte
        $lapsoPlanificado->update(['estado' => EstadoLapso::Abierto]);
        $this->actingAs($this->admin)
            ->post(route('admin.cortes.abrir', [$lapsoPlanificado, $cortePlan]))
            ->assertSessionHas('success');
        $this->assertSame(EstadoCorte::Abierto, $cortePlan->fresh()->estado);
    }

    public function test_tm1_cerrar_corte_calcula_corte_notas_y_bloquea_edicion(): void
    {
        // Planificación 8 + 6 + 6 = 20
        $e1 = Evaluacion::create(['carga_academica_id' => $this->carga->id, 'corte_id' => $this->corte->id, 'nombre' => 'E1', 'fecha_evaluacion' => '2026-09-20', 'ponderacion' => 8, 'activa' => true]);
        $e2 = Evaluacion::create(['carga_academica_id' => $this->carga->id, 'corte_id' => $this->corte->id, 'nombre' => 'E2', 'fecha_evaluacion' => '2026-09-25', 'ponderacion' => 6, 'activa' => true]);
        $e3 = Evaluacion::create(['carga_academica_id' => $this->carga->id, 'corte_id' => $this->corte->id, 'nombre' => 'E3', 'fecha_evaluacion' => '2026-10-01', 'ponderacion' => 6, 'activa' => true]);

        // 15*(8/20) + 18*(6/20) + 12*(6/20) = 6.00 + 5.40 + 3.60 = 15.00
        CalificacionEvaluacion::create(['evaluacion_id' => $e1->id, 'inscripcion_id' => $this->inscripcion1->id, 'nota' => 15]);
        CalificacionEvaluacion::create(['evaluacion_id' => $e2->id, 'inscripcion_id' => $this->inscripcion1->id, 'nota' => 18]);
        CalificacionEvaluacion::create(['evaluacion_id' => $e3->id, 'inscripcion_id' => $this->inscripcion1->id, 'nota' => 12]);

        $this->actingAs($this->admin)
            ->post(route('admin.cortes.cerrar', [$this->lapso, $this->corte]))
            ->assertSessionHas('success');

        $this->assertSame(EstadoCorte::Cerrado, $this->corte->fresh()->estado);
        $this->assertSame($this->admin->id, $this->corte->fresh()->cerrado_por_id);

        $corteNota = CorteNota::where('corte_id', $this->corte->id)
            ->where('inscripcion_id', $this->inscripcion1->id)
            ->first();
        $this->assertNotNull($corteNota);
        $this->assertEquals(15.00, (float) $corteNota->nota_corte);

        // Un corte cerrado no se puede editar
        $this->actingAs($this->admin)
            ->put(route('admin.cortes.update', [$this->lapso, $this->corte]), [
                'numero' => 1,
                'nombre' => 'Intento editar',
                'peso_lapso' => 20,
                'nota_minima_corte' => 10,
                'fecha_limite_carga' => '2026-10-20',
                'estado' => 'abierto',
            ])
            ->assertSessionHasErrors('estado');
    }

    // ===================== TM2: Planificación de evaluaciones =====================

    public function test_tm2_docente_planifica_y_confirma_solo_si_suma_20_en_cargas_propias(): void
    {
        // Rechaza carga de otro docente
        $this->actingAs($this->docenteUser)
            ->post(route('admin.evaluaciones.store'), [
                'carga_academica_id' => $this->otraCarga->id,
                'corte_id' => $this->corte->id,
                'nombre' => 'Ajena',
                'fecha_evaluacion' => '2026-09-20',
                'ponderacion' => 10,
            ])
            ->assertSessionHasErrors('carga_academica_id');

        // Crea 2 evaluaciones (8 + 6 = 14)
        $this->actingAs($this->docenteUser)->post(route('admin.evaluaciones.store'), [
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $this->corte->id,
            'nombre' => 'Eval 1',
            'fecha_evaluacion' => '2026-09-20',
            'ponderacion' => 8,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->docenteUser)->post(route('admin.evaluaciones.store'), [
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $this->corte->id,
            'nombre' => 'Eval 2',
            'fecha_evaluacion' => '2026-09-25',
            'ponderacion' => 6,
        ])->assertSessionHasNoErrors();

        // Confirmar con 14 pts debe fallar
        $this->actingAs($this->docenteUser)
            ->post(route('admin.evaluaciones.confirmar', [$this->carga, $this->corte]))
            ->assertSessionHas('error');

        // Intentar agregar 7 pts (14 + 7 = 21 > 20) debe fallar
        $this->actingAs($this->docenteUser)->post(route('admin.evaluaciones.store'), [
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $this->corte->id,
            'nombre' => 'Eval 3 exceso',
            'fecha_evaluacion' => '2026-10-01',
            'ponderacion' => 7,
        ])->assertSessionHasErrors('ponderacion');

        // Agregar 6 pts (8 + 6 + 6 = 20) y confirmar -> éxito
        $this->actingAs($this->docenteUser)->post(route('admin.evaluaciones.store'), [
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $this->corte->id,
            'nombre' => 'Eval 3',
            'fecha_evaluacion' => '2026-10-01',
            'ponderacion' => 6,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->docenteUser)
            ->post(route('admin.evaluaciones.confirmar', [$this->carga, $this->corte]))
            ->assertSessionHas('success');

        $cargaLapso = CargaLapso::where('carga_academica_id', $this->carga->id)
            ->where('lapso_id', $this->lapso->id)
            ->first();
        $this->assertSame(EstadoCarga::EnCarga, $cargaLapso?->estado);
    }

    // ===================== TM3: Carga de notas e historial =====================

    public function test_tm3_carga_notas_valida_rango_elegibilidad_aislamiento_y_registra_historial(): void
    {
        $eval = Evaluacion::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $this->corte->id,
            'nombre' => 'Taller 1',
            'fecha_evaluacion' => '2026-09-22',
            'ponderacion' => 20,
            'activa' => true,
        ]);

        // Otro docente recibe 403 al intentar entrar
        $this->actingAs($this->otroDocenteUser)
            ->get(route('admin.calificaciones.index', $eval))
            ->assertForbidden();

        // Rechaza nota fuera de rango (21)
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar', $eval), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'nota' => 21],
                ],
            ])
            ->assertSessionHasErrors('notas.0.nota');

        // Rechaza estudiante inactivo o de otra sección
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar', $eval), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripcionInactiva->id, 'nota' => 15],
                    ['inscripcion_id' => $this->inscripcionOtraSeccion->id, 'nota' => 15],
                ],
            ])
            ->assertSessionHasErrors(['notas.0.inscripcion_id', 'notas.1.inscripcion_id']);

        // Carga inicial de sección completa -> crea historial 'creacion'
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar', $eval), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'nota' => 16, 'observacion' => 'Buen trabajo'],
                    ['inscripcion_id' => $this->inscripcion2->id, 'nota' => 14],
                ],
            ])
            ->assertSessionHas('success');

        $calif1 = CalificacionEvaluacion::where('evaluacion_id', $eval->id)
            ->where('inscripcion_id', $this->inscripcion1->id)
            ->first();
        $this->assertEquals(16.00, (float) $calif1->nota);
        $this->assertSame(1, CalificacionHistorial::where('calificacion_evaluacion_id', $calif1->id)
            ->where('accion', AccionHistorial::Creacion->value)->count());

        // Modificación posterior -> agrega historial 'modificacion' con nota_anterior = 16 y nota_nueva = 18
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar', $eval), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'nota' => 18, 'motivo' => 'Revisión'],
                ],
            ])
            ->assertSessionHas('success');

        $mod = CalificacionHistorial::where('calificacion_evaluacion_id', $calif1->id)
            ->where('accion', AccionHistorial::Modificacion->value)
            ->first();
        $this->assertNotNull($mod);
        $this->assertEquals(16.00, (float) $mod->nota_anterior);
        $this->assertEquals(18.00, (float) $mod->nota_nueva);
    }
}
