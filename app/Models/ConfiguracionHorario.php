<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConfiguracionHorario extends Model
{
    use HasFactory;

    protected $table = 'configuracion_horario';

    protected $fillable = [
        'hora_inicio',
        'numero_bloques',
        'bloque_fin_manana',
        'duracion_bloque_min',
        'minutos_entre_bloques',
    ];

    protected $casts = [
        'numero_bloques' => 'integer',
        'bloque_fin_manana' => 'integer',
        'duracion_bloque_min' => 'integer',
        'minutos_entre_bloques' => 'integer',
    ];

    public function bloqueFinMananaEfectivo(): int
    {
        return $this->bloque_fin_manana ?? (int) floor($this->numero_bloques / 2);
    }

    public function recesos(): HasMany
    {
        return $this->hasMany(RecesoHorario::class, 'configuracion_horario_id')
            ->orderBy('despues_de_bloque');
    }
}
