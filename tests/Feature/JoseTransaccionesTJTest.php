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
use App\Models\Calificacion;
use App\Models\CalificacionHistorial;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\ConversionRegla;
use App\Models\ConversionReglaOrigen;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\Docente;
use App\Models\Estado;
use App\Models\Exoneracion;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\GradoSeccion;
use App\Models\Inscripcion;
use App\Models\InscripcionProsecucion;
use App\Models\Lapso;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\NotaCertificada;
use App\Models\NotaLapso;
use App\Models\NotaLapsoHistorial;
use App\Models\Pais;
use App\Models\Pensum;
use App\Models\Persona;
use App\Models\PromocionAnual;
use App\Models\ProsecucionArea;
use App\Models\Reparacion;
use App\Models\Seccion;
use App\Models\SolicitudCorreccion;
use App\Models\TipoDocumento;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class JoseTransaccionesTJTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $subdirectora;
    protected User $docenteUser;
    protected User $otroDocenteUser;
    protected Docente $docente;
    protected Docente $otroDocente;
    protected AnioEscolar $anioActivo;
    protected AnioEscolar $anioCerrado;
    protected Pensum $pensum31059;
    protected Pensum $pensum31060;
    protected Grado $grado;
    protected Seccion $seccion;
    protected GradoSeccion $gradoSeccion;
    protected Lapso $lapsoCerrado;
    protected Lapso $lapsoAbierto;
    protected Corte $corteCerrado;
    protected Corte $corteAbierto;
    protected AreaFormacion $areaCA;
    protected AreaFormacion $areaAP;
    protected AreaFormacion $areaGHC;
    protected AreaFormacion $areaPGCRP;
    protected AreaFormacion $areaLL;
    protected AreaFormacion $areaGHSN;
    protected AreaFormacion $areaFisica;
    protected CargaAcademica $cargaCA;
    protected CargaAcademica $cargaOtroDocente;
    protected Inscripcion $inscripcion;
    protected TipoDocumento $tipoDoc;
    protected Genero $genero;
    protected Localidad $localidad;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->tipoDoc = TipoDocumento::create(['nombre' => 'V', 'status' => true]);
        $this->genero = Genero::create(['genero' => 'Masculino', 'status' => true]);
        $pais = Pais::create(['nameES' => 'Venezuela', 'iso2' => 'VE', 'status' => true]);
        $estado = Estado::create(['nombre_estado' => 'Lara', 'pais_id' => $pais->id, 'status' => true]);
        $municipio = Municipio::create(['nombre_municipio' => 'Iribarren', 'estado_id' => $estado->id, 'status' => true]);
        $this->localidad = Localidad::create(['nombre_localidad' => 'Catedral', 'municipio_id' => $municipio->id, 'status' => true]);

        $this->anioCerrado = AnioEscolar::create([
            'inicio_anio_escolar' => '2025-09-15',
            'cierre_anio_escolar' => '2026-07-31',
            'status' => 'Inactivo',
        ]);

        $this->anioActivo = AnioEscolar::create([
            'inicio_anio_escolar' => '2026-09-15',
            'cierre_anio_escolar' => '2027-07-31',
            'status' => 'Activo',
        ]);

        ConfiguracionEvaluacion::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'nota_minima' => 1,
            'nota_maxima' => 20,
            'nota_aprobatoria' => 10,
            'regla_redondeo' => 'half_up',
            'porcentaje_alerta_reprobados' => 30.00,
            'max_lapsos' => 3,
            'momentos_quedada' => 4,
            'max_areas_pendientes' => 2,
        ]);

        $calendario = CalendarioAcademico::create([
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

        $this->subdirectora = User::factory()->create([
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Subdirectora',
        ]);
        $this->subdirectora->assignRole('Subdirectora');

        [$this->docenteUser, $this->docente] = $this->crearDocente('Juan', 'Docente', 'doc1_tj@test.com', '20000001');
        [$this->otroDocenteUser, $this->otroDocente] = $this->crearDocente('Maria', 'Otra', 'doc2_tj@test.com', '20000002');

        $this->pensum31059 = Pensum::create([
            'codigo' => '31059',
            'nombre' => 'Educación Media General',
            'anio_inicio' => 2017,
            'status' => true,
        ]);
        $this->pensum31060 = Pensum::create([
            'codigo' => '31060',
            'nombre' => 'Ciencia y Tecnología',
            'anio_inicio' => 2024,
            'status' => false,
        ]);

        $this->grado = Grado::create([
            'numero_grado' => '1',
            'capacidad_max' => 35,
            'min_seccion' => 1,
            'max_seccion' => 4,
            'status' => true,
        ]);

        $this->seccion = Seccion::create([
            'nombre' => 'A',
            'cantidad_actual' => 1,
            'grado_id' => $this->grado->id,
            'pensum_id' => $this->pensum31059->id,
            'status' => true,
        ]);

        $this->gradoSeccion = GradoSeccion::create([
            'grado_id' => $this->grado->id,
            'seccion_id' => $this->seccion->id,
            'status' => true,
        ]);

        $this->lapsoCerrado = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'numero' => 1,
            'nombre' => 'Primer Lapso',
            'fecha_inicio' => '2026-09-16',
            'fecha_fin' => '2026-12-15',
            'fecha_limite_carga' => '2026-12-16',
            'estado' => EstadoLapso::Cerrado,
        ]);

        $this->lapsoAbierto = Lapso::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'numero' => 2,
            'nombre' => 'Segundo Lapso',
            'fecha_inicio' => '2027-01-08',
            'fecha_fin' => '2027-03-31',
            'fecha_limite_carga' => '2027-04-02',
            'estado' => EstadoLapso::Abierto,
        ]);

        $this->corteCerrado = Corte::create([
            'lapso_id' => $this->lapsoCerrado->id,
            'numero' => 1,
            'nombre' => 'Corte 1',
            'peso_lapso' => 20,
            'nota_minima_corte' => 10,
            'fecha_inicio' => '2026-09-16',
            'fecha_fin' => '2026-10-15',
            'fecha_limite_carga' => '2026-10-16',
            'estado' => EstadoCorte::Cerrado,
        ]);

        $this->corteAbierto = Corte::create([
            'lapso_id' => $this->lapsoAbierto->id,
            'numero' => 1,
            'nombre' => 'Corte 1 L2',
            'peso_lapso' => 20,
            'nota_minima_corte' => 10,
            'fecha_inicio' => '2027-01-08',
            'fecha_fin' => '2027-02-01',
            'fecha_limite_carga' => '2027-02-02',
            'estado' => EstadoCorte::Abierto,
        ]);

        $this->areaCA = AreaFormacion::create(['nombre_area_formacion' => 'Castellano', 'codigo_area' => 1, 'siglas' => 'CA', 'bloques_semanales' => 4, 'status' => true]);
        $this->areaAP = AreaFormacion::create(['nombre_area_formacion' => 'Arte y Patrimonio', 'codigo_area' => 2, 'siglas' => 'AP', 'bloques_semanales' => 4, 'status' => true]);
        $this->areaGHC = AreaFormacion::create(['nombre_area_formacion' => 'GHC', 'codigo_area' => 8, 'siglas' => 'GHC', 'bloques_semanales' => 6, 'status' => true]);
        $this->areaPGCRP = AreaFormacion::create(['nombre_area_formacion' => 'PGCRP', 'codigo_area' => 14, 'siglas' => 'PGCRP', 'bloques_semanales' => 4, 'status' => true]);
        $this->areaLL = AreaFormacion::create(['nombre_area_formacion' => 'Lengua y Literatura', 'codigo_area' => 15, 'siglas' => 'LL', 'bloques_semanales' => 4, 'status' => true]);
        $this->areaGHSN = AreaFormacion::create(['nombre_area_formacion' => 'GHSN', 'codigo_area' => 19, 'siglas' => 'GHSN', 'bloques_semanales' => 4, 'status' => true]);
        $this->areaFisica = AreaFormacion::create(['nombre_area_formacion' => 'Física', 'codigo_area' => 10, 'siglas' => 'FI', 'bloques_semanales' => 4, 'status' => true]);

        foreach ([$this->areaCA, $this->areaAP, $this->areaGHC, $this->areaPGCRP] as $i => $area) {
            GradoAreaFormacion::create([
                'pensum_id' => $this->pensum31059->id,
                'grado_id' => $this->grado->id,
                'area_formacion_id' => $area->id,
                'escala' => $area->id === $this->areaPGCRP->id ? 'literal' : 'numerica',
                'nota_aprobatoria' => 10,
                'orden' => $i + 1,
                'status' => true,
            ]);
        }

        $this->cargaCA = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $this->docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $this->areaCA->id,
            'grado_seccion_id' => $this->gradoSeccion->id,
            'activa' => true,
        ]);

        $this->cargaOtroDocente = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $this->otroDocente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $this->areaAP->id,
            'grado_seccion_id' => $this->gradoSeccion->id,
            'activa' => true,
        ]);

        $this->inscripcion = $this->crearInscripcion('Pedro', 'Pérez', '30000001');
    }

    public function test_tj1_docente_solicita_y_control_de_estudios_aprueba_correccion_actualizando_historiales(): void
    {
        $corteNota = CorteNota::create([
            'carga_academica_id' => $this->cargaCA->id,
            'corte_id' => $this->corteCerrado->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'inscripcion_id' => $this->inscripcion->id,
            'nota_corte' => 12,
        ]);

        $calif = Calificacion::create([
            'carga_academica_id' => $this->cargaCA->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'inscripcion_id' => $this->inscripcion->id,
            'nota_calculada' => 12,
            'nota' => 12,
        ]);

        $notaLapso = NotaLapso::create([
            'inscripcion_id' => $this->inscripcion->id,
            'area_formacion_id' => $this->areaCA->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'calificacion_id' => $calif->id,
            'nota_lapso' => 12,
            'nota_definitiva' => 12,
            'aprobada' => true,
        ]);

        // Docente solicita corrección sobre su corte cerrado
        $resp = $this->actingAs($this->docenteUser)->post(route('admin.solicitud-correcciones.store'), [
            'corte_nota_id' => $corteNota->id,
            'nota_nueva' => 16,
            'motivo' => 'Error de transcripción en evaluación',
        ]);
        $resp->assertRedirect(route('admin.solicitud-correcciones.index'));

        $sol = SolicitudCorreccion::firstOrFail();
        $this->assertEquals(SolicitudCorreccion::ESTADO_PENDIENTE, $sol->estado);

        // Docente no puede resolver
        $this->actingAs($this->docenteUser)
            ->post(route('admin.solicitud-correcciones.resolver', $sol), ['decision' => 'aprobada'])
            ->assertStatus(403);

        // Admin aprueba -> actualiza CorteNota, Calificacion, NotaLapso y ambos historiales
        $res = $this->actingAs($this->admin)->post(route('admin.solicitud-correcciones.resolver', $sol), [
            'decision' => 'aprobada',
            'comentario_resolucion' => 'Verificada planilla física',
        ]);
        $res->assertRedirect(route('admin.solicitud-correcciones.index'));

        $this->assertEquals(16, $corteNota->fresh()->nota_corte);
        $this->assertEquals(16, $calif->fresh()->nota);
        $this->assertEquals(16, $notaLapso->fresh()->nota_lapso);

        $this->assertDatabaseHas('calificacion_historials', [
            'corte_nota_id' => $corteNota->id,
            'solicitud_correccion_id' => $sol->id,
            'nota_anterior' => 12,
            'nota_nueva' => 16,
        ]);
        $this->assertDatabaseHas('nota_lapso_historials', [
            'nota_lapso_id' => $notaLapso->id,
            'solicitud_correccion_id' => $sol->id,
            'nota_anterior' => 12,
            'nota_nueva' => 16,
        ]);
    }

    public function test_tj1_rechaza_corte_abierto_ambos_ids_o_autoaprobacion(): void
    {
        $corteNotaAbierto = CorteNota::create([
            'carga_academica_id' => $this->cargaCA->id,
            'corte_id' => $this->corteAbierto->id,
            'lapso_id' => $this->lapsoAbierto->id,
            'inscripcion_id' => $this->inscripcion->id,
            'nota_corte' => 11,
        ]);

        // Rechaza corte abierto
        $this->actingAs($this->docenteUser)->post(route('admin.solicitud-correcciones.store'), [
            'corte_nota_id' => $corteNotaAbierto->id,
            'nota_nueva' => 15,
            'motivo' => 'Intento en corte abierto',
        ])->assertSessionHas('error');

        $corteNotaCerrado = CorteNota::create([
            'carga_academica_id' => $this->cargaCA->id,
            'corte_id' => $this->corteCerrado->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'inscripcion_id' => $this->inscripcion->id,
            'nota_corte' => 10,
        ]);

        // Docente no puede pedir corrección en carga ajena
        $cnAjena = CorteNota::create([
            'carga_academica_id' => $this->cargaOtroDocente->id,
            'corte_id' => $this->corteCerrado->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'inscripcion_id' => $this->inscripcion->id,
            'nota_corte' => 10,
        ]);
        $this->actingAs($this->docenteUser)->post(route('admin.solicitud-correcciones.store'), [
            'corte_nota_id' => $cnAjena->id,
            'nota_nueva' => 14,
            'motivo' => 'Intento en carga de otro docente',
        ])->assertSessionHas('error');

        // Admin solicita -> mismo Admin intenta aprobar -> bloqueado
        $this->actingAs($this->admin)->post(route('admin.solicitud-correcciones.store'), [
            'corte_nota_id' => $corteNotaCerrado->id,
            'nota_nueva' => 14,
            'motivo' => 'Solicitud administrativa',
        ]);
        $sol = SolicitudCorreccion::firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.solicitud-correcciones.resolver', $sol), [
            'decision' => 'aprobada',
        ])->assertSessionHas('error');
        $this->assertEquals(SolicitudCorreccion::ESTADO_PENDIENTE, $sol->fresh()->estado);
    }

    public function test_tj2_exoneracion_lapso_completo_exige_doble_validacion_rf10_y_marca_calificaciones(): void
    {
        $calif = Calificacion::create([
            'carga_academica_id' => $this->cargaCA->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'inscripcion_id' => $this->inscripcion->id,
            'nota' => 10,
        ]);

        // Solicitar lapso completo (area_formacion_id = null)
        $this->actingAs($this->admin)->post(route('admin.exoneraciones.store'), [
            'inscripcion_id' => $this->inscripcion->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'area_formacion_id' => '',
            'motivo' => 'Reposo hospitalario prolongado certificado',
        ])->assertRedirect(route('admin.exoneraciones.index'));

        $exo = Exoneracion::firstOrFail();

        // Duplicado en el mismo lapso para el mismo estudiante debe fallar
        $this->actingAs($this->admin)->post(route('admin.exoneraciones.store'), [
            'inscripcion_id' => $this->inscripcion->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'motivo' => 'Segunda solicitud en el mismo lapso',
        ])->assertSessionHas('error');

        // Rechazar una exoneración de lapso completo por el mismo solicitante SÍ debe permitirse
        $this->actingAs($this->admin)->post(route('admin.exoneraciones.validar', $exo), [
            'decision' => 'rechazada',
            'observacion_validacion' => 'Rechazada por falta de soporte',
        ])->assertRedirect(route('admin.exoneraciones.index'));
        $this->assertEquals(Exoneracion::ESTADO_RECHAZADA, $exo->fresh()->estado);

        // Creamos nueva solicitud de lapso completo para probar validación RF-10 por segunda persona
        $exo->delete();
        $this->actingAs($this->admin)->post(route('admin.exoneraciones.store'), [
            'inscripcion_id' => $this->inscripcion->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'area_formacion_id' => '',
            'motivo' => 'Reposo hospitalario prolongado certificado',
        ])->assertRedirect(route('admin.exoneraciones.index'));
        $exo = Exoneracion::firstOrFail();

        // El mismo usuario que solicitó no puede validar (aprobar) lapso completo (RF-10)
        $this->actingAs($this->admin)->post(route('admin.exoneraciones.validar', $exo), [
            'decision' => 'validada',
        ])->assertSessionHas('error');
        $this->assertEquals(Exoneracion::ESTADO_SOLICITADA, $exo->fresh()->estado);

        // Segunda persona (Subdirectora) sí valida
        $this->actingAs($this->subdirectora)->post(route('admin.exoneraciones.validar', $exo), [
            'decision' => 'validada',
            'observacion_validacion' => 'Soporte validado',
        ])->assertRedirect(route('admin.exoneraciones.index'));

        // Aplicar marca calificaciones con exoneracion_id
        $this->actingAs($this->admin)->post(route('admin.exoneraciones.aplicar', $exo))
            ->assertRedirect(route('admin.exoneraciones.index'));

        $this->assertEquals(Exoneracion::ESTADO_APLICADA, $exo->fresh()->estado);
        $this->assertEquals($exo->id, $calif->fresh()->exoneracion_id);
    }

    public function test_tj3_resultado_anual_max_2_quedadas_y_4_momentos(): void
    {
        $inscReprobada = $this->crearInscripcion('Carlos', 'Rivas', '30000002');
        $areas = [$this->areaCA, $this->areaAP, $this->areaGHC];

        // 3 áreas reprobadas (< 10) -> pierde el año (> 2 quedadas)
        foreach ($areas as $area) {
            NotaLapso::create([
                'inscripcion_id' => $inscReprobada->id,
                'area_formacion_id' => $area->id,
                'lapso_id' => $this->lapsoAbierto->id,
                'nota_lapso' => 7,
                'nota_definitiva' => 7,
                'aprobada' => false,
            ]);
        }

        // Estudiante con 1 sola área quedada
        foreach ([$this->areaCA->id => 15, $this->areaAP->id => 14, $this->areaGHC->id => 8] as $areaId => $nota) {
            NotaLapso::create([
                'inscripcion_id' => $this->inscripcion->id,
                'area_formacion_id' => $areaId,
                'lapso_id' => $this->lapsoAbierto->id,
                'nota_lapso' => $nota,
                'nota_definitiva' => $nota,
                'aprobada' => $nota >= 10,
            ]);
        }

        $this->actingAs($this->admin)->post(route('admin.resultado-anual.procesar'), [
            'seccion_id' => $this->seccion->id,
        ])->assertRedirect(route('admin.resultado-anual.index', ['seccion_id' => $this->seccion->id]));

        $this->assertDatabaseHas('promocion_anuals', [
            'inscripcion_id' => $inscReprobada->id,
            'estatus' => PromocionAnual::ESTATUS_REPROBADO,
        ]);
        $this->assertDatabaseHas('promocion_anuals', [
            'inscripcion_id' => $this->inscripcion->id,
            'estatus' => PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE,
        ]);

        // Registrar momento obligatorio en área quedada del estudiante con 1 quedada hasta agotar jun (4to momento)
        $paQuedada = ProsecucionArea::where('inscripcion_id', $this->inscripcion->id)
            ->where('condicion', ProsecucionArea::CONDICION_QUEDADA)
            ->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.resultado-anual.momento'), [
            'prosecucion_area_id' => $paQuedada->id,
            'momento' => 'jun',
            'nota_resultado' => 8,
            'carga_academica_id' => $this->cargaCA->id,
        ])->assertSessionHas('success');

        $this->assertEquals(ProsecucionArea::CONDICION_REPROBADA, $paQuedada->fresh()->condicion);
        $this->assertEquals('jun', $paQuedada->fresh()->momento);
        $this->assertEquals(PromocionAnual::ESTATUS_REPROBADO, PromocionAnual::where('inscripcion_id', $this->inscripcion->id)->value('estatus'));

        // Si en cambio el estudiante tiene 1 quedada y la aprueba en OCT, ambos listados (PromocionAnual y ProsecucionArea) pasan a promovido
        $inscAprobadaMomento = $this->crearInscripcion('Elena', 'Mendoza', '30000003');
        foreach ([$this->areaCA->id => 14, $this->areaAP->id => 12, $this->areaGHC->id => 8] as $areaId => $nota) {
            NotaLapso::create([
                'inscripcion_id' => $inscAprobadaMomento->id,
                'area_formacion_id' => $areaId,
                'lapso_id' => $this->lapsoAbierto->id,
                'nota_lapso' => $nota,
                'nota_definitiva' => $nota,
                'aprobada' => $nota >= 10,
            ]);
        }

        $this->actingAs($this->admin)->post(route('admin.resultado-anual.procesar'), [
            'seccion_id' => $this->seccion->id,
        ]);

        $paElena = ProsecucionArea::where('inscripcion_id', $inscAprobadaMomento->id)
            ->where('condicion', ProsecucionArea::CONDICION_QUEDADA)
            ->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.resultado-anual.momento'), [
            'prosecucion_area_id' => $paElena->id,
            'momento' => 'oct',
            'nota_resultado' => 14,
            'carga_academica_id' => $this->cargaCA->id,
        ])->assertSessionHas('success');

        $promElena = PromocionAnual::where('inscripcion_id', $inscAprobadaMomento->id)->firstOrFail();
        $this->assertEquals(PromocionAnual::ESTATUS_PROMOVIDO, $promElena->estatus);
        $this->assertEquals(3, $promElena->areas_aprobadas);
        $this->assertEquals(0, $promElena->areas_reprobadas);
    }

    public function test_tj4_conversion_de_notas_y_nota_certificada_circular_01(): void
    {
        // Reglas de 31059 -> 31060 en 1er Año:
        // 1) Directa: CA -> LL
        $rDirecta = ConversionRegla::create([
            'pensum_origen_id' => $this->pensum31059->id,
            'pensum_destino_id' => $this->pensum31060->id,
            'grado_destino_id' => $this->grado->id,
            'area_destino_id' => $this->areaLL->id,
            'tipo_regla' => 'directa',
            'status' => true,
        ]);
        ConversionReglaOrigen::create(['conversion_regla_id' => $rDirecta->id, 'grado_origen_id' => $this->grado->id, 'area_origen_id' => $this->areaCA->id]);

        // 2) Promedio: AP (15) + GHC (16) -> GHSN (15.5 -> 16)
        $rProm = ConversionRegla::create([
            'pensum_origen_id' => $this->pensum31059->id,
            'pensum_destino_id' => $this->pensum31060->id,
            'grado_destino_id' => $this->grado->id,
            'area_destino_id' => $this->areaGHSN->id,
            'tipo_regla' => 'promedio',
            'status' => true,
        ]);
        ConversionReglaOrigen::create(['conversion_regla_id' => $rProm->id, 'grado_origen_id' => $this->grado->id, 'area_origen_id' => $this->areaAP->id]);
        ConversionReglaOrigen::create(['conversion_regla_id' => $rProm->id, 'grado_origen_id' => $this->grado->id, 'area_origen_id' => $this->areaGHC->id]);

        // 3) Exonerada: Física -> EX
        ConversionRegla::create([
            'pensum_origen_id' => $this->pensum31059->id,
            'pensum_destino_id' => $this->pensum31060->id,
            'grado_destino_id' => $this->grado->id,
            'area_destino_id' => $this->areaFisica->id,
            'tipo_regla' => 'exonerada',
            'status' => true,
        ]);

        // 4) No se toma en cuenta: PGCRP
        $rNoCuenta = ConversionRegla::create([
            'pensum_origen_id' => $this->pensum31059->id,
            'pensum_destino_id' => $this->pensum31060->id,
            'grado_destino_id' => $this->grado->id,
            'area_destino_id' => null,
            'tipo_regla' => 'no_cuenta',
            'status' => true,
        ]);
        ConversionReglaOrigen::create(['conversion_regla_id' => $rNoCuenta->id, 'grado_origen_id' => $this->grado->id, 'area_origen_id' => $this->areaPGCRP->id]);

        // Notas del estudiante: CA=18 (final), AP=15 (final), GHC=16 (revisión del 2026-11-15), PGCRP='A'
        NotaLapso::create([
            'inscripcion_id' => $this->inscripcion->id,
            'area_formacion_id' => $this->areaCA->id,
            'lapso_id' => $this->lapsoAbierto->id,
            'nota_lapso' => 18,
            'nota_definitiva' => 18,
            'aprobada' => true,
            'registrada_at' => '2026-11-10',
        ]);
        NotaLapso::create([
            'inscripcion_id' => $this->inscripcion->id,
            'area_formacion_id' => $this->areaAP->id,
            'lapso_id' => $this->lapsoAbierto->id,
            'nota_lapso' => 15,
            'nota_definitiva' => 15,
            'aprobada' => true,
            'registrada_at' => '2026-11-10',
        ]);
        Reparacion::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'inscripcion_id' => $this->inscripcion->id,
            'area_formacion_id' => $this->areaGHC->id,
            'nota_definitiva_previa' => 8,
            'nota_reparacion' => 16,
            'estado' => 'aprobada',
            'fecha_evaluacion' => '2026-11-15',
        ]);

        $this->actingAs($this->admin)->post(route('admin.nota-certificadas.generar'), [
            'inscripcion_id' => $this->inscripcion->id,
            'pensum_origen_id' => $this->pensum31059->id,
            'pensum_destino_id' => $this->pensum31060->id,
        ])->assertRedirect(route('admin.nota-certificadas.index', ['pensum_destino_id' => $this->pensum31060->id]));

        // Directa: LL = 18, final
        $this->assertDatabaseHas('nota_certificadas', [
            'inscripcion_id' => $this->inscripcion->id,
            'area_formacion_id' => $this->areaLL->id,
            'nota_certificada' => 18,
            'tipo_evaluacion_original' => 'final',
        ]);

        // Promedio: GHSN = 16, conserva tipo revision y fecha original
        $ncGhsn = NotaCertificada::where('inscripcion_id', $this->inscripcion->id)
            ->where('area_formacion_id', $this->areaGHSN->id)
            ->firstOrFail();
        $this->assertEquals(16, $ncGhsn->nota_certificada);
        $this->assertEquals('revision', $ncGhsn->tipo_evaluacion_original);
        $this->assertEquals('2026-11-15', $ncGhsn->fecha_evaluacion_original?->toDateString());

        // Exonerada: Física = EX sin nota
        $this->assertDatabaseHas('nota_certificadas', [
            'inscripcion_id' => $this->inscripcion->id,
            'area_formacion_id' => $this->areaFisica->id,
            'tipo_resultado' => NotaCertificada::TIPO_EXONERADA,
            'literal_certificado' => 'EX',
            'nota_certificada' => null,
        ]);

        // No cuenta: PGCRP no pasa
        $this->assertDatabaseMissing('nota_certificadas', [
            'inscripcion_id' => $this->inscripcion->id,
            'area_formacion_id' => $this->areaPGCRP->id,
        ]);
    }

    public function test_anio_solo_lectura_bloquea_tj1_tj2_tj3_tj4(): void
    {
        $session = ['anio_escolar_id' => $this->anioCerrado->id];

        $corteNota = CorteNota::create([
            'carga_academica_id' => $this->cargaCA->id,
            'corte_id' => $this->corteCerrado->id,
            'lapso_id' => $this->lapsoCerrado->id,
            'inscripcion_id' => $this->inscripcion->id,
            'nota_corte' => 12,
        ]);

        // El middleware SoloLecturaAnioEscolar bloquea con 403 cualquier POST en año de solo lectura
        $this->actingAs($this->admin)->withSession($session)
            ->post(route('admin.solicitud-correcciones.store'), [
                'corte_nota_id' => $corteNota->id,
                'nota_nueva' => 14,
                'motivo' => 'Prueba solo lectura',
            ])->assertStatus(403);

        $this->actingAs($this->admin)->withSession($session)
            ->post(route('admin.exoneraciones.store'), [
                'inscripcion_id' => $this->inscripcion->id,
                'lapso_id' => $this->lapsoCerrado->id,
                'motivo' => 'Prueba solo lectura',
            ])->assertStatus(403);

        $this->actingAs($this->admin)->withSession($session)
            ->post(route('admin.resultado-anual.procesar'), [
                'seccion_id' => $this->seccion->id,
            ])->assertStatus(403);

        $this->actingAs($this->admin)->withSession($session)
            ->post(route('admin.nota-certificadas.generar'), [
                'inscripcion_id' => $this->inscripcion->id,
                'pensum_destino_id' => $this->pensum31060->id,
            ])->assertStatus(403);
    }

    public function test_pantallas_tj1_tj2_tj3_tj4_y_malla_cargan_con_codigo_200(): void
    {
        $this->actingAs($this->admin)->get(route('admin.pensums.malla', $this->pensum31059))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.malla-curricular.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.solicitud-correcciones.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.exoneraciones.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.resultado-anual.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.nota-certificadas.index'))->assertOk();
    }

    private function crearDocente(string $nombre, string $apellido, string $email, string $doc): array
    {
        $user = User::factory()->create([
            'name' => "{$nombre} {$apellido}",
            'email' => $email,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Docente',
        ]);
        $user->assignRole('Docente');

        $persona = Persona::create([
            'primer_nombre' => $nombre,
            'primer_apellido' => $apellido,
            'tipo_documento_id' => $this->tipoDoc->id,
            'numero_documento' => $doc,
            'genero_id' => $this->genero->id,
            'fecha_nacimiento' => '1990-01-01',
            'localidad_id' => $this->localidad->id,
            'email' => $email,
            'status' => true,
        ]);
        $user->update(['persona_id' => $persona->id]);

        $docente = Docente::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'persona_id' => $persona->id,
            'status' => true,
        ]);

        return [$user, $docente];
    }

    private function crearInscripcion(string $nombre, string $apellido, string $doc): Inscripcion
    {
        $persona = Persona::create([
            'primer_nombre' => $nombre,
            'primer_apellido' => $apellido,
            'tipo_documento_id' => $this->tipoDoc->id,
            'numero_documento' => $doc,
            'genero_id' => $this->genero->id,
            'fecha_nacimiento' => '2012-05-05',
            'localidad_id' => $this->localidad->id,
            'email' => strtolower($doc) . '@alumno.test',
            'status' => true,
        ]);

        $alumno = Alumno::create([
            'persona_id' => $persona->id,
            'talla_zapato' => '38',
            'peso' => 45,
            'estatura' => 1.55,
            'status' => 'Activo',
        ]);

        return Inscripcion::create([
            'anio_escolar_id' => $this->anioActivo->id,
            'alumno_id' => $alumno->id,
            'grado_id' => $this->grado->id,
            'pensum_id' => $this->pensum31059->id,
            'seccion_id' => $this->seccion->id,
            'tipo_inscripcion' => 'nuevo_ingreso',
            'status' => 'Activo',
        ]);
    }
}
