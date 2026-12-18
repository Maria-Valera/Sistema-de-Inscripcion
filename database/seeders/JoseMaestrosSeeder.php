<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JoseMaestrosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            PensumSeeder::class,
            MallaCurricularSeeder::class,
            ConversionReglasSeeder::class,
            MencionSeeder::class,
            JoseTransaccionesSeeder::class,
        ]);
    }
}
