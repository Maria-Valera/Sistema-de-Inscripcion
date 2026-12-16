<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\AreaFormacion;
use App\Models\Seccion;
use App\Models\Docente;
use App\Models\HorarioAsignacion;
use App\Models\Aula;
use App\Models\Institucion;
use App\Support\AnioEscolarSeleccionado;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\ConfiguracionHorario;
use App\Models\BloqueReservado;
use App\Models\CargaAcademica;
use App\Enums\Dia;
use App\Services\ValidadorHorarioService;
use App\Services\ConfiguracionHorarioService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HorarioController extends Controller
{
    protected ValidadorHorarioService $validador;
    protected ConfiguracionHorarioService $configuracionHorarioService;

    public function __construct(ValidadorHorarioService $validador, ConfiguracionHorarioService $configuracionHorarioService)
    {
        $this->validador = $validador;
        $this->configuracionHorarioService = $configuracionHorarioService;
    }

    //muestra horarios en formato API
    public function IndexApi()
    {
        $anio = AnioEscolarSeleccionado::modelo();
        if (!$anio) {
            return response()->json([]);
        }

        $asignaciones = HorarioAsignacion::where('anio_escolar_id', $anio->id)
            ->with([
                'cargaAcademica.docente.persona',
                'cargaAcademica.areaFormacion',
                'cargaAcademica.gradoSeccion.seccion',
                'cargaAcademica.gradoSeccion.grado',
                'aula'
            ])
            ->get();

        $resultado = $asignaciones->map(function ($a) {
            $diaVal = $a->dia instanceof Dia ? $a->dia->value : (int) $a->dia;
            $diaEnum = Dia::tryFrom($diaVal);
            $docente = $a->cargaAcademica?->docente;
            $materia = $a->cargaAcademica?->areaFormacion;
            $seccion = $a->cargaAcademica?->gradoSeccion?->seccion;
            $grado = $a->cargaAcademica?->gradoSeccion?->grado ?? $seccion?->grado;

            return [
                'id' => $a->id,
                'dia' => [
                    'id' => $diaVal,
                    'nombre_dia' => $diaEnum?->label() ?? ('Día ' . $diaVal),
                ],
                'bloque' => [
                    'id' => (int) $a->bloque,
                    'bloque' => (int) $a->bloque,
                ],
                'docente' => $docente ? [
                    'id' => $docente->id,
                    'nombre' => $docente->nombre_completo
                ] : null,
                'materia' => $materia ? [
                    'id' => $materia->id,
                    'nombre' => $materia->nombre_area_formacion,
                    'tipo_aula_requerida' => $materia->tipo_aula_requerida ?? 'normal'
                ] : null,
                'aula' => $a->aula,
                'seccion' => $seccion,
                'seccion_id' => $seccion?->id,
                'seccion_nombre' => $seccion?->nombre ?? 'Sin Sección',
                'grado' => $grado,
                'cargaAcademica' => [
                    'id' => $a->carga_academica_id,
                    'docente' => $docente ? [
                        'id' => $docente->id,
                        'nombre' => $docente->nombre_completo
                    ] : null,
                    'areaFormacion' => $materia ? [
                        'id' => $materia->id,
                        'nombre' => $materia->nombre_area_formacion
                    ] : null,
                    'materia' => $materia ? [
                        'id' => $materia->id,
                        'nombre' => $materia->nombre_area_formacion
                    ] : null,
                    'seccion' => $seccion ? [
                        'id' => $seccion->id,
                        'nombre' => $seccion->nombre
                    ] : null,
                ],
            ];
        });

        return response()->json($resultado);
    }

    //devuelve todas las asignaciones (HorarioAsignacion) de una sección para el modal "Ver Horario"
    public function showApi($grado_id, $seccion_id)
    {
        $anioEscolarActivo = AnioEscolarSeleccionado::modelo();

        if (!$anioEscolarActivo) {
            return response()->json(['message' => 'No hay año escolar seleccionado.'], 404);
        }

        $seccion = Seccion::with('grado')
            ->where('id', $seccion_id)
            ->where('grado_id', $grado_id)
            ->first();

        if (!$seccion) {
            return response()->json(['message' => 'La sección no pertenece al grado indicado.'], 404);
        }

        $config = $this->configuracionHorarioService->actual();

        $asignacionesRaw = HorarioAsignacion::where('anio_escolar_id', $anioEscolarActivo->id)
            ->whereHas('cargaAcademica.gradoSeccion', function ($q) use ($seccion, $grado_id) {
                $q->where('seccion_id', $seccion->id);
            })
            ->with(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'aula'])
            ->orderBy('dia')
            ->orderBy('bloque')
            ->get();

        $maxBloqueAsignado = (int) ($asignacionesRaw->max('bloque') ?? 0);
        $numeroBloques = max((int) $config->numero_bloques, $maxBloqueAsignado, 8);
        $bloquesCalculados = $this->configuracionHorarioService->bloques($config, $numeroBloques);

        $asignaciones = $asignacionesRaw
            ->map(function ($a) use ($seccion) {
                $carga = $a->cargaAcademica;
                $docente = $carga?->docente;
                $persona = $docente?->persona;
                $materia = $carga?->areaFormacion;
                $diaVal = $a->dia instanceof Dia ? $a->dia->value : (int) $a->dia;
                $bloqueVal = (int) $a->bloque;
                $diaEnum = Dia::tryFrom($diaVal);
                $docenteNombre = $persona ? trim($persona->primer_nombre . ' ' . $persona->primer_apellido) : null;
                $materiaNombre = $materia?->nombre_area_formacion;
                $aulaNombre = $a->aula?->nombre_aula;

                return [
                    'id' => $a->id,
                    'carga_academica_id' => $a->carga_academica_id,
                    'dia' => $diaVal,
                    'dia_nombre' => $diaEnum?->label() ?? ('Día ' . $diaVal),
                    'bloque' => $bloqueVal,
                    'fijada' => (bool) $a->fijada,
                    'docente_id' => $docente?->id,
                    'docente' => $docenteNombre,
                    'docente_nombre' => $docenteNombre,
                    'materia_id' => $materia?->id,
                    'materia' => $materiaNombre,
                    'materia_nombre' => $materiaNombre,
                    'seccion_id' => $seccion->id,
                    'seccion_nombre' => $seccion->nombre,
                    'aula_id' => $a->aula_id,
                    'aula' => $aulaNombre,
                    'aula_nombre' => $aulaNombre,
                    'conflicto_manual' => (bool) $a->conflicto_manual,
                    'cargaAcademica' => [
                        'id' => $carga?->id,
                        'docente_id' => $docente?->id,
                        'docente' => $docente ? [
                            'id' => $docente->id,
                            'nombre' => $docenteNombre,
                        ] : null,
                        'materia' => $materia ? [
                            'id' => $materia->id,
                            'nombre' => $materiaNombre,
                        ] : null,
                        'areaFormacion' => $materia ? [
                            'id' => $materia->id,
                            'nombre' => $materiaNombre,
                        ] : null,
                        'seccion' => [
                            'id' => $seccion->id,
                            'nombre' => $seccion->nombre,
                        ],
                    ],
                ];
            })
            ->values();

        // Consultar docentes asignados a la sección mediante CargaAcademica
        $cargasSeccion = CargaAcademica::whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anioEscolarActivo->id))
            ->whereHas('gradoSeccion', fn($q) => $q->where('seccion_id', $seccion->id))
            ->with(['docente.persona', 'areaFormacion'])
            ->get();

        $docentesMap = [];
        foreach ($cargasSeccion as $carga) {
            $docente = $carga->docente;
            if (!$docente) continue;
            $docId = $docente->id;
            $persona = $docente->persona;
            $nombre = $persona ? trim($persona->primer_nombre . ' ' . $persona->primer_apellido) : ('Docente #' . $docId);
            $materiaNombre = $carga->areaFormacion?->nombre_area_formacion;

            if (!isset($docentesMap[$docId])) {
                $docentesMap[$docId] = [
                    'id' => $docId,
                    'nombre' => $nombre,
                    'materias' => [],
                ];
            }
            if ($materiaNombre && !in_array($materiaNombre, $docentesMap[$docId]['materias'], true)) {
                $docentesMap[$docId]['materias'][] = $materiaNombre;
            }
        }
        $docentes = array_values($docentesMap);

        $dias = collect(Dia::cases())->map(fn(Dia $d) => [
            'id' => $d->value,
            'dia' => $d->value,
            'nombre_dia' => $d->label(),
            'nombre' => $d->label(),
        ])->values();

        $bloques = [];
        for ($b = 1; $b <= $numeroBloques; $b++) {
            $info = $bloquesCalculados->get($b, ['inicio' => '07:00', 'fin' => '07:45']);
            $bloques[] = [
                'id' => $b,
                'bloque' => $b,
                'hora_inicio' => $info['inicio'],
                'hora_fin' => $info['fin'],
            ];
        }

        $reservados = BloqueReservado::where('anio_escolar_id', $anioEscolarActivo->id)
            ->get(['dia', 'bloque'])
            ->map(fn($r) => [
                'dia' => $r->dia instanceof Dia ? $r->dia->value : (is_object($r->dia) && isset($r->dia->value) ? $r->dia->value : (int) $r->dia),
                'bloque' => (int) $r->bloque,
                'motivo' => 'Reservado',
            ])
            ->values();

        return response()->json([
            'grado' => [
                'id' => $seccion->grado?->id,
                'numero_grado' => $seccion->grado?->numero_grado,
                'nombre' => $seccion->grado ? ($seccion->grado->numero_grado . '° Año') : null,
            ],
            'seccion' => [
                'id' => $seccion->id,
                'nombre' => $seccion->nombre,
            ],
            'anio_escolar' => $anioEscolarActivo->nombre_periodo ?? ($anioEscolarActivo->inicio_anio . '-' . $anioEscolarActivo->fin_anio),
            'anio_escolar_id' => $anioEscolarActivo->id,
            'numero_bloques' => $numeroBloques,
            'dias' => $dias,
            'bloques' => $bloques,
            'reservados' => $reservados,
            'docentes' => $docentes,
            'asignaciones' => $asignaciones,
            'configuracion' => [
                'hora_inicio' => is_string($config->hora_inicio) ? $config->hora_inicio : (is_object($config->hora_inicio) ? $config->hora_inicio->format('H:i:s') : '07:00:00'),
                'duracion_bloque_min' => (int) $config->duracion_bloque_min,
                'minutos_entre_bloques' => (int) $config->minutos_entre_bloques,
                'numero_bloques' => $numeroBloques,
                'recesos' => $config->relationLoaded('recesos')
                    ? $config->recesos->pluck('duracion_min', 'despues_de_bloque')->all()
                    : $config->recesos()->pluck('duracion_min', 'despues_de_bloque')->all(),
            ],
        ]);
    }

    //muestra vista principal con grados, areas y horarios asignados
    public function index(Request $request)
    {
        $grados = Grado::where('status', true)
            ->orderBy('numero_grado', 'asc')
            ->get();

        $pensumVigenteId = \App\Models\Pensum::whereNull('anio_fin')
            ->where('status', true)
            ->orderByDesc('anio_inicio')
            ->value('id');

        $anioEscolarActivo = AnioEscolarSeleccionado::modelo();

        $areasConHorarioIds = $anioEscolarActivo
            ? CargaAcademica::whereHas('calendarioAcademico', fn ($cal) => $cal->where('anio_escolar_id', $anioEscolarActivo->id))
                ->whereHas('horarioAsignaciones')
                ->pluck('area_formacion_id')
                ->filter()
                ->unique()
                ->values()
            : collect();

        $areasFormacion = AreaFormacion::where('status', true)
            ->when($pensumVigenteId || $areasConHorarioIds->isNotEmpty(), function ($q) use ($pensumVigenteId, $areasConHorarioIds) {
                $q->where(function ($sub) use ($pensumVigenteId, $areasConHorarioIds) {
                    if ($pensumVigenteId) {
                        $sub->whereHas('grados', fn ($g) => $g->where('grado_area_formacions.pensum_id', $pensumVigenteId)->where('grado_area_formacions.status', true));
                    }
                    if ($areasConHorarioIds->isNotEmpty()) {
                        $sub->orWhereIn('id', $areasConHorarioIds);
                    }
                });
            })
            ->orderBy('nombre_area_formacion', 'asc')
            ->get();

        $secciones = Seccion::where('status', true)
            ->orderBy('nombre', 'asc')
            ->get()
            ->unique('nombre');

        $config = $this->configuracionHorarioService->actual();
        $numeroBloques = $config->numero_bloques;
        $bloquesHorarios = collect(range(1, $numeroBloques))->map(fn($b) => (object)[
            'id' => $b,
            'bloque' => $b,
            'nombre' => "Bloque {$b}",
        ]);

        $horariosAsignados = collect();
        if ($anioEscolarActivo) {
            $query = HorarioAsignacion::where('anio_escolar_id', $anioEscolarActivo->id)
                ->with(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'cargaAcademica.gradoSeccion.seccion', 'cargaAcademica.gradoSeccion.grado', 'aula']);

            // Aplicar filtros
            if ($request->filled('grado_id')) {
                $query->whereHas('cargaAcademica.gradoSeccion', function($q) use ($request) {
                    $q->where('grado_id', $request->grado_id);
                });
            }

            // El select de secciones viene con ->unique('nombre'), así que el id recibido es solo
            // representativo: se filtra por el NOMBRE de la sección para abarcar todos los grados.
            if ($request->filled('seccion_id')) {
                $nombreSeccion = Seccion::whereKey($request->seccion_id)->value('nombre');
                if ($nombreSeccion !== null) {
                    $query->whereHas('cargaAcademica.gradoSeccion.seccion', function($q) use ($nombreSeccion) {
                        $q->where('nombre', $nombreSeccion);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            // El filtro de área solo decide QUÉ secciones mostrar; el conteo y las áreas
            // se calculan con todas las asignaciones de esas secciones.
            if ($request->filled('area_formacion_id')) {
                $seccionesConArea = \App\Models\CargaAcademica::whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anioEscolarActivo->id))
                    ->where('area_formacion_id', $request->area_formacion_id)
                    ->whereHas('horarioAsignaciones')
                    ->whereHas('gradoSeccion')
                    ->with('gradoSeccion')
                    ->get()
                    ->pluck('gradoSeccion.seccion_id')
                    ->filter()
                    ->unique();

                if ($seccionesConArea->isEmpty()) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereHas('cargaAcademica.gradoSeccion', function($q) use ($seccionesConArea) {
                        $q->whereIn('seccion_id', $seccionesConArea);
                    });
                }
            }

            $asignaciones = $query->get();

            //agrupa asignaciones por grado y sección
            $horariosAsignados = $asignaciones->groupBy(function($asignacion) {
                $seccion = $asignacion->cargaAcademica?->gradoSeccion?->seccion;
                $grado = $asignacion->cargaAcademica?->gradoSeccion?->grado ?? $seccion?->grado;
                return ($grado?->numero_grado ?? '') . '-' . ($seccion?->nombre ?? '');
            })->map(function($asignacionesGrupo, $key) {
                $primeraAsignacion = $asignacionesGrupo->first();
                $seccion = $primeraAsignacion->cargaAcademica?->gradoSeccion?->seccion;
                $grado = $primeraAsignacion->cargaAcademica?->gradoSeccion?->grado ?? $seccion?->grado;
                $areasUnicas = $asignacionesGrupo->map(fn($a) => $a->cargaAcademica?->areaFormacion?->nombre_area_formacion)->filter()->unique()->values();

                return [
                    'id' => $key,
                    'grado' => $grado?->numero_grado,
                    'grado_id' => $grado?->id,
                    'seccion' => $seccion?->nombre,
                    'seccion_id' => $seccion?->id,
                    'areas' => $areasUnicas->implode(', '),
                    'total_asignaciones' => $asignacionesGrupo->count(),
                    'asignaciones' => $asignacionesGrupo
                ];
            })->values();

            if ($request->filled('buscar')) {
                $termino = Str::ascii(mb_strtolower(trim($request->buscar)));
                $horariosAsignados = $horariosAsignados->filter(function ($item) use ($termino) {
                    $gradoNum = (string) ($item['grado'] ?? '');
                    $gradoTexto = Str::ascii(mb_strtolower("{$gradoNum} año {$gradoNum}° año"));
                    $seccionTexto = Str::ascii(mb_strtolower('seccion ' . ($item['seccion'] ?? '')));
                    $areasTexto = Str::ascii(mb_strtolower($item['areas'] ?? ''));

                    return str_contains($gradoTexto, $termino)
                        || str_contains($seccionTexto, $termino)
                        || str_contains($areasTexto, $termino);
                })->values();
            }
        }

        // Paginar los resultados
        $horariosPaginados = $this->paginateCollection($horariosAsignados, 10);

        // Verificar si existen errores críticos que impidan la creación de horarios
        $hayErroresCriticos = false;
        $erroresCriticos = [];

        if ($anioEscolarActivo) {
            $configuracion = ConfiguracionHorario::first();
            if (!$configuracion) {
                $hayErroresCriticos = true;
                $erroresCriticos = [
                    [
                        'mensaje' => 'Configuración de marco horario pendiente',
                        'detalle' => 'Debes configurar el marco horario (bloques y recesos) antes de crear un horario.'
                    ]
                ];
            } else {
                $diagnostico = $this->validador->validar($anioEscolarActivo->id);
                if (!empty($diagnostico['errores'])) {
                    $hayErroresCriticos = true;
                    $erroresCriticos = $diagnostico['errores'];
                }
            }
        } else {
            $hayErroresCriticos = true;
            $erroresCriticos = [
                [
                    'mensaje' => 'Sin año escolar activo',
                    'detalle' => 'Debe existir un año escolar con estado Activo para crear y gestionar horarios.'
                ]
            ];
        }

        $horariosExistentes = [];
        if ($anioEscolarActivo) {
            $paresExistentes = HorarioAsignacion::where('anio_escolar_id', $anioEscolarActivo->id)
                ->with('cargaAcademica.gradoSeccion')
                ->get();
            foreach ($paresExistentes as $asig) {
                $gId = $asig->cargaAcademica?->gradoSeccion?->grado_id;
                $aId = $asig->cargaAcademica?->area_formacion_id;
                if ($gId) {
                    $horariosExistentes[$gId] = $horariosExistentes[$gId] ?? [];
                    if ($aId && !in_array((int) $aId, $horariosExistentes[$gId], true)) {
                        $horariosExistentes[$gId][] = (int) $aId;
                    }
                }
            }
        }

        $gradosSecciones = GradoSeccion::with(['grado', 'seccion'])
            ->whereHas('grado', fn($q) => $q->where('status', true))
            ->whereHas('seccion', fn($q) => $q->where('status', true))
            ->get()
            ->sortBy(fn($gs) => sprintf('%02d-%s', (int) ($gs->grado?->numero_grado ?? 0), $gs->seccion?->nombre ?? ''))
            ->values();

        return view('admin.horario.index', compact(
            'grados',
            'gradosSecciones',
            'areasFormacion',
            'secciones',
            'bloquesHorarios',
            'horariosPaginados',
            'hayErroresCriticos',
            'erroresCriticos',
            'horariosExistentes'
        ));
    }

    // Método auxiliar para paginar colecciones
    private function paginateCollection($collection, $perPage)
    {
        $page = request()->get('page', 1);
        $offset = ($page - 1) * $perPage;
        $items = $collection->slice($offset, $perPage)->values();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $collection->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    //muestra la vista para crear horario con docentes, aulas y datos
    public function create(Request $request)
    {
        $anioEscolarActivo = AnioEscolarSeleccionado::modelo();

        if (!$anioEscolarActivo) {
            return redirect()->route('admin.horario.index')
                ->with('error', 'No hay un año escolar seleccionado.');
        }

        if (!AnioEscolarSeleccionado::esActual()) {
            return redirect()->route('admin.horario.index')
                ->with('warning', 'No puedes crear horarios en un año escolar anterior (solo lectura).');
        }

        // Detectar modo de edición y parámetros seleccionados desde el modal o selector de edición
        $modoEdicion = filter_var($request->input('modo_edicion', false), FILTER_VALIDATE_BOOLEAN);
        $gradoSeccionId = $request->input('grado_seccion_id');
        $editGradoId = $request->input('grado_id');
        $editSeccionId = $request->input('seccion_id');

        if ($gradoSeccionId) {
            $gradoSeccionSeleccionada = GradoSeccion::find($gradoSeccionId);
            if ($gradoSeccionSeleccionada) {
                $editGradoId = $editGradoId ?? $gradoSeccionSeleccionada->grado_id;
                $editSeccionId = $editSeccionId ?? $gradoSeccionSeleccionada->seccion_id;
            }
        }

        $nivelId = $request->input('nivel_id', $editGradoId);
        $areaId = $request->input('area_id', $request->input('area_formacion_id'));
        if ($areaId === 'todas' || $areaId === '') {
            $areaId = null;
        }

        if (!$modoEdicion && empty($nivelId)) {
            return redirect()->route('admin.horario.index')
                ->with('warning', 'Selecciona el Nivel Académico antes de crear un horario.');
        }

        $nivelSeleccionado = $nivelId ? Grado::where('status', true)->find($nivelId) : null;
        $areaSeleccionada = $areaId ? AreaFormacion::where('status', true)->find($areaId) : null;

        if (!$modoEdicion && !$nivelSeleccionado) {
            return redirect()->route('admin.horario.index')
                ->with('warning', 'El Nivel Académico seleccionado no es válido.');
        }

        if (!$modoEdicion && $nivelSeleccionado) {
            $yaExisteHorario = HorarioAsignacion::where('anio_escolar_id', $anioEscolarActivo->id)
                ->whereHas('cargaAcademica.gradoSeccion', fn($q) => $q->where('grado_id', $nivelSeleccionado->id))
                ->when($areaSeleccionada, fn($q) => $q->whereHas('cargaAcademica', fn($cq) => $cq->where('area_formacion_id', $areaSeleccionada->id)))
                ->exists();

            if ($yaExisteHorario) {
                $areaTexto = $areaSeleccionada ? $areaSeleccionada->nombre_area_formacion : 'todas las áreas';
                return redirect()->route('admin.horario.index')
                    ->with('warning', "Ya existe un horario creado para {$nivelSeleccionado->numero_grado}° año ({$areaTexto}). Si deseas modificarlo, usa la opción Editar.");
            }
        }

        // 1. Verificar si existe configuración de horario institucional
        $configuracion = ConfiguracionHorario::first();
        if (!$configuracion) {
            return redirect()->route('admin.horario.configuracion')
                ->with('warning', 'Debes configurar el marco horario (bloques y recesos) antes de crear un horario.');
        }

        // 2. Ejecutar el validador previo para el año activo
        $diagnostico = $this->validador->validar($anioEscolarActivo->id);
        if (!empty($diagnostico['errores'])) {
            return redirect()->route('admin.horario.index')
                ->with('warning', 'Hay errores en la carga académica que impiden generar el horario. Por favor, revisa el diagnóstico.')
                ->with('errores_validacion', $diagnostico['errores']);
        }

        $grados = Grado::where('status', true)
            ->orderBy('numero_grado', 'asc')
            ->get();

        $areaIdsConCarga = CargaAcademica::where('activa', true)
            ->whereNotNull('area_formacion_id')
            ->whereHas('calendarioAcademico', fn($c) => $c->where('anio_escolar_id', $anioEscolarActivo->id))
            ->when($nivelSeleccionado, fn($q) => $q->whereHas('gradoSeccion', fn($g) => $g->where('grado_id', $nivelSeleccionado->id)))
            ->distinct()
            ->pluck('area_formacion_id');

        $areasFormacion = AreaFormacion::where('status', true)
            ->whereIn('id', $areaIdsConCarga)
            ->orderBy('nombre_area_formacion', 'asc')
            ->get();

        $secciones = Seccion::where('status', true)
            ->when($nivelSeleccionado, fn($q) => $q->where('grado_id', $nivelSeleccionado->id))
            ->orderBy('nombre', 'asc')
            ->get();

        if (!$nivelSeleccionado) {
            $secciones = $secciones->unique('nombre');
        }

        $todasLasSecciones = Seccion::where('status', true)
            ->orderBy('nombre', 'asc')
            ->get(['id', 'nombre', 'grado_id']);

        //filtra aulas (tipo_aula real en BD: Aula::TIPO_REGULAR = 'Aula Regular')
        $aulasNoRegulares = Aula::where('status', true)
            ->whereRaw('LOWER(TRIM(tipo_aula)) != ?', [mb_strtolower(Aula::TIPO_REGULAR)])
            ->orderBy('nombre_aula', 'asc')
            ->get();

        $aulasRegularesAsignadas = DB::table('aulas as a')
            ->join('seccion_aula as sa', 'a.id_aula', '=', 'sa.id_aula')
            ->join('seccions as s', 'sa.id_seccion', '=', 's.id')
            ->where('a.status', true)
            ->whereRaw('LOWER(TRIM(a.tipo_aula)) = ?', [mb_strtolower(Aula::TIPO_REGULAR)])
            ->where('s.status', true)
            ->when($nivelSeleccionado, fn($q) => $q->where('s.grado_id', $nivelSeleccionado->id))
            ->select('a.*', 's.id as seccion_id', 's.nombre as seccion_nombre')
            ->get()
            ->map(function($aula) {
                return [
                    'id_aula' => $aula->id_aula,
                    'nombre_aula' => $aula->nombre_aula . ' (Sección: ' . $aula->seccion_nombre . ')',
                    'tipo_aula' => $aula->tipo_aula,
                    'seccion_id' => $aula->seccion_id
                ];
            });


        $aulas = $aulasNoRegulares->concat($aulasRegularesAsignadas);

        //carga docentes activos con sus areas y secciones del año escolar activo (priorizando cargasAcademicas)
        $anioId = $anioEscolarActivo->id;
        $docentesCollection = Docente::with([
                'persona',
                'cargasAcademicas' => fn($q) => $q
                    ->where('activa', true)
                    ->whereHas('calendarioAcademico', fn($cal) => $cal->where('anio_escolar_id', $anioId))
                    ->with(['areaFormacion', 'gradoSeccion.seccion']),
            ])
            ->where('status', true)
            ->whereHas('persona', function($query) {
                $query->where('status', true);
            })
            ->get();

        // Precargar fallback histórico en bloque (máx 2 queries) solo para docentes sin cargas académicas
        $docentesSinCargasIds = $docentesCollection
            ->filter(fn($d) => !$d->cargasAcademicas || $d->cargasAcademicas->isEmpty())
            ->pluck('id')
            ->all();

        $areasHistoricasPorDocente = collect();
        $seccionesHistoricasPorDocente = collect();

        if (!empty($docentesSinCargasIds)) {
            $areasHistoricasPorDocente = DB::table('detalle_docente_estudios as dde')
                ->join('docente_area_grados as dag', 'dde.id', '=', 'dag.docente_estudio_realizado_id')
                ->join('area_estudio_realizados as aer', 'dag.area_estudio_realizado_id', '=', 'aer.id')
                ->join('area_formacions as af', 'aer.area_formacion_id', '=', 'af.id')
                ->whereIn('dde.docente_id', $docentesSinCargasIds)
                ->where('dde.status', true)
                ->where('dag.status', true)
                ->where('af.status', true)
                ->select('dde.docente_id', 'af.nombre_area_formacion')
                ->distinct()
                ->get()
                ->groupBy('docente_id')
                ->map(fn($rows) => $rows->pluck('nombre_area_formacion')->all());

            $seccionesHistoricasPorDocente = DB::table('detalle_docente_estudios as dde')
                ->join('docente_area_grados as dag', 'dde.id', '=', 'dag.docente_estudio_realizado_id')
                ->join('seccions as s', 'dag.seccion_id', '=', 's.id')
                ->whereIn('dde.docente_id', $docentesSinCargasIds)
                ->where('dde.status', true)
                ->where('dag.status', true)
                ->where('s.status', true)
                ->select('dde.docente_id', 's.id', 's.nombre')
                ->distinct()
                ->get()
                ->groupBy('docente_id')
                ->map(fn($rows) => $rows->map(fn($r) => (object) ['id' => $r->id, 'nombre' => $r->nombre])->all());
        }

        $docentes = $docentesCollection->map(function($docente) use ($areasHistoricasPorDocente, $seccionesHistoricasPorDocente) {
            $cargas = $docente->cargasAcademicas;

            if ($cargas && $cargas->isNotEmpty()) {
                $areas = $cargas->pluck('areaFormacion.nombre_area_formacion')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $secciones = $cargas->map(function($c) {
                    $sec = $c->gradoSeccion?->seccion;
                    return $sec ? [
                        'id' => $sec->id,
                        'nombre' => $sec->nombre,
                        'grado_id' => $sec->grado_id,
                    ] : null;
                })->filter()->unique('id')->values()->all();
                $areaIdsDocente = $cargas->pluck('area_formacion_id')->filter()->unique()->values()->all();
                $cargasPares = $cargas->map(fn($c) => [
                    'grado_id' => $c->gradoSeccion?->grado_id,
                    'seccion_id' => $c->gradoSeccion?->seccion_id,
                    'area_id' => $c->area_formacion_id,
                ])->values()->all();
            } else {
                $areas = $areasHistoricasPorDocente->get($docente->id, []);
                $secciones = $seccionesHistoricasPorDocente->get($docente->id, []);
                $areaIdsDocente = [];
                $cargasPares = [];
            }

            $rawNombre = preg_replace('/\s+/', ' ', trim($docente->nombre_completo));
            if (empty($rawNombre) && $docente->persona) {
                $rawNombre = preg_replace('/\s+/', ' ', trim(
                    ($docente->persona->primer_nombre ?? '') . ' ' . ($docente->persona->primer_apellido ?? '')
                ));
            }

            return [
                'id' => $docente->id,
                'nombre' => $rawNombre,
                'nombre_completo' => $rawNombre,
                'area' => !empty($areas) ? implode(', ', $areas) : 'Sin área asignada',
                'areas' => $areas,
                'area_ids' => $areaIdsDocente,
                'cargas' => $cargasPares,
                'secciones' => $secciones,
                'horas_academicas' => (int) ($docente->horas_academicas ?? 0),
                'cedula' => $docente->persona?->numero_documento,
            ];
        });

        $numeroBloques = $configuracion ? (int) $configuracion->numero_bloques : 8;
        $bloquesCalculados = $configuracion ? $this->configuracionHorarioService->bloques($configuracion) : collect();
        $diasCases = Dia::cases();
        $bloquesReservados = BloqueReservado::where('anio_escolar_id', $anioEscolarActivo->id)->get(['dia', 'bloque']);

        $indisponibilidadesDocentes = \App\Models\DocenteIndisponibilidad::where('anio_escolar_id', $anioEscolarActivo->id)
            ->where('estado', 'aprobada')
            ->get()
            ->groupBy('docente_id')
            ->map(function ($items) {
                $map = [];
                foreach ($items as $item) {
                    $diaVal = $item->dia instanceof Dia ? $item->dia->value : (int) $item->dia;
                    $map[$diaVal . '_' . (int) $item->bloque] = [
                        'tipo' => $item->tipo,
                        'motivo' => $item->motivo ?: 'Restricción docente',
                    ];
                }
                return $map;
            });

        $posicionesAreas = \App\Models\AreaFormacionPosicion::all()
            ->groupBy('area_formacion_id')
            ->map(function ($items) {
                $map = [];
                foreach ($items as $item) {
                    $diaVal = $item->dia instanceof Dia ? $item->dia->value : (int) $item->dia;
                    $key = $diaVal . '_' . (int) $item->bloque;
                    // Priorizar regla específica de grado si existe, o general
                    if (!isset($map[$key]) || $item->grado_id !== null) {
                        $map[$key] = [
                            'tipo' => $item->tipo,
                            'grado_id' => $item->grado_id,
                        ];
                    }
                }
                return $map;
            });

        return view('admin.horario.create', compact(
            'grados', 
            'areasFormacion', 
            'secciones', 
            'docentes', 
            'aulas', 
            'anioEscolarActivo',
            'modoEdicion',
            'gradoSeccionId',
            'editGradoId',
            'editSeccionId',
            'nivelId',
            'areaId',
            'nivelSeleccionado',
            'areaSeleccionada',
            'configuracion',
            'numeroBloques',
            'indisponibilidadesDocentes',
            'posicionesAreas',
            'bloquesCalculados',
            'diasCases',
            'bloquesReservados',
            'todasLasSecciones'
        ));
    }

    // Endpoint AJAX: secciones activas de un grado (deduplicadas por nombre)
    public function seccionesPorGrado(Request $request)
    {
        $gradoId = $request->input('grado_id');
        if (!$gradoId) {
            return response()->json([]);
        }

        $secciones = Seccion::where('grado_id', $gradoId)
            ->where('status', true)
            ->orderBy('id', 'asc')
            ->get()
            ->unique(fn($s) => mb_strtoupper(trim($s->nombre)))
            ->sortBy('nombre')
            ->values()
            ->map(fn($s) => [
                'id' => $s->id,
                'nombre' => $s->nombre,
            ]);

        return response()->json($secciones);
    }

    // Endpoint AJAX: áreas con carga activa para una sección específica en el año activo
    public function areasPorSeccion(Request $request)
    {
        $anioId = AnioEscolarSeleccionado::id();
        $gradoSeccionId = $request->input('grado_seccion_id');
        $gradoId = $request->input('grado_id');
        $seccionId = $request->input('seccion_id');

        if (!$anioId) {
            return response()->json([]);
        }

        if (!$gradoSeccionId && $gradoId && $seccionId) {
            $gradoSeccionId = GradoSeccion::where('grado_id', $gradoId)
                ->where('seccion_id', $seccionId)
                ->value('id');
        }

        if (!$gradoSeccionId) {
            return response()->json([]);
        }

        $areas = CargaAcademica::with(['areaFormacion', 'docente.persona'])
            ->where('activa', true)
            ->where('grado_seccion_id', $gradoSeccionId)
            ->whereNotNull('area_formacion_id')
            ->whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anioId))
            ->get()
            ->map(fn($c) => [
                'id' => $c->area_formacion_id,
                'nombre' => $c->areaFormacion?->nombre_area_formacion ?? 'Área sin nombre',
                'docente' => $c->docente?->persona?->nombre_completo ?? 'Sin docente asignado',
            ])
            ->unique('id')
            ->sortBy('nombre')
            ->values();

        return response()->json($areas);
    }

    //redirige a la vista de crear con modo edicion activado
    public function edit($grado_id, $seccion_id)
    {
        return redirect()->route('admin.horario.create', [
            'grado_id' => $grado_id,
            'seccion_id' => $seccion_id,
            'modo_edicion' => 'true'
        ]);
    }

    //actualiza horario (se maneja en la vista crear)
    public function update(Request $request, $grado_id, $seccion_id)
    {
        return redirect()->route('admin.horario.index')
            ->with('success', 'Horario actualizado exitosamente');
    }

    //elimina horario de un grado y sección especificos
    public function destroy(Request $request, $grado_id, $seccion_id)
    {
        try {
            $anioEscolarActivo = AnioEscolarSeleccionado::modelo();

            if (!$anioEscolarActivo) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'No hay año escolar activo. No se puede eliminar el horario.'], 400);
                }
                return redirect()->back()->with('error', 'No hay año escolar activo. No se puede eliminar el horario.');
            }

            //elimina asignaciones de horario para el grado y sección
            $asignacionesEliminadas = HorarioAsignacion::where('anio_escolar_id', $anioEscolarActivo->id)
                ->whereHas('cargaAcademica.gradoSeccion', function($query) use ($grado_id, $seccion_id) {
                    $query->where('seccion_id', $seccion_id)
                          ->where('grado_id', $grado_id);
                })
                ->delete();

            if ($request->ajax() || $request->wantsJson()) {
                if ($asignacionesEliminadas > 0) {
                    return response()->json([
                        'success' => true,
                        'message' => "Horario eliminado exitosamente. Se eliminaron {$asignacionesEliminadas} asignaciones."
                    ]);
                }
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron asignaciones de horario para eliminar.'
                ], 404);
            }

            if ($asignacionesEliminadas > 0) {
                return redirect()->route('admin.horario.index')
                    ->with('success', "Horario eliminado exitosamente. Se eliminaron {$asignacionesEliminadas} asignaciones.");
            } else {
                return redirect()->back()
                    ->with('error', 'No se encontraron asignaciones de horario para eliminar.');
            }

        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Error al eliminar el horario: ' . $e->getMessage()], 500);
            }
            return redirect()->back()
                ->with('error', 'Error al eliminar el horario: ' . $e->getMessage());
        }
    }

    public function pdfPorSeccion(Request $request)
    {
        $gradoId = $request->query('grado_id');
        $seccionId = $request->query('seccion_id');
        abort_if(!$gradoId || !$seccionId, 422, 'Debe indicar grado_id y seccion_id.');

        $grado = Grado::findOrFail($gradoId);
        $seccion = Seccion::findOrFail($seccionId);

        $anioId = AnioEscolarSeleccionado::id()
            ?? \App\Models\AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? \App\Models\AnioEscolar::find($anioId) : null;
        abort_if(!$anio, 404, 'No hay año escolar activo.');

        $datos = $this->matrizEscolar($anio->id, [
            'grado_id'   => $grado->id,
            'seccion_id' => $seccion->id,
        ]);

        $titulo = "Horario Escolar – {$grado->numero_grado}° Año Sección {$seccion->nombre}";

        $pdf = Pdf::loadView('admin.horario.pdf.horario_escolar', [
            'modo'       => 'seccion',
            'bloques'    => $datos['bloques'],
            'dias'       => $datos['dias'],
            'matriz'     => $datos['matriz'],
            'encabezado' => [
                'institucion' => Institucion::first(),
                'anio'        => $anio,
                'titulo'      => $titulo,
                'subtitulo'   => "Año/Grado: {$grado->numero_grado}° | Sección: {$seccion->nombre}",
            ],
        ])->setPaper('letter', 'landscape');

        return $pdf->download("horario-seccion-{$grado->numero_grado}-{$seccion->nombre}.pdf");
    }

    public function pdfPorDocente(Request $request)
    {
        $docenteId = $request->query('docente_id');
        abort_if(!$docenteId, 422, 'Debe indicar docente_id.');

        $docente = Docente::with('persona')->findOrFail($docenteId);

        $anioId = AnioEscolarSeleccionado::id()
            ?? \App\Models\AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? \App\Models\AnioEscolar::find($anioId) : null;
        abort_if(!$anio, 404, 'No hay año escolar activo.');

        $datos = $this->matrizEscolar($anio->id, [
            'docente_id' => $docente->id,
        ]);

        $nombreDocente = trim(($docente->persona?->primer_nombre ?? '') . ' ' . ($docente->persona?->primer_apellido ?? ''));
        $nombreDocente = $nombreDocente !== '' ? $nombreDocente : "Docente #{$docente->id}";

        $pdf = Pdf::loadView('admin.horario.pdf.horario_escolar', [
            'modo'       => 'docente',
            'bloques'    => $datos['bloques'],
            'dias'       => $datos['dias'],
            'matriz'     => $datos['matriz'],
            'encabezado' => [
                'institucion' => Institucion::first(),
                'anio'        => $anio,
                'titulo'      => "Horario Docente – {$nombreDocente}",
                'subtitulo'   => $docente->persona?->cedula_formateada ? "Cédula: {$docente->persona->cedula_formateada}" : null,
            ],
        ])->setPaper('letter', 'landscape');

        return $pdf->download("horario-docente-{$docente->id}.pdf");
    }

    public function pdfPorAula(Request $request)
    {
        $aulaId = $request->query('aula_id');
        abort_if(!$aulaId, 422, 'Debe indicar aula_id.');

        $aula = Aula::findOrFail($aulaId);

        $anioId = AnioEscolarSeleccionado::id()
            ?? \App\Models\AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? \App\Models\AnioEscolar::find($anioId) : null;
        abort_if(!$anio, 404, 'No hay año escolar activo.');

        $datos = $this->matrizEscolar($anio->id, [
            'aula_id' => $aula->id,
        ]);

        $pdf = Pdf::loadView('admin.horario.pdf.horario_escolar', [
            'modo'       => 'aula',
            'bloques'    => $datos['bloques'],
            'dias'       => $datos['dias'],
            'matriz'     => $datos['matriz'],
            'encabezado' => [
                'institucion' => Institucion::first(),
                'anio'        => $anio,
                'titulo'      => "Horario por Espacio Físico – {$aula->nombre_aula}",
                'subtitulo'   => $aula->tipo ? "Tipo: {$aula->tipo}" : null,
            ],
        ])->setPaper('letter', 'landscape');

        return $pdf->download("horario-aula-{$aula->id}.pdf");
    }

    private function matrizEscolar(int $anioId, array $filtros): array
    {
        $config = $this->configuracionHorarioService->actual();
        $bloques = $config ? $this->configuracionHorarioService->bloques($config) : collect();

        $dias = collect(Dia::cases())
            ->filter(fn ($d) => $d->value >= 1 && $d->value <= 5)
            ->values();

        $query = HorarioAsignacion::where('anio_escolar_id', $anioId)
            ->with([
                'cargaAcademica.docente.persona.tipoDocumento',
                'cargaAcademica.areaFormacion',
                'cargaAcademica.grupoEstable',
                'cargaAcademica.gradoSeccion.grado',
                'cargaAcademica.gradoSeccion.seccion',
                'aula',
            ]);

        if (!empty($filtros['grado_id']) && !empty($filtros['seccion_id'])) {
            $query->whereHas('cargaAcademica.gradoSeccion', function ($q) use ($filtros) {
                $q->where('grado_id', $filtros['grado_id'])
                    ->where('seccion_id', $filtros['seccion_id']);
            });
        }

        if (!empty($filtros['docente_id'])) {
            $query->whereHas('cargaAcademica', function ($q) use ($filtros) {
                $q->where('docente_id', $filtros['docente_id']);
            });
        }

        if (!empty($filtros['aula_id'])) {
            $query->where('aula_id', $filtros['aula_id']);
        }

        $asignaciones = $query->orderBy('dia')->orderBy('bloque')->get();

        $matriz = [];
        foreach ($asignaciones as $asig) {
            $matriz[$asig->dia][$asig->bloque] = ($matriz[$asig->dia][$asig->bloque] ?? collect())->push($asig);
        }

        return [
            'bloques' => $bloques,
            'dias'    => $dias,
            'matriz'  => $matriz,
        ];
    }
}
