<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reparacion extends Model
{
    public const ESTADO_CONVOCADO = 'convocado';
    public const ESTADO_APROBADA = 'aprobada';
    public const ESTADO_REPROBADA = 'reprobada';
    public const ESTADO_NO_PRESENTO = 'no_presento';

    protected $table = 'reparacions';

    protected $fillable = [
        'anio_escolar_id',
        'inscripcion_id',
        'area_formacion_id',
        'nota_definitiva_previa',
        'literal_previo',
        'es_cualitativa',
        'nota_reparacion',
        'literal_reparacion',
        'estado',
        'fecha_evaluacion',
        'observacion',
        'registrado_por_id',
        'registrado_at',
    ];

    protected $casts = [
        'nota_definitiva_previa' => 'integer',
        'nota_reparacion' => 'integer',
        'es_cualitativa' => 'boolean',
        'fecha_evaluacion' => 'date',
        'registrado_at' => 'datetime',
    ];

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function areaFormacion(): BelongsTo
    {
        return $this->belongsTo(AreaFormacion::class, 'area_formacion_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por_id');
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            self::ESTADO_APROBADA => 'Aprobada en Reparación',
            self::ESTADO_REPROBADA => 'Reprobada en Reparación',
            self::ESTADO_NO_PRESENTO => 'No Presentó',
            default => 'Convocado (Pendiente)',
        };
    }
}
