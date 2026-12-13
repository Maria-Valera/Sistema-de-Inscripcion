<?php

namespace App\Http\Controllers;

use App\Models\AnioEscolar;

class PortalRepresentanteController extends Controller
{
    public function index()
    {
        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        $calendario = $anioActivo
            ? \App\Models\CalendarioAcademico::where('anio_escolar_id', $anioActivo->id)->first()
            : null;

        $ventanasGrupos = [
            'oferta' => $calendario
                ? $calendario->estadoOfertaGrupos()
                : ['estado' => 'sin_configurar', 'permite_accion' => false, 'mensaje' => 'El período para ofertar grupos estables aún no ha sido configurado.'],
            'inscripcion' => $calendario
                ? $calendario->estadoInscripcionGrupos()
                : ['estado' => 'sin_configurar', 'permite_accion' => false, 'mensaje' => 'El período para inscribir en grupos estables aún no ha sido configurado.'],
        ];

        $mesesCortos = [
            1 => 'ENE', 2 => 'FEB', 3 => 'MAR', 4 => 'ABR',
            5 => 'MAY', 6 => 'JUN', 7 => 'JUL', 8 => 'AGO',
            9 => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DIC',
        ];

        $eventosMes = collect();
        if ($calendario) {
            $hoy = now();
            $queryMes = $calendario->dias()
                ->whereYear('fecha', $hoy->year)
                ->whereMonth('fecha', $hoy->month);

            $diasMes = (clone $queryMes)
                ->whereDate('fecha', '>=', $hoy->toDateString())
                ->orderBy('fecha')
                ->limit(4)
                ->get();

            if ($diasMes->isEmpty()) {
                $diasMes = $queryMes->orderBy('fecha')->limit(4)->get();
            }

            $eventosMes = $diasMes->map(function ($dia) use ($mesesCortos) {
                return [
                    'dia' => $dia->fecha->format('d'),
                    'mes' => $mesesCortos[(int) $dia->fecha->format('n')] ?? strtoupper($dia->fecha->format('M')),
                    'titulo' => $dia->texto_extraido,
                    'descripcion' => $dia->es_efemeride ? 'Efeméride' : ($dia->categoria?->value === 'no_laborable' ? 'No laborable' : 'Actividad escolar'),
                    'color' => $dia->color ? $dia->color->hex() : '#4A6FC1',
                ];
            });
        }

        $representados = collect();
        if (auth()->check()) {
            $alumnos = \App\Models\Alumno::visiblesParaRepresentante(auth()->user())
                ->with([
                    'persona.tipoDocumento',
                    'inscripciones' => function ($q) use ($anioActivo) {
                        if ($anioActivo) {
                            $q->where('anio_escolar_id', $anioActivo->id);
                        }
                        $q->whereNull('fecha_retiro')
                            ->with(['grado', 'seccion', 'asignacionNotaMiembro.cargaAcademica.grupoEstable'])
                            ->latest('id');
                    },
                ])
                ->get();

            $representados = $alumnos->map(function ($alumno) {
                $persona = $alumno->persona;
                $nombre = trim(($persona->primer_nombre ?? '') . ' ' . ($persona->primer_apellido ?? ''));
                $iniciales = strtoupper(
                    mb_substr((string) ($persona->primer_nombre ?? 'E'), 0, 1)
                    . mb_substr((string) ($persona->primer_apellido ?? ''), 0, 1)
                );
                $tipoDoc = $persona->tipoDocumento?->nombre ?? 'V';
                $cedula = !empty($persona->numero_documento)
                    ? "{$tipoDoc}-{$persona->numero_documento}"
                    : 'Sin cédula';

                $inscripcion = $alumno->inscripciones->first();

                return [
                    'id' => $alumno->id,
                    'nombre' => $nombre !== '' ? $nombre : 'Estudiante',
                    'iniciales' => $iniciales !== '' ? $iniciales : 'E',
                    'cedula' => $cedula,
                    'nivel' => $inscripcion?->grado ? $inscripcion->grado->numero_grado . '° Año' : 'Sin inscripción activa',
                    'seccion' => $inscripcion?->seccion ? 'Sección ' . $inscripcion->seccion->nombre : 'Sin sección',
                    'grupo_estable' => $inscripcion?->asignacionNotaMiembro?->cargaAcademica?->grupoEstable?->nombre,
                ];
            });
        }

        return view('representante.portal.index', [
            'anioEscolarActivo' => (bool) $anioActivo,
            'ventanasGrupos' => $ventanasGrupos,
            'eventosMes' => $eventosMes,
            'representados' => $representados,
        ]);
    }

    public function prosecucionIndex()
    {
        $inscripciones = [];
        
        if (auth()->check()) {
            $alumnosIds = \App\Models\Alumno::visiblesParaRepresentante(auth()->user())->pluck('id');

            $inscs = \App\Models\Inscripcion::where('tipo_inscripcion', 'prosecucion')
                ->whereIn('alumno_id', $alumnosIds)
                ->with(['alumno.persona', 'grado', 'seccion', 'anioEscolar'])
                ->get();

            foreach ($inscs as $ins) {
                $inscripciones[] = [
                    'id' => $ins->id,
                    'estudiante' => $ins->alumno->persona->primer_nombre . ' ' . $ins->alumno->persona->primer_apellido,
                    'cedula' => $ins->alumno->persona->numero_documento,
                    'grado' => $ins->grado ? $ins->grado->numero_grado . ' ° Nivel' : 'Sin grado',
                    'seccion' => $ins->seccion ? $ins->seccion->nombre : 'Sin sección',
                    'estado' => $ins->status,
                    'fecha' => $ins->created_at->format('d/m/Y'),
                ];
            }
        }

        return view('representante.prosecucion.index', [
            'inscripciones' => $inscripciones,
            'anioEscolarActivo' => AnioEscolar::activos()->exists(),
        ]);
    }

    public function prosecucionCreate()
    {
        return view('representante.prosecucion.create', [
            'anioEscolarActivo' => AnioEscolar::activos()->exists(),
        ]);
    }

    public function carnetIndex()
    {
        $representados = [];

        if (auth()->check()) {
            $alumnos = \App\Models\Alumno::visiblesParaRepresentante(auth()->user())
                ->with([
                    'persona',
                    'inscripciones' => function ($q) {
                        $q->with(['grado', 'seccion', 'anioEscolar'])->latest('id');
                    }
                ])
                ->get();

            foreach ($alumnos as $alumno) {
                $ins = $alumno->inscripciones->first();
                if ($ins) {
                    $representados[] = [
                        'id' => $alumno->id,
                        'nombre' => $alumno->persona->primer_nombre . ' ' . $alumno->persona->primer_apellido,
                        'cedula' => 'V-' . number_format((int)$alumno->persona->numero_documento, 0, ',', '.'),
                        'grado' => $ins->grado ? $ins->grado->numero_grado . ' ° Nivel' : 'Sin grado',
                        'seccion' => $ins->seccion ? 'Sección ' . $ins->seccion->nombre : 'Sin sección',
                        'anio' => $ins->anioEscolar ? ($ins->anioEscolar->inicio_anio_escolar->format('Y') . ' - ' . $ins->anioEscolar->cierre_anio_escolar->format('Y')) : 'No definido',
                        'foto' => null,
                    ];
                }
            }
        }

        // Fallback si no tiene inscritos
        if (empty($representados)) {
            $representados = [
                [
                    'id' => 1,
                    'nombre' => 'José Gregorio Hernández (Ejemplo)',
                    'cedula' => 'V-25.111.222',
                    'grado' => '4to Año',
                    'seccion' => 'Sección A',
                    'anio' => '2025-2026',
                    'foto' => null,
                ]
            ];
        }

        return view('representante.carnet.index', [
            'representados' => $representados,
            'estudianteSeleccionado' => $representados[0],
        ]);
    }

    public function carnetImprimir()
    {
        $estudiante = [
            'nombre' => request('nombre', 'José Gregorio Hernández'),
            'cedula' => request('cedula', 'V-25.111.222'),
            'grado' => request('grado', '4to Año'),
            'seccion' => request('seccion', 'Sección A'),
            'anio' => request('anio', '2025-2026'),
            'codigo' => request('codigo', 'CARNET-2026-00125'),
        ];

        return view('representante.carnet.imprimir', compact('estudiante'));
    }
}
