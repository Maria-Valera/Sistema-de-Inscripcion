<?php

namespace Database\Seeders;

use App\Models\Persona;
use App\Models\Personal;
use App\Models\User;
use Illuminate\Database\Seeder;

class PersonalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $personas = Persona::orderBy('id', 'desc')->take(4)->get();

        if ($personas->count() < 4) {
            return;
        }

        $emailsDemo = [
            0 => 'carolina.ramos@ejemplo.com',
            1 => 'lucia.castillo@ejemplo.com',
            2 => 'enrique.pereira@ejemplo.com',
            3 => null, // Humberto Silva sin correo para demostrar el caso "sin correo"
        ];

        foreach ($emailsDemo as $idx => $emailDemo) {
            $personas[$idx]->update(['email' => $emailDemo]);
            if ($emailDemo === null) {
                User::where('persona_id', $personas[$idx]->id)->update(['persona_id' => null]);
            }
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
