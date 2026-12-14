<?php

namespace App\Models;

use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotaLapso extends Model
{
    protected $table = 'nota_lapsos';

    protected $attributes = [
        'origen' => 'docente',
        'estado' => 'borrador',
    ];

    protected $fillable = [
        'inscripcion_id',
        'area_formacion_id',
        'lapso_id',
        'calificacion_id',
        'inasistencias',
        'porcentaje_inasistencias',
        'nota_lapso',
        'nota_definitiva',
        'aprobada',
        'observacion_cualitativa',
        'origen',
        'estado',
        'justificacion_ajuste',
        'cargado_por_id',
        'registrada_at',
    ];

    protected $casts = [
        'inasistencias' => 'integer',
        'porcentaje_inasistencias' => 'decimal:2',
        'nota_lapso' => 'integer',
        'nota_definitiva' => 'integer',
        'aprobada' => 'boolean',
        'origen' => OrigenNotaLapso::class,
        'estado' => EstadoNotaLapso::class,
        'registrada_at' => 'datetime',
    ];

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function areaFormacion(): BelongsTo
    {
        return $this->belongsTo(AreaFormacion::class, 'area_formacion_id');
    }

    public function lapso(): BelongsTo
    {
        return $this->belongsTo(Lapso::class, 'lapso_id');
    }

    public function calificacion(): BelongsTo
    {
        return $this->belongsTo(Calificacion::class, 'calificacion_id');
    }

    public function cargadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cargado_por_id');
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(NotaLapsoHistorial::class, 'nota_lapso_id')
            ->orderByDesc('created_at');
    }
}
