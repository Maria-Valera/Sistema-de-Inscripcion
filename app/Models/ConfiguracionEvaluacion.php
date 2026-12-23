<?php

namespace App\Models;

use App\Enums\ReglaRedondeo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfiguracionEvaluacion extends Model
{
    public const MESES = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    public const MESES_POR_DEFECTO = [
        1 => 11, // Noviembre
        2 => 1,  // Enero
        3 => 2,  // Febrero
        4 => 7,  // Julio
    ];

    protected $table = 'configuracion_evaluacions';

    protected $fillable = [
        'anio_escolar_id',
        'nota_minima',
        'nota_maxima',
        'nota_aprobatoria',
        'regla_redondeo',
        'porcentaje_alerta_reprobados',
        'porcentaje_max_inasistencias',
        'max_lapsos',
        'momentos_quedada',
        'mes_momento_1',
        'mes_momento_2',
        'mes_momento_3',
        'mes_momento_4',
        'max_areas_pendientes',
    ];

    protected $casts = [
        'regla_redondeo' => ReglaRedondeo::class,
        'porcentaje_alerta_reprobados' => 'decimal:2',
        'porcentaje_max_inasistencias' => 'decimal:2',
        'mes_momento_1' => 'integer',
        'mes_momento_2' => 'integer',
        'mes_momento_3' => 'integer',
        'mes_momento_4' => 'integer',
    ];

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function mesDeMomento(int $momento): int
    {
        $campo = "mes_momento_{$momento}";

        return (int) ($this->{$campo} ?? self::MESES_POR_DEFECTO[$momento] ?? 1);
    }

    public static function nombreMes(int $mes, bool $abreviado = false): string
    {
        $nombre = self::MESES[$mes] ?? "Mes {$mes}";

        return $abreviado ? mb_substr($nombre, 0, 3) : $nombre;
    }

        public function porcentajeMaxInasistencias(): float
    {
        return (float) ($this->porcentaje_max_inasistencias ?? 70.00);
    }
}
