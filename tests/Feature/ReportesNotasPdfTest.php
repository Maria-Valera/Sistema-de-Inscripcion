<?php

namespace Tests\Feature;

use App\Enums\EstadoCorte;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Enums\EstadoCalendario;
use App\Enums\EstadoLapso;
use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\CalendarioAcademico;
use App\Models\Calificacion;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Docente;
use App\Models\EscalaLiteral;
use App\Models\Estado;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\GradoSeccion;
use App\Models\GrupoEstable;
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
use App\Services\Calendario\ReporteCalendarioService;
use App\Services\Notas\ReporteNotasService;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportesNotasPdfTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected AnioEscolar $anio;
    protected ConfiguracionEvaluacion $config;
    protected Grado $gradoAnterior;
    protected Grado $grado;
    protected Seccion $seccion;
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
            'inicio_anio_escolar' => '2026-09-01',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        $this->config = ConfiguracionEvaluacion::create([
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

        foreach ([
            ['A', 'Excelente', 19, 20],
            ['B', 'Bueno', 16, 18],
            ['C', 'Aprobado', 12, 15],
            ['D', 'Regular', 10, 11],
            ['E', 'Deficiente', 1, 9],
        ] as [$letra, $desc, $desde, $hasta]) {
            EscalaLiteral::create([
                'anio_escolar_id' => $this->anio->id,
                'letra' => $letra,
                'descripcion' => $desc,
                'nota_desde' => $desde,
                'nota_hasta' => $hasta,
            ]);
        }

        $calendario = CalendarioAcademico::create([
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

        $personaDoc = Persona::create([
            'primer_nombre' => 'Carolina',
            'primer_apellido' => 'Ramos',
            'numero_documento' => '14000010',
            'fecha_nacimiento' => '1985-01-01',
            'tipo_documento_id' => $tipoDoc->id,
            'genero_id' => $genero->id,
            'localidad_id' => $localidad->id,
            'email' => 'carolina.rep@test.com',
            'status' => true,
        ]);
        $docente = Docente::create(['anio_escolar_id' => $this->anio->id, 'persona_id' => $personaDoc->id, 'status' => true]);

        $this->gradoAnterior = Grado::create(['numero_grado' => '2', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $this->grado = Grado::create(['numero_grado' => '3', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $this->seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 2, 'grado_id' => $this->grado->id, 'status' => true]);
        GradoSeccion::create(['grado_id' => $this->grado->id, 'seccion_id' => $this->seccion->id, 'status' => true]);

        $this->insc1 = $this->crearInscripcion('Maria', 'Valera', '34000001', 1, $tipoDoc->id, $genero->id, $localidad->id);
        $this->insc2 = $this->crearInscripcion('Angel', 'Tapias', '34000002', 2, $tipoDoc->id, $genero->id, $localidad->id);

        $lapsos = [];
        for ($l = 1; $l <= 3; $l++) {
            $lapsos[$l] = Lapso::create([
                'anio_escolar_id' => $this->anio->id,
                'calendario_academico_id' => $calendario->id,
                'numero' => $l,
                'nombre' => "Lapso {$l}",
                'fecha_inicio' => '2026-09-15',
                'fecha_fin' => '2026-12-15',
                'fecha_limite_carga' => '2026-12-20 23:59:59',
                'estado' => EstadoLapso::Cerrado,
            ]);
        }

        // Castellano: Est 1 saca 6, 8, 4 -> Df = (6+8+4)/3 = 6; Est 2 saca 14, 14, 14 -> Df = 14; Secc = (6+14)/2 = 10.00
        $areaCast = AreaFormacion::create(['nombre_area_formacion' => 'Castellano', 'codigo_area' => 1, 'siglas' => 'CAST', 'bloques_semanales' => 4, 'status' => true]);
        $areaOyc = AreaFormacion::create(['nombre_area_formacion' => 'Orientación y Convivencia', 'codigo_area' => 13, 'siglas' => 'OC', 'bloques_semanales' => 2, 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $areaCast->id, 'escala' => 'numerica', 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $areaOyc->id, 'escala' => 'literal', 'status' => true]);

        $notasEst1 = [1 => 6, 2 => 8, 3 => 4];
        foreach ([1, 2, 3] as $l) {
            NotaLapso::create([
                'inscripcion_id' => $this->insc1->id,
                'area_formacion_id' => $areaCast->id,
                'lapso_id' => $lapsos[$l]->id,
                'inasistencias' => $l === 1 ? 2 : 0,
                'porcentaje_inasistencias' => $l === 1 ? 20.00 : null,
                'nota_lapso' => $notasEst1[$l],
                'nota_definitiva' => 6,
                'aprobada' => false,
                'origen' => OrigenNotaLapso::Docente,
                'estado' => EstadoNotaLapso::Definitiva,
                'registrada_at' => now(),
            ]);

            NotaLapso::create([
                'inscripcion_id' => $this->insc2->id,
                'area_formacion_id' => $areaCast->id,
                'lapso_id' => $lapsos[$l]->id,
                'inasistencias' => 0,
                'porcentaje_inasistencias' => null,
                'nota_lapso' => 14,
                'nota_definitiva' => 14,
                'aprobada' => true,
                'origen' => OrigenNotaLapso::Docente,
                'estado' => EstadoNotaLapso::Definitiva,
                'registrada_at' => now(),
            ]);
        }

        // Orientación y Convivencia (A, C, D -> Df = C)
        $cargaOyc = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $areaOyc->id,
            'grado_seccion_id' => GradoSeccion::first()->id,
            'activa' => true,
        ]);
        foreach ([1 => ['A', 20], 2 => ['C', 15], 3 => ['D', 11]] as $l => [$letra, $val]) {
            $cal = Calificacion::create([
                'carga_academica_id' => $cargaOyc->id,
                'lapso_id' => $lapsos[$l]->id,
                'inscripcion_id' => $this->insc1->id,
                'literal' => $letra,
                'nota' => $val,
                'nota_calculada' => $val,
            ]);
            NotaLapso::create([
                'inscripcion_id' => $this->insc1->id,
                'area_formacion_id' => $areaOyc->id,
                'lapso_id' => $lapsos[$l]->id,
                'calificacion_id' => $cal->id,
                'nota_lapso' => $val,
                'nota_definitiva' => $val,
                'aprobada' => true,
                'origen' => OrigenNotaLapso::Docente,
                'estado' => EstadoNotaLapso::Definitiva,
                'registrada_at' => now(),
            ]);
        }

        // Grupo Estable Ajedrez (D, C, C -> Df = C)
        $ajedrez = GrupoEstable::create(['codigo' => 'AP-02', 'nombre_grupo_estable' => 'Ajedrez', 'status' => true]);
        $cargaAjedrez = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => TipoAsignacionNota::GrupoEstable,
            'area_formacion_id' => null,
            'grado_seccion_id' => null,
            'grupo_estable_id' => $ajedrez->id,
            'activa' => true,
        ]);
        foreach ([1 => ['D', 11], 2 => ['C', 15], 3 => ['C', 15]] as $l => [$letra, $val]) {
            Calificacion::create([
                'carga_academica_id' => $cargaAjedrez->id,
                'lapso_id' => $lapsos[$l]->id,
                'inscripcion_id' => $this->insc1->id,
                'literal' => $letra,
                'nota' => $val,
                'nota_calculada' => $val,
            ]);
        }

        // Materia pendiente aprobada en 1° momento (10, *, *, *)
        NotaMateriaPendiente::create([
            'inscripcion_id' => $this->insc1->id,
            'area_formacion_id' => $areaCast->id,
            'grado_origen_id' => $this->gradoAnterior->id,
            'momento' => 1,
            'nota' => 10,
            'estado' => NotaMateriaPendiente::ESTADO_APROBADA,
        ]);
    }

    private function crearInscripcion(string $nom, string $ape, string $ced, int $numLista, int $td, int $gen, int $loc): Inscripcion
    {
        $p = Persona::create([
            'primer_nombre' => $nom,
            'primer_apellido' => $ape,
            'numero_documento' => $ced,
            'fecha_nacimiento' => '2011-03-01',
            'tipo_documento_id' => $td,
            'genero_id' => $gen,
            'localidad_id' => $loc,
            'email' => strtolower($ced) . '@est.test',
            'status' => true,
        ]);
        $a = Alumno::create(['persona_id' => $p->id, 'talla_zapato' => '38', 'peso' => 45, 'estatura' => 1.55, 'status' => 'Activo']);

        return Inscripcion::create([
            'anio_escolar_id' => $this->anio->id,
            'alumno_id' => $a->id,
            'grado_id' => $this->grado->id,
            'seccion_id' => $this->seccion->id,
            'numero_lista' => $numLista,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => 'Activo',
        ]);
    }

    public function test_calculos_de_boletin_y_sabana_incluyen_df_numerica_literal_secc_ina_y_asteriscos(): void
    {
        $service = app(ReporteNotasService::class);

        // 1. Verificar cálculo de letra definitiva A + C + D -> C
        $escalas = EscalaLiteral::delAnio($this->anio->id)->get();
        $this->assertSame('C', $service->calcularLiteralDefinitivo(['A', 'C', 'D'], $escalas, $this->config));
        $this->assertSame('C', $service->calcularLiteralDefinitivo(['D', 'C', 'C'], $escalas, $this->config));

        // 2. Verificar Boletín de Est 1
        $datosBoletin = $service->datosBoletinSeccion($this->anio, $this->seccion, 3, $this->insc1->id);
        $this->assertCount(1, $datosBoletin['boletines']);
        $b1 = $datosBoletin['boletines']->first();

        $filaCast = collect($b1['filas_areas'])->firstWhere('nombre', 'CASTELLANO');
        $this->assertSame(6, $filaCast['definitiva']);
        $this->assertSame(10.0, $filaCast['secc']);
        $this->assertSame(20.0, $filaCast['inas'][1]);
        $this->assertNull($filaCast['inas'][2]);

        $filaOyc = collect($b1['filas_areas'])->firstWhere('nombre', 'ORIENTACIÓN Y CONVIVENCIA');
        $this->assertSame('C', $filaOyc['definitiva']);

        $this->assertSame(2, $b1['posicion_seccion']); // Est 2 tiene 14.00 (pos 1), Est 1 tiene 6.00 (pos 2)
        $this->assertSame(10.0, $b1['promedio_seccion']);
        $this->assertSame([1 => '10', 2 => '*', 3 => '*', 4 => '*'], $b1['materias_pendientes'][0]['momentos']);

        // 3. Verificar Sábana: columnas abreviadas CA, OC, PG (sin columna "Ajedrez")
        $datosSabana = $service->datosSabanaSeccion($this->anio, $this->seccion);
        $abrevs = $datosSabana['columnas']->pluck('abrev')->all();
        $this->assertSame(['CA', 'OC', 'PG'], $abrevs);

        $filaValera = collect($datosSabana['filas'])->first(fn ($f) => str_contains($f['nombre'], 'VALERA'));
        $this->assertNotNull($filaValera);

        $colCa = $datosSabana['columnas']->firstWhere('abrev', 'CA')['clave'];
        $colOc = $datosSabana['columnas']->firstWhere('abrev', 'OC')['clave'];
        $this->assertSame(['1' => '06', '2' => '08', '3' => '04', 'df' => '06'], $filaValera['celdas'][$colCa]);
        $this->assertSame(['1' => 'A', '2' => 'C', '3' => 'D', 'df' => 'C'], $filaValera['celdas'][$colOc]);
        $this->assertSame(['1' => 'D', '2' => 'C', '3' => 'C', 'df' => 'C'], $filaValera['celdas']['pg']);
    }

    public function test_descargas_pdf_de_boletin_individual_boletin_seccion_y_sabana_funcionan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.index'))
            ->assertOk()
            ->assertSee('Boletines de Calificaciones y Sábana de Notas');

        $respIndividual = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.boletin_individual', ['inscripcion' => $this->insc1->id, 'lapso' => 3]));
        $respIndividual->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respIndividual->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $respIndividual->getContent());

        $respSeccion = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.boletin_seccion', ['seccion' => $this->seccion->id, 'lapso' => 3]));
        $respSeccion->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respSeccion->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $respSeccion->getContent());

        $respSabana = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.sabana', $this->seccion));
        $respSabana->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respSabana->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $respSabana->getContent());
    }

    public function test_codigo_por_iniciales_planilla_docente_estadistica_y_pdfs_calendario_con_feriados(): void
    {
        $service = app(ReporteNotasService::class);

        // 1. Código por iniciales: Maria Valera -> VM000; un segundo alumno con mismas iniciales -> VM001
        $cod1 = $service->generarCodigoEstudiante($this->insc1);
        $this->assertSame('VM000', $cod1);

        $pDup = Persona::create([
            'primer_nombre' => 'Marcos',
            'primer_apellido' => 'Vargas',
            'numero_documento' => '34000099',
            'fecha_nacimiento' => '2011-04-01',
            'tipo_documento_id' => $this->insc1->alumno->persona->tipo_documento_id,
            'genero_id' => $this->insc1->alumno->persona->genero_id,
            'localidad_id' => $this->insc1->alumno->persona->localidad_id,
            'email' => 'vm001@est.test',
            'status' => true,
        ]);
        $aDup = Alumno::create(['persona_id' => $pDup->id, 'talla_zapato' => '38', 'peso' => 45, 'estatura' => 1.55, 'status' => 'Activo']);
        $inscDup = Inscripcion::create([
            'anio_escolar_id' => $this->anio->id,
            'alumno_id' => $aDup->id,
            'grado_id' => $this->grado->id,
            'seccion_id' => $this->seccion->id,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => 'Activo',
        ]);
        $this->assertSame('VM001', $service->generarCodigoEstudiante($inscDup));

        // 2. Planilla del Docente (bloqueada hasta cerrar 4 cortes con notas completas + soporte Art. 112)
        $areaCast = AreaFormacion::where('nombre_area_formacion', 'Castellano')->first();
        $carga = CargaAcademica::create([
            'calendario_academico_id' => CalendarioAcademico::where('anio_escolar_id', $this->anio->id)->value('id'),
            'docente_id' => Docente::first()->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $areaCast->id,
            'grado_seccion_id' => GradoSeccion::first()->id,
            'activa' => true,
        ]);
        $lapso1 = Lapso::where('anio_escolar_id', $this->anio->id)->where('numero', 1)->first();

        // Con el lapso Abierto y sin cerrar los 4 cortes debe estar bloqueada (422)
        $lapso1->update(['estado' => EstadoLapso::Abierto]);
        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.planilla_docente', [$carga, $lapso1]))
            ->assertStatus(422);

        // Si el lapso ya está Cerrado, la planilla siempre queda disponible (200)
        $lapso1->update(['estado' => EstadoLapso::Cerrado]);

        // Cerrar los 4 cortes del Lapso 1 y cargar notas completas a los 3 estudiantes activos (con Art. 112 en C1 de insc1)
        for ($c = 1; $c <= 4; $c++) {
            $corteObj = Corte::create([
                'lapso_id' => $lapso1->id,
                'numero' => $c,
                'nombre' => "Corte {$c}",
                'peso_lapso' => 20,
                'nota_minima_corte' => 10,
                'fecha_inicio' => '2026-09-15',
                'fecha_fin' => '2026-10-15',
                'fecha_limite_carga' => '2026-10-18 23:59:59',
                'estado' => EstadoCorte::Cerrado,
            ]);

            foreach ([$this->insc1, $this->insc2, $inscDup] as $estInsc) {
                CorteNota::create([
                    'carga_academica_id' => $carga->id,
                    'corte_id' => $corteObj->id,
                    'lapso_id' => $lapso1->id,
                    'inscripcion_id' => $estInsc->id,
                    'nota_corte' => $estInsc->id === $this->insc1->id && $c === 1 ? 8 : 14,
                    'nota_art_112' => $estInsc->id === $this->insc1->id && $c === 1 ? 15 : null,
                    'cargado_por_id' => $this->admin->id,
                    'cargado_at' => now(),
                ]);
            }
        }

        $datosPlanilla = $service->datosPlanillaDocente($carga, $lapso1->fresh());
        $filaInsc1 = collect($datosPlanilla['filas'])->firstWhere('cedula', '34000001');
        $this->assertSame(['cuant' => 8, 'art_112' => 15, 'def' => 15], $filaInsc1['cortes'][1]);

        $respPlanilla = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.planilla_docente', [$carga, $lapso1]));
        $respPlanilla->assertOk();
        $this->assertStringStartsWith('%PDF-', $respPlanilla->getContent());

        // 3. Reporte Estadístico (pantalla web con "Lapso:" sin "Corte estadístico hasta" + PDF)
        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.estadistica'))
            ->assertOk()
            ->assertSee('Reporte Estadístico de Promedios Académicos')
            ->assertSee('Lapso:')
            ->assertDontSee('Corte estadístico hasta');

        $respEstPdf = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.estadistica_pdf'));
        $respEstPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $respEstPdf->getContent());

        // 4. Feriados nacionales por defecto al crear un CalendarioAcademico (sin seeder)
        $calendario = CalendarioAcademico::where('anio_escolar_id', $this->anio->id)->first();
        $this->assertGreaterThanOrEqual(10, $calendario->dias()->count());
        $this->assertTrue($calendario->dias()->where('texto_extraido', 'Día de Navidad')->exists());
        $this->assertTrue($calendario->dias()->where('texto_extraido', 'Lunes de Carnaval')->exists());

        // 5. Crear evento manual con campo "programacion" y verificar reflejo en Cronograma
        $fechaEvento = $lapso1->fecha_inicio->copy()->next(\Carbon\Carbon::WEDNESDAY)->toDateString();
        $this->actingAs($this->admin)
            ->postJson(route('admin.calendario_academico.eventos.store', $calendario), [
                'nombre' => 'Entrega de Planificacion',
                'programacion' => 'Sub Direccion Academica',
                'fecha_inicio' => $fechaEvento,
                'es_no_laborable' => 0,
                'es_efemeride' => 0,
            ])
            ->assertCreated();

        $datosCrono = app(ReporteCalendarioService::class)->datosCronogramaPdf($calendario, $lapso1);
        $this->assertTrue(
            collect($datosCrono['semanas'])->contains(fn ($s) => str_contains($s['programacion'], 'Sub Direccion Academica'))
        );

        // 6. PDFs de Calendario Escolar y Cronograma de Actividades
        $respCalPdf = $this->actingAs($this->admin)
            ->get(route('admin.calendario_academico.pdf', $calendario));
        $respCalPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $respCalPdf->getContent());

        $respCronoPdf = $this->actingAs($this->admin)
            ->get(route('admin.calendario_academico.cronograma_pdf', [$calendario, $lapso1]));
        $respCronoPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $respCronoPdf->getContent());
    }

        public function test_boletin_exige_lapso_cerrado_y_docente_solo_ve_planilla_y_sabana(): void
    {
        // 1. Si el Lapso 3 vuelve a Planificado, no se puede emitir boletín hasta Lapso 3 (422)
        Lapso::where('anio_escolar_id', $this->anio->id)->where('numero', 3)->update(['estado' => EstadoLapso::Planificado]);

        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.boletin_individual', ['inscripcion' => $this->insc1->id, 'lapso' => 3]))
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.boletin_seccion', ['seccion' => $this->seccion->id, 'lapso' => 3]))
            ->assertStatus(422);

        // Pero Lapso 2 (Cerrado) sí se emite
        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.boletin_individual', ['inscripcion' => $this->insc1->id, 'lapso' => 2]))
            ->assertOk();

        // 2. Docente: bloqueado en Boletines, Estadísticas, Aplazados, Demográfica y Constancia; permitido en Sábana y pantalla
        $docenteUser = User::factory()->create([
            'persona_id' => Docente::first()->persona_id,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Docente',
        ]);
        $docenteUser->assignRole('Docente');

        $this->actingAs($docenteUser)->get(route('admin.reportes_notas.index'))
            ->assertOk()
            ->assertSee('Planilla del Docente y Sábana de Notas')
            ->assertDontSee('Boletines de toda la sección');

        $this->actingAs($docenteUser)->get(route('admin.reportes_notas.sabana', $this->seccion))->assertOk();
        $this->actingAs($docenteUser)->get(route('admin.reportes_notas.boletin_individual', ['inscripcion' => $this->insc1->id, 'lapso' => 2]))->assertForbidden();
        $this->actingAs($docenteUser)->get(route('admin.reportes_notas.boletin_seccion', ['seccion' => $this->seccion->id, 'lapso' => 2]))->assertForbidden();
        $this->actingAs($docenteUser)->get(route('admin.reportes_notas.estadistica'))->assertForbidden();
        $this->actingAs($docenteUser)->get(route('admin.reportes_notas.aplazados'))->assertForbidden();
        $this->actingAs($docenteUser)->get(route('admin.reportes_notas.demografica'))->assertForbidden();
        $this->actingAs($docenteUser)->get(route('admin.reportes_notas.constancia_estudio', $this->insc1))->assertForbidden();

        // 3. Representante: puede descargar Constancia solo de su propio representado
        $repPersona = Persona::create([
            'primer_nombre' => 'Rosa', 'primer_apellido' => 'Valera', 'numero_documento' => '11223344',
            'fecha_nacimiento' => '1980-03-01', 'tipo_documento_id' => \App\Models\TipoDocumento::first()->id,
            'genero_id' => \App\Models\Genero::first()->id, 'localidad_id' => \App\Models\Localidad::first()->id,
            'email' => 'rep.const@test.com', 'status' => true,
        ]);
                $ocup = \App\Models\Ocupacion::firstOrCreate(['nombre_ocupacion' => 'Comerciante'], ['status' => true]);
        $rep = \App\Models\Representante::create([
            'persona_id' => $repPersona->id,
            'pais_id' => \App\Models\Pais::first()->id,
            'estado_id' => \App\Models\Estado::first()->id,
            'municipio_id' => \App\Models\Municipio::first()->id,
            'parroquia_id' => \App\Models\Localidad::first()->id,
            'ocupacion_representante' => $ocup->id,
            'convivenciaestudiante_representante' => 'Si',
            'status' => 1,
        ]);
        $this->insc1->update(['madre_id' => $rep->id]);

        $repUser = User::factory()->create([
            'persona_id' => $repPersona->id,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Representante',
        ]);
        $repUser->assignRole('Representante');

        $this->actingAs($repUser)->get(route('admin.reportes_notas.constancia_estudio', $this->insc1))->assertOk();
        $this->actingAs($repUser)->get(route('admin.reportes_notas.constancia_estudio', $this->insc2))->assertForbidden();
    }
}
