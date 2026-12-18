<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolicitudCorreccion extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_APROBADA = 'aprobada';
    public const ESTADO_RECHAZADA = 'rechazada';

    protected $table = 'solicitud_correccions';

    protected $fillable = [
        'anio_escolar_id',
        'calificacion_id',
        'corte_nota_id',
        'nota_anterior',
        'literal_anterior',
        'nota_nueva',
        'literal_nueva',
        'motivo',
        'estado',
        'solicitado_por_id',
        'resuelto_por_id',
        'comentario_resolucion',
        'solicitado_at',
        'resuelto_at',
    ];

    protected $casts = [
        'nota_anterior' => 'integer',
        'nota_nueva' => 'integer',
        'solicitado_at' => 'datetime',
        'resuelto_at' => 'datetime',
    ];

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function calificacion(): BelongsTo
    {
        return $this->belongsTo(Calificacion::class, 'calificacion_id');
    }

    public function corteNota(): BelongsTo
    {
        return $this->belongsTo(CorteNota::class, 'corte_nota_id');
    }

    public function solicitadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por_id');
    }

    public function resueltoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por_id');
    }

    public function calificacionHistorials(): HasMany
    {
        return $this->hasMany(CalificacionHistorial::class, 'solicitud_correccion_id');
    }

    public function notaLapsoHistorials(): HasMany
    {
        return $this->hasMany(NotaLapsoHistorial::class, 'solicitud_correccion_id');
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }
}
