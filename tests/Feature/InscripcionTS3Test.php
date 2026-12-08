<?php

namespace Tests\Feature;

use App\DTOs\InscripcionData;
use App\Models\AnioEscolar;
use App\Models\Grado;
use App\Models\Inscripcion;
use App\Models\Seccion;
use App\Models\User;
use App\Services\InscripcionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class InscripcionTS3Test extends TestCase
{
    use RefreshDatabase;

    private AnioEscolar $anioEscolar;
    private Grado $grado;
    private Seccion $seccion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\TipoDocumentoSeeder::class,
            \Database\Seeders\GeneroSeeder::class,
        ]);

        $this->anioEscolar = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-01',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        $this->grado = Grado::create([
            'numero_grado' => '1',
            'nombre' => '1er Año',
            'capacidad_max' => 100,
            'max_seccion' => 30,
            'min_seccion' => 1,
            'status' => true,
        ]);

        $this->seccion = Seccion::create([
            'nombre' => 'A',
            'cantidad_actual' => 0,
            'grado_id' => $this->grado->id,
            'status' => true,
            'estado' => 'abierta',
        ]);
    }

    private function crearAlumno(string $primerApellido, string $segundoApellido, string $primerNombre, ?string $documento = null): int
    {
        $doc = $documento ?? (string) random_int(10000000, 99999999);
        $tipoDocId = DB::table('tipo_documentos')->value('id');
        $generoId = DB::table('generos')->value('id');

        $personaId = DB::table('personas')->insertGetId([
            'primer_nombre' => $primerNombre,
            'primer_apellido' => $primerApellido,
            'segundo_apellido' => $segundoApellido,
            'numero_documento' => $doc,
            'fecha_nacimiento' => '2012-05-10',
            'direccion' => 'Dirección de prueba',
            'email' => "est_{$doc}@example.com",
            'status' => true,
            'genero_id' => $generoId,
            'prefijo_id' => null,
            'telefono' => '04141234567',
            'tipo_documento_id' => $tipoDocId,
            'localidad_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('alumnos')->insertGetId([
            'talla_camisa_id' => null,
            'talla_pantalon_id' => null,
            'talla_zapato' => '38',
            'peso' => 45,
            'estatura' => 155,
            'orden_nacimiento_id' => null,
            'lateralidad_id' => null,
            'persona_id' => $personaId,
            'etnia_indigena_id' => null,
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function crearInscripcion(string $primerApellido, string $segundoApellido, string $primerNombre, ?int $numeroLista = null, ?string $documento = null, ?Seccion $seccion = null): Inscripcion
    {
        $alumnoId = $this->crearAlumno($primerApellido, $segundoApellido, $primerNombre, $documento);
        $targetSeccion = $seccion ?? $this->seccion;

        return Inscripcion::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'alumno_id' => $alumnoId,
            'grado_id' => $targetSeccion->grado_id,
            'seccion_id' => $targetSeccion->id,
            'numero_lista' => $numeroLista,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => 'Activo',
        ]);
    }

    public function test_unique_constraint_rechaza_duplicados_de_seccion_y_numero_lista(): void
    {
        $this->crearInscripcion('Pérez', 'Gómez', 'Carlos', 1, '20000001');

        $this->expectException(QueryException::class);

        $this->crearInscripcion('Rodríguez', 'López', 'María', 1, '20000002');
    }

    public function test_retirar_actualiza_estado_y_scope_activos_excluye_retirado_sin_renumerar(): void
    {
        $ins1 = $this->crearInscripcion('Alvarado', 'Ruiz', 'Ana', 1, '20000011');
        $ins2 = $this->crearInscripcion('Briceño', 'Díaz', 'Luis', 2, '20000012');
        $ins3 = $this->crearInscripcion('Castillo', 'Mora', 'Sofía', 3, '20000013');

        $fechaRetiro = now()->toDateString();
        $ins2->retirar('Cambio de residencia', $fechaRetiro);

        $ins2->refresh();
        $this->assertEquals('Retirado', $ins2->status);
        $this->assertEquals($fechaRetiro, $ins2->fecha_retiro->toDateString());
        $this->assertEquals('Cambio de residencia', $ins2->motivo_retiro);
        $this->assertEquals(2, $ins2->numero_lista);
        $this->assertFalse((bool) $ins2->alumno->fresh()->status);

        $this->assertEquals(1, $ins1->fresh()->numero_lista);
        $this->assertEquals(3, $ins3->fresh()->numero_lista);

        $activosIds = Inscripcion::activos()
            ->where('seccion_id', $this->seccion->id)
            ->orderBy('numero_lista')
            ->pluck('id')
            ->all();

        $this->assertEquals([$ins1->id, $ins3->id], $activosIds);
    }

    public function test_retiro_exige_fecha_y_motivo_validos(): void
    {
        Permission::firstOrCreate(['name' => 'inscripciones_listas.gestionar', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->givePermissionTo('inscripciones_listas.gestionar');

        $inscripcion = $this->crearInscripcion('Gómez', 'Sánchez', 'Pedro', 1, '20000021');

        $responseEmpty = $this->actingAs($user)
            ->post(route('admin.inscripciones.retirar', $inscripcion->id), []);

        $responseEmpty->assertSessionHasErrors(['fecha_retiro', 'motivo_retiro']);

        $fechaInvalida = now()->subDays(5)->toDateString();
        $responseFechaAnterior = $this->actingAs($user)
            ->post(route('admin.inscripciones.retirar', $inscripcion->id), [
                'fecha_retiro' => $fechaInvalida,
                'motivo_retiro' => 'Traslado',
            ]);

        $responseFechaAnterior->assertSessionHasErrors(['fecha_retiro']);
        $this->assertNull($inscripcion->fresh()->fecha_retiro);

        $fechaValida = now()->toDateString();
        $responseOk = $this->actingAs($user)
            ->post(route('admin.inscripciones.retirar', $inscripcion->id), [
                'fecha_retiro' => $fechaValida,
                'motivo_retiro' => 'Traslado a otro plantel',
            ]);

        $responseOk->assertSessionHasNoErrors();
        $this->assertEquals('Retirado', $inscripcion->fresh()->status);
    }

    public function test_cierre_automatico_por_capacidad_cierra_seccion_y_consolida_numeros_de_lista(): void
    {
        $gradoLimitado = Grado::create([
            'numero_grado' => '2',
            'nombre' => '2do Año',
            'capacidad_max' => 100,
            'max_seccion' => 3,
            'min_seccion' => 1,
            'status' => true,
        ]);

        $seccionLimitada = Seccion::create([
            'nombre' => 'B',
            'cantidad_actual' => 0,
            'grado_id' => $gradoLimitado->id,
            'status' => true,
            'estado' => 'abierta',
        ]);

        $insZ = $this->crearInscripcion('Zapata', 'Méndez', 'Andrés', null, '20000031', $seccionLimitada);
        $insA = $this->crearInscripcion('Acosta', 'Bello', 'Valeria', null, '20000032', $seccionLimitada);

        // Con 2 de 3 cupos, la sección sigue abierta y sin consolidar números de lista
        $this->assertEquals('abierta', $seccionLimitada->fresh()->estado);
        $this->assertNull($insZ->fresh()->numero_lista);
        $this->assertNull($insA->fresh()->numero_lista);

        // Al inscribir el 3er estudiante (último cupo), se cierra automáticamente y consolida
        $insM = $this->crearInscripcion('Mendoza', 'Pérez', 'Diego', null, '20000033', $seccionLimitada);

        $seccionLimitada->refresh();
        $this->assertEquals('cerrada', $seccionLimitada->estado);
        $this->assertNotNull($seccionLimitada->cerrada_at);

        // Orden esperado: Acosta (1), Mendoza (2), Zapata (3)
        $this->assertEquals(1, $insA->fresh()->numero_lista);
        $this->assertEquals(2, $insM->fresh()->numero_lista);
        $this->assertEquals(3, $insZ->fresh()->numero_lista);
    }

    public function test_cierre_manual_via_endpoint_cierra_seccion_y_consolida_lista(): void
    {
        Permission::firstOrCreate(['name' => 'inscripciones_listas.gestionar', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->givePermissionTo('inscripciones_listas.gestionar');

        $insZ = $this->crearInscripcion('Zamora', 'Gil', 'Lucas', null, '20000041');
        $insB = $this->crearInscripcion('Blanco', 'Vera', 'Elena', null, '20000042');
        $insRetirado = $this->crearInscripcion('Alvarez', 'Paz', 'Mateo', null, '20000043');
        $insRetirado->retirar('Retiro previo al cierre', now()->toDateString());

        $response = $this->actingAs($user)
            ->post(route('admin.inscripciones.cerrar-seccion', $this->seccion->id));

        $response->assertSessionHasNoErrors();
        $this->seccion->refresh();

        $this->assertEquals('cerrada', $this->seccion->estado);
        $this->assertNotNull($this->seccion->cerrada_at);

        // Solo activos (fecha_retiro IS NULL) reciben numero_lista
        $this->assertEquals(1, $insB->fresh()->numero_lista);
        $this->assertEquals(2, $insZ->fresh()->numero_lista);
        $this->assertNull($insRetirado->fresh()->numero_lista);
    }

    public function test_inscripcion_en_seccion_cerrada_lanza_error_de_validacion(): void
    {
        $this->seccion->cerrarSeccion();
        $this->assertEquals('cerrada', $this->seccion->fresh()->estado);

        $alumnoId = $this->crearAlumno('Torres', 'León', 'Camila', '20000051');

        $data = new InscripcionData([
            'alumno_id' => $alumnoId,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'grado_id' => $this->grado->id,
            'seccion_id' => $this->seccion->id,
            'documentos' => [],
            'acepta_normas_contrato' => true,
            'observaciones' => 'Prueba sección cerrada',
        ]);

        $this->expectException(ValidationException::class);

        app(InscripcionService::class)->registrar($data);
    }

    public function test_retiro_despues_del_cierre_mantiene_hueco_sin_renumerar_a_los_demas(): void
    {
        $ins1 = $this->crearInscripcion('Acosta', 'Soto', 'Sofía', null, '20000061');
        $ins2 = $this->crearInscripcion('Borges', 'Ríos', 'Daniel', null, '20000062');
        $ins3 = $this->crearInscripcion('Castro', 'Núñez', 'Paula', null, '20000063');

        $this->seccion->cerrarSeccion();

        $this->assertEquals(1, $ins1->fresh()->numero_lista);
        $this->assertEquals(2, $ins2->fresh()->numero_lista);
        $this->assertEquals(3, $ins3->fresh()->numero_lista);

        // Retiro después del cierre: el #2 deja el hueco, #1 y #3 conservan su número
        $ins2->retirar('Cambio de domicilio', now()->toDateString());

        $activos = Inscripcion::activos()
            ->where('seccion_id', $this->seccion->id)
            ->orderBy('numero_lista')
            ->pluck('numero_lista', 'id')
            ->all();

        $this->assertEquals([
            $ins1->id => 1,
            $ins3->id => 3,
        ], $activos);
    }
}
