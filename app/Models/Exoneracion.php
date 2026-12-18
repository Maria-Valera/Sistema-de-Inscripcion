<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exoneracion extends Model
{
    use HasFactory;

    public const ESTADO_SOLICITADA = 'solicitada';
    public const ESTADO_VALIDADA = 'validada';
    public const ESTADO_APLICADA = 'aplicada';
    public const ESTADO_RECHAZADA = 'rechazada';

    protected $table = 'exoneracions';

    protected $fillable = [
        'anio_escolar_id',
        'inscripcion_id',
        'lapso_id',
        'area_formacion_id',
        'motivo',
        'documento_soporte',
        'estado',
        'solicitado_por_id',
        'validado_por_id',
        'aplicado_por_id',
        'observacion_validacion',
        'solicitado_at',
        'validado_at',
        'aplicado_at',
    ];

    protected $casts = [
        'solicitado_at' => 'datetime',
        'validado_at' => 'datetime',
        'aplicado_at' => 'datetime',
    ];

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function lapso(): BelongsTo
    {
        return $this->belongsTo(Lapso::class, 'lapso_id');
    }

    public function areaFormacion(): BelongsTo
    {
        return $this->belongsTo(AreaFormacion::class, 'area_formacion_id');
    }

    public function solicitadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por_id');
    }

    public function validadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validado_por_id');
    }

    public function aplicadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aplicado_por_id');
    }

    public function calificacions(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'exoneracion_id');
    }

    public function esLapsoCompleto(): bool
    {
        return $this->area_formacion_id === null;
    }
}
