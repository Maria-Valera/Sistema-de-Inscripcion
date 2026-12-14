<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Personal extends Model
{
    use HasFactory;

    protected $table = 'personal';

    public const TIPO_ADMINISTRATIVO = 'administrativo';
    public const TIPO_OBRERO = 'obrero';

    public const JORNADA_COMPLETA = 'completa';
    public const JORNADA_PARCIAL = 'parcial';
    public const JORNADA_ROTATIVA = 'rotativa';

    public const CARGOS = [
        'Coordinador',
        'Secretaria',
        'Vigilante',
        'Obrero de mantenimiento',
        'Personal de limpieza',
        'Jefe de laboratorio',
        'Otro',
    ];

    protected $fillable = [
        'persona_id',
        'tipo',
        'tipo_jornada',
        'bloques_por_dia',
        'cargo',
        'status',
    ];

    protected $casts = [
        'bloques_por_dia' => 'integer',
        'status'          => 'boolean',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function horarioLaboral(): HasMany
    {
        return $this->hasMany(HorarioLaboral::class, 'personal_id');
    }
}
