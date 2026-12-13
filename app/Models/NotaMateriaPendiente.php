<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaMateriaPendiente extends Model
{
    public const ESTADO_EN_CURSO = 'en_curso';
    public const ESTADO_APROBADA = 'aprobada';
    public const ESTADO_REPROBADA = 'reprobada';

    protected $table = 'nota_materia_pendientes';

    protected $fillable = [
        'inscripcion_id',
        'area_formacion_id',
        'grado_origen_id',
        'carga_academica_id',
        'momento',
        'nota',
        'estado',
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

    public function gradoOrigen(): BelongsTo
    {
        return $this->belongsTo(Grado::class, 'grado_origen_id');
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
