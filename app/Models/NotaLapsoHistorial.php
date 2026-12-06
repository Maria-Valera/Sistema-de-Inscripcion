<?php

namespace App\Models;

use App\Enums\OrigenNotaLapso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaLapsoHistorial extends Model
{
    protected $table = 'nota_lapso_historials';

    public $timestamps = false;

    protected $fillable = [
        'nota_lapso_id',
        'nota_anterior',
        'nota_nueva',
        'origen_nuevo',
        'motivo',
        'solicitud_correccion_id',
        'user_id',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'nota_anterior' => 'integer',
        'nota_nueva' => 'integer',
        'origen_nuevo' => OrigenNotaLapso::class,
        'created_at' => 'datetime',
    ];

    public function notaLapso(): BelongsTo
    {
        return $this->belongsTo(NotaLapso::class, 'nota_lapso_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
