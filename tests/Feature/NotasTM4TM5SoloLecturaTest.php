<?php

namespace Tests\Feature;

use App\Enums\EstadoCalendario;
use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
use App\Enums\ReglaRedondeo;
use App\Enums\TipoAsignacionNota;
use App\Models\AlertaRendimiento;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\CalendarioAcademico;
use App\Models\Calificacion;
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
use App\Models\NotaLapso;
use App\Models\NotaLapsoHistorial;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\Notas\RedondeoNotaService;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotasTM4TM5SoloLecturaTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected AnioEscolar $anioActivo;
    protected AnioEscolar $anioViejo;
    protected CalendarioAcademico $calendario;
    protected CargaAcademica $carga;
    protected Grado $grado;
    protected Seccion $seccion;
    protected AreaFormacion $area;
    protected TipoDocumento $tipoDoc;
    protected Genero $genero;
    protected Localidad $localidad;
    /** @var array<int, Inscripcion> */
    protected array $inscripciones = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->tipoDoc = TipoDocumento::create(['nombre' => 'V', 'status' => true]);
        $this->genero = Genero::create(['genero' => 'Masculino', 'status' => true]);
        $pais = Pais::create(['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => true]);
        $estado = Estado::create(['nombre_estado' => 'Lara', 'pais_id' => $pais->id, 'status' => true]);
        $municipio = Municipio::create(['nombre_municipio' => 'Iribarren', 'estado_id' => $estado->id, 'status' => true]);
        $this->localidad = Localidad::create(['nombre_localidad' => 'Catedral', 'municipio_id' => $municipio->id, 'status' => true]);

        $this->anioViejo = AnioEscolar::create([
            'inicio_anio_escolar' => '2025-09-15',
            'cierre_anio_escolar' => '2026-07-31',
            'status' => 'Inactivo',
        ]);

        $this->anioActivo = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        ConfiguracionEvaluacion::create([
            'anio_escolar_id' => $this->anioActivo->id,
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
            'anio_escolar_id' => $this->anioActivo->id,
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

        $personaDoc = Persona::create([
            'primer_nombre' => 'Mario',
            'primer_apellido' => 'Profe',
            'numero_documento' => '14000001',
            'fecha_nacimiento' => '1985-01-01',
            'tipo_documento_id' => $this->tipoDoc->id,
            'genero_id' => $this->genero->id,
            'localidad_id' => $this->localidad->id,
            'email' => 'mario@test.com',
            'status' => true,
        ]);
        $docente = Docente::create(['anio_escolar_id' => $this->anioActivo->id, 'persona_id' => $personaDoc->id, 'status' => true]);

        $this->grado = Grado::create(['numero_grado' => '2', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $this->seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 4, 'grado_id' => $this->grado->id, 'status' => true]);
        $gs = GradoSeccion::create(['grado_id' => $this->grado->id, 'seccion_id' => $this->seccion->id, 'status' => true]);
        $this->area = AreaFormacion::create([
            'nombre_area_formacion' => 'Castellano',
            'codigo_area' => 102,
            'siglas' => 'CAS',
            'bloques_semanales' => 4,
            'status' => true,
        ]);

        $this->carga = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $this->area->id,
            'grado_seccion_id' => $gs->id,
            'activa' => true,
        ]);

        for ($i = 1; $i <= 4; $i++) {
            $p = Persona::create([
                'primer_nombre' => "Est{$i}",
                'primer_apellido' => "Apellido{$i}",
                'numero_documento' => '3100000' . $i,
                'fecha_nacimiento' => '2011-05-01',
                'tipo_documento_id' => $this->tipoDoc->id,
                'genero_id' => $this->genero->id,
                'localidad_id' => $this->localidad->id,
                'email' => "est{$i}@test.com",
                'status' => true,
            ]);
            $a = Alumno::create(['persona_id' => $p->id, 'talla_zapato' => '37', 'peso' => 44, 'estatura' => 1.50, 'status' => 'Activo']);
            $this->inscripciones[] = Inscripcion::create([
                'anio_escolar_id' => $this->anioActivo->id,
                'alumno_id' => $a->id,
                'grado_id' => $this->grado->id,
                'seccion_id' => $this->seccion->id,
                'tipo_inscripcion' => 'nuevo_ingreso',
                'status' => 'Activo',
            ]);
        }
    }

    // ===================== TM4: Redondeo, cierre de lapso y notas oficiales =====================

    public function test_tm4_reglas_de_redondeo(): void
    {
        $svc = new RedondeoNotaService();
        $this->assertSame(10, $svc->redondear(9.5, ReglaRedondeo::HalfUp));
        $this->assertSame(9, $svc->redondear(9.9, ReglaRedondeo::Truncar));
        $this->assertSame(10, $svc->redondear(9.1, ReglaRedondeo::Techo));
    }

    public function test_tm4_cierre_lapso_calcula_promedio_cortes_y_congela_nota_lapsos(): void
    {
        $lapso1 = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2026-12-15',
            'fecha_limite_carga' => '2026-12-20 23:59:59',
            'estado' => EstadoLapso::Abierto,
        ]);

        // 4 cortes: primero dejamos el 4to abierto para probar rechazo
        $cortes = [];
        foreach ([1, 2, 3, 4] as $n) {
            $cortes[$n] = Corte::create([
                'lapso_id' => $lapso1->id,
                'numero' => $n,
                'nombre' => "Corte {$n}",
                'peso_lapso' => 20.00,
                'nota_minima_corte' => 10.00,
                'fecha_limite_carga' => '2026-12-20 23:59:59',
                'estado' => $n === 4 ? EstadoCorte::Abierto : EstadoCorte::Cerrado,
            ]);
        }

        // Con Corte 4 abierto no deja cerrar el lapso
        $this->actingAs($this->admin)
            ->post(route('admin.cierre_lapso.cerrar', $lapso1))
            ->assertSessionHasErrors('lapso');

        // Cerramos Corte 4 y sembramos el ejemplo del documento: 18 + 16 + 20 + 14 = 68; 68 / 4 = 17
        $cortes[4]->update(['estado' => EstadoCorte::Cerrado]);
        foreach ([1 => 18, 2 => 16, 3 => 20, 4 => 14] as $n => $notaCorte) {
            CorteNota::create([
                'carga_academica_id' => $this->carga->id,
                'corte_id' => $cortes[$n]->id,
                'lapso_id' => $lapso1->id,
                'inscripcion_id' => $this->inscripciones[0]->id,
                'nota_corte' => $notaCorte,
                'calculado_at' => now(),
            ]);
        }
        // Estudiante 2 reprobado: 8 + 9 + 7 + 8 = 32; 32 / 4 = 8 (< 10)
        foreach ([1 => 8, 2 => 9, 3 => 7, 4 => 8] as $n => $notaCorte) {
            CorteNota::create([
                'carga_academica_id' => $this->carga->id,
                'corte_id' => $cortes[$n]->id,
                'lapso_id' => $lapso1->id,
                'inscripcion_id' => $this->inscripciones[1]->id,
                'nota_corte' => $notaCorte,
                'calculado_at' => now(),
            ]);
        }

        $this->actingAs($this->admin)
            ->post(route('admin.cierre_lapso.cerrar', $lapso1))
            ->assertSessionHas('success');

        $this->assertSame(EstadoLapso::Cerrado, $lapso1->fresh()->estado);
        $this->assertSame(
            EstadoCarga::Cerrada,
            CargaLapso::where('carga_academica_id', $this->carga->id)->where('lapso_id', $lapso1->id)->first()?->estado
        );

        $calif1 = Calificacion::where('lapso_id', $lapso1->id)->where('inscripcion_id', $this->inscripciones[0]->id)->first();
        $this->assertEquals(17.00, (float) $calif1->nota_calculada);
        $this->assertSame(17, $calif1->nota);

        $notaOficial1 = NotaLapso::where('lapso_id', $lapso1->id)->where('inscripcion_id', $this->inscripciones[0]->id)->first();
        $this->assertSame(17, $notaOficial1->nota_lapso);
        $this->assertSame(17, $notaOficial1->nota_definitiva);
        $this->assertTrue($notaOficial1->aprobada);
        $this->assertSame(EstadoNotaLapso::Definitiva, $notaOficial1->estado);
        $this->assertSame(OrigenNotaLapso::Docente, $notaOficial1->origen);
        $this->assertSame(1, NotaLapsoHistorial::where('nota_lapso_id', $notaOficial1->id)->count());

        $notaOficial2 = NotaLapso::where('lapso_id', $lapso1->id)->where('inscripcion_id', $this->inscripciones[1]->id)->first();
        $this->assertSame(8, $notaOficial2->nota_lapso);
        $this->assertFalse($notaOficial2->aprobada);
    }

    // ===================== TM5: Alertas de rendimiento =====================

    public function test_tm5_alerta_se_genera_al_superar_umbral_una_por_evaluacion_y_se_atiende(): void
    {
        $lapso = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2026-12-15',
            'fecha_limite_carga' => '2026-12-20 23:59:59',
            'estado' => EstadoLapso::Abierto,
        ]);
        $corte = Corte::create([
            'lapso_id' => $lapso->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20.00,
            'fecha_limite_carga' => '2026-10-20 23:59:59',
            'estado' => EstadoCorte::Abierto,
        ]);
        $eval = Evaluacion::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $corte->id,
            'nombre' => 'Examen difícil',
            'fecha_evaluacion' => '2026-09-25',
            'ponderacion' => 20,
            'activa' => true,
        ]);

        // 2 de 4 reprobados = 50% >= 30% -> debe crear 1 alerta
        $this->actingAs($this->admin)
            ->post(route('admin.calificaciones.guardar', $eval), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripciones[0]->id, 'nota' => 7],
                    ['inscripcion_id' => $this->inscripciones[1]->id, 'nota' => 8],
                    ['inscripcion_id' => $this->inscripciones[2]->id, 'nota' => 15],
                    ['inscripcion_id' => $this->inscripciones[3]->id, 'nota' => 16],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, AlertaRendimiento::where('evaluacion_id', $eval->id)->count());
        $alerta = AlertaRendimiento::where('evaluacion_id', $eval->id)->first();
        $this->assertEquals(50.00, (float) $alerta->porcentaje_reprobados);
        $this->assertFalse($alerta->atendida);

        // Recargar notas con 3 de 4 reprobados = 75% -> actualiza la MISMA alerta (sigue habiendo 1)
        $this->actingAs($this->admin)
            ->post(route('admin.calificaciones.guardar', $eval), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripciones[2]->id, 'nota' => 9],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, AlertaRendimiento::where('evaluacion_id', $eval->id)->count());
        $this->assertEquals(75.00, (float) $alerta->fresh()->porcentaje_reprobados);

        // Evaluación la marca como atendida
        $this->actingAs($this->admin)
            ->post(route('admin.alertas_rendimiento.atender', $alerta))
            ->assertSessionHas('success');

        $this->assertTrue($alerta->fresh()->atendida);
        $this->assertSame($this->admin->id, $alerta->fresh()->atendida_por_id);
    }

    // ===================== Año de solo lectura (HTTP 403) =====================

    public function test_anio_solo_lectura_bloquea_guardar_en_tm1_a_tm5(): void
    {
        $lapso = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2026-12-15',
            'fecha_limite_carga' => '2026-12-20 23:59:59',
            'estado' => EstadoLapso::Abierto,
        ]);
        $corte = Corte::create([
            'lapso_id' => $lapso->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20.00,
            'fecha_limite_carga' => '2026-10-20 23:59:59',
            'estado' => EstadoCorte::Abierto,
        ]);
        $eval = Evaluacion::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $corte->id,
            'nombre' => 'Prueba',
            'fecha_evaluacion' => '2026-09-25',
            'ponderacion' => 20,
            'activa' => true,
        ]);
        $alerta = AlertaRendimiento::create([
            'evaluacion_id' => $eval->id,
            'porcentaje_reprobados' => 50.00,
            'fecha_alerta' => now(),
            'atendida' => false,
        ]);

        // Seleccionando el año Inactivo en sesión, toda escritura POST debe devolver 403
        $sesionSoloLectura = ['anio_escolar_id' => $this->anioViejo->id];

        $this->actingAs($this->admin)->withSession($sesionSoloLectura)
            ->post(route('admin.cortes.cerrar', [$lapso, $corte]))
            ->assertForbidden();

        $this->actingAs($this->admin)->withSession($sesionSoloLectura)
            ->post(route('admin.evaluaciones.store'), [
                'carga_academica_id' => $this->carga->id,
                'corte_id' => $corte->id,
                'nombre' => 'No permitida',
                'fecha_evaluacion' => '2026-09-26',
                'ponderacion' => 5,
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)->withSession($sesionSoloLectura)
            ->post(route('admin.calificaciones.guardar', $eval), [
                'notas' => [['inscripcion_id' => $this->inscripciones[0]->id, 'nota' => 15]],
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)->withSession($sesionSoloLectura)
            ->post(route('admin.cierre_lapso.cerrar', $lapso))
            ->assertForbidden();

        $this->actingAs($this->admin)->withSession($sesionSoloLectura)
            ->post(route('admin.alertas_rendimiento.atender', $alerta))
            ->assertForbidden();
    }
}
