<?php

namespace Tests\Feature;

use App\Enums\AccionHistorial;
use App\Enums\EstadoCalendario;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\CalendarioAcademico;
use App\Models\Calificacion;
use App\Models\CalificacionHistorial;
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
use App\Models\GrupoEstable;
use App\Models\Inscripcion;
use App\Services\Notas\CargaNotasService;
use App\Services\Notas\SincronizacionCronogramaService;
use Carbon\Carbon;
use App\Models\Lapso;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotasTM1TM3Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $docenteUser;
    protected User $otroDocenteUser;
    protected Docente $docente;
    protected Docente $otroDocente;
    protected AnioEscolar $anio;
    protected CalendarioAcademico $calendario;
    protected Lapso $lapso;
    protected Corte $corte;
    protected CargaAcademica $cargaNumerica;
    protected CargaAcademica $cargaLiteral;
    protected CargaAcademica $otraCarga;
    protected Grado $grado;
    protected Seccion $seccion;
    protected Seccion $otraSeccion;
    protected Inscripcion $inscripcion1;
    protected Inscripcion $inscripcion2;
    protected Inscripcion $inscripcionInactiva;
    protected Inscripcion $inscripcionOtraSeccion;
    protected TipoDocumento $tipoDoc;
    protected Genero $genero;
    protected Localidad $localidad;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->tipoDoc = TipoDocumento::create(['nombre' => 'V', 'status' => true]);
        $this->genero = Genero::create(['genero' => 'Femenino', 'status' => true]);
        $pais = Pais::create(['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => true]);
        $estado = Estado::create(['nombre_estado' => 'Lara', 'pais_id' => $pais->id, 'status' => true]);
        $municipio = Municipio::create(['nombre_municipio' => 'Iribarren', 'estado_id' => $estado->id, 'status' => true]);
        $this->localidad = Localidad::create(['nombre_localidad' => 'Catedral', 'municipio_id' => $municipio->id, 'status' => true]);

        $this->anio = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        ConfiguracionEvaluacion::create([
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

        // Escala literal A-E (misma de EscalaLiteralSeeder de Stephania)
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

        $this->calendario = CalendarioAcademico::create([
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

        [$this->docenteUser, $this->docente] = $this->crearDocente('Carlos', 'Docente', 'doc1@test.com', '15000001');
        [$this->otroDocenteUser, $this->otroDocente] = $this->crearDocente('Laura', 'Otra', 'doc2@test.com', '15000002');

        $this->grado = Grado::create(['numero_grado' => '1', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $this->seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 2, 'grado_id' => $this->grado->id, 'status' => true]);
        $this->otraSeccion = Seccion::create(['nombre' => 'B', 'cantidad_actual' => 1, 'grado_id' => $this->grado->id, 'status' => true]);

        $gs1 = GradoSeccion::create(['grado_id' => $this->grado->id, 'seccion_id' => $this->seccion->id, 'status' => true]);
        $gs2 = GradoSeccion::create(['grado_id' => $this->grado->id, 'seccion_id' => $this->otraSeccion->id, 'status' => true]);

        $areaMat = AreaFormacion::create(['nombre_area_formacion' => 'Matemática', 'codigo_area' => 101, 'siglas' => 'MAT', 'bloques_semanales' => 4, 'status' => true]);
        $areaOC = AreaFormacion::create(['nombre_area_formacion' => 'Orientación y Convivencia', 'codigo_area' => 109, 'siglas' => 'OYC', 'bloques_semanales' => 2, 'status' => true]);

        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $areaMat->id, 'escala' => 'numerica', 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $areaOC->id, 'escala' => 'literal', 'status' => true]);

        $this->cargaNumerica = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $this->docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $areaMat->id,
            'grado_seccion_id' => $gs1->id,
            'activa' => true,
        ]);

        $this->cargaLiteral = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $this->docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $areaOC->id,
            'grado_seccion_id' => $gs1->id,
            'activa' => true,
        ]);

        $this->otraCarga = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $this->otroDocente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $areaMat->id,
            'grado_seccion_id' => $gs2->id,
            'activa' => true,
        ]);

        $this->lapso = Lapso::create([
            'anio_escolar_id' => $this->anio->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 1,
            'nombre' => 'Lapso 1',
            'fecha_inicio' => now()->subDays(10)->toDateString(),
            'fecha_fin' => now()->addDays(45)->toDateString(),
            'fecha_limite_carga' => now()->addDays(50)->endOfDay(),
            'estado' => EstadoLapso::Abierto,
        ]);

        $this->corte = Corte::create([
            'lapso_id' => $this->lapso->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20.00,
            'nota_minima_corte' => 10.00,
            'fecha_inicio' => now()->subDays(5)->toDateString(),
            'fecha_fin' => now()->addDays(10)->toDateString(),
            'fecha_limite_carga' => now()->addDays(15)->endOfDay(),
            'estado' => EstadoCorte::Abierto,
            'abierto_por_id' => $this->admin->id,
            'abierto_at' => now(),
        ]);

        $this->inscripcion1 = $this->crearInscripcion('Maria', 'Valera', '30000001', $this->seccion->id, 'Activo');
        $this->inscripcion2 = $this->crearInscripcion('Luis', 'Gomez', '30000002', $this->seccion->id, 'Activo');
        $this->inscripcionInactiva = $this->crearInscripcion('Pedro', 'Retirado', '30000003', $this->seccion->id, 'Inactivo');
        $this->inscripcionOtraSeccion = $this->crearInscripcion('Sofia', 'Otra', '30000004', $this->otraSeccion->id, 'Activo');
    }

    private function crearDocente(string $nombre, string $apellido, string $email, string $ced): array
    {
        $persona = Persona::create([
            'primer_nombre' => $nombre,
            'primer_apellido' => $apellido,
            'numero_documento' => $ced,
            'fecha_nacimiento' => '1988-05-05',
            'tipo_documento_id' => $this->tipoDoc->id,
            'genero_id' => $this->genero->id,
            'localidad_id' => $this->localidad->id,
            'email' => $email,
            'status' => true,
        ]);
        $docente = Docente::create(['anio_escolar_id' => $this->anio->id, 'persona_id' => $persona->id, 'status' => true]);
        $user = User::create([
            'name' => "{$nombre} {$apellido}",
            'persona_id' => $persona->id,
            'email' => $email,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Docente',
        ]);
        $user->assignRole('Docente');

        return [$user, $docente];
    }

    private function crearInscripcion(string $nombre, string $apellido, string $ced, int $seccionId, string $status): Inscripcion
    {
        $persona = Persona::create([
            'primer_nombre' => $nombre,
            'primer_apellido' => $apellido,
            'numero_documento' => $ced,
            'fecha_nacimiento' => '2012-03-10',
            'tipo_documento_id' => $this->tipoDoc->id,
            'genero_id' => $this->genero->id,
            'localidad_id' => $this->localidad->id,
            'email' => strtolower($ced) . '@alumno.test',
            'status' => true,
        ]);
        $alumno = Alumno::create(['persona_id' => $persona->id, 'talla_zapato' => '38', 'peso' => 45, 'estatura' => 1.55, 'status' => 'Activo']);

        return Inscripcion::create([
            'anio_escolar_id' => $this->anio->id,
            'alumno_id' => $alumno->id,
            'grado_id' => $this->grado->id,
            'seccion_id' => $seccionId,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => $status,
        ]);
    }

    public function test_tm1_abrir_y_cerrar_corte_congela_notas_y_bloquea_edicion(): void
    {
        CorteNota::create([
            'carga_academica_id' => $this->cargaNumerica->id,
            'corte_id' => $this->corte->id,
            'lapso_id' => $this->lapso->id,
            'inscripcion_id' => $this->inscripcion1->id,
            'nota_corte' => 15,
            'cargado_por_id' => $this->docenteUser->id,
            'cargado_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.cortes.cerrar', [$this->lapso, $this->corte]))
            ->assertSessionHas('success');

        $this->assertSame(EstadoCorte::Cerrado, $this->corte->fresh()->estado);
        $this->assertNotNull(CorteNota::first()->calculado_at);

        // No se puede editar un corte cerrado
        $this->actingAs($this->admin)
            ->put(route('admin.cortes.update', [$this->lapso, $this->corte]), [
                'numero' => 1,
                'nombre' => 'Editado',
                'peso_lapso' => 20,
                'nota_minima_corte' => 10,
                'fecha_limite_carga' => '2026-10-20',
                'estado' => 'abierto',
            ])
            ->assertSessionHasErrors('estado');
    }

    public function test_tm3_numerica_carga_enteros_por_corte_valida_reglas_y_registra_historial(): void
    {
        // Rechaza decimales en nota de corte (solo enteros 1..20)
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'notas' => [['inscripcion_id' => $this->inscripcion1->id, 'nota' => 15.5]],
            ])
            ->assertSessionHasErrors('notas.0.nota');

        // Rechaza fuera de rango (0 y 21)
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'nota' => 0],
                    ['inscripcion_id' => $this->inscripcion2->id, 'nota' => 21],
                ],
            ])
            ->assertSessionHasErrors(['notas.0.nota', 'notas.1.nota']);

        // Rechaza carga de otro docente
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->otraCarga, $this->corte]), [
                'notas' => [['inscripcion_id' => $this->inscripcionOtraSeccion->id, 'nota' => 15]],
            ])
            ->assertSessionHasErrors('notas');

        // Rechaza estudiante inactivo o de otra sección
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripcionInactiva->id, 'nota' => 15],
                    ['inscripcion_id' => $this->inscripcionOtraSeccion->id, 'nota' => 15],
                ],
            ])
            ->assertSessionHasErrors(['notas.0.inscripcion_id', 'notas.1.inscripcion_id']);

        // Carga válida -> crea CorteNota e historial 'creacion'
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'nota' => 15],
                    ['inscripcion_id' => $this->inscripcion2->id, 'nota' => 13],
                ],
            ])
            ->assertSessionHas('success');

        $cn = CorteNota::where('corte_id', $this->corte->id)->where('inscripcion_id', $this->inscripcion1->id)->first();
        $this->assertSame(15, $cn->nota_corte);
        $this->assertSame(1, CalificacionHistorial::where('corte_nota_id', $cn->id)->where('accion', AccionHistorial::Creacion->value)->count());

        // Modificación -> historial 'modificacion' 15 -> 17
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'nota' => 17, 'motivo' => 'Revisión'],
                ],
            ])
            ->assertSessionHas('success');

        $mod = CalificacionHistorial::where('corte_nota_id', $cn->id)->where('accion', AccionHistorial::Modificacion->value)->first();
        $this->assertNotNull($mod);
        $this->assertEquals(15, (int) $mod->nota_anterior);
        $this->assertEquals(17, (int) $mod->nota_nueva);
    }

    public function test_tm3_cualitativa_carga_letra_por_lapso_desde_escala_literals(): void
    {
        // Rechaza letra inexistente ('Z')
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_literal', [$this->cargaLiteral, $this->lapso]), [
                'notas' => [['inscripcion_id' => $this->inscripcion1->id, 'literal' => 'Z']],
            ])
            ->assertSessionHasErrors('notas.0.literal');

        // Carga letra 'D' -> guarda en calificacions y crea historial
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_literal', [$this->cargaLiteral, $this->lapso]), [
                'notas' => [['inscripcion_id' => $this->inscripcion1->id, 'literal' => 'D']],
            ])
            ->assertSessionHas('success');

        $calif = Calificacion::where('carga_academica_id', $this->cargaLiteral->id)
            ->where('lapso_id', $this->lapso->id)
            ->where('inscripcion_id', $this->inscripcion1->id)
            ->first();
        $this->assertNotNull($calif);
        $this->assertSame('D', $calif->literal);

        // Actualiza letra D -> C y verifica historial
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_literal', [$this->cargaLiteral, $this->lapso]), [
                'notas' => [['inscripcion_id' => $this->inscripcion1->id, 'literal' => 'C']],
            ])
            ->assertSessionHas('success');

        $hist = CalificacionHistorial::where('calificacion_id', $calif->id)
            ->where('accion', AccionHistorial::Modificacion->value)
            ->first();
        $this->assertSame('D', $hist->literal_anterior);
        $this->assertSame('C', $hist->literal_nueva);
    }

    public function test_cerrar_corte_abre_automaticamente_el_siguiente_y_cronograma_sincroniza_por_fechas(): void
    {
        $corte2 = Corte::create([
            'lapso_id' => $this->lapso->id,
            'numero' => 2,
            'nombre' => 'Corte 2',
            'peso_lapso' => 20.00,
            'nota_minima_corte' => 10.00,
            'fecha_inicio' => now()->addDays(16)->toDateString(),
            'fecha_fin' => now()->addDays(35)->toDateString(),
            'fecha_limite_carga' => now()->addDays(35)->endOfDay(),
            'estado' => EstadoCorte::Planificado,
        ]);

        // En Carga de Notas no aparece Corte 2 porque está Planificado
        $this->actingAs($this->docenteUser)
            ->get(route('admin.calificaciones.index', ['carga_id' => $this->cargaNumerica->id]))
            ->assertOk()
            ->assertSee('Corte 1')
            ->assertDontSee('Corte 2');

        // Al cerrar Corte 1, Corte 2 se abre automáticamente
        $this->actingAs($this->admin)
            ->post(route('admin.cortes.cerrar', [$this->lapso, $this->corte]))
            ->assertSessionHas('success');

        $this->assertSame(EstadoCorte::Cerrado, $this->corte->fresh()->estado);
        $this->assertSame(EstadoCorte::Abierto, $corte2->fresh()->estado);

        // Sincronización automática por fecha: si avanzamos al día posterior al vencimiento de Corte 2 -> cierra Corte 2
        $sync = new SincronizacionCronogramaService();
        $res = $sync->sincronizar($this->anio, $this->admin, Carbon::parse($corte2->fecha_limite_carga)->addDay(), true);
        $this->assertGreaterThanOrEqual(1, $res['cortes_cerrados']);
        $this->assertSame(EstadoCorte::Cerrado, $corte2->fresh()->estado);
    }

    public function test_orientacion_con_fila_duplicada_y_grupo_estable_son_cualitativos(): void
    {
        // Simula la fila legada duplicada con escala 'numerica' para Orientación y Convivencia
        GradoAreaFormacion::create([
            'grado_id' => $this->grado->id,
            'area_formacion_id' => $this->cargaLiteral->area_formacion_id,
            'escala' => 'numerica',
            'status' => true,
        ]);

        $svc = new CargaNotasService();
        $this->assertTrue($svc->esCargaCualitativa($this->cargaLiteral));

        // Grupo Estable (Ajedrez)
        $grupo = GrupoEstable::create(['codigo' => 'AP-02', 'nombre_grupo_estable' => 'Ajedrez', 'status' => true]);
        $cargaGrupo = CargaAcademica::create([
            'calendario_academico_id' => $this->calendario->id,
            'docente_id' => $this->docente->id,
            'tipo' => TipoAsignacionNota::GrupoEstable,
            'area_formacion_id' => null,
            'grado_seccion_id' => null,
            'grupo_estable_id' => $grupo->id,
            'activa' => true,
        ]);

        $this->assertTrue($svc->esCargaCualitativa($cargaGrupo));

        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_literal', [$cargaGrupo, $this->lapso]), [
                'notas' => [['inscripcion_id' => $this->inscripcion1->id, 'literal' => 'B']],
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('calificacions', [
            'carga_academica_id' => $cargaGrupo->id,
            'lapso_id' => $this->lapso->id,
            'inscripcion_id' => $this->inscripcion1->id,
            'literal' => 'B',
        ]);
    }

    public function test_clases_impartidas_e_inasistencias_opcionales_en_corte_y_cualitativa(): void
    {
        // Rechaza inasistencias > 0 sin indicar clases_impartidas
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'notas' => [['inscripcion_id' => $this->inscripcion1->id, 'nota' => 15, 'inasistencias' => 2]],
            ])
            ->assertSessionHasErrors('clases_impartidas');

        // Rechaza inasistencias mayores a clases_impartidas
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'clases_impartidas' => 5,
                'notas' => [['inscripcion_id' => $this->inscripcion1->id, 'nota' => 15, 'inasistencias' => 6]],
            ])
            ->assertSessionHasErrors('notas.0.inasistencias');

        // Carga válida: Est 1 con 2 inasistencias de 10 clases; Est 2 sin inasistencias (vacío)
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'clases_impartidas' => 10,
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'nota' => 15, 'inasistencias' => 2],
                    ['inscripcion_id' => $this->inscripcion2->id, 'nota' => 18, 'inasistencias' => ''],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('carga_lapsos', [
            'carga_academica_id' => $this->cargaNumerica->id,
            'lapso_id' => $this->lapso->id,
            'clases_impartidas' => 10,
        ]);

        $cn1 = CorteNota::where('corte_id', $this->corte->id)->where('inscripcion_id', $this->inscripcion1->id)->first();
        $cn2 = CorteNota::where('corte_id', $this->corte->id)->where('inscripcion_id', $this->inscripcion2->id)->first();
        $this->assertSame(2, $cn1->inasistencias);
        $this->assertNull($cn2->inasistencias);

        // En cualitativa: 1 inasistencia de 5 clases = 20.00%; sin inasistencias = null
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_literal', [$this->cargaLiteral, $this->lapso]), [
                'clases_impartidas' => 5,
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'literal' => 'B', 'inasistencias' => 1],
                    ['inscripcion_id' => $this->inscripcion2->id, 'literal' => 'A', 'inasistencias' => ''],
                ],
            ])
            ->assertSessionHas('success');

        $cal1 = Calificacion::where('carga_academica_id', $this->cargaLiteral->id)->where('inscripcion_id', $this->inscripcion1->id)->first();
        $cal2 = Calificacion::where('carga_academica_id', $this->cargaLiteral->id)->where('inscripcion_id', $this->inscripcion2->id)->first();
        $this->assertEquals(20.00, (float) $cal1->porcentaje_inasistencias);
        $this->assertNull($cal2->porcentaje_inasistencias);
    }

        public function test_vacio_se_guarda_como_cero_en_planilla_y_cierre_corte_y_abrir_extender_lapso(): void
    {
        // 1. Planilla con rellenar_vacios_cero=1: Est 1 con 15, Est 2 vacío -> se guarda 0 automático
        $this->actingAs($this->docenteUser)
            ->post(route('admin.calificaciones.guardar_corte', [$this->cargaNumerica, $this->corte]), [
                'rellenar_vacios_cero' => 1,
                'notas' => [
                    ['inscripcion_id' => $this->inscripcion1->id, 'nota' => 15],
                    ['inscripcion_id' => $this->inscripcion2->id, 'nota' => ''],
                ],
            ])
            ->assertSessionHas('success');

        $cn2 = CorteNota::where('corte_id', $this->corte->id)
            ->where('inscripcion_id', $this->inscripcion2->id)
            ->first();
        $this->assertNotNull($cn2);
        $this->assertSame(0, $cn2->nota_corte);

        // 2. Cerrar corte: estudiante de otraCarga sin nota recibe 0 automático al congelar
        $this->actingAs($this->admin)
            ->post(route('admin.cortes.cerrar', [$this->lapso, $this->corte]))
            ->assertSessionHas('success');

        $cnOtra = CorteNota::where('carga_academica_id', $this->otraCarga->id)
            ->where('corte_id', $this->corte->id)
            ->where('inscripcion_id', $this->inscripcionOtraSeccion->id)
            ->first();
        $this->assertNotNull($cnOtra);
        $this->assertSame(0, $cnOtra->nota_corte);

        // 3. Extender lapso abierto
        $nuevaFin = $this->lapso->fecha_fin->copy()->addDays(5)->toDateString();
        $nuevaLim = $this->lapso->fecha_fin->copy()->addDays(10)->toDateString();

        $this->actingAs($this->admin)
            ->post(route('admin.lapsos.extender', $this->lapso), [
                'nueva_fecha_fin' => $nuevaFin,
                'nueva_fecha_limite_carga' => $nuevaLim,
                'extender_ultimo_corte' => 1,
            ])
            ->assertSessionHas('success');

        $this->assertSame($nuevaFin, $this->lapso->fresh()->fecha_fin->toDateString());

        // 4. Botón rápido: abrir lapso 2 planificado abre también su Corte 1
        $inicioL2 = $this->lapso->fecha_fin->copy()->addDays(15)->toDateString();
        $finL2 = $this->lapso->fecha_fin->copy()->addDays(60)->toDateString();

        $lapso2 = Lapso::create([
            'anio_escolar_id' => $this->anio->id,
            'calendario_academico_id' => $this->calendario->id,
            'numero' => 2,
            'nombre' => 'Lapso 2',
            'fecha_inicio' => $inicioL2,
            'fecha_fin' => $finL2,
            'fecha_limite_carga' => Carbon::parse($finL2)->addDays(5)->endOfDay(),
            'estado' => EstadoLapso::Planificado,
        ]);
        $corteL2 = Corte::create([
            'lapso_id' => $lapso2->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20,
            'nota_minima_corte' => 10,
            'fecha_inicio' => $inicioL2,
            'fecha_fin' => Carbon::parse($inicioL2)->addDays(15)->toDateString(),
            'fecha_limite_carga' => Carbon::parse($inicioL2)->addDays(17)->endOfDay(),
            'estado' => EstadoCorte::Planificado,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.lapsos.abrir', $lapso2))
            ->assertSessionHas('success');

        $this->assertSame(EstadoLapso::Abierto, $lapso2->fresh()->estado);
        $this->assertSame(EstadoCorte::Abierto, $corteL2->fresh()->estado);
    }
}
