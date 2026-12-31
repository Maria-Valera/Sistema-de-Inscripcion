<?php

namespace App\Services\Notas;

use App\Models\CargaAcademica;
use App\Models\AreaFormacion;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\NotaMateriaPendiente;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotaMateriaPendienteService
{
    /**
     * IDs de áreas de formación que imparte el docente en el año escolar indicado.
     * Si el usuario no es solo docente (Admin/Subdirectora), retorna null (acceso a todas).
     *
     * @return array<int, int>|null
     */
    public function areasPermitidasParaUsuario(User $usuario, int $anioEscolarId): ?array
    {
        if (! $usuario->esSoloDocente()) {
            return null;
        }

        $docenteId = $usuario->docente?->id;
        if (! $docenteId) {
            return [];
        }

        return CargaAcademica::where('docente_id', $docenteId)
            ->where('activa', true)
            ->whereNotNull('area_formacion_id')
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anioEscolarId))
            ->pluck('area_formacion_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Devuelve los IDs de áreas de formación que pertenecen al Pensum de un grado dado.
     * Si el grado tiene malla configurada para ese pensum, retorna esa lista;
     * si no tiene malla cargada aún (ej. entornos mínimos de prueba), retorna null.
     *
     * @return array<int, int>|null
     */
    public function areasDelPensumParaGrado(int $gradoId, ?int $pensumId = null): ?array
    {
        if ($gradoId <= 0) {
            return null;
        }

        if ($pensumId) {
            $delPensum = GradoAreaFormacion::where('grado_id', $gradoId)
                ->where('pensum_id', $pensumId)
                ->where('status', true)
                ->pluck('area_formacion_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if ($delPensum !== []) {
                return $delPensum;
            }
        }

        $delGrado = GradoAreaFormacion::where('grado_id', $gradoId)
            ->where('status', true)
            ->pluck('area_formacion_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        return $delGrado !== [] ? $delGrado : null;
    }

    /**
     * Resuelve el grado de origen efectivo (el elegido o el año inmediatamente anterior al cursado).
     */
    public function resolverGradoOrigen(Inscripcion $inscripcion, ?int $gradoOrigenId = null): ?int
    {
        $inscripcion->loadMissing('grado');

        return $gradoOrigenId ?: $this->inferirGradoAnterior($inscripcion);
    }

    /**
     * Valida que el área de formación pertenezca a la malla curricular (pensum) del año de origen.
     * Retorna el mensaje de error si no corresponde, o null si es válida.
     */
    public function errorAreaFueraDePensum(Inscripcion $inscripcion, int $areaFormacionId, ?int $gradoOrigenId = null): ?string
    {
        $inscripcion->loadMissing(['grado', 'seccion']);
        $gradoOrigenFinal = $this->resolverGradoOrigen($inscripcion, $gradoOrigenId);

        if (! $gradoOrigenFinal) {
            return null;
        }

        $pensumId = $inscripcion->seccion?->pensum_id ? (int) $inscripcion->seccion->pensum_id : null;
        $areasPensum = $this->areasDelPensumParaGrado($gradoOrigenFinal, $pensumId);

        if ($areasPensum === null || in_array($areaFormacionId, $areasPensum, true)) {
            return null;
        }

        $gradoObj = Grado::find($gradoOrigenFinal);
        $areaObj = AreaFormacion::find($areaFormacionId);
        $nomGrado = $gradoObj?->nombre_grado ?? 'el año de origen seleccionado';
        $nomArea = $areaObj?->nombre_area_formacion ?? 'El área seleccionada';

        return "El área «{$nomArea}» no pertenece al pensum de {$nomGrado}. Solo puedes registrar materias pendientes correspondientes a la malla curricular de ese año.";
    }

    /**
     * Mapa completo para el frontend: [pensumKey => [gradoId => [areaIds]]].
     *
     * @return array<string, array<int, array<int, int>>>
     */
    public function mapaPensumPorGrado(): array
    {
        $filas = GradoAreaFormacion::where('status', true)
            ->get(['pensum_id', 'grado_id', 'area_formacion_id']);

        $mapa = ['default' => []];
        foreach ($filas as $f) {
            $gId = (int) $f->grado_id;
            $aId = (int) $f->area_formacion_id;
            $mapa['default'][$gId][$aId] = $aId;

            if ($f->pensum_id) {
                $pKey = (string) $f->pensum_id;
                $mapa[$pKey][$gId][$aId] = $aId;
            }
        }

        foreach ($mapa as $pKey => $porGrado) {
            foreach ($porGrado as $gId => $ids) {
                $mapa[$pKey][$gId] = array_values($ids);
            }
        }

        return $mapa;
    }

    /**
     * Indica si el momento pedagógico indicado (1..4) está habilitado en la fecha dada
     * (del día 1 al último día del mes configurado en ConfiguracionEvaluacion).
     */
    public function momentoHabilitado(int $momento, ?ConfiguracionEvaluacion $config, ?Carbon $ahora = null): bool
    {
        $ahora ??= now();
        $mesConfigurado = $config
            ? $config->mesDeMomento($momento)
            : (ConfiguracionEvaluacion::MESES_POR_DEFECTO[$momento] ?? 1);

        return (int) $ahora->month === $mesConfigurado;
    }

    /**
     * Devuelve el calendario de habilitación de los momentos (mes, nombre y estado actual).
     *
     * @return array<int, array{mes: int, nombre: string, abreviado: string, habilitado: bool}>
     */
    public function calendarioMomentos(?ConfiguracionEvaluacion $config, int $maxMomentos = 4, ?Carbon $ahora = null): array
    {
        $ahora ??= now();
        $resultado = [];

        for ($m = 1; $m <= $maxMomentos; $m++) {
            $mes = $config
                ? $config->mesDeMomento($m)
                : (ConfiguracionEvaluacion::MESES_POR_DEFECTO[$m] ?? 1);

            $resultado[$m] = [
                'mes' => $mes,
                'nombre' => ConfiguracionEvaluacion::nombreMes($mes),
                'abreviado' => ConfiguracionEvaluacion::nombreMes($mes, true),
                'habilitado' => (int) $ahora->month === $mes,
            ];
        }

        return $resultado;
    }

    /**
     * Guarda las notas definitivas enteras (1..20) de los momentos habilitados (1..4)
     * de un estudiante en un área pendiente.
     * - Valida la ventana del mes configurado para cada momento nuevo o modificado.
     * - Si el estudiante aprueba (>= nota_aprobatoria), marca el área como `aprobada` (promovida),
     *   bloquea los momentos posteriores y estos se renderizan con asterisco (*).
     * - Si completa el último momento sin aprobar, marca el área como `reprobada` (repite el año).
     *
     * @param  array<int, int|string|null>  $momentos
     * @return array{guardados: int, estado: string, momento_aprobacion: ?int, nota_aprobacion: ?int}
     */
    public function guardarMomentos(
        Inscripcion $inscripcion,
        int $areaFormacionId,
        array $momentos,
        ?string $observacion,
        User $usuario,
        ?int $gradoOrigenId = null,
        ?Carbon $ahora = null
    ): array {
        $ahora ??= now();
        $inscripcion->loadMissing(['anioEscolar', 'grado']);
        $anio = $inscripcion->anioEscolar;

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden cargar notas de materia pendiente en un año escolar de solo lectura.');
        }

        $areasPermitidas = $this->areasPermitidasParaUsuario($usuario, $anio->id);
        if ($areasPermitidas !== null && ! in_array($areaFormacionId, $areasPermitidas, true)) {
            throw new DomainException('Solo puedes cargar notas de materia pendiente en las áreas de formación que impartes.');
        }

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first();
        $notaMin = (int) ($config?->nota_minima ?? 1);
        $notaMax = (int) ($config?->nota_maxima ?? 20);
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $maxMomentos = (int) ($config?->momentos_quedada ?? 4);
        $maxAreasPendientes = (int) ($config?->max_areas_pendientes ?? 2);

        // Validar máximo de áreas pendientes distintas por estudiante en el año escolar (1 o 2)
        $otrasAreas = NotaMateriaPendiente::where('inscripcion_id', $inscripcion->id)
            ->where('area_formacion_id', '!=', $areaFormacionId)
            ->distinct('area_formacion_id')
            ->count('area_formacion_id');

        if ($otrasAreas >= $maxAreasPendientes) {
            throw new DomainException(
                "El estudiante ya alcanzó el máximo permitido de {$maxAreasPendientes} áreas pendientes en este año escolar."
            );
        }

        // Registros ya existentes de esta inscripción + área
        $existentes = NotaMateriaPendiente::where('inscripcion_id', $inscripcion->id)
            ->where('area_formacion_id', $areaFormacionId)
            ->orderBy('momento')
            ->get()
            ->keyBy('momento');

        // Resolver grado de origen (el enviado, el existente o el año inmediatamente anterior al cursado)
        $gradoOrigenFinal = $gradoOrigenId
            ?? $existentes->first()?->grado_origen_id
            ?? $this->inferirGradoAnterior($inscripcion);

        if ($errorPensum = $this->errorAreaFueraDePensum($inscripcion, $areaFormacionId, $gradoOrigenFinal)) {
            throw new DomainException($errorPensum);
        }

        $cargaId = CargaAcademica::where('area_formacion_id', $areaFormacionId)
            ->where('activa', true)
            ->whereHas('calendarioAcademico', fn ($q) => $q->where('anio_escolar_id', $anio->id))
            ->when($usuario->esSoloDocente(), fn ($q) => $q->where('docente_id', $usuario->docente?->id ?? -1))
            ->value('id');

        $obsLimpia = $observacion !== null && trim($observacion) !== '' ? trim($observacion) : null;

        // Ordenar momentos enviados en orden ascendente (1, 2, 3, 4)
        ksort($momentos);

        return DB::transaction(function () use (
            $inscripcion,
            $areaFormacionId,
            $gradoOrigenFinal,
            $momentos,
            $obsLimpia,
            $usuario,
            $cargaId,
            $config,
            $notaMin,
            $notaMax,
            $notaAprobatoria,
            $maxMomentos,
            $existentes,
            $ahora
        ): array {
            $guardados = 0;
            $momentoAprobacionPrevio = $existentes
                ->first(fn (NotaMateriaPendiente $r) => (int) $r->nota >= $notaAprobatoria)
                ?->momento;

            $momentoAprobacionEnEnvio = null;

            foreach ($momentos as $numMomento => $valor) {
                $m = (int) $numMomento;
                if ($valor === null || trim((string) $valor) === '') {
                    continue;
                }

                if ($m < 1 || $m > $maxMomentos) {
                    throw new DomainException("El momento #{$m} supera el máximo configurado ({$maxMomentos}).");
                }

                $nota = (int) $valor;
                if ($nota < $notaMin || $nota > $notaMax) {
                    throw new DomainException("La nota del {$m}° momento debe estar entre {$notaMin} y {$notaMax}.");
                }

                $previo = $existentes->get($m);
                $sinCambioDeNota = $previo && (int) $previo->nota === $nota;

                // Si la nota es nueva o cambió, exigir que el momento esté dentro de su mes configurado
                if (! $sinCambioDeNota && ! $this->momentoHabilitado($m, $config, $ahora)) {
                    $mesNum = $config
                        ? $config->mesDeMomento($m)
                        : (ConfiguracionEvaluacion::MESES_POR_DEFECTO[$m] ?? 1);
                    $mesNombre = ConfiguracionEvaluacion::nombreMes($mesNum);

                    throw new DomainException(
                        "El {$m}° momento solo está habilitado durante el mes de {$mesNombre} (del día 1 al último día del mes)."
                    );
                }

                // Bloquear carga en momentos posteriores si ya aprobó en un momento anterior
                if ($momentoAprobacionEnEnvio !== null && $m > $momentoAprobacionEnEnvio) {
                    throw new DomainException(
                        "El estudiante ya aprobó esta materia pendiente en el {$momentoAprobacionEnEnvio}° momento; los momentos posteriores quedan marcados con asterisco (*)."
                    );
                }

                if ($momentoAprobacionPrevio !== null && $m > $momentoAprobacionPrevio && ! isset($momentos[$momentoAprobacionPrevio])) {
                    throw new DomainException(
                        "El estudiante ya aprobó esta materia pendiente en el {$momentoAprobacionPrevio}° momento; los momentos posteriores quedan marcados con asterisco (*)."
                    );
                }

                NotaMateriaPendiente::updateOrCreate(
                    [
                        'inscripcion_id' => $inscripcion->id,
                        'area_formacion_id' => $areaFormacionId,
                        'momento' => $m,
                    ],
                    [
                        'grado_origen_id' => $gradoOrigenFinal,
                        'carga_academica_id' => $cargaId,
                        'nota' => $nota,
                        'observacion' => $obsLimpia,
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => $ahora,
                    ]
                );

                if ($nota >= $notaAprobatoria && $momentoAprobacionEnEnvio === null) {
                    $momentoAprobacionEnEnvio = $m;
                }

                $guardados++;
            }

            if ($guardados === 0) {
                throw new DomainException('Debes ingresar al menos la nota de un momento habilitado.');
            }

            // Sincronizar grado_origen_id y recalcular estado (aprobada / reprobada / en_curso)
            if ($gradoOrigenFinal !== null) {
                NotaMateriaPendiente::where('inscripcion_id', $inscripcion->id)
                    ->where('area_formacion_id', $areaFormacionId)
                    ->update(['grado_origen_id' => $gradoOrigenFinal]);
            }

            $estadoFinal = $this->recalcularEstado(
                $inscripcion->id,
                $areaFormacionId,
                $notaAprobatoria,
                $maxMomentos
            );

            return [
                'guardados' => $guardados,
                'estado' => $estadoFinal['estado'],
                'momento_aprobacion' => $estadoFinal['momento_aprobacion'],
                'nota_aprobacion' => $estadoFinal['nota_aprobacion'],
            ];
        });
    }

    /**
     * Elimina el registro de un momento específico (solo en año escolar activo)
     * y recalcula el estado de la materia pendiente.
     */
    public function eliminarMomento(NotaMateriaPendiente $registro, User $usuario): void
    {
        $registro->loadMissing('inscripcion.anioEscolar');
        $anio = $registro->inscripcion?->anioEscolar;

        if (! $anio || ! in_array($anio->status, ['Activo', 'Extendido'], true)) {
            throw new DomainException('No se pueden eliminar notas de materia pendiente en un año escolar de solo lectura.');
        }

        $areasPermitidas = $this->areasPermitidasParaUsuario($usuario, $anio->id);
        if ($areasPermitidas !== null && ! in_array((int) $registro->area_formacion_id, $areasPermitidas, true)) {
            throw new DomainException('Solo puedes gestionar materias pendientes de tus propias áreas de formación.');
        }

        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first();
        $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        $maxMomentos = (int) ($config?->momentos_quedada ?? 4);

        $inscripcionId = (int) $registro->inscripcion_id;
        $areaId = (int) $registro->area_formacion_id;

        DB::transaction(function () use ($registro, $inscripcionId, $areaId, $notaAprobatoria, $maxMomentos): void {
            $registro->delete();
            $this->recalcularEstado($inscripcionId, $areaId, $notaAprobatoria, $maxMomentos);
        });
    }

    /**
     * Estructura lista para el boletín: por cada área pendiente del estudiante devuelve
     * los 4 momentos tal cual [1 => 10, 2 => '*', 3 => '*', 4 => '*'] sin promediar,
     * incluyendo el grado de origen del año pasado y el estado (en_curso / aprobada / reprobada).
     */
    public function boletinPorInscripcion(Inscripcion $inscripcion, int $maxMomentos = 4, ?int $notaAprobatoria = null): Collection
    {
        if ($notaAprobatoria === null) {
            $config = ConfiguracionEvaluacion::where('anio_escolar_id', $inscripcion->anio_escolar_id)->first();
            $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);
        }

        $registros = NotaMateriaPendiente::with(['areaFormacion', 'gradoOrigen'])
            ->where('inscripcion_id', $inscripcion->id)
            ->orderBy('area_formacion_id')
            ->orderBy('momento')
            ->get()
            ->groupBy('area_formacion_id');

        return $registros->map(function (Collection $grupo) use ($maxMomentos, $notaAprobatoria) {
            $primero = $grupo->first();
            $porMomento = $grupo->keyBy('momento');
            $momentoAprobacion = $grupo
                ->first(fn (NotaMateriaPendiente $r) => (int) $r->nota >= $notaAprobatoria)
                ?->momento;

            $momentos = [];
            for ($m = 1; $m <= $maxMomentos; $m++) {
                if ($momentoAprobacion !== null && $m > $momentoAprobacion) {
                    $momentos[$m] = '*';
                } else {
                    $momentos[$m] = $porMomento->get($m)?->nota;
                }
            }

            $estado = $primero->estado;
            if ($momentoAprobacion !== null) {
                $estado = NotaMateriaPendiente::ESTADO_APROBADA;
            } elseif ($porMomento->has($maxMomentos)) {
                $estado = NotaMateriaPendiente::ESTADO_REPROBADA;
            }

            return [
                'area' => $primero->areaFormacion,
                'grado_origen' => $primero->gradoOrigen,
                'estado' => $estado,
                'momento_aprobacion' => $momentoAprobacion,
                'momentos' => $momentos,
            ];
        })->values();
    }

    /**
     * Recalcula el estado de una materia pendiente y limpia momentos sobrantes si aprobó anticipadamente.
     *
     * @return array{estado: string, momento_aprobacion: ?int, nota_aprobacion: ?int}
     */
    private function recalcularEstado(int $inscripcionId, int $areaFormacionId, int $notaAprobatoria, int $maxMomentos): array
    {
        $filas = NotaMateriaPendiente::where('inscripcion_id', $inscripcionId)
            ->where('area_formacion_id', $areaFormacionId)
            ->orderBy('momento')
            ->get();

        if ($filas->isEmpty()) {
            return [
                'estado' => NotaMateriaPendiente::ESTADO_EN_CURSO,
                'momento_aprobacion' => null,
                'nota_aprobacion' => null,
            ];
        }

        $aprobado = $filas->first(fn (NotaMateriaPendiente $r) => (int) $r->nota >= $notaAprobatoria);

        if ($aprobado) {
            // Si había momentos posteriores cargados antes de corregir una nota a aprobatoria, eliminarlos (quedan con *)
            NotaMateriaPendiente::where('inscripcion_id', $inscripcionId)
                ->where('area_formacion_id', $areaFormacionId)
                ->where('momento', '>', $aprobado->momento)
                ->delete();

            NotaMateriaPendiente::where('inscripcion_id', $inscripcionId)
                ->where('area_formacion_id', $areaFormacionId)
                ->update(['estado' => NotaMateriaPendiente::ESTADO_APROBADA]);

            return [
                'estado' => NotaMateriaPendiente::ESTADO_APROBADA,
                'momento_aprobacion' => (int) $aprobado->momento,
                'nota_aprobacion' => (int) $aprobado->nota,
            ];
        }

        $reprobadaDefinitiva = $filas->contains(fn (NotaMateriaPendiente $r) => (int) $r->momento >= $maxMomentos);
        $estado = $reprobadaDefinitiva
            ? NotaMateriaPendiente::ESTADO_REPROBADA
            : NotaMateriaPendiente::ESTADO_EN_CURSO;

        NotaMateriaPendiente::where('inscripcion_id', $inscripcionId)
            ->where('area_formacion_id', $areaFormacionId)
            ->update(['estado' => $estado]);

        return [
            'estado' => $estado,
            'momento_aprobacion' => null,
            'nota_aprobacion' => null,
        ];
    }

    /**
     * Si no se indica el grado de origen manualmente, intenta inferir el año inmediatamente anterior
     * al que cursa el estudiante actualmente (ej. si cursa 3er Año -> 2do Año).
     */
    private function inferirGradoAnterior(Inscripcion $inscripcion): ?int
    {
        $numActual = (int) preg_replace('/\D+/', '', (string) ($inscripcion->grado?->numero_grado ?? ''));
        if ($numActual <= 1) {
            return null;
        }

        $anterior = $numActual - 1;

        return Grado::where('status', true)
            ->get()
            ->first(function (Grado $g) use ($anterior) {
                return (int) preg_replace('/\D+/', '', (string) $g->numero_grado) === $anterior;
            })
            ?->id;
    }
}
