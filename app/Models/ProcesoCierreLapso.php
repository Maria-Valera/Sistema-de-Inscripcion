<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class ProcesoCierreLapso extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_EN_PROCESO = 'en_proceso';
    public const ESTADO_COMPLETADO = 'completado';
    public const ESTADO_FALLIDO = 'fallido';

    protected $table = 'proceso_cierre_lapsos';

    protected $fillable = [
        'lapso_id',
        'estado',
        'total_tandas',
        'tandas_procesadas',
        'total_cargas',
        'cargas_procesadas',
        'total_calificaciones',
        'total_notas_oficiales',
        'porcentaje',
        'mensaje_actual',
        'docentes_pendientes_json',
        'iniciado_por_id',
        'ip_address',
        'iniciado_at',
        'finalizado_at',
        'error_detalle',
    ];

    protected $casts = [
        'porcentaje' => 'decimal:2',
        'docentes_pendientes_json' => 'array',
        'iniciado_at' => 'datetime',
        'finalizado_at' => 'datetime',
    ];

    public function lapso(): BelongsTo
    {
        return $this->belongsTo(Lapso::class, 'lapso_id');
    }

    public function iniciadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'iniciado_por_id');
    }

    public function estaActivo(): bool
    {
        return in_array($this->estado, [self::ESTADO_PENDIENTE, self::ESTADO_EN_PROCESO], true);
    }

        /**
     * Devuelve el cierre que está corriendo ahora mismo en el servidor, si existe.
     * Si algún proceso quedó colgado más de 10 min sin actualizar progreso, lo libera automáticamente.
     */
    public static function activoActual(?int $anioEscolarId = null): ?self
    {
        if (! Schema::hasTable('proceso_cierre_lapsos')) {
            return null;
        }

        // Auto-recuperación anti-zombie: ningún proceso sin latido por > 10 min puede bloquear el sistema
        self::whereIn('estado', [self::ESTADO_PENDIENTE, self::ESTADO_EN_PROCESO])
            ->where('updated_at', '<', now()->subMinutes(10))
            ->update([
                'estado' => self::ESTADO_FALLIDO,
                'mensaje_actual' => 'Proceso interrumpido y liberado automáticamente.',
                'error_detalle' => 'El proceso superó el tiempo de inactividad sin actualizar progreso.',
                'finalizado_at' => now(),
            ]);

        return self::with('lapso')
            ->whereIn('estado', [self::ESTADO_PENDIENTE, self::ESTADO_EN_PROCESO])
            ->when($anioEscolarId !== null, fn ($q) => $q->whereHas('lapso', fn ($lq) => $lq->where('anio_escolar_id', $anioEscolarId)))
            ->latest('id')
            ->first();
    }

    public static function hayCierreEnProceso(?int $anioEscolarId = null): bool
    {
        return self::activoActual($anioEscolarId) !== null;
    }
}
