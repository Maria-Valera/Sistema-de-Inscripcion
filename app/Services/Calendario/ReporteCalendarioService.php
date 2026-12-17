<?php

namespace App\Services\Calendario;

use App\Enums\CategoriaDia;
use App\Models\AutoridadFirmante;
use App\Models\CalendarioAcademico;
use App\Models\CalendarioDia;
use App\Models\Institucion;
use App\Models\Lapso;
use Carbon\Carbon;

class ReporteCalendarioService
{
    private const MESES_ES = [
        1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
        5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
        9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
    ];

    /**
     * Datos estructurados mes por mes para el Reporte PDF del Calendario Escolar con Actividades.
     */
    public function datosCalendarioPdf(CalendarioAcademico $calendario): array
    {
        // Asegura que incluso calendarios antiguos tengan los feriados nacionales por defecto
        (new FeriadosNacionalesService())->poblarFeriadosPorDefecto($calendario);

        $calendario->loadMissing(['anioEscolar', 'dias' => fn ($q) => $q->orderBy('fecha')]);
        $anio = $calendario->anioEscolar;
        $lapsos = Lapso::where('anio_escolar_id', $anio->id)->orderBy('numero')->get();
        $institucion = Institucion::plantelActivo();
        $logoPath = $this->resolverLogoPath($institucion);

        $diasPorFecha = $calendario->dias
            ->filter(fn (CalendarioDia $d) => $d->fecha !== null)
            ->groupBy(fn (CalendarioDia $d) => $d->fecha->toDateString());

        $hitosLapsosPorFecha = [];
        foreach ($lapsos as $l) {
            $hitosLapsosPorFecha[$l->fecha_inicio->toDateString()][] = "Inicio de {$l->nombre}";
            $hitosLapsosPorFecha[$l->fecha_fin->toDateString()][] = "Cierre de {$l->nombre}";
        }

        $inicioMes = $anio->inicio_anio_escolar->copy()->startOfMonth();
        $finMes = $anio->cierre_anio_escolar->copy()->startOfMonth();
        $cursor = $inicioMes->copy();

        $meses = [];
        $paletaEncabezados = ['#1e3a8a', '#b91c1c', '#0f766e', '#1d4ed8', '#991b1b', '#0369a1'];
        $idxColor = 0;

        while ($cursor->lte($finMes)) {
            $anioNum = $cursor->year;
            $mesNum = $cursor->month;
            $primerDia = $cursor->copy()->startOfMonth();
            $ultimoDia = $cursor->copy()->endOfMonth();

            // Construir filas de 7 días (Lunes=1 .. Domingo=7)
            $semanas = [];
            $semanaActual = array_fill(1, 7, null);
            $diaCursor = $primerDia->copy();

            $actividadesMes = [];
            $feriadosEfemMes = [];

            while ($diaCursor->lte($ultimoDia)) {
                $dow = (int) $diaCursor->isoWeekday(); // 1..7
                $fStr = $diaCursor->toDateString();
                $eventosDia = $diasPorFecha->get($fStr) ?? collect();
                $hitosDia = $hitosLapsosPorFecha[$fStr] ?? [];

                $tieneNoLab = $eventosDia->contains(fn (CalendarioDia $d) => $d->categoria === CategoriaDia::NoLaborable);
                $tieneEfem = $eventosDia->contains(fn (CalendarioDia $d) => $d->es_efemeride);
                $tieneAct = $eventosDia->contains(fn (CalendarioDia $d) => $d->categoria === CategoriaDia::Laborable && ! $d->es_efemeride);
                $primerColor = $eventosDia->first()?->color?->hex();

                $semanaActual[$dow] = [
                    'numero' => $diaCursor->day,
                    'es_finde' => $dow >= 6,
                    'en_rango' => $diaCursor->between($anio->inicio_anio_escolar, $anio->cierre_anio_escolar),
                    'no_laborable' => $tieneNoLab,
                    'efemeride' => $tieneEfem,
                    'actividad' => $tieneAct,
                    'hito_lapso' => $hitosDia !== [],
                    'color_hex' => $primerColor,
                ];

                foreach ($hitosDia as $hito) {
                    $actividadesMes[] = [
                        'dia' => $diaCursor->day,
                        'texto' => $hito,
                        'tipo' => 'lapso',
                        'color' => '#059669',
                    ];
                }

                foreach ($eventosDia as $ev) {
                    $item = [
                        'dia' => $diaCursor->day,
                        'texto' => $ev->texto_extraido,
                        'color' => $ev->color?->hex() ?? '#475569',
                        'no_laborable' => $ev->categoria === CategoriaDia::NoLaborable,
                        'efemeride' => (bool) $ev->es_efemeride,
                    ];

                    if ($ev->categoria === CategoriaDia::NoLaborable || $ev->es_efemeride) {
                        $feriadosEfemMes[] = $item;
                    } else {
                        $actividadesMes[] = $item + ['tipo' => 'actividad'];
                    }
                }

                if ($dow === 7) {
                    $semanas[] = $semanaActual;
                    $semanaActual = array_fill(1, 7, null);
                }

                $diaCursor->addDay();
            }

            if (collect($semanaActual)->filter()->isNotEmpty()) {
                $semanas[] = $semanaActual;
            }

            $meses[] = [
                'nombre' => self::MESES_ES[$mesNum],
                'anio' => $anioNum,
                'color_header' => $paletaEncabezados[$idxColor % count($paletaEncabezados)],
                'semanas' => $semanas,
                'actividades' => $actividadesMes,
                'feriados_efemerides' => $feriadosEfemMes,
            ];

            $idxColor++;
            $cursor->addMonthNoOverflow();
        }

        return [
            'calendario' => $calendario,
            'anio' => $anio,
            'lapsos' => $lapsos,
            'institucion' => $institucion,
            'logo_path' => $logoPath,
            'meses' => $meses,
            'total_feriados' => $calendario->dias->where('categoria', CategoriaDia::NoLaborable)->count(),
            'total_actividades' => $calendario->dias->where('categoria', CategoriaDia::Laborable)->where('es_efemeride', false)->count(),
            'total_efemerides' => $calendario->dias->where('es_efemeride', true)->count(),
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
        ];
    }

    /**
     * Datos semanales para el Cronograma de Actividades del Momento Pedagógico (fiel al formato del liceo):
     * calcula automáticamente los días hábiles descontando sábados, domingos y días no laborables del calendario.
     */
    public function datosCronogramaPdf(CalendarioAcademico $calendario, Lapso $lapso): array
    {
        (new FeriadosNacionalesService())->poblarFeriadosPorDefecto($calendario);

        $calendario->loadMissing('anioEscolar');
        $lapso->loadMissing(['cortes' => fn ($q) => $q->orderBy('numero')]);

        $anio = $calendario->anioEscolar;
        $institucion = Institucion::plantelActivo();
        $logoPath = $this->resolverLogoPath($institucion);

        $diasDelLapso = $calendario->dias()
            ->whereBetween('fecha', [$lapso->fecha_inicio->toDateString(), $lapso->fecha_fin->toDateString()])
            ->orderBy('fecha')
            ->get();

        $diasPorFecha = $diasDelLapso->groupBy(fn (CalendarioDia $d) => $d->fecha->toDateString());

        $cortesPorFecha = [];
        foreach ($lapso->cortes as $c) {
            if ($c->fecha_fin) {
                $cortesPorFecha[$c->fecha_fin->toDateString()][] = "Entrega / Cierre de {$c->nombre} al Dpto. de Evaluación y Control de Estudio";
            }
        }

        // Dividir el rango del lapso en semanas (Lunes a Viernes, respetando inicio y fin exactos del lapso)
        $semanas = [];
        $cursor = $lapso->fecha_inicio->copy();
        $finLapso = $lapso->fecha_fin->copy();
        $numSemana = 1;

        while ($cursor->lte($finLapso)) {
            // Saltar fin de semana si el cursor cae sábado o domingo
            if ($cursor->isoWeekday() >= 6) {
                $cursor->next(Carbon::MONDAY);
                continue;
            }

            $inicioSem = $cursor->copy();
            $viernesSem = $inicioSem->copy()->endOfWeek(Carbon::FRIDAY);
            $finSem = $viernesSem->gt($finLapso) ? $finLapso->copy() : $viernesSem;

            $diasHabiles = 0;
            $textosActividades = [];
            $programacionesManuales = [];
            $hayNoLabEstudiantes = false;
            $hayEventosPersonal = false;
            $hayEventosEstudiantes = false;

            if ($numSemana === 1) {
                $textosActividades[] = "INICIO DE {$lapso->nombre} (Año Escolar {$anio->inicio_anio_escolar->format('Y')}-{$anio->cierre_anio_escolar->format('Y')})";
            }

            $d = $inicioSem->copy();
            while ($d->lte($finSem)) {
                $fStr = $d->toDateString();
                $eventosDia = $diasPorFecha->get($fStr) ?? collect();

                $esNoLab = $eventosDia->contains(fn (CalendarioDia $ev) => $ev->categoria === CategoriaDia::NoLaborable && $ev->aplica_estudiantes);
                if (! $esNoLab) {
                    $diasHabiles++;
                } else {
                    $hayNoLabEstudiantes = true;
                }

                foreach ($eventosDia as $ev) {
                    $prefijo = $ev->categoria === CategoriaDia::NoLaborable ? '[Asueto] ' : '';
                    $textosActividades[] = $prefijo . $ev->texto_extraido . ' (' . $d->format('d/m') . ')';
                    if (filled($ev->programacion)) {
                        $programacionesManuales[] = trim($ev->programacion);
                    }
                    if ($ev->aplica_personal) {
                        $hayEventosPersonal = true;
                    }
                    if ($ev->aplica_estudiantes) {
                        $hayEventosEstudiantes = true;
                    }
                }

                foreach ($cortesPorFecha[$fStr] ?? [] as $hitoCorte) {
                    $textosActividades[] = $hitoCorte;
                }

                $d->addDay();
            }

            if ($finSem->equalTo($finLapso)) {
                $textosActividades[] = "CULMINA {$lapso->nombre} · Entrega de notas y boletines";
            }

            if ($textosActividades === []) {
                $textosActividades[] = 'ACTIVIDADES PEDAGÓGICAS';
            }

            $programacionesUnicas = array_values(array_unique($programacionesManuales));
            if ($programacionesUnicas !== []) {
                $programacion = implode("\n", $programacionesUnicas);
            } elseif ($diasHabiles === 0 && $hayNoLabEstudiantes) {
                $programacion = 'Asueto / Días No Laborables';
            } elseif ($hayEventosPersonal && ! $hayEventosEstudiantes) {
                $programacion = 'Equipo Directivo / Docente / Administrativo';
            } else {
                $programacion = 'Equipo Directivo / Docente / Administrativo';
            }

            $semanas[] = [
                'numero' => str_pad((string) $numSemana, 2, '0', STR_PAD_LEFT),
                'dias_habiles' => $diasHabiles,
                'fecha_desde' => $inicioSem->format('d/m/Y'),
                'fecha_hasta' => $finSem->format('d/m/Y'),
                'actividades' => array_unique($textosActividades),
                'programacion' => $programacion,
            ];

            $numSemana++;
            $cursor = $finSem->copy()->next(Carbon::MONDAY);
        }

        // Autoridades firmantes reales del año escolar (Control de Estudios y Evaluación)
        $autoridades = AutoridadFirmante::with('persona')
            ->where('anio_escolar_id', $anio->id)
            ->get()
            ->keyBy('cargo');

        $coordControl = $autoridades->get('coordinador_control_estudios')?->persona;
        $coordEvaluacion = $autoridades->get('coordinador_evaluacion')?->persona;

        $nombrePersona = fn ($p) => $p ? trim(($p->primer_nombre ?? '') . ' ' . ($p->primer_apellido ?? '')) : null;

        return [
            'calendario' => $calendario,
            'anio' => $anio,
            'lapso' => $lapso,
            'institucion' => $institucion,
            'logo_path' => $logoPath,
            'semanas' => $semanas,
            'total_dias_habiles' => collect($semanas)->sum('dias_habiles'),
            'observaciones' => $diasDelLapso->take(10),
            'coord_control' => $nombrePersona($coordControl) ?? 'Coord. Control de Estudio',
            'coord_evaluacion' => $nombrePersona($coordEvaluacion) ?? 'Coord. Dpto. de Evaluación',
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
        ];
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
