<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\ConfiguracionReporte;
use App\Models\Docente;
use App\Models\Estado;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\Inscripcion;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\Notas\ConfiguracionReporteService;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ConfiguracionReportesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $docente;
    protected Inscripcion $inscripcion;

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

        $this->admin = User::factory()->create([
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Admin',
        ]);
        $this->admin->assignRole('Admin');

        $pDoc = Persona::create([
            'primer_nombre' => 'Carolina', 'primer_apellido' => 'Ramos', 'numero_documento' => '15333444',
            'fecha_nacimiento' => '1986-01-01', 'tipo_documento_id' => $docV->id, 'genero_id' => $gen->id,
            'localidad_id' => $loc->id, 'email' => 'doc.cfg@test.com', 'status' => true,
        ]);
        Docente::create(['anio_escolar_id' => $anio->id, 'persona_id' => $pDoc->id, 'status' => true]);
        $this->docente = User::factory()->create([
            'persona_id' => $pDoc->id,
            'email_verified_at' => now(),
            'debe_cambiar_password' => false,
            'password' => Hash::make('Password123'),
            'activo' => true,
            'rol_principal' => 'Docente',
        ]);
        $this->docente->assignRole('Docente');

        $grado = Grado::create(['numero_grado' => '2', 'capacidad_max' => 35, 'min_seccion' => 1, 'max_seccion' => 4, 'status' => true]);
        $seccion = Seccion::create(['nombre' => 'A', 'cantidad_actual' => 1, 'grado_id' => $grado->id, 'status' => true]);

        $pEst = Persona::create([
            'primer_nombre' => 'Valeria', 'primer_apellido' => 'Contreras', 'numero_documento' => '35202501',
            'fecha_nacimiento' => '2012-03-19', 'tipo_documento_id' => $docV->id, 'genero_id' => $gen->id,
            'localidad_id' => $loc->id, 'email' => 'valeria.cfg@test.com', 'status' => true,
        ]);
        $al = Alumno::create(['persona_id' => $pEst->id, 'talla_zapato' => '38', 'peso' => 47, 'estatura' => 1.57, 'status' => 'Activo']);
        $this->inscripcion = Inscripcion::create([
            'anio_escolar_id' => $anio->id, 'alumno_id' => $al->id, 'grado_id' => $grado->id,
            'seccion_id' => $seccion->id, 'tipo_inscripcion' => 'nuevo_ingreso', 'status' => 'Activo',
        ]);

        session(['anio_escolar_id' => $anio->id]);
    }

    public function test_admin_configura_hoja_textos_campos_genera_pdf_restaura_y_bloquea_docente(): void
    {
        // 1. Docente no puede abrir ni editar la configuración de reportes
        $this->actingAs($this->docente)
            ->get(route('admin.reportes_notas.configuracion.index'))
            ->assertForbidden();

        // 2. Admin abre la pantalla y personaliza la Constancia de Estudios (hoja A4, textos y campos extra)
        $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.configuracion.index', ['reporte' => 'constancia_estudio']))
            ->assertOk()
            ->assertSee('Configuración de Reportes PDF');

        $this->actingAs($this->admin)
            ->put(route('admin.reportes_notas.configuracion.update', 'constancia_estudio'), [
                'tamano_hoja' => 'a4',
                'orientacion' => 'portrait',
                'margen_superior' => 15,
                'margen_derecho' => 15,
                'margen_inferior' => 15,
                'margen_izquierdo' => 15,
                'fuente' => 'Times-Roman',
                'tamano_fuente' => 11,
                'color_primario' => '#0f172a',
                'color_acento' => '#1d4ed8',
                'mostrar_logo' => 1,
                'logo_tamano_px' => 60,
                'encabezado_superior' => 'REPÚBLICA BOLIVARIANA DE VENEZUELA',
                'titulo' => 'CERTIFICACIÓN DE ESTUDIOS REGULARES 2026',
                'cuerpo_texto' => 'Se certifica que {estudiante} ({cedula}) cursa {grado} sección {seccion} en {anio_escolar}.',
                'pie_pagina' => 'Emitido en {ubicacion} el {fecha}.',
                'firma_1' => 'Dirección General',
                'campos_visibles' => ['membrete_oficial' => '1', 'codigo_dea' => '1'],
                'extra_etiqueta' => ['Código Circuito'],
                'extra_valor' => ['CIR-04-ARAURE'],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $cfg = app(ConfiguracionReporteService::class)->obtener('constancia_estudio');
        $this->assertSame('a4', $cfg->tamano_hoja);
        $this->assertSame('CERTIFICACIÓN DE ESTUDIOS REGULARES 2026', $cfg->titulo);
        $this->assertSame([['etiqueta' => 'Código Circuito', 'valor' => 'CIR-04-ARAURE']], $cfg->campos_extra);

        // 3. Descarga del PDF personalizado funciona sin errores
        $pdfResp = $this->actingAs($this->admin)
            ->get(route('admin.reportes_notas.constancia_estudio', $this->inscripcion));
        $pdfResp->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());

        // 4. Restaurar por defecto elimina la personalización y vuelve a letter
        $this->actingAs($this->admin)
            ->post(route('admin.reportes_notas.configuracion.restaurar', 'constancia_estudio'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse(ConfiguracionReporte::where('clave', 'constancia_estudio')->exists());
        $this->assertSame('letter', app(ConfiguracionReporteService::class)->obtener('constancia_estudio')->tamano_hoja);
    }
}
