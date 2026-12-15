<?php

namespace App\Services;

use App\Enums\Dia;
use App\Models\AreaFormacion;
use App\Models\AreaFormacionPosicion;
use App\Models\Aula;
use App\Models\BloqueReservado;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionHorario;
use App\Models\DocenteIndisponibilidad;
use App\Models\Grado;
use App\Models\Seccion;
use App\Models\seccion_aula;

class ValidadorHorarioService
{
    /**
     * Valida si los datos del horario son lógicamente viables antes de ejecutar el generador.
     * Este servicio es estrictamente de solo lectura y no escribe en la base de datos.
     *
     * @param int $anio ID del año escolar
     * @param int|null $gradoId ID del grado específico a validar (null = todos)
     * @return array{errores: array, avisos: array, info: array}
     */
    public function validar(int $anio, ?int $gradoId = null): array
    {
        $errores = [];
        $avisos = [];
        $info = [];

        // 1. Configuración de horario y bloques reservados
        $config = app(\App\Services\ConfiguracionHorarioService::class)->actual();
        $numeroBloques = (int) $config->numero_bloques;
        $duracionBloqueMin = (int) ($config->duracion_bloque_min ?? 45);
        $totalDias = 5;
        $totalBloquesSemana = $totalDias * $numeroBloques;

        $reservados = BloqueReservado::where('anio_escolar_id', $anio)->get();
        $reservadosMap = [];
        foreach ($reservados as $r) {
            $diaVal = $r->dia instanceof Dia ? $r->dia->value : (int) $r->dia;
            $bloqueVal = (int) $r->bloque;
            if ($diaVal >= 1 && $diaVal <= 5 && $bloqueVal >= 1 && $bloqueVal <= $numeroBloques) {
                $reservadosMap[$diaVal . '_' . $bloqueVal] = true;
            }
        }
        $bloquesReservados = count($reservadosMap);
        $bloquesDisponibles = max(0, $totalBloquesSemana - $bloquesReservados);

        // 2. Cargar grados y secciones en el ámbito seleccionado
        $gradosQuery = Grado::where('status', true);
        if ($gradoId !== null) {
            $gradosQuery->where('id', $gradoId);
        }
        $grados = $gradosQuery->with([
            'gradoAreaFormacion' => fn($q) => $q->where('status', true)->with('area_formacion.aula')
        ])->get();

        $seccionesQuery = Seccion::where('status', true)->with(['grado', 'aulaFija.aula']);
        if ($gradoId !== null) {
            $seccionesQuery->where('grado_id', $gradoId);
        }
        $secciones = $seccionesQuery->get();

        // 3. Cargar asignaciones de carga académica (CargaAcademica)
        $cargasQuery = CargaAcademica::whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anio))->with([
            'docente.persona',
            'areaFormacion.aula',
            'gradoSeccion.seccion',
            'gradoSeccion.grado',
        ]);
        if ($gradoId !== null) {
            $cargasQuery->whereHas('gradoSeccion', fn($q) => $q->where('grado_id', $gradoId));
        }
        $cargasAcademicas = $cargasQuery->get();

        // 4. ÁREAS: Validar bloques_semanales (Errores y Avisos)
        $areasMap = [];
        foreach ($grados as $g) {
            foreach ($g->gradoAreaFormacion as $gaf) {
                if ($gaf->area_formacion && $gaf->area_formacion->status) {
                    $areasMap[$gaf->area_formacion->id] = $gaf->area_formacion;
                }
            }
        }
        foreach ($cargasAcademicas as $carga) {
            $af = $carga->areaFormacion;
            if ($af && $af->status) {
                $areasMap[$af->id] = $af;
            }
        }
        if (empty($areasMap) && $gradoId === null) {
            foreach (AreaFormacion::where('status', true)->get() as $af) {
                $areasMap[$af->id] = $af;
            }
        }

        $posicionesTodas = AreaFormacionPosicion::all();
        $posicionesPorArea = $posicionesTodas->groupBy('area_formacion_id');
        $posicionesIndex = [];
        foreach ($posicionesTodas as $pos) {
            $dVal = $pos->dia instanceof Dia ? $pos->dia->value : (int) $pos->dia;
            $gKey = $pos->grado_id ?? 'null';
            $posicionesIndex[$pos->area_formacion_id][$gKey][$dVal][(int) $pos->bloque] = $pos->tipo;
        }

        foreach ($areasMap as $area) {
            $bloques = $area->bloques_semanales;
            if ($bloques === null) {
                $avisos[] = [
                    'codigo' => 'area_bloques_nulos',
                    'mensaje' => "El área de formación '{$area->nombre_area_formacion}' tiene bloques semanales sin definir (null).",
                    'detalle' => "El generador no podrá programarla hasta que se configure su carga horaria semanal.",
                ];
            } elseif ($bloques > 5 || $bloques <= 0) {
                $errores[] = [
                    'codigo' => 'area_bloques_invalidos',
                    'mensaje' => "El área de formación '{$area->nombre_area_formacion}' tiene {$bloques} bloques semanales configurados.",
                    'detalle' => "Debe tener entre 1 y 5 bloques semanales (máximo 1 bloque por día lectivo).",
                ];
            } else {
                // M8 / P11: Validar si las posiciones prohibidas dejan menos días válidos que los bloques semanales
                $posArea = $posicionesPorArea->get($area->id, collect());
                if ($posArea->isNotEmpty()) {
                    $gradosAEvaluar = $gradoId !== null
                        ? collect([$gradoId])
                        : ($area->relationLoaded('grados') && $area->grados->isNotEmpty() ? $area->grados->pluck('id') : collect([null]));

                    if ($gradosAEvaluar->isEmpty()) {
                        $gradosAEvaluar = collect([null]);
                    }

                    $areaIdx = $posicionesIndex[$area->id] ?? [];

                    foreach ($gradosAEvaluar as $gId) {
                        $diasValidos = 0;

                        for ($dia = 1; $dia <= $totalDias; $dia++) {
                            $tieneBloqueLibre = false;

                            for ($bloque = 1; $bloque <= $numeroBloques; $bloque++) {
                                if (isset($reservadosMap[$dia . '_' . $bloque])) {
                                    continue;
                                }

                                $tipoRegla = ($gId !== null ? ($areaIdx[$gId][$dia][$bloque] ?? null) : null)
                                    ?? ($areaIdx['null'][$dia][$bloque] ?? null);

                                if ($tipoRegla !== 'prohibido') {
                                    $tieneBloqueLibre = true;
                                    break;
                                }
                            }

                            if ($tieneBloqueLibre) {
                                $diasValidos++;
                            }
                        }

                        if ($diasValidos < $bloques) {
                            $gradoSufijo = '';
                            if ($gId !== null) {
                                $gradoObj = $grados->firstWhere('id', $gId);
                                if ($gradoObj) {
                                    $gradoSufijo = " en {$gradoObj->numero_grado}° año";
                                }
                            }

                            $avisos[] = [
                                'codigo' => 'area_posiciones_insuficientes',
                                'mensaje' => "El área de formación '{$area->nombre_area_formacion}'{$gradoSufijo} requiere {$bloques} bloques semanales pero solo tiene {$diasValidos} día(s) válidos (imposible de cumplir).",
                                'detalle' => "Las restricciones de posición prohibida dejan menos días disponibles que los bloques requeridos para esta materia.",
                            ];
                            break;
                        }
                    }
                }
            }
        }

        // 5. SECCIONES: Validar aula regular, capacidad, exceso de bloques, huecos y áreas sin docente
        $pensumVigenteId = \App\Models\Pensum::whereNull('anio_fin')
            ->where('status', true)
            ->orderByDesc('anio_inicio')
            ->value('id');

        $cargasPorSeccion = $cargasAcademicas->groupBy(fn($c) => $c->gradoSeccion?->seccion_id);

        foreach ($secciones as $seccion) {
            $gradoNombre = $seccion->grado ? "{$seccion->grado->numero_grado}° año" : "Grado {$seccion->grado_id}";
            $cargasSeccion = $cargasPorSeccion->get($seccion->id, collect());

            // A) Validación de Aula Regular asignada y capacidad
            $seccionAula = $seccion->aulaFija;
            $aulaRegular = $seccionAula?->aula;

            if (!$seccionAula || !$aulaRegular || !$aulaRegular->status) {
                $errores[] = [
                    'codigo' => 'seccion_sin_aula_regular',
                    'grupo' => "{$gradoNombre}, Sección {$seccion->nombre}",
                    'seccion' => $seccion->nombre,
                    'grado' => $gradoNombre,
                    'materia' => null,
                    'mensaje' => "La sección {$seccion->nombre} ({$gradoNombre}) no tiene un aula regular asignada o activa.",
                    'detalle' => "Debe asignar un aula regular activa a la sección en la configuración de secciones y aulas.",
                ];
            } elseif ($seccion->cantidad_actual > $aulaRegular->capacidad_maxima) {
                $errores[] = [
                    'codigo' => 'seccion_supera_capacidad_aula',
                    'grupo' => "{$gradoNombre}, Sección {$seccion->nombre}",
                    'seccion' => $seccion->nombre,
                    'grado' => $gradoNombre,
                    'materia' => null,
                    'mensaje' => "La sección {$seccion->nombre} ({$gradoNombre}) tiene {$seccion->cantidad_actual} estudiantes, superando la capacidad máxima de {$aulaRegular->capacidad_maxima} del aula '{$aulaRegular->nombre_aula}'.",
                    'detalle' => "La matrícula actual excede la capacidad física del aula regular asignada.",
                ];
            }

            // B) Validación de áreas curriculares de la sección vs docente asignado
            $gradoDeSeccion = $grados->firstWhere('id', $seccion->grado_id);
            $todasMateriasGrado = $gradoDeSeccion?->gradoAreaFormacion ?? collect();
            $pensumSeccionId = $seccion->pensum_id ?? $pensumVigenteId;
            $materiasRequeridas = $pensumSeccionId
                ? $todasMateriasGrado->where('pensum_id', $pensumSeccionId)
                : $todasMateriasGrado;
            if ($materiasRequeridas->isEmpty()) {
                $materiasRequeridas = $todasMateriasGrado;
            }
            $areasPermitidasIds = $materiasRequeridas->pluck('area_formacion_id')->filter()->unique()->all();

            if ($materiasRequeridas->isNotEmpty()) {
                foreach ($materiasRequeridas as $gaf) {
                    $afCurricular = $gaf->area_formacion;
                    if (!$afCurricular || !$afCurricular->status) {
                        continue;
                    }

                    $cargaMateria = $cargasSeccion->firstWhere('area_formacion_id', $afCurricular->id);
                    $docente = $cargaMateria?->docente;
                    if (!$cargaMateria || !$docente || !$docente->status) {
                        $errores[] = [
                            'codigo' => 'area_sin_docente',
                            'grupo' => "{$gradoNombre}, Sección {$seccion->nombre}",
                            'seccion' => $seccion->nombre,
                            'grado' => $gradoNombre,
                            'materia' => $afCurricular->nombre_area_formacion,
                            'mensaje' => "El área '{$afCurricular->nombre_area_formacion}' en la sección {$seccion->nombre} ({$gradoNombre}) no tiene docente asignado.",
                            'detalle' => "Debe asignar un docente activo en Carga Académica para esta sección y área de formación.",
                        ];
                    }
                }
            } else {
                foreach ($cargasSeccion as $carga) {
                    $docente = $carga->docente;
                    $af = $carga->areaFormacion;
                    $nombreMateria = $af?->nombre_area_formacion ?? 'Materia';
                    if (!$docente || !$docente->status) {
                        $errores[] = [
                            'codigo' => 'area_sin_docente',
                            'grupo' => "{$gradoNombre}, Sección {$seccion->nombre}",
                            'seccion' => $seccion->nombre,
                            'grado' => $gradoNombre,
                            'materia' => $nombreMateria,
                            'mensaje' => "El área '{$nombreMateria}' en la sección {$seccion->nombre} ({$gradoNombre}) no tiene docente asignado.",
                            'detalle' => "Debe asignar un docente activo en Carga Académica para esta sección y área de formación.",
                        ];
                    }
                }
            }

            // C) Suma de bloques de las áreas de la sección
            $areasSeccionUnicas = [];
            foreach ($cargasSeccion as $carga) {
                $af = $carga->areaFormacion;
                if ($af && $af->status && (empty($areasPermitidasIds) || in_array($af->id, $areasPermitidasIds, true))) {
                    $areasSeccionUnicas[$af->id] = (int) ($af->bloques_semanales ?? 0);
                }
            }
            $sumaBloquesSeccion = array_sum($areasSeccionUnicas);

            if ($sumaBloquesSeccion > $bloquesDisponibles) {
                $errores[] = [
                    'codigo' => 'seccion_exceso_bloques',
                    'grupo' => "{$gradoNombre}, Sección {$seccion->nombre}",
                    'seccion' => $seccion->nombre,
                    'grado' => $gradoNombre,
                    'materia' => null,
                    'mensaje' => "La sección {$seccion->nombre} ({$gradoNombre}) requiere {$sumaBloquesSeccion} bloques semanales, superando los {$bloquesDisponibles} disponibles.",
                    'detalle' => "Capacidad semanal: {$totalBloquesSemana} bloques menos {$bloquesReservados} bloques reservados institucionalmente.",
                ];
            } elseif ($sumaBloquesSeccion > 0 && $sumaBloquesSeccion < $bloquesDisponibles) {
                $huecos = $bloquesDisponibles - $sumaBloquesSeccion;
                $avisos[] = [
                    'codigo' => 'seccion_con_huecos',
                    'mensaje' => "La sección {$seccion->nombre} ({$gradoNombre}) tiene {$sumaBloquesSeccion} bloques asignados de {$bloquesDisponibles} disponibles ({$huecos} huecos libres).",
                    'detalle' => "Quedarán {$huecos} bloques sin actividad académica durante la semana para esta sección.",
                ];
            }
        }

        // 6. DOCENTES: Validar bloques requeridos > 18, espacios libres y saturación (<10%)
        $docentesData = [];
        foreach ($cargasAcademicas as $carga) {
            $docente = $carga->docente;
            if (!$docente || !$docente->status) {
                continue;
            }
            $af = $carga->areaFormacion;
            $bloques = $af ? (int) ($af->bloques_semanales ?? 0) : 0;

            if (!isset($docentesData[$docente->id])) {
                $persona = $docente->persona;
                $rawNombre = $docente->nombre_completo 
                    ?: trim(($persona?->primer_nombre ?? '') . ' ' . ($persona?->primer_apellido ?? ''));
                $nombreDocente = preg_replace('/\s+/', ' ', trim($rawNombre));
                if (empty($nombreDocente)) {
                    $nombreDocente = "Docente ID {$docente->id}";
                }

                $docentesData[$docente->id] = [
                    'docente' => $docente,
                    'nombre' => $nombreDocente,
                    'horas_academicas' => (int) ($docente->horas_academicas ?? 36),
                    'bloques_requeridos' => 0,
                ];
            }
            $docentesData[$docente->id]['bloques_requeridos'] += $bloques;
        }

        $docentesIds = array_keys($docentesData);
        $indisponibilidades = DocenteIndisponibilidad::whereIn('docente_id', $docentesIds)
            ->where('anio_escolar_id', $anio)
            ->where('estado', 'aprobada')
            ->where('tipo', 'prohibido')
            ->get()
            ->groupBy('docente_id');

        foreach ($docentesData as $docId => $dData) {
            $bloquesReq = $dData['bloques_requeridos'];
            $nombreDoc = $dData['nombre'];

            // A) Tope legal / institucional de bloques
            $topeLegalDocente = ($duracionBloqueMin <= 50)
                ? min((int) ($dData['horas_academicas'] ?? 36), $totalBloquesSemana)
                : 18;

            if ($bloquesReq > $topeLegalDocente) {
                $errores[] = [
                    'codigo' => 'docente_excede_maximo_bloques',
                    'mensaje' => "El docente {$nombreDoc} tiene asignados {$bloquesReq} bloques semanales, superando el límite institucional de {$topeLegalDocente} bloques.",
                    'detalle' => "El máximo legal permitido por docente es de {$topeLegalDocente} bloques por semana según su contratación ({$dData['horas_academicas']} horas académicas).",
                ];
            }

            // B) Calcular espacios libres (restando indisponibilidad y reservados)
            $celdasBloqueadas = $reservadosMap;
            $indisDocente = $indisponibilidades->get($docId, collect());
            foreach ($indisDocente as $ind) {
                $d = $ind->dia instanceof Dia ? $ind->dia->value : (int) $ind->dia;
                $b = (int) $ind->bloque;
                if ($d >= 1 && $d <= 5 && $b >= 1 && $b <= $numeroBloques) {
                    $celdasBloqueadas[$d . '_' . $b] = true;
                }
            }

            $corteManana = $config->bloqueFinMananaEfectivo();
            $tipoJornada = $dData['docente']->tipo_jornada ?? 'completo';
            if ($tipoJornada === 'parcial_manana') {
                for ($d = 1; $d <= $totalDias; $d++) {
                    for ($b = $corteManana + 1; $b <= $numeroBloques; $b++) {
                        $celdasBloqueadas[$d . '_' . $b] = true;
                    }
                }
            } elseif ($tipoJornada === 'parcial_tarde') {
                for ($d = 1; $d <= $totalDias; $d++) {
                    for ($b = 1; $b <= min($corteManana, $numeroBloques); $b++) {
                        $celdasBloqueadas[$d . '_' . $b] = true;
                    }
                }
            }

            $espaciosLibres = max(0, $totalBloquesSemana - count($celdasBloqueadas));

            if ($bloquesReq > $espaciosLibres) {
                $errores[] = [
                    'codigo' => 'docente_sin_espacios_suficientes',
                    'mensaje' => "El docente {$nombreDoc} requiere {$bloquesReq} bloques pero solo dispone de {$espaciosLibres} espacios libres en la semana.",
                    'detalle' => "De {$totalBloquesSemana} bloques semanales posibles, tiene " . count($celdasBloqueadas) . " bloqueados por indisponibilidad y reservas institucionales.",
                ];
            }

            // C) Aviso: Docente con menos del 10% de margen de carga (casi saturado)
            $maxBloquesHoras = ($duracionBloqueMin <= 50)
                ? min((int) ($dData['horas_academicas'] ?? 36), $totalBloquesSemana)
                : min(intdiv($dData['horas_academicas'], 2), 18);
            $topeEfectivo = min($maxBloquesHoras, $espaciosLibres);

            if ($bloquesReq > 0 && $bloquesReq <= $topeEfectivo && $topeEfectivo > 0) {
                $margen = $topeEfectivo - $bloquesReq;
                if (($margen / $topeEfectivo) < 0.10) {
                    $porcentaje = round(($bloquesReq / $topeEfectivo) * 100);
                    $avisos[] = [
                        'codigo' => 'docente_casi_saturado',
                        'mensaje' => "El docente {$nombreDoc} se encuentra al {$porcentaje}% de su capacidad máxima ({$bloquesReq}/{$topeEfectivo} bloques, margen menor al 10%).",
                        'detalle' => "Tiene solo {$margen} bloque(s) de margen libre, lo que reduce la flexibilidad para resolver colisiones horarias.",
                    ];
                }
            }
        }

        // 7. AULAS ESPECIALIZADAS: Demanda vs Oferta
        $demandaAulasEspeciales = [];
        foreach ($cargasAcademicas as $carga) {
            $af = $carga->areaFormacion;
            if (!$af || !$af->status) {
                continue;
            }
            $aula = $af->aula;
            if ($aula && !Aula::esTipoRegular($aula->tipo_aula)) {
                $tipo = trim($aula->tipo_aula);
                $demandaAulasEspeciales[$tipo] = ($demandaAulasEspeciales[$tipo] ?? 0) + (int) ($af->bloques_semanales ?? 0);
            }
        }

        if (!empty($demandaAulasEspeciales)) {
            $conteosAulasPorTipo = Aula::whereIn('tipo_aula', array_keys($demandaAulasEspeciales))
                ->where('status', true)
                ->selectRaw('tipo_aula, COUNT(*) as total')
                ->groupBy('tipo_aula')
                ->pluck('total', 'tipo_aula');
        } else {
            $conteosAulasPorTipo = collect();
        }

        foreach ($demandaAulasEspeciales as $tipoAula => $demanda) {
            $aulasActivas = (int) ($conteosAulasPorTipo->get($tipoAula, 0));
            $oferta = $bloquesDisponibles * $aulasActivas;

            if ($demanda > $oferta) {
                $errores[] = [
                    'codigo' => 'demanda_aula_especializada_excedida',
                    'mensaje' => "La demanda del tipo de aula '{$tipoAula}' ({$demanda} bloques) supera la oferta disponible ({$oferta} bloques).",
                    'detalle' => "Hay {$aulasActivas} aula(s) activa(s) de tipo '{$tipoAula}' que ofrecen {$bloquesDisponibles} bloques útiles cada una (total {$oferta} bloques).",
                ];
            }
        }

        // 7b. Validar sesiones dobles consecutivas en asignaciones ya guardadas (sin cruzar receso)
        $recesosBloques = $config->relationLoaded('recesos')
            ? $config->recesos->pluck('despues_de_bloque')->map(fn ($b) => (int) $b)->all()
            : $config->recesos()->pluck('despues_de_bloque')->map(fn ($b) => (int) $b)->all();

        $asignacionesExistentes = \App\Models\HorarioAsignacion::where('anio_escolar_id', $anio)
            ->with('cargaAcademica.areaFormacion')
            ->get()
            ->groupBy(fn ($a) => $a->carga_academica_id . '_' . ($a->dia instanceof Dia ? $a->dia->value : (int) $a->dia));

        foreach ($asignacionesExistentes as $grupo) {
            if ($grupo->count() < 2) {
                continue;
            }
            $bloquesOrdenados = $grupo->pluck('bloque')->map(fn ($b) => (int) $b)->sort()->values()->all();
            for ($i = 0; $i < count($bloquesOrdenados) - 1; $i++) {
                $b1 = $bloquesOrdenados[$i];
                $b2 = $bloquesOrdenados[$i + 1];
                if ($b2 !== $b1 + 1 || in_array($b1, $recesosBloques, true)) {
                    $areaNom = $grupo->first()->cargaAcademica?->areaFormacion?->nombre_area_formacion ?? 'Área';
                    $errores[] = [
                        'codigo' => 'sesion_doble_no_consecutiva',
                        'mensaje' => "La sesión doble de {$areaNom} (bloques {$b1} y {$b2}) no es consecutiva o cruza un receso.",
                        'detalle' => 'Las sesiones de 90 min deben ocupar 2 bloques consecutivos del mismo día sin cruzar un receso.',
                    ];
                    break;
                }
            }
        }

        // 8. INFO: Resúmenes de carga
        $totalDocentes = count($docentesData);
        $info[] = [
            'codigo' => 'resumen_carga_docentes',
            'mensaje' => "Resumen de carga docente: {$totalDocentes} docente(s) analizados.",
            'detalle' => $totalDocentes > 0
                ? collect($docentesData)->map(fn($d) => "{$d['nombre']}: {$d['bloques_requeridos']} bloques")->implode('; ')
                : "No se encontraron docentes asignados en este ámbito.",
        ];

        $totalSecciones = $secciones->count();
        $info[] = [
            'codigo' => 'resumen_carga_secciones',
            'mensaje' => "Resumen de carga por sección: {$totalSecciones} sección(es) analizadas.",
            'detalle' => $totalSecciones > 0
                ? $secciones->map(function ($s) use ($cargasPorSeccion, $bloquesDisponibles) {
                    $cargas = $cargasPorSeccion->get($s->id, collect());
                    $areasUnicas = [];
                    foreach ($cargas as $c) {
                        $af = $c->areaFormacion;
                        if ($af && $af->status) {
                            $areasUnicas[$af->id] = (int) ($af->bloques_semanales ?? 0);
                        }
                    }
                    $bSum = array_sum($areasUnicas);
                    return "{$s->nombre}: {$bSum}/{$bloquesDisponibles} bloques";
                })->implode('; ')
                : "No se encontraron secciones en este ámbito.",
        ];

        return [
            'errores' => $errores,
            'avisos' => $avisos,
            'info' => $info,
        ];
    }
}
