<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaMateriaPendiente extends Model
{
    protected $table = 'nota_materia_pendientes';

    protected $fillable = [
        'inscripcion_id',
        'area_formacion_id',
        'carga_academica_id',
        'momento',
        'nota',
        'observacion',
        'cargado_por_id',
        'cargado_at',
    ];

    protected $casts = [
        'momento' => 'integer',
        'nota' => 'integer',
        'cargado_at' => 'datetime',
    ];

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function areaFormacion(): BelongsTo
    {
        return $this->belongsTo(AreaFormacion::class, 'area_formacion_id');
    }

    public function cargaAcademica(): BelongsTo
    {
        return $this->belongsTo(CargaAcademica::class, 'carga_academica_id');
    }

    public function cargadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cargado_por_id');
    }
}
