<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pensum extends Model
{
    use HasFactory;

    public const DIAS_HABILES_EDICION = 5;

    protected $table = 'pensums';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'anio_inicio',
        'anio_fin',
        'status',
    ];

    protected $casts = [
        'anio_inicio' => 'integer',
        'anio_fin'    => 'integer',
        'status'      => 'boolean',
    ];

    /**
     * Malla curricular asociada a este plan de estudio.
     */
    public function mallas(): HasMany
    {
        return $this->hasMany(GradoAreaFormacion::class, 'pensum_id');
    }

    /**
     * Secciones que cursan este pensum.
     */
    public function secciones(): HasMany
    {
        return $this->hasMany(Seccion::class, 'pensum_id');
    }

    /**
     * Retorna el único plan de estudio actualmente activo/vigente.
     */
    public static function activoActual(): ?self
    {
        return static::where('status', true)
            ->whereNull('anio_fin')
            ->orderByDesc('anio_inicio')
            ->first()
            ?? static::where('status', true)->orderByDesc('id')->first();
    }

    /**
     * Reglas de conversión donde este pensum es el plan de origen.
     */
    public function conversionesOrigen(): HasMany
    {
        return $this->hasMany(ConversionRegla::class, 'pensum_origen_id');
    }

    /**
     * Reglas de conversión donde este pensum es el plan de destino.
     */
    public function conversionesDestino(): HasMany
    {
        return $this->hasMany(ConversionRegla::class, 'pensum_destino_id');
    }

    /**
     * Indica si el plan de estudio se encuentra actualmente vigente.
     * Según la regla de negocio del MPPE: año fin vacío = vigente.
     */
    public function getEsVigenteAttribute(): bool
    {
        return $this->status && is_null($this->anio_fin);
    }

    /**
     * Scope para consultar solo pensums vigentes.
     */
    public function scopeVigentes($query)
    {
        return $query->where('status', true)->whereNull('anio_fin');
    }

    /**
     * Scope para filtrar por búsqueda (código o nombre).
     */
    public function scopeBuscar($query, ?string $termino)
    {
        if (empty($termino)) {
            return $query;
        }

        return $query->where(function ($q) use ($termino) {
            $q->where('codigo', 'like', "%{$termino}%")
              ->orWhere('nombre', 'like', "%{$termino}%");
        });
    }

    /**
     * Fecha límite (5 días hábiles desde la creación) para editar el pensum.
     */
    public function fechaLimiteEdicion(): ?Carbon
    {
        return $this->created_at?->copy()->addWeekdays(self::DIAS_HABILES_EDICION);
    }

    /**
     * Indica si el pensum aún se encuentra dentro de los 5 días hábiles permitidos para edición.
     */
    public function puedeEditarse(): bool
    {
        $limite = $this->fechaLimiteEdicion();

        return $limite ? now()->lessThanOrEqualTo($limite) : true;
    }
}

