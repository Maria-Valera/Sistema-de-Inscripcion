<?php

namespace App\Services\Notas;

use App\Enums\AccionHistorial;
use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\Calificacion;
use App\Models\CalificacionHistorial;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\EscalaLiteral;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CargaNotasService
{
    /**
     * Determina si una carga académica se califica con escala cualitativa (letra A-E por lapso):
     * - Grupos estables / de interés (tipo = grupo_estable).
     * - Áreas de formación configuradas como escala 'literal' en la malla (ej. Orientación y Convivencia).
     */
    public function esCargaCualitativa(CargaAcademica $carga): bool
    {
        if ($carga->tipo === TipoAsignacionNota::GrupoEstable) {
            return true;
        }

        $carga->loadMissing('gradoSeccion.seccion');
        if (! $carga->area_formacion_id || ! $carga->gradoSeccion?->grado_id) {
            return false;
        }

        $columnaEscala = Schema::hasColumn('grado_area_formacions', 'tipo_escala') ? 'tipo_escala' : 'escala';
        if (! Schema::hasColumn('grado_area_formacions', $columnaEscala)) {
            return false;
        }

        $gradoId = $carga->gradoSeccion->grado_id;
        $pensumId = $carga->gradoSeccion->seccion?->pensum_id;

        // 1. Priorizar la fila de la malla que corresponde al pensum de la sección
        if ($pensumId && Schema::hasColumn('grado_area_formacions', 'pensum_id')) {
            $escalaPensum = GradoAreaFormacion::where('grado_id', $gradoId)
                ->where('area_formacion_id', $carga->area_formacion_id)
                ->where('pensum_id', $pensumId)
                ->value($columnaEscala);

            if ($escalaPensum !== null) {
                return strtolower((string) $escalaPensum) === 'literal';
            }
        }

        // 2. Evitar que una fila antigua con pensum_id NULL (numerica) opaque una fila literal (ej. Orientación y Convivencia)
        return GradoAreaFormacion::where('grado_id', $gradoId)
            ->where('area_formacion_id', $carga->area_formacion_id)
            ->whereRaw("LOWER({$columnaEscala}) = 'literal'")
            ->exists();
    }

    /**
     * Verifica si el usuario autenticado puede acceder/cargar notas en esta carga.
     */
    public function puedeAcceder(CargaAcademica $carga, User $usuario): bool
    {
        if (! $usuario->esSoloDocente()) {
            return true;
        }

        $docenteId = $usuario->docente?->id;

        return $docenteId !== null && (int) $carga->docente_id === (int) $docenteId;
    }

    /**
     * Retorna las inscripciones activas elegibles para calificar en esta carga y año escolar.
     */
    public function estudiantesElegibles(CargaAcademica $carga, int $anioEscolarId): Collection
    {
        $carga->loadMissing('gradoSeccion');

        $query = Inscripcion::with('alumno.persona')
            ->where('anio_escolar_id', $anioEscolarId)
            ->whereIn('status', ['Activo', '1', 1]);

        if (Schema::hasColumn('inscripcions', 'fecha_retiro')) {
            $query->whereNull('fecha_retiro');
        }

        if ($carga->tipo === TipoAsignacionNota::GrupoEstable) {
            $inscripcionIds = collect();

            if (Schema::hasTable('asignacion_nota_miembros')) {
                $inscripcionIds = DB::table('asignacion_nota_miembros')
                    ->where('carga_academica_id', $carga->id)
                    ->when(Schema::hasColumn('asignacion_nota_miembros', 'fecha_retiro'), fn ($q) => $q->whereNull('fecha_retiro'))
                    ->pluck('inscripcion_id');
            }

            if ($inscripcionIds->isNotEmpty()) {
                $query->whereIn('id', $inscripcionIds);
            } elseif ($carga->gradoSeccion?->seccion_id) {
                // Fallback si el grupo estable está vinculado a una sección mientras se integra TS1
                $query->where('seccion_id', $carga->gradoSeccion->seccion_id);
            }
            // Si aún no existe la tabla asignacion_nota_miembros ni grado_seccion_id,
            // lista las inscripciones activas del año escolar para permitir la carga cualitativa del grupo estable.
        } else {
            $seccionId = $carga->gradoSeccion?->seccion_id;
            if (! $seccionId) {
                return collect();
            }
            $query->where('seccion_id', $seccionId);
        }

        return $query->get()->sortBy(function (Inscripcion $insc) {
            $numLista = $insc->numero_lista ?? 99999;
            $apellido = mb_strtolower($insc->alumno?->persona?->primer_apellido ?? '');
            $nombre = mb_strtolower($insc->alumno?->persona?->primer_nombre ?? '');

            return sprintf('%05d_%s_%s', (int) $numLista, $apellido, $nombre);
        })->values();
    }

    /**
     * Calcula el porcentaje de inasistencias para el boletín ("Ina."):
     * (inasistencias * 100) / clases_impartidas, con hasta 2 decimales.
     * Si el estudiante tuvo 0 inasistencias (o no hay clases registradas), devuelve null (queda vacío en boletín).
     */
    public static function calcularPorcentajeInasistencias(int $inasistencias, ?int $clasesImpartidas): ?float
    {
        if ($inasistencias <= 0 || ! $clasesImpartidas || $clasesImpartidas <= 0) {
            return null;
        }

        return min(100.00, round(($inasistencias * 100) / $clasesImpartidas, 2));
    }

    /**
     * Guarda notas definitivas ENTERAS (1..20) e inasistencias opcionales directamente en `corte_notas`
     * para una carga numérica, guarda `clases_impartidas` del lapso en `carga_lapsos`,
     * y registra cada creación o cambio en `calificacion_historials`.
     *
     * @param  array<int, array{inscripcion_id: int, nota: int|string, inasistencias?: int|string|null, observacion?: ?string, motivo?: ?string}>  $items
     * @return array{creadas: int, modificadas: int, sin_cambios: int, alerta_generada: bool}
     */
    public function guardarNotasCorte(
        CargaAcademica $carga,
        Corte $corte,
        array $items,
        User $usuario,
        ?string $ip,
        ?int $clasesImpartidas = null,
        bool $permitirCero = false
    ): array {
        $corte->loadMissing('lapso.anioEscolar');
        $carga->loadMissing('calendarioAcademico');

        $this->validarAnioYDocente($carga, $corte->lapso, $usuario);

        if ($this->esCargaCualitativa($carga)) {
            throw new DomainException('Esta carga es de escala cualitativa (literal): sus letras se cargan directamente por lapso.');
        }

        if ($corte->lapso->estado !== EstadoLapso::Abierto || $corte->estado !== EstadoCorte::Abierto) {
            throw new DomainException('Solo se pueden cargar o modificar notas mientras el lapso y el corte estén abiertos.');
        }

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $corte->lapso->anio_escolar_id)->first();
        $notaMin = (int) ($config?->nota_minima ?? 1);
        $notaMinEfectiva = $permitirCero ? 0 : $notaMin;
        $notaMax = (int) ($config?->nota_maxima ?? 20);

        $elegiblesIds = $this->estudiantesElegibles($carga, $corte->lapso->anio_escolar_id)->pluck('id')->flip();

        return DB::transaction(function () use ($carga, $corte, $items, $usuario, $ip, $notaMin, $notaMinEfectiva, $notaMax, $elegiblesIds, $clasesImpartidas): array {
            $cargaLapso = $this->marcarCargaEnCarga($carga->id, $corte->lapso_id, $clasesImpartidas);
            $clasesEfectivas = $cargaLapso->clases_impartidas;

            $creadas = 0;
            $modificadas = 0;
            $sinCambios = 0;
            $ahora = now();

            foreach ($items as $item) {
                $inscripcionId = (int) $item['inscripcion_id'];
                if (! $elegiblesIds->has($inscripcionId)) {
                    throw new DomainException("La inscripción #{$inscripcionId} no es un estudiante activo elegible para esta carga.");
                }

                $notaNueva = (int) $item['nota'];
                if ($notaNueva < $notaMinEfectiva || $notaNueva > $notaMax) {
                    throw new DomainException("Las notas de corte deben ser enteros entre {$notaMinEfectiva} y {$notaMax}.");
                }

                $art112Raw = $item['nota_art_112'] ?? null;
                $notaArt112 = ($art112Raw !== null && trim((string) $art112Raw) !== '')
                    ? (int) $art112Raw
                    : null;
                if ($notaArt112 !== null && ($notaArt112 < $notaMin || $notaArt112 > $notaMax)) {
                    throw new DomainException("La nota de Art. 112 debe ser un entero entre {$notaMin} y {$notaMax}.");
                }

                $inasRaw = $item['inasistencias'] ?? null;
                $inasistencias = ($inasRaw !== null && trim((string) $inasRaw) !== '' && (int) $inasRaw > 0)
                    ? (int) $inasRaw
                    : null;

                if ($inasistencias !== null && $clasesEfectivas !== null) {
                    $inasOtrosCortes = (int) CorteNota::where('carga_academica_id', $carga->id)
                        ->where('lapso_id', $corte->lapso_id)
                        ->where('corte_id', '!=', $corte->id)
                        ->where('inscripcion_id', $inscripcionId)
                        ->sum('inasistencias');

                    if (($inasOtrosCortes + $inasistencias) > $clasesEfectivas) {
                        throw new DomainException(
                            "Las inasistencias acumuladas del estudiante en el lapso (" . ($inasOtrosCortes + $inasistencias) . ") superan las clases impartidas ({$clasesEfectivas})."
                        );
                    }
                }

                $observacion = isset($item['observacion']) && trim((string) $item['observacion']) !== ''
                    ? trim((string) $item['observacion'])
                    : null;

                $existente = CorteNota::where('carga_academica_id', $carga->id)
                    ->where('corte_id', $corte->id)
                    ->where('inscripcion_id', $inscripcionId)
                    ->first();

                if ($existente) {
                    $notaAnterior = (int) $existente->nota_corte;
                    $art112Anterior = $existente->nota_art_112 !== null ? (int) $existente->nota_art_112 : null;
                    $inasAnterior = $existente->inasistencias !== null ? (int) $existente->inasistencias : null;

                    if (
                        $notaAnterior === $notaNueva
                        && $art112Anterior === $notaArt112
                        && $inasAnterior === $inasistencias
                        && $existente->observacion === $observacion
                    ) {
                        $sinCambios++;
                        continue;
                    }

                    $efectivaAnterior = $existente->notaEfectiva();
                    $efectivaNueva = $notaArt112 ?? $notaNueva;

                    $existente->update([
                        'nota_corte' => $notaNueva,
                        'nota_art_112' => $notaArt112,
                        'inasistencias' => $inasistencias,
                        'observacion' => $observacion,
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                    ]);

                    if ($efectivaAnterior !== $efectivaNueva) {
                        CalificacionHistorial::create([
                            'corte_nota_id' => $existente->id,
                            'accion' => AccionHistorial::Modificacion,
                            'nota_anterior' => $efectivaAnterior,
                            'nota_nueva' => $efectivaNueva,
                            'motivo' => $item['motivo'] ?? ($art112Anterior !== $notaArt112 ? 'Actualización de nota Art. 112' : 'Actualización de nota de corte'),
                            'user_id' => $usuario->id,
                            'ip_address' => $ip,
                            'created_at' => $ahora,
                        ]);
                    }

                    $modificadas++;
                } else {
                    $nueva = CorteNota::create([
                        'carga_academica_id' => $carga->id,
                        'corte_id' => $corte->id,
                        'lapso_id' => $corte->lapso_id,
                        'inscripcion_id' => $inscripcionId,
                        'nota_corte' => $notaNueva,
                        'nota_art_112' => $notaArt112,
                        'inasistencias' => $inasistencias,
                        'observacion' => $observacion,
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                    ]);

                    CalificacionHistorial::create([
                        'corte_nota_id' => $nueva->id,
                        'accion' => AccionHistorial::Creacion,
                        'nota_anterior' => null,
                        'nota_nueva' => $nueva->notaEfectiva(),
                        'motivo' => $item['motivo'] ?? 'Carga inicial de nota de corte',
                        'user_id' => $usuario->id,
                        'ip_address' => $ip,
                        'created_at' => $ahora,
                    ]);

                    $creadas++;
                }
            }

            // TM5: evaluar alertas de sección/corte (>= umbral%) y de estudiante (>= 2 cortes reprobados)
            $resAlertas = (new AlertaRendimientoService())->evaluarCorte($carga, $corte);

            return [
                'creadas' => $creadas,
                'modificadas' => $modificadas,
                'sin_cambios' => $sinCambios,
                'alerta_generada' => $resAlertas['alerta_seccion'] !== null || $resAlertas['alertas_estudiantes'] > 0,
            ];
        });
    }

    /**
     * Guarda notas CUALITATIVAS (letras A-E de `escala_literals`) e inasistencias opcionales
     * directamente por lapso en `calificacions` (calculando `porcentaje_inasistencias`),
     * dejando historial en `calificacion_historials`.
     *
     * @param  array<int, array{inscripcion_id: int, literal: string, inasistencias?: int|string|null, observacion?: ?string, motivo?: ?string}>  $items
     * @return array{creadas: int, modificadas: int, sin_cambios: int}
     */
    public function guardarNotasLiteralesLapso(
        CargaAcademica $carga,
        Lapso $lapso,
        array $items,
        User $usuario,
        ?string $ip,
        ?int $clasesImpartidas = null
    ): array {
        $lapso->loadMissing('anioEscolar');
        $carga->loadMissing('calendarioAcademico');

        $this->validarAnioYDocente($carga, $lapso, $usuario);

        if (! $this->esCargaCualitativa($carga)) {
            throw new DomainException('Esta carga es numérica: sus notas deben cargarse por corte (1 al 20).');
        }

        if ($lapso->estado !== EstadoLapso::Abierto) {
            throw new DomainException('Solo se pueden cargar o modificar notas literales mientras el lapso esté abierto.');
        }

        $escalas = EscalaLiteral::delAnio($lapso->anio_escolar_id)->get()->keyBy(fn ($e) => strtoupper($e->letra));
        if ($escalas->isEmpty()) {
            throw new DomainException('No hay escala literal configurada para este año escolar.');
        }

        $elegiblesIds = $this->estudiantesElegibles($carga, $lapso->anio_escolar_id)->pluck('id')->flip();

        return DB::transaction(function () use ($carga, $lapso, $items, $usuario, $ip, $escalas, $elegiblesIds, $clasesImpartidas): array {
            $cargaLapso = $this->marcarCargaEnCarga($carga->id, $lapso->id, $clasesImpartidas);
            $clasesEfectivas = $cargaLapso->clases_impartidas;

            $creadas = 0;
            $modificadas = 0;
            $sinCambios = 0;
            $ahora = now();

            foreach ($items as $item) {
                $inscripcionId = (int) $item['inscripcion_id'];
                if (! $elegiblesIds->has($inscripcionId)) {
                    throw new DomainException("La inscripción #{$inscripcionId} no es un estudiante activo elegible para esta carga.");
                }

                $letraNueva = strtoupper(trim((string) $item['literal']));
                $escala = $escalas->get($letraNueva);
                if (! $escala) {
                    throw new DomainException("La letra \"{$letraNueva}\" no existe en la escala literal del año escolar.");
                }

                $inasRaw = $item['inasistencias'] ?? null;
                $inasistencias = ($inasRaw !== null && trim((string) $inasRaw) !== '' && (int) $inasRaw > 0)
                    ? (int) $inasRaw
                    : 0;

                if ($inasistencias > 0 && $clasesEfectivas !== null && $inasistencias > $clasesEfectivas) {
                    throw new DomainException(
                        "Las inasistencias ({$inasistencias}) no pueden superar las clases impartidas ({$clasesEfectivas})."
                    );
                }

                $porcIna = self::calcularPorcentajeInasistencias($inasistencias, $clasesEfectivas);

                $notaRepresentativa = (int) $escala->nota_hasta;
                $observacion = isset($item['observacion']) && trim((string) $item['observacion']) !== ''
                    ? trim((string) $item['observacion'])
                    : null;

                $existente = Calificacion::where('carga_academica_id', $carga->id)
                    ->where('lapso_id', $lapso->id)
                    ->where('inscripcion_id', $inscripcionId)
                    ->first();

                if ($existente) {
                    $letraAnterior = $existente->literal ? strtoupper($existente->literal) : null;
                    $inasAnterior = (int) $existente->inasistencias;
                    $porcAnterior = $existente->porcentaje_inasistencias !== null ? (float) $existente->porcentaje_inasistencias : null;

                    if (
                        $letraAnterior === $letraNueva
                        && $inasAnterior === $inasistencias
                        && $porcAnterior === $porcIna
                        && $existente->observacion === $observacion
                    ) {
                        $sinCambios++;
                        continue;
                    }

                    $notaAnterior = $existente->nota;
                    $existente->update([
                        'literal' => $letraNueva,
                        'nota' => $notaRepresentativa,
                        'nota_calculada' => $notaRepresentativa,
                        'inasistencias' => $inasistencias,
                        'porcentaje_inasistencias' => $porcIna,
                        'observacion' => $observacion,
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                    ]);

                    if ($letraAnterior !== $letraNueva) {
                        CalificacionHistorial::create([
                            'calificacion_id' => $existente->id,
                            'accion' => AccionHistorial::Modificacion,
                            'nota_anterior' => $notaAnterior,
                            'nota_nueva' => $notaRepresentativa,
                            'literal_anterior' => $letraAnterior,
                            'literal_nueva' => $letraNueva,
                            'motivo' => $item['motivo'] ?? 'Actualización de calificación cualitativa',
                            'user_id' => $usuario->id,
                            'ip_address' => $ip,
                            'created_at' => $ahora,
                        ]);
                    }

                    $modificadas++;
                } else {
                    $nueva = Calificacion::create([
                        'carga_academica_id' => $carga->id,
                        'lapso_id' => $lapso->id,
                        'inscripcion_id' => $inscripcionId,
                        'literal' => $letraNueva,
                        'nota' => $notaRepresentativa,
                        'nota_calculada' => $notaRepresentativa,
                        'inasistencias' => $inasistencias,
                        'porcentaje_inasistencias' => $porcIna,
                        'observacion' => $observacion,
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                    ]);

                    CalificacionHistorial::create([
                        'calificacion_id' => $nueva->id,
                        'accion' => AccionHistorial::Creacion,
                        'nota_anterior' => null,
                        'nota_nueva' => $notaRepresentativa,
                        'literal_anterior' => null,
                        'literal_nueva' => $letraNueva,
                        'motivo' => $item['motivo'] ?? 'Carga inicial cualitativa de lapso',
                        'user_id' => $usuario->id,
                        'ip_address' => $ip,
                        'created_at' => $ahora,
                    ]);

                    $creadas++;
                }
            }

            // Si cambió el total de clases impartidas, sincronizar % Ina. en los demás estudiantes de esta carga/lapso
            if ($clasesImpartidas !== null) {
                $todas = Calificacion::where('carga_academica_id', $carga->id)
                    ->where('lapso_id', $lapso->id)
                    ->get();
                foreach ($todas as $cal) {
                    $cal->update([
                        'porcentaje_inasistencias' => self::calcularPorcentajeInasistencias((int) $cal->inasistencias, $clasesEfectivas),
                    ]);
                }
            }

            return [
                'creadas' => $creadas,
                'modificadas' => $modificadas,
                'sin_cambios' => $sinCambios,
            ];
        });
    }

    private function marcarCargaEnCarga(int $cargaId, int $lapsoId, ?int $clasesImpartidas = null): CargaLapso
    {
        $cargaLapso = CargaLapso::firstOrCreate(
            ['carga_academica_id' => $cargaId, 'lapso_id' => $lapsoId],
            [
                'estado' => EstadoCarga::EnCarga,
                'clases_impartidas' => $clasesImpartidas,
            ]
        );

        $cambios = [];
        if ($cargaLapso->estado === EstadoCarga::Planificacion) {
            $cambios['estado'] = EstadoCarga::EnCarga;
        }
        if ($clasesImpartidas !== null && $cargaLapso->clases_impartidas !== $clasesImpartidas) {
            $cambios['clases_impartidas'] = $clasesImpartidas;
        }

        if ($cambios !== []) {
            $cargaLapso->update($cambios);
        }

        return $cargaLapso;
    }

    private function validarAnioYDocente(CargaAcademica $carga, Lapso $lapso, User $usuario): void
    {
        $anio = $lapso->anioEscolar;
        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden cargar notas en un año escolar de solo lectura.');
        }

        if (! $carga->activa) {
            throw new DomainException('Esta carga académica no está activa.');
        }

        if ((int) $carga->calendarioAcademico?->anio_escolar_id !== (int) $lapso->anio_escolar_id) {
            throw new DomainException('La carga académica no pertenece al año escolar del lapso.');
        }

        if (! $this->puedeAcceder($carga, $usuario)) {
            throw new DomainException('Solo puedes cargar notas en tus propias cargas académicas.');
        }
    }
}
