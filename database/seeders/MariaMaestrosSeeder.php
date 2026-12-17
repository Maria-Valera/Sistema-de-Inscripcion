<?php

namespace Database\Seeders;

use App\Enums\AccionHistorial;
use App\Enums\CategoriaDia;
use App\Enums\EstadoCalendario;
use App\Enums\EstadoCarga;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
use App\Enums\ReglaRedondeo;
use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\CalendarioAcademico;
use App\Models\CalendarioDia;
use App\Models\Calificacion;
use App\Models\CalificacionHistorial;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\Docente;
use App\Models\EscalaLiteral;
use App\Models\Genero;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\GrupoEstable;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\Localidad;
use App\Models\NotaLapso;
use App\Models\NotaLapsoHistorial;
use App\Models\NotaMateriaPendiente;
use App\Models\Persona;
use App\Models\Seccion;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\Notas\AlertaRendimientoService;
use App\Services\Notas\PromocionAnualService;
use App\Services\Notas\ReparacionService;
use App\Services\Notas\CargaNotasService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

// Datos completos de María: calendario con feriados, configuración con meses de momentos,
// 3 lapsos × 4 cortes, 7 materias numéricas + Orientación y Convivencia + Grupo Estable Ajedrez (Carolina Ramos),
// alertas (grupal e individual), materia pendiente y año anterior con 3 lapsos cerrados.
class MariaMaestrosSeeder extends Seeder
{
    /** Las 7 áreas numéricas clásicas de 1er Año (exactas de AreaFormacionSeeder). */
    private const AREAS_NUMERICAS = [
        'Castellano',
        'Inglés y otras lenguas extranjeras',
        'Matemáticas',
        'Educación Física',
        'Arte y Patrimonio',
        'Ciencias Naturales',
        'Geografía, Historia y Ciudadanía',
    ];

    public function run(): void
    {
        $anio = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])
            ->orderByDesc('inicio_anio_escolar')
            ->first()
            ?? AnioEscolar::orderByDesc('inicio_anio_escolar')->first();

        if (! $anio) {
            $this->command?->warn('[MariaMaestrosSeeder] No hay años escolares. Se omite.');
            return;
        }

        // M1 y M2. Calendario del año activo con feriados nacionales
        $calendario = CalendarioAcademico::updateOrCreate(
            ['anio_escolar_id' => $anio->id],
            ['estado' => EstadoCalendario::Confirmado, 'fecha_confirmacion' => now()]
        );

        $feriados = 0;
        foreach ($this->feriadosNacionales($anio->inicio_anio_escolar, $anio->cierre_anio_escolar) as $fecha => $nombre) {
            CalendarioDia::updateOrCreate(
                ['calendario_id' => $calendario->id, 'fecha' => $fecha, 'texto_extraido' => $nombre],
                [
                    'categoria' => CategoriaDia::NoLaborable,
                    'es_efemeride' => false,
                    'aplica_personal' => true,
                    'aplica_estudiantes' => true,
                    'color' => CalendarioDia::determinarColor(true, true, true, false, null),
                ]
            );
            $feriados++;
        }

        // M3. Configuración de evaluación del año activo (con meses configurables de momentos pedagógicos)
        ConfiguracionEvaluacion::updateOrCreate(
            ['anio_escolar_id' => $anio->id],
            [
                'nota_minima' => 1,
                'nota_maxima' => 20,
                'nota_aprobatoria' => 10,
                'regla_redondeo' => ReglaRedondeo::HalfUp,
                'porcentaje_alerta_reprobados' => 30.00,
                'max_lapsos' => 3,
                'momentos_quedada' => 4,
                'mes_momento_1' => 11, // Noviembre
                'mes_momento_2' => 1,  // Enero
                'mes_momento_3' => 2,  // Febrero
                'mes_momento_4' => 7,  // Julio
                'max_areas_pendientes' => 2,
            ]
        );

        $this->asegurarEscalaLiteral($anio->id);

        // M4 y M5. 3 lapsos iguales × 4 cortes iguales (20 pts c/u, total 80 pts)
        $numLapsos = 3;
        $numCortes = Corte::CANTIDAD_POR_DEFECTO;
        $inicio = $anio->inicio_anio_escolar->copy();
        $fin = $anio->cierre_anio_escolar->copy();
        $diasPorLapso = intdiv($inicio->diffInDays($fin) + 1, $numLapsos);

        for ($n = 1; $n <= $numLapsos; $n++) {
            $inicioLapso = $inicio->copy()->addDays(($n - 1) * $diasPorLapso);
            $finLapso = $n === $numLapsos ? $fin->copy() : $inicioLapso->copy()->addDays($diasPorLapso - 1);

            $lapso = Lapso::updateOrCreate(
                ['anio_escolar_id' => $anio->id, 'numero' => $n],
                [
                    'calendario_academico_id' => $calendario->id,
                    'nombre' => "Lapso {$n}",
                    'fecha_inicio' => $inicioLapso,
                    'fecha_fin' => $finLapso,
                    'fecha_limite_carga' => $finLapso->copy()->endOfDay(),
                    'estado' => EstadoLapso::Planificado,
                ]
            );

            $diasLapso = $lapso->fecha_inicio->diffInDays($lapso->fecha_fin) + 1;
            $diasPorCorte = intdiv($diasLapso, $numCortes);

            for ($c = 1; $c <= $numCortes; $c++) {
                $inicioCorte = $lapso->fecha_inicio->copy()->addDays(($c - 1) * $diasPorCorte);
                $finCorte = $c === $numCortes ? $lapso->fecha_fin->copy() : $inicioCorte->copy()->addDays($diasPorCorte - 1);

                Corte::updateOrCreate(
                    ['lapso_id' => $lapso->id, 'numero' => $c],
                    [
                        'nombre' => "Corte {$c}",
                        'peso_lapso' => Corte::PUNTOS_POR_DEFECTO,
                        'nota_minima_corte' => 10.00,
                        'fecha_inicio' => $inicioCorte,
                        'fecha_fin' => $finCorte,
                        'fecha_limite_carga' => $finCorte->copy()->endOfDay(),
                        'estado' => EstadoCorte::Planificado,
                    ]
                );
            }
        }

        $this->sembrarAnioActivoCompleto($anio, $calendario);
        $this->sembrarAnioAnteriorTresLapsosCerrados($anio);

        $this->command?->info("[MariaMaestrosSeeder] Año {$anio->id}: {$feriados} feriados, configuración, 3 lapsos × 4 cortes, 7 materias numéricas, Orientación y Convivencia, Grupo Estable Ajedrez (Carolina Ramos), alertas, materia pendiente y año anterior con 3 lapsos cerrados.");
    }

    /**
     * Siembra el año escolar ACTIVO (2026-2027):
     * - Lapso 1 Abierto: Cortes 1, 2 y 3 Cerrados con notas congeladas + Corte 4 Abierto listo para cargar notas.
     * - Las 7 áreas numéricas de 1er Año A + Orientación y Convivencia (literal) + Grupo Estable Ajedrez (Carolina Ramos).
     * - Alertas de rendimiento: grupal (>= 30% en Corte 1 Matemáticas) e individual (>= 2 cortes reprobados).
     * - Materia pendiente: 1 caso aprobado en 1° momento (10, *, *, *) y 1 caso reprobado en 4 momentos (5, 7, 1, 1).
     */
    private function sembrarAnioActivoCompleto(AnioEscolar $anio, CalendarioAcademico $calendario): void
    {
        $usuario = User::first();
        if (! $usuario) {
            return;
        }

        $lapso1 = Lapso::where('anio_escolar_id', $anio->id)->where('numero', 1)->first();
        if (! $lapso1) {
            return;
        }

        $cortes = $lapso1->cortes()->orderBy('numero')->get()->keyBy('numero');
        if ($cortes->count() < 4) {
            return;
        }

        // Mantener Lapso 1 Abierto con fecha límite vigente al menos 7 días en el futuro (para pruebas en vivo)
        $limiteSeguro = now()->addDays(7)->endOfDay();
        $lapso1->update([
            'estado' => EstadoLapso::Abierto,
            'fecha_limite_carga' => $lapso1->fecha_limite_carga->lt($limiteSeguro) ? $limiteSeguro : $lapso1->fecha_limite_carga,
        ]);

        // Cortes 1, 2 y 3 Cerrados; Corte 4 Abierto con fecha límite vigente
        foreach ([1, 2, 3] as $numC) {
            $cortes[$numC]->update([
                'estado' => EstadoCorte::Cerrado,
                'abierto_por_id' => $usuario->id,
                'abierto_at' => now()->subDays(30 - ($numC * 5)),
                'cerrado_por_id' => $usuario->id,
                'cerrado_at' => now()->subDays(20 - ($numC * 5)),
            ]);
        }

        $cortes[4]->update([
            'estado' => EstadoCorte::Abierto,
            'abierto_por_id' => $usuario->id,
            'abierto_at' => now(),
            'cerrado_por_id' => null,
            'cerrado_at' => null,
            'fecha_limite_carga' => $cortes[4]->fecha_limite_carga->lt($limiteSeguro) ? $limiteSeguro : $cortes[4]->fecha_limite_carga,
        ]);

        [$grado1, $seccionA, $gsPrincipal] = $this->obtenerSeccionPrincipal();
        if (! $gsPrincipal) {
            return;
        }

        $docenteDefault = Docente::first();
        if (! $docenteDefault) {
            return;
        }

        $carolinaRamos = $this->obtenerCarolinaRamos($docenteDefault);

        // Asegurar al menos 5 estudiantes inscritos activos en 1er Año A del año activo
        $inscripciones = $this->asegurarEstudiantesEnSeccion($anio->id, $grado1->id, $seccionA->id, 5);
        if ($inscripciones->isEmpty()) {
            return;
        }

        // Asegurar las 7 cargas numéricas de 1er Año A (Castellano asignada a Carolina Ramos para probar rol Docente completo)
        $cargasNumericas = $this->asegurarCargasNumericas($calendario->id, $gsPrincipal->id, $docenteDefault->id);
        if (isset($cargasNumericas['Castellano'])) {
            $cargasNumericas['Castellano']->update(['docente_id' => $carolinaRamos->id]);
        }

        // Asegurar Orientación y Convivencia (literal) en 1er Año A y estudiantes activos en todas las secciones de Carolina Ramos
        $cargaOyc = $this->asegurarCargaOyc($calendario->id, $gsPrincipal->id, $carolinaRamos->id);
        $this->asegurarEstudiantesEnCargasDeDocente($anio->id, $calendario->id, $carolinaRamos->id);

        // Asegurar Grupo Estable "Ajedrez" asignado a Carolina Ramos (visible en Carga de Notas)
        $cargaAjedrez = $this->asegurarCargaGrupoEstable($calendario->id, $carolinaRamos->id, 'Ajedrez');

        // Cargar notas enteras e inasistencias opcionales en Cortes 1, 2 y 3 (Cerrados) para las 7 materias numéricas
        $alertaService = new AlertaRendimientoService();

        // Notas de ejemplo por materia (5 estudiantes × 3 cortes cerrados)
        $notasPorMateria = [
            // Castellano (Carolina Ramos): incluye aplazados en Corte 1 y Corte 2 para pruebas con rol Docente
            'Castellano' => [
                [8, 7, 11],
                [9, 14, 15],
                [12, 13, 12],
                [17, 18, 16],
                [11, 12, 13],
            ],
            // Matemáticas: 3 de 5 reprobados en Corte 1 (60% >= 30%) y Est 1 y Est 2 reprueban Corte 1 y Corte 2 -> ambas alertas TM5
            'Matemáticas' => [
                [7, 8, 11],
                [6, 9, 8],
                [8, 12, 13],
                [15, 16, 14],
                [14, 15, 16],
            ],
            'Inglés y otras lenguas extranjeras' => [
                [14, 15, 13],
                [12, 13, 14],
                [16, 17, 15],
                [11, 12, 10],
                [18, 17, 19],
            ],
            'Educación Física' => [
                [16, 17, 18],
                [15, 16, 15],
                [14, 15, 16],
                [19, 18, 19],
                [17, 16, 17],
            ],
            'Arte y Patrimonio' => [
                [12, 14, 13],
                [15, 15, 16],
                [13, 12, 14],
                [16, 17, 15],
                [14, 13, 15],
            ],
            'Ciencias Naturales' => [
                [11, 12, 13],
                [14, 13, 15],
                [10, 11, 12],
                [16, 15, 17],
                [13, 14, 12],
            ],
            'Geografía, Historia y Ciudadanía' => [
                [13, 13, 14],
                [15, 14, 16],
                [12, 11, 13],
                [17, 16, 18],
                [14, 15, 13],
            ],
        ];

        $clasesPorArea = [
            'Castellano' => 10,
            'Matemáticas' => 12,
            'Inglés y otras lenguas extranjeras' => 10,
            'Educación Física' => 8,
            'Arte y Patrimonio' => 8,
            'Ciencias Naturales' => 10,
            'Geografía, Historia y Ciudadanía' => 10,
        ];

        foreach ($cargasNumericas as $nombreArea => $carga) {
            $clasesArea = $clasesPorArea[$nombreArea] ?? 10;

            CargaLapso::updateOrCreate(
                ['carga_academica_id' => $carga->id, 'lapso_id' => $lapso1->id],
                [
                    'estado' => EstadoCarga::EnCarga,
                    'clases_impartidas' => $clasesArea,
                ]
            );

            $matriz = $notasPorMateria[$nombreArea] ?? [[14, 15, 13]];
            foreach ($inscripciones->values() as $idxEst => $inscripcion) {
                $filaNotas = $matriz[$idxEst % count($matriz)];
                foreach ([1, 2, 3] as $numCorte) {
                    $notaVal = $filaNotas[$numCorte - 1];
                    // Est 0: 2 inasistencias en Corte 2 (20%); Est 1: 1 en C1 + 2 en C2 = 3 (30%); Est 2..4: sin inasistencias (null)
                    $inasCorte = match (true) {
                        $idxEst === 0 && $numCorte === 2 => 2,
                        $idxEst === 1 && $numCorte === 1 => 1,
                        $idxEst === 1 && $numCorte === 2 => 2,
                        default => null,
                    };

                    $cn = CorteNota::updateOrCreate(
                        [
                            'carga_academica_id' => $carga->id,
                            'corte_id' => $cortes[$numCorte]->id,
                            'inscripcion_id' => $inscripcion->id,
                        ],
                        [
                            'lapso_id' => $lapso1->id,
                            'nota_corte' => $notaVal,
                            'inasistencias' => $inasCorte,
                            'observacion' => "Corte {$numCorte} (seeder).",
                            'cargado_por_id' => $usuario->id,
                            'cargado_at' => now(),
                            'calculado_at' => now(),
                        ]
                    );

                    if (! CalificacionHistorial::where('corte_nota_id', $cn->id)->exists()) {
                        CalificacionHistorial::create([
                            'corte_nota_id' => $cn->id,
                            'accion' => AccionHistorial::Creacion,
                            'nota_anterior' => null,
                            'nota_nueva' => $notaVal,
                            'motivo' => "Carga inicial Corte {$numCorte} (seeder)",
                            'user_id' => $usuario->id,
                            'ip_address' => '127.0.0.1',
                            'created_at' => now(),
                        ]);
                    }
                }
            }

            // Evaluar alertas en los cortes cerrados (dispara ambos tipos en Matemáticas)
            foreach ([1, 2, 3] as $numCorte) {
                $alertaService->evaluarCorte($carga, $cortes[$numCorte]);
            }
        }

        // Calificaciones cualitativas (A-E) en Lapso 1 para Orientación y Convivencia + Grupo Estable Ajedrez
        $letrasOyc = ['A', 'B', 'B', 'A', 'C'];
        $letrasAjedrez = ['D', 'C', 'B', 'A', 'C'];
        $mapaValorLetra = ['A' => 20, 'B' => 18, 'C' => 15, 'D' => 11, 'E' => 9];

        foreach ([[$cargaOyc, $letrasOyc, 6], [$cargaAjedrez, $letrasAjedrez, 5]] as [$cargaCual, $letras, $clasesCual]) {
            if (! $cargaCual) {
                continue;
            }
            CargaLapso::updateOrCreate(
                ['carga_academica_id' => $cargaCual->id, 'lapso_id' => $lapso1->id],
                [
                    'estado' => EstadoCarga::EnCarga,
                    'clases_impartidas' => $clasesCual,
                ]
            );

            foreach ($inscripciones->values() as $idxEst => $inscripcion) {
                $letra = $letras[$idxEst % count($letras)];
                $valRep = $mapaValorLetra[$letra];
                // Est 0 tiene 1 inasistencia (20% en Ajedrez); los demás sin inasistencias (porcentaje null)
                $inasCual = $idxEst === 0 ? 1 : 0;
                $porcCual = CargaNotasService::calcularPorcentajeInasistencias($inasCual, $clasesCual);

                $calif = Calificacion::updateOrCreate(
                    [
                        'carga_academica_id' => $cargaCual->id,
                        'lapso_id' => $lapso1->id,
                        'inscripcion_id' => $inscripcion->id,
                    ],
                    [
                        'literal' => $letra,
                        'nota' => $valRep,
                        'nota_calculada' => $valRep,
                        'inasistencias' => $inasCual,
                        'porcentaje_inasistencias' => $porcCual,
                        'observacion' => 'Calificación cualitativa Lapso 1 (seeder).',
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => now(),
                    ]
                );

                if (! CalificacionHistorial::where('calificacion_id', $calif->id)->exists()) {
                    CalificacionHistorial::create([
                        'calificacion_id' => $calif->id,
                        'accion' => AccionHistorial::Creacion,
                        'nota_anterior' => null,
                        'nota_nueva' => $valRep,
                        'literal_anterior' => null,
                        'literal_nueva' => $letra,
                        'motivo' => 'Carga inicial cualitativa (seeder)',
                        'user_id' => $usuario->id,
                        'ip_address' => '127.0.0.1',
                        'created_at' => now(),
                    ]);
                }
            }
        }

        // Materia pendiente (2 casos demostrativos con grado de origen del año pasado)
        $this->sembrarMateriaPendienteDemo($anio, $grado1, $inscripciones, $cargasNumericas, $usuario);
    }

    /**
     * Siembra 2 casos completos de materia pendiente en el año activo:
     * - Caso 1: Aprobada en el 1° momento (10) -> los momentos 2, 3 y 4 se muestran con '*' (Promovida).
     * - Caso 2: Reprobada tras 4 momentos (05, 07, 01, 01) -> sin promediar, estado 'reprobada' (Repite año).
     */
    private function sembrarMateriaPendienteDemo(
        AnioEscolar $anio,
        Grado $grado1,
        $inscripciones1erAnio,
        array $cargasNumericas,
        User $usuario
    ): void {
        // Buscar un estudiante de 2do o 3er Año si existe para mostrar "Pendiente de 1er/2do Año"; si no, usar los de 1er Año
        // Limpiar cualquier materia pendiente inconsistente asignada previamente a estudiantes de 1er Año
        NotaMateriaPendiente::whereHas('inscripcion', fn ($q) => $q->where('anio_escolar_id', $anio->id)->where('grado_id', $grado1->id))
            ->delete();

        $grado2 = Grado::where('numero_grado', 'like', '%2%')->first()
            ?? Grado::where('id', '!=', $grado1->id)->orderBy('numero_grado')->first();
        $seccion2A = $grado2
            ? (Seccion::where('grado_id', $grado2->id)->orderBy('nombre')->first()
                ?? Seccion::create(['nombre' => 'A', 'cantidad_actual' => 2, 'grado_id' => $grado2->id, 'status' => true]))
            : null;

        $inscSuperior = ($grado2 && $seccion2A)
            ? $this->asegurarEstudiantesEnSeccion($anio->id, $grado2->id, $seccion2A->id, 2)
            : collect();

        $estAprobado = $inscSuperior->get(0);
        $estReprobado = $inscSuperior->get(1) ?? $inscSuperior->get(0);

        $areaGeo = AreaFormacion::where('nombre_area_formacion', 'Geografía, Historia y Ciudadanía')->first();
        $areaCast = AreaFormacion::where('nombre_area_formacion', 'Castellano')->first();

        // Caso 1: Geografía aprobada en 1° momento (10 -> *, *, *)
        if ($estAprobado && $areaGeo) {
            NotaMateriaPendiente::where('inscripcion_id', $estAprobado->id)
                ->where('area_formacion_id', $areaGeo->id)
                ->where('momento', '>', 1)
                ->delete();

            NotaMateriaPendiente::updateOrCreate(
                [
                    'inscripcion_id' => $estAprobado->id,
                    'area_formacion_id' => $areaGeo->id,
                    'momento' => 1,
                ],
                [
                    'grado_origen_id' => $grado1->id,
                    'carga_academica_id' => $cargasNumericas['Geografía, Historia y Ciudadanía']->id ?? null,
                    'nota' => 10,
                    'estado' => NotaMateriaPendiente::ESTADO_APROBADA,
                    'observacion' => 'Aprobó en el 1° momento (momentos 2, 3 y 4 quedan con *).',
                    'cargado_por_id' => $usuario->id,
                    'cargado_at' => now(),
                ]
            );
        }

        // Caso 2: Castellano reprobada en los 4 momentos (05, 07, 01, 01 -> Reprobada / Repite año)
        if ($estReprobado && $areaCast) {
            foreach ([1 => 5, 2 => 7, 3 => 1, 4 => 1] as $momento => $nota) {
                NotaMateriaPendiente::updateOrCreate(
                    [
                        'inscripcion_id' => $estReprobado->id,
                        'area_formacion_id' => $areaCast->id,
                        'momento' => $momento,
                    ],
                    [
                        'grado_origen_id' => $grado1->id,
                        'carga_academica_id' => $cargasNumericas['Castellano']->id ?? null,
                        'nota' => $nota,
                        'estado' => NotaMateriaPendiente::ESTADO_REPROBADA,
                        'observacion' => 'No aprobó en las 4 oportunidades (sin promediar).',
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => now(),
                    ]
                );
            }
        }
    }

    /**
     * Siembra el año escolar ANTERIOR (2025-2026, solo lectura) COMPLETAMENTE CERRADO:
     * - 3 Lapsos cerrados × 4 cortes cerrados.
     * - 5 estudiantes en 1er Año A con las 7 materias numéricas + Orientación y Convivencia (literal)
     *   + Grupo Estable Ajedrez (Carolina Ramos, letras D, C, C).
     * - Listo para verificar promedios de los 3 lapsos, promedio del estudiante y Promedio de la Sección.
     */
    private function sembrarAnioAnteriorTresLapsosCerrados(AnioEscolar $anioActivo): void
    {
        $usuario = User::first();
        $anioAnterior = AnioEscolar::where('id', '!=', $anioActivo->id)
            ->orderByDesc('inicio_anio_escolar')
            ->first();

        if (! $usuario || ! $anioAnterior) {
            return;
        }

        $calendario = CalendarioAcademico::updateOrCreate(
            ['anio_escolar_id' => $anioAnterior->id],
            ['estado' => EstadoCalendario::Confirmado, 'fecha_confirmacion' => now()]
        );

        ConfiguracionEvaluacion::updateOrCreate(
            ['anio_escolar_id' => $anioAnterior->id],
            [
                'nota_minima' => 1,
                'nota_maxima' => 20,
                'nota_aprobatoria' => 10,
                'regla_redondeo' => ReglaRedondeo::HalfUp,
                'porcentaje_alerta_reprobados' => 30.00,
                'max_lapsos' => 3,
                'momentos_quedada' => 4,
                'mes_momento_1' => 11,
                'mes_momento_2' => 1,
                'mes_momento_3' => 2,
                'mes_momento_4' => 7,
                'max_areas_pendientes' => 2,
            ]
        );

        $this->asegurarEscalaLiteral($anioAnterior->id);

        [$grado1, $seccionA, $gsPrincipal] = $this->obtenerSeccionPrincipal();
        $docenteDefault = Docente::first();
        if (! $gsPrincipal || ! $docenteDefault) {
            return;
        }

        $carolinaRamos = $this->obtenerCarolinaRamos($docenteDefault);
        $inscripciones = $this->asegurarEstudiantesEnSeccion($anioAnterior->id, $grado1->id, $seccionA->id, 5);
        if ($inscripciones->isEmpty()) {
            return;
        }

        $cargasNumericas = $this->asegurarCargasNumericas($calendario->id, $gsPrincipal->id, $docenteDefault->id);
        $cargaOyc = $this->asegurarCargaOyc($calendario->id, $gsPrincipal->id, $carolinaRamos->id);
        $cargaAjedrez = $this->asegurarCargaGrupoEstable($calendario->id, $carolinaRamos->id, 'Ajedrez');

        // Crear los 3 lapsos cerrados × 4 cortes cerrados
        $inicio = $anioAnterior->inicio_anio_escolar->copy();
        $fin = $anioAnterior->cierre_anio_escolar->copy();
        $diasPorLapso = intdiv($inicio->diffInDays($fin) + 1, 3);

        $lapsos = [];
        $cortesPorLapso = [];

        for ($n = 1; $n <= 3; $n++) {
            $iniL = $inicio->copy()->addDays(($n - 1) * $diasPorLapso);
            $finL = $n === 3 ? $fin->copy() : $iniL->copy()->addDays($diasPorLapso - 1);

            $lapso = Lapso::updateOrCreate(
                ['anio_escolar_id' => $anioAnterior->id, 'numero' => $n],
                [
                    'calendario_academico_id' => $calendario->id,
                    'nombre' => "Lapso {$n}",
                    'fecha_inicio' => $iniL,
                    'fecha_fin' => $finL,
                    'fecha_limite_carga' => $finL->copy()->endOfDay(),
                    'estado' => EstadoLapso::Cerrado,
                    'cerrado_por_id' => $usuario->id,
                    'cerrado_at' => $finL->copy()->endOfDay(),
                ]
            );
            $lapsos[$n] = $lapso;

            $diasCorte = intdiv($iniL->diffInDays($finL) + 1, 4);
            $cortesPorLapso[$n] = [];
            for ($c = 1; $c <= 4; $c++) {
                $iniC = $iniL->copy()->addDays(($c - 1) * $diasCorte);
                $finC = $c === 4 ? $finL->copy() : $iniC->copy()->addDays($diasCorte - 1);

                $cortesPorLapso[$n][$c] = Corte::updateOrCreate(
                    ['lapso_id' => $lapso->id, 'numero' => $c],
                    [
                        'nombre' => "Corte {$c}",
                        'peso_lapso' => 20.00,
                        'nota_minima_corte' => 10.00,
                        'fecha_inicio' => $iniC,
                        'fecha_fin' => $finC,
                        'fecha_limite_carga' => $finC->copy()->endOfDay(),
                        'estado' => EstadoCorte::Cerrado,
                        'abierto_por_id' => $usuario->id,
                        'abierto_at' => $iniC->copy()->startOfDay(),
                        'cerrado_por_id' => $usuario->id,
                        'cerrado_at' => $finC->copy()->endOfDay(),
                    ]
                );
            }
        }

        // Notas por área numérica para los 5 estudiantes a lo largo de los 3 lapsos (cada lapso = promedio de 4 cortes)
        // Estudiante 0 en Castellano: L1 = (13+14+10+11)/4 = 12, L2 = 14, L3 = 10 -> Final = (12+14+10)/3 = 12
        $notas3Lapsos = [
            'Castellano' => [
                [[13, 14, 10, 11], [14, 14, 14, 14], [10, 10, 10, 10]],
                [[15, 16, 14, 15], [16, 15, 17, 16], [15, 16, 15, 14]],
                [[12, 11, 13, 12], [13, 14, 12, 13], [14, 13, 14, 15]],
                [[18, 17, 19, 18], [18, 19, 17, 18], [19, 18, 19, 20]],
                [[11, 10, 12, 11], [12, 11, 13, 12], [11, 12, 11, 10]],
            ],
            'Inglés y otras lenguas extranjeras' => [
                [[14, 13, 15, 14], [15, 15, 14, 16], [14, 15, 14, 13]],
                [[16, 15, 17, 16], [17, 16, 18, 17], [16, 17, 16, 15]],
                [[11, 12, 10, 11], [12, 13, 11, 12], [13, 12, 13, 14]],
                [[17, 18, 17, 16], [18, 18, 17, 19], [18, 19, 18, 17]],
                [[10, 11, 10, 9],  [11, 12, 10, 11], [12, 11, 12, 13]],
            ],
            'Matemáticas' => [
                [[13, 14, 10, 11], [13, 14, 13, 12], [14, 13, 15, 14]],
                [[14, 15, 13, 14], [15, 16, 14, 15], [16, 15, 17, 16]],
                [[10, 11, 10, 9],  [11, 10, 12, 11], [12, 11, 13, 12]],
                [[19, 18, 19, 20], [18, 19, 18, 17], [19, 20, 19, 18]],
                [[7, 8, 7, 8],     [8, 7, 8, 9],     [7, 8, 8, 7]],
            ],
            'Educación Física' => [
                [[16, 17, 16, 15], [17, 16, 18, 17], [18, 17, 18, 19]],
                [[17, 18, 17, 16], [18, 17, 19, 18], [18, 19, 18, 17]],
                [[15, 16, 15, 14], [16, 15, 17, 16], [16, 17, 16, 15]],
                [[19, 20, 19, 18], [19, 19, 20, 18], [20, 19, 20, 19]],
                [[14, 15, 14, 13], [15, 16, 14, 15], [16, 15, 16, 17]],
            ],
            'Arte y Patrimonio' => [
                [[14, 15, 13, 14], [15, 14, 16, 15], [15, 16, 15, 14]],
                [[15, 16, 15, 14], [16, 17, 15, 16], [17, 16, 17, 18]],
                [[13, 12, 14, 13], [14, 13, 15, 14], [14, 15, 14, 13]],
                [[18, 19, 18, 17], [18, 18, 19, 17], [19, 18, 19, 20]],
                [[12, 13, 12, 11], [13, 12, 14, 13], [13, 14, 13, 12]],
            ],
            'Ciencias Naturales' => [
                [[12, 13, 11, 12], [13, 14, 12, 13], [14, 13, 15, 14]],
                [[15, 14, 16, 15], [15, 16, 14, 15], [16, 15, 17, 16]],
                [[11, 12, 10, 11], [12, 11, 13, 12], [12, 13, 12, 11]],
                [[17, 18, 17, 16], [18, 17, 19, 18], [18, 19, 18, 17]],
                [[10, 11, 12, 11], [11, 12, 10, 11], [12, 11, 13, 12]],
            ],
            'Geografía, Historia y Ciudadanía' => [
                [[13, 14, 12, 13], [14, 13, 15, 14], [15, 14, 16, 15]],
                [[16, 15, 17, 16], [16, 17, 15, 16], [17, 16, 18, 17]],
                [[12, 13, 11, 12], [13, 12, 14, 13], [13, 14, 13, 12]],
                [[18, 17, 19, 18], [19, 18, 19, 18], [19, 19, 20, 18]],
                [[11, 12, 10, 11], [12, 11, 13, 12], [12, 13, 12, 11]],
            ],
        ];

        foreach ($cargasNumericas as $nombreArea => $carga) {
            $datosArea = $notas3Lapsos[$nombreArea];

            foreach ($inscripciones->values() as $idxEst => $inscripcion) {
                $lapsosEst = $datosArea[$idxEst % count($datosArea)];
                $notasAcumuladas = [];

                for ($n = 1; $n <= 3; $n++) {
                    $lapso = $lapsos[$n];
                    $notas4Cortes = $lapsosEst[$n - 1];

                    $clasesLapsoAnt = 10;
                    CargaLapso::updateOrCreate(
                        ['carga_academica_id' => $carga->id, 'lapso_id' => $lapso->id],
                        [
                            'estado' => EstadoCarga::Cerrada,
                            'clases_impartidas' => $clasesLapsoAnt,
                            'entregada_at' => $lapso->cerrado_at,
                            'cerrada_por_id' => $usuario->id,
                            'cerrada_at' => $lapso->cerrado_at,
                        ]
                    );

                    $totalInasLapso = 0;
                    foreach ($notas4Cortes as $idxCorte => $notaCorte) {
                        $corte = $cortesPorLapso[$n][$idxCorte + 1];
                        // Est 0: 2 inasistencias en Corte 2 (20%); Est 1: 3 inasistencias en Corte 1 (30%); Est 2..4: 0 (vacío en boletín)
                        $inasC = match (true) {
                            $idxEst === 0 && $idxCorte === 1 => 2,
                            $idxEst === 1 && $idxCorte === 0 => 3,
                            default => null,
                        };
                        $totalInasLapso += (int) ($inasC ?? 0);

                        CorteNota::updateOrCreate(
                            [
                                'carga_academica_id' => $carga->id,
                                'corte_id' => $corte->id,
                                'inscripcion_id' => $inscripcion->id,
                            ],
                            [
                                'lapso_id' => $lapso->id,
                                'nota_corte' => $notaCorte,
                                'inasistencias' => $inasC,
                                'cargado_por_id' => $usuario->id,
                                'cargado_at' => $corte->cerrado_at,
                                'calculado_at' => $corte->cerrado_at,
                            ]
                        );
                    }

                    $porcInaAnt = CargaNotasService::calcularPorcentajeInasistencias($totalInasLapso, $clasesLapsoAnt);
                    $notaCalc = round(array_sum($notas4Cortes) / 4, 2);
                    $notaEntera = (int) round($notaCalc, 0, PHP_ROUND_HALF_UP);
                    $notasAcumuladas[] = $notaEntera;
                    $notaDefinitiva = (int) round(array_sum($notasAcumuladas) / count($notasAcumuladas), 0, PHP_ROUND_HALF_UP);

                    $calif = Calificacion::updateOrCreate(
                        [
                            'carga_academica_id' => $carga->id,
                            'lapso_id' => $lapso->id,
                            'inscripcion_id' => $inscripcion->id,
                        ],
                        [
                            'nota_calculada' => $notaCalc,
                            'nota' => $notaEntera,
                            'inasistencias' => $totalInasLapso,
                            'porcentaje_inasistencias' => $porcInaAnt,
                            'cargado_por_id' => $usuario->id,
                            'cargado_at' => $lapso->cerrado_at,
                        ]
                    );

                    $notaLapso = NotaLapso::updateOrCreate(
                        [
                            'inscripcion_id' => $inscripcion->id,
                            'area_formacion_id' => $carga->area_formacion_id,
                            'lapso_id' => $lapso->id,
                        ],
                        [
                            'calificacion_id' => $calif->id,
                            'inasistencias' => $totalInasLapso,
                            'porcentaje_inasistencias' => $porcInaAnt,
                            'nota_lapso' => $notaEntera,
                            'nota_definitiva' => $notaDefinitiva,
                            'aprobada' => $notaDefinitiva >= 10,
                            'origen' => OrigenNotaLapso::Docente,
                            'estado' => EstadoNotaLapso::Definitiva,
                            'cargado_por_id' => $usuario->id,
                            'registrada_at' => $lapso->cerrado_at,
                        ]
                    );

                    if (! NotaLapsoHistorial::where('nota_lapso_id', $notaLapso->id)->exists()) {
                        NotaLapsoHistorial::create([
                            'nota_lapso_id' => $notaLapso->id,
                            'nota_anterior' => null,
                            'nota_nueva' => $notaEntera,
                            'origen_nuevo' => OrigenNotaLapso::Docente,
                            'motivo' => "Cierre oficial Lapso {$n} (seeder)",
                            'user_id' => $usuario->id,
                            'ip_address' => '127.0.0.1',
                            'created_at' => $lapso->cerrado_at,
                        ]);
                    }
                }
            }
        }

        // Cualitativas en los 3 lapsos cerrados: Orientación y Convivencia (A, B, A) + Ajedrez (D, C, C)
        $mapaValorLetra = ['A' => 20, 'B' => 18, 'C' => 15, 'D' => 11, 'E' => 9];
        $cualitativas = [
            [$cargaOyc, ['A', 'B', 'A']],
            [$cargaAjedrez, ['D', 'C', 'C']],
        ];

        foreach ($cualitativas as [$cargaCual, $letrasPorLapso]) {
            if (! $cargaCual) {
                continue;
            }

            for ($n = 1; $n <= 3; $n++) {
                $lapso = $lapsos[$n];
                $letra = $letrasPorLapso[$n - 1];
                $valRep = $mapaValorLetra[$letra];

                CargaLapso::updateOrCreate(
                    ['carga_academica_id' => $cargaCual->id, 'lapso_id' => $lapso->id],
                    [
                        'estado' => EstadoCarga::Cerrada,
                        'entregada_at' => $lapso->cerrado_at,
                        'cerrada_por_id' => $usuario->id,
                        'cerrada_at' => $lapso->cerrado_at,
                    ]
                );

                foreach ($inscripciones as $inscripcion) {
                    $calif = Calificacion::updateOrCreate(
                        [
                            'carga_academica_id' => $cargaCual->id,
                            'lapso_id' => $lapso->id,
                            'inscripcion_id' => $inscripcion->id,
                        ],
                        [
                            'literal' => $letra,
                            'nota' => $valRep,
                            'nota_calculada' => $valRep,
                            'cargado_por_id' => $usuario->id,
                            'cargado_at' => $lapso->cerrado_at,
                        ]
                    );

                    // Solo áreas de formación (OYC) se copian a nota_lapsos (y PromedioEstudianteService la excluye del promedio numérico)
                    if ($cargaCual->area_formacion_id !== null) {
                        NotaLapso::updateOrCreate(
                            [
                                'inscripcion_id' => $inscripcion->id,
                                'area_formacion_id' => $cargaCual->area_formacion_id,
                                'lapso_id' => $lapso->id,
                            ],
                            [
                                'calificacion_id' => $calif->id,
                                'inasistencias' => 0,
                                'nota_lapso' => $valRep,
                                'nota_definitiva' => $valRep,
                                'aprobada' => true,
                                'observacion_cualitativa' => "Literal {$letra}",
                                'origen' => OrigenNotaLapso::Docente,
                                'estado' => EstadoNotaLapso::Definitiva,
                                'cargado_por_id' => $usuario->id,
                                'registrada_at' => $lapso->cerrado_at,
                            ]
                        );
                    }
                }
            }
        }

        // Limpiar materias pendientes inconsistentes de 1er Año en 2025-2026 y asignar a un estudiante de 2do Año (arrastre de 1er Año)
        NotaMateriaPendiente::whereHas('inscripcion', fn ($q) => $q->where('anio_escolar_id', $anioAnterior->id)->where('grado_id', $grado1->id))
            ->delete();

        $grado2Ant = Grado::where('numero_grado', 'like', '%2%')->first()
            ?? Grado::where('id', '!=', $grado1->id)->orderBy('numero_grado')->first();
        $sec2Ant = $grado2Ant
            ? (Seccion::where('grado_id', $grado2Ant->id)->orderBy('nombre')->first()
                ?? Seccion::create(['nombre' => 'A', 'cantidad_actual' => 1, 'grado_id' => $grado2Ant->id, 'status' => true]))
            : null;
        $estBoletinMp = ($grado2Ant && $sec2Ant)
            ? $this->asegurarEstudiantesEnSeccion($anioAnterior->id, $grado2Ant->id, $sec2Ant->id, 1)->first()
            : null;

        $areaCast = AreaFormacion::where('nombre_area_formacion', 'Castellano')->first();
        $areaGeo = AreaFormacion::where('nombre_area_formacion', 'Geografía, Historia y Ciudadanía')->first();

        if ($estBoletinMp && $areaCast) {
            foreach ([1 => 5, 2 => 7, 3 => 1, 4 => 1] as $m => $notaMp) {
                NotaMateriaPendiente::updateOrCreate(
                    ['inscripcion_id' => $estBoletinMp->id, 'area_formacion_id' => $areaCast->id, 'momento' => $m],
                    [
                        'grado_origen_id' => $grado1->id,
                        'carga_academica_id' => $cargasNumericas['Castellano']->id ?? null,
                        'nota' => $notaMp,
                        'estado' => NotaMateriaPendiente::ESTADO_REPROBADA,
                        'observacion' => 'Demo boletín con materia pendiente (seeder 2025-2026).',
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => now(),
                    ]
                );
            }
        }

        if ($estBoletinMp && $areaGeo) {
            NotaMateriaPendiente::where('inscripcion_id', $estBoletinMp->id)
                ->where('area_formacion_id', $areaGeo->id)
                ->where('momento', '>', 1)
                ->delete();

            NotaMateriaPendiente::updateOrCreate(
                ['inscripcion_id' => $estBoletinMp->id, 'area_formacion_id' => $areaGeo->id, 'momento' => 1],
                [
                    'grado_origen_id' => $grado1->id,
                    'carga_academica_id' => $cargasNumericas['Geografía, Historia y Ciudadanía']->id ?? null,
                    'nota' => 10,
                    'estado' => NotaMateriaPendiente::ESTADO_APROBADA,
                    'observacion' => 'Aprobó en 1° momento (demo boletín 2025-2026).',
                    'cargado_por_id' => $usuario->id,
                    'cargado_at' => now(),
                ]
            );
        }

        // Caso real de trazabilidad histórica entre años escolares (antes de calcular Reparaciones y Promoción):
        // Valeria Alejandra Contreras Ríos cursa y aprueba 1er Año A en 2025-2026 (sus notas/boletín quedan intactos)
        // y es promovida automáticamente a 2do Año A en el año activo 2026-2027.
        $tipoDocId = TipoDocumento::value('id');
        $localidadId = Localidad::value('id');
        $genFemId = Genero::where('genero', 'like', '%Fem%')->value('id') ?? Genero::value('id');
        if ($tipoDocId && $localidadId && $genFemId) {
            $pValeria = Persona::firstOrCreate(
                ['numero_documento' => '35202501'],
                [
                    'primer_nombre' => 'Valeria',
                    'segundo_nombre' => 'Alejandra',
                    'primer_apellido' => 'Contreras',
                    'segundo_apellido' => 'Ríos',
                    'fecha_nacimiento' => '2012-03-19',
                    'direccion' => 'Sector Banco Obrero, Araure',
                    'email' => 'valeria.contreras.35202501@maria.demo.test',
                    'telefono' => '1234567',
                    'tipo_documento_id' => $tipoDocId,
                    'genero_id' => $genFemId,
                    'localidad_id' => $localidadId,
                    'status' => true,
                ]
            );
            $aValeria = Alumno::firstOrCreate(
                ['persona_id' => $pValeria->id],
                ['talla_zapato' => '38', 'peso' => 47, 'estatura' => 1.57, 'status' => 'Activo']
            );
            $inscValeria2025 = Inscripcion::firstOrCreate(
                ['anio_escolar_id' => $anioAnterior->id, 'alumno_id' => $aValeria->id],
                [
                    'grado_id' => $grado1->id,
                    'seccion_id' => $seccionA->id,
                    'tipo_inscripcion' => 'nuevo_ingreso',
                    'estado_documentos' => 'Completo',
                    'acepta_normas_contrato' => true,
                    'status' => 'Activo',
                ]
            );

            foreach ($cargasNumericas as $cargaNum) {
                foreach ($lapsos as $lap) {
                    NotaLapso::updateOrCreate(
                        [
                            'inscripcion_id' => $inscValeria2025->id,
                            'area_formacion_id' => $cargaNum->area_formacion_id,
                            'lapso_id' => $lap->id,
                        ],
                        [
                            'inasistencias' => 0,
                            'porcentaje_inasistencias' => null,
                            'nota_lapso' => 17,
                            'nota_definitiva' => 17,
                            'aprobada' => true,
                            'origen' => OrigenNotaLapso::Docente,
                            'estado' => EstadoNotaLapso::Definitiva,
                            'cargado_por_id' => $usuario->id,
                            'registrada_at' => $lap->cerrado_at,
                        ]
                    );
                }
            }
        }

        // Sembrar Reparaciones históricas y Promoción Anual ya procesada en 2025-2026 (modo solo consulta)
        $reparacionSvc = app(ReparacionService::class);
        $promocionSvc = app(PromocionAnualService::class);

        $reparacionSvc->convocarDesdeSeccion($anioAnterior, $seccionA, $usuario);

        $est5 = $inscripciones->values()->get(4);
        $areaMat = AreaFormacion::where('nombre_area_formacion', 'Matemáticas')->first();
        if ($est5 && $areaMat) {
            $reparacionSvc->registrarResultado(
                $est5,
                $areaMat->id,
                8,
                null,
                false,
                $anioAnterior->cierre_anio_escolar->toDateString(),
                'Reprobó reparación de Matemáticas (histórico 2025-2026).',
                $usuario
            );
        }

        $promocionSvc->procesarSeccion($anioAnterior, $seccionA, $usuario);

        $anioSiguiente = AnioEscolar::where('id', '!=', $anioAnterior->id)
            ->where('inicio_anio_escolar', '>', $anioAnterior->inicio_anio_escolar)
            ->orderBy('inicio_anio_escolar')
            ->first();
        if ($anioSiguiente) {
            $promocionSvc->promoverAlSiguienteAnio($anioAnterior, $anioSiguiente, $seccionA, $usuario);
        }
    }

    private function asegurarEscalaLiteral(int $anioEscolarId): void
    {
        foreach ([
            ['A', 'Excelente', 19, 20],
            ['B', 'Bueno', 16, 18],
            ['C', 'Aprobado', 12, 15],
            ['D', 'Regular', 10, 11],
            ['E', 'Deficiente', 1, 9],
        ] as [$letra, $desc, $desde, $hasta]) {
            EscalaLiteral::firstOrCreate(
                ['anio_escolar_id' => $anioEscolarId, 'letra' => $letra],
                ['descripcion' => $desc, 'nota_desde' => $desde, 'nota_hasta' => $hasta]
            );
        }
    }

    private function obtenerSeccionPrincipal(): array
    {
        $grado1 = Grado::where('numero_grado', '1')->first() ?? Grado::orderBy('id')->first();
        if (! $grado1) {
            return [null, null, null];
        }

        $seccionA = Seccion::where('grado_id', $grado1->id)->orderBy('nombre')->first();
        if (! $seccionA) {
            return [$grado1, null, null];
        }

        $gs = GradoSeccion::firstOrCreate(
            ['grado_id' => $grado1->id, 'seccion_id' => $seccionA->id],
            ['status' => true]
        );

        return [$grado1, $seccionA, $gs];
    }

    private function obtenerCarolinaRamos(Docente $fallback): Docente
    {
        return Docente::whereHas('persona', function ($q) {
            $q->where('primer_nombre', 'Carolina')->where('primer_apellido', 'Ramos');
        })->first() ?? $fallback;
    }

    private function asegurarEstudiantesEnSeccion(int $anioEscolarId, int $gradoId, int $seccionId, int $minimo)
    {
        $inscripciones = Inscripcion::where('anio_escolar_id', $anioEscolarId)
            ->where('seccion_id', $seccionId)
            ->whereIn('status', ['Activo', '1', 1])
            ->take($minimo)
            ->get();

        if ($inscripciones->count() < $minimo) {
            $yaInscritos = Inscripcion::where('anio_escolar_id', $anioEscolarId)->pluck('alumno_id');
            $alumnos = Alumno::whereNotIn('id', $yaInscritos)
                ->take($minimo - $inscripciones->count())
                ->get();

            foreach ($alumnos as $alumno) {
                $inscripciones->push(Inscripcion::firstOrCreate(
                    ['anio_escolar_id' => $anioEscolarId, 'alumno_id' => $alumno->id],
                    [
                        'grado_id' => $gradoId,
                        'seccion_id' => $seccionId,
                        'tipo_inscripcion' => 'nuevo_ingreso',
                        'estado_documentos' => 'Completo',
                        'acepta_normas_contrato' => true,
                        'status' => 'Activo',
                    ]
                ));
            }
        }

        // Si ya todos los alumnos base estaban inscritos en otras secciones del año,
        // crear/reutilizar alumnos demo propios para esta sección (ej. 2do Año A con materia pendiente de 1er Año).
        if ($inscripciones->count() < $minimo) {
            $tipoDocId = TipoDocumento::value('id');
            $localidadId = Localidad::value('id');
            $genFemId = Genero::where('genero', 'like', '%Fem%')->value('id') ?? Genero::value('id');
            $genMascId = Genero::where('genero', 'like', '%Masc%')->value('id') ?? Genero::value('id');

            if ($tipoDocId && $localidadId && $genFemId) {
                $nombres = [
                    ['Sofía', 'Valentina', 'Gómez', 'Medina', '2012-04-15', $genFemId],
                    ['Mateo', 'Alejandro', 'Torres', 'Silva', '2012-08-22', $genMascId ?? $genFemId],
                    ['Camila', 'Andrea', 'Navarro', 'Rojas', '2012-06-10', $genFemId],
                    ['Diego', 'Andrés', 'Salazar', 'Peña', '2012-09-18', $genMascId ?? $genFemId],
                    ['Valeria', 'Isabel', 'Mendoza', 'Cruz', '2012-11-05', $genFemId],
                ];

                $yaInscritos = Inscripcion::where('anio_escolar_id', $anioEscolarId)->pluck('alumno_id')->all();
                $faltantes = $minimo - $inscripciones->count();

                foreach ($nombres as $idx => [$pNom, $sNom, $pApe, $sApe, $fNac, $genId]) {
                    if ($faltantes <= 0) {
                        break;
                    }

                    $ced = sprintf('35%02d%02d%02d', $gradoId % 100, $seccionId % 100, $idx + 1);

                    $persona = Persona::firstOrCreate(
                        ['numero_documento' => $ced],
                        [
                            'primer_nombre' => $pNom,
                            'segundo_nombre' => $sNom,
                            'primer_apellido' => $pApe,
                            'segundo_apellido' => $sApe,
                            'fecha_nacimiento' => $fNac,
                            'direccion' => 'Sector Banco Obrero, Araure',
                            'email' => "alumno.{$ced}@maria.demo.test",
                            'telefono' => '1234567',
                            'tipo_documento_id' => $tipoDocId,
                            'genero_id' => $genId,
                            'localidad_id' => $localidadId,
                            'status' => true,
                        ]
                    );

                    $alumno = Alumno::firstOrCreate(
                        ['persona_id' => $persona->id],
                        [
                            'talla_zapato' => '38',
                            'peso' => 48,
                            'estatura' => 1.58,
                            'status' => 'Activo',
                        ]
                    );

                    if (in_array($alumno->id, $yaInscritos, true)) {
                        continue;
                    }

                    $inscripciones->push(Inscripcion::firstOrCreate(
                        ['anio_escolar_id' => $anioEscolarId, 'alumno_id' => $alumno->id],
                        [
                            'grado_id' => $gradoId,
                            'seccion_id' => $seccionId,
                            'tipo_inscripcion' => 'nuevo_ingreso',
                            'estado_documentos' => 'Completo',
                            'acepta_normas_contrato' => true,
                            'status' => 'Activo',
                        ]
                    ));

                    $yaInscritos[] = $alumno->id;
                    $faltantes--;
                }
            }
        }

        return $inscripciones;
    }

        /**
     * Garantiza que todas las secciones asignadas a un docente (ej. Orientación y Convivencia de Carolina Ramos)
     * tengan estudiantes activos en el año escolar para que nunca aparezcan vacías al probar con rol Docente.
     */
    private function asegurarEstudiantesEnCargasDeDocente(int $anioEscolarId, int $calendarioId, int $docenteId): void
    {
        $cargasDoc = CargaAcademica::with('gradoSeccion')
            ->where('calendario_academico_id', $calendarioId)
            ->where('docente_id', $docenteId)
            ->where('activa', true)
            ->whereNotNull('grado_seccion_id')
            ->get();

        foreach ($cargasDoc as $c) {
            if ($c->gradoSeccion) {
                $this->asegurarEstudiantesEnSeccion(
                    $anioEscolarId,
                    (int) $c->gradoSeccion->grado_id,
                    (int) $c->gradoSeccion->seccion_id,
                    5
                );
            }
        }
    }

    /** @return array<string, CargaAcademica> */
    private function asegurarCargasNumericas(int $calendarioId, int $gradoSeccionId, int $docenteFallbackId): array
    {
        $resultado = [];

        foreach (self::AREAS_NUMERICAS as $nombreArea) {
            $area = AreaFormacion::where('nombre_area_formacion', $nombreArea)->first();
            if (! $area) {
                continue;
            }

            $existente = CargaAcademica::where('calendario_academico_id', $calendarioId)
                ->where('tipo', TipoAsignacionNota::Area->value)
                ->where('area_formacion_id', $area->id)
                ->where('grado_seccion_id', $gradoSeccionId)
                ->where('activa', true)
                ->first();

            $resultado[$nombreArea] = $existente ?? CargaAcademica::create([
                'calendario_academico_id' => $calendarioId,
                'docente_id' => $docenteFallbackId,
                'tipo' => TipoAsignacionNota::Area,
                'area_formacion_id' => $area->id,
                'grado_seccion_id' => $gradoSeccionId,
                'grupo_estable_id' => null,
                'activa' => true,
            ]);
        }

        return $resultado;
    }

    private function asegurarCargaOyc(int $calendarioId, int $gradoSeccionId, int $docenteId): ?CargaAcademica
    {
        $areaOyc = AreaFormacion::where('nombre_area_formacion', 'Orientación y Convivencia')->first();
        if (! $areaOyc) {
            return null;
        }

        return CargaAcademica::where('calendario_academico_id', $calendarioId)
            ->where('tipo', TipoAsignacionNota::Area->value)
            ->where('area_formacion_id', $areaOyc->id)
            ->where('grado_seccion_id', $gradoSeccionId)
            ->where('activa', true)
            ->first()
            ?? CargaAcademica::create([
                'calendario_academico_id' => $calendarioId,
                'docente_id' => $docenteId,
                'tipo' => TipoAsignacionNota::Area,
                'area_formacion_id' => $areaOyc->id,
                'grado_seccion_id' => $gradoSeccionId,
                'grupo_estable_id' => null,
                'activa' => true,
            ]);
    }

    private function asegurarCargaGrupoEstable(int $calendarioId, int $docenteId, string $nombreGrupo): ?CargaAcademica
    {
        $grupo = GrupoEstable::where('nombre_grupo_estable', $nombreGrupo)->first()
            ?? GrupoEstable::first();

        if (! $grupo) {
            return null;
        }

        return CargaAcademica::firstOrCreate(
            [
                'calendario_academico_id' => $calendarioId,
                'docente_id' => $docenteId,
                'tipo' => TipoAsignacionNota::GrupoEstable,
                'grupo_estable_id' => $grupo->id,
            ],
            [
                'area_formacion_id' => null,
                'grado_seccion_id' => null,
                'activa' => true,
            ]
        );
    }

    /**
     * Feriados nacionales de Venezuela que caen entre $inicio y $fin, como [fecha 'Y-m-d' => nombre].
     */
    private function feriadosNacionales(Carbon $inicio, Carbon $fin): array
    {
        $feriados = [];

        foreach (range($inicio->year, $fin->year) as $anio) {
            $fijos = [
                "{$anio}-01-01" => 'Año Nuevo',
                "{$anio}-04-19" => 'Declaración de la Independencia',
                "{$anio}-05-01" => 'Día del Trabajador',
                "{$anio}-06-24" => 'Batalla de Carabobo',
                "{$anio}-07-05" => 'Día de la Independencia',
                "{$anio}-07-24" => 'Natalicio del Libertador',
                "{$anio}-10-12" => 'Día de la Resistencia Indígena',
                "{$anio}-12-24" => 'Nochebuena',
                "{$anio}-12-25" => 'Navidad',
                "{$anio}-12-31" => 'Fin de Año',
            ];

            $pascua = $this->domingoDePascua($anio);
            $moviles = [
                $pascua->copy()->subDays(48)->toDateString() => 'Lunes de Carnaval',
                $pascua->copy()->subDays(47)->toDateString() => 'Martes de Carnaval',
                $pascua->copy()->subDays(3)->toDateString() => 'Jueves Santo',
                $pascua->copy()->subDays(2)->toDateString() => 'Viernes Santo',
            ];

            foreach ($fijos + $moviles as $fecha => $nombre) {
                if ($fecha >= $inicio->toDateString() && $fecha <= $fin->toDateString()) {
                    $feriados[$fecha] = $nombre;
                }
            }
        }

        ksort($feriados);

        return $feriados;
    }

    private function domingoDePascua(int $anio): Carbon
    {
        $a = $anio % 19;
        $b = intdiv($anio, 100);
        $c = $anio % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($anio, $mes, $dia);
    }
}
