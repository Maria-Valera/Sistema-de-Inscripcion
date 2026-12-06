<?php

namespace App\Models;

use App\Enums\EstadoLapso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapso extends Model
{
    protected $table = 'lapsos';

    // Valor por defecto tambien en el modelo (asi un registro recien creado ya lo trae).
    protected $attributes = [
        'estado' => 'planificado',
    ];

    protected $fillable = [
        'anio_escolar_id',
        'calendario_academico_id',
        'numero',
        'nombre',
        'fecha_inicio',
        'fecha_fin',
        'fecha_limite_carga',
        'estado',
        'cerrado_por_id',
        'cerrado_at',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'fecha_limite_carga' => 'datetime',
        'estado' => EstadoLapso::class,
        'cerrado_at' => 'datetime',
    ];


        public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function calendarioAcademico(): BelongsTo
    {
        return $this->belongsTo(CalendarioAcademico::class, 'calendario_academico_id');
    }

    public function cortes(): HasMany
    {
        return $this->hasMany(Corte::class, 'lapso_id')->orderBy('numero');
    }

        /**
     * Total de puntos del lapso: la suma de los puntos de sus cortes (4 cortes de 20 = 80).
     * La nota del lapso es esa suma entre la cantidad de cortes (80 / 4 = 20).
     */
    public function puntosTotales(): float
    {
        return (float) ($this->cortes_sum_peso_lapso ?? $this->cortes()->sum('peso_lapso'));
    }

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por_id');
    }

    public function cargaLapsos(): HasMany
    {
        return $this->hasMany(CargaLapso::class, 'lapso_id');
    }

    public function corteNotas(): HasMany
    {
        return $this->hasMany(CorteNota::class, 'lapso_id');
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'lapso_id');
    }

    public function notaLapsos(): HasMany
    {
        return $this->hasMany(NotaLapso::class, 'lapso_id');
    }
}

