<?php

namespace App\Models;

use App\Enums\EstadoCalendario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalendarioAcademico extends Model
{
    /**
     * Nombre real de la tabla en la base de datos. Se especifica explícitamente
     * porque la migración la creó como "calendario_academico" (singular), y el
     * plural automático de Eloquent ("calendario_academicos") no coincide.
     */
    protected $table = 'calendario_academico';

    protected $fillable = [
        'anio_escolar_id',
        'estado',
        'fecha_confirmacion',
        'fecha_apertura_disponibilidad',
        'fecha_cierre_disponibilidad',
        'fecha_apertura_oferta_grupos',
        'fecha_cierre_oferta_grupos',
        'fecha_apertura_inscripcion_grupos',
        'fecha_cierre_inscripcion_grupos',
    ];

    protected $casts = [
        'estado' => EstadoCalendario::class,
        'fecha_confirmacion' => 'date',
        'fecha_apertura_disponibilidad' => 'date',
        'fecha_cierre_disponibilidad' => 'date',
        'fecha_apertura_oferta_grupos' => 'date',
        'fecha_cierre_oferta_grupos' => 'date',
        'fecha_apertura_inscripcion_grupos' => 'date',
        'fecha_cierre_inscripcion_grupos' => 'date',
    ];

    /**
     * Todo calendario académico nace automáticamente con los feriados nacionales
     * oficiales de Venezuela correspondientes al rango de su año escolar.
     */
    protected static function booted(): void
    {
        static::created(function (CalendarioAcademico $calendario) {
            (new \App\Services\Calendario\FeriadosNacionalesService())->poblarFeriadosPorDefecto($calendario);
        });
    }

    /**
     * Cada calendario académico pertenece a un único año escolar.
     * (relación inversa de ANIO_ESCOLARS ||--o| CALENDARIOS_ACADEMICOS del ERD)
     */
    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    /**
     * Un calendario académico tiene muchos días asociados,
     * sin importar si vinieron de PDF o de registro manual.
     */
    public function dias(): HasMany
    {
        return $this->hasMany(CalendarioDia::class, 'calendario_id');
    }

    /**
     * Atajo para solo los días ya confirmados de este calendario.
     * Es lo que el resto del sistema (inasistencias, procesos administrativos)
     * debería consultar siempre, nunca los candidatos sin confirmar.
     */
    public function diasConfirmados(): HasMany
    {
        return $this->dias()->where('confirmado', true);
    }

    public function estaConfirmado(): bool
    {
        return $this->estado === EstadoCalendario::Confirmado;
    }


    /**
     * Evalúa si la fecha actual se encuentra dentro de la ventana de disponibilidad docente.
     */
    public function estadoVentanaDisponibilidad(?\Carbon\Carbon $referencia = null): array
    {
        $res = $this->evaluarVentana(
            $this->fecha_apertura_disponibilidad,
            $this->fecha_cierre_disponibilidad,
            'solicitar disponibilidad',
            $referencia
        );
        $res['permite_solicitudes'] = $res['permite_accion'];

        return $res;
    }

    /**
     * Evalúa si la fecha actual se encuentra dentro de la ventana para ofertar Grupos Estables (Docente).
     */
    public function estadoOfertaGrupos(?\Carbon\Carbon $referencia = null): array
    {
        return $this->evaluarVentana(
            $this->fecha_apertura_oferta_grupos,
            $this->fecha_cierre_oferta_grupos,
            'ofertar grupos estables',
            $referencia
        );
    }

    /**
     * Evalúa si la fecha actual se encuentra dentro de la ventana para inscribirse en Grupos Estables (Representante).
     */
    public function estadoInscripcionGrupos(?\Carbon\Carbon $referencia = null): array
    {
        return $this->evaluarVentana(
            $this->fecha_apertura_inscripcion_grupos,
            $this->fecha_cierre_inscripcion_grupos,
            'inscribir en grupos estables',
            $referencia
        );
    }

    private function evaluarVentana(
        ?\Carbon\Carbon $aperturaRaw,
        ?\Carbon\Carbon $cierreRaw,
        string $accionTexto,
        ?\Carbon\Carbon $referencia = null
    ): array {
        $apertura = $aperturaRaw?->copy()->startOfDay();
        $cierre = $cierreRaw?->copy()->startOfDay();

        if (! $apertura || ! $cierre) {
            return [
                'estado' => 'sin_configurar',
                'fecha_apertura' => $apertura,
                'fecha_cierre' => $cierre,
                'fecha_apertura_formato' => null,
                'fecha_cierre_formato' => null,
                'permite_accion' => false,
                'mensaje' => "El período para {$accionTexto} aún no ha sido configurado.",
            ];
        }

        $hoy = ($referencia ?? now())->copy()->startOfDay();
        $aperturaFmt = $apertura->format('d/m/Y');
        $cierreFmt = $cierre->format('d/m/Y');

        if ($hoy->lt($apertura)) {
            return [
                'estado' => 'proxima',
                'fecha_apertura' => $apertura,
                'fecha_cierre' => $cierre,
                'fecha_apertura_formato' => $aperturaFmt,
                'fecha_cierre_formato' => $cierreFmt,
                'permite_accion' => false,
                'mensaje' => "El período para {$accionTexto} abrirá del {$aperturaFmt} al {$cierreFmt}.",
            ];
        }

        if ($hoy->gt($cierre)) {
            return [
                'estado' => 'cerrada',
                'fecha_apertura' => $apertura,
                'fecha_cierre' => $cierre,
                'fecha_apertura_formato' => $aperturaFmt,
                'fecha_cierre_formato' => $cierreFmt,
                'permite_accion' => false,
                'mensaje' => "El período para {$accionTexto} cerró. Fue del {$aperturaFmt} al {$cierreFmt}.",
            ];
        }

        return [
            'estado' => 'abierta',
            'fecha_apertura' => $apertura,
            'fecha_cierre' => $cierre,
            'fecha_apertura_formato' => $aperturaFmt,
            'fecha_cierre_formato' => $cierreFmt,
            'permite_accion' => true,
            'mensaje' => "El período para {$accionTexto} está abierto del {$aperturaFmt} al {$cierreFmt}.",
        ];
    }
}

