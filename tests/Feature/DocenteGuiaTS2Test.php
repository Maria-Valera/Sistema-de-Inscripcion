<?php

namespace Tests\Feature;

use App\Enums\Dia;
use App\Enums\TipoAsignacionNota;
use App\Livewire\Admin\TransaccionDocente\DocenteAreaGrado as DocenteAreaGradoLivewire;
use App\Models\AnioEscolar;
use App\Models\AreaEstudioRealizado;
use App\Models\AreaFormacion;
use App\Models\Aula;
use App\Models\BloqueReservado;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionHorario;
use App\Models\DetalleDocenteEstudio;
use App\Models\Docente;
use App\Models\DocenteGuia;
use App\Models\DocenteIndisponibilidad;
use App\Models\EstudiosRealizado;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\GradoSeccion;
use App\Models\HorarioAsignacion;
use App\Models\Seccion;
use App\Models\User;
use App\Services\GeneradorHorarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DocenteGuiaTS2Test extends TestCase
{
    use RefreshDatabase;

    private AnioEscolar $anioEscolar;
    private CalendarioAcademico $calendario;
    private ConfiguracionHorario $config;
    private Grado $grado;
    private Seccion $seccion;
    private GradoSeccion $gradoSeccion;
    private Docente $docente;
    private AreaFormacion $orientacion;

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

        $this->calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'estado' => 'confirmado',
            'fecha_confirmacion' => now(),
        ]);

        $this->config = ConfiguracionHorario::create([
            'hora_inicio' => '07:00:00',
            'numero_bloques' => 6,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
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

        $this->gradoSeccion = GradoSeccion::create([
            'grado_id' => $this->grado->id,
            'seccion_id' => $this->seccion->id,
            'status' => true,
        ]);

        $aula = Aula::create([
            'nombre_aula' => 'Aula 101',
            'tipo_aula' => Aula::TIPO_REGULAR,
            'status' => true,
            'capacidad_maxima' => 35,
        ]);

        DB::table('seccion_aula')->insert([
            'id_seccion' => $this->seccion->id,
            'id_aula' => $aula->id_aula,
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tipoDocId = DB::table('tipo_documentos')->value('id');
        $generoId = DB::table('generos')->value('id');

        $personaId = DB::table('personas')->insertGetId([
            'primer_nombre' => 'Elena',
            'primer_apellido' => 'Rojas',
            'numero_documento' => '15000001',
            'fecha_nacimiento' => '1985-04-12',
            'email' => 'elena.rojas@example.com',
            'status' => true,
            'genero_id' => $generoId,
            'tipo_documento_id' => $tipoDocId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->docente = Docente::create([
            'persona_id' => $personaId,
            'codigo' => 'DOC-001',
            'horas_academicas' => 36,
            'status' => true,
        ]);

        $this->orientacion = AreaFormacion::create([
            'nombre_area_formacion' => 'Orientación y Convivencia',
            'codigo_area' => '13',
            'siglas' => 'OC',
            'bloques_semanales' => 2,
            'aula_id' => null,
            'status' => true,
        ]);

        CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $this->docente->id,
            'tipo' => TipoAsignacionNota::Area->value,
            'area_formacion_id' => $this->orientacion->id,
            'grado_seccion_id' => $this->gradoSeccion->id,
            'activa' => true,
        ]);
    }

    public function test_generador_asigna_orientacion_en_bloques_reservados_y_crea_docente_guia(): void
    {
        BloqueReservado::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 1,
            'bloque' => 2,
            'tipo' => BloqueReservado::TIPO_ORIENTACION,
        ]);
        BloqueReservado::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 3,
            'bloque' => 4,
            'tipo' => BloqueReservado::TIPO_ORIENTACION,
        ]);

        $resultado = app(GeneradorHorarioService::class)->generar(
            anioEscolar: $this->anioEscolar->id,
            totalDias: 5,
            totalBloques: 6,
            intentos: 3
        );

        $this->assertEmpty($resultado['conflictos']);

        $paresAsignados = HorarioAsignacion::where('anio_escolar_id', $this->anioEscolar->id)
            ->orderBy('dia')
            ->orderBy('bloque')
            ->get()
            ->map(fn($a) => [
                $a->dia instanceof Dia ? $a->dia->value : (int) $a->dia,
                (int) $a->bloque,
            ])
            ->all();

        $this->assertEquals([[1, 2], [3, 4]], $paresAsignados);

        $guia = DocenteGuia::where('calendario_academico_id', $this->calendario->id)
            ->where('seccion_id', $this->seccion->id)
            ->first();

        $this->assertNotNull($guia);
        $this->assertEquals($this->docente->id, $guia->docente_id);
        $this->assertEquals($this->docente->id, $this->seccion->fresh()->docenteGuia->docente_id);
    }

    public function test_generador_asigna_3_bloques_orientacion_y_respeta_grupo_recreacion(): void
    {
        $this->orientacion->update(['bloques_semanales' => 3]);

        BloqueReservado::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 2,
            'bloque' => 1,
            'tipo' => BloqueReservado::TIPO_ORIENTACION,
        ]);
        BloqueReservado::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 4,
            'bloque' => 3,
            'tipo' => BloqueReservado::TIPO_ORIENTACION,
        ]);
        BloqueReservado::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 5,
            'bloque' => 2,
            'tipo' => BloqueReservado::TIPO_ORIENTACION,
        ]);

        // Bloque reservado para Grupos de Recreación (TS1) que ninguna materia regular debe pisar
        BloqueReservado::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 1,
            'bloque' => 5,
            'tipo' => BloqueReservado::TIPO_GRUPO_RECREACION,
        ]);

        // Materia regular adicional (Castellano)
        $castellano = AreaFormacion::create([
            'nombre_area_formacion' => 'Castellano',
            'codigo_area' => '1',
            'siglas' => 'CAST',
            'bloques_semanales' => 2,
            'aula_id' => null,
            'status' => true,
        ]);

        CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $this->docente->id,
            'tipo' => TipoAsignacionNota::Area->value,
            'area_formacion_id' => $castellano->id,
            'grado_seccion_id' => $this->gradoSeccion->id,
            'activa' => true,
        ]);

        $resultado = app(GeneradorHorarioService::class)->generar(
            anioEscolar: $this->anioEscolar->id,
            totalDias: 5,
            totalBloques: 6,
            intentos: 3
        );

        $this->assertEmpty($resultado['conflictos']);

        $orientacionAsignada = HorarioAsignacion::where('anio_escolar_id', $this->anioEscolar->id)
            ->whereHas('cargaAcademica', fn($q) => $q->where('area_formacion_id', $this->orientacion->id))
            ->orderBy('dia')
            ->orderBy('bloque')
            ->get()
            ->map(fn($a) => [
                $a->dia instanceof Dia ? $a->dia->value : (int) $a->dia,
                (int) $a->bloque,
            ])
            ->all();

        $this->assertEquals([[2, 1], [4, 3], [5, 2]], $orientacionAsignada);

        // Verificar que ninguna materia fue asignada al bloque de grupo_recreacion (1, 5)
        $enGrupoRecreacion = HorarioAsignacion::where('anio_escolar_id', $this->anioEscolar->id)
            ->where('dia', 1)
            ->where('bloque', 5)
            ->exists();

        $this->assertFalse($enGrupoRecreacion);
    }

    public function test_configuracion_valida_cantidad_de_bloques_orientacion_al_guardar(): void
    {
        Permission::firstOrCreate(['name' => 'horarios.gestionar', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->givePermissionTo('horarios.gestionar');

        // Orientación tiene 2 bloques semanales, enviamos 3 bloques de tipo orientacion -> debe fallar
        $responseError = $this->actingAs($user)->put(route('admin.horario.configuracion.update'), [
            'hora_inicio' => '07:00',
            'numero_bloques' => 6,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
            'reservados' => [
                ['dia' => 1, 'desde' => 1, 'hasta' => 2, 'tipo' => 'orientacion'],
                ['dia' => 3, 'desde' => 1, 'hasta' => 1, 'tipo' => 'orientacion'],
            ],
        ]);

        $responseError->assertSessionHasErrors(['reservados']);

        // Enviamos exactamente 2 bloques de orientacion y 1 de grupo_recreacion -> debe guardar correctamente
        $responseOk = $this->actingAs($user)->put(route('admin.horario.configuracion.update'), [
            'hora_inicio' => '07:00',
            'numero_bloques' => 6,
            'duracion_bloque_min' => 90,
            'minutos_entre_bloques' => 0,
            'reservados' => [
                ['dia' => 1, 'desde' => 2, 'hasta' => 2, 'tipo' => 'orientacion'],
                ['dia' => 3, 'desde' => 4, 'hasta' => 4, 'tipo' => 'orientacion'],
                ['dia' => 5, 'desde' => 5, 'hasta' => 5, 'tipo' => 'grupo_recreacion'],
            ],
        ]);

        $responseOk->assertSessionHasNoErrors();

        $this->assertEquals(
            2,
            BloqueReservado::where('anio_escolar_id', $this->anioEscolar->id)
                ->where('tipo', BloqueReservado::TIPO_ORIENTACION)
                ->count()
        );
        $this->assertEquals(
            1,
            BloqueReservado::where('anio_escolar_id', $this->anioEscolar->id)
                ->where('tipo', BloqueReservado::TIPO_GRUPO_RECREACION)
                ->count()
        );
    }

    private function prepararContextoLivewire(): array
    {
        // Limpiar carga académica previa del setUp para probar el flujo completo desde Livewire
        CargaAcademica::where('calendario_academico_id', $this->calendario->id)->delete();

        Permission::firstOrCreate(['name' => 'asignacion_docente.ver', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'asignacion_docente.gestionar', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->givePermissionTo(['asignacion_docente.ver', 'asignacion_docente.gestionar']);

        $estudio = EstudiosRealizado::create([
            'estudios' => 'Profesor en Educación Integral',
            'status' => true,
        ]);

        DetalleDocenteEstudio::create([
            'docente_id' => $this->docente->id,
            'estudios_id' => $estudio->id,
            'status' => true,
        ]);

        $areaEstudio = AreaEstudioRealizado::create([
            'area_formacion_id' => $this->orientacion->id,
            'estudios_id' => $estudio->id,
            'status' => true,
        ]);

        GradoAreaFormacion::create([
            'codigo' => '13-001-OYC',
            'grado_id' => $this->grado->id,
            'area_formacion_id' => $this->orientacion->id,
            'status' => true,
        ]);

        BloqueReservado::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 1,
            'bloque' => 2,
            'tipo' => BloqueReservado::TIPO_ORIENTACION,
        ]);
        BloqueReservado::create([
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 3,
            'bloque' => 4,
            'tipo' => BloqueReservado::TIPO_ORIENTACION,
        ]);

        return [$user, $areaEstudio];
    }

    public function test_livewire_asignacion_orientacion_con_docente_disponible_crea_docente_guia_inmediatamente(): void
    {
        [$user, $areaEstudio] = $this->prepararContextoLivewire();

        Livewire::actingAs($user)
            ->test(DocenteAreaGradoLivewire::class)
            ->set('docenteId', $this->docente->id)
            ->set('materiaId', $areaEstudio->id)
            ->set('gradoAreaId', $this->grado->id)
            ->set('seccionAreaId', $this->seccion->id)
            ->call('agregarAsignacionArea')
            ->assertHasNoErrors();

        $this->assertNull(session('error'), session('error') ?? '');

        $guia = DocenteGuia::where('calendario_academico_id', $this->calendario->id)
            ->where('seccion_id', $this->seccion->id)
            ->first();

        $this->assertNotNull($guia);
        $this->assertEquals($this->docente->id, $guia->docente_id);
    }

    public function test_livewire_rechaza_asignacion_orientacion_si_docente_tiene_indisponibilidad_prohibida(): void
    {
        [$user, $areaEstudio] = $this->prepararContextoLivewire();

        DocenteIndisponibilidad::create([
            'docente_id' => $this->docente->id,
            'anio_escolar_id' => $this->anioEscolar->id,
            'dia' => 3,
            'bloque' => 4,
            'tipo' => 'prohibido',
            'estado' => 'aprobada',
            'motivo' => 'Compromiso externo',
        ]);

        Livewire::actingAs($user)
            ->test(DocenteAreaGradoLivewire::class)
            ->set('docenteId', $this->docente->id)
            ->set('materiaId', $areaEstudio->id)
            ->set('gradoAreaId', $this->grado->id)
            ->set('seccionAreaId', $this->seccion->id)
            ->call('agregarAsignacionArea')
            ->assertHasErrors(['materiaId']);

        $this->assertDatabaseMissing('docente_guias', [
            'calendario_academico_id' => $this->calendario->id,
            'seccion_id' => $this->seccion->id,
        ]);
    }
}
