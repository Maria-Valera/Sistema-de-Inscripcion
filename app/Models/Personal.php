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

    protected $fillable = [
        'persona_id',
        'tipo',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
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
