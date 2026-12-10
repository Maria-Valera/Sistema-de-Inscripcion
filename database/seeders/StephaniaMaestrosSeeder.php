<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StephaniaMaestrosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            InstitucionSeeder::class,
            EscalaLiteralSeeder::class,
            AutoridadFirmanteSeeder::class,
            CargaAcademicaTS0Seeder::class,
            InscripcionTS3Seeder::class,
            GrupoEstableTS1Seeder::class,
        ]);
    }
}
