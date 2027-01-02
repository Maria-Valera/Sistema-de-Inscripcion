<?php

namespace App\Models;

use App\Enums\CategoriaDia;
use App\Enums\ColorEvento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventoAnual extends Model
{
    public const CLAVES_MOVILES = [
        'lunes_carnaval' => 'Lunes de Carnaval (48 días antes de Pascua)',
        'martes_carnaval' => 'Martes de Carnaval (47 días antes de Pascua)',
        'jueves_santo' => 'Jueves Santo (3 días antes de Pascua)',
        'viernes_santo' => 'Viernes Santo (2 días antes de Pascua)',
    ];

    protected $table = 'eventos_anuales';

    protected $fillable = [
        'nombre',
        'mes',
        'dia',
        'es_movil',
        'clave_movil',
        'categoria',
        'es_efemeride',
        'aplica_personal',
        'aplica_estudiantes',
        'color',
        'programacion',
        'es_predeterminado',
        'activo',
    ];

    protected $casts = [
        'mes' => 'integer',
        'dia' => 'integer',
        'es_movil' => 'boolean',
        'categoria' => CategoriaDia::class,
        'es_efemeride' => 'boolean',
        'aplica_personal' => 'boolean',
        'aplica_estudiantes' => 'boolean',
        'color' => ColorEvento::class,
        'es_predeterminado' => 'boolean',
        'activo' => 'boolean',
    ];

    public function calendarioDias(): HasMany
    {
        return $this->hasMany(CalendarioDia::class, 'evento_anual_id');
    }

    public function etiquetaFecha(): string
    {
        if ($this->es_movil) {
            return match ($this->clave_movil) {
                'lunes_carnaval' => 'Móvil · Lunes de Carnaval',
                'martes_carnaval' => 'Móvil · Martes de Carnaval',
                'jueves_santo' => 'Móvil · Jueves Santo',
                'viernes_santo' => 'Móvil · Viernes Santo',
                default => 'Fecha móvil (Pascua)',
            };
        }

        $mesNom = ConfiguracionEvaluacion::nombreMes((int) $this->mes);

        return str_pad((string) $this->dia, 2, '0', STR_PAD_LEFT) . " de {$mesNom}";
    }

    public function colorEfectivo(): ColorEvento
    {
        return CalendarioDia::determinarColor(
            $this->categoria === CategoriaDia::NoLaborable,
            (bool) $this->aplica_personal,
            (bool) $this->aplica_estudiantes,
            (bool) $this->es_efemeride,
            $this->color
        );
    }
}
