<?php

namespace App\Services\Notas;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\AnioEscolar;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\Lapso;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sincroniza automáticamente los estados de lapsos y cortes según sus fechas
 * únicamente para el año escolar activo (nunca toca años de solo lectura).
 */
class SincronizacionCronogramaService
{
    /** Evita repetir la sincronización varias veces dentro de la misma petición HTTP. */
    private static array $sincronizadosEnPeticion = [];

    public static function limpiarCachePeticion(): void
    {
        self::$sincronizadosEnPeticion = [];
    }

    /**
     * @return array{lapsos_abiertos: int, lapsos_cerrados: int, cortes_abiertos: int, cortes_cerrados: int}
     */
    public function sincronizar(?AnioEscolar $anio, ?User $usuario = null, ?Carbon $ahora = null, bool $forzar = false): array
    {
        $resumen = [
            'lapsos_abiertos' => 0,
            'lapsos_cerrados' => 0,
            'cortes_abiertos' => 0,
            'cortes_cerrados' => 0,
        ];

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            return $resumen;
        }

        if (! $forzar && isset(self::$sincronizadosEnPeticion[$anio->id])) {
            return $resumen;
        }
        self::$sincronizadosEnPeticion[$anio->id] = true;

        $ahora ??= now();

        $lapsos = Lapso::where('anio_escolar_id', $anio->id)
            ->with(['cortes' => fn ($q) => $q->orderBy('numero')])
            ->orderBy('numero')
            ->get();

        foreach ($lapsos as $lapso) {
            // 1. Auto-abrir lapso planificado si ya llegó su fecha_inicio, tiene cortes y no hay otro lapso abierto
            if ($lapso->estado === EstadoLapso::Planificado) {
                $hayOtroAbierto = $lapsos->contains(fn (Lapso $l) => $l->id !== $lapso->id && $l->estado === EstadoLapso::Abierto);

                if (
                    ! $hayOtroAbierto
                    && $lapso->cortes->isNotEmpty()
                    && $lapso->fecha_inicio !== null
                    && $lapso->fecha_inicio->copy()->startOfDay()->lte($ahora)
                ) {
                    $lapso->update(['estado' => EstadoLapso::Abierto]);
                    $lapso->estado = EstadoLapso::Abierto;
                    $resumen['lapsos_abiertos']++;
                }
            }

            if ($lapso->estado !== EstadoLapso::Abierto) {
                continue;
            }

            // 2. Sincronizar cortes del lapso abierto en orden secuencial
            $cortes = $lapso->cortes->sortBy('numero')->values();

            foreach ($cortes as $idx => $corte) {
                // 2a. Si está Planificado y corresponde abrirlo (no hay otro abierto y llegó su fecha o el anterior ya cerró)
                if ($corte->estado === EstadoCorte::Planificado) {
                    $hayCorteAbierto = $cortes->contains(fn (Corte $c) => $c->estado === EstadoCorte::Abierto);
                    $anteriorCerrado = $idx > 0 && $cortes[$idx - 1]->estado === EstadoCorte::Cerrado;
                    $llegoFechaInicio = $corte->fecha_inicio === null
                        || $corte->fecha_inicio->copy()->startOfDay()->lte($ahora);

                    if (! $hayCorteAbierto && ($anteriorCerrado || $llegoFechaInicio)) {
                        $corte->update([
                            'estado' => EstadoCorte::Abierto,
                            'abierto_por_id' => $usuario?->id,
                            'abierto_at' => $ahora,
                        ]);
                        $corte->estado = EstadoCorte::Abierto;
                        $resumen['cortes_abiertos']++;
                    }
                }

                // 2b. Si está Abierto y ya venció su fecha_limite_carga -> cerrar y abrir inmediatamente el siguiente
                if (
                    $corte->estado === EstadoCorte::Abierto
                    && $corte->fecha_limite_carga !== null
                    && $corte->fecha_limite_carga->lt($ahora)
                ) {
                    $this->cerrarCorteAutomatico($corte, $usuario, $ahora);
                    $corte->estado = EstadoCorte::Cerrado;
                    $resumen['cortes_cerrados']++;

                    $siguiente = $cortes->get($idx + 1);
                    if ($siguiente && $siguiente->estado === EstadoCorte::Planificado) {
                        $siguiente->update([
                            'estado' => EstadoCorte::Abierto,
                            'abierto_por_id' => $usuario?->id,
                            'abierto_at' => $ahora,
                        ]);
                        $siguiente->estado = EstadoCorte::Abierto;
                        $resumen['cortes_abiertos']++;
                    }
                }
            }

            // 3. Auto-cerrar el lapso si ya venció su fecha_limite_carga
            if ($lapso->fecha_limite_carga !== null && $lapso->fecha_limite_carga->lt($ahora)) {
                // Congelar cualquier corte que quedara abierto/planificado dentro del lapso vencido
                foreach ($cortes as $corte) {
                    if ($corte->estado !== EstadoCorte::Cerrado) {
                        $this->cerrarCorteAutomatico($corte, $usuario, $ahora);
                        $corte->estado = EstadoCorte::Cerrado;
                        $resumen['cortes_cerrados']++;
                    }
                }

                $this->cerrarLapsoAutomatico($lapso, $usuario, $ahora);
                $lapso->estado = EstadoLapso::Cerrado;
                $resumen['lapsos_cerrados']++;
            }
        }

        return $resumen;
    }

    private function cerrarCorteAutomatico(Corte $corte, ?User $usuario, Carbon $ahora): void
    {
        DB::transaction(function () use ($corte, $usuario, $ahora): void {
            CorteNota::where('corte_id', $corte->id)
                ->whereNull('calculado_at')
                ->update(['calculado_at' => $ahora]);

            $corte->update([
                'estado' => EstadoCorte::Cerrado,
                'cerrado_por_id' => $usuario?->id,
                'cerrado_at' => $ahora,
            ]);
        });
    }

    private function cerrarLapsoAutomatico(Lapso $lapso, ?User $usuario, Carbon $ahora): void
    {
        $tieneConfig = ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->exists();

        if ($usuario && $tieneConfig) {
            try {
                app(CierreLapsoService::class)->cerrarLapso($lapso->fresh(['anioEscolar', 'cortes']), $usuario, null);

                return;
            } catch (\Throwable) {
                // Fallback seguro si no se pudo consolidar completo en el cierre automático
            }
        }

        $lapso->update([
            'estado' => EstadoLapso::Cerrado,
            'cerrado_por_id' => $usuario?->id,
            'cerrado_at' => $ahora,
        ]);
    }
}
