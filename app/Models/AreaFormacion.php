<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AreaFormacion extends Model
{
    use HasFactory;
    protected $table = 'area_formacions';

    protected $fillable = [
        'nombre_area_formacion',
        'codigo_area',
        'siglas',
        /** Número de bloques pedagógicos de 45 minutos por semana (ej. 4 = 2 sesiones de 90 min). */
        'bloques_semanales',
        'aula_id',
        'status',
    ];

    protected $appends = ['es_especializada'];

    public function grados()
    {
        return $this->belongsToMany(Grado::class, 'grado_area_formacions')
                    ->withPivot('status')
                    ->withTimestamps();
    }

    public function aula()
    {
        return $this->belongsTo(Aula::class, 'aula_id', 'id_aula');
    }

    public function posiciones()
    {
        return $this->hasMany(AreaFormacionPosicion::class, 'area_formacion_id');
    }

    public function getEsEspecializadaAttribute(): bool
    {
        if (!$this->aula_id) {
            return false;
        }
        $tipoAula = $this->relationLoaded('aula')
            ? $this->aula?->tipo_aula
            : $this->aula()->value('tipo_aula');
        return $tipoAula !== 'Aula Regular';
    }
}
