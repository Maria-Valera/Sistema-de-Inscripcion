<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Evaluacion extends Model
{
    protected $table = 'evaluacions';

    protected $fillable = [
        'carga_academica_id',
        'corte_id',
        'nombre',
        'descripcion',
        'fecha_evaluacion',
        'ponderacion',
        'activa',
        'creado_por_id',
    ];

    protected $casts = [
        'fecha_evaluacion' => 'date',
        'ponderacion' => 'decimal:2',
        'activa' => 'boolean',
    ];

    public function cargaAcademica(): BelongsTo
    {
        return $this->belongsTo(CargaAcademica::class, 'carga_academica_id');
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class, 'corte_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_id');
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(CalificacionEvaluacion::class, 'evaluacion_id');
    }

    public function alertaRendimiento(): HasOne
    {
        return $this->hasOne(AlertaRendimiento::class, 'evaluacion_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }
}
