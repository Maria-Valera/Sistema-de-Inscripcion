<?php

namespace App\Services\Notas;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\Calificacion;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\CorteNota;
use Illuminate\Support\Str;
use App\Models\EscalaLiteral;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\Institucion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Models\NotaMateriaPendiente;
use App\Models\Seccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ReporteNotasService
{
    /** Abreviaturas oficiales de la Sábana de Notas (fiel al formato del liceo). */
    private const ABREVIATURAS_OFICIALES = [
        'castellano' => 'CA',
        'inglés y otras lenguas extranjeras' => 'ILE',
        'ingles y otras lenguas extranjeras' => 'ILE',
        'inglés' => 'ILE',
        'ingles' => 'ILE',
        'matemáticas' => 'MA',
        'matematicas' => 'MA',
        'matemática' => 'MA',
        'matematica' => 'MA',
        'educación física' => 'EF',
        'educacion fisica' => 'EF',
        'arte y patrimonio' => 'AP',
        'ciencias naturales' => 'CN',
        'geografía, historia y ciudadanía' => 'GH',
        'geografia, historia y ciudadania' => 'GH',
        'geografía' => 'GH',
        'biología' => 'BI',
        'biologia' => 'BI',
        'física' => 'FI',
        'fisica' => 'FI',
        'química' => 'QU',
        'quimica' => 'QU',
        'ciencias de la tierra' => 'CT',
        'formación para la soberania nacional' => 'FS',
        'formación para la soberanía nacional' => 'FS',
        'formacion para la soberania nacional' => 'FS',
        'orientación y convivencia' => 'OC',
        'orientacion y convivencia' => 'OC',
    ];

    /** Orden oficial de las áreas numéricas en Boletín y Sábana. */
    private const ORDEN_AREAS = [
        'CA' => 1,
        'ILE' => 2,
        'MA' => 3,
        'EF' => 4,
        'AP' => 5,
        'CN' => 6,
        'BI' => 6,
        'GH' => 7,
        'FI' => 8,
        'QU' => 9,
        'CT' => 10,
        'FS' => 11,
        'OC' => 90,
        'PG' => 95,
    ];

    public function __construct(
        private readonly RedondeoNotaService $redondeo,
        private readonly NotaMateriaPendienteService $materiaPendienteService
    ) {}

    /**
     * Calcula la letra definitiva (Df) de un área cualitativa o grupo estable a partir de las letras de los lapsos,
     * tomando el valor numérico de cada letra en `escala_literals` del año escolar, promediando y mapeando de vuelta.
     *
     * @param  array<int, string|null>  $letras
     * @param  Collection<int, EscalaLiteral>  $escalas
     */
    public function calcularLiteralDefinitivo(array $letras, Collection $escalas, ConfiguracionEvaluacion $config): ?string
    {
        $validas = collect($letras)
            ->filter(fn ($l) => $l !== null && trim((string) $l) !== '')
            ->map(fn ($l) => strtoupper(trim((string) $l)))
            ->values();

        if ($validas->isEmpty() || $escalas->isEmpty()) {
            return null;
        }

        $porLetra = $escalas->keyBy(fn (EscalaLiteral $e) => strtoupper($e->letra));
        $valores = [];

        foreach ($validas as $letra) {
            $esc = $porLetra->get($letra);
            if (! $esc) {
                continue;
            }
            // Punto medio del rango de la letra en escala_literals (ej. A: 19-20 -> 19.5, C: 12-15 -> 13.5, D: 10-11 -> 10.5)
            $valores[] = ((float) $esc->nota_desde + (float) $esc->nota_hasta) / 2;
        }

        if ($valores === []) {
            return null;
        }

        $promedio = array_sum($valores) / count($valores);
        $notaEntera = $this->redondeo->redondear(
            $promedio,
            $config->regla_redondeo,
            (int) $config->nota_minima,
            (int) $config->nota_maxima
        );

        $match = $escalas->first(fn (EscalaLiteral $e) => $notaEntera >= (int) $e->nota_desde && $notaEntera <= (int) $e->nota_hasta);

        return $match ? strtoupper($match->letra) : $validas->last();
    }

    /**
     * Construye los datos completos para generar el Boletín de Calificaciones PDF
     * de una sección entera (tanda) o de un estudiante específico (`$soloInscripcionId`),
     * precargando toda la sección en pocas consultas SQL para evitar cuellos de botella.
     */
    public function datosBoletinSeccion(
        AnioEscolar $anio,
        Seccion $seccion,
        int $hastaLapsoNumero = 3,
        ?int $soloInscripcionId = null
    ): array {
        $seccion->loadMissing(['grado', 'mencion']);
        $config = $this->obtenerConfiguracion($anio->id);
        $escalas = EscalaLiteral::delAnio($anio->id)->orderBy('letra')->get();
        $institucion = Institucion::plantelActivo();
        $logoPath = $this->resolverLogoPath($institucion);

        $lapsos = Lapso::where('anio_escolar_id', $anio->id)
            ->where('numero', '<=', $hastaLapsoNumero)
            ->orderBy('numero')
            ->get()
            ->keyBy('numero');

        $lapsoIds = $lapsos->pluck('id')->all();

        // 1. Todas las inscripciones activas de la sección (necesarias para calcular "Secc.", "Prom. de la Sección" y "Posición en la Sección")
        $inscripciones = Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
            ->where('anio_escolar_id', $anio->id)
            ->where('seccion_id', $seccion->id)
            ->whereIn('status', ['Activo', '1', 1])
            ->get()
            ->sortBy(function (Inscripcion $i) {
                $numLista = $i->numero_lista ?? 99999;
                $p = $i->alumno?->persona;

                return sprintf('%05d_%s_%s', (int) $numLista, mb_strtolower($p?->primer_apellido ?? ''), mb_strtolower($p?->primer_nombre ?? ''));
            })
            ->values();

        $inscripcionIds = $inscripciones->pluck('id')->all();
        $areasLiterales = $this->areasLiteralesDelGrado((int) $seccion->grado_id);

        // 2. Todas las nota_lapsos de la sección hasta el lapso elegido (1 sola consulta)
        $notasSeccion = ($inscripcionIds !== [] && $lapsoIds !== [])
            ? NotaLapso::with(['areaFormacion', 'lapso:id,numero', 'calificacion:id,literal,inasistencias,porcentaje_inasistencias'])
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->whereIn('lapso_id', $lapsoIds)
                ->get()
            : collect();

        // 3. Todas las calificaciones de Grupos Estables de estos estudiantes (1 sola consulta)
        $califsGrupos = ($inscripcionIds !== [] && $lapsoIds !== [])
            ? Calificacion::with(['cargaAcademica.grupoEstable', 'lapso:id,numero'])
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->whereIn('lapso_id', $lapsoIds)
                ->whereHas('cargaAcademica', fn ($q) => $q->where('tipo', TipoAsignacionNota::GrupoEstable->value))
                ->get()
            : collect();

        // 4. Todas las materias pendientes de estos estudiantes (1 sola consulta)
        $pendientesPorInsc = $inscripcionIds !== []
            ? NotaMateriaPendiente::with(['areaFormacion', 'gradoOrigen'])
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->orderBy('area_formacion_id')
                ->orderBy('momento')
                ->get()
                ->groupBy('inscripcion_id')
            : collect();

        // Catálogo ordenado de áreas presentes en la sección (numéricas primero, OYC al final)
        $areasNumericasCatalogo = $notasSeccion
            ->filter(fn (NotaLapso $nl) => ! in_array((int) $nl->area_formacion_id, $areasLiterales, true))
            ->unique('area_formacion_id')
            ->map(fn (NotaLapso $nl) => $nl->areaFormacion)
            ->filter()
            ->sortBy(fn ($a) => $this->ordenArea($this->abreviaturaArea($a->nombre_area_formacion, $a->siglas)))
            ->values();

        $areasLiteralesCatalogo = $notasSeccion
            ->filter(fn (NotaLapso $nl) => in_array((int) $nl->area_formacion_id, $areasLiterales, true))
            ->unique('area_formacion_id')
            ->map(fn (NotaLapso $nl) => $nl->areaFormacion)
            ->filter()
            ->values();

        // Calcular "Secc." (promedio de la sección por área numérica usando la última nota_definitiva de cada estudiante)
        $notasPorInsc = $notasSeccion->groupBy('inscripcion_id');
        $gruposPorInsc = $califsGrupos->groupBy('inscripcion_id');

        $promedioSeccionPorArea = [];
        foreach ($areasNumericasCatalogo as $area) {
            $definitivas = [];
            foreach ($inscripciones as $insc) {
                $notasEstArea = ($notasPorInsc->get($insc->id) ?? collect())
                    ->where('area_formacion_id', $area->id)
                    ->sortByDesc(fn (NotaLapso $nl) => $nl->lapso?->numero ?? 0);

                $ultima = $notasEstArea->first();
                if ($ultima) {
                    $definitivas[] = (int) $ultima->nota_definitiva;
                }
            }
            $promedioSeccionPorArea[$area->id] = count($definitivas) > 0
                ? round(array_sum($definitivas) / count($definitivas), 2)
                : null;
        }

        // Construir los datos por estudiante (para calcular Promedio de la Sección y Posición en la Sección)
        $boletinesTodos = collect();
        $maxMomentos = (int) ($config->momentos_quedada ?? 4);
        $notaAprobatoria = (int) ($config->nota_aprobatoria ?? 10);

        foreach ($inscripciones as $idx => $insc) {
            $notasEst = $notasPorInsc->get($insc->id) ?? collect();
            $filasNumericas = [];
            $sumasPorLapso = [1 => 0, 2 => 0, 3 => 0];
            $cuentasPorLapso = [1 => 0, 2 => 0, 3 => 0];
            $sumaFinales = 0;
            $cuentaFinales = 0;

            foreach ($areasNumericasCatalogo as $area) {
                $porLapso = $notasEst->where('area_formacion_id', $area->id)->keyBy(fn (NotaLapso $nl) => (int) ($nl->lapso?->numero ?? 0));

                $notasL = [];
                $inasL = [];
                $notasParaDef = [];

                for ($l = 1; $l <= 3; $l++) {
                    /** @var ?NotaLapso $nl */
                    $nl = $l <= $hastaLapsoNumero ? $porLapso->get($l) : null;
                    if ($nl) {
                        $notasL[$l] = (int) $nl->nota_lapso;
                        $inasL[$l] = ($nl->inasistencias > 0 && $nl->porcentaje_inasistencias !== null)
                            ? (float) $nl->porcentaje_inasistencias
                            : null;
                        $notasParaDef[] = (int) $nl->nota_lapso;
                        $sumasPorLapso[$l] += (int) $nl->nota_lapso;
                        $cuentasPorLapso[$l]++;
                    } else {
                        $notasL[$l] = null;
                        $inasL[$l] = null;
                    }
                }

                $definitiva = null;
                if ($notasParaDef !== []) {
                    $definitiva = $this->redondeo->redondear(
                        array_sum($notasParaDef) / count($notasParaDef),
                        $config->regla_redondeo,
                        (int) $config->nota_minima,
                        (int) $config->nota_maxima
                    );
                    $sumaFinales += $definitiva;
                    $cuentaFinales++;
                }

                $filasNumericas[] = [
                    'nombre' => mb_strtoupper($area->nombre_area_formacion),
                    'es_literal' => false,
                    'lapsos' => $notasL,
                    'inas' => $inasL,
                    'definitiva' => $definitiva,
                    'secc' => $promedioSeccionPorArea[$area->id] ?? null,
                ];
            }

            // Filas cualitativas en la tabla principal: Orientación y Convivencia + Participación en Grupos
            $filasCualitativas = [];
            foreach ($areasLiteralesCatalogo as $areaLit) {
                $porLapso = $notasEst->where('area_formacion_id', $areaLit->id)->keyBy(fn (NotaLapso $nl) => (int) ($nl->lapso?->numero ?? 0));
                $letrasL = [];
                $inasL = [];
                for ($l = 1; $l <= 3; $l++) {
                    $nl = $l <= $hastaLapsoNumero ? $porLapso->get($l) : null;
                    $letrasL[$l] = $nl ? $this->resolverLetraDeNotaLapso($nl, $escalas) : null;
                    $inasL[$l] = ($nl && $nl->inasistencias > 0 && $nl->porcentaje_inasistencias !== null)
                        ? (float) $nl->porcentaje_inasistencias
                        : null;
                }

                $filasCualitativas[] = [
                    'nombre' => mb_strtoupper($areaLit->nombre_area_formacion),
                    'es_literal' => true,
                    'lapsos' => $letrasL,
                    'inas' => $inasL,
                    'definitiva' => $this->calcularLiteralDefinitivo($letrasL, $escalas, $config),
                    'secc' => null,
                ];
            }

            // Grupos de Interés / Grupos Estables del estudiante
            $califsEstGrupos = ($gruposPorInsc->get($insc->id) ?? collect())
                ->groupBy(fn (Calificacion $c) => $c->cargaAcademica?->grupo_estable_id ?? 0);

            $gruposEstableFilas = [];
            foreach ($califsEstGrupos as $grupoId => $itemsGrupo) {
                if ($grupoId === 0) {
                    continue;
                }
                $nombreGrupo = $itemsGrupo->first()->cargaAcademica?->grupoEstable?->nombre_grupo_estable ?? 'Grupo Estable';
                $porLapsoG = $itemsGrupo->keyBy(fn (Calificacion $c) => (int) ($c->lapso?->numero ?? 0));

                $letrasG = [];
                $inasG = [];
                for ($l = 1; $l <= 3; $l++) {
                    $calG = $l <= $hastaLapsoNumero ? $porLapsoG->get($l) : null;
                    $letrasG[$l] = $calG?->literal ? strtoupper($calG->literal) : null;
                    $inasG[$l] = ($calG && $calG->inasistencias > 0 && $calG->porcentaje_inasistencias !== null)
                        ? (float) $calG->porcentaje_inasistencias
                        : null;
                }

                $defGrupo = $this->calcularLiteralDefinitivo($letrasG, $escalas, $config);

                $gruposEstableFilas[] = [
                    'nombre' => mb_strtoupper($nombreGrupo),
                    'lapsos' => $letrasG,
                    'inas' => $inasG,
                    'definitiva' => $defGrupo,
                ];
            }

            // Fila "PARTICIPACION EN GRUPOS DE CREACION, RECREACION Y PRODUCCION" en la tabla principal (tomada del primer grupo estable)
            if ($gruposEstableFilas !== []) {
                $pg = $gruposEstableFilas[0];
                $filasCualitativas[] = [
                    'nombre' => 'PARTICIPACIÓN EN GRUPOS DE CREACIÓN, RECREACIÓN Y PRODUCCIÓN',
                    'es_literal' => true,
                    'lapsos' => $pg['lapsos'],
                    'inas' => $pg['inas'],
                    'definitiva' => $pg['definitiva'],
                    'secc' => null,
                ];
            }

            // Promedios del estudiante (I, II, III Lapso + Promedio del Estudiante)
            $promediosLapso = [];
            for ($l = 1; $l <= 3; $l++) {
                $promediosLapso[$l] = ($l <= $hastaLapsoNumero && $cuentasPorLapso[$l] > 0)
                    ? round($sumasPorLapso[$l] / $cuentasPorLapso[$l], 2)
                    : null;
            }
            $promedioEstudiante = $cuentaFinales > 0 ? round($sumaFinales / $cuentaFinales, 2) : 0.00;

            // Materia pendiente del estudiante (con '*' en momentos posteriores a aprobación)
            $pendientesEst = $this->formatearPendientes(
                $pendientesPorInsc->get($insc->id) ?? collect(),
                $maxMomentos,
                $notaAprobatoria
            );

            $boletinesTodos->push([
                'inscripcion' => $insc,
                'codigo_estudiante' => $this->generarCodigoEstudiante($insc),
                'numero_lista' => $insc->numero_lista ?? ($idx + 1),
                'filas_areas' => array_merge($filasNumericas, $filasCualitativas),
                'grupos_estables' => $gruposEstableFilas,
                'materias_pendientes' => $pendientesEst,
                'promedios_lapso' => $promediosLapso,
                'promedio_estudiante' => $promedioEstudiante,
            ]);
        }

        // Promedio general de la sección (suma de promedios finales ÷ cantidad de estudiantes evaluados)
        $evaluados = $boletinesTodos->filter(fn ($b) => $b['promedio_estudiante'] > 0);
        $promedioSeccionGeneral = $evaluados->count() > 0
            ? round($evaluados->sum('promedio_estudiante') / $evaluados->count(), 2)
            : 0.00;

        // Posición en la sección (ranking 1..N ordenado por promedio_estudiante descendente)
        $ranking = $boletinesTodos
            ->sortByDesc('promedio_estudiante')
            ->values()
            ->mapWithKeys(fn ($b, $pos) => [$b['inscripcion']->id => $pos + 1]);

        $boletines = $boletinesTodos->map(function ($b) use ($ranking, $promedioSeccionGeneral) {
            $b['posicion_seccion'] = $ranking->get($b['inscripcion']->id);
            $b['promedio_seccion'] = $promedioSeccionGeneral;

            return $b;
        });

        if ($soloInscripcionId !== null) {
            $boletines = $boletines->filter(fn ($b) => (int) $b['inscripcion']->id === $soloInscripcionId)->values();
        }

        return [
            'anio' => $anio,
            'seccion' => $seccion,
            'hasta_lapso' => $hastaLapsoNumero,
            'institucion' => $institucion,
            'logo_path' => $logoPath,
            'escalas' => $escalas,
            'max_momentos' => $maxMomentos,
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
            'boletines' => $boletines,
        ];
    }

    /**
     * Construye los datos de la Sábana de Notas (horizontal) por Año y Sección:
     * columnas abreviadas (CA, ILE, MA, EF, AP, CN, GH, OC, PG) con subcolumnas 1 | 2 | 3 | Df.
     * No lista nombres individuales de grupos estables como columnas separadas.
     */
    public function datosSabanaSeccion(AnioEscolar $anio, Seccion $seccion): array
    {
        $datosBoletin = $this->datosBoletinSeccion($anio, $seccion, 3, null);
        $config = $this->obtenerConfiguracion($anio->id);
        $escalas = $datosBoletin['escalas'];
        $areasLiterales = $this->areasLiteralesDelGrado((int) $seccion->grado_id);

        $inscripciones = $datosBoletin['boletines']->pluck('inscripcion');
        $inscripcionIds = $inscripciones->pluck('id')->all();
        $lapsoIds = Lapso::where('anio_escolar_id', $anio->id)->pluck('id')->all();

        $notasSeccion = ($inscripcionIds !== [] && $lapsoIds !== [])
            ? NotaLapso::with(['areaFormacion', 'lapso:id,numero', 'calificacion:id,literal'])
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->whereIn('lapso_id', $lapsoIds)
                ->get()
            : collect();

        $califsGrupos = ($inscripcionIds !== [] && $lapsoIds !== [])
            ? Calificacion::with(['lapso:id,numero'])
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->whereIn('lapso_id', $lapsoIds)
                ->whereHas('cargaAcademica', fn ($q) => $q->where('tipo', TipoAsignacionNota::GrupoEstable->value))
                ->get()
            : collect();

        // Columnas de la Sábana: áreas de formación (numéricas + OC) + PG (Participación en Grupos)
        $columnas = $notasSeccion
            ->unique('area_formacion_id')
            ->map(function (NotaLapso $nl) use ($areasLiterales) {
                $area = $nl->areaFormacion;
                if (! $area) {
                    return null;
                }
                $abrev = $this->abreviaturaArea($area->nombre_area_formacion, $area->siglas);

                return [
                    'clave' => 'area_' . $area->id,
                    'area_id' => (int) $area->id,
                    'abrev' => $abrev,
                    'nombre' => $area->nombre_area_formacion,
                    'es_literal' => in_array((int) $area->id, $areasLiterales, true),
                    'es_pg' => false,
                    'orden' => $this->ordenArea($abrev),
                ];
            })
            ->filter()
            ->sortBy('orden')
            ->values();

        if ($califsGrupos->isNotEmpty()) {
            $columnas->push([
                'clave' => 'pg',
                'area_id' => null,
                'abrev' => 'PG',
                'nombre' => 'Participación en Grupos',
                'es_literal' => true,
                'es_pg' => true,
                'orden' => 95,
            ]);
        }

        $notasPorInsc = $notasSeccion->groupBy('inscripcion_id');
        $gruposPorInsc = $califsGrupos->groupBy('inscripcion_id');

        $filas = [];
        foreach ($datosBoletin['boletines'] as $b) {
            $insc = $b['inscripcion'];
            $p = $insc->alumno?->persona;
            $nombreAlumno = mb_strtoupper(trim(
                ($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ' ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? '')
            ));

            $notasEst = $notasPorInsc->get($insc->id) ?? collect();
            $gruposEst = $gruposPorInsc->get($insc->id) ?? collect();

            $celdas = [];
            foreach ($columnas as $col) {
                if ($col['es_pg']) {
                    $porLapsoG = $gruposEst->keyBy(fn (Calificacion $c) => (int) ($c->lapso?->numero ?? 0));
                    $l1 = $porLapsoG->get(1)?->literal ? strtoupper($porLapsoG->get(1)->literal) : null;
                    $l2 = $porLapsoG->get(2)?->literal ? strtoupper($porLapsoG->get(2)->literal) : null;
                    $l3 = $porLapsoG->get(3)?->literal ? strtoupper($porLapsoG->get(3)->literal) : null;
                    $df = $this->calcularLiteralDefinitivo([$l1, $l2, $l3], $escalas, $config);

                    $celdas[$col['clave']] = ['1' => $l1, '2' => $l2, '3' => $l3, 'df' => $df];
                } elseif ($col['es_literal']) {
                    $porLapso = $notasEst->where('area_formacion_id', $col['area_id'])->keyBy(fn (NotaLapso $nl) => (int) ($nl->lapso?->numero ?? 0));
                    $l1 = $porLapso->get(1) ? $this->resolverLetraDeNotaLapso($porLapso->get(1), $escalas) : null;
                    $l2 = $porLapso->get(2) ? $this->resolverLetraDeNotaLapso($porLapso->get(2), $escalas) : null;
                    $l3 = $porLapso->get(3) ? $this->resolverLetraDeNotaLapso($porLapso->get(3), $escalas) : null;
                    $df = $this->calcularLiteralDefinitivo([$l1, $l2, $l3], $escalas, $config);

                    $celdas[$col['clave']] = ['1' => $l1, '2' => $l2, '3' => $l3, 'df' => $df];
                } else {
                    $porLapso = $notasEst->where('area_formacion_id', $col['area_id'])->keyBy(fn (NotaLapso $nl) => (int) ($nl->lapso?->numero ?? 0));
                    $vals = [];
                    $res = [];
                    for ($l = 1; $l <= 3; $l++) {
                        $nl = $porLapso->get($l);
                        if ($nl) {
                            $v = (int) $nl->nota_lapso;
                            $vals[] = $v;
                            $res[(string) $l] = str_pad((string) $v, 2, '0', STR_PAD_LEFT);
                        } else {
                            $res[(string) $l] = '';
                        }
                    }

                    $res['df'] = $vals !== []
                        ? str_pad((string) $this->redondeo->redondear(
                            array_sum($vals) / count($vals),
                            $config->regla_redondeo,
                            (int) $config->nota_minima,
                            (int) $config->nota_maxima
                        ), 2, '0', STR_PAD_LEFT)
                        : '';

                    $celdas[$col['clave']] = $res;
                }
            }

            $filas[] = [
                'numero' => $b['numero_lista'],
                'nombre' => $nombreAlumno,
                'celdas' => $celdas,
            ];
        }

        return [
            'anio' => $anio,
            'seccion' => $seccion,
            'institucion' => $datosBoletin['institucion'],
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
            'columnas' => $columnas,
            'filas' => $filas,
        ];
    }

        /**
     * Genera el código único del estudiante por iniciales (primer/segundo apellido + primer/segundo nombre)
     * más consecutivo de 3 dígitos (000, 001, 002...) cuando existen estudiantes con las mismas iniciales.
     * Ej.: "Valera Castillo Maria Alejandra" -> VCMA000 (el segundo con mismas iniciales -> VCMA001).
     */
    public function generarCodigoEstudiante(Inscripcion $inscripcion): string
    {
        $persona = $inscripcion->alumno?->persona;
        if (! $persona) {
            return 'EST000';
        }

        $inicialesDe = function ($p): string {
            $partes = [
                $p?->primer_apellido,
                $p?->segundo_apellido,
                $p?->primer_nombre,
                $p?->segundo_nombre,
            ];

            $siglas = '';
            foreach ($partes as $parte) {
                $limpia = trim((string) $parte);
                if ($limpia === '') {
                    continue;
                }
                $ascii = Str::upper(Str::ascii($limpia));
                $soloLetras = preg_replace('/[^A-Z]/', '', $ascii);
                if ($soloLetras !== '') {
                    $siglas .= substr($soloLetras, 0, 1);
                }
            }

            return $siglas !== '' ? $siglas : 'EST';
        };

        $prefijo = $inicialesDe($persona);

        // Contar cuántos alumnos con ID menor tienen exactamente las mismas iniciales (000, 001, 002...)
        $consecutivo = 0;
        $otros = Alumno::with('persona:id,primer_apellido,segundo_apellido,primer_nombre,segundo_nombre')
            ->where('id', '<', $inscripcion->alumno_id)
            ->get(['id', 'persona_id']);

        foreach ($otros as $otro) {
            if ($inicialesDe($otro->persona) === $prefijo) {
                $consecutivo++;
            }
        }

        return $prefijo . str_pad((string) $consecutivo, 3, '0', STR_PAD_LEFT);
    }

        /**
     * Verifica si la Planilla del Docente puede emitirse para esta carga y lapso:
     * - Numéricas: los 4 cortes del lapso deben estar cerrados y todos los estudiantes activos deben tener sus 4 notas cargadas.
     * - Cualitativas / Grupos Estables: los 4 cortes del lapso cerrados (o lapso cerrado) y todos los estudiantes activos con su letra cargada.
     *
     * @return array{habilitada: bool, motivo: ?string}
     */
    public function estadoPlanillaDocente(CargaAcademica $carga, Lapso $lapso): array
    {
        $lapso->loadMissing(['cortes' => fn ($q) => $q->orderBy('numero')]);

        $cargaService = new CargaNotasService();
        $esCualitativa = $cargaService->esCargaCualitativa($carga);
        $estudiantes = $cargaService->estudiantesElegibles($carga, (int) $lapso->anio_escolar_id);

        if ($estudiantes->isEmpty()) {
            return [
                'habilitada' => false,
                'motivo' => 'No hay estudiantes activos asignados a esta carga académica.',
            ];
        }

        // Si el lapso ya está cerrado oficialmente, la planilla del docente siempre puede consultarse y emitirse
        if ($lapso->estado === EstadoLapso::Cerrado) {
            return ['habilitada' => true, 'motivo' => null];
        }

        $cortes = $lapso->cortes->take(4)->values();
        $cortesCerrados = $cortes->filter(fn ($c) => $c->estado === EstadoCorte::Cerrado)->count();
        $cuatroCortesCerrados = $cortes->count() === 4 && $cortesCerrados === 4;

        if ($esCualitativa) {
            if (! $cuatroCortesCerrados && $lapso->estado !== EstadoLapso::Cerrado) {
                return [
                    'habilitada' => false,
                    'motivo' => "Disponible cuando cierren los 4 cortes del {$lapso->nombre} ({$cortesCerrados}/4 cerrados) o cierre el lapso.",
                ];
            }

            $inscripcionIds = $estudiantes->pluck('id')->all();
            $conLetra = Calificacion::where('carga_academica_id', $carga->id)
                ->where('lapso_id', $lapso->id)
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->whereNotNull('literal')
                ->where('literal', '!=', '')
                ->count();

            if ($conLetra < count($inscripcionIds)) {
                return [
                    'habilitada' => false,
                    'motivo' => "Faltan calificaciones literales por cargar ({$conLetra}/" . count($inscripcionIds) . ' estudiantes completos).',
                ];
            }

            return ['habilitada' => true, 'motivo' => null];
        }

        if (! $cuatroCortesCerrados) {
            return [
                'habilitada' => false,
                'motivo' => "Solo se puede emitir cuando los 4 cortes del {$lapso->nombre} estén cerrados ({$cortesCerrados}/4 cerrados).",
            ];
        }

        $inscripcionIds = $estudiantes->pluck('id')->all();
        $corteIds = $cortes->pluck('id')->all();
        $esperadas = count($inscripcionIds) * 4;

        $cargadas = CorteNota::where('carga_academica_id', $carga->id)
            ->where('lapso_id', $lapso->id)
            ->whereIn('corte_id', $corteIds)
            ->whereIn('inscripcion_id', $inscripcionIds)
            ->whereNotNull('nota_corte')
            ->count();

        if ($cargadas < $esperadas) {
            return [
                'habilitada' => false,
                'motivo' => "Faltan notas por emitir en los 4 cortes ({$cargadas}/{$esperadas} notas registradas).",
            ];
        }

        return ['habilitada' => true, 'motivo' => null];
    }


        /**
     * Evalúa en lote (en ~4 consultas SQL) si la Planilla del Docente está habilitada para cada par (carga, lapso),
     * evitando consultas N+1 al listar las planillas de una sección.
     *
     * @param  Collection<int, CargaAcademica>  $cargas
     * @param  Collection<int, Lapso>  $lapsos
     * @return array<string, array{habilitada: bool, motivo: ?string}>
     */
    public function estadosPlanillaLote(Collection $cargas, Collection $lapsos, int $anioEscolarId): array
    {
        if ($cargas->isEmpty() || $lapsos->isEmpty()) {
            return [];
        }

        $lapsos->loadMissing(['cortes' => fn ($q) => $q->orderBy('numero')]);

        $cargaIds = $cargas->pluck('id')->all();
        $lapsoIds = $lapsos->pluck('id')->all();

        $cortesPorLapso = [];
        $todosCorteIds = [];
        foreach ($lapsos as $lap) {
            $cuatro = $lap->cortes->take(4)->values();
            $cortesPorLapso[$lap->id] = [
                'total' => $cuatro->count(),
                'cerrados' => $cuatro->filter(fn ($c) => $c->estado === EstadoCorte::Cerrado)->count(),
            ];
            foreach ($cuatro as $c) {
                $todosCorteIds[] = $c->id;
            }
        }

        // 1 consulta: estudiantes activos por sección
        $seccionIds = $cargas->map(fn ($c) => $c->gradoSeccion?->seccion_id)->filter()->unique()->values()->all();
        $inscripcionesBase = Inscripcion::where('anio_escolar_id', $anioEscolarId)
            ->whereIn('status', ['Activo', '1', 1]);
        if (Schema::hasColumn('inscripcions', 'fecha_retiro')) {
            $inscripcionesBase->whereNull('fecha_retiro');
        }

        $totalEstPorSeccion = $seccionIds !== []
            ? (clone $inscripcionesBase)
                ->whereIn('seccion_id', $seccionIds)
                ->selectRaw('seccion_id, COUNT(*) as total')
                ->groupBy('seccion_id')
                ->pluck('total', 'seccion_id')
            : collect();

        // 1 consulta por grado presente (normalmente solo 1 grado) para saber áreas literales
        $literalesPorGrado = [];
        foreach ($cargas->map(fn ($c) => $c->gradoSeccion?->grado_id)->filter()->unique() as $gId) {
            $literalesPorGrado[(int) $gId] = $this->areasLiteralesDelGrado((int) $gId);
        }

        // 1 consulta: conteo de notas de corte cargadas por (carga, lapso) en los 4 cortes
        $conteoCortes = ($todosCorteIds !== [])
            ? CorteNota::whereIn('carga_academica_id', $cargaIds)
                ->whereIn('lapso_id', $lapsoIds)
                ->whereIn('corte_id', $todosCorteIds)
                ->whereNotNull('nota_corte')
                ->selectRaw('carga_academica_id, lapso_id, COUNT(*) as total')
                ->groupBy('carga_academica_id', 'lapso_id')
                ->get()
                ->mapWithKeys(fn ($r) => ["{$r->carga_academica_id}_{$r->lapso_id}" => (int) $r->total])
            : collect();

        // 1 consulta: conteo de calificaciones literales cargadas por (carga, lapso)
        $conteoLiterales = Calificacion::whereIn('carga_academica_id', $cargaIds)
            ->whereIn('lapso_id', $lapsoIds)
            ->whereNotNull('literal')
            ->where('literal', '!=', '')
            ->selectRaw('carga_academica_id, lapso_id, COUNT(*) as total')
            ->groupBy('carga_academica_id', 'lapso_id')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->carga_academica_id}_{$r->lapso_id}" => (int) $r->total]);

        $cargaService = new CargaNotasService();
        $estados = [];

        foreach ($cargas as $carga) {
            $esGrupo = $carga->tipo === TipoAsignacionNota::GrupoEstable;
            $gradoId = (int) ($carga->gradoSeccion?->grado_id ?? 0);
            $seccionId = $carga->gradoSeccion?->seccion_id;

            $esCualitativa = $esGrupo
                || ($carga->area_formacion_id && isset($literalesPorGrado[$gradoId][(int) $carga->area_formacion_id]));

            $totalEst = $esGrupo
                ? $cargaService->estudiantesElegibles($carga, $anioEscolarId)->count()
                : (int) ($seccionId ? ($totalEstPorSeccion->get($seccionId) ?? 0) : 0);

            foreach ($lapsos as $lap) {
                $clave = "{$carga->id}_{$lap->id}";

                if ($totalEst <= 0) {
                    $estados[$clave] = [
                        'habilitada' => false,
                        'motivo' => 'No hay estudiantes activos asignados a esta carga académica.',
                    ];
                    continue;
                }

                if ($lap->estado === EstadoLapso::Cerrado) {
                    $estados[$clave] = ['habilitada' => true, 'motivo' => null];
                    continue;
                }

                $infoC = $cortesPorLapso[$lap->id] ?? ['total' => 0, 'cerrados' => 0];
                $cuatroCerrados = $infoC['total'] === 4 && $infoC['cerrados'] === 4;

                if ($esCualitativa) {
                    if (! $cuatroCerrados && $lap->estado !== EstadoLapso::Cerrado) {
                        $estados[$clave] = [
                            'habilitada' => false,
                            'motivo' => "Disponible cuando cierren los 4 cortes del {$lap->nombre} ({$infoC['cerrados']}/4 cerrados) o cierre el lapso.",
                        ];
                        continue;
                    }

                    $conLetra = (int) ($conteoLiterales->get($clave) ?? 0);
                    if ($conLetra < $totalEst) {
                        $estados[$clave] = [
                            'habilitada' => false,
                            'motivo' => "Faltan calificaciones literales por cargar ({$conLetra}/{$totalEst} estudiantes completos).",
                        ];
                        continue;
                    }

                    $estados[$clave] = ['habilitada' => true, 'motivo' => null];
                    continue;
                }

                if (! $cuatroCerrados) {
                    $estados[$clave] = [
                        'habilitada' => false,
                        'motivo' => "Solo se puede emitir cuando los 4 cortes del {$lap->nombre} estén cerrados ({$infoC['cerrados']}/4 cerrados).",
                    ];
                    continue;
                }

                $esperadas = $totalEst * 4;
                $cargadas = (int) ($conteoCortes->get($clave) ?? 0);

                if ($cargadas < $esperadas) {
                    $estados[$clave] = [
                        'habilitada' => false,
                        'motivo' => "Faltan notas por emitir en los 4 cortes ({$cargadas}/{$esperadas} notas registradas).",
                    ];
                    continue;
                }

                $estados[$clave] = ['habilitada' => true, 'motivo' => null];
            }
        }

        return $estados;
    }

    /**
     * Construye los datos de la Planilla del Docente ("Registro Informativo de los Procesos de Aprendizaje"):
     * 4 cortes + promedio + definitiva cuantitativa y cualitativa + asistencia/inasistencia/% asistencia.
     */
    public function datosPlanillaDocente(CargaAcademica $carga, Lapso $lapso): array
    {
        $carga->loadMissing([
            'docente.persona',
            'areaFormacion',
            'gradoSeccion.grado',
            'gradoSeccion.seccion',
            'grupoEstable',
            'calendarioAcademico.anioEscolar',
        ]);
        $lapso->loadMissing(['anioEscolar', 'cortes' => fn ($q) => $q->orderBy('numero')]);

        $anio = $lapso->anioEscolar;
        $config = $this->obtenerConfiguracion($anio->id);
        $escalas = EscalaLiteral::delAnio($anio->id)->orderBy('letra')->get();
        $institucion = Institucion::plantelActivo();
        $logoPath = $this->resolverLogoPath($institucion);

        $cargaService = new CargaNotasService();
        $esCualitativa = $cargaService->esCargaCualitativa($carga);
        $estudiantes = $cargaService->estudiantesElegibles($carga, $anio->id);
        $inscripcionIds = $estudiantes->pluck('id')->all();

        $clasesImpartidas = CargaLapso::where('carga_academica_id', $carga->id)
            ->where('lapso_id', $lapso->id)
            ->value('clases_impartidas');
        $clasesImpartidas = $clasesImpartidas ? (int) $clasesImpartidas : null;

        $corteNotas = ($inscripcionIds !== [])
            ? CorteNota::where('carga_academica_id', $carga->id)
                ->where('lapso_id', $lapso->id)
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->get()
                ->groupBy('inscripcion_id')
            : collect();

        $calificaciones = ($inscripcionIds !== [])
            ? Calificacion::where('carga_academica_id', $carga->id)
                ->where('lapso_id', $lapso->id)
                ->whereIn('inscripcion_id', $inscripcionIds)
                ->get()
                ->keyBy('inscripcion_id')
            : collect();

        $cortes = $lapso->cortes->take(4)->values();
        $cantidadCortes = max(1, $cortes->count());

        $filas = [];
        foreach ($estudiantes as $idx => $insc) {
            $p = $insc->alumno?->persona;
            $cedula = $p?->numero_documento ?? '—';
            $nombre = mb_strtoupper(trim(
                ($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ' ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? '')
            ));

            $notasEst = ($corteNotas->get($insc->id) ?? collect())->keyBy('corte_id');
            $calif = $calificaciones->get($insc->id);

            $valoresCortes = [];
            $sumaCortes = 0;
            $tieneCortes = false;
            $inasistenciasCortes = 0;

            for ($c = 0; $c < 4; $c++) {
                $corteObj = $cortes->get($c);
                $cn = $corteObj ? $notasEst->get($corteObj->id) : null;
                if ($cn) {
                    $efectiva = $cn->notaEfectiva();
                    $valoresCortes[$c + 1] = [
                        'cuant' => (int) $cn->nota_corte,
                        'art_112' => $cn->nota_art_112 !== null ? (int) $cn->nota_art_112 : null,
                        'def' => $efectiva,
                    ];
                    $sumaCortes += $efectiva;
                    $tieneCortes = true;
                    $inasistenciasCortes += (int) ($cn->inasistencias ?? 0);
                } else {
                    $valoresCortes[$c + 1] = [
                        'cuant' => null,
                        'art_112' => null,
                        'def' => null,
                    ];
                }
            }

            $promedio = null;
            $defCuantitativa = null;
            $defCualitativa = null;

            if ($esCualitativa) {
                $defCualitativa = $calif?->literal ? strtoupper($calif->literal) : null;
                $defCuantitativa = $calif?->nota !== null ? (int) $calif->nota : null;
            } else {
                if ($calif && $calif->nota_calculada !== null) {
                    $promedio = (float) $calif->nota_calculada;
                    $defCuantitativa = (int) $calif->nota;
                } elseif ($tieneCortes) {
                    $promedio = round($sumaCortes / $cantidadCortes, 2);
                    $defCuantitativa = $this->redondeo->redondear(
                        $promedio,
                        $config->regla_redondeo,
                        (int) $config->nota_minima,
                        (int) $config->nota_maxima
                    );
                }

                if ($defCuantitativa !== null) {
                    $esc = $escalas->first(fn (EscalaLiteral $e) => $defCuantitativa >= (int) $e->nota_desde && $defCuantitativa <= (int) $e->nota_hasta);
                    $defCualitativa = $esc ? strtoupper($esc->letra) : null;
                }
            }

            $totalInas = $calif && $calif->inasistencias > 0
                ? (int) $calif->inasistencias
                : $inasistenciasCortes;

            $asistencias = $clasesImpartidas !== null ? max(0, $clasesImpartidas - $totalInas) : null;
            $porcAsistencia = ($clasesImpartidas !== null && $clasesImpartidas > 0)
                ? round(($asistencias * 100) / $clasesImpartidas, 1)
                : null;

            $filas[] = [
                'numero' => $insc->numero_lista ?? ($idx + 1),
                'cedula' => $cedula,
                'nombre' => $nombre,
                'cortes' => $valoresCortes,
                'promedio' => $promedio,
                'def_cuantitativa' => $defCuantitativa,
                'def_cualitativa' => $defCualitativa,
                'asistencias' => $asistencias,
                'inasistencias' => $totalInas > 0 ? $totalInas : null,
                'porc_asistencia' => $porcAsistencia,
            ];
        }

        return [
            'anio' => $anio,
            'lapso' => $lapso,
            'carga' => $carga,
            'cortes' => $cortes,
            'es_cualitativa' => $esCualitativa,
            'clases_impartidas' => $clasesImpartidas,
            'institucion' => $institucion,
            'logo_path' => $logoPath,
            'escalas' => $escalas,
            'nota_aprobatoria' => (int) ($config->nota_aprobatoria ?? 10),
            'filas' => $filas,
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
        ];
    }

    /**
     * Reporte Estadístico de Promedios Académicos por Sección y por Área de Formación.
     */
    public function datosEstadisticaPromedios(AnioEscolar $anio, int $hastaLapsoNumero = 3, ?int $soloSeccionId = null): array
    {
        $config = $this->obtenerConfiguracion($anio->id);
        $notaAprobatoria = (int) ($config->nota_aprobatoria ?? 10);
        $institucion = Institucion::plantelActivo();
        $logoPath = $this->resolverLogoPath($institucion);

        $lapsoRef = Lapso::where('anio_escolar_id', $anio->id)
            ->where('numero', '<=', $hastaLapsoNumero)
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('nota_lapsos')
                    ->whereColumn('nota_lapsos.lapso_id', 'lapsos.id');
            })
            ->orderByDesc('numero')
            ->first()
            ?? Lapso::where('anio_escolar_id', $anio->id)
                ->where('numero', '<=', $hastaLapsoNumero)
                ->orderByDesc('numero')
                ->first();

        $seccionesQuery = Seccion::with('grado')
            ->whereHas('grado')
            ->whereIn('id', Inscripcion::where('anio_escolar_id', $anio->id)
                ->whereIn('status', ['Activo', '1', 1])
                ->distinct()
                ->pluck('seccion_id'));

        if ($soloSeccionId !== null) {
            $seccionesQuery->where('id', $soloSeccionId);
        }

        $secciones = $seccionesQuery->get()
            ->sortBy(function (Seccion $s) {
                $numG = (int) preg_replace('/\D+/', '', (string) ($s->grado?->numero_grado ?? '99'));

                return sprintf('%02d_%s', $numG, mb_strtolower($s->nombre ?? ''));
            })
            ->values();

        $promSvc = new PromedioEstudianteService();
        $porSeccion = collect();
        $porAreaGlobal = [];
        $detalleSeccionArea = collect();

        if ($lapsoRef) {
            foreach ($secciones as $sec) {
                $resumenEst = $promSvc->resumenPorLapso($lapsoRef, $sec->id);
                if ($resumenEst->isEmpty()) {
                    continue;
                }

                $promSec = $promSvc->promedioSeccion($lapsoRef, $sec->id, $resumenEst);
                $aprobados = $resumenEst->filter(fn ($f) => (float) $f['general']['promedio'] >= $notaAprobatoria)->count();
                $reprobados = $resumenEst->count() - $aprobados;
                $maxProm = (float) $resumenEst->max(fn ($f) => (float) $f['general']['promedio']);
                $minProm = (float) $resumenEst->min(fn ($f) => (float) $f['general']['promedio']);
                $etiquetaSec = trim(($sec->grado?->nombre_grado ?? '') . ' ' . $sec->nombre);

                $porSeccion->push([
                    'seccion_id' => $sec->id,
                    'etiqueta' => $etiquetaSec,
                    'estudiantes' => $resumenEst->count(),
                    'promedio_lapso' => $promSec['promedio_lapso_seccion'],
                    'promedio_final' => $promSec['promedio_seccion'],
                    'aprobados' => $aprobados,
                    'reprobados' => $reprobados,
                    'pct_aprobados' => round(($aprobados * 100) / $resumenEst->count(), 2),
                    'max_promedio' => round($maxProm, 2),
                    'min_promedio' => round($minProm, 2),
                ]);

                // Rendimiento por área dentro de esta sección
                $areasSec = $promSvc->promediosSeccionPorArea($lapsoRef, $sec->id);
                foreach ($areasSec as $a) {
                    $detalleSeccionArea->push([
                        'seccion' => $etiquetaSec,
                        'area_nombre' => $a['area_nombre'],
                        'estudiantes' => $a['cantidad_estudiantes'],
                        'promedio_lapso' => $a['promedio_lapso'],
                        'promedio_final' => $a['promedio_final'],
                    ]);

                    $k = $a['area_nombre'];
                    if (! isset($porAreaGlobal[$k])) {
                        $porAreaGlobal[$k] = ['area_nombre' => $k, 'estudiantes' => 0, 'suma_lapso' => 0, 'suma_final' => 0];
                    }
                    $porAreaGlobal[$k]['estudiantes'] += $a['cantidad_estudiantes'];
                    $porAreaGlobal[$k]['suma_lapso'] += $a['suma_lapso'];
                    $porAreaGlobal[$k]['suma_final'] += $a['suma_final'];
                }
            }
        }

        $resumenAreas = collect($porAreaGlobal)->map(function ($a) {
            $n = max(1, $a['estudiantes']);

            return [
                'area_nombre' => $a['area_nombre'],
                'estudiantes' => $a['estudiantes'],
                'promedio_lapso' => round($a['suma_lapso'] / $n, 2),
                'promedio_final' => round($a['suma_final'] / $n, 2),
            ];
        })->sortBy(fn ($a) => mb_strtolower($a['area_nombre']))->values();

        $totalEstudiantes = (int) $porSeccion->sum('estudiantes');
        $totalAprobados = (int) $porSeccion->sum('aprobados');
        $promedioInstitucional = $porSeccion->isNotEmpty()
            ? round((float) $porSeccion->avg('promedio_final'), 2)
            : 0.00;

        return [
            'anio' => $anio,
            'lapso_ref' => $lapsoRef,
            'hasta_lapso' => $hastaLapsoNumero,
            'nota_aprobatoria' => $notaAprobatoria,
            'institucion' => $institucion,
            'logo_path' => $logoPath,
            'por_seccion' => $porSeccion,
            'por_area' => $resumenAreas,
            'detalle_seccion_area' => $detalleSeccionArea,
            'total_estudiantes' => $totalEstudiantes,
            'total_aprobados' => $totalAprobados,
            'pct_aprobacion_global' => $totalEstudiantes > 0 ? round(($totalAprobados * 100) / $totalEstudiantes, 2) : 0.00,
            'promedio_institucional' => $promedioInstitucional,
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
        ];
    }

    private function abreviaturaArea(string $nombre, ?string $siglas = null): string
    {
        $clave = mb_strtolower(trim($nombre));
        if (isset(self::ABREVIATURAS_OFICIALES[$clave])) {
            return self::ABREVIATURAS_OFICIALES[$clave];
        }

        return $siglas ? mb_strtoupper(mb_substr(trim($siglas), 0, 3)) : mb_strtoupper(mb_substr($nombre, 0, 2));
    }

    private function ordenArea(string $abrev): int
    {
        return self::ORDEN_AREAS[$abrev] ?? 50;
    }

    private function resolverLetraDeNotaLapso(NotaLapso $nl, Collection $escalas): ?string
    {
        if ($nl->calificacion?->literal) {
            return strtoupper($nl->calificacion->literal);
        }

        $nota = (int) $nl->nota_lapso;
        $esc = $escalas->first(fn (EscalaLiteral $e) => $nota >= (int) $e->nota_desde && $nota <= (int) $e->nota_hasta);

        return $esc ? strtoupper($esc->letra) : null;
    }

    private function formatearPendientes(Collection $registros, int $maxMomentos, int $notaAprobatoria): array
    {
        if ($registros->isEmpty()) {
            return [];
        }

        return $registros->groupBy('area_formacion_id')->map(function (Collection $grupo) use ($maxMomentos, $notaAprobatoria) {
            $primero = $grupo->first();
            $porMomento = $grupo->keyBy('momento');
            $momentoAprob = $grupo->first(fn (NotaMateriaPendiente $r) => (int) $r->nota >= $notaAprobatoria)?->momento;

            $momentos = [];
            for ($m = 1; $m <= $maxMomentos; $m++) {
                if ($momentoAprob !== null && $m > $momentoAprob) {
                    $momentos[$m] = '*';
                } elseif ($porMomento->has($m)) {
                    $momentos[$m] = str_pad((string) $porMomento->get($m)->nota, 2, '0', STR_PAD_LEFT);
                } else {
                    $momentos[$m] = '';
                }
            }

            return [
                'area' => mb_strtoupper($primero->areaFormacion?->nombre_area_formacion ?? 'ÁREA'),
                'grado_origen' => $primero->gradoOrigen?->nombre_grado,
                'momentos' => $momentos,
            ];
        })->values()->all();
    }

    private function obtenerConfiguracion(int $anioEscolarId): ConfiguracionEvaluacion
    {
        return ConfiguracionEvaluacion::where('anio_escolar_id', $anioEscolarId)->first()
            ?? new ConfiguracionEvaluacion([
                'nota_minima' => 1,
                'nota_maxima' => 20,
                'nota_aprobatoria' => 10,
                'regla_redondeo' => \App\Enums\ReglaRedondeo::HalfUp,
                'momentos_quedada' => 4,
            ]);
    }

    private function areasLiteralesDelGrado(int $gradoId): array
    {
        if ($gradoId <= 0) {
            return [];
        }

        $columnaEscala = Schema::hasColumn('grado_area_formacions', 'tipo_escala') ? 'tipo_escala' : 'escala';
        if (! Schema::hasColumn('grado_area_formacions', $columnaEscala)) {
            return [];
        }

        return GradoAreaFormacion::where('grado_id', $gradoId)
            ->whereRaw("LOWER({$columnaEscala}) = 'literal'")
            ->pluck('area_formacion_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function resolverLogoPath(?Institucion $institucion): ?string
    {
        $candidatos = array_filter([
            $institucion?->logo_ruta ? public_path($institucion->logo_ruta) : null,
            public_path('images/logo-liceo.png'),
            public_path('img/Liceo_logo.png'),
        ]);

        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        return null;
    }
}
