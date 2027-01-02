<?php

namespace App\Services\Notas;

use App\Enums\TipoAsignacionNota;
use App\Models\Calificacion;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\EscalaLiteral;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\User;
use DomainException;

/**
 * Importa y genera plantillas Excel/CSV de calificaciones para una carga académica:
 * - Compatible con el formato oficial "Registro Informativo" (multi-hoja, Corte 1..4, Art. 112, Def., Inasistencia).
 * - Compatible con la plantilla directa descargada desde el sistema.
 */
class ImportadorNotasService
{
    public function __construct(
        private readonly ExcelNativoService $excel,
        private readonly CargaNotasService $cargaNotas
    ) {}

    /**
     * Genera la plantilla .xlsx precargada con las cédulas y nombres reales de los estudiantes de la carga.
     *
     * @return array{contenido: string, archivo: string}
     */
    public function generarPlantilla(CargaAcademica $carga, Lapso $lapso, ?Corte $corte, User $usuario): array
    {
        if (! $this->cargaNotas->puedeAcceder($carga, $usuario)) {
            throw new DomainException('Solo puedes descargar plantillas de tus propias cargas académicas.');
        }

        $carga->loadMissing(['areaFormacion', 'grupoEstable', 'gradoSeccion.grado', 'gradoSeccion.seccion', 'docente.persona']);
        $esCualitativa = $this->cargaNotas->esCargaCualitativa($carga);
        $estudiantes = $this->cargaNotas->estudiantesElegibles($carga, (int) $lapso->anio_escolar_id);

        $areaNom = $carga->tipo === TipoAsignacionNota::GrupoEstable
            ? '[Grupo Estable] ' . ($carga->grupoEstable?->nombre_grupo_estable ?? 'Grupo')
            : ($carga->areaFormacion?->nombre_area_formacion ?? 'Área');
        $secNom = $carga->gradoSeccion
            ? trim(($carga->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion->seccion?->nombre ?? ''))
            : 'Grupo Estable';
        $periodoLbl = $esCualitativa
            ? "{$lapso->nombre} (Cualitativa A-E)"
            : "{$lapso->nombre} - Corte {$corte?->numero}";

        $notasActuales = $esCualitativa
            ? Calificacion::where('carga_academica_id', $carga->id)->where('lapso_id', $lapso->id)->get()->keyBy('inscripcion_id')
            : ($corte ? CorteNota::where('carga_academica_id', $carga->id)->where('corte_id', $corte->id)->get()->keyBy('inscripcion_id') : collect());

        $cedDocente = $carga->docente?->persona?->numero_documento ?? '';
        $filas = [
            ['PLANTILLA DE IMPORTACION DE NOTAS'],
            ['Area de Formacion:', $areaNom, 'Seccion:', $secNom],
            ['Periodo:', $periodoLbl, 'Docente:', $carga->docente?->nombre_completo ?? '', 'Cedula Docente:', $cedDocente],
            [],
            $esCualitativa
                ? ['N°', 'CEDULA', 'APELLIDOS Y NOMBRES', 'LITERAL (A-E)', 'INASISTENCIAS', 'OBSERVACION']
                : ['N°', 'CEDULA', 'APELLIDOS Y NOMBRES', 'NOTA (1-20)', 'ART. 112', 'INASISTENCIAS', 'OBSERVACION'],
        ];

        foreach ($estudiantes as $i => $insc) {
            $p = $insc->alumno?->persona;
            $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ' ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? ''));
            $reg = $notasActuales->get($insc->id);

            $filas[] = $esCualitativa
                ? [$i + 1, $p?->numero_documento ?? '', $nom, $reg?->literal ?? '', $reg?->inasistencias ?? '', $reg?->observacion ?? '']
                : [
                    $i + 1,
                    $p?->numero_documento ?? '',
                    $nom,
                    $reg?->nota_corte !== null ? (int) $reg->nota_corte : '',
                    $reg?->nota_art_112 !== null ? (int) $reg->nota_art_112 : '',
                    $reg?->inasistencias !== null ? (int) $reg->inasistencias : '',
                    $reg?->observacion ?? '',
                ];
        }

        $slugArea = preg_replace('/[^A-Za-z0-9]+/', '_', $areaNom) ?: 'notas';
        $slugPer = $esCualitativa ? "Lapso{$lapso->numero}" : "Lapso{$lapso->numero}_Corte{$corte?->numero}";

        return [
            'contenido' => $this->excel->generarXlsx($slugPer, $filas),
            'archivo' => "plantilla_{$slugArea}_{$slugPer}.xlsx",
        ];
    }

    /**
     * Importa notas numéricas (1–20), Art. 112 e inasistencias de un corte abierto desde Excel/CSV.
     *
     * @return array{creadas: int, modificadas: int, sin_cambios: int, omitidas: int, advertencias: array<int, string>}
     */
    public function importarCorteNumerico(
        string $rutaArchivo,
        string $extension,
        CargaAcademica $carga,
        Corte $corte,
        User $usuario,
        ?string $ip,
        ?int $clasesImpartidas = null
    ): array {
        $corte->loadMissing('lapso');
        $anioId = (int) $corte->lapso->anio_escolar_id;
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->first();
        $notaMin = (int) ($config?->nota_minima ?? 1);
        $notaMax = (int) ($config?->nota_maxima ?? 20);

        $mapa = $this->mapaCedulaAInscripcion($carga, $anioId);
        if ($mapa === []) {
            throw new DomainException('No hay estudiantes activos inscritos en esta carga académica.');
        }

        $hojas = $this->excel->leerHojas($rutaArchivo, $extension);
        $this->validarMetadatosArchivo($hojas, $carga);
        $items = [];
        $advertencias = [];
        $omitidas = 0;

        foreach ($hojas as $nombreHoja => $filas) {
            $cols = $this->detectarColumnas($filas, (int) $corte->numero, false);
            if (! $cols) {
                continue;
            }

            for ($r = $cols['fila_inicio']; $r < count($filas); $r++) {
                $fila = $filas[$r];
                $cedRaw = trim((string) ($fila[$cols['cedula']] ?? ''));
                if ($cedRaw === '') {
                    continue;
                }

                // Si el CSV apila varios bloques "Registro Informativo" seguidos, re-detectar columnas
                if (str_contains(strtoupper($cedRaw), 'CEDULA')) {
                    $reDet = $this->detectarColumnas(array_slice($filas, max(0, $r - 5), 8), (int) $corte->numero, false);
                    if ($reDet) {
                        $cols = array_merge($cols, [
                            'cedula' => $reDet['cedula'],
                            'nota' => $reDet['nota'],
                            'art_112' => $reDet['art_112'],
                            'def' => $reDet['def'],
                            'inasistencias' => $reDet['inasistencias'],
                            'observacion' => $reDet['observacion'],
                        ]);
                    }
                    continue;
                }

                $insc = $mapa[$this->normalizarCedula($cedRaw)] ?? null;
                if (! $insc) {
                    continue;
                }

                $notaRaw = $this->leerEntero($fila[$cols['nota']] ?? null);
                $art112Raw = $cols['art_112'] !== null ? $this->leerEntero($fila[$cols['art_112']] ?? null) : null;
                $defRaw = $cols['def'] !== null ? $this->leerEntero($fila[$cols['def']] ?? null) : null;
                $notaFinal = $notaRaw ?? ($defRaw !== null && $defRaw > 0 ? $defRaw : null);

                if ($notaFinal === null || $notaFinal === 0) {
                    $omitidas++;
                    continue;
                }

                if ($notaFinal < $notaMin || $notaFinal > $notaMax) {
                    $advertencias[] = "Hoja '{$nombreHoja}' fila " . ($r + 1) . " (C.I. {$cedRaw}): nota '{$notaFinal}' fuera de rango ({$notaMin}–{$notaMax}).";
                    $omitidas++;
                    continue;
                }

                if ($art112Raw !== null && $art112Raw > 0 && ($art112Raw < $notaMin || $art112Raw > $notaMax)) {
                    $advertencias[] = "Hoja '{$nombreHoja}' fila " . ($r + 1) . " (C.I. {$cedRaw}): Art. 112 '{$art112Raw}' fuera de rango (omitido).";
                    $art112Raw = null;
                }

                $inasRaw = $cols['inasistencias'] !== null ? $this->leerEntero($fila[$cols['inasistencias']] ?? null) : null;
                $obsRaw = $cols['observacion'] !== null ? trim((string) ($fila[$cols['observacion']] ?? '')) : null;

                $items[$insc->id] = [
                    'inscripcion_id' => $insc->id,
                    'nota' => $notaFinal,
                    'nota_art_112' => ($art112Raw !== null && $art112Raw > 0) ? $art112Raw : null,
                    'inasistencias' => ($inasRaw !== null && $inasRaw > 0) ? $inasRaw : null,
                    'observacion' => $obsRaw !== '' ? $obsRaw : null,
                    'motivo' => 'Importación masiva desde Excel/CSV',
                ];
            }
        }

        if ($items === []) {
            throw new DomainException(
                "No se encontraron notas válidas coincidentes con las cédulas de esta sección para el Corte {$corte->numero}."
            );
        }

        $res = $this->cargaNotas->guardarNotasCorte($carga, $corte, array_values($items), $usuario, $ip, $clasesImpartidas);

        return [
            'creadas' => $res['creadas'],
            'modificadas' => $res['modificadas'],
            'sin_cambios' => $res['sin_cambios'],
            'omitidas' => $omitidas,
            'advertencias' => array_slice($advertencias, 0, 8),
        ];
    }

    /**
     * Importa literales (A–E) e inasistencias de un lapso abierto para cargas cualitativas.
     *
     * @return array{creadas: int, modificadas: int, sin_cambios: int, omitidas: int, advertencias: array<int, string>}
     */
    public function importarLapsoCualitativo(
        string $rutaArchivo,
        string $extension,
        CargaAcademica $carga,
        Lapso $lapso,
        User $usuario,
        ?string $ip,
        ?int $clasesImpartidas = null
    ): array {
        $anioId = (int) $lapso->anio_escolar_id;
        $letrasValidas = EscalaLiteral::delAnio($anioId)
            ->pluck('letra')
            ->map(fn ($l) => strtoupper(trim((string) $l)))
            ->all();

        $mapa = $this->mapaCedulaAInscripcion($carga, $anioId);
        if ($mapa === []) {
            throw new DomainException('No hay estudiantes activos elegibles en esta carga académica.');
        }

        $hojas = $this->excel->leerHojas($rutaArchivo, $extension);
        $this->validarMetadatosArchivo($hojas, $carga);
        $items = [];
        $advertencias = [];
        $omitidas = 0;

        foreach ($hojas as $nombreHoja => $filas) {
            $cols = $this->detectarColumnas($filas, 1, true);
            if (! $cols) {
                continue;
            }

            for ($r = $cols['fila_inicio']; $r < count($filas); $r++) {
                $fila = $filas[$r];
                $cedRaw = trim((string) ($fila[$cols['cedula']] ?? ''));
                if ($cedRaw === '' || str_contains(strtoupper($cedRaw), 'CEDULA')) {
                    continue;
                }

                $insc = $mapa[$this->normalizarCedula($cedRaw)] ?? null;
                if (! $insc) {
                    continue;
                }

                $letra = strtoupper(trim((string) ($fila[$cols['nota']] ?? '')));
                if ($letra === '' || $letra === 'PI' || $letra === '0') {
                    $omitidas++;
                    continue;
                }

                if ($letrasValidas !== [] && ! in_array($letra, $letrasValidas, true)) {
                    $advertencias[] = "Hoja '{$nombreHoja}' fila " . ($r + 1) . " (C.I. {$cedRaw}): literal '{$letra}' no válido (" . implode(', ', $letrasValidas) . ').';
                    $omitidas++;
                    continue;
                }

                $inasRaw = $cols['inasistencias'] !== null ? $this->leerEntero($fila[$cols['inasistencias']] ?? null) : null;
                $obsRaw = $cols['observacion'] !== null ? trim((string) ($fila[$cols['observacion']] ?? '')) : null;

                $items[$insc->id] = [
                    'inscripcion_id' => $insc->id,
                    'literal' => $letra,
                    'inasistencias' => ($inasRaw !== null && $inasRaw > 0) ? $inasRaw : null,
                    'observacion' => $obsRaw !== '' ? $obsRaw : null,
                    'motivo' => 'Importación masiva desde Excel/CSV',
                ];
            }
        }

        if ($items === []) {
            throw new DomainException('No se encontraron literales válidos coincidentes con las cédulas de esta carga.');
        }

        $res = $this->cargaNotas->guardarNotasLiteralesLapso($carga, $lapso, array_values($items), $usuario, $ip, $clasesImpartidas);

        return [
            'creadas' => $res['creadas'],
            'modificadas' => $res['modificadas'],
            'sin_cambios' => $res['sin_cambios'],
            'omitidas' => $omitidas,
            'advertencias' => array_slice($advertencias, 0, 8),
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $filas
     * @return array{fila_inicio: int, cedula: int, nota: int, art_112: ?int, def: ?int, inasistencias: ?int, observacion: ?int}|null
     */
    private function detectarColumnas(array $filas, int $numeroCorte, bool $esCualitativa): ?array
    {
        $maxScan = min(25, count($filas));
        $filaCed = null;
        $colCed = null;

        for ($r = 0; $r < $maxScan; $r++) {
            foreach ($filas[$r] as $c => $val) {
                $norm = $this->sinAcentos(strtoupper(trim($val)));
                if ($norm === 'CEDULA' || str_contains($norm, 'CEDULA')) {
                    $filaCed = $r;
                    $colCed = $c;
                    break 2;
                }
            }
        }

        if ($filaCed === null || $colCed === null) {
            return null;
        }

        // A) Plantilla simple (encabezados en la misma fila que CEDULA)
        $colNota = $colArt112 = $colInas = $colObs = null;
        foreach ($filas[$filaCed] as $c => $val) {
            $norm = $this->sinAcentos(strtoupper(trim($val)));
            if ($esCualitativa && (str_contains($norm, 'LITERAL') || str_contains($norm, 'CUALITAT'))) {
                $colNota = $c;
            } elseif (! $esCualitativa && (str_contains($norm, 'NOTA') || str_contains($norm, 'CUANTITAT'))) {
                $colNota = $c;
            } elseif (str_contains($norm, '112')) {
                $colArt112 = $c;
            } elseif (str_contains($norm, 'INASIST')) {
                $colInas = $c;
            } elseif (str_contains($norm, 'OBSERV')) {
                $colObs = $c;
            }
        }

        if ($colNota !== null) {
            return [
                'fila_inicio' => $filaCed + 1,
                'cedula' => $colCed,
                'nota' => $colNota,
                'art_112' => $colArt112,
                'def' => null,
                'inasistencias' => $colInas,
                'observacion' => $colObs,
            ];
        }

        // B) Formato oficial "Registro Informativo de los Procesos de Aprendizaje"
        $colCorte = $colCual = $colInasOf = null;
        for ($r = 0; $r < $filaCed; $r++) {
            foreach ($filas[$r] as $c => $val) {
                $norm = $this->sinAcentos(strtoupper(trim($val)));
                if (preg_match('/CORTE\s*N?[^0-9]*' . $numeroCorte . '\b/', $norm)) {
                    $colCorte = $c;
                }
                if ($norm === 'INASISTENCIA' || str_contains($norm, 'INASIST')) {
                    $colInasOf = $c;
                }
                if ($norm === 'CUALITATIVA' && $colCual === null) {
                    $colCual = $c;
                }
            }
        }

        if ($esCualitativa && $colCual !== null) {
            return [
                'fila_inicio' => $filaCed + 1,
                'cedula' => $colCed,
                'nota' => $colCual,
                'art_112' => null,
                'def' => null,
                'inasistencias' => $colInasOf,
                'observacion' => null,
            ];
        }

        if (! $esCualitativa && $colCorte !== null) {
            return [
                'fila_inicio' => $filaCed + 1,
                'cedula' => $colCed,
                'nota' => $colCorte,
                'art_112' => $colCorte + 1,
                'def' => $colCorte + 2,
                'inasistencias' => $colInasOf,
                'observacion' => null,
            ];
        }

        return null;
    }

    /**
     * @return array<string, Inscripcion>
     */
    private function mapaCedulaAInscripcion(CargaAcademica $carga, int $anioId): array
    {
        $mapa = [];
        foreach ($this->cargaNotas->estudiantesElegibles($carga, $anioId) as $insc) {
            $norm = $this->normalizarCedula((string) ($insc->alumno?->persona?->numero_documento ?? ''));
            if ($norm !== '') {
                $mapa[$norm] = $insc;
            }
        }

        return $mapa;
    }

    private function normalizarCedula(string $ced): string
    {
        $soloDigitos = preg_replace('/\D+/', '', $ced) ?? '';

        return ltrim($soloDigitos, '0') !== '' ? ltrim($soloDigitos, '0') : $soloDigitos;
    }

    private function leerEntero(mixed $valor): ?int
    {
        $txt = trim((string) $valor);
        if ($txt === '' || strtoupper($txt) === 'NAN' || strtoupper($txt) === 'PI' || str_starts_with($txt, '#')) {
            return null;
        }
        $txt = str_replace(',', '.', $txt);

        return is_numeric($txt) ? (int) round((float) $txt) : null;
    }

    private function sinAcentos(string $texto): string
    {
        return strtr($texto, [
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n',
        ]);
    }

        /**
     * Valida que el archivo Excel/CSV corresponda exactamente al Área de Formación (materia),
     * Año/Sección y Cédula del Docente de la carga seleccionada (si el archivo incluye estos metadatos).
     *
     * @param  array<string, array<int, array<int, string>>>  $hojas
     */
    private function validarMetadatosArchivo(array $hojas, CargaAcademica $carga): void
    {
        $carga->loadMissing(['areaFormacion', 'grupoEstable', 'gradoSeccion.grado', 'gradoSeccion.seccion', 'docente.persona']);

        $meta = ['area' => null, 'seccion' => null, 'cedula_docente' => null];

        foreach ($hojas as $filas) {
            $limite = min(15, count($filas));
            for ($r = 0; $r < $limite; $r++) {
                $fila = $filas[$r];
                foreach ($fila as $c => $val) {
                    $norm = $this->sinAcentos(strtoupper(trim((string) $val)));
                    $siguiente = trim((string) ($fila[$c + 1] ?? ''));
                    if ($siguiente === '' && isset($fila[$c + 2])) {
                        $siguiente = trim((string) $fila[$c + 2]);
                    }
                    if ($siguiente === '') {
                        continue;
                    }

                    if ($meta['area'] === null && (str_contains($norm, 'AREA DE FORMACION') || $norm === 'MATERIA:' || $norm === 'ASIGNATURA:')) {
                        $meta['area'] = $siguiente;
                    } elseif ($meta['seccion'] === null && ($norm === 'SECCION:' || str_contains($norm, 'ANO Y SECCION') || str_contains($norm, 'GRADO Y SECCION'))) {
                        $meta['seccion'] = $siguiente;
                    } elseif ($meta['cedula_docente'] === null && (str_contains($norm, 'CEDULA DOCENTE') || str_contains($norm, 'C.I. DOCENTE') || str_contains($norm, 'CI DOCENTE'))) {
                        $meta['cedula_docente'] = $siguiente;
                    }
                }
            }
        }

        // 1. Validar Cédula del Docente (si el archivo la trae)
        if ($meta['cedula_docente'] !== null) {
            $cedArchivo = $this->normalizarCedula($meta['cedula_docente']);
            $cedEsperada = $this->normalizarCedula((string) ($carga->docente?->persona?->numero_documento ?? ''));
            if ($cedArchivo !== '' && $cedEsperada !== '' && $cedArchivo !== $cedEsperada) {
                $nomDoc = $carga->docente?->nombre_completo ?? 'el docente seleccionado';
                throw new DomainException(
                    "Archivo rechazado por cédula de docente: el Excel corresponde a la C.I. {$meta['cedula_docente']}, pero la carga seleccionada pertenece a {$nomDoc} (C.I. {$carga->docente?->persona?->numero_documento})."
                );
            }
        }

        // 2. Validar Área de Formación / Materia (si el archivo la trae)
        if ($meta['area'] !== null) {
            $areaEsperada = $carga->tipo === TipoAsignacionNota::GrupoEstable
                ? (string) ($carga->grupoEstable?->nombre_grupo_estable ?? '')
                : (string) ($carga->areaFormacion?->nombre_area_formacion ?? '');

            $aArch = $this->normalizarEtiqueta($meta['area']);
            $aEsp = $this->normalizarEtiqueta($areaEsperada);

            if ($aArch !== '' && $aEsp !== '' && ! str_contains($aArch, $aEsp) && ! str_contains($aEsp, $aArch)) {
                throw new DomainException(
                    "Archivo rechazado por materia: el Excel corresponde a \"{$meta['area']}\", pero tienes seleccionada \"{$areaEsperada}\". Verifica el área de formación antes de importar."
                );
            }
        }

        // 3. Validar Año y Sección (si el archivo la trae y la carga es de sección)
        if ($meta['seccion'] !== null && $carga->gradoSeccion) {
            $secEsperada = trim(($carga->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion->seccion?->nombre ?? ''));
            $sArch = $this->normalizarEtiqueta($meta['seccion']);
            $sEsp = $this->normalizarEtiqueta($secEsperada);

            if ($sArch !== '' && $sEsp !== '' && $sArch !== $sEsp && ! str_contains($sArch, $sEsp) && ! str_contains($sEsp, $sArch)) {
                throw new DomainException(
                    "Archivo rechazado por sección: el Excel corresponde a \"{$meta['seccion']}\", pero seleccionaste \"{$secEsperada}\"."
                );
            }
        }
    }

    private function normalizarEtiqueta(string $texto): string
    {
        $limpio = preg_replace('/\[grupo estable\]/i', '', $texto) ?? $texto;
        $limpio = $this->sinAcentos(strtolower(trim($limpio)));

        return preg_replace('/[^a-z0-9]+/', '', $limpio) ?? '';
    }
}
