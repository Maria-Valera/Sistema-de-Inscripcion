<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfiguracionReporte extends Model
{
    protected $table = 'configuracion_reportes';

    protected $fillable = [
        'clave',
        'nombre',
        'tamano_hoja',
        'ancho_mm',
        'alto_mm',
        'orientacion',
        'margen_superior',
        'margen_derecho',
        'margen_inferior',
        'margen_izquierdo',
        'fuente',
        'tamano_fuente',
        'color_primario',
        'color_acento',
        'mostrar_logo',
        'logo_path',
        'logo_tamano_px',
        'encabezado_superior',
        'titulo',
        'subtitulo',
        'cuerpo_texto',
        'pie_pagina',
        'firma_1',
        'firma_2',
        'firma_3',
        'campos_visibles',
        'campos_extra',
        'actualizado_por_id',
    ];

    protected $casts = [
        'ancho_mm' => 'integer',
        'alto_mm' => 'integer',
        'margen_superior' => 'integer',
        'margen_derecho' => 'integer',
        'margen_inferior' => 'integer',
        'margen_izquierdo' => 'integer',
        'tamano_fuente' => 'float',
        'mostrar_logo' => 'boolean',
        'logo_tamano_px' => 'integer',
        'campos_visibles' => 'array',
        'campos_extra' => 'array',
    ];

    public function actualizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por_id');
    }

    /** Indica si un campo/columna está activado en este reporte (por defecto true si no existe la clave). */
    public function campoActivo(string $campo, bool $default = true): bool
    {
        $mapa = $this->campos_visibles ?? [];

        return array_key_exists($campo, $mapa) ? (bool) $mapa[$campo] : $default;
    }

    /**
     * Devuelve el argumento listo para DomPDF->setPaper($paper, $orientation).
     * Soporta 'letter', 'legal', 'a4' o personalizado en mm convertido a puntos tipográficos (1 mm = 2.83465 pt).
     *
     * @return array{0: string|array<int, float>, 1: string}
     */
    public function papelDompdf(): array
    {
        $orient = in_array($this->orientacion, ['portrait', 'landscape'], true) ? $this->orientacion : 'portrait';

        if ($this->tamano_hoja === 'custom' && $this->ancho_mm >= 100 && $this->alto_mm >= 100) {
            $wPt = round($this->ancho_mm * 2.83465, 2);
            $hPt = round($this->alto_mm * 2.83465, 2);

            return [[0, 0, $wPt, $hPt], $orient];
        }

        $hoja = in_array($this->tamano_hoja, ['letter', 'legal', 'a4'], true) ? $this->tamano_hoja : 'letter';

        return [$hoja, $orient];
    }

    /** Resuelve la ruta absoluta del logo personalizado (o null si usa el logo por defecto del plantel). */
    public function rutaLogoAbsoluta(): ?string
    {
        if (! $this->mostrar_logo) {
            return null;
        }

        if ($this->logo_path) {
            $cand = storage_path('app/public/' . ltrim($this->logo_path, '/'));
            if (is_file($cand)) {
                return $cand;
            }
        }

        return null;
    }
}
