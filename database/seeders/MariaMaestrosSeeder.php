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
use App\Models\CalendarioAcademico;
use App\Models\CalendarioDia;
use App\Models\Calificacion;
use App\Models\CalificacionHistorial;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Models\CorteNota;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Models\NotaLapsoHistorial;
use App\Models\NotaMateriaPendiente;
use App\Models\User;
use App\Services\Notas\AlertaRendimientoService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

// Datos iniciales de los maestros de Maria: calendario con feriados, configuracion de evaluacion, lapsos y cortes
class MariaMaestrosSeeder extends Seeder
{
    public function run(): void
    {
        $anio = AnioEscolar::orderByDesc('inicio_anio_escolar')->first();

        if (! $anio) {
            $this->command?->warn('[MariaMaestrosSeeder] No hay años escolares. Se omite.');
            return;
        }

        // M1 y M2. Calendario del año con los feriados nacionales que caen dentro del año escolar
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

                // M3. Configuracion de evaluacion del año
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
                'max_areas_pendientes' => 2,
            ]
        );

                // M4. “el año se divide en 3 partes iguales”
                        $numLapsos = 3;
        $numCortes = Corte::CANTIDAD_POR_DEFECTO;
        $inicio = $anio->inicio_anio_escolar->copy();
        $fin = $anio->cierre_anio_escolar->copy();
        $diasPorLapso = intdiv($inicio->diffInDays($fin) + 1, $numLapsos);
        $calendarioId = $calendario->id;

        for ($n = 1; $n <= $numLapsos; $n++) {
            $inicioLapso = $inicio->copy()->addDays(($n - 1) * $diasPorLapso);
            $finLapso = $n === $numLapsos ? $fin->copy() : $inicioLapso->copy()->addDays($diasPorLapso - 1);

            $lapso = Lapso::updateOrCreate(
                ['anio_escolar_id' => $anio->id, 'numero' => $n],
                [
                    'calendario_academico_id' => $calendarioId,
                    'nombre' => "Lapso {$n}",
                    'fecha_inicio' => $inicioLapso,
                    'fecha_fin' => $finLapso,
                    'fecha_limite_carga' => $finLapso->copy()->endOfDay(),
                    'estado' => EstadoLapso::Planificado,
                ]
            );


            // M5. “el lapso se divide en 4 partes iguales; cada corte vale 20 puntos, en total 4 × 20 = 80”
            $diasLapso = $lapso->fecha_inicio->diffInDays($lapso->fecha_fin) + 1;
            $diasPorCorte = intdiv($diasLapso, $numCortes);
            $peso = Corte::PUNTOS_POR_DEFECTO;

            for ($c = 1; $c <= $numCortes; $c++) {
                $inicioCorte = $lapso->fecha_inicio->copy()->addDays(($c - 1) * $diasPorCorte);
                $finCorte = $c === $numCortes ? $lapso->fecha_fin->copy() : $inicioCorte->copy()->addDays($diasPorCorte - 1);

                Corte::updateOrCreate(
                    ['lapso_id' => $lapso->id, 'numero' => $c],
                    [
                        'nombre' => "Corte {$c}",
                        'peso_lapso' => $peso,
                        'nota_minima_corte' => 10.00,
                        'fecha_inicio' => $inicioCorte,
                        'fecha_fin' => $finCorte,
                        'fecha_limite_carga' => $finCorte->copy()->endOfDay(),
                        'estado' => EstadoCorte::Planificado,
                    ]
                );
            }
        }

        // Datos de prueba de TM1, TM2, TM3, TM5 en el año activo y TM4 (lapso cerrado) en el año anterior
        $this->sembrarDatosTransacciones($anio, $calendario);
        $this->sembrarLapsoCerradoAnterior($anio);

        $this->command?->info("[MariaMaestrosSeeder] Año {$anio->id}: calendario con {$feriados} feriados, configuracion, {$numLapsos} lapsos, {$numCortes} cortes y datos de prueba TM1-TM5.");
    }

    /**
     * Siembra los escenarios de prueba del nuevo modelo sobre el año activo:
     * - TM1: Lapso 1 abierto y Corte 1 abierto.
     * - TM3: Notas enteras (1..20) cargadas directamente en `corte_notas` + historial en `calificacion_historials`.
     * - TM5: Segunda carga del Corte 1 con mayoría reprobada (< 10) -> AlertaRendimiento pendiente.
     * - Materia pendiente: 4 momentos (5, 7, 1, 1) sembrados tal cual en `nota_materia_pendientes`.
     */
    private function sembrarDatosTransacciones(AnioEscolar $anio, CalendarioAcademico $calendario): void
    {
        $usuario = User::first();
        if (! $usuario) {
            return;
        }

        $lapso1 = Lapso::where('anio_escolar_id', $anio->id)->where('numero', 1)->first();
        $corte1 = $lapso1?->cortes()->where('numero', 1)->first();

        if (! $lapso1 || ! $corte1) {
            return;
        }

        // TM1: Lapso 1 abierto y Corte 1 abierto
        $lapso1->update(['estado' => EstadoLapso::Abierto]);
        $corte1->update([
            'estado' => EstadoCorte::Abierto,
            'abierto_por_id' => $usuario->id,
            'abierto_at' => now(),
        ]);

        $cargas = CargaAcademica::with('gradoSeccion')
            ->where('calendario_academico_id', $calendario->id)
            ->where('tipo', TipoAsignacionNota::Area->value)
            ->where('activa', true)
            ->whereNotNull('grado_seccion_id')
            ->take(2)
            ->get();

        if ($cargas->isEmpty()) {
            return;
        }

        $cargaPrincipal = $cargas->first();
        $gradoId = $cargaPrincipal->gradoSeccion->grado_id;
        $seccionId = $cargaPrincipal->gradoSeccion->seccion_id;

        // Asegurar estudiantes inscritos activos en esa sección en el año activo
        $inscripciones = Inscripcion::where('anio_escolar_id', $anio->id)
            ->where('seccion_id', $seccionId)
            ->whereIn('status', ['Activo', '1', 1])
            ->get();

        if ($inscripciones->isEmpty()) {
            $alumnos = Alumno::take(5)->get();
            foreach ($alumnos as $alumno) {
                $inscripciones->push(Inscripcion::firstOrCreate(
                    [
                        'anio_escolar_id' => $anio->id,
                        'alumno_id' => $alumno->id,
                    ],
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

        if ($inscripciones->isEmpty()) {
            return;
        }

        $alertaService = new AlertaRendimientoService();

        // TM3: Notas enteras aprobatorias en la 1.ª carga del Corte 1
        CargaLapso::updateOrCreate(
            ['carga_academica_id' => $cargaPrincipal->id, 'lapso_id' => $lapso1->id],
            ['estado' => EstadoCarga::EnCarga]
        );

        $notasAprobadas = [15, 14, 18, 13, 12];
        foreach ($inscripciones->values() as $idx => $inscripcion) {
            $notaVal = $notasAprobadas[$idx % count($notasAprobadas)];

            $corteNota = CorteNota::updateOrCreate(
                [
                    'carga_academica_id' => $cargaPrincipal->id,
                    'corte_id' => $corte1->id,
                    'inscripcion_id' => $inscripcion->id,
                ],
                [
                    'lapso_id' => $lapso1->id,
                    'nota_corte' => $notaVal,
                    'observacion' => 'Nota definitiva de corte (seeder).',
                    'cargado_por_id' => $usuario->id,
                    'cargado_at' => now(),
                ]
            );

            if (! CalificacionHistorial::where('corte_nota_id', $corteNota->id)->exists()) {
                CalificacionHistorial::create([
                    'corte_nota_id' => $corteNota->id,
                    'accion' => AccionHistorial::Creacion,
                    'nota_anterior' => null,
                    'nota_nueva' => $notaVal,
                    'motivo' => 'Carga inicial de corte (seeder)',
                    'user_id' => $usuario->id,
                    'ip_address' => '127.0.0.1',
                    'created_at' => now(),
                ]);
            }
        }

        // TM5: Carga con mayoría reprobada (< 10) en Corte 1 para generar AlertaRendimiento pendiente
        $cargaAlerta = $cargas->count() > 1 ? $cargas->get(1) : $cargaPrincipal;
        if ($cargaAlerta->id !== $cargaPrincipal->id) {
            $secAlerta = $cargaAlerta->gradoSeccion->seccion_id;
            $inscsAlerta = Inscripcion::where('anio_escolar_id', $anio->id)
                ->where('seccion_id', $secAlerta)
                ->whereIn('status', ['Activo', '1', 1])
                ->get();

            if ($inscsAlerta->isEmpty()) {
                $inscsAlerta = $inscripciones;
            }

            CargaLapso::updateOrCreate(
                ['carga_academica_id' => $cargaAlerta->id, 'lapso_id' => $lapso1->id],
                ['estado' => EstadoCarga::EnCarga]
            );

            $notasBajas = [7, 8, 9, 6, 14];
            foreach ($inscsAlerta->values() as $idx => $inscripcion) {
                $notaVal = $notasBajas[$idx % count($notasBajas)];
                $cn = CorteNota::updateOrCreate(
                    [
                        'carga_academica_id' => $cargaAlerta->id,
                        'corte_id' => $corte1->id,
                        'inscripcion_id' => $inscripcion->id,
                    ],
                    [
                        'lapso_id' => $lapso1->id,
                        'nota_corte' => $notaVal,
                        'observacion' => 'Nota de prueba alerta TM5.',
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => now(),
                    ]
                );

                if (! CalificacionHistorial::where('corte_nota_id', $cn->id)->exists()) {
                    CalificacionHistorial::create([
                        'corte_nota_id' => $cn->id,
                        'accion' => AccionHistorial::Creacion,
                        'nota_anterior' => null,
                        'nota_nueva' => $notaVal,
                        'motivo' => 'Carga inicial de corte (seeder TM5)',
                        'user_id' => $usuario->id,
                        'ip_address' => '127.0.0.1',
                        'created_at' => now(),
                    ]);
                }
            }

            $alertaService->evaluarCorte($cargaAlerta, $corte1);
        }

        // Materia pendiente (4 momentos sin promediar ni sumar: 5, 7, 1, 1)
        if ($cargaPrincipal->area_formacion_id) {
            $estudiantePendiente = $inscripciones->first();
            foreach ([1 => 5, 2 => 7, 3 => 1, 4 => 1] as $momento => $nota) {
                NotaMateriaPendiente::updateOrCreate(
                    [
                        'inscripcion_id' => $estudiantePendiente->id,
                        'area_formacion_id' => $cargaPrincipal->area_formacion_id,
                        'momento' => $momento,
                    ],
                    [
                        'carga_academica_id' => $cargaPrincipal->id,
                        'nota' => $nota,
                        'observacion' => 'Momento sembrado de prueba (no se promedia).',
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => now(),
                    ]
                );
            }
        }
    }

    /**
     * TM4: Siembra un lapso cerrado en el año anterior (solo lectura)
     * con el ejemplo exacto: cortes (13, 14, 10, 11) -> 48 / 4 = 12 (Aprobada).
     */
    private function sembrarLapsoCerradoAnterior(AnioEscolar $anioActivo): void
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
                'max_areas_pendientes' => 2,
            ]
        );

        $inicio = $anioAnterior->inicio_anio_escolar->copy();
        $finLapso = $inicio->copy()->addDays(90);

        $lapso = Lapso::updateOrCreate(
            ['anio_escolar_id' => $anioAnterior->id, 'numero' => 1],
            [
                'calendario_academico_id' => $calendario->id,
                'nombre' => 'Lapso 1',
                'fecha_inicio' => $inicio,
                'fecha_fin' => $finLapso,
                'fecha_limite_carga' => $finLapso->copy()->endOfDay(),
                'estado' => EstadoLapso::Cerrado,
                'cerrado_por_id' => $usuario->id,
                'cerrado_at' => now(),
            ]
        );

        $cortes = collect();
        for ($c = 1; $c <= 4; $c++) {
            $cIni = $inicio->copy()->addDays(($c - 1) * 22);
            $cFin = $c === 4 ? $finLapso->copy() : $cIni->copy()->addDays(21);
            $cortes->push(Corte::updateOrCreate(
                ['lapso_id' => $lapso->id, 'numero' => $c],
                [
                    'nombre' => "Corte {$c}",
                    'peso_lapso' => 20.00,
                    'nota_minima_corte' => 10.00,
                    'fecha_inicio' => $cIni,
                    'fecha_fin' => $cFin,
                    'fecha_limite_carga' => $cFin->copy()->endOfDay(),
                    'estado' => EstadoCorte::Cerrado,
                    'abierto_por_id' => $usuario->id,
                    'abierto_at' => now(),
                    'cerrado_por_id' => $usuario->id,
                    'cerrado_at' => now(),
                ]
            ));
        }

        $cargaRef = CargaAcademica::where('tipo', TipoAsignacionNota::Area->value)
            ->where('activa', true)
            ->whereNotNull('area_formacion_id')
            ->whereNotNull('grado_seccion_id')
            ->first();

        if (! $cargaRef) {
            return;
        }

        $cargaAnterior = CargaAcademica::firstOrCreate(
            [
                'calendario_academico_id' => $calendario->id,
                'docente_id' => $cargaRef->docente_id,
                'area_formacion_id' => $cargaRef->area_formacion_id,
                'grado_seccion_id' => $cargaRef->grado_seccion_id,
                'grupo_estable_id' => null,
            ],
            [
                'tipo' => TipoAsignacionNota::Area,
                'activa' => true,
            ]
        );

        CargaLapso::updateOrCreate(
            ['carga_academica_id' => $cargaAnterior->id, 'lapso_id' => $lapso->id],
            [
                'estado' => EstadoCarga::Cerrada,
                'entregada_at' => now(),
                'cerrada_por_id' => $usuario->id,
                'cerrada_at' => now(),
            ]
        );

        $inscripciones = Inscripcion::where('anio_escolar_id', $anioAnterior->id)
            ->whereIn('status', ['Activo', '1', 1])
            ->take(3)
            ->get();

        // Ejemplo exacto: 13 + 14 + 10 + 11 = 48; 48 / 4 = 12
        $notasPorCorte = [13, 14, 10, 11];

        foreach ($inscripciones as $inscripcion) {
            foreach ($cortes->values() as $idx => $corte) {
                CorteNota::updateOrCreate(
                    [
                        'carga_academica_id' => $cargaAnterior->id,
                        'corte_id' => $corte->id,
                        'inscripcion_id' => $inscripcion->id,
                    ],
                    [
                        'lapso_id' => $lapso->id,
                        'nota_corte' => $notasPorCorte[$idx],
                        'cargado_por_id' => $usuario->id,
                        'cargado_at' => now(),
                        'calculado_at' => now(),
                    ]
                );
            }

            $calif = Calificacion::updateOrCreate(
                [
                    'carga_academica_id' => $cargaAnterior->id,
                    'lapso_id' => $lapso->id,
                    'inscripcion_id' => $inscripcion->id,
                ],
                [
                    'nota_calculada' => 12.00,
                    'nota' => 12,
                    'inasistencias' => 0,
                    'cargado_por_id' => $usuario->id,
                    'cargado_at' => now(),
                ]
            );

            $notaLapso = NotaLapso::updateOrCreate(
                [
                    'inscripcion_id' => $inscripcion->id,
                    'area_formacion_id' => $cargaAnterior->area_formacion_id,
                    'lapso_id' => $lapso->id,
                ],
                [
                    'calificacion_id' => $calif->id,
                    'inasistencias' => 0,
                    'nota_lapso' => 12,
                    'nota_definitiva' => 12,
                    'aprobada' => true,
                    'origen' => OrigenNotaLapso::Docente,
                    'estado' => EstadoNotaLapso::Definitiva,
                    'cargado_por_id' => $usuario->id,
                    'registrada_at' => now(),
                ]
            );

            if (! NotaLapsoHistorial::where('nota_lapso_id', $notaLapso->id)->exists()) {
                NotaLapsoHistorial::create([
                    'nota_lapso_id' => $notaLapso->id,
                    'nota_anterior' => null,
                    'nota_nueva' => 12,
                    'origen_nuevo' => OrigenNotaLapso::Docente,
                    'motivo' => 'Cierre oficial de lapso (seeder TM4)',
                    'user_id' => $usuario->id,
                    'ip_address' => '127.0.0.1',
                    'created_at' => now(),
                ]);
            }
        }
    }


    /**
     * Feriados nacionales de Venezuela que caen entre $inicio y $fin, como [fecha 'Y-m-d' => nombre].
     * Los fijos se repiten cada año; Carnaval y Semana Santa se calculan desde el Domingo de Pascua.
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

    /**
     * Domingo de Pascua (algoritmo de Meeus/Jones/Butcher). No depende de la extension "calendar" de PHP.
     */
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
