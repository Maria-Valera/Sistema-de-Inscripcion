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

    public function representadosIndex()
    {
        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        $alumnos = collect();

        $repAuth = auth()->user()?->representante?->loadMissing(['persona.tipoDocumento', 'persona.prefijoTelefono']);
        $repPersona = $repAuth?->persona;
        $repNombre = $repPersona
            ? trim(($repPersona->primer_nombre ?? '') . ' ' . ($repPersona->primer_apellido ?? ''))
            : (auth()->user()->name ?? 'Representante');
        $repTelefono = $repPersona?->telefono
            ? trim(($repPersona->prefijoTelefono?->prefijo ?? '') . ' ' . $repPersona->telefono)
            : 'No registrado';
        $repEmail = $repPersona?->email ?? (auth()->user()->email ?? 'No registrado');

        if (auth()->check()) {
            $alumnos = \App\Models\Alumno::visiblesParaRepresentante(auth()->user())
                ->with([
                    'persona.tipoDocumento',
                    'persona.genero',
                    'persona.prefijoTelefono',
                    'persona.localidad.municipio.estado',
                    'lateralidad',
                    'etniaIndigena',
                    'inscripciones' => function ($q) use ($anioActivo) {
                        if ($anioActivo) {
                            $q->where('anio_escolar_id', $anioActivo->id);
                        }
                        $q->whereNull('fecha_retiro')
                            ->with([
                                'grado',
                                'seccion.docenteGuia.docente.persona',
                                'anioEscolar',
                                'asignacionNotaMiembro.cargaAcademica.grupoEstable',
                                'asignacionNotaMiembro.cargaAcademica.docente.persona',
                            ])
                            ->latest('id');
                    },
                ])
                ->get();
        }

        $representados = $alumnos->map(function ($alumno) use ($anioActivo, $repNombre, $repTelefono, $repEmail) {
            $persona = $alumno->persona;
            $nombre = trim(implode(' ', array_filter([
                $persona->primer_nombre ?? '',
                $persona->segundo_nombre ?? '',
                $persona->primer_apellido ?? '',
                $persona->segundo_apellido ?? '',
            ])));
            $iniciales = strtoupper(
                mb_substr((string) ($persona->primer_nombre ?? 'E'), 0, 1)
                . mb_substr((string) ($persona->primer_apellido ?? ''), 0, 1)
            );
            $tipoDoc = $persona->tipoDocumento?->nombre ?? 'V';
            $cedula = !empty($persona->numero_documento)
                ? "{$tipoDoc}-{$persona->numero_documento}"
                : 'Sin cédula';

            $telefono = $persona?->telefono
                ? trim(($persona->prefijoTelefono?->prefijo ?? '') . ' ' . $persona->telefono)
                : 'No registrado';

            $localidad = $persona?->localidad;
            $ubicacion = $localidad
                ? trim(implode(', ', array_filter([
                    $persona->direccion ?? null,
                    $localidad->nombre_localidad ?? null,
                    $localidad->municipio?->nombre_municipio ?? null,
                    $localidad->municipio?->estado?->nombre_estado ?? null,
                ])))
                : ($persona->direccion ?: 'No registrada');

            $inscripcion = $alumno->inscripciones->first();
            $docenteGuia = $inscripcion?->seccion?->docenteGuia?->docente?->persona;
            $nombreGuia = $docenteGuia
                ? trim(($docenteGuia->primer_nombre ?? '') . ' ' . ($docenteGuia->primer_apellido ?? ''))
                : 'Sin asignar';

            $horario = $this->construirHorarioRepresentado($inscripcion, $anioActivo);

            return [
                'id' => $alumno->id,
                'nombre' => $nombre !== '' ? $nombre : 'Estudiante',
                'iniciales' => $iniciales !== '' ? $iniciales : 'E',
                'cedula' => $cedula,
                'email' => $persona->email ?: 'No registrado',
                'telefono' => $telefono,
                'genero' => $persona->genero?->genero ?? 'No especificado',
                'fecha_nacimiento' => $persona->fecha_nacimiento ? $persona->fecha_nacimiento->format('d/m/Y') : 'No registrada',
                'direccion' => $ubicacion !== '' ? $ubicacion : 'No registrada',
                'lateralidad' => $alumno->lateralidad?->lateralidad ?? 'No registrada',
                'etnia' => $alumno->etniaIndigena?->etnia ?? 'No aplica',
                'activa' => (bool) $inscripcion,
                'nivel' => $inscripcion?->grado ? $inscripcion->grado->numero_grado . '° Año' : 'Sin inscripción activa',
                'seccion' => $inscripcion?->seccion ? 'Sección ' . $inscripcion->seccion->nombre : 'Sin sección',
                'numero_lista' => $inscripcion?->numero_lista ? '#' . $inscripcion->numero_lista : 'Sin asignar',
                'docente_guia' => $nombreGuia,
                'grupo_estable' => $inscripcion?->asignacionNotaMiembro?->cargaAcademica?->grupoEstable?->nombre ?? 'Sin grupo asignado',
                'anio_escolar' => $anioActivo
                    ? ($anioActivo->inicio_anio_escolar->format('Y') . ' - ' . $anioActivo->cierre_anio_escolar->format('Y'))
                    : 'No definido',
                'representante_nombre' => $repNombre,
                'representante_telefono' => $repTelefono,
                'representante_email' => $repEmail,
                'horario_items' => $horario['items'],
                'horario_bloques' => $horario['bloques'],
                'horario_dias' => $horario['dias'],
                'horario_matriz' => $horario['matriz'],
                'horario_recesos' => $horario['recesos'],
                'horario_reservados' => $horario['reservados'],
            ];
        });

        return view('representante.representados.index', [
            'representados' => $representados,
            'anioEscolarActivo' => (bool) $anioActivo,
        ]);
    }

    public function representadoFichaPdf(\App\Models\Alumno $alumno)
    {
        $this->autorizarRepresentado($alumno);

        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        $alumno->load([
            'persona.tipoDocumento',
            'persona.genero',
            'persona.prefijoTelefono',
            'persona.localidad.municipio.estado',
            'lateralidad',
            'etniaIndigena',
            'ordenNacimiento',
            'inscripciones' => function ($q) use ($anioActivo) {
                if ($anioActivo) {
                    $q->where('anio_escolar_id', $anioActivo->id);
                }
                $q->whereNull('fecha_retiro')
                    ->with(['grado', 'seccion.docenteGuia.docente.persona', 'anioEscolar', 'asignacionNotaMiembro.cargaAcademica.grupoEstable'])
                    ->latest('id');
            },
        ]);

        $institucion = \App\Models\Institucion::first();
        $inscripcion = $alumno->inscripciones->first();
        $cedula = $alumno->persona?->numero_documento ?: $alumno->id;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('representante.representados.pdf.ficha', [
            'alumno' => $alumno,
            'inscripcion' => $inscripcion,
            'anioActivo' => $anioActivo,
            'institucion' => $institucion,
        ])->setPaper('letter', 'portrait');

        return $pdf->download("ficha-estudiante-{$cedula}.pdf");
    }

    public function representadoHorarioPdf(\App\Models\Alumno $alumno)
    {
        $this->autorizarRepresentado($alumno);

        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        $alumno->load([
            'persona.tipoDocumento',
            'inscripciones' => function ($q) use ($anioActivo) {
                if ($anioActivo) {
                    $q->where('anio_escolar_id', $anioActivo->id);
                }
                $q->whereNull('fecha_retiro')
                    ->with(['grado', 'seccion.docenteGuia.docente.persona', 'asignacionNotaMiembro.cargaAcademica.grupoEstable'])
                    ->latest('id');
            },
        ]);

        $institucion = \App\Models\Institucion::first();
        $inscripcion = $alumno->inscripciones->first();
        $horario = $this->construirHorarioRepresentado($inscripcion, $anioActivo);
        $cedula = $alumno->persona?->numero_documento ?: $alumno->id;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('representante.representados.pdf.horario', [
            'alumno' => $alumno,
            'inscripcion' => $inscripcion,
            'anioActivo' => $anioActivo,
            'institucion' => $institucion,
            'bloques' => $horario['bloques'],
            'dias' => $horario['dias'],
            'matriz' => $horario['matriz'],
        ])->setPaper('letter', 'landscape');

        return $pdf->download("horario-estudiante-{$cedula}.pdf");
    }

    private function autorizarRepresentado(\App\Models\Alumno $alumno): void
    {
        $permitido = auth()->check() && \App\Models\Alumno::visiblesParaRepresentante(auth()->user())
            ->where('alumnos.id', $alumno->id)
            ->exists();

        if (!$permitido) {
            abort(403, 'No tienes permiso para acceder a la información de este estudiante.');
        }
    }

    private function construirHorarioRepresentado(?\App\Models\Inscripcion $inscripcion, ?AnioEscolar $anioActivo): array
    {
        $dias = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
        ];

        $bloques = [];
        $recesos = [];
        $configService = app(\App\Services\ConfiguracionHorarioService::class);
        $config = $configService->actual();
        if ($config) {
            $bloques = $configService->bloques($config)->map(function ($info, $num) {
                return [
                    'numero' => (int) $num,
                    'inicio' => $info['inicio'],
                    'fin' => $info['fin'],
                ];
            })->values()->all();

            foreach (($config->recesos ?? []) as $receso) {
                $despuesDe = (int) ($receso['despues_de_bloque'] ?? 0);
                $duracion = (int) ($receso['duracion_min'] ?? 0);
                if ($despuesDe > 0 && $duracion > 0) {
                    $recesos[$despuesDe] = $duracion;
                }
            }
        }

        $reservados = [];
        if ($anioActivo) {
            $bloquesReservados = \App\Models\BloqueReservado::where('anio_escolar_id', $anioActivo->id)->get();
            foreach ($bloquesReservados as $res) {
                $diaVal = $res->dia instanceof \App\Enums\Dia ? $res->dia->value : (int) $res->dia;
                $reservados[(int) $res->bloque][$diaVal] = $res->tipo === 'acto_civico'
                    ? 'Acto Cívico'
                    : ($res->tipo === 'orientacion' ? 'Orientación' : 'Reservado');
            }
        }

        $matriz = [];
        $items = [];

        if (!$inscripcion || !$inscripcion->seccion_id || !$anioActivo) {
            return [
                'bloques' => $bloques,
                'dias' => $dias,
                'matriz' => $matriz,
                'recesos' => $recesos,
                'reservados' => $reservados,
                'items' => $items,
            ];
        }

        $asignaciones = \App\Models\HorarioAsignacion::where('anio_escolar_id', $anioActivo->id)
            ->whereHas('cargaAcademica', function ($q) use ($inscripcion) {
                $q->whereHas('gradoSeccion', fn ($gs) => $gs->where('seccion_id', $inscripcion->seccion_id));
                if ($inscripcion->asignacionNotaMiembro?->carga_academica_id) {
                    $q->orWhere('id', $inscripcion->asignacionNotaMiembro->carga_academica_id);
                }
            })
            ->with(['cargaAcademica.areaFormacion', 'cargaAcademica.grupoEstable', 'cargaAcademica.docente.persona', 'aula'])
            ->orderBy('dia')
            ->orderBy('bloque')
            ->get();

        $bloquesMap = collect($bloques)->keyBy('numero');

        foreach ($asignaciones as $asig) {
            $carga = $asig->cargaAcademica;
            $materia = $carga?->areaFormacion?->nombre_area_formacion
                ?? $carga?->grupoEstable?->nombre
                ?? 'Actividad';
            $docentePersona = $carga?->docente?->persona;
            $docente = $docentePersona
                ? trim(($docentePersona->primer_nombre ?? '') . ' ' . ($docentePersona->primer_apellido ?? ''))
                : 'Por asignar';
            $aula = $asig->aula?->nombre_aula ?? 'Aula asignada';
            $bloqueInfo = $bloquesMap->get($asig->bloque);
            $hora = $bloqueInfo ? ($bloqueInfo['inicio'] . ' - ' . $bloqueInfo['fin']) : ('Bloque ' . $asig->bloque);

            $celda = [
                'dia' => $dias[$asig->dia] ?? ('Día ' . $asig->dia),
                'bloque' => $asig->bloque,
                'hora' => $hora,
                'materia' => $materia,
                'docente' => $docente,
                'aula' => $aula,
            ];

            $matriz[$asig->bloque][$asig->dia] = $celda;
            $items[] = $celda;
        }

        return [
            'bloques' => $bloques,
            'dias' => $dias,
            'matriz' => $matriz,
            'recesos' => $recesos,
            'reservados' => $reservados,
            'items' => $items,
        ];
    }
}
