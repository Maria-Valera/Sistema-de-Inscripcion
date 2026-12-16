<?php

namespace Tests\Feature;

use App\Models\CargaAcademica;
use App\Models\ConfiguracionHorario;
use App\Models\Docente;
use Database\Seeders\HorarioMedioTiempoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HorarioMedioTiempoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_es_idempotente_y_crea_reparto_confirmado(): void
    {
        $this->seed(HorarioMedioTiempoSeeder::class);
        $this->seed(HorarioMedioTiempoSeeder::class);

        $docentes = Docente::where('codigo', 'like', 'DOC-MT-%')->get()->keyBy('codigo');
        $this->assertCount(8, $docentes);
        $this->assertCount(2, $docentes->where('tipo_jornada', 'parcial_manana'));
        $this->assertCount(2, $docentes->where('tipo_jornada', 'parcial_tarde'));
        $this->assertCount(4, $docentes->where('tipo_jornada', 'completo'));

        $config = ConfiguracionHorario::firstOrFail();
        $this->assertSame(8, $config->numero_bloques);
        $this->assertSame(4, $config->bloque_fin_manana);
        $this->assertSame(45, $config->duracion_bloque_min);
        $this->assertSame(0, $config->minutos_entre_bloques);

        $this->assertSame(36, CargaAcademica::whereIn('docente_id', $docentes->pluck('id'))->count());
        $this->assertSame(4, CargaAcademica::where('docente_id', $docentes['DOC-MT-01']->id)->count());
        $this->assertSame(4, CargaAcademica::where('docente_id', $docentes['DOC-MT-02']->id)->count());
        $this->assertSame(4, CargaAcademica::where('docente_id', $docentes['DOC-MT-03']->id)->count());
        $this->assertSame(4, CargaAcademica::where('docente_id', $docentes['DOC-MT-04']->id)->count());
        $this->assertSame(4, CargaAcademica::where('docente_id', $docentes['DOC-MT-05']->id)->count());
        $this->assertSame(4, CargaAcademica::where('docente_id', $docentes['DOC-MT-06']->id)->count());
        $this->assertSame(4, CargaAcademica::where('docente_id', $docentes['DOC-MT-07']->id)->count());
        $this->assertSame(8, CargaAcademica::where('docente_id', $docentes['DOC-MT-08']->id)->count());
    }
}
