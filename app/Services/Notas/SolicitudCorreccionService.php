<?php

namespace App\Services\Notas;

use App\Enums\AccionHistorial;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\OrigenNotaLapso;
use App\Models\Calificacion;
use App\Models\CalificacionHistorial;
use App\Models\ConfiguracionEvaluacion;
use App\Models\CorteNota;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Models\NotaLapsoHistorial;
use App\Models\SolicitudCorreccion;
use App\Models\User;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Support\Facades\DB;

class SolicitudCorreccionService
{
    public function __construct(
        private readonly RedondeoNotaService $redondeo
    ) {}

    /**
     * Registra una solicitud de corrección sobre una nota de corte cerrado o calificación de lapso cerrado.
     */
    public function solicitar(array $datos, User $solicitante): SolicitudCorreccion
    {
        if (! AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permiten solicitudes de corrección.');
        }

        $calificacionId = ! empty($datos['calificacion_id']) ? (int) $datos['calificacion_id'] : null;
        $corteNotaId = ! empty($datos['corte_nota_id']) ? (int) $datos['corte_nota_id'] : null;

        if (($calificacionId !== null) === ($corteNotaId !== null)) {
            throw new DomainException('Debe seleccionar exactamente una calificación de lapso o una nota de corte.');
        }

        $anioId = AnioEscolarSeleccionado::id();
        $notaNueva = isset($datos['nota_nueva']) && $datos['nota_nueva'] !== '' ? (int) $datos['nota_nueva'] : null;
        $literalNueva = isset($datos['literal_nueva']) && $datos['literal_nueva'] !== ''
            ? strtoupper(trim((string) $datos['literal_nueva']))
            : null;

        if ($corteNotaId !== null) {
            $corteNota = CorteNota::with(['corte', 'lapso', 'cargaAcademica.calendarioAcademico'])
                ->findOrFail($corteNotaId);

            if ($anioId && (int) $corteNota->lapso->anio_escolar_id !== $anioId) {
                throw new DomainException('La nota de corte no pertenece al año escolar seleccionado.');
            }

            if ($corteNota->corte->estado !== EstadoCorte::Cerrado) {
                throw new DomainException('Solo se pueden solicitar correcciones cuando el corte está cerrado.');
            }

            $this->verificarAccesoDocente($corteNota->cargaAcademica?->docente_id, $solicitante);

            if ($notaNueva === null || $notaNueva < 1 || $notaNueva > 20) {
                throw new DomainException('La nota nueva del corte debe estar entre 1 y 20.');
            }

            if (SolicitudCorreccion::where('corte_nota_id', $corteNota->id)
                ->where('estado', SolicitudCorreccion::ESTADO_PENDIENTE)
                ->exists()) {
                throw new DomainException('Ya existe una solicitud pendiente para esta nota de corte.');
            }

            return SolicitudCorreccion::create([
                'anio_escolar_id' => $corteNota->lapso->anio_escolar_id,
                'calificacion_id' => null,
                'corte_nota_id' => $corteNota->id,
                'nota_anterior' => (int) $corteNota->nota_corte,
                'literal_anterior' => null,
                'nota_nueva' => $notaNueva,
                'literal_nueva' => null,
                'motivo' => trim((string) $datos['motivo']),
                'estado' => SolicitudCorreccion::ESTADO_PENDIENTE,
                'solicitado_por_id' => $solicitante->id,
                'solicitado_at' => now(),
            ]);
        }

        $calificacion = Calificacion::with(['lapso', 'cargaAcademica'])
            ->findOrFail($calificacionId);

        if ($anioId && (int) $calificacion->lapso->anio_escolar_id !== $anioId) {
            throw new DomainException('La calificación no pertenece al año escolar seleccionado.');
        }

        if ($calificacion->lapso->estado !== EstadoLapso::Cerrado) {
            throw new DomainException('Solo se pueden solicitar correcciones cuando el lapso está cerrado.');
        }

        $this->verificarAccesoDocente($calificacion->cargaAcademica?->docente_id, $solicitante);

        $esLiteral = $calificacion->literal !== null && $calificacion->literal !== '';
        if ($esLiteral) {
            if ($literalNueva === null || ! in_array($literalNueva, ['A', 'B', 'C', 'D', 'E'], true)) {
                throw new DomainException('La calificación literal nueva debe ser A, B, C, D o E.');
            }
            $notaNueva = null;
        } else {
            if ($notaNueva === null || $notaNueva < 1 || $notaNueva > 20) {
                throw new DomainException('La nota nueva debe estar entre 1 y 20.');
            }
            $literalNueva = null;
        }

        if (SolicitudCorreccion::where('calificacion_id', $calificacion->id)
            ->where('estado', SolicitudCorreccion::ESTADO_PENDIENTE)
            ->exists()) {
            throw new DomainException('Ya existe una solicitud pendiente para esta calificación.');
        }

        return SolicitudCorreccion::create([
            'anio_escolar_id' => $calificacion->lapso->anio_escolar_id,
            'calificacion_id' => $calificacion->id,
            'corte_nota_id' => null,
            'nota_anterior' => $calificacion->nota !== null ? (int) $calificacion->nota : null,
            'literal_anterior' => $calificacion->literal,
            'nota_nueva' => $notaNueva,
            'literal_nueva' => $literalNueva,
            'motivo' => trim((string) $datos['motivo']),
            'estado' => SolicitudCorreccion::ESTADO_PENDIENTE,
            'solicitado_por_id' => $solicitante->id,
            'solicitado_at' => now(),
        ]);
    }

    /**
     * Resuelve (aprueba o rechaza) una solicitud de corrección.
     * Solo Control de Estudios (Admin/Subdirectora) distinto de quien la pidió puede resolverla.
     */
    public function resolver(
        SolicitudCorreccion $solicitud,
        string $decision,
        User $resolutor,
        ?string $comentario = null,
        ?string $ip = null
    ): SolicitudCorreccion {
        if (! AnioEscolarSeleccionado::esActual()) {
            throw new DomainException('El año escolar seleccionado es de solo lectura. No se permite resolver solicitudes.');
        }

        if (! $solicitud->estaPendiente()) {
            throw new DomainException('Esta solicitud ya fue resuelta anteriormente.');
        }

        if ($resolutor->esSoloDocente()) {
            throw new DomainException('Un docente no puede resolver solicitudes de corrección; corresponde a Control de Estudios.');
        }

        if ((int) $resolutor->id === (int) $solicitud->solicitado_por_id) {
            throw new DomainException('Quien solicitó la corrección no puede aprobarla ni rechazarla.');
        }

        if (! in_array($decision, [SolicitudCorreccion::ESTADO_APROBADA, SolicitudCorreccion::ESTADO_RECHAZADA], true)) {
            throw new DomainException('La decisión debe ser aprobada o rechazada.');
        }

        return DB::transaction(function () use ($solicitud, $decision, $resolutor, $comentario, $ip): SolicitudCorreccion {
            $ahora = now();

            $solicitud->update([
                'estado' => $decision,
                'resuelto_por_id' => $resolutor->id,
                'comentario_resolucion' => $comentario ? trim($comentario) : null,
                'resuelto_at' => $ahora,
            ]);

            if ($decision === SolicitudCorreccion::ESTADO_RECHAZADA) {
                return $solicitud->fresh();
            }

            if ($solicitud->corte_nota_id !== null) {
                $this->aplicarCorreccionCorte($solicitud, $resolutor, $ip, $ahora);
            } else {
                $this->aplicarCorreccionCalificacion($solicitud, $resolutor, $ip, $ahora);
            }

            return $solicitud->fresh();
        });
    }

    private function aplicarCorreccionCorte(SolicitudCorreccion $solicitud, User $resolutor, ?string $ip, $ahora): void
    {
        $corteNota = CorteNota::with(['lapso', 'cargaAcademica'])
            ->lockForUpdate()
            ->findOrFail($solicitud->corte_nota_id);

        $notaAnterior = (int) $corteNota->nota_corte;
        $notaNueva = (int) $solicitud->nota_nueva;

        $corteNota->update([
            'nota_corte' => $notaNueva,
            'nota_art_112' => $corteNota->nota_art_112 !== null ? $notaNueva : null,
            'observacion' => trim(($corteNota->observacion ? $corteNota->observacion . ' · ' : '') . 'Corrección aprobada #' . $solicitud->id),
        ]);

        CalificacionHistorial::create([
            'calificacion_id' => null,
            'corte_nota_id' => $corteNota->id,
            'accion' => AccionHistorial::CorreccionAprobada,
            'nota_anterior' => $notaAnterior,
            'nota_nueva' => $notaNueva,
            'literal_anterior' => null,
            'literal_nueva' => null,
            'motivo' => $solicitud->motivo,
            'solicitud_correccion_id' => $solicitud->id,
            'user_id' => $resolutor->id,
            'ip_address' => $ip,
            'created_at' => $ahora,
        ]);

        // Si el lapso ya tiene calificación consolidada, recalcularla y registrar en nota_lapso_historials
        $calificacion = Calificacion::where('carga_academica_id', $corteNota->carga_academica_id)
            ->where('lapso_id', $corteNota->lapso_id)
            ->where('inscripcion_id', $corteNota->inscripcion_id)
            ->first();

        if (! $calificacion) {
            return;
        }

        $config = $this->configDelAnio($corteNota->lapso->anio_escolar_id);
        $cortesLapso = CorteNota::where('carga_academica_id', $corteNota->carga_academica_id)
            ->where('lapso_id', $corteNota->lapso_id)
            ->where('inscripcion_id', $corteNota->inscripcion_id)
            ->get();
        $cantidadCortes = max(1, Lapso::withCount('cortes')->find($corteNota->lapso_id)?->cortes_count ?? $cortesLapso->count());

        $notaCalculada = round($cortesLapso->sum(fn (CorteNota $cn) => $cn->notaEfectiva()) / $cantidadCortes, 2);
        $notaEntera = $this->redondeo->redondear(
            $notaCalculada,
            $config->regla_redondeo,
            (int) $config->nota_minima,
            (int) $config->nota_maxima
        );

        $calificacion->update([
            'nota_calculada' => $notaCalculada,
            'nota' => $notaEntera,
        ]);

        $this->actualizarNotaLapsoYHistorial(
            $calificacion,
            $notaEntera,
            $solicitud,
            $config,
            $resolutor,
            $ip,
            $ahora
        );
    }

    private function aplicarCorreccionCalificacion(SolicitudCorreccion $solicitud, User $resolutor, ?string $ip, $ahora): void
    {
        $calificacion = Calificacion::with(['lapso', 'cargaAcademica'])
            ->lockForUpdate()
            ->findOrFail($solicitud->calificacion_id);

        $notaAnterior = $calificacion->nota !== null ? (int) $calificacion->nota : null;
        $literalAnterior = $calificacion->literal;

        $calificacion->update([
            'nota' => $solicitud->nota_nueva,
            'nota_calculada' => $solicitud->nota_nueva ?? $calificacion->nota_calculada,
            'literal' => $solicitud->literal_nueva,
        ]);

        CalificacionHistorial::create([
            'calificacion_id' => $calificacion->id,
            'corte_nota_id' => null,
            'accion' => AccionHistorial::CorreccionAprobada,
            'nota_anterior' => $notaAnterior,
            'nota_nueva' => $solicitud->nota_nueva,
            'literal_anterior' => $literalAnterior,
            'literal_nueva' => $solicitud->literal_nueva,
            'motivo' => $solicitud->motivo,
            'solicitud_correccion_id' => $solicitud->id,
            'user_id' => $resolutor->id,
            'ip_address' => $ip,
            'created_at' => $ahora,
        ]);

        if ($solicitud->nota_nueva !== null) {
            $config = $this->configDelAnio($calificacion->lapso->anio_escolar_id);
            $this->actualizarNotaLapsoYHistorial(
                $calificacion,
                (int) $solicitud->nota_nueva,
                $solicitud,
                $config,
                $resolutor,
                $ip,
                $ahora
            );
        }
    }

    private function actualizarNotaLapsoYHistorial(
        Calificacion $calificacion,
        int $notaNueva,
        SolicitudCorreccion $solicitud,
        ConfiguracionEvaluacion $config,
        User $resolutor,
        ?string $ip,
        $ahora
    ): void {
        $areaId = $calificacion->cargaAcademica?->area_formacion_id;
        if (! $areaId) {
            return;
        }

        $notaLapso = NotaLapso::where('calificacion_id', $calificacion->id)->first()
            ?? NotaLapso::where('inscripcion_id', $calificacion->inscripcion_id)
                ->where('area_formacion_id', $areaId)
                ->where('lapso_id', $calificacion->lapso_id)
                ->first();

        if (! $notaLapso) {
            return;
        }

        $lapsoActual = $calificacion->lapso;
        $previas = NotaLapso::where('inscripcion_id', $calificacion->inscripcion_id)
            ->where('area_formacion_id', $areaId)
            ->whereHas('lapso', fn ($q) => $q
                ->where('anio_escolar_id', $lapsoActual->anio_escolar_id)
                ->where('numero', '<', $lapsoActual->numero))
            ->pluck('nota_lapso');

        $sumaLapsos = (int) $previas->sum() + $notaNueva;
        $lapsosCursados = $previas->count() + 1;
        $notaDefinitiva = $this->redondeo->redondear(
            $sumaLapsos / $lapsosCursados,
            $config->regla_redondeo,
            (int) $config->nota_minima,
            (int) $config->nota_maxima
        );

        $notaAnterior = (int) $notaLapso->nota_lapso;

        $notaLapso->update([
            'nota_lapso' => $notaNueva,
            'nota_definitiva' => $notaDefinitiva,
            'aprobada' => $notaDefinitiva >= (int) $config->nota_aprobatoria,
            'origen' => OrigenNotaLapso::Ajustada,
            'justificacion_ajuste' => $solicitud->motivo,
        ]);

        NotaLapsoHistorial::create([
            'nota_lapso_id' => $notaLapso->id,
            'nota_anterior' => $notaAnterior,
            'nota_nueva' => $notaNueva,
            'origen_nuevo' => OrigenNotaLapso::Ajustada,
            'motivo' => $solicitud->motivo,
            'solicitud_correccion_id' => $solicitud->id,
            'user_id' => $resolutor->id,
            'ip_address' => $ip,
            'created_at' => $ahora,
        ]);
    }

    private function verificarAccesoDocente(?int $cargaDocenteId, User $usuario): void
    {
        if (! $usuario->esSoloDocente()) {
            return;
        }

        $docenteId = $usuario->docente?->id;
        if (! $docenteId || (int) $cargaDocenteId !== (int) $docenteId) {
            throw new DomainException('Solo puedes solicitar correcciones sobre tus propias cargas académicas.');
        }
    }

    private function configDelAnio(int $anioEscolarId): ConfiguracionEvaluacion
    {
        return ConfiguracionEvaluacion::where('anio_escolar_id', $anioEscolarId)->first()
            ?? new ConfiguracionEvaluacion([
                'nota_minima' => 1,
                'nota_maxima' => 20,
                'nota_aprobatoria' => 10,
                'regla_redondeo' => 'half_up',
            ]);
    }
}
