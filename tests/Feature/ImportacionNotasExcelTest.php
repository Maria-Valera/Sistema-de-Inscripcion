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
use App\Models\EscalaLiteral;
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
use App\Services\Notas\ExcelNativoService;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportacionNotasExcelTest extends TestCase
{
    use RefreshDatabase;

    protected User $docenteUser;
    protected CargaAcademica $carga;
    protected Corte $corte1;
    protected Corte $corte2;
    protected Inscripcion $insc1;
    protected Inscripcion $insc2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $docV = TipoDocumento::create(['nombre' => 'V', 'status' => true]);
        $gen = Genero::create(['genero' => 'Femenino', 'status' => true]);
        $pais = Pais::create(['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => true]);
        $estado = Estado::create(['nombre_estado' => 'Portuguesa', 'pais_id' => $pais->id, 'status' => true]);
        $mun = Municipio::create(['nombre_municipio' => 'Araure', 'estado_id' => $estado->id, 'status' => true]);
        $loc = Localidad::create(['nombre_localidad' => 'Baraure', 'municipio_id' => $mun->id, 'status' => true]);

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => now()->subMonths(2)->toDateString(),
            'cierre_anio_escolar' => now()->addMonths(8)->toDateString(),
            'status' => 'Activo',
        ]);

        ConfiguracionEvaluacion::create([
            'anio_escolar_id' => $anio->id,
            'nota_minima' => 1,
            'nota_maxima' => 20,
            'nota_aprobatoria' => 10,
            'regla_redondeo' => 'half_up',
            'porcentaje_alerta_reprobados' => 30.00,
            'max_lapsos' => 3,
            'momentos_quedada' => 4,
            'max_areas_pendientes' => 2,
        ]);

        foreach ([['A', 'Excelente', 19, 20], ['B', 'Bueno', 16, 18], ['C', 'Aprobado', 12, 15], ['D', 'Regular', 10, 11], ['E', 'Deficiente', 1, 9]] as [$l, $d, $de, $ha]) {
            EscalaLiteral::create(['anio_escolar_id' => $anio->id, 'letra' => $l, 'descripcion' => $d, 'nota_desde' => $de, 'nota_hasta' => $ha]);
        }

        $calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $anio->id,
            'estado' => EstadoCalendario::Confirmado,
            'fecha_confirmacion' => now(),
        ]);

        $pDoc = Persona::create([
            'primer_nombre' => 'Carolina', 'primer_apellido' => 'Ramos', 'numero_documento' => '15111222',
            'fecha_nacimiento' => '1986-01-01', 'tipo_documento_id' => $docV->id, 'genero_id' => $gen->id,
            'localidad_id' => $loc->id, 'email' => 'doc.excel@test.com', 'status' => true,
        ]);
        $docente = Docente::create(['anio_escolar_id' => $anio->id, 'persona_id' => $pDoc->id, 'status' => true]);

        $this->docenteUser = User::factory()->create([
            'persona_id' => $pDoc->id,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Docente',
        ]);
        $this->docenteUser->assignRole('Docente');

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 2, 'grado_id' => $grado->id, 'status' => true]);
        $gs = GradoSeccion::create(['grado_id' => $grado->id, 'seccion_id' => $seccion->id, 'status' => true]);

        $area = AreaFormacion::create(['nombre_area_formacion' => 'Castellano', 'codigo_area' => 1, 'siglas' => 'CA', 'bloques_semanales' => 4, 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $grado->id, 'area_formacion_id' => $area->id, 'escala' => 'numerica', 'status' => true]);

        $this->carga = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
            'activa' => true,
        ]);

        $lapso = Lapso::create([
            'anio_escolar_id' => $anio->id,
            'calendario_academico_id' => $calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => now()->subDays(30)->toDateString(),
            'fecha_fin' => now()->addDays(40)->toDateString(),
            'fecha_limite_carga' => now()->addDays(42),
            'estado' => EstadoLapso::Abierto,
        ]);

        $this->corte1 = Corte::create([
            'lapso_id' => $lapso->id, 'numero' => 1, 'nombre' => 'Corte 1', 'peso_lapso' => 20, 'nota_minima_corte' => 10,
            'fecha_inicio' => now()->subDays(20)->toDateString(), 'fecha_fin' => now()->addDays(10)->toDateString(),
            'fecha_limite_carga' => now()->addDays(12), 'estado' => EstadoCorte::Abierto,
        ]);

        $this->corte2 = Corte::create([
            'lapso_id' => $lapso->id, 'numero' => 2, 'nombre' => 'Corte 2', 'peso_lapso' => 20, 'nota_minima_corte' => 10,
            'fecha_inicio' => now()->subDays(10)->toDateString(), 'fecha_fin' => now()->addDays(20)->toDateString(),
            'fecha_limite_carga' => now()->addDays(22), 'estado' => EstadoCorte::Abierto,
        ]);

        $this->insc1 = $this->crearEst($anio->id, $grado->id, $seccion->id, 'Wilbelis', 'Mujica', '35126547', $docV->id, $gen->id, $loc->id);
        $this->insc2 = $this->crearEst($anio->id, $grado->id, $seccion->id, 'Sharol', 'Tovar', '36047279', $docV->id, $gen->id, $loc->id);

        session(['anio_escolar_id' => $anio->id]);
    }

    public function test_descarga_plantilla_xlsx_e_importa_formato_simple_y_registro_informativo(): void
    {
        // 1. Descargar plantilla Excel (.xlsx) precargada
        $resp = $this->actingAs($this->docenteUser)->get(route('admin.calificaciones.plantilla_excel', [
            'cargaAcademica' => $this->carga->id,
            'corte_id' => $this->corte1->id,
        ]));
        $resp->assertOk();
        $this->assertStringStartsWith('PK', $resp->getContent());

        // 2. Importar plantilla simple (.xlsx) en Corte 1 con Art. 112 e inasistencias
        $xlsxSimple = app(ExcelNativoService::class)->generarXlsx('Corte1', [
            ['N°', 'CEDULA', 'APELLIDOS Y NOMBRES', 'NOTA (1-20)', 'ART. 112', 'INASISTENCIAS', 'OBSERVACION'],
            [1, 'V-35126547', 'MUJICA WILBELIS', 18, '', 1, 'Excelente'],
            [2, '36047279', 'TOVAR SHAROL', 8, 14, 2, 'Recuperó por Art. 112'],
        ]);

        $tmpSimple = tempnam(sys_get_temp_dir(), 'imp1_') . '.xlsx';
        file_put_contents($tmpSimple, $xlsxSimple);
        $fileSimple = new UploadedFile($tmpSimple, 'notas_corte1.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.importar_corte', [$this->carga, $this->corte1]), [
                'archivo_excel' => $fileSimple,
                'clases_impartidas' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $n1 = CorteNota::where('corte_id', $this->corte1->id)->where('inscripcion_id', $this->insc1->id)->firstOrFail();
        $n2 = CorteNota::where('corte_id', $this->corte1->id)->where('inscripcion_id', $this->insc2->id)->firstOrFail();
        $this->assertSame(18, $n1->nota_corte);
        $this->assertSame(1, $n1->inasistencias);
        $this->assertSame(8, $n2->nota_corte);
        $this->assertSame(14, $n2->nota_art_112);

        // 3. Importar formato oficial "Registro Informativo" en Corte 2
        $xlsxOficial = app(ExcelNativoService::class)->generarXlsx('1ero A', [
            ['REGISTRO INFORMATIVO DE LOS PROCESOS DE APRENDIZAJE'],
            ['Año Escolar: 2026 - 2027', '', '', 'CORTE N° 1', '', '', 'CORTE N° 2', '', '', 'CORTE N° 3', '', '', 'CORTE N° 4', '', '', 'CALIF.PREVIA', 'Definitiva', '', '', '', 'Art. 109'],
            ['Area de Formacion:', '', '', 'cuantitativa', 'ART. 112', 'Def.', 'cuantitativa', 'ART. 112', 'Def.', 'cuantitativa', 'ART. 112', 'Def.', 'cuantitativa', 'ART. 112', 'Def.', 'Promedio', 'Cuantitativa', 'Cualitativa', '', '', 'Asistencia', 'Inasistencia'],
            ['Nº', 'CEDULA', 'APELLIDOS Y NOMBRES'],
            [1, 'V-35126547', 'MUJICA CASTILLO WILBELIS', 18, '', 18, 16, '', 16, '', '', '', '', '', '', '', '', '', '', '', '', 0],
            [2, 'V-36047279', 'TOVAR PAGUA SHAROL', 8, 14, 14, 12, '', 12, '', '', '', '', '', '', '', '', '', '', '', '', 1],
        ]);

        $tmpOf = tempnam(sys_get_temp_dir(), 'imp2_') . '.xlsx';
        file_put_contents($tmpOf, $xlsxOficial);
        $fileOf = new UploadedFile($tmpOf, 'registro_informativo.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.importar_corte', [$this->carga, $this->corte2]), [
                'archivo_excel' => $fileOf,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(16, CorteNota::where('corte_id', $this->corte2->id)->where('inscripcion_id', $this->insc1->id)->value('nota_corte'));
        $this->assertSame(12, CorteNota::where('corte_id', $this->corte2->id)->where('inscripcion_id', $this->insc2->id)->value('nota_corte'));
        $this->assertSame(1, CorteNota::where('corte_id', $this->corte2->id)->where('inscripcion_id', $this->insc2->id)->value('inasistencias'));

        @unlink($tmpSimple);
        @unlink($tmpOf);
    }

        public function test_importacion_rechaza_materia_seccion_o_cedula_docente_equivocadas_y_filtra_por_cedula(): void
    {
        // 1. Rechaza Excel de OTRA MATERIA (Matemáticas en vez de Castellano)
        $xlsxOtraMateria = app(ExcelNativoService::class)->generarXlsx('Corte1', [
            ['PLANTILLA DE IMPORTACION DE NOTAS'],
            ['Area de Formacion:', 'Matemáticas', 'Seccion:', '1er Año A'],
            ['Periodo:', 'Lapso 1 - Corte 1', 'Docente:', 'Carolina Ramos', 'Cedula Docente:', '15111222'],
            [],
            ['N°', 'CEDULA', 'APELLIDOS Y NOMBRES', 'NOTA (1-20)'],
            [1, '35126547', 'Mujica Wilbelis', 18],
        ]);
        $tmpMat = tempnam(sys_get_temp_dir(), 'mat_') . '.xlsx';
        file_put_contents($tmpMat, $xlsxOtraMateria);
        $fileMat = new UploadedFile($tmpMat, 'otra_materia.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.importar_corte', [$this->carga, $this->corte1]), [
                'archivo_excel' => $fileMat,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 2. Rechaza Excel de OTRA CÉDULA DE DOCENTE
        $xlsxOtroDoc = app(ExcelNativoService::class)->generarXlsx('Corte1', [
            ['PLANTILLA DE IMPORTACION DE NOTAS'],
            ['Area de Formacion:', 'Castellano', 'Seccion:', '1er Año A'],
            ['Periodo:', 'Lapso 1 - Corte 1', 'Docente:', 'Otro Docente', 'Cedula Docente:', '99888777'],
            [],
            ['N°', 'CEDULA', 'APELLIDOS Y NOMBRES', 'NOTA (1-20)'],
            [1, '35126547', 'Mujica Wilbelis', 18],
        ]);
        $tmpDoc = tempnam(sys_get_temp_dir(), 'doc_') . '.xlsx';
        file_put_contents($tmpDoc, $xlsxOtroDoc);
        $fileDoc = new UploadedFile($tmpDoc, 'otro_docente.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.importar_corte', [$this->carga, $this->corte1]), [
                'archivo_excel' => $fileDoc,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 3. No se guardó ninguna nota de los archivos rechazados
        $this->assertSame(0, CorteNota::where('corte_id', $this->corte1->id)->count());

        // 4. Filtro en cascada por cédula docente y sección carga OK
        $this->actingAs($this->docenteUser)
            ->get(route('admin.calificaciones.index', ['cedula_docente' => '15111222']))
            ->assertOk()
            ->assertSee('Castellano')
            ->assertSee('15111222');

        @unlink($tmpMat);
        @unlink($tmpDoc);
    }

    private function crearEst(int $anioId, int $gradoId, int $secId, string $nom, string $ape, string $ced, int $docId, int $genId, int $locId): Inscripcion
    {
        $p = Persona::create([
            'primer_nombre' => $nom, 'primer_apellido' => $ape, 'numero_documento' => $ced,
            'fecha_nacimiento' => '2012-05-01', 'tipo_documento_id' => $docId, 'genero_id' => $genId,
            'localidad_id' => $locId, 'email' => strtolower($ced) . '@imp.test', 'status' => true,
        ]);
        $a = Alumno::create(['persona_id' => $p->id, 'talla_zapato' => '37', 'peso' => 44, 'estatura' => 1.54, 'status' => 'Activo']);

        return Inscripcion::create([
            'anio_escolar_id' => $anioId, 'alumno_id' => $a->id, 'grado_id' => $gradoId,
            'seccion_id' => $secId, 'tipo_inscripcion' => 'nuevo_ingreso', 'status' => 'Activo',
        ]);
    }
}
