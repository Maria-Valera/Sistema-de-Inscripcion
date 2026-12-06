<?php

namespace App\Models;

use App\Enums\AccionHistorial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalificacionHistorial extends Model
{
    protected $table = 'calificacion_historials';

    public $timestamps = false;

    protected $fillable = [
        'calificacion_id',
        'calificacion_evaluacion_id',
        'accion',
        'nota_anterior',
        'nota_nueva',
        'motivo',
        'solicitud_correccion_id',
        'user_id',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'accion' => AccionHistorial::class,
        'nota_anterior' => 'decimal:2',
        'nota_nueva' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function calificacion(): BelongsTo
    {
        return $this->belongsTo(Calificacion::class, 'calificacion_id');
    }

    public function calificacionEvaluacion(): BelongsTo
    {
        return $this->belongsTo(CalificacionEvaluacion::class, 'calificacion_evaluacion_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
