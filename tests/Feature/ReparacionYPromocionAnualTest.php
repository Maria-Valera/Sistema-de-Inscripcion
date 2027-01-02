<?php

namespace Tests\Feature;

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
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\NotaLapso;
use App\Models\NotaMateriaPendiente;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\PromocionAnual;
use App\Models\Reparacion;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReparacionYPromocionAnualTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected AnioEscolar $anio;
    protected Grado $grado;
    protected Seccion $seccion;
    protected Lapso $lapso3;
    protected AreaFormacion $area1;
    protected AreaFormacion $area2;
    protected AreaFormacion $area3;
    protected AreaFormacion $areaOyc;
    protected CargaAcademica $cargaOyc;
    protected Inscripcion $estPromovido;
    protected Inscripcion $estReparaYAprueba;
    protected Inscripcion $estConPendiente;
    protected Inscripcion $estReprobado3;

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

        $this->anio = AnioEscolar::create([
            'inicio_anio_escolar' => now()->subMonths(8)->toDateString(),
            'cierre_anio_escolar' => now()->addMonths(2)->toDateString(),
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

        foreach ([['A', 'Excelente', 19, 20], ['B', 'Bueno', 16, 18], ['C', 'Aprobado', 12, 15], ['D', 'Regular', 10, 11], ['E', 'Deficiente', 1, 9]] as [$l, $d, $de, $ha]) {
            EscalaLiteral::create(['anio_escolar_id' => $this->anio->id, 'letra' => $l, 'descripcion' => $d, 'nota_desde' => $de, 'nota_hasta' => $ha]);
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

        $pDoc = Persona::create([
            'primer_nombre' => 'Carolina', 'primer_apellido' => 'Ramos', 'numero_documento' => '15000099',
            'fecha_nacimiento' => '1985-02-01', 'tipo_documento_id' => $docV->id, 'genero_id' => $gen->id,
            'localidad_id' => $loc->id, 'email' => 'doc.prom@test.com', 'status' => true,
        ]);
        $docente = Docente::create(['anio_escolar_id' => $this->anio->id, 'persona_id' => $pDoc->id, 'status' => true]);

        $this->grado = Grado::create(['numero_grado' => '2', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        Grado::create(['numero_grado' => '3', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $this->seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 4, 'grado_id' => $this->grado->id, 'status' => true]);
        $gs = GradoSeccion::create(['grado_id' => $this->grado->id, 'seccion_id' => $this->seccion->id, 'status' => true]);

        $this->area1 = AreaFormacion::create(['nombre_area_formacion' => 'Castellano', 'codigo_area' => 1, 'siglas' => 'CA', 'bloques_semanales' => 4, 'status' => true]);
        $this->area2 = AreaFormacion::create(['nombre_area_formacion' => 'Matemáticas', 'codigo_area' => 2, 'siglas' => 'MA', 'bloques_semanales' => 4, 'status' => true]);
        $this->area3 = AreaFormacion::create(['nombre_area_formacion' => 'Geografía', 'codigo_area' => 3, 'siglas' => 'GH', 'bloques_semanales' => 4, 'status' => true]);
        $this->areaOyc = AreaFormacion::create(['nombre_area_formacion' => 'Orientación y Convivencia', 'codigo_area' => 13, 'siglas' => 'OC', 'bloques_semanales' => 2, 'status' => true]);

        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $this->area1->id, 'escala' => 'numerica', 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $this->area2->id, 'escala' => 'numerica', 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $this->area3->id, 'escala' => 'numerica', 'status' => true]);
        GradoAreaFormacion::create(['grado_id' => $this->grado->id, 'area_formacion_id' => $this->areaOyc->id, 'escala' => 'literal', 'status' => true]);

        $this->cargaOyc = CargaAcademica::create([
            'calendario_academico_id' => $calendario->id,
            'docente_id' => $docente->id,
            'tipo' => TipoAsignacionNota::Area,
            'area_formacion_id' => $this->areaOyc->id,
            'grado_seccion_id' => $gs->id,
            'activa' => true,
        ]);

        $this->lapso3 = Lapso::create([
            'anio_escolar_id' => $this->anio->id,
            'calendario_academico_id' => $calendario->id,
            'numero' => 3,
            'nombre' => 'Lapso 3',
            'fecha_inicio' => now()->subMonths(2)->toDateString(),
            'fecha_fin' => now()->subDays(5)->toDateString(),
            'fecha_limite_carga' => now()->subDays(3),
            'estado' => EstadoLapso::Cerrado,
        ]);

        $this->estPromovido = $this->crearEst('Ana', 'Aprobada', '34010001', $docV->id, $gen->id, $loc->id);
        $this->estReparaYAprueba = $this->crearEst('Luis', 'Reparador', '34010002', $docV->id, $gen->id, $loc->id);
        $this->estConPendiente = $this->crearEst('Pedro', 'Pendiente', '34010003', $docV->id, $gen->id, $loc->id);
        $this->estReprobado3 = $this->crearEst('Carlos', 'Repitiente', '34010004', $docV->id, $gen->id, $loc->id);

        // 1. Ana: aprueba las 3 numéricas + OYC = A
        $this->sembrarNotas($this->estPromovido, [15, 16, 14], 'A');
        // 2. Luis: reprueba solo Matemáticas (07) + OYC = B
        $this->sembrarNotas($this->estReparaYAprueba, [14, 7, 13], 'B');
        // 3. Pedro: reprueba 2 áreas (06, 08) + OYC = C
        $this->sembrarNotas($this->estConPendiente, [6, 8, 13], 'C');
        // 4. Carlos: reprueba 3 áreas (05, 06, 07) + OYC = D
        $this->sembrarNotas($this->estReprobado3, [5, 6, 7], 'D');

        // Materia pendiente de año anterior para el listado PDF
        NotaMateriaPendiente::create([
            'inscripcion_id' => $this->estPromovido->id,
            'area_formacion_id' => $this->area3->id,
            'grado_origen_id' => $this->grado->id,
            'momento' => 1,
            'nota' => 12,
            'estado' => NotaMateriaPendiente::ESTADO_APROBADA,
            'cargado_por_id' => $this->admin->id,
            'cargado_at' => now(),
        ]);

        session(['anio_escolar_id' => $this->anio->id]);
    }

    public function test_flujo_completo_convocatoria_reparacion_promocion_anual_y_listado_pdf(): void
    {
        // 1. Procesar promoción inicial: Ana promovida; Luis, Pedro y Carlos en reparación
        $this->actingAs($this->admin)
            ->post(route('admin.promocion_anual.procesar'), ['seccion_id' => $this->seccion->id])
            ->assertRedirect(route('admin.promocion_anual.index', ['seccion_id' => $this->seccion->id]));

        $this->assertSame(PromocionAnual::ESTATUS_PROMOVIDO, PromocionAnual::where('inscripcion_id', $this->estPromovido->id)->value('estatus'));
        $this->assertSame(PromocionAnual::ESTATUS_EN_REPARACION, PromocionAnual::where('inscripcion_id', $this->estReparaYAprueba->id)->value('estatus'));

        // 2. Convocar automáticamente a reparación a los aplazados de la sección (Luis: 1, Pedro: 2, Carlos: 3 = 6 registros)
        $this->actingAs($this->admin)
            ->post(route('admin.reparaciones.convocar'), ['seccion_id' => $this->seccion->id])
            ->assertRedirect(route('admin.reparaciones.index', ['seccion_id' => $this->seccion->id]));

        $this->assertSame(6, Reparacion::where('anio_escolar_id', $this->anio->id)->count());

        // 3. Luis aprueba reparación de Matemáticas con 14 -> se recalcula automáticamente a PROMOVIDO
        $this->actingAs($this->admin)
            ->post(route('admin.reparaciones.guardar'), [
                'inscripcion_id' => $this->estReparaYAprueba->id,
                'area_formacion_id' => $this->area2->id,
                'nota_reparacion' => 14,
            ])
            ->assertRedirect();

        $this->assertSame(PromocionAnual::ESTATUS_PROMOVIDO, PromocionAnual::where('inscripcion_id', $this->estReparaYAprueba->id)->value('estatus'));

        // 4. Pedro reprueba sus 2 reparaciones -> PROMOVIDO CON MATERIA PENDIENTE (<= 2)
        foreach ([$this->area1->id, $this->area2->id] as $aId) {
            $this->actingAs($this->admin)->post(route('admin.reparaciones.guardar'), [
                'inscripcion_id' => $this->estConPendiente->id,
                'area_formacion_id' => $aId,
                'nota_reparacion' => 8,
            ])->assertRedirect();
        }
        $this->assertSame(PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE, PromocionAnual::where('inscripcion_id', $this->estConPendiente->id)->value('estatus'));

        // 5. Carlos NO presenta sus 3 reparaciones -> REPROBADO (> 2 áreas)
        foreach ([$this->area1->id, $this->area2->id, $this->area3->id] as $aId) {
            $this->actingAs($this->admin)->post(route('admin.reparaciones.guardar'), [
                'inscripcion_id' => $this->estReprobado3->id,
                'area_formacion_id' => $aId,
                'no_presento' => 1,
            ])->assertRedirect();
        }
        $this->assertSame(PromocionAnual::ESTATUS_REPROBADO, PromocionAnual::where('inscripcion_id', $this->estReprobado3->id)->value('estatus'));

        // Verificar grado_destino_id funcional: Ana (promovida de 2do) -> 3er Año; Carlos (reprobado) -> repite 2do Año
        $grado3 = Grado::where('numero_grado', '3')->firstOrFail();
        $promAna = PromocionAnual::with(['grado', 'gradoDestino'])->where('inscripcion_id', $this->estPromovido->id)->firstOrFail();
        $promCarlos = PromocionAnual::with(['grado', 'gradoDestino'])->where('inscripcion_id', $this->estReprobado3->id)->firstOrFail();
        $this->assertSame($grado3->id, $promAna->grado_destino_id);
        $this->assertSame('Pasa a 3er Año', $promAna->etiquetaDestino());
        $this->assertSame($this->grado->id, $promCarlos->grado_destino_id);
        $this->assertSame('Repite 2do Año', $promCarlos->etiquetaDestino());

        // 6. Vistas web + listado con filtros + filtro por defecto de Promoción Anual (oculta ya promovidos) + PDF
        $this->actingAs($this->admin)->get(route('admin.reparaciones.index'))->assertOk()->assertSee('Reparaciones y Áreas de Formación Pendientes');
        $this->actingAs($this->admin)->get(route('admin.reparaciones.listado'))->assertOk()->assertSee('Listado de Reparación y Áreas Pendientes');

        $this->actingAs($this->admin)->get(route('admin.promocion_anual.index'))
            ->assertOk()
            ->assertSee('Gestión de Promoción Anual')
            ->assertDontSee('Aprobada Ana')
            ->assertSee('Pendiente Pedro')
            ->assertSee('Repitiente Carlos');

        $this->actingAs($this->admin)->get(route('admin.promocion_anual.index', ['filtro_estatus' => 'promovidos']))
            ->assertOk()
            ->assertSee('Aprobada Ana');

        $respPdf = $this->actingAs($this->admin)->get(route('admin.reparaciones.listado_pdf'));
        $respPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $respPdf->getContent());
    }

    private function crearEst(string $nom, string $ape, string $ced, int $docId, int $genId, int $locId): Inscripcion
    {
        $p = Persona::create([
            'primer_nombre' => $nom, 'primer_apellido' => $ape, 'numero_documento' => $ced,
            'fecha_nacimiento' => '2011-05-01', 'tipo_documento_id' => $docId, 'genero_id' => $genId,
            'localidad_id' => $locId, 'email' => strtolower($ced) . '@prom.test', 'status' => true,
        ]);
        $a = Alumno::create(['persona_id' => $p->id, 'talla_zapato' => '37', 'peso' => 44, 'estatura' => 1.54, 'status' => 'Activo']);

        return Inscripcion::create([
            'anio_escolar_id' => $this->anio->id, 'alumno_id' => $a->id, 'grado_id' => $this->grado->id,
            'seccion_id' => $this->seccion->id, 'tipo_inscripcion' => 'nuevo_ingreso', 'status' => 'Activo',
        ]);
    }

    private function sembrarNotas(Inscripcion $insc, array $notas3, string $letraOyc): void
    {
        $areas = [$this->area1, $this->area2, $this->area3];
        foreach ($areas as $i => $area) {
            NotaLapso::create([
                'inscripcion_id' => $insc->id,
                'area_formacion_id' => $area->id,
                'lapso_id' => $this->lapso3->id,
                'nota_lapso' => $notas3[$i],
                'nota_definitiva' => $notas3[$i],
                'aprobada' => $notas3[$i] >= 10,
                'origen' => OrigenNotaLapso::Docente,
                'estado' => EstadoNotaLapso::Definitiva,
                'registrada_at' => now(),
            ]);
        }

        Calificacion::create([
            'carga_academica_id' => $this->cargaOyc->id,
            'lapso_id' => $this->lapso3->id,
            'inscripcion_id' => $insc->id,
            'literal' => $letraOyc,
            'nota' => $letraOyc === 'E' ? 5 : 16,
            'nota_calculada' => $letraOyc === 'E' ? 5 : 16,
        ]);
    }

        public function test_promocion_anual_rechaza_seccion_sin_notas_oficiales(): void
    {
        $seccionVacia = Seccion::create([
            'nombre' => 'C',
            'cantidad_actual' => 1,
            'grado_id' => $this->grado->id,
            'status' => true,
        ]);

        $docV = TipoDocumento::first();
        $gen = Genero::first();
        $loc = Localidad::first();

        $p = Persona::create([
            'primer_nombre' => 'Daniel', 'primer_apellido' => 'Castillo', 'numero_documento' => '34019999',
            'fecha_nacimiento' => '2011-05-01', 'tipo_documento_id' => $docV->id, 'genero_id' => $gen->id,
            'localidad_id' => $loc->id, 'email' => 'sinnotas@prom.test', 'status' => true,
        ]);
        $a = Alumno::create(['persona_id' => $p->id, 'talla_zapato' => '37', 'peso' => 44, 'estatura' => 1.54, 'status' => 'Activo']);
        $inscSinNotas = Inscripcion::create([
            'anio_escolar_id' => $this->anio->id, 'alumno_id' => $a->id, 'grado_id' => $this->grado->id,
            'seccion_id' => $seccionVacia->id, 'tipo_inscripcion' => 'nuevo_ingreso', 'status' => 'Activo',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.promocion_anual.procesar'), ['seccion_id' => $seccionVacia->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse(PromocionAnual::where('inscripcion_id', $inscSinNotas->id)->exists());
    }

    public function test_convocatoria_reparacion_rechaza_seccion_sin_notas_de_lapsos_cerrados(): void
    {
        $seccionSinNotas = Seccion::create([
            'nombre' => 'D',
            'cantidad_actual' => 1,
            'grado_id' => $this->grado->id,
            'status' => true,
        ]);

        $docV = TipoDocumento::first();
        $gen = Genero::first();
        $loc = Localidad::first();

        $p = Persona::create([
            'primer_nombre' => 'Sofía', 'primer_apellido' => 'Méndez', 'numero_documento' => '34018888',
            'fecha_nacimiento' => '2011-05-01', 'tipo_documento_id' => $docV->id, 'genero_id' => $gen->id,
            'localidad_id' => $loc->id, 'email' => 'sinlapso@prom.test', 'status' => true,
        ]);
        $a = Alumno::create(['persona_id' => $p->id, 'talla_zapato' => '37', 'peso' => 44, 'estatura' => 1.54, 'status' => 'Activo']);
        Inscripcion::create([
            'anio_escolar_id' => $this->anio->id, 'alumno_id' => $a->id, 'grado_id' => $this->grado->id,
            'seccion_id' => $seccionSinNotas->id, 'tipo_inscripcion' => 'nuevo_ingreso', 'status' => 'Activo',
        ]);

        // 1. Sección sin notas oficiales en lapsos cerrados -> error
        $this->actingAs($this->admin)
            ->post(route('admin.reparaciones.convocar'), ['seccion_id' => $seccionSinNotas->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 2. Si el 3er lapso todavía está abierto -> bloquea tanto convocar como registrar resultados
        $this->lapso3->update(['estado' => EstadoLapso::Abierto]);

        $this->actingAs($this->admin)
            ->post(route('admin.reparaciones.convocar'), ['seccion_id' => $this->seccion->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->post(route('admin.reparaciones.guardar'), [
                'inscripcion_id' => $this->estReparaYAprueba->id,
                'area_formacion_id' => $this->area2->id,
                'nota_reparacion' => 14,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

        public function test_promocion_automatica_todo_el_anio_y_paso_al_nuevo_anio_conserva_historial(): void
    {
        // 1. Ejecutar promoción automática de todo el año escolar en 1 clic
        $this->actingAs($this->admin)
            ->post(route('admin.promocion_anual.procesar_todo'))
            ->assertRedirect(route('admin.promocion_anual.index'))
            ->assertSessionHas('success');

        $this->assertSame(4, PromocionAnual::where('anio_escolar_id', $this->anio->id)->count());

        // 2. Crear año escolar siguiente (2027-2028) y promover automáticamente en lote
        $anioSiguiente = AnioEscolar::create([
            'inicio_anio_escolar' => now()->addMonths(4)->toDateString(),
            'cierre_anio_escolar' => now()->addMonths(14)->toDateString(),
            'status' => 'Inactivo',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.promocion_anual.promover_siguiente_anio'), [
                'anio_destino_id' => $anioSiguiente->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Ana (promovida de 2do Año) ahora está inscrita en 3er Año del nuevo año escolar...
        $grado3 = Grado::where('numero_grado', '3')->firstOrFail();
        $inscAnaNueva = Inscripcion::where('anio_escolar_id', $anioSiguiente->id)
            ->where('alumno_id', $this->estPromovido->alumno_id)
            ->first();
        $this->assertNotNull($inscAnaNueva);
        $this->assertSame($grado3->id, $inscAnaNueva->grado_id);

        // ...y conserva 100% intactos su inscripción, notas y dictamen de 2do Año del año anterior
        $this->assertSame(3, NotaLapso::where('inscripcion_id', $this->estPromovido->id)->count());
        $promAna = PromocionAnual::where('inscripcion_id', $this->estPromovido->id)->firstOrFail();
        $this->assertSame($inscAnaNueva->id, $promAna->inscripcion_destino_id);
        $this->assertSame($anioSiguiente->id, $promAna->anio_destino_id);

        // Luis (En Reparación) todavía NO pasa al siguiente año hasta concluir su reparación
        $this->assertFalse(
            Inscripcion::where('anio_escolar_id', $anioSiguiente->id)
                ->where('alumno_id', $this->estReparaYAprueba->alumno_id)
                ->exists()
        );
    }

}
