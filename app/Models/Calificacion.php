<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Calificacion extends Model
{
    protected $table = 'calificacions';

    protected $fillable = [
        'carga_academica_id',
        'lapso_id',
        'inscripcion_id',
        'nota_calculada',
        'nota',
        'literal',
        'exoneracion_id',
        'inasistencias',
        'porcentaje_inasistencias',
        'observacion',
        'cargado_por_id',
        'cargado_at',
    ];

    protected $casts = [
        'nota_calculada' => 'decimal:2',
        'nota' => 'integer',
        'inasistencias' => 'integer',
        'porcentaje_inasistencias' => 'decimal:2',
        'cargado_at' => 'datetime',
    ];

    public function cargaAcademica(): BelongsTo
    {
        return $this->belongsTo(CargaAcademica::class, 'carga_academica_id');
    }

    public function lapso(): BelongsTo
    {
        return $this->belongsTo(Lapso::class, 'lapso_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function cargadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cargado_por_id');
    }

    public function notaLapso(): HasOne
    {
        return $this->hasOne(NotaLapso::class, 'calificacion_id');
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(CalificacionHistorial::class, 'calificacion_id')
            ->orderByDesc('created_at');
    }

    public function exoneracion(): BelongsTo
    {
        return $this->belongsTo(Exoneracion::class, 'exoneracion_id');
    }
}
