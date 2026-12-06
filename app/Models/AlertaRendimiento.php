<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertaRendimiento extends Model
{
    protected $table = 'alertas_rendimiento';

    protected $fillable = [
        'evaluacion_id',
        'porcentaje_reprobados',
        'fecha_alerta',
        'atendida',
        'atendida_por_id',
        'atendida_at',
    ];

    protected $casts = [
        'porcentaje_reprobados' => 'decimal:2',
        'fecha_alerta' => 'datetime',
        'atendida' => 'boolean',
        'atendida_at' => 'datetime',
    ];

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(Evaluacion::class, 'evaluacion_id');
    }

    public function atendidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendida_por_id');
    }
}
