<?php

namespace Database\Seeders;

use App\Models\AreaFormacion;
use App\Models\Grado;
use App\Models\Pensum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AsignarAreasPensumSeeder extends Seeder
{
    /**
     * Asigna y normaliza las áreas de formación en la malla curricular (grado_area_formacions)
     * vinculadas al pensum vigente, asegurando bloques_semanales válidos (1-2).
     */
    public function run(): void
    {
        $pensum = Pensum::whereNull('anio_fin')
            ->where('status', true)
            ->orderByDesc('anio_inicio')
            ->first();

        if (!$pensum) {
            $this->command?->warn('No se encontró un Pensum vigente. Ejecuta primero PensumSeeder.');
            return;
        }

        // Asegurar que las áreas activas tengan bloques semanales válidos (1 a 2 bloques)
        AreaFormacion::where('status', true)
            ->where(function ($q) {
                $q->whereNull('bloques_semanales')
                  ->orWhere('bloques_semanales', '>', 2)
                  ->orWhere('bloques_semanales', '<=', 0);
            })
            ->update(['bloques_semanales' => 2]);

        $grados = Grado::where('status', true)->orderBy('numero_grado')->get();
        $areas = AreaFormacion::where('status', true)->get();

        $vinculadas = 0;
        foreach ($grados as $grado) {
            foreach ($areas as $area) {
                $existe = DB::table('grado_area_formacions')
                    ->where('grado_id', $grado->id)
                    ->where('area_formacion_id', $area->id)
                    ->where('pensum_id', $pensum->id)
                    ->exists();

                if ($existe) {
                    DB::table('grado_area_formacions')
                        ->where('grado_id', $grado->id)
                        ->where('area_formacion_id', $area->id)
                        ->where('pensum_id', $pensum->id)
                        ->update(['status' => true, 'updated_at' => now()]);
                    $vinculadas++;
                }
            }
        }

        $this->command?->info("✓ AsignarAreasPensumSeeder: Pensum #{$pensum->codigo} ({$pensum->nombre}) verificado ({$vinculadas} registros activos en malla).");
    }
}
