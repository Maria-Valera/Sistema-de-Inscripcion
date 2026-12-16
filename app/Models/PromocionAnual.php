<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromocionAnual extends Model
{
    public const ESTATUS_PROMOVIDO = 'promovido';
    public const ESTATUS_EN_REPARACION = 'en_reparacion';
    public const ESTATUS_PROMOVIDO_PENDIENTE = 'promovido_materia_pendiente';
    public const ESTATUS_REPROBADO = 'reprobado';

    protected $table = 'promocion_anuals';

    protected $fillable = [
        'anio_escolar_id',
        'inscripcion_id',
        'grado_id',
        'seccion_id',
        'estatus',
        'promedio_final',
        'areas_aprobadas',
        'areas_reprobadas',
        'areas_cualitativas_aprobadas',
        'areas_cualitativas_reprobadas',
        'areas_pendientes_reprobadas',
        'detalle_areas_reprobadas',
        'observacion',
        'procesado_por_id',
        'procesado_at',
    ];

    protected $casts = [
        'promedio_final' => 'decimal:2',
        'areas_aprobadas' => 'integer',
        'areas_reprobadas' => 'integer',
        'areas_cualitativas_aprobadas' => 'integer',
        'areas_cualitativas_reprobadas' => 'integer',
        'areas_pendientes_reprobadas' => 'integer',
        'detalle_areas_reprobadas' => 'array',
        'procesado_at' => 'datetime',
    ];

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function grado(): BelongsTo
    {
        return $this->belongsTo(Grado::class, 'grado_id');
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class, 'seccion_id');
    }

    public function procesadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'procesado_por_id');
    }

    public function etiquetaEstatus(): string
    {
        return match ($this->estatus) {
            self::ESTATUS_PROMOVIDO => 'Promovido',
            self::ESTATUS_EN_REPARACION => 'En Reparación',
            self::ESTATUS_PROMOVIDO_PENDIENTE => 'Promovido con Materia Pendiente',
            default => 'Reprobado (Repite el Año)',
        };
    }
}
