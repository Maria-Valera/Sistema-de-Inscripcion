<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalificacionEvaluacion extends Model
{
    protected $table = 'calificacion_evaluacions';

    protected $fillable = [
        'evaluacion_id',
        'inscripcion_id',
        'nota',
        'observacion',
        'cargado_por_id',
        'cargado_at',
    ];

    protected $casts = [
        'nota' => 'decimal:2',
        'cargado_at' => 'datetime',
    ];

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(Evaluacion::class, 'evaluacion_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function cargadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cargado_por_id');
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(CalificacionHistorial::class, 'calificacion_evaluacion_id')
            ->orderByDesc('created_at');
    }
}
