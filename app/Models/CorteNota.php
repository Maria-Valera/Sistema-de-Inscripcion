<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CorteNota extends Model
{
    protected $table = 'corte_notas';

    protected $fillable = [
        'carga_academica_id',
        'corte_id',
        'lapso_id',
        'inscripcion_id',
        'nota_corte',
        'nota_art_112',
        'inasistencias',
        'observacion',
        'cargado_por_id',
        'cargado_at',
        'calculado_at',
    ];

    protected $casts = [
        'nota_corte' => 'integer',
        'nota_art_112' => 'integer',
        'inasistencias' => 'integer',
        'cargado_at' => 'datetime',
        'calculado_at' => 'datetime',
    ];

    /** Nota definitiva del corte: usa Art. 112 si fue aplicada, de lo contrario la nota de corte. */
    public function notaEfectiva(): int
    {
        return (int) ($this->nota_art_112 ?? $this->nota_corte);
    }

    public function cargaAcademica(): BelongsTo
    {
        return $this->belongsTo(CargaAcademica::class, 'carga_academica_id');
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class, 'corte_id');
    }

    public function lapso(): BelongsTo
    {
        return $this->belongsTo(Lapso::class, 'lapso_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function cargadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cargado_por_id');
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(CalificacionHistorial::class, 'corte_nota_id')
            ->orderByDesc('created_at');
    }
}
