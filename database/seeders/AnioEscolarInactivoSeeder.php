<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\AnioEscolar;

class AnioEscolarInactivoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Inactivar de forma masiva TODOS los años escolares existentes
        $actualizados = DB::table('anio_escolars')->update([
            'status'     => 'Inactivo',
            'updated_at' => now(),
        ]);

        // 2. Si no existiera ningún registro previo, garantizar al menos uno inactivo
        if (DB::table('anio_escolars')->count() === 0) {
            DB::table('anio_escolars')->insert([
                'inicio_anio_escolar' => '2025-09-01',
                'cierre_anio_escolar' => '2026-06-01',
                'status'              => 'Inactivo',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
            $this->command->info('No habían registros: se creó un año escolar base inactivo (2025-2026).');
        } else {
            $this->command->info("Se actualizaron {$actualizados} año(s) escolar(es) a estado 'Inactivo'.");
        }

        $this->command->info('Éxito: Ahora el sistema no cuenta con ningún año escolar activo (todos están en estado Inactivo).');
    }
}
