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
            'fecha_apertura_oferta_grupos' => now()->subDays(2)->toDateString(),
            'fecha_cierre_oferta_grupos' => now()->addDays(5)->toDateString(),
            'fecha_apertura_inscripcion_grupos' => now()->subDays(2)->toDateString(),
            'fecha_cierre_inscripcion_grupos' => now()->addDays(5)->toDateString(),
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

    public function test_docente_solo_puede_ofertar_un_grupo_estable_al_anio_sin_docente_area_grado(): void
    {
        Permission::firstOrCreate(['name' => 'mis_grupos.ver', 'guard_name' => 'web']);

        $tipoDocId = DB::table('tipo_documentos')->value('id');
        $generoId = DB::table('generos')->value('id');

        $personaDocente2Id = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Ana',
            'primer_apellido' => 'Rivas',
            'numero_documento' => '14000099',
            'fecha_nacimiento' => '1988-05-10',
            'email' => 'ana.rivas@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $docente2 = Docente::create([
            'persona_id' => $personaDocente2Id,
            'codigo' => 'DOC-GE-2',
            'horas_academicas' => 36,
            'status' => true,
        ]);

        $userDocente = User::factory()->create([
            'persona_id' => $personaDocente2Id,
        ]);
        $userDocente->givePermissionTo('mis_grupos.ver');

        $teatro = GrupoEstable::create([
            'codigo' => 'AP-10',
            'nombre_grupo_estable' => 'Teatro',
            'status' => true,
        ]);

        $salsa = GrupoEstable::create([
            'codigo' => 'AP-11',
            'nombre_grupo_estable' => 'Salsa',
            'status' => true,
        ]);

        // 1. Antes de ofertar, puede ver el botón en index
        $this->actingAs($userDocente)
            ->get(route('admin.mis-grupos.index'))
            ->assertStatus(200)
            ->assertSee('Mi Grupo Estable')
            ->assertSee('Ofertar Nuevo Grupo Estable');

        // 2. Oferta su primer grupo estable (Teatro) creando el grupo directo sin usar DocenteAreaGrado
        $responseStore = $this->actingAs($userDocente)
            ->post(route('admin.mis-grupos.store'), [
                'codigo' => 'AP-10',
                'nombre_grupo_estable' => 'Teatro',
            ]);

        $responseStore->assertRedirect(route('admin.mis-grupos.index'));
        $responseStore->assertSessionHas('success', 'Grupo Estable ofertado exitosamente. Los estudiantes ya pueden inscribirse.');

        $teatroCreado = GrupoEstable::where('nombre_grupo_estable', 'Teatro')->firstOrFail();

        $this->assertDatabaseHas('cargas_academicas', [
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $docente2->id,
            'tipo' => TipoAsignacionNota::GrupoEstable->value,
            'grupo_estable_id' => $teatroCreado->id,
            'docente_area_grado_id' => null,
            'activa' => true,
        ]);

        // 3. Ya con un grupo ofertado, el botón desaparece en index
        $this->actingAs($userDocente)
            ->get(route('admin.mis-grupos.index'))
            ->assertStatus(200)
            ->assertDontSee('Ofertar Nuevo Grupo Estable');

        // 4. Intentar entrar a create o enviar POST para un segundo grupo es rechazado
        $this->actingAs($userDocente)
            ->get(route('admin.mis-grupos.create'))
            ->assertRedirect(route('admin.mis-grupos.index'))
            ->assertSessionHas('error', 'Ya tienes un grupo estable ofertado este año. No puedes crear otro.');

        $this->actingAs($userDocente)
            ->post(route('admin.mis-grupos.store'), [
                'nombre_grupo_estable' => 'Salsa',
            ])
            ->assertRedirect(route('admin.mis-grupos.index'))
            ->assertSessionHas('error', 'Ya tienes un grupo estable ofertado este año. No puedes crear otro.');

        $this->assertEquals(
            1,
            CargaAcademica::where('docente_id', $docente2->id)
                ->where('tipo', TipoAsignacionNota::GrupoEstable)
                ->count()
        );

        // 5. Puede modificar el nombre/código de su grupo estable, pero no al nombre de uno ya ofertado por otro docente (Ajedrez)
        $cargaDocente2 = CargaAcademica::where('docente_id', $docente2->id)
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->firstOrFail();

        $this->actingAs($userDocente)
            ->get(route('admin.mis-grupos.edit', $cargaDocente2->id))
            ->assertStatus(200)
            ->assertSee('Modificar Mi Grupo Estable');

        $this->actingAs($userDocente)
            ->put(route('admin.mis-grupos.update', $cargaDocente2->id), [
                'nombre_grupo_estable' => 'Ajedrez',
            ])
            ->assertSessionHas('error');

        $this->actingAs($userDocente)
            ->put(route('admin.mis-grupos.update', $cargaDocente2->id), [
                'codigo' => 'AP-12',
                'nombre_grupo_estable' => 'Robótica',
            ])
            ->assertRedirect(route('admin.mis-grupos.index'))
            ->assertSessionHas('success', 'Grupo Estable actualizado exitosamente.');

        $this->assertEquals('Robótica', $cargaDocente2->fresh()->grupoEstable->nombre_grupo_estable);
        $this->assertEquals('AP-12', $cargaDocente2->fresh()->grupoEstable->codigo);
    }

    public function test_representante_puede_inscribir_a_su_representado_en_grupo_estable_y_no_duplicar(): void
    {
        $rolRep = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Representante', 'guard_name' => 'web']);

        $tipoDocId = DB::table('tipo_documentos')->value('id');
        $generoId = DB::table('generos')->value('id');

        $personaRepId = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Carlos',
            'primer_apellido' => 'Méndez',
            'numero_documento' => '15000001',
            'fecha_nacimiento' => '1982-05-10',
            'email' => 'carlos.mendez@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seed([
            \Database\Seeders\PaisSeeder::class,
            \Database\Seeders\EstadoSeeder::class,
            \Database\Seeders\MunicipioSeeder::class,
            \Database\Seeders\LocalidadSeeder::class,
            \Database\Seeders\OcupacionSeeder::class,
        ]);

        $paisId = DB::table('pais')->value('id');
        $estadoId = DB::table('estados')->value('id');
        $municipioId = DB::table('municipios')->where('estado_id', $estadoId)->value('id') ?? DB::table('municipios')->value('id');
        $parroquiaId = DB::table('localidads')->where('municipio_id', $municipioId)->value('id') ?? DB::table('localidads')->value('id');
        $ocupacionId = DB::table('ocupacions')->value('id');

        $representanteId = DB::table('representantes')->insertGetId([
            'persona_id' => $personaRepId,
            'pais_id' => $paisId,
            'estado_id' => $estadoId,
            'municipio_id' => $municipioId,
            'parroquia_id' => $parroquiaId,
            'ocupacion_representante' => $ocupacionId,
            'convivenciaestudiante_representante' => 'Sí',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userRep = User::factory()->create([
            'persona_id' => $personaRepId,
            'rol_principal' => 'Representante',
            'email_verified_at' => now(),
        ]);
        $userRep->assignRole($rolRep);

        // Asociar la inscripción del setUp a este representante como padre
        $this->inscripcion->update(['padre_id' => $representanteId]);

        // Crear otro estudiante que NO pertenece a este representante
        $personaAjenaId = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Pedro',
            'primer_apellido' => 'Ajeno',
            'numero_documento' => '30000099',
            'fecha_nacimiento' => '2012-08-20',
            'email' => 'pedro.ajeno@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $alumnoAjenoId = DB::table('alumnos')->insertGetId([
            'talla_zapato' => '38',
            'peso' => 45,
            'estatura' => 155,
            'persona_id' => $personaAjenaId,
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $inscripcionAjena = Inscripcion::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'alumno_id' => $alumnoAjenoId,
            'grado_id' => $this->inscripcion->grado_id,
            'seccion_id' => $this->inscripcion->seccion_id,
            'tipo_inscripcion' => 'prosecucion',
            'fecha_inscripcion' => '2026-09-15',
            'status' => 'Activo',
        ]);

        // 1. Dashboard muestra tarjeta de Grupos Estables
        $this->actingAs($userRep)
            ->get(route('portal-representante.index'))
            ->assertStatus(200)
            ->assertSee('Grupos Estables')
            ->assertSee(route('portal-representante.grupos-estables.index'));

        // 2. Index muestra al representado pero no al ajeno
        $this->actingAs($userRep)
            ->get(route('portal-representante.grupos-estables.index'))
            ->assertStatus(200)
            ->assertSee('Méndez')
            ->assertSee('Inscribir Grupo')
            ->assertDontSee('Ajeno');

        // 3. No puede acceder al create ni store de un estudiante ajeno
        $this->actingAs($userRep)
            ->get(route('portal-representante.grupos-estables.create', $inscripcionAjena->id))
            ->assertStatus(403);

        $this->actingAs($userRep)
            ->post(route('portal-representante.grupos-estables.store', $inscripcionAjena->id), [
                'carga_academica_id' => $this->cargaAjedrez->id,
            ])
            ->assertStatus(403);

        // 4. Puede ver la oferta e inscribir a su representado
        $this->actingAs($userRep)
            ->get(route('portal-representante.grupos-estables.create', $this->inscripcion->id))
            ->assertStatus(200)
            ->assertSee('Ajedrez')
            ->assertSee($this->cargaFutbol->grupoEstable->nombre_grupo_estable);

        $this->actingAs($userRep)
            ->post(route('portal-representante.grupos-estables.store', $this->inscripcion->id), [
                'carga_academica_id' => $this->cargaAjedrez->id,
            ])
            ->assertRedirect(route('portal-representante.grupos-estables.index'))
            ->assertSessionHas('success', 'Estudiante inscrito exitosamente en el Grupo Estable.');

        $this->assertDatabaseHas('asignacion_nota_miembros', [
            'inscripcion_id' => $this->inscripcion->id,
            'carga_academica_id' => $this->cargaAjedrez->id,
            'calendario_academico_id' => $this->calendario->id,
        ]);

        // 5. Intentar inscribirlo en un segundo grupo devuelve error amigable
        $this->actingAs($userRep)
            ->post(route('portal-representante.grupos-estables.store', $this->inscripcion->id), [
                'carga_academica_id' => $this->cargaFutbol->id,
            ])
            ->assertRedirect(route('portal-representante.grupos-estables.index'))
            ->assertSessionHas('error', 'No se pudo inscribir. El estudiante ya tiene un grupo asignado este año.');
    }

    public function test_ventanas_calendario_bloquean_oferta_docente_e_inscripcion_representante_fuera_de_fecha(): void
    {
        $rolDocente = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Docente', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'mis_grupos.ver', 'guard_name' => 'web']);
        $rolDocente->givePermissionTo('mis_grupos.ver');

        $rolRep = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Representante', 'guard_name' => 'web']);

        $tipoDocId = DB::table('tipo_documentos')->value('id');
        $generoId = DB::table('generos')->value('id');

        $personaDocId = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Mario',
            'primer_apellido' => 'Rojas',
            'numero_documento' => '21000099',
            'fecha_nacimiento' => '1986-04-01',
            'email' => 'mario.rojas@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Docente::create([
            'codigo' => 'DOC-VENTANA',
            'persona_id' => $personaDocId,
            'status' => true,
        ]);
        $userDocente = User::factory()->create([
            'persona_id' => $personaDocId,
            'rol_principal' => 'Docente',
            'email_verified_at' => now(),
        ]);
        $userDocente->assignRole($rolDocente);

        $this->seed([
            \Database\Seeders\PaisSeeder::class,
            \Database\Seeders\EstadoSeeder::class,
            \Database\Seeders\MunicipioSeeder::class,
            \Database\Seeders\LocalidadSeeder::class,
            \Database\Seeders\OcupacionSeeder::class,
        ]);
        $personaRepId = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Elena',
            'primer_apellido' => 'Méndez',
            'numero_documento' => '16000099',
            'fecha_nacimiento' => '1983-02-12',
            'email' => 'elena.mendez@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $estadoId = DB::table('estados')->value('id');
        $municipioId = DB::table('municipios')->where('estado_id', $estadoId)->value('id') ?? DB::table('municipios')->value('id');
        $repId = DB::table('representantes')->insertGetId([
            'persona_id' => $personaRepId,
            'pais_id' => DB::table('pais')->value('id'),
            'estado_id' => $estadoId,
            'municipio_id' => $municipioId,
            'parroquia_id' => DB::table('localidads')->where('municipio_id', $municipioId)->value('id') ?? DB::table('localidads')->value('id'),
            'ocupacion_representante' => DB::table('ocupacions')->value('id'),
            'convivenciaestudiante_representante' => 'Sí',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $userRep = User::factory()->create([
            'persona_id' => $personaRepId,
            'rol_principal' => 'Representante',
            'email_verified_at' => now(),
        ]);
        $userRep->assignRole($rolRep);
        $this->inscripcion->update(['madre_id' => $repId]);

        // 1. Fechas sin configurar
        $this->calendario->update([
            'fecha_apertura_oferta_grupos' => null,
            'fecha_cierre_oferta_grupos' => null,
            'fecha_apertura_inscripcion_grupos' => null,
            'fecha_cierre_inscripcion_grupos' => null,
        ]);

        $this->actingAs($userDocente)
            ->get(route('admin.mis-grupos.create'))
            ->assertRedirect(route('admin.mis-grupos.index'))
            ->assertSessionHas('error', 'El período para ofertar grupos estables no está activo.');

        $this->actingAs($userDocente)
            ->post(route('admin.mis-grupos.store'), ['nombre_grupo_estable' => 'Canto'])
            ->assertRedirect(route('admin.mis-grupos.index'))
            ->assertSessionHas('error', 'El período para ofertar grupos estables no está activo.');

        $this->actingAs($userRep)
            ->get(route('portal-representante.grupos-estables.create', $this->inscripcion->id))
            ->assertRedirect(route('portal-representante.grupos-estables.index'))
            ->assertSessionHas('error', 'El período de inscripción a grupos estables no está activo.');

        $this->actingAs($userRep)
            ->post(route('portal-representante.grupos-estables.store', $this->inscripcion->id), [
                'carga_academica_id' => $this->cargaAjedrez->id,
            ])
            ->assertRedirect(route('portal-representante.grupos-estables.index'))
            ->assertSessionHas('error', 'El período de inscripción a grupos estables no está activo.');

        // 2. Fechas fuera de rango (cerradas)
        $this->calendario->update([
            'fecha_apertura_oferta_grupos' => now()->subDays(10)->toDateString(),
            'fecha_cierre_oferta_grupos' => now()->subDays(3)->toDateString(),
            'fecha_apertura_inscripcion_grupos' => now()->addDays(2)->toDateString(),
            'fecha_cierre_inscripcion_grupos' => now()->addDays(8)->toDateString(),
        ]);

        $this->actingAs($userDocente)
            ->post(route('admin.mis-grupos.store'), ['nombre_grupo_estable' => 'Canto'])
            ->assertRedirect(route('admin.mis-grupos.index'))
            ->assertSessionHas('error', 'El período para ofertar grupos estables no está activo.');

        $this->actingAs($userRep)
            ->post(route('portal-representante.grupos-estables.store', $this->inscripcion->id), [
                'carga_academica_id' => $this->cargaAjedrez->id,
            ])
            ->assertRedirect(route('portal-representante.grupos-estables.index'))
            ->assertSessionHas('error', 'El período de inscripción a grupos estables no está activo.');

        $this->assertDatabaseMissing('grupo_estables', ['nombre_grupo_estable' => 'Canto']);
        $this->assertDatabaseCount('asignacion_nota_miembros', 0);
    }
}
