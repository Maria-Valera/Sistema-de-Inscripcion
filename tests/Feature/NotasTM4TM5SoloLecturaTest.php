<?php

namespace Tests\Feature;


use App\Enums\EstadoCalendario;
use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\ProcesoCierreLapso;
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
use App\Services\Notas\NotaMateriaPendienteService;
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
    protected ConfiguracionEvaluacion $config;
    protected CalendarioAcademico $calendario;
    protected Docente $docente;
    protected Grado $gradoAnterior;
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

        $this->config = ConfiguracionEvaluacion::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'nota_minima' => 1,
            'nota_maxima' => 20,
            'nota_aprobatoria' => 10,
            'regla_redondeo' => 'half_up',
            'porcentaje_alerta_reprobados' => 30.00,
            'max_lapsos' => 3,
            'momentos_quedada' => 4,
            'mes_momento_1' => 11,
            'mes_momento_2' => 1,
            'mes_momento_3' => 2,
            'mes_momento_4' => 7,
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

        $this->gradoAnterior = Grado::create(['numero_grado' => '2', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $this->grado = Grado::create(['numero_grado' => '3', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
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

    public function test_tm4_cierre_por_tanda_de_3_lapsos_calcula_promedio_cortes_y_nota_final_anual(): void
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
                'fecha_inicio' => now()->subDays(30)->toDateString(),
                'fecha_fin' => now()->addDays(15)->toDateString(),
                'fecha_limite_carga' => now('America/Caracas')->subDay()->endOfDay(),
                'estado' => EstadoLapso::Abierto,
            ]);

            foreach ($notasCortes as $idx => $notaCorte) {
                $corte = Corte::create([
                    'lapso_id' => $lapso->id,
                    'numero' => $idx + 1,
                    'nombre' => 'Corte ' . ($idx + 1),
                    'peso_lapso' => 20,
                    'fecha_limite_carga' => now()->addDays(20)->endOfDay(),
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

            // Cerrar por tanda (Grado/Sección): al ser la única tanda, también cierra el lapso automáticamente
            $this->actingAs($this->admin)
                ->post(route('admin.cierre_lapso.cerrar', $lapso))
                ->assertSessionHas('success');

            $this->assertSame(EstadoLapso::Cerrado, $lapso->fresh()->estado);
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

    public function test_promedios_boletin_y_promedio_de_seccion_excluyen_areas_literales(): void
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

        // Est 0 -> Lapso 1: 50 / 7 = 7.14; Finales: 29 / 7 = 4.14
        // Est 1 -> Finales: 14 en las 7 áreas -> 98 / 7 = 14.00
        // Promedio de la Sección = (4.14 + 14.00) / 2 = 9.07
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

            NotaLapso::create([
                'inscripcion_id' => $this->inscripciones[1]->id,
                'area_formacion_id' => $area->id,
                'lapso_id' => $lapso1->id,
                'nota_lapso' => 14,
                'nota_definitiva' => 14,
                'aprobada' => true,
                'origen' => OrigenNotaLapso::Docente,
                'estado' => EstadoNotaLapso::Definitiva,
                'registrada_at' => now(),
            ]);
        }

        // Orientación y Convivencia (literal) NO debe entrar al promedio numérico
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
        $promSeccion = $svc->promedioSeccion($lapso1, $this->seccion->id);

        $this->assertSame(7, $promLapso['cantidad_areas']);
        $this->assertCount(7, $promLapso['areas']);
        $this->assertSame(50, $promLapso['suma']);
        $this->assertSame(7.14, $promLapso['promedio']);

        $this->assertSame(7, $promGeneral['cantidad_areas']);
        $this->assertSame(29, $promGeneral['suma']);
        $this->assertSame(4.14, $promGeneral['promedio']);

        $this->assertSame(2, $promSeccion['cantidad_estudiantes']);
        $this->assertSame(18.14, $promSeccion['suma_promedios']);
        $this->assertSame(9.07, $promSeccion['promedio_seccion']);

        // Promedio de la sección por área de formación (solo las 7 áreas numéricas, excluyendo OYC)
        $porArea = $svc->promediosSeccionPorArea($lapso1, $this->seccion->id);
        $this->assertCount(7, $porArea);

        $castellano = $porArea->firstWhere('area_nombre', 'Castellano');
        $matematicas = $porArea->firstWhere('area_nombre', 'Matemáticas');
        // Castellano: Est0 final=1, Est1 final=14 -> (1+14)/2 = 7.50
        $this->assertSame(7.5, $castellano['promedio_final']);
        // Matemáticas: Est0 final=6, Est1 final=14 -> (6+14)/2 = 10.00
        $this->assertSame(10.0, $matematicas['promedio_final']);
    }

    public function test_cierre_lapso_calcula_porcentaje_inasistencias_y_deja_vacio_si_es_cero(): void
    {
        $lapso = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => now()->subDays(20)->toDateString(),
            'fecha_fin' => now()->addDays(10)->toDateString(),
            'fecha_limite_carga' => now('America/Caracas')->subDay()->endOfDay(),
            'estado' => EstadoLapso::Abierto,
        ]);

        CargaLapso::create([
            'carga_academica_id' => $this->carga->id,
            'lapso_id' => $lapso->id,
            'estado' => EstadoCarga::EnCarga,
            'clases_impartidas' => 10,
        ]);

        // 2 cortes cerrados: Est 0 tuvo 1 inasistencia en C1 + 2 en C2 = 3/10 (30.00%); Est 1 tuvo 0 (null)
        foreach ([1 => 1, 2 => 2] as $numCorte => $inasEst0) {
            $corte = Corte::create([
                'lapso_id' => $lapso->id,
                'numero' => $numCorte,
                'nombre' => "Corte {$numCorte}",
                'peso_lapso' => 20,
                'fecha_limite_carga' => now()->addDays(10)->endOfDay(),
                'estado' => EstadoCorte::Cerrado,
            ]);

            CorteNota::create([
                'carga_academica_id' => $this->carga->id,
                'corte_id' => $corte->id,
                'lapso_id' => $lapso->id,
                'inscripcion_id' => $this->inscripciones[0]->id,
                'nota_corte' => 14,
                'inasistencias' => $inasEst0,
                'calculado_at' => now(),
            ]);

            CorteNota::create([
                'carga_academica_id' => $this->carga->id,
                'corte_id' => $corte->id,
                'lapso_id' => $lapso->id,
                'inscripcion_id' => $this->inscripciones[1]->id,
                'nota_corte' => 16,
                'inasistencias' => null,
                'calculado_at' => now(),
            ]);
        }

        $this->actingAs($this->admin)
            ->post(route('admin.cierre_lapso.cerrar', $lapso))
            ->assertSessionHas('success');

        $nl0 = NotaLapso::where('lapso_id', $lapso->id)->where('inscripcion_id', $this->inscripciones[0]->id)->first();
        $nl1 = NotaLapso::where('lapso_id', $lapso->id)->where('inscripcion_id', $this->inscripciones[1]->id)->first();

        $this->assertSame(3, $nl0->inasistencias);
        $this->assertEquals(30.00, (float) $nl0->porcentaje_inasistencias);
        $this->assertSame(0, $nl1->inasistencias);
        $this->assertNull($nl1->porcentaje_inasistencias);
    }

    public function test_tm5_alertas_solo_consulta_cubre_seccion_corte_y_estudiante_2_cortes(): void
    {
        $lapso = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => now()->subDays(20)->toDateString(),
            'fecha_fin' => now()->addDays(20)->toDateString(),
            'fecha_limite_carga' => now()->addDays(25)->endOfDay(),
            'estado' => EstadoLapso::Abierto,
        ]);
        $corte1 = Corte::create([
            'lapso_id' => $lapso->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20,
            'fecha_limite_carga' => now()->addDays(10)->endOfDay(),
            'estado' => EstadoCorte::Abierto,
        ]);
        $corte2 = Corte::create([
            'lapso_id' => $lapso->id,
            'numero' => 2,
            'nombre' => 'Corte 2',
            'peso_lapso' => 20,
            'fecha_limite_carga' => now()->addDays(20)->endOfDay(),
            'estado' => EstadoCorte::Abierto,
        ]);

        // Corte 1: 2 de 4 reprobados (< 10) = 50% >= 30% -> 1 alerta de tipo seccion_corte
        $this->actingAs($this->admin)
            ->post(route('admin.calificaciones.guardar_corte', [$this->carga, $corte1]), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripciones[0]->id, 'nota' => 9],
                    ['inscripcion_id' => $this->inscripciones[1]->id, 'nota' => 8],
                    ['inscripcion_id' => $this->inscripciones[2]->id, 'nota' => 14],
                    ['inscripcion_id' => $this->inscripciones[3]->id, 'nota' => 16],
                ],
            ])
            ->assertSessionHas('success');

        $alertaSeccion = AlertaRendimiento::where('tipo', AlertaRendimiento::TIPO_SECCION_CORTE)->first();
        $this->assertNotNull($alertaSeccion);
        $this->assertEquals(50.00, (float) $alertaSeccion->porcentaje_reprobados);

        // Corte 2: Est 0 vuelve a reprobar (2 cortes reprobados) mientras el resto aprueba (25% < 30%)
        $this->actingAs($this->admin)
            ->post(route('admin.calificaciones.guardar_corte', [$this->carga, $corte2]), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripciones[0]->id, 'nota' => 7],
                    ['inscripcion_id' => $this->inscripciones[1]->id, 'nota' => 14],
                    ['inscripcion_id' => $this->inscripciones[2]->id, 'nota' => 15],
                    ['inscripcion_id' => $this->inscripciones[3]->id, 'nota' => 16],
                ],
            ])
            ->assertSessionHas('success');

        $alertaInd = AlertaRendimiento::where('tipo', AlertaRendimiento::TIPO_ESTUDIANTE_CORTES)
            ->where('inscripcion_id', $this->inscripciones[0]->id)
            ->first();
        $this->assertNotNull($alertaInd);
        $this->assertSame(2, $alertaInd->cortes_reprobados);

        // Pantalla solo consulta carga correctamente y muestra ambos tipos
        $this->actingAs($this->admin)
            ->get(route('admin.alertas_rendimiento.index'))
            ->assertOk()
            ->assertSee('Solo Consulta')
            ->assertSee('50.00%')
            ->assertSee('2 cortes reprob.');
    }

    public function test_materia_pendiente_valida_mes_habilitado_asteriscos_grado_origen_y_estados(): void
    {
        $area2 = AreaFormacion::create(['nombre_area_formacion' => 'Geografía', 'codigo_area' => 301, 'siglas' => 'GEO', 'bloques_semanales' => 3, 'status' => true]);
        $area3 = AreaFormacion::create(['nombre_area_formacion' => 'Física', 'codigo_area' => 302, 'siglas' => 'FIS', 'bloques_semanales' => 3, 'status' => true]);

        $mesActual = (int) now()->month;
        $mesOtro = $mesActual === 12 ? 1 : $mesActual + 1;

        // Momento 1 configurado en otro mes -> rechazado
        $this->config->update(['mes_momento_1' => $mesOtro]);
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $area2->id,
                'momentos' => [1 => 10],
            ])
            ->assertSessionHasErrors('momentos.1');

        // Habilitar los 4 momentos en el mes actual para probar todos los escenarios
        $this->config->update([
            'mes_momento_1' => $mesActual,
            'mes_momento_2' => $mesActual,
            'mes_momento_3' => $mesActual,
            'mes_momento_4' => $mesActual,
        ]);

        // Caso A: Aprobada en 1° momento (10) -> estado 'aprobada', grado_origen = 2do Año y boletín muestra 10, *, *, *
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $area2->id,
                'momentos' => [1 => 10],
            ])
            ->assertSessionHas('success')
            ->assertSessionHas('alerta_mp_tipo', 'success');

        $boletin = (new NotaMateriaPendienteService())->boletinPorInscripcion($this->inscripciones[0]);
        $filaGeo = $boletin->firstWhere('area.id', $area2->id);
        $this->assertSame(NotaMateriaPendiente::ESTADO_APROBADA, $filaGeo['estado']);
        $this->assertSame($this->gradoAnterior->id, $filaGeo['grado_origen']?->id);
        $this->assertSame([1 => 10, 2 => '*', 3 => '*', 4 => '*'], $filaGeo['momentos']);

        // Bloquea cargar 2° momento si ya aprobó en el 1°
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $area2->id,
                'momentos' => [2 => 15],
            ])
            ->assertSessionHasErrors('momentos.2');

        // Caso B: 2.ª área pendiente reprobada en los 4 momentos (5, 7, 1, 1) -> estado 'reprobada'
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $this->areaMat->id,
                'momentos' => [1 => 5, 2 => 7, 3 => 1, 4 => 1],
            ])
            ->assertSessionHas('success')
            ->assertSessionHas('alerta_mp_tipo', 'danger');

        $this->assertSame(
            NotaMateriaPendiente::ESTADO_REPROBADA,
            NotaMateriaPendiente::where('inscripcion_id', $this->inscripciones[0]->id)
                ->where('area_formacion_id', $this->areaMat->id)
                ->first()
                ->estado
        );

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
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $this->areaMat->id,
                'momentos' => [1 => 5],
            ])
            ->assertForbidden();
    }

        public function test_porcentaje_max_inasistencias_aplaza_estudiante_aunque_tenga_nota_aprobatoria(): void
    {
        $this->config->update(['porcentaje_max_inasistencias' => 70.00]);

        $lapso = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2026-12-15',
            'fecha_limite_carga' => now('America/Caracas')->subDay()->endOfDay(),
            'estado' => EstadoLapso::Abierto,
        ]);
        $corte = Corte::create([
            'lapso_id' => $lapso->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20,
            'nota_minima_corte' => 10,
            'fecha_limite_carga' => '2026-10-20 23:59:59',
            'estado' => EstadoCorte::Cerrado,
        ]);

        CargaLapso::create([
            'carga_academica_id' => $this->carga->id,
            'lapso_id' => $lapso->id,
            'clases_impartidas' => 10,
            'estado' => EstadoCarga::EnCarga,
        ]);

        // Est 0: 16 pts pero 7/10 inasistencias (70%) -> Aplazado por inasistencias
        CorteNota::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $corte->id,
            'lapso_id' => $lapso->id,
            'inscripcion_id' => $this->inscripciones[0]->id,
            'nota_corte' => 16,
            'inasistencias' => 7,
            'cargado_por_id' => $this->admin->id,
            'cargado_at' => now(),
        ]);

        // Est 1: 16 pts y 2/10 inasistencias (20%) -> Aprobado
        CorteNota::create([
            'carga_academica_id' => $this->carga->id,
            'corte_id' => $corte->id,
            'lapso_id' => $lapso->id,
            'inscripcion_id' => $this->inscripciones[1]->id,
            'nota_corte' => 16,
            'inasistencias' => 2,
            'cargado_por_id' => $this->admin->id,
            'cargado_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.cierre_lapso.cerrar', $lapso))
            ->assertSessionHas('success');

        $nl0 = NotaLapso::where('lapso_id', $lapso->id)->where('inscripcion_id', $this->inscripciones[0]->id)->first();
        $nl1 = NotaLapso::where('lapso_id', $lapso->id)->where('inscripcion_id', $this->inscripciones[1]->id)->first();

        $this->assertFalse((bool) $nl0->aprobada);
        $this->assertStringContainsString('70% de inasistencias', (string) $nl0->observacion_cualitativa);
        $this->assertTrue((bool) $nl1->aprobada);
    }

        public function test_validacion_dos_pasos_bloqueo_global_durante_cierre_y_alerta_docentes_pendientes(): void
    {
        // 1. Paso 1 todavía vigente (fecha_limite_carga futura) -> rechaza cerrar el lapso
        $lapso = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => now('America/Caracas')->subDays(20)->toDateString(),
            'fecha_fin' => now('America/Caracas')->addDays(5)->toDateString(),
            'fecha_limite_carga' => now('America/Caracas')->addDays(7)->endOfDay(),
            'estado' => EstadoLapso::Abierto,
        ]);
        $corte = Corte::create([
            'lapso_id' => $lapso->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20,
            'nota_minima_corte' => 10,
            'fecha_limite_carga' => now('America/Caracas')->subDay()->endOfDay(),
            'estado' => EstadoCorte::Cerrado,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.cierre_lapso.cerrar', $lapso))
            ->assertSessionHasErrors('lapso');

        // 2. Mientras un proceso de cierre está en_proceso, se bloquean las escrituras (423 JSON)
        $procesoEnCurso = ProcesoCierreLapso::create([
            'lapso_id' => $lapso->id,
            'estado' => ProcesoCierreLapso::ESTADO_EN_PROCESO,
            'total_tandas' => 2,
            'tandas_procesadas' => 1,
            'porcentaje' => 50,
            'mensaje_actual' => 'Procesando 3er Año A (1 de 2)...',
            'iniciado_por_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.calificaciones.guardar_corte', [$this->carga, $corte]), [
                'notas' => [['inscripcion_id' => $this->inscripciones[0]->id, 'nota' => 15]],
            ])
            ->assertStatus(423);

        // Endpoint JSON de progreso devuelve porcentaje y faltan_tandas
        $this->actingAs($this->admin)
            ->getJson(route('admin.cierre_lapso.estado', $lapso))
            ->assertOk()
            ->assertJson([
                'activo' => true,
                'porcentaje' => 50,
                'faltan_tandas' => 1,
            ]);

        $procesoEnCurso->delete();

        // 3. Paso 1 finalizado -> cierra completo, rellena vacíos con 0 y registra al docente en la alerta
        $lapso->update(['fecha_limite_carga' => now('America/Caracas')->subDay()->endOfDay()]);

        $this->actingAs($this->admin)
            ->post(route('admin.cierre_lapso.cerrar', $lapso))
            ->assertSessionHas('success');

        $this->assertSame(EstadoLapso::Cerrado, $lapso->fresh()->estado);

        $procesoFinal = ProcesoCierreLapso::where('lapso_id', $lapso->id)->latest('id')->first();
        $this->assertSame(ProcesoCierreLapso::ESTADO_COMPLETADO, $procesoFinal->estado);
        $this->assertNotEmpty($procesoFinal->docentes_pendientes_json);
        $this->assertStringContainsString('Carolina', $procesoFinal->docentes_pendientes_json[0]['docente']);

        // La misma alerta aparece en Cierre de Lapso y en Control de Docentes
        $this->actingAs($this->admin)
            ->get(route('admin.cierre_lapso.index', $lapso))
            ->assertOk()
            ->assertSee('Alerta: Docentes con calificaciones sin cargar');

        $this->actingAs($this->admin)
            ->get(route('admin.control_docentes.index', ['lapso_id' => $lapso->id]))
            ->assertOk()
            ->assertSee('Alerta de Cierre de Lapso')
            ->assertSee('Avance de carga por corte');
    }

    public function test_materia_pendiente_valida_area_contra_pensum_del_grado_de_origen(): void
    {
        $mesActual = (int) now('America/Caracas')->month;
        $this->config->update(['mes_momento_1' => $mesActual]);

        $castellano = AreaFormacion::create([
            'nombre_area_formacion' => 'Castellano',
            'codigo_area' => 910,
            'siglas' => 'CAS',
            'bloques_semanales' => 4,
            'status' => true,
        ]);
        $biologia = AreaFormacion::create([
            'nombre_area_formacion' => 'Biología',
            'codigo_area' => 911,
            'siglas' => 'BIO',
            'bloques_semanales' => 4,
            'status' => true,
        ]);

        // Pensum de 1er Año (gradoAnterior): solo tiene Castellano (NO Biología)
        GradoAreaFormacion::create([
            'grado_id' => $this->gradoAnterior->id,
            'area_formacion_id' => $castellano->id,
            'escala' => 'numerica',
            'status' => true,
        ]);

        // Intentar asignar Biología a estudiante de 2do Año (origen 1er Año) -> rechazado
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $biologia->id,
                'momentos' => [1 => 12],
            ])
            ->assertSessionHasErrors('area_formacion_id');

        // Asignar Castellano (sí está en pensum de 1er Año) -> permitido
        $this->actingAs($this->admin)
            ->post(route('admin.materia_pendiente.guardar'), [
                'inscripcion_id' => $this->inscripciones[0]->id,
                'area_formacion_id' => $castellano->id,
                'momentos' => [1 => 12],
            ])
            ->assertSessionHas('success');
    }
}
