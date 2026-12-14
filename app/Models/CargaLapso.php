<?php

namespace App\Models;

use App\Enums\EstadoCarga;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CargaLapso extends Model
{
    protected $table = 'carga_lapsos';

    protected $attributes = [
        'estado' => 'planificacion',
    ];

    protected $fillable = [
        'carga_academica_id',
        'lapso_id',
        'estado',
        'clases_impartidas',
        'entregada_at',
        'cerrada_por_id',
        'cerrada_at',
    ];

    protected $casts = [
        'estado' => EstadoCarga::class,
        'clases_impartidas' => 'integer',
        'entregada_at' => 'datetime',
        'cerrada_at' => 'datetime',
    ];

    public function cargaAcademica(): BelongsTo
    {
        return $this->belongsTo(CargaAcademica::class, 'carga_academica_id');
    }

    public function lapso(): BelongsTo
    {
        return $this->belongsTo(Lapso::class, 'lapso_id');
    }

    public function cerradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrada_por_id');
    }
}
