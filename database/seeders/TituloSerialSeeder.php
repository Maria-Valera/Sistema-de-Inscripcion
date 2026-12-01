<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TituloSerial;
use App\Models\AnioEscolar;
use App\Enums\EstadoSerialTitulo;

class TituloSerialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Obtener un anio_escolar_id válido (priorizando el año activo o el primero existente)
        $anio = AnioEscolar::where('status', 'Activo')->first() ?? AnioEscolar::first();
        $anioId = $anio ? $anio->id : 1;

        if (!$anio) {
            $this->command->warn('No se encontró un año escolar registrado en la base de datos; se asignará ID = 1 por defecto.');
        }

        // 2. Definir los 5 seriales manuales
        $serialesManuales = [
            'TIT-M-001',
            'TIT-M-002',
            'TIT-M-003',
            'TIT-M-004',
            'TIT-M-005',
        ];

        // 3. Generar el rango de 10 seriales numéricos (ej. TIT-R-001 al TIT-R-010)
        $serialesRango = [];
        for ($i = 1; $i <= 10; $i++) {
            $serialesRango[] = sprintf('TIT-R-%03d', $i);
        }

        // 4. Unir todos los seriales a sembrar (15 en total)
        $todosLosSeriales = array_merge($serialesManuales, $serialesRango);

        $insertados = 0;
        foreach ($todosLosSeriales as $serial) {
            TituloSerial::updateOrCreate(
                [
                    'serial' => $serial, // Clave única para evitar duplicados
                ],
                [
                    'anio_escolar_id'   => $anioId,
                    'estado'            => EstadoSerialTitulo::Disponible,
                    'fecha_recepcion'   => now(),
                    'fecha_liquidacion' => null,
                    'motivo_anulacion'  => null,
                ]
            );
            $insertados++;
        }

        $this->command->info("Se registraron/actualizaron exitosamente {$insertados} seriales de título (5 manuales y 10 por rango) para el año escolar ID {$anioId}.");
    }
}
