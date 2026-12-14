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
        'bloque_inicio',
        'cargo',
        'status',
    ];

    protected $casts = [
        'bloques_por_dia' => 'integer',
        'bloque_inicio'   => 'integer',
        'status'          => 'boolean',
    ];

    /**
     * Calcula el rango efectivo [inicio, fin] de bloques para jornada parcial.
     *
     * @return array{inicio: int, fin: int, k: int, recortado: bool}
     */
    public function rangoParcial(int $maxBloques): array
    {
        $k = $this->bloques_por_dia
            ? max(1, (int) $this->bloques_por_dia)
            : max(1, intdiv($maxBloques, 2));
        $inicio = $this->bloque_inicio ? max(1, min((int) $this->bloque_inicio, $maxBloques)) : 1;
        $finTeorico = $inicio + $k - 1;
        $fin = min($finTeorico, $maxBloques);

        return [
            'inicio'    => $inicio,
            'fin'       => $fin,
            'k'         => $k,
            'recortado' => $finTeorico > $maxBloques,
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function horarioLaboral(): HasMany
    {
        return $this->hasMany(HorarioLaboral::class, 'personal_id');
    }
}
