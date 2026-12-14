<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HorarioLaboral extends Model
{
    use HasFactory;

    protected $table = 'horario_laborals';

    protected $fillable = [
        'anio_escolar_id',
        'personal_id',
        'dia',
        'bloque',
        'turno',
        'responsabilidad',
    ];

    protected $casts = [
        'dia' => 'integer',
        'bloque' => 'integer',
    ];

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'personal_id');
    }
}
