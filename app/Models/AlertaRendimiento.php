<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertaRendimiento extends Model
{
    public const TIPO_SECCION_CORTE = 'seccion_corte';
    public const TIPO_ESTUDIANTE_CORTES = 'estudiante_cortes';

    protected $table = 'alertas_rendimiento';

    protected $fillable = [
        'tipo',
        'carga_academica_id',
        'lapso_id',
        'corte_id',
        'inscripcion_id',
        'porcentaje_reprobados',
        'cortes_reprobados',
        'detalle',
        'fecha_alerta',
    ];

    protected $casts = [
        'porcentaje_reprobados' => 'decimal:2',
        'cortes_reprobados' => 'integer',
        'fecha_alerta' => 'datetime',
    ];

    public function cargaAcademica(): BelongsTo
    {
        return $this->belongsTo(CargaAcademica::class, 'carga_academica_id');
    }

    public function lapso(): BelongsTo
    {
        return $this->belongsTo(Lapso::class, 'lapso_id');
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class, 'corte_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }
}
