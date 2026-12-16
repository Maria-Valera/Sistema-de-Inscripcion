<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\AreaEstudioRealizado;
use App\Models\AreaFormacion;
use App\Models\Aula;
use App\Models\CargaAcademica;
use App\Models\CalendarioAcademico;
use App\Models\GradoSeccion;
use App\Models\ConfiguracionHorario;
use App\Models\DetalleDocenteEstudio;
use App\Models\Docente;
use App\Models\DocenteAreaGrado;
use App\Models\Grado;
use App\Models\HorarioAsignacion;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\User;
use App\Models\seccion_aula;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HorarioCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);
    }

    private function crearAdmin(): User
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'activo' => true,
        ]);
        $admin->assignRole('Admin');
        return $admin;
    }

    /**
     * P6.5: Verifica que un usuario es redirigido a configuracion si intenta entrar a create sin configuracion_horario.
     */
    public function test_create_horario_redirige_si_no_existe_configuracion_horario(): void
    {
        $admin = $this->crearAdmin();

        // Año escolar activo sin registro en configuracion_horarios
        AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $grado = Grado::create([
            'numero_grado' => '1',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 3,
            'status' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.horario.create', ['nivel_id' => $grado->id]));

        $response->assertRedirect(route('admin.horario.configuracion'));
        $response->assertSessionHas('warning', 'Debes configurar el marco horario (bloques y recesos) antes de crear un horario.');
    }

    /**
     * P6.5: Verifica que si hay errores críticos en el validador, redirige al dashboard de horarios.
     */
    public function test_create_horario_redirige_a_index_si_hay_errores_criticos_de_validacion(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'anio_escolar_id' => $anio->id,
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
        ]);

        // Crear una sección sin aula regular asignada (produce error crítico de validación)
        $grado = Grado::create([
            'numero_grado' => '1',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 3,
            'status' => 1,
        ]);

        Seccion::create([
            'nombre' => 'A',
            'grado_id' => $grado->id,
            'cantidad_actual' => 25,
            'status' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.horario.create', ['nivel_id' => $grado->id]));

        $response->assertRedirect(route('admin.horario.index'));
        $response->assertSessionHas('warning', 'Hay errores en la carga académica que impiden generar el horario. Por favor, revisa el diagnóstico.');
        $response->assertSessionHas('errores_validacion');
    }

    /**
     * P6.5 & Subquery test: Carga sin error 500 y muestra el banner verde cuando los datos son válidos.
     */
    public function test_create_horario_carga_exitosamente_cuando_cumple_prerrequisitos_y_no_muestra_boton_validar(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'anio_escolar_id' => $anio->id,
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId([
            'nombre' => 'CI',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $generoId = \DB::table('generos')->insertGetId([
            'genero' => 'M',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $estudioId1 = \DB::table('estudios_realizados')->insertGetId([
            'estudios' => 'Licenciatura en Educación',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $estudioId2 = \DB::table('estudios_realizados')->insertGetId([
            'estudios' => 'Magíster en Matemáticas',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $personaId = \DB::table('personas')->insertGetId([
            'primer_nombre' => 'Profesor',
            'primer_apellido' => 'MultiEstudios',
            'numero_documento' => 'V99887766',
            'tipo_documento_id' => $tipoDocId,
            'genero_id' => $generoId,
            'fecha_nacimiento' => '1980-01-01',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $docente = Docente::create([
            'persona_id' => $personaId,
            'horas_academicas' => 36,
            'status' => 1,
        ]);

        // Crear 2 registros en detalle_docente_estudios para el mismo docente (Simula caso Docente ID 14)
        $dde1 = DetalleDocenteEstudio::create([
            'docente_id' => $docente->id,
            'estudios_id' => $estudioId1,
            'status' => 1,
        ]);
        $dde2 = DetalleDocenteEstudio::create([
            'docente_id' => $docente->id,
            'estudios_id' => $estudioId2,
            'status' => 1,
        ]);

        $grado = Grado::create([
            'numero_grado' => '1',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 3,
            'status' => 1,
        ]);
        $seccion = Seccion::create([
            'nombre' => 'A',
            'grado_id' => $grado->id,
            'cantidad_actual' => 25,
            'status' => 1,
        ]);

        // Asignar aula regular activa con capacidad suficiente
        $aula = Aula::create([
            'nombre_aula' => 'Aula 101',
            'tipo_aula' => Aula::TIPO_REGULAR,
            'capacidad_maxima' => 35,
            'status' => 1,
        ]);

        seccion_aula::create([
            'id_seccion' => $seccion->id,
            'id_aula' => $aula->id_aula,
            'status' => 1,
        ]);

        $area = AreaFormacion::create([
            'nombre_area_formacion' => 'Matemática',
            'codigo_area' => 'MAT-1',
            'siglas' => 'MAT',
            'bloques_semanales' => 4,
            'status' => 1,
        ]);
        $aer = AreaEstudioRealizado::create([
            'area_formacion_id' => $area->id,
            'estudios_id' => $estudioId1,
            'status' => 1,
        ]);

        DocenteAreaGrado::create([
            'docente_estudio_realizado_id' => $dde1->id,
            'area_estudio_realizado_id' => $aer->id,
            'grado_id' => $grado->id,
            'seccion_id' => $seccion->id,
            'status' => 1,
        ]);

        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.horario.create', ['nivel_id' => $grado->id]));

        $response->assertOk();
        $response->assertSee('Crear Horario');
        // Botón independiente de validar ya no debe existir
        $response->assertDontSee('id="btnValidarHorario"', false);
        // Checkbox de forzar generación ya no debe existir
        $response->assertDontSee('checkForzarGeneracion');

        $response->assertViewHas('docentes', function ($docentes) use ($docente) {
            $docenteItem = $docentes->firstWhere('id', $docente->id);
            return $docenteItem !== null && count($docenteItem['secciones']) >= 1;
        });
    }

    /**
     * UX: Verifica que en el index el botón "+ Nuevo Horario" aparece deshabilitado
     * con el mensaje explicativo si hay errores críticos en la carga académica.
     */
    public function test_index_horario_muestra_boton_deshabilitado_con_explicacion_si_hay_errores_criticos(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'anio_escolar_id' => $anio->id,
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
        ]);

        // Crear una sección sin aula (error crítico)
        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 30, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => 1]);
        Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => 1]);

        $response = $this->actingAs($admin)->get(route('admin.horario.index'));

        $response->assertOk();
        // Botón deshabilitado presente
        $response->assertSee('disabled', false);
        // Explicación visible bajo el botón
        $response->assertSee('No puedes crear un horario porque hay errores en la carga académica.');
        $response->assertSee('Corrige los errores en el panel inferior para habilitar este botón.');
        // Panel de errores visible
        $response->assertSee('Creación de Horarios Bloqueada');
        // Acordeón agrupado por sección
        $response->assertSee('accordion-seccion-error', false);
        $response->assertSee('data-bs-toggle="collapse"', false);
        $response->assertSee('Ir a Carga Académica');
    }

    /**
     * UX: Verifica que en el index el botón "+ Nuevo Horario" está habilitado si todo es válido.
     */
    public function test_index_horario_muestra_boton_habilitado_cuando_no_hay_errores_criticos(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'anio_escolar_id' => $anio->id,
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.horario.index'));

        $response->assertOk();
        // El enlace a create está activo
        $response->assertSee(route('admin.horario.create'), false);
        $response->assertDontSee('No puedes crear un horario porque hay errores en la carga académica.');
    }

    /**
     * Verifica que create.blade.php renderice correctamente sin error 500 cuando existen bloques reservados con Enums Dia.
     */
    public function test_create_horario_renderiza_correctamente_con_bloques_reservados_y_enums_dia(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'anio_escolar_id' => $anio->id,
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
        ]);

        $grado = Grado::create([
            'numero_grado' => '1',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 3,
            'status' => 1,
        ]);

        \App\Models\BloqueReservado::create([
            'anio_escolar_id' => $anio->id,
            'dia' => \App\Enums\Dia::Lunes,
            'bloque' => 1,
            'motivo' => 'Acto Cívico',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.horario.create', ['nivel_id' => $grado->id]));

        $response->assertOk();
        $response->assertSee('Crear Horario');
        $response->assertSee('"dia":1', false);
        $response->assertSee('"bloque":1', false);
    }

    /**
     * Verifica que /api/docente devuelva los docentes asignados en CargaAcademica con su relación persona y área.
     */
    public function test_api_docente_retorna_docentes_asignados_en_carga_academica(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId([
            'nombre' => 'CI',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $generoId = \DB::table('generos')->insertGetId([
            'genero' => 'F',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $persona = \App\Models\Persona::create([
            'primer_nombre' => 'Valentina',
            'primer_apellido' => 'Figueroa',
            'numero_documento' => 'V12345678',
            'tipo_documento_id' => $tipoDocId,
            'genero_id' => $generoId,
            'fecha_nacimiento' => '1985-05-10',
            'status' => true,
        ]);

        $docente = Docente::create([
            'persona_id' => $persona->id,
            'horas_academicas' => 36,
            'status' => true,
        ]);

        $grado = Grado::create([
            'numero_grado' => '2',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 3,
            'status' => true,
        ]);

        $seccion = Seccion::create([
            'nombre' => 'A',
            'grado_id' => $grado->id,
            'cantidad_actual' => 25,
            'status' => true,
        ]);

        $area = AreaFormacion::create([
            'nombre_area_formacion' => 'Castellano',
            'codigo_area' => 'CAS-2',
            'siglas' => 'CAS',
            'bloques_semanales' => 2,
            'status' => true,
        ]);

        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        $response = $this->actingAs($admin)
            ->getJson("/api/docente?grado_id={$grado->id}&area_formacion_id={$area->id}&seccion_id={$seccion->id}");

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $docente->id,
            'nombre' => 'Valentina Figueroa',
        ]);
        $response->assertJsonFragment([
            'areas' => ['Castellano'],
        ]);
    }

    /**
     * Verifica que el endpoint showApi retorne 200 con grado, seccion y docentes de CargaAcademica
     * sin arrojar error 'Undefined variable $seccion'.
     */
    public function test_show_api_retorna_docentes_y_horario_sin_error_undefined_seccion(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'anio_escolar_id' => $anio->id,
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId([
            'nombre' => 'CI',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $generoId = \DB::table('generos')->insertGetId([
            'genero' => 'M',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $persona = Persona::create([
            'primer_nombre' => 'Carlos',
            'primer_apellido' => 'Mendoza',
            'tipo_documento_id' => $tipoDocId,
            'numero_documento' => 'V87654321',
            'fecha_nacimiento' => '1982-04-10',
            'genero_id' => $generoId,
            'status' => true,
        ]);

        $docente = Docente::create([
            'persona_id' => $persona->id,
            'status' => true,
        ]);

        $grado = Grado::create([
            'numero_grado' => '3',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 3,
            'status' => true,
        ]);

        $seccion = Seccion::create([
            'nombre' => 'B',
            'grado_id' => $grado->id,
            'cantidad_actual' => 20,
            'status' => true,
        ]);

        $area = AreaFormacion::create([
            'nombre_area_formacion' => 'Biología',
            'codigo_area' => 'BIO-3',
            'siglas' => 'BIO',
            'bloques_semanales' => 2,
            'status' => true,
        ]);

        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        $carga = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        \DB::table('dias_semana')->insert(['id' => 1, 'nombre_dia' => 'Lunes', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 1, 'hora_inicio' => '07:00:00', 'hora_fin' => '07:45:00', 'status' => 1]);

        // Crear una asignación de horario para validar que el map de asignaciones use ($seccion) funcione correctamente
        \App\Models\HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga->id,
            'dia' => \App\Enums\Dia::Lunes->value,
            'bloque' => 1,
            'fijada' => false,
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('admin.horario.show-api', ['grado_id' => $grado->id, 'seccion_id' => $seccion->id]));

        $response->assertOk();
        $response->assertJsonStructure([
            'grado' => ['id', 'numero_grado', 'nombre'],
            'seccion' => ['id', 'nombre'],
            'docentes',
            'asignaciones',
        ]);
        $response->assertJsonPath('grado.numero_grado', '3');
        $response->assertJsonPath('seccion.nombre', 'B');
        $response->assertJsonFragment([
            'id' => $docente->id,
            'nombre' => 'Carlos Mendoza',
            'materias' => ['Biología'],
        ]);
        $response->assertJsonFragment([
            'dia' => \App\Enums\Dia::Lunes->value,
            'bloque' => 1,
            'docente_nombre' => 'Carlos Mendoza',
            'materia_nombre' => 'Biología',
        ]);
    }

    /**
     * P10: Verifica que el endpoint /api/horario/{id}/fijar alterne correctamente el estado de fijación.
     */
    public function test_toggle_fijar_permite_fijar_y_desfijar_asignacion(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $persona = Persona::create([
            'primer_nombre' => 'Carlos',
            'primer_apellido' => 'Mendoza',
            'tipo_documento_id' => $tipoDocId,
            'numero_documento' => 'V87654322',
            'fecha_nacimiento' => '1982-04-10',
            'genero_id' => $generoId,
            'status' => true,
        ]);

        $docente = Docente::create(['persona_id' => $persona->id, 'status' => true]);
        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);
        $area = AreaFormacion::create(['nombre_area_formacion' => 'Castellano', 'codigo_area' => 'CAS-1', 'siglas' => 'CAS', 'bloques_semanales' => 2, 'status' => true]);
        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        $carga = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        \DB::table('dias_semana')->insert(['id' => 1, 'nombre_dia' => 'Lunes', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 1, 'hora_inicio' => '07:00:00', 'hora_fin' => '07:45:00', 'status' => 1]);

        $asignacion = \App\Models\HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga->id,
            'dia' => 1,
            'bloque' => 1,
            'fijada' => false,
        ]);

        // 1. Fijar asignación
        $res1 = $this->actingAs($admin)->putJson("/api/horario/{$asignacion->id}/fijar");
        $res1->assertOk();
        $res1->assertJsonPath('fijada', true);
        $this->assertDatabaseHas('horario_asignaciones', ['id' => $asignacion->id, 'fijada' => true]);

        // 2. Desfijar asignación
        $res2 = $this->actingAs($admin)->putJson("/api/horario/{$asignacion->id}/fijar");
        $res2->assertOk();
        $res2->assertJsonPath('fijada', false);
        $this->assertDatabaseHas('horario_asignaciones', ['id' => $asignacion->id, 'fijada' => false]);
    }

    /**
     * P10: Verifica que actualizarPosicion rechace mover una clase si está fijada.
     */
    public function test_actualizar_posicion_rechaza_mover_clase_fijada(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $persona = Persona::create(['primer_nombre' => 'Ana', 'primer_apellido' => 'Gomez', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V12344321', 'fecha_nacimiento' => '1985-01-01', 'genero_id' => $generoId, 'status' => true]);
        $docente = Docente::create(['persona_id' => $persona->id, 'status' => true]);
        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);
        $area = AreaFormacion::create(['nombre_area_formacion' => 'Inglés', 'codigo_area' => 'ING-1', 'siglas' => 'ING', 'bloques_semanales' => 2, 'status' => true]);
        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        $carga = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        \DB::table('dias_semana')->insert(['id' => 1, 'nombre_dia' => 'Lunes', 'status' => 1]);
        \DB::table('dias_semana')->insert(['id' => 2, 'nombre_dia' => 'Martes', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 1, 'hora_inicio' => '07:00:00', 'hora_fin' => '07:45:00', 'status' => 1]);

        $asignacion = \App\Models\HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga->id,
            'dia' => 1,
            'bloque' => 1,
            'fijada' => true,
        ]);

        $response = $this->actingAs($admin)->putJson("/api/horario/{$asignacion->id}/posicion", [
            'dia' => 2,
            'bloque' => 1,
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'No se puede mover una clase fijada (candado activo).']);
    }

    /**
     * P10: Verifica que actualizarPosicion e intercambiar rechacen solapamiento de docente.
     */
    public function test_actualizar_posicion_rechaza_solapamiento_docente(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $persona = Persona::create(['primer_nombre' => 'Luis', 'primer_apellido' => 'Rivas', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V99887766', 'fecha_nacimiento' => '1980-01-01', 'genero_id' => $generoId, 'status' => true]);
        $docente = Docente::create(['persona_id' => $persona->id, 'status' => true]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccionA = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);
        $seccionB = Seccion::create(['nombre' => 'B', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);

        $area = AreaFormacion::create(['nombre_area_formacion' => 'Matemática', 'codigo_area' => 'MAT-1', 'siglas' => 'MAT', 'bloques_semanales' => 4, 'status' => true]);

        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gsA = GradoSeccion::firstOrCreate(['grado_id' => $seccionA->grado_id, 'seccion_id' => $seccionA->id]);
        $gsB = GradoSeccion::firstOrCreate(['grado_id' => $seccionB->grado_id, 'seccion_id' => $seccionB->id]);

        $cargaA = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gsA->id,
        ]);
        $cargaB = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gsB->id,
        ]);

        \DB::table('dias_semana')->insert(['id' => 1, 'nombre_dia' => 'Lunes', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 1, 'hora_inicio' => '07:00:00', 'hora_fin' => '07:45:00', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 2, 'hora_inicio' => '07:45:00', 'hora_fin' => '08:30:00', 'status' => 1]);

        // Docente asignado a Seccion A en Bloque 1
        \App\Models\HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $cargaA->id,
            'dia' => 1,
            'bloque' => 1,
            'fijada' => false,
        ]);

        // Docente asignado a Seccion B en Bloque 2
        $asigB = \App\Models\HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $cargaB->id,
            'dia' => 1,
            'bloque' => 2,
            'fijada' => false,
        ]);

        // Intento de mover $asigB al Bloque 1 (donde el mismo docente ya tiene clase en Seccion A)
        $response = $this->actingAs($admin)->putJson("/api/horario/{$asigB->id}/posicion", [
            'dia' => 1,
            'bloque' => 1,
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'El docente ya tiene clase en ese bloque']);
    }

    /**
     * P10: Verifica que actualizarPosicion e intercambiar rechacen solapamiento de sección.
     */
    public function test_actualizar_posicion_rechaza_solapamiento_seccion(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $p1 = Persona::create(['primer_nombre' => 'Doc1', 'primer_apellido' => 'Test', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V11111111', 'fecha_nacimiento' => '1980-01-01', 'genero_id' => $generoId, 'status' => true]);
        $p2 = Persona::create(['primer_nombre' => 'Doc2', 'primer_apellido' => 'Test', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V22222222', 'fecha_nacimiento' => '1981-01-01', 'genero_id' => $generoId, 'status' => true]);

        $doc1 = Docente::create(['persona_id' => $p1->id, 'status' => true]);
        $doc2 = Docente::create(['persona_id' => $p2->id, 'status' => true]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);

        $area1 = AreaFormacion::create(['nombre_area_formacion' => 'Historia', 'codigo_area' => 'HIS-1', 'siglas' => 'HIS', 'bloques_semanales' => 2, 'status' => true]);
        $area2 = AreaFormacion::create(['nombre_area_formacion' => 'Geografía', 'codigo_area' => 'GEO-1', 'siglas' => 'GEO', 'bloques_semanales' => 2, 'status' => true]);

        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        $carga1 = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $doc1->id,
            'tipo' => 'area',
            'area_formacion_id' => $area1->id,
            'grado_seccion_id' => $gs->id,
        ]);
        $carga2 = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $doc2->id,
            'tipo' => 'area',
            'area_formacion_id' => $area2->id,
            'grado_seccion_id' => $gs->id,
        ]);

        \DB::table('dias_semana')->insert(['id' => 1, 'nombre_dia' => 'Lunes', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 1, 'hora_inicio' => '07:00:00', 'hora_fin' => '07:45:00', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 2, 'hora_inicio' => '07:45:00', 'hora_fin' => '08:30:00', 'status' => 1]);

        // Carga 1 en Bloque 1
        \App\Models\HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga1->id,
            'dia' => 1,
            'bloque' => 1,
            'fijada' => false,
        ]);

        // Carga 2 en Bloque 2
        $asig2 = \App\Models\HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga2->id,
            'dia' => 1,
            'bloque' => 2,
            'fijada' => false,
        ]);

        // Intentar mover Carga 2 al Bloque 1 (donde la sección ya tiene Carga 1)
        $response = $this->actingAs($admin)->putJson("/api/horario/{$asig2->id}/posicion", [
            'dia' => 1,
            'bloque' => 1,
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['error' => 'La sección ya tiene clase en ese bloque']);
    }

    /**
     * P10: Verifica que la restricción de unicidad unique_carga_bloque rechace guardar dos veces la misma carga en el mismo bloque.
     */
    public function test_unicidad_bloque_rechaza_duplicar_misma_carga_academica(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $persona = Persona::create(['primer_nombre' => 'Sara', 'primer_apellido' => 'Diaz', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V33334444', 'fecha_nacimiento' => '1990-01-01', 'genero_id' => $generoId, 'status' => true]);
        $docente = Docente::create(['persona_id' => $persona->id, 'status' => true]);
        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);
        $area = AreaFormacion::create(['nombre_area_formacion' => 'Física', 'codigo_area' => 'FIS-1', 'siglas' => 'FIS', 'bloques_semanales' => 2, 'status' => true]);
        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        $carga = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        \DB::table('dias_semana')->insert([
            ['id' => 1, 'nombre_dia' => 'Lunes', 'status' => 1],
            ['id' => 2, 'nombre_dia' => 'Martes', 'status' => 1]
        ]);
        \DB::table('bloque_horarios')->insert(['id' => 1, 'hora_inicio' => '07:00:00', 'hora_fin' => '07:45:00', 'status' => 1]);

        // Primera asignación exitosa
        \App\Models\HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga->id,
            'dia' => 1,
            'bloque' => 1,
            'fijada' => false,
        ]);

        // Intentar guardar la misma carga académica en el mismo bloque vía endpoint guardar-asignaciones
        $response = $this->actingAs($admin)->postJson('/api/horario/guardar-asignaciones', [
            'anio_escolar_id' => $anio->id,
            'asignaciones' => [
                [
                    'carga_academica_id' => $carga->id,
                    'dia' => 1,
                    'bloque' => 1,
                ],
                [
                    'carga_academica_id' => $carga->id,
                    'dia' => 1,
                    'bloque' => 1,
                ],
            ]
        ]);

        $response->assertStatus(207);
        $this->assertEquals('La clase ya está asignada en ese día y bloque', $response->json('errores.0.error'));

        // También probar que actualizarPosicion captura la unicidad si intenta duplicarse en el mismo bloque
        $asig2 = HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga->id,
            'dia' => 2,
            'bloque' => 1,
            'fijada' => false,
        ]);

        $respMove = $this->actingAs($admin)->putJson("/api/horario/{$asig2->id}/posicion", [
            'dia' => 1,
            'bloque' => 1,
        ]);

        $respMove->assertStatus(422);
        $respMove->assertJson(['error' => 'La clase ya está asignada en ese día y bloque']);
    }

    /**
     * Verifica que actualizarPosicion permita múltiples asignaciones de diferentes secciones
     * en el mismo día y bloque (modo apilado / todas las secciones).
     */
    public function test_actualizar_posicion_permite_multiples_secciones_en_mismo_bloque(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $p1 = Persona::create(['primer_nombre' => 'Doc1', 'primer_apellido' => 'Test', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V11111111', 'fecha_nacimiento' => '1980-01-01', 'genero_id' => $generoId, 'status' => true]);
        $p2 = Persona::create(['primer_nombre' => 'Doc2', 'primer_apellido' => 'Test', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V22222222', 'fecha_nacimiento' => '1981-01-01', 'genero_id' => $generoId, 'status' => true]);

        $doc1 = Docente::create(['persona_id' => $p1->id, 'status' => true]);
        $doc2 = Docente::create(['persona_id' => $p2->id, 'status' => true]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccionA = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);
        $seccionB = Seccion::create(['nombre' => 'B', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);

        $area1 = AreaFormacion::create(['nombre_area_formacion' => 'Historia', 'codigo_area' => 'HIS-1', 'siglas' => 'HIS', 'bloques_semanales' => 2, 'status' => true]);
        $area2 = AreaFormacion::create(['nombre_area_formacion' => 'Geografía', 'codigo_area' => 'GEO-1', 'siglas' => 'GEO', 'bloques_semanales' => 2, 'status' => true]);

        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gsA = GradoSeccion::firstOrCreate(['grado_id' => $seccionA->grado_id, 'seccion_id' => $seccionA->id]);
        $gsB = GradoSeccion::firstOrCreate(['grado_id' => $seccionB->grado_id, 'seccion_id' => $seccionB->id]);

        $cargaA = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $doc1->id,
            'tipo' => 'area',
            'area_formacion_id' => $area1->id,
            'grado_seccion_id' => $gsA->id,
        ]);
        $cargaB = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $doc2->id,
            'tipo' => 'area',
            'area_formacion_id' => $area2->id,
            'grado_seccion_id' => $gsB->id,
        ]);

        \DB::table('dias_semana')->insert(['id' => 1, 'nombre_dia' => 'Lunes', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 1, 'hora_inicio' => '07:00:00', 'hora_fin' => '07:45:00', 'status' => 1]);
        \DB::table('bloque_horarios')->insert(['id' => 2, 'hora_inicio' => '07:45:00', 'hora_fin' => '08:30:00', 'status' => 1]);

        // Asignación 1: Sección A en Lunes Bloque 1
        $asigA = HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $cargaA->id,
            'dia' => 1,
            'bloque' => 1,
            'fijada' => false,
        ]);

        // Asignación 2: Sección B en Lunes Bloque 2
        $asigB = HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $cargaB->id,
            'dia' => 1,
            'bloque' => 2,
            'fijada' => false,
        ]);

        // Mover Sección B a Lunes Bloque 1 (donde ya está Sección A)
        $response = $this->actingAs($admin)->putJson("/api/horario/{$asigB->id}/posicion", [
            'dia' => 1,
            'bloque' => 1,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        // Ambas asignaciones deben coexistir en Lunes Bloque 1
        $this->assertDatabaseHas('horario_asignaciones', [
            'id' => $asigA->id,
            'dia' => 1,
            'bloque' => 1,
        ]);
        $this->assertDatabaseHas('horario_asignaciones', [
            'id' => $asigB->id,
            'dia' => 1,
            'bloque' => 1,
        ]);
    }

    /**
     * Verifica que el endpoint /api/horario/asignaciones devuelva la relación anidada
     * cargaAcademica.seccion.nombre y seccion_nombre para evitar "?" en la cuadrícula.
     */
    public function test_obtener_asignaciones_incluye_seccion_anidada_y_letra(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $persona = Persona::create(['primer_nombre' => 'Docente', 'primer_apellido' => 'Prueba', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V33333333', 'fecha_nacimiento' => '1985-01-01', 'genero_id' => $generoId, 'status' => true]);
        $docente = Docente::create(['persona_id' => $persona->id, 'status' => true]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'C', 'grado_id' => $grado->id, 'cantidad_actual' => 25, 'status' => true]);

        $area = AreaFormacion::create(['nombre_area_formacion' => 'Castellano', 'codigo_area' => 'CAS-1', 'siglas' => 'CAS', 'bloques_semanales' => 2, 'status' => true]);
        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        $carga = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga->id,
            'dia' => 2,
            'bloque' => 1,
            'fijada' => false,
        ]);

        $response = $this->actingAs($admin)->getJson('/api/horario/asignaciones');
        $response->assertOk();

        $data = $response->json();
        $this->assertNotEmpty($data);
        $asig = collect($data)->firstWhere('carga_academica_id', $carga->id);

        $this->assertNotNull($asig);
        $this->assertEquals('C', $asig['seccion_nombre']);
        $this->assertEquals('C', $asig['cargaAcademica']['seccion']['nombre']);
    }

    /**
     * Verifica que la vista create reciba la colección completa todasLasSecciones
     * para permitir al JS resolver las secciones globales en el drop manual.
     */
    public function test_create_horario_pasa_todas_las_secciones_a_la_vista(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'anio_escolar_id' => $anio->id,
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 45,
            'minutos_entre_bloques' => 0,
        ]);

        $this->mock(\App\Services\ValidadorHorarioService::class, function ($mock) use ($anio) {
            $mock->shouldReceive('validar')
                ->with($anio->id)
                ->andReturn(['errores' => [], 'avisos' => [], 'info' => []]);
        });

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccion1 = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);
        $seccion2 = Seccion::create(['nombre' => 'B', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);

        $response = $this->actingAs($admin)->get(route('admin.horario.create', ['nivel_id' => $grado->id]));
        $response->assertOk();
        $response->assertViewHas('todasLasSecciones');
        $response->assertSee('seccionesGlobales');
    }

    /**
     * Verifica que la vista create renderice la estructura de columnas de Bootstrap 5
     * para la cuadrícula y el panel lateral de docentes.
     */
    public function test_create_horario_renderiza_layout_columnas_bootstrap_para_cuadricula_y_sidebar(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'anio_escolar_id' => $anio->id,
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 45,
            'minutos_entre_bloques' => 0,
        ]);

        $this->mock(\App\Services\ValidadorHorarioService::class, function ($mock) use ($anio) {
            $mock->shouldReceive('validar')
                ->with($anio->id)
                ->andReturn(['errores' => [], 'avisos' => [], 'info' => []]);
        });

        $grado = Grado::create([
            'numero_grado' => '1',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 3,
            'status' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.horario.create', ['nivel_id' => $grado->id]));
        $response->assertOk();

        // Verificar el contenedor row y las columnas responsive
        $response->assertSee('class="row" id="vistaCalendario"', false);
        $response->assertSee('col-12 col-lg-8 col-xl-9 mb-4', false);
        $response->assertSee('col-12 col-lg-4 col-xl-3', false);
        $response->assertSee('sidebar-docentes', false);
        $response->assertSee('id="docentesList"', false);
        $response->assertSee('Docentes Disponibles', false);

        // Verificar el contenedor de toasts flotantes persistentes
        $response->assertSee('id="toast-container"', false);
        $response->assertSee('toast-container position-fixed top-0 end-0 p-3', false);
    }

    /**
     * Verifica que actualizar el aula de una asignación funcione correctamente vía API.
     */
    public function test_actualizar_aula_exitoso(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $persona = Persona::create(['primer_nombre' => 'Profesor', 'primer_apellido' => 'Aula', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V33111222', 'fecha_nacimiento' => '1985-01-01', 'genero_id' => $generoId, 'status' => true]);
        $docente = Docente::create(['persona_id' => $persona->id, 'status' => true]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 30, 'min_seccion' => 1, 'max_seccion' => 2, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 15, 'status' => true]);

        $area = AreaFormacion::create(['nombre_area_formacion' => 'Matemática', 'codigo_area' => 'MAT-1', 'siglas' => 'MAT', 'bloques_semanales' => 2, 'status' => true]);
        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        $carga = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        $aula1 = Aula::create(['nombre_aula' => 'Aula 1', 'tipo_aula' => Aula::TIPO_REGULAR, 'capacidad_maxima' => 30]);
        $aula2 = Aula::create(['nombre_aula' => 'Aula 2', 'tipo_aula' => Aula::TIPO_REGULAR, 'capacidad_maxima' => 30]);

        $asignacion = HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga->id,
            'aula_id' => $aula1->id_aula,
            'dia' => 1,
            'bloque' => 1,
        ]);

        $response = $this->actingAs($admin)->putJson("/api/horario/{$asignacion->id}/aula", [
            'aula_id' => $aula2->id_aula,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);
        $this->assertEquals($aula2->id_aula, $asignacion->fresh()->aula_id);
    }

    /**
     * Verifica que guardar asignaciones persista los datos y retorne conteo correcto.
     */
    public function test_guardar_asignaciones_exitoso(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $persona = Persona::create(['primer_nombre' => 'Profesor', 'primer_apellido' => 'Guardar', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V44222333', 'fecha_nacimiento' => '1985-01-01', 'genero_id' => $generoId, 'status' => true]);
        $docente = Docente::create(['persona_id' => $persona->id, 'status' => true]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 30, 'min_seccion' => 1, 'max_seccion' => 2, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 15, 'status' => true]);

        $area = AreaFormacion::create(['nombre_area_formacion' => 'Física', 'codigo_area' => 'FIS-1', 'siglas' => 'FIS', 'bloques_semanales' => 2, 'status' => true]);
        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gs = GradoSeccion::firstOrCreate(['grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id]);

        $carga = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $area->id,
            'grado_seccion_id' => $gs->id,
        ]);

        $response = $this->actingAs($admin)->postJson('/api/horario/guardar-asignaciones', [
            'anio_escolar_id' => $anio->id,
            'asignaciones' => [
                [
                    'carga_academica_id' => $carga->id,
                    'dia' => 2,
                    'bloque' => 3,
                    'fijada' => false,
                ]
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'guardadas' => 1,
        ]);
        $this->assertDatabaseHas('horario_asignaciones', [
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $carga->id,
            'dia' => 2,
            'bloque' => 3,
        ]);
    }

    /**
     * Verifica que guardar asignaciones rechace dos clases distintas asignadas a la misma aula en el mismo bloque.
     */
    public function test_guardar_asignaciones_rechaza_colision_de_aula_en_mismo_bloque(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'CI-Aula', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $p1 = Persona::create(['primer_nombre' => 'Docente', 'primer_apellido' => 'Uno', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V55111222', 'fecha_nacimiento' => '1985-01-01', 'genero_id' => $generoId, 'status' => true]);
        $docente1 = Docente::create(['persona_id' => $p1->id, 'status' => true]);

        $p2 = Persona::create(['primer_nombre' => 'Docente', 'primer_apellido' => 'Dos', 'tipo_documento_id' => $tipoDocId, 'numero_documento' => 'V55111333', 'fecha_nacimiento' => '1987-01-01', 'genero_id' => $generoId, 'status' => true]);
        $docente2 = Docente::create(['persona_id' => $p2->id, 'status' => true]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $seccionA = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);
        $seccionB = Seccion::create(['nombre' => 'B', 'grado_id' => $grado->id, 'cantidad_actual' => 20, 'status' => true]);

        $aulaCompartida = Aula::create(['nombre_aula' => 'Laboratorio Test', 'tipo_aula' => 'Laboratorio', 'capacidad_maxima' => 40, 'status' => true]);

        $area1 = AreaFormacion::create(['nombre_area_formacion' => 'Arte', 'codigo_area' => 'ART-1', 'siglas' => 'ART', 'bloques_semanales' => 2, 'aula_id' => $aulaCompartida->id_aula, 'status' => true]);
        $area2 = AreaFormacion::create(['nombre_area_formacion' => 'Biología', 'codigo_area' => 'BIO-1', 'siglas' => 'BIO', 'bloques_semanales' => 2, 'aula_id' => $aulaCompartida->id_aula, 'status' => true]);

        $cal = CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anio->id]);
        $gsA = GradoSeccion::firstOrCreate(['grado_id' => $grado->id, 'seccion_id' => $seccionA->id]);
        $gsB = GradoSeccion::firstOrCreate(['grado_id' => $grado->id, 'seccion_id' => $seccionB->id]);

        $carga1 = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente1->id,
            'tipo' => 'area',
            'area_formacion_id' => $area1->id,
            'grado_seccion_id' => $gsA->id,
        ]);

        $carga2 = CargaAcademica::create([
            'calendario_academico_id' => $cal->id,
            'docente_id' => $docente2->id,
            'tipo' => 'area',
            'area_formacion_id' => $area2->id,
            'grado_seccion_id' => $gsB->id,
        ]);

        \DB::table('dias_semana')->insert([
            ['id' => 3, 'nombre_dia' => 'Miércoles', 'status' => 1]
        ]);
        \DB::table('bloque_horarios')->insert(['id' => 4, 'hora_inicio' => '09:30:00', 'hora_fin' => '10:15:00', 'status' => 1]);

        // Intentar guardar ambas clases en la MISMA aula en Día 3, Bloque 4
        $response = $this->actingAs($admin)->postJson('/api/horario/guardar-asignaciones', [
            'anio_escolar_id' => $anio->id,
            'asignaciones' => [
                [
                    'carga_academica_id' => $carga1->id,
                    'aula_id' => $aulaCompartida->id_aula,
                    'dia' => 3,
                    'bloque' => 4,
                    'fijada' => false,
                ],
                [
                    'carga_academica_id' => $carga2->id,
                    'aula_id' => $aulaCompartida->id_aula,
                    'dia' => 3,
                    'bloque' => 4,
                    'fijada' => false,
                ]
            ],
        ]);

        $response->assertStatus(207);
        $response->assertJson([
            'success' => false,
            'guardadas' => 1,
        ]);
        $this->assertStringContainsString('ya está ocupada', $response->json('errores.0.error'));

        // Verificar que solo se guardó 1 asignación en esa aula para ese bloque, nunca 2
        $asignacionesEnAula = HorarioAsignacion::where('anio_escolar_id', $anio->id)
            ->where('dia', 3)
            ->where('bloque', 4)
            ->where('aula_id', $aulaCompartida->id_aula)
            ->count();

        $this->assertEquals(1, $asignacionesEnAula);
    }

    public function test_create_filtra_areas_por_cargas_reales_del_anio_activo_y_grado(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);
        $calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $anio->id,
            'estado' => 'confirmado',
            'fecha_confirmacion' => now()->toDateString(),
        ]);
        ConfiguracionHorario::create([
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 8,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 5,
        ]);

        $grado1 = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $grado2 = Grado::create(['numero_grado' => '2', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => true]);
        $sec1A = Seccion::create(['nombre' => 'A', 'grado_id' => $grado1->id, 'cantidad_actual' => 20, 'status' => true]);
        $sec2A = Seccion::create(['nombre' => 'A', 'grado_id' => $grado2->id, 'cantidad_actual' => 20, 'status' => true]);
        $gs1A = GradoSeccion::create(['grado_id' => $grado1->id, 'seccion_id' => $sec1A->id, 'status' => true]);
        $gs2A = GradoSeccion::create(['grado_id' => $grado2->id, 'seccion_id' => $sec2A->id, 'status' => true]);

        $aula1 = Aula::create(['nombre_aula' => 'Aula 101', 'tipo_aula' => Aula::TIPO_REGULAR, 'capacidad_maxima' => 35, 'status' => true]);
        $aula2 = Aula::create(['nombre_aula' => 'Aula 102', 'tipo_aula' => Aula::TIPO_REGULAR, 'capacidad_maxima' => 35, 'status' => true]);
        seccion_aula::create(['id_seccion' => $sec1A->id, 'id_aula' => $aula1->id_aula, 'status' => true]);
        seccion_aula::create(['id_seccion' => $sec2A->id, 'id_aula' => $aula2->id_aula, 'status' => true]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'V', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $persona = Persona::create([
            'primer_nombre' => 'Luis',
            'primer_apellido' => 'Perez',
            'numero_documento' => 'V-19000111',
            'tipo_documento_id' => $tipoDocId,
            'genero_id' => $generoId,
            'fecha_nacimiento' => '1985-01-01',
            'status' => true,
        ]);
        $docente = Docente::create([
            'persona_id' => $persona->id,
            'anio_escolar_id' => $anio->id,
            'horas_academicas' => 36,
            'status' => true,
        ]);

        $areaMat = AreaFormacion::create(['nombre_area_formacion' => 'Matemáticas', 'codigo_area' => '5', 'siglas' => 'MAT', 'bloques_semanales' => 2, 'status' => true]);
        $areaBioSinCarga = AreaFormacion::create(['nombre_area_formacion' => 'Biología, Ambiente y Tecnología', 'codigo_area' => '18', 'siglas' => 'BAT', 'bloques_semanales' => 4, 'status' => true]);
        $areaQuimGrado2 = AreaFormacion::create(['nombre_area_formacion' => 'Química', 'codigo_area' => '11', 'siglas' => 'QUI', 'bloques_semanales' => 2, 'status' => true]);

        CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $areaMat->id,
            'grado_seccion_id' => $gs1A->id,
            'activa' => true,
        ]);
        CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $areaQuimGrado2->id,
            'grado_seccion_id' => $gs2A->id,
            'activa' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.horario.create', ['nivel_id' => $grado1->id]));
        $response->assertStatus(200);
        $response->assertSee('Todas las áreas');
        $response->assertViewHas('areasFormacion', function ($areas) use ($areaMat, $areaBioSinCarga, $areaQuimGrado2) {
            return $areas->contains('id', $areaMat->id)
                && ! $areas->contains('id', $areaBioSinCarga->id)
                && ! $areas->contains('id', $areaQuimGrado2->id);
        });

        $preparadas = app(\App\Services\GeneradorHorarioService::class)->PreparasDatos($grado1->id, $areaMat->id, $anio->id);
        $this->assertGreaterThan(0, $preparadas->count());

        // El endpoint AJAX de la modal debe devolver exactamente las mismas áreas con cargas reales del grado
        $apiResp = $this->actingAs($admin)->getJson('/api/areas-formacion/grado?grado_id=' . $grado1->id);
        $apiResp->assertStatus(200);
        $apiResp->assertJsonCount(1);
        $apiResp->assertJsonFragment(['id' => $areaMat->id, 'nombre' => 'Matemáticas']);
    }

    public function test_flujo_editar_horario_selector_preseleccion_y_filtro_por_seccion(): void
    {
        $admin = $this->crearAdmin();

        $anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-15',
            'status' => 'Activo',
        ]);

        ConfiguracionHorario::create([
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 6,
            'duracion_bloque_min' => 45,
            'minutos_entre_bloques' => 0,
        ]);

        $calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $anio->id,
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2027-07-15',
            'status' => 'Activo',
        ]);

        $grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 3, 'status' => 1]);
        $secA = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'cantidad_actual' => 25, 'status' => 1]);
        $secB = Seccion::create(['nombre' => 'B', 'grado_id' => $grado->id, 'cantidad_actual' => 25, 'status' => 1]);
        $gsA = GradoSeccion::firstOrCreate(['grado_id' => $grado->id, 'seccion_id' => $secA->id]);
        $gsB = GradoSeccion::firstOrCreate(['grado_id' => $grado->id, 'seccion_id' => $secB->id]);

        $aulaA = Aula::create(['nombre_aula' => 'Aula 1A', 'tipo_aula' => Aula::TIPO_REGULAR, 'capacidad_maxima' => 35, 'status' => true]);
        $aulaB = Aula::create(['nombre_aula' => 'Aula 1B', 'tipo_aula' => Aula::TIPO_REGULAR, 'capacidad_maxima' => 35, 'status' => true]);
        seccion_aula::create(['id_seccion' => $secA->id, 'id_aula' => $aulaA->id_aula, 'status' => true]);
        seccion_aula::create(['id_seccion' => $secB->id, 'id_aula' => $aulaB->id_aula, 'status' => true]);

        $tipoDocId = \DB::table('tipo_documentos')->insertGetId(['nombre' => 'V', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $generoId = \DB::table('generos')->insertGetId(['genero' => 'M', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $persona = Persona::create([
            'primer_nombre' => 'Carlos',
            'primer_apellido' => 'Mendoza',
            'numero_documento' => 'V-19111222',
            'tipo_documento_id' => $tipoDocId,
            'genero_id' => $generoId,
            'telefono' => '04141112233',
            'fecha_nacimiento' => '1988-03-10',
            'status' => true,
        ]);
        $docente = Docente::create([
            'persona_id' => $persona->id,
            'anio_escolar_id' => $anio->id,
            'codigo' => 'DOC-EDIT-01',
            'horas_academicas' => 36,
            'tipo_jornada' => 'completo',
            'status' => true,
        ]);

        $areaArte = AreaFormacion::create(['nombre_area_formacion' => 'Arte y Patrimonio', 'codigo_area' => '2', 'siglas' => 'ART', 'bloques_semanales' => 2, 'status' => true]);
        $areaMat = AreaFormacion::create(['nombre_area_formacion' => 'Matemáticas', 'codigo_area' => '5', 'siglas' => 'MAT', 'bloques_semanales' => 2, 'status' => true]);

        $cargaA = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $areaMat->id,
            'grado_seccion_id' => $gsA->id,
            'activa' => true,
        ]);
        $cargaB = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => 'area',
            'area_formacion_id' => $areaMat->id,
            'grado_seccion_id' => $gsB->id,
            'activa' => true,
        ]);

        HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $cargaA->id,
            'aula_id' => $aulaA->id_aula,
            'dia' => 1,
            'bloque' => 1,
            'conflicto_manual' => false,
        ]);
        HorarioAsignacion::create([
            'anio_escolar_id' => $anio->id,
            'carga_academica_id' => $cargaB->id,
            'aula_id' => $aulaB->id_aula,
            'dia' => 2,
            'bloque' => 1,
            'conflicto_manual' => false,
        ]);

        // 1. Index ya no tiene enlace a admin.horario.edit en la tabla, y sí tiene la modal #modalEditarHorario con 2 selects (Grado + Área, sin Sección) y botón Editar
        $indexResp = $this->actingAs($admin)->get(route('admin.horario.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('data-bs-target="#modalEditarHorario"', false);
        $indexResp->assertSee('id="editarGrado"', false);
        $indexResp->assertSee('id="editarArea"', false);
        $indexResp->assertDontSee('id="editarSeccion"', false);
        $indexResp->assertSee('id="btnEditarHorario"', false);
        $indexResp->assertDontSee(route('admin.horario.edit', ['grado_id' => $grado->id, 'seccion_id' => $secA->id]));

        // 2. Endpoint /api/areas-formacion/grado devuelve las áreas con carga activa del grado
        $areasResp = $this->actingAs($admin)->getJson('/api/areas-formacion/grado?grado_id=' . $grado->id);
        $areasResp->assertStatus(200);
        $areasResp->assertJsonCount(1);
        $areasResp->assertJsonFragment(['id' => $areaMat->id, 'nombre' => 'Matemáticas']);

        // 3. Abrir create en modo edición con grado_id + area_formacion_id (sin seccion_id) respeta el área y no fuerza sección
        $createResp = $this->actingAs($admin)->get(route('admin.horario.create', [
            'grado_id' => $grado->id,
            'area_formacion_id' => $areaMat->id,
            'modo_edicion' => 1,
        ]));
        $createResp->assertStatus(200);
        $createResp->assertSee('data-area-seleccionada="' . $areaMat->id . '"', false);
        $createResp->assertSee('data-seccion-seleccionada=""', false);
        $createResp->assertViewHas('editSeccionId', null);
        $createResp->assertViewHas('areaId', (string) $areaMat->id);

        // 4. obtenerAsignaciones sin seccion_id devuelve TODAS las secciones del grado para esa área (A y B)
        $apiSinFiltroSeccion = $this->actingAs($admin)->getJson(route('api.horario.obtener_asignaciones', [
            'grado_id' => $grado->id,
            'area_formacion_id' => $areaMat->id,
        ]));
        $apiSinFiltroSeccion->assertStatus(200);
        $apiSinFiltroSeccion->assertJsonCount(2);
        $apiSinFiltroSeccion->assertJsonFragment(['seccion_id' => $secA->id]);
        $apiSinFiltroSeccion->assertJsonFragment(['seccion_id' => $secB->id]);

        // 5. obtenerAsignaciones filtrado por seccion_id sigue funcionando si se pasa explícitamente
        $apiFiltrada = $this->actingAs($admin)->getJson(route('api.horario.obtener_asignaciones', [
            'grado_id' => $grado->id,
            'seccion_id' => $secA->id,
            'area_formacion_id' => $areaMat->id,
        ]));
        $apiFiltrada->assertStatus(200);
        $apiFiltrada->assertJsonCount(1);
        $apiFiltrada->assertJsonFragment(['seccion_id' => $secA->id]);
    }
}
