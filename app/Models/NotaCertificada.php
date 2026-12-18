<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaCertificada extends Model
{
    use HasFactory;

    public const TIPO_NUMERICA = 'numerica';
    public const TIPO_LITERAL = 'literal';
    public const TIPO_EXONERADA = 'exonerada';

    protected $table = 'nota_certificadas';

    protected $fillable = [
        'anio_escolar_id',
        'inscripcion_id',
        'pensum_origen_id',
        'pensum_destino_id',
        'grado_id',
        'area_formacion_id',
        'conversion_regla_id',
        'tipo_resultado',
        'nota_certificada',
        'literal_certificado',
        'tipo_evaluacion_original',
        'fecha_evaluacion_original',
        'observacion',
        'emitida_por_id',
        'emitida_at',
    ];

    protected $casts = [
        'nota_certificada' => 'integer',
        'fecha_evaluacion_original' => 'date',
        'emitida_at' => 'datetime',
    ];

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function pensumOrigen(): BelongsTo
    {
        return $this->belongsTo(Pensum::class, 'pensum_origen_id');
    }

    public function pensumDestino(): BelongsTo
    {
        return $this->belongsTo(Pensum::class, 'pensum_destino_id');
    }

    public function grado(): BelongsTo
    {
        return $this->belongsTo(Grado::class, 'grado_id');
    }

    public function areaFormacion(): BelongsTo
    {
        return $this->belongsTo(AreaFormacion::class, 'area_formacion_id');
    }

    public function conversionRegla(): BelongsTo
    {
        return $this->belongsTo(ConversionRegla::class, 'conversion_regla_id');
    }

    public function emitidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emitida_por_id');
    }
}
