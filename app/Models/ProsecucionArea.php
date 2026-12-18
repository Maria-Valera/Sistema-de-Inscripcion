<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProsecucionArea extends Model
{
    use HasFactory;

    public const MOMENTOS_VALIDOS = ['oct', 'dic', 'ene', 'jun'];

    public const CONDICION_APROBADA = 'aprobada';
    public const CONDICION_QUEDADA = 'quedada';
    public const CONDICION_REPROBADA = 'reprobada';
    public const CONDICION_EXONERADA = 'exonerada';

    public const PROCESO_REGULAR = 'regular';
    public const PROCESO_REVISION = 'revision';
    public const PROCESO_AREA_QUEDADA = 'area_quedada';

    protected $table = 'prosecucion_areas';

    protected $fillable = [
        'inscripcion_prosecucion_id',
        'inscripcion_id',
        'grado_area_formacion_id',
        'status',
        'condicion',
        'tipo_proceso',
        'momento',
        'nota_resultado',
        'carga_academica_id',
    ];

    protected $casts = [
        'status' => 'string',
        'nota_resultado' => 'integer',
    ];

    public function inscripcionProsecucion()
    {
        return $this->belongsTo(InscripcionProsecucion::class, 'inscripcion_prosecucion_id', 'id');
    }

    public function inscripcion()
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id', 'id');
    }

    public function gradoAreaFormacion()
    {
        return $this->belongsTo(GradoAreaFormacion::class, 'grado_area_formacion_id', 'id');
    }

    public function cargaAcademica()
    {
        return $this->belongsTo(CargaAcademica::class, 'carga_academica_id', 'id');
    }
}
