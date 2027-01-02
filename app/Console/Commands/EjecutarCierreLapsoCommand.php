<?php

namespace App\Console\Commands;

use App\Models\ProcesoCierreLapso;
use App\Services\Notas\CierreLapsoService;
use Illuminate\Console\Command;

class EjecutarCierreLapsoCommand extends Command
{
    protected $signature = 'notas:ejecutar-cierre {procesoId : ID del registro en proceso_cierre_lapsos}';

    protected $description = 'Ejecuta en segundo plano el cierre completo de un lapso en el servidor con actualización de progreso.';

    public function handle(CierreLapsoService $service): int
    {
        $proceso = ProcesoCierreLapso::find((int) $this->argument('procesoId'));
        if (! $proceso) {
            $this->error('Proceso de cierre no encontrado.');
            return self::FAILURE;
        }

        $service->ejecutarProcesoCierre($proceso);

        return $proceso->fresh()->estado === ProcesoCierreLapso::ESTADO_COMPLETADO
            ? self::SUCCESS
            : self::FAILURE;
    }
}
