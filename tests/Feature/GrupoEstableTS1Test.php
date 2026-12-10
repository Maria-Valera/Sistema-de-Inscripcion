<?php

namespace Tests\Feature;

use App\Enums\TipoAsignacionNota;
use App\Models\AnioEscolar;
use App\Models\AsignacionNotaMiembro;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\Docente;
use App\Models\Grado;
use App\Models\GrupoEstable;
use App\Models\Inscripcion;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class GrupoEstableTS1Test extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private AnioEscolar $anioEscolar;
    private CalendarioAcademico $calendario;
    private Inscripcion $inscripcion;
    private CargaAcademica $cargaAjedrez;
    private CargaAcademica $cargaFutbol;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\TipoDocumentoSeeder::class,
            \Database\Seeders\GeneroSeeder::class,
        ]);

        Permission::firstOrCreate(['name' => 'inscripciones.gestionar', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('inscripciones.gestionar');

        $this->anioEscolar = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-01',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        $this->calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'estado' => 'confirmado',
            'fecha_confirmacion' => now(),
        ]);

        $grado = Grado::create([
            'numero_grado' => '1',
            'nombre' => '1er Año',
            'capacidad_max' => 100,
            'max_seccion' => 30,
            'min_seccion' => 1,
            'status' => true,
        ]);

        $seccion = Seccion::create([
            'nombre' => 'A',
            'cantidad_actual' => 0,
            'grado_id' => $grado->id,
            'status' => true,
            'estado' => 'abierta',
        ]);

        $tipoDocId = DB::table('tipo_documentos')->value('id');
        $generoId = DB::table('generos')->value('id');

        $personaAlumnoId = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Lucía',
            'primer_apellido' => 'Méndez',
            'numero_documento' => '30000001',
            'fecha_nacimiento' => '2012-03-15',
            'email' => 'lucia.mendez@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $alumnoId = DB::table('alumnos')->insertGetId([
            'talla_zapato' => '37',
            'peso' => 44,
            'estatura' => 152,
            'persona_id' => $personaAlumnoId,
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->inscripcion = Inscripcion::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'alumno_id' => $alumnoId,
            'grado_id' => $grado->id,
            'seccion_id' => $seccion->id,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => 'Activo',
        ]);

        $personaDocenteId = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Roberto',
            'primer_apellido' => 'Díaz',
            'numero_documento' => '14000001',
            'fecha_nacimiento' => '1980-08-20',
            'email' => 'roberto.diaz@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $docente = Docente::create([
            'persona_id' => $personaDocenteId,
            'codigo' => 'DOC-GE-1',
            'horas_academicas' => 36,
            'status' => true,
        ]);

        $ajedrez = GrupoEstable::create([
            'codigo' => 'AP-02',
            'nombre_grupo_estable' => 'Ajedrez',
            'status' => true,
        ]);

        $futbol = GrupoEstable::create([
            'codigo' => 'AP-05',
            'nombre_grupo_estable' => 'Futbol',
            'status' => true,
        ]);

        $this->cargaAjedrez = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $docente->id,
            'tipo' => TipoAsignacionNota::GrupoEstable,
            'grupo_estable_id' => $ajedrez->id,
            'activa' => true,
        ]);

        $this->cargaFutbol = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $docente->id,
            'tipo' => TipoAsignacionNota::GrupoEstable,
            'grupo_estable_id' => $futbol->id,
            'activa' => true,
        ]);
    }

    public function test_estudiante_sin_grupo_puede_inscribirse_exitosamente(): void
    {
        $responseGet = $this->actingAs($this->user)
            ->get(route('admin.inscripciones.grupo-estable.create', $this->inscripcion->id));

        $responseGet->assertStatus(200);
        $responseGet->assertSee('Ajedrez');

        $responsePost = $this->actingAs($this->user)
            ->post(route('admin.inscripciones.grupo-estable.store', $this->inscripcion->id), [
                'carga_academica_id' => $this->cargaAjedrez->id,
            ]);

        $responsePost->assertRedirect(route('admin.transacciones.inscripcion.index'));
        $responsePost->assertSessionHas('success');

        $this->assertDatabaseHas('asignacion_nota_miembros', [
            'calendario_academico_id' => $this->calendario->id,
            'carga_academica_id' => $this->cargaAjedrez->id,
            'inscripcion_id' => $this->inscripcion->id,
        ]);
    }

    public function test_estudiante_con_grupo_no_puede_inscribirse_en_otro_y_devuelve_error_amigable(): void
    {
        AsignacionNotaMiembro::create([
            'calendario_academico_id' => $this->calendario->id,
            'carga_academica_id' => $this->cargaAjedrez->id,
            'inscripcion_id' => $this->inscripcion->id,
        ]);

        // Intentar acceder a la vista de inscripción nuevamente
        $responseGet = $this->actingAs($this->user)
            ->get(route('admin.inscripciones.grupo-estable.create', $this->inscripcion->id));

        $responseGet->assertRedirect(route('admin.transacciones.inscripcion.index'));
        $responseGet->assertSessionHas('error', 'El estudiante ya está inscrito en un Grupo Estable');

        // Intentar enviar POST directo para otro grupo
        $responsePost = $this->actingAs($this->user)
            ->post(route('admin.inscripciones.grupo-estable.store', $this->inscripcion->id), [
                'carga_academica_id' => $this->cargaFutbol->id,
            ]);

        $responsePost->assertRedirect(route('admin.transacciones.inscripcion.index'));
        $responsePost->assertSessionHas('error', 'No se pudo inscribir. El estudiante ya tiene un grupo asignado este año.');

        // Solo debe existir la inscripción original en Ajedrez
        $this->assertEquals(1, AsignacionNotaMiembro::where('inscripcion_id', $this->inscripcion->id)->count());
        $this->assertDatabaseMissing('asignacion_nota_miembros', [
            'carga_academica_id' => $this->cargaFutbol->id,
            'inscripcion_id' => $this->inscripcion->id,
        ]);
    }
}
