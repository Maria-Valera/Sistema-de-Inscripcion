<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AutoridadFirmante;
use App\Models\Estado;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\Inscripcion;
use App\Models\Institucion;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\Pensum;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\Notas\ReporteInstitucionalService;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportesInstitucionalesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected AnioEscolar $anio;
    protected Inscripcion $inscVenFem;
    protected Inscripcion $inscExtMas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $docV = TipoDocumento::create(['nombre' => 'V', 'status' => true]);
        $docE = TipoDocumento::create(['nombre' => 'E', 'status' => true]);
        $genFem = Genero::create(['genero' => 'Femenino', 'status' => true]);
        $genMas = Genero::create(['genero' => 'Masculino', 'status' => true]);
        $pais = Pais::create(['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => true]);
        $estado = Estado::create(['nombre_estado' => 'Portuguesa', 'pais_id' => $pais->id, 'status' => true]);
        $municipio = Municipio::create(['nombre_municipio' => 'Araure', 'estado_id' => $estado->id, 'status' => true]);
        $localidad = Localidad::create(['nombre_localidad' => 'Baraure', 'municipio_id' => $municipio->id, 'status' => true]);

        $this->anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-01',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        $directorPersona = Persona::create([
            'primer_nombre' => 'Merlyns',
            'primer_apellido' => 'Araujo',
            'numero_documento' => '12860633',
            'fecha_nacimiento' => '1975-06-15',
            'tipo_documento_id' => $docV->id,
            'genero_id' => $genMas->id,
            'localidad_id' => $localidad->id,
            'email' => 'director@liceo.test',
            'status' => true,
        ]);

        Institucion::create([
            'codigo_plantel' => 'OD00391802',
            'nombre' => 'Liceo General "Juan Guillermo Iribarren"',
            'direccion' => 'Urb. Baraure IV Calle 02',
            'telefono' => '0412-5220547',
            'localidad_id' => $localidad->id,
            'director_persona_id' => $directorPersona->id,
            'activo' => true,
        ]);

        AutoridadFirmante::create([
            'anio_escolar_id' => $this->anio->id,
            'cargo' => 'director',
            'persona_id' => $directorPersona->id,
            'encargado' => false,
            'desde' => '2026-09-01',
        ]);

        $this->admin = User::factory()->create([
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Admin',
        ]);
        $this->admin->assignRole('Admin');

        $pensum = Pensum::create(['codigo' => '31059', 'nombre' => 'Media General', 'anio_inicio' => 2017, 'status' => true]);
        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 2, 'grado_id' => $grado->id, 'pensum_id' => $pensum->id, 'status' => true]);

        // Venezolana Femenina de 12 años
        $this->inscVenFem = $this->crearInscripcion('Maria', 'Valera', '34009001', now()->subYears(12)->subMonths(2)->toDateString(), $grado->id, $seccion->id, $docV->id, $genFem->id, $localidad->id);
        // Extranjero Masculino de 13 años
        $this->inscExtMas = $this->crearInscripcion('Luis', 'Gomez', '84009002', now()->subYears(13)->subMonths(2)->toDateString(), $grado->id, $seccion->id, $docE->id, $genMas->id, $localidad->id);

        session(['anio_escolar_id' => $this->anio->id]);
    }

    public function test_constancia_de_estudios_pdf_usa_director_y_datos_del_estudiante(): void
    {
        $datos = app(ReporteInstitucionalService::class)->datosConstanciaEstudio($this->inscVenFem);

        $this->assertSame('Araujo, Merlyns', $datos['director_nombre']);
        $this->assertSame('12.860.633', $datos['director_cedula']);
        $this->assertSame('VALERA, MARIA', $datos['estudiante_nombre']);
        $this->assertSame('2026-2027', $datos['periodo_escolar']);

        $resp = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.constancia_estudio', $this->inscVenFem));
        $resp->assertOk();
        $this->assertStringStartsWith('%PDF-', $resp->getContent());
    }

    public function test_estadistica_demografica_cruza_nacionalidad_sexo_edad_y_genera_pdf(): void
    {
        $datos = app(ReporteInstitucionalService::class)->datosEstadisticaDemografica($this->anio);

        $this->assertCount(1, $datos['filas']);
        $fila = $datos['filas'][0];
        $this->assertSame('31059', $fila['cod_plan']);
        $this->assertSame(1, $fila['num_secciones']);
        $this->assertSame(2, $fila['total']);
        $this->assertSame(1, $fila['ven_fem']);
        $this->assertSame(1, $fila['ext_mas']);
        $this->assertSame(1, $fila['edades']['f_12']);
        $this->assertSame(1, $fila['edades']['m_13']);

        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.demografica'))
            ->assertOk()
            ->assertSee('Estadística Demográfica por Edad, Sexo y Nacionalidad')
            ->assertSee('31059');

        $respPdf = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.demografica_pdf'));
        $respPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $respPdf->getContent());
    }

    private function crearInscripcion(string $nom, string $ape, string $ced, string $fnac, int $gradoId, int $secId, int $docId, int $genId, int $locId): Inscripcion
    {
        $p = Persona::create([
            'primer_nombre' => $nom,
            'primer_apellido' => $ape,
            'numero_documento' => $ced,
            'fecha_nacimiento' => $fnac,
            'tipo_documento_id' => $docId,
            'genero_id' => $genId,
            'localidad_id' => $locId,
            'email' => strtolower($ced) . '@demo.test',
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
