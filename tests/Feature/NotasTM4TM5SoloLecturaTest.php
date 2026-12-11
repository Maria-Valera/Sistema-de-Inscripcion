<?php

namespace Tests\Feature;

use App\Enums\EstadoCalendario;
use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\AlertaRendimiento;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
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
use App\Models\NotaLapso;
use App\Models\NotaMateriaPendiente;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\Notas\PromedioEstudianteService;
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
    protected Docente $docente;
    protected Grado $grado;
    protected Seccion $seccion;
    protected GradoSeccion $gs;
    protected AreaFormacion $areaMat;
    protected CargaAcademica $carga;
    /** @var array<int, Inscripcion> */
    protected array $inscripciones = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $tipoDoc = TipoDocumento::create(['nombre' => 'V', 'status' => true]);
        $genero = Genero::create(['genero' => 'Femenino', 'status' => true]);
        $pais = Pais::create(['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => true]);
        $estado = Estado::create(['nombre_estado' => 'Lara', 'pais_id' => $pais->id, 'status' => true]);
        $municipio = Municipio::create(['nombre_municipio' => 'Iribarren', 'estado_id' => $estado->id, 'status' => true]);
        $localidad = Localidad::create(['nombre_localidad' => 'Catedral', 'municipio_id' => $municipio->id, 'status' => true]);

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
            'primer_nombre' => 'Carolina',
            'primer_apellido' => 'Ramos',
            'numero_documento' => '14000001',
            'fecha_nacimiento' => '1985-01-01',
            'tipo_documento_id' => $tipoDoc->id,
            'genero_id' => $genero->id,
            'localidad_id' => $localidad->id,
            'email' => 'carolina@test.com',
            'status' => true,
        ]);
        $this->docente = Docente::create(['anio_escolar_id' => $this->anioActivo->id, 'persona_id' => $personaDoc->id, 'status' => true]);

        $this->grado = Grado::create(['numero_grado' => '2', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $this->seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 4, 'grado_id' => $this->grado->id, 'status' => true]);
        $this->gs = GradoSeccion::create(['grado_id' => $this->grado->id, 'seccion_id' => $this->seccion->id, 'status' => true]);

        $this->areaMat = AreaFormacion::create([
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
            'area_formacion_id' => $this->areaMat->id,
            'grado_seccion_id' => $this->gs->id,
            'activa' => true,
        ]);

        for ($i = 1; $i <= 4; $i++) {
            $p = Persona::create([
                'primer_nombre' => "Est{$i}",
                'primer_apellido' => "Apellido{$i}",
                'numero_documento' => '3100000' . $i,
                'fecha_nacimiento' => '2011-05-01',
                'tipo_documento_id' => $tipoDoc->id,
                'genero_id' => $genero->id,
                'localidad_id' => $localidad->id,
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

    public function test_tm4_cierre_de_3_lapsos_calcula_promedio_cortes_y_nota_final_anual(): void
    {
        // Lapso 1: 4 cortes (13 + 14 + 10 + 11 = 48; 48 / 4 = 12)
        // Lapso 2: 4 cortes (14, 14, 14, 14 -> 14)
        // Lapso 3: 4 cortes (10, 10, 10, 10 -> 10)
        // Nota final anual = (12 + 14 + 10) / 3 = 36 / 3 = 12
        $escenarios = [
            1 => [13, 14, 10, 11],
            2 => [14, 14, 14, 14],
            3 => [10, 10, 10, 10],
        ];

        $ultimoLapso = null;
        foreach ($escenarios as $numLapso => $notasCortes) {
            $lapso = Lapso::create([
                'anio_escolar_id' => $this->anioActivo->id,
                'calendario_academico_id' => $this->calendario->id,
                'numero' => $numLapso,
                'nombre' => "Lapso {$numLapso}",
                'fecha_inicio' => '2026-09-15',
                'fecha_fin' => '2026-12-15',
                'fecha_limite_carga' => '2026-12-20 23:59:59',
                'estado' => EstadoLapso::Abierto,
            ]);

            foreach ($notasCortes as $idx => $notaCorte) {
                $corte = Corte::create([
                    'lapso_id' => $lapso->id,
                    'numero' => $idx + 1,
                    'nombre' => 'Corte ' . ($idx + 1),
                    'peso_lapso' => 20,
                    'fecha_limite_carga' => '2026-12-20 23:59:59',
                    'estado' => EstadoCorte::Cerrado,
                ]);
                CorteNota::create([
                    'carga_academica_id' => $this->carga->id,
                    'corte_id' => $corte->id,
                    'lapso_id' => $lapso->id,
                    'inscripcion_id' => $this->inscripciones[0]->id,
                    'nota_corte' => $notaCorte,
                    'calculado_at' => now(),
                ]);
            }

            $this->actingAs($this->admin)
                ->post(route('admin.cierre_lapso.cerrar', $lapso))
                ->assertSessionHas('success');

            $ultimoLapso = $lapso;
        }

        $final = NotaLapso::where('inscripcion_id', $this->inscripciones[0]->id)
            ->where('area_formacion_id', $this->areaMat->id)
            ->where('lapso_id', $ultimoLapso->id)
            ->first();

        $this->assertSame(10, $final->nota_lapso);
        $this->assertSame(12, $final->nota_definitiva);
        $this->assertTrue($final->aprobada);
        $this->assertSame(EstadoNotaLapso::Definitiva, $final->estado);
        $this->assertSame(EstadoCarga::Cerrada, CargaLapso::where('lapso_id', $ultimoLapso->id)->first()->estado);
    }

    public function test_promedios_boletin_excluyen_areas_literales_y_conservan_2_decimales(): void
    {
        $lapso1 = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2026-12-15',
            'fecha_limite_carga' => '2026-12-20 23:59:59',
            'estado' => EstadoLapso::Cerrado,
        ]);

        // 7 áreas numéricas con el ejemplo exacto:
        // Lapso 1: 1+7+13+11+6+5+7 = 50 -> 50 / 7 = 7.14
        // Finales: 1+4+6+7+3+5+3 = 29 -> 29 / 7 = 4.14
        $areasData = [
            ['Castellano', 1, 1],
            ['Inglés', 7, 4],
            ['Matemáticas', 13, 6],
            ['Educación Física', 11, 7],
            ['Arte y Patrimonio', 6, 3],
            ['Ciencias Naturales', 5, 5],
            ['Geografía', 7, 3],
        ];

        foreach ($areasData as $idx => [$nombre, $notaLapso, $notaFinal]) {
            $area = AreaFormacion::create([
                'nombre_area_formacion' => $nombre,
                'codigo_area' => 200 + $idx,
                'siglas' => 'A' . $idx,
                'bloques_semanales' => 3,
                'status' => true,
            ]);
            GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $area->id, 'escala' => 'numerica', 'status' => true]);

            NotaLapso::create([
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $area->id,
                'lapso_id' => $lapso1->id,
                'nota_lapso' => $notaLapso,
                'nota_definitiva' => $notaFinal,
                'aprobada' => $notaFinal >= 10,
                'origen' => OrigenNotaLapso::Docente,
                'estado' => EstadoNotaLapso::Definitiva,
                'registrada_at' => now(),
            ]);
        }

        // Agregar Orientación y Convivencia (literal) con 20 -> NO debe entrar al promedio
        $areaLiteral = AreaFormacion::create(['nombre_area_formacion' => 'Orientación y Convivencia', 'codigo_area' => 299, 'siglas' => 'OYC', 'bloques_semanales' => 2, 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $areaLiteral->id, 'escala' => 'literal', 'status' => true]);
        NotaLapso::create([
            'inscripcion_id' => $this->inscripciones[0]->id,
            'area_formacion_id' => $areaLiteral->id,
            'lapso_id' => $lapso1->id,
            'nota_lapso' => 20,
            'nota_definitiva' => 20,
            'aprobada' => true,
            'origen' => OrigenNotaLapso::Docente,
            'estado' => EstadoNotaLapso::Definitiva,
            'registrada_at' => now(),
        ]);

        $svc = new PromedioEstudianteService();
        $promLapso = $svc->promedioLapso($this->inscripciones[0], $lapso1);
        $promGeneral = $svc->promedioGeneral($this->inscripciones[0], $lapso1);

        $this->assertSame(7, $promLapso['cantidad_areas']);
        $this->assertSame(50, $promLapso['suma']);
        $this->assertSame(7.14, $promLapso['promedio']);

        $this->assertSame(7, $promGeneral['cantidad_areas']);
        $this->assertSame(29, $promGeneral['suma']);
        $this->assertSame(4.14, $promGeneral['promedio']);
    }

    public function test_tm5_alerta_por_carga_y_corte_no_se_duplica_y_se_atiende(): void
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
            'peso_lapso' => 20,
            'fecha_limite_carga' => '2026-10-20 23:59:59',
            'estado' => EstadoCorte::Abierto,
        ]);

        // 2 de 4 reprobados (< 10) = 50% >= 30% -> genera 1 alerta
        $this->actingAs($this->admin)
            ->post(route('admin.calificaciones.guardar_corte', [$this->carga, $corte]), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripciones[0]->id, 'nota' => 9],
                    ['inscripcion_id' => $this->inscripciones[1]->id, 'nota' => 8],
                    ['inscripcion_id' => $this->inscripciones[2]->id, 'nota' => 14],
                    ['inscripcion_id' => $this->inscripciones[3]->id, 'nota' => 16],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, AlertaRendimiento::where('carga_academica_id', $this->carga->id)->where('corte_id', $corte->id)->count());
        $alerta = AlertaRendimiento::first();
        $this->assertEquals(50.00, (float) $alerta->porcentaje_reprobados);

        // Otro reprobado -> actualiza la MISMA alerta a 75%
        $this->actingAs($this->admin)
            ->post(route('admin.calificaciones.guardar_corte', [$this->carga, $corte]), [
                'notas' => [['inscripcion_id' => $this->inscripciones[2]->id, 'nota' => 7]],
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, AlertaRendimiento::count());
        $this->assertEquals(75.00, (float) $alerta->fresh()->porcentaje_reprobados);

        // Marcar atendida
        $this->actingAs($this->admin)
            ->post(route('admin.alertas_rendimiento.atender', $alerta))
            ->assertSessionHas('success');

        $this->assertTrue($alerta->fresh()->atendida);
        $this->assertSame($this->admin->id, $alerta->fresh()->atendida_por_id);
    }

    public function test_materia_pendiente_guarda_4_momentos_sin_promediar_y_respeta_maximo_2_areas(): void
    {
        $area2 = AreaFormacion::create(['nombre_area_formacion' => 'Geografía', 'codigo_area' => 301, 'siglas' => 'GEO', 'bloques_semanales' => 3, 'status' => true]);
        $area3 = AreaFormacion::create(['nombre_area_formacion' => 'Física', 'codigo_area' => 302, 'siglas' => 'FIS', 'bloques_semanales' => 3, 'status' => true]);

        // 1.ª área pendiente: momentos 5, 7, 1, 1 tal cual
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $this->areaMat->id,
                'momentos' => [1 => 5, 2 => 7, 3 => 1, 4 => 1],
            ])
            ->assertSessionHas('success');

        $guardados = NotaMateriaPendiente::where('inscripcion_id', $this->inscripciones[0]->id)
            ->where('area_formacion_id', $this->areaMat->id)
            ->orderBy('momento')
            ->pluck('nota', 'momento')
            ->all();
        $this->assertSame([1 => 5, 2 => 7, 3 => 1, 4 => 1], $guardados);

        // 2.ª área pendiente permitida
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $area2->id,
                'momentos' => [1 => 10],
            ])
            ->assertSessionHas('success');

        // 3.ª área pendiente rechazada (máximo 2)
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $area3->id,
                'momentos' => [1 => 12],
            ])
            ->assertSessionHasErrors('area_formacion_id');
    }

    public function test_anio_solo_lectura_bloquea_todas_las_escrituras_con_403(): void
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
            'peso_lapso' => 20,
            'fecha_limite_carga' => '2026-10-20 23:59:59',
            'estado' => EstadoCorte::Abierto,
        ]);
        $alerta = AlertaRendimiento::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $corte->id,
            'porcentaje_reprobados' => 50.00,
            'fecha_alerta' => now(),
            'atendida' => false,
        ]);

        $soloLectura = ['anio_escolar_id' => $this->anioViejo->id];

        $this->actingAs($this->admin)->withSession($soloLectura)
            ->post(route('admin.cortes.cerrar', [$lapso, $corte]))
            ->assertForbidden();

        $this->actingAs($this->admin)->withSession($soloLectura)
            ->post(route('admin.calificaciones.guardar_corte', [$this->carga, $corte]), [
                'notas' => [['inscripcion_id' => $this->inscripciones[0]->id, 'nota' => 15]],
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)->withSession($soloLectura)
            ->post(route('admin.cierre_lapso.cerrar', $lapso))
            ->assertForbidden();

        $this->actingAs($this->admin)->withSession($soloLectura)
            ->post(route('admin.alertas_rendimiento.atender', $alerta))
            ->assertForbidden();

        $this->actingAs($this->admin)->withSession($soloLectura)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $this->areaMat->id,
                'momentos' => [1 => 5],
            ])
            ->assertForbidden();
    }
}
