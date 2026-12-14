<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\Persona;
use App\Models\Personal;
use App\Services\HorarioLaboralService;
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

        $personalCreado = [];
        foreach ($registros as $reg) {
            $personalCreado[] = Personal::firstOrCreate(
                [
                    'persona_id' => $reg['persona']->id,
                    'tipo'       => $reg['tipo'],
                ],
                [
                    'status' => true,
                ]
            );
        }

        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        if (!$anioActivo) {
            return;
        }

        $service = app(HorarioLaboralService::class);
        $ejemplos = [
            [
                'personal_id'     => $personalCreado[0]->id,
                'dia'             => 1,
                'bloque'          => 1,
                'turno'           => 'mañana',
                'responsabilidad' => 'Control de Estudios y Atención al Representante',
            ],
            [
                'personal_id'     => $personalCreado[1]->id,
                'dia'             => 2,
                'bloque'          => 2,
                'turno'           => 'mañana',
                'responsabilidad' => 'Secretaría Académica',
            ],
            [
                'personal_id'     => $personalCreado[2]->id,
                'dia'             => 3,
                'bloque'          => 1,
                'turno'           => 'tarde',
                'responsabilidad' => 'Mantenimiento de Áreas Comunes',
            ],
        ];

        foreach ($ejemplos as $item) {
            $existe = \App\Models\HorarioLaboral::where('anio_escolar_id', $anioActivo->id)
                ->where('personal_id', $item['personal_id'])
                ->where('dia', $item['dia'])
                ->where('bloque', $item['bloque'])
                ->exists();

            if (!$existe) {
                $service->asignar(array_merge($item, [
                    'anio_escolar_id' => $anioActivo->id,
                ]));
            }
        }
    }
}
