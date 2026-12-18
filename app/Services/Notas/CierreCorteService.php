<?php

namespace App\Services\Notas;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CierreCorteService
{
    /**
     * Abre un corte planificado para habilitar la carga directa de notas del corte.
     * Regla TM1: solo se abre un corte cuyo lapso esté abierto, y en año activo.
     */
    public function abrir(Corte $corte, User $usuario): Corte
    {
        $corte->loadMissing('lapso.anioEscolar');
        $this->asegurarAnioActivo($corte);

        if ($corte->lapso->estado !== EstadoLapso::Abierto) {
            throw new DomainException('Solo se puede abrir un corte cuando su lapso está en estado Abierto.');
        }

        if ($corte->estado === EstadoCorte::Abierto) {
            throw new DomainException("{$corte->nombre} ya se encuentra abierto.");
        }

        if ($corte->estado === EstadoCorte::Cerrado) {
            throw new DomainException("{$corte->nombre} ya está cerrado y no se puede volver a abrir.");
        }

        $corte->update([
            'estado' => EstadoCorte::Abierto,
            'abierto_por_id' => $usuario->id,
            'abierto_at' => now(),
        ]);

        return $corte->fresh();
    }

    /**
     * Cierra un corte abierto y congela las notas definitivas cargadas por los docentes en `corte_notas`.
     *
     * @return array{cargas_con_notas: int, notas_congeladas: int, siguiente_corte_abierto: ?string}
     */
    public function cerrar(Corte $corte, User $usuario): array
    {
        $corte->loadMissing('lapso.anioEscolar');
        $this->asegurarAnioActivo($corte);

        if ($corte->lapso->estado !== EstadoLapso::Abierto) {
            throw new DomainException('Solo se puede cerrar un corte cuyo lapso esté en estado Abierto.');
        }

        if ($corte->estado !== EstadoCorte::Abierto) {
            throw new DomainException("Solo se puede cerrar un corte en estado Abierto (estado actual: {$corte->estado->label()}).");
        }

        return DB::transaction(function () use ($corte, $usuario): array {
            $ahora = now();

            $cargasConNotas = CorteNota::where('corte_id', $corte->id)
                ->distinct('carga_academica_id')
                ->count('carga_academica_id');

            $notasCongeladas = CorteNota::where('corte_id', $corte->id)
                ->update(['calculado_at' => $ahora]);

            $corte->update([
                'estado' => EstadoCorte::Cerrado,
                'cerrado_por_id' => $usuario->id,
                'cerrado_at' => $ahora,
            ]);

            // Abrir automáticamente el siguiente corte planificado del mismo lapso
            $siguiente = Corte::where('lapso_id', $corte->lapso_id)
                ->where('numero', '>', $corte->numero)
                ->where('estado', EstadoCorte::Planificado->value)
                ->orderBy('numero')
                ->first();

            if ($siguiente) {
                $siguiente->update([
                    'estado' => EstadoCorte::Abierto,
                    'abierto_por_id' => $usuario->id,
                    'abierto_at' => $ahora,
                ]);
            }

            return [
                'cargas_con_notas' => $cargasConNotas,
                'notas_congeladas' => $notasCongeladas,
                'siguiente_corte_abierto' => $siguiente?->nombre,
            ];
        });
    }

    /** Defensa en profundidad: nunca abrir ni cerrar cortes en años de solo lectura. */
    private function asegurarAnioActivo(Corte $corte): void
    {
        $anio = $corte->lapso?->anioEscolar;

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden abrir ni cerrar cortes en un año escolar de solo lectura.');
        }
    }
}
