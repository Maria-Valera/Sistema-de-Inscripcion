<?php

namespace Database\Seeders;

use App\Models\Persona;
use App\Models\Personal;
use Illuminate\Database\Seeder;

class PersonalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $personas = Persona::orderBy('id', 'desc')->take(4)->get();

        if ($personas->count() < 4) {
            return;
        }

        $registros = [
            ['persona' => $personas[0], 'tipo' => Personal::TIPO_ADMINISTRATIVO],
            ['persona' => $personas[1], 'tipo' => Personal::TIPO_ADMINISTRATIVO],
            ['persona' => $personas[2], 'tipo' => Personal::TIPO_OBRERO],
            ['persona' => $personas[3], 'tipo' => Personal::TIPO_OBRERO],
        ];

        foreach ($registros as $reg) {
            Personal::firstOrCreate(
                [
                    'persona_id' => $reg['persona']->id,
                    'tipo'       => $reg['tipo'],
                ],
                [
                    'status' => true,
                ]
            );
        }
    }
}
