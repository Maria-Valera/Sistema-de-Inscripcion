<?php

namespace App\Http\Controllers;

use App\Services\GeneradorHorarioService;
use App\Services\ValidadorHorarioService;
use App\Models\HorarioAsignacion;
use App\Support\AnioEscolarSeleccionado;
use App\Models\AreaFormacion;
use App\Models\CargaAcademica;
use App\Models\BloqueReservado;
use App\Models\DocenteIndisponibilidad;
use App\Enums\Dia;
use Illuminate\Http\Request;

class GeneradorHorarioController extends Controller
{
    protected GeneradorHorarioService $generador;
    protected ValidadorHorarioService $validador;

    public function __construct(GeneradorHorarioService $generador, ValidadorHorarioService $validador)
    {
        $this->generador = $generador;
        $this->validador = $validador;
    }

    private function obtenerAulaRegularDeSeccion($seccionId)
    {
        $seccionAula = \App\Models\seccion_aula::where('id_seccion', $seccionId)
            ->where('status', true)
            ->with('aula')
            ->first();

        if ($seccionAula && $seccionAula->aula) {
            return [
                'id_aula' => $seccionAula->aula->id_aula,
                'nombre_aula' => $seccionAula->aula->nombre_aula
            ];
        }

        return null;
    }

    public function generar(Request $request)
    {
        $validado = $request->validate([
            'anio_escolar_id' => 'nullable|integer',
            'total_dias' => 'nullable|integer',
            'total_bloques' => 'nullable|integer',
            'grado_id' => 'nullable|integer',
            'area_formacion_id' => 'nullable|integer',
        ]);

        // Si no se proporciona anio_escolar_id, usar el seleccionado
        $anioEscolarId = $validado['anio_escolar_id'] ?? AnioEscolarSeleccionado::id();

        if (!$anioEscolarId) {
            return response()->json(['error' => 'No hay año escolar seleccionado'], 400);
        }

        $configActual = app(\App\Services\ConfiguracionHorarioService::class)->actual();
        $totalBloquesDefecto = ($configActual && !empty($configActual->numero_bloques)) ? (int) $configActual->numero_bloques : 6;

        $resultado = $this->generador->generar(
            $anioEscolarId,
            $validado['total_dias'] ?? 5,
            $validado['total_bloques'] ?? $totalBloquesDefecto,
            $validado['grado_id'] ?? null,
            $validado['area_formacion_id'] ?? null
        );

        return response()->json($resultado);
    }

    public function validar(Request $request)
    {
        $validado = $request->validate([
            'anio_escolar_id' => 'nullable|integer',
            'grado_id' => 'nullable|integer',
        ]);

        $anioEscolarId = $validado['anio_escolar_id'] ?? AnioEscolarSeleccionado::id();

        if (!$anioEscolarId) {
            return response()->json(['error' => 'No hay año escolar seleccionado'], 400);
        }

        $resultado = $this->validador->validar(
            (int) $anioEscolarId,
            isset($validado['grado_id']) && $validado['grado_id'] !== '' ? (int) $validado['grado_id'] : null
        );

        return response()->json($resultado);
    }

    public function getAnioEscolarActivoAPI()
    {
        $anioEscolar = AnioEscolarSeleccionado::modelo();
        if (!$anioEscolar) {
            return response()->json(['error' => 'No hay año escolar seleccionado'], 404);
        }
        return response()->json($anioEscolar);
    }

    public function obtenerAsignaciones(Request $request)
    {
        $validado = $request->validate([
            'anio_escolar_id' => 'nullable|integer',
            'grado_id' => 'nullable|integer',
            'seccion_id' => 'nullable|integer',
            'grado_seccion_id' => 'nullable|integer',
            'area_formacion_id' => 'nullable|integer',
        ]);

        // Si no se proporciona anio_escolar_id, usar el seleccionado
        $anioEscolarId = $validado['anio_escolar_id'] ?? AnioEscolarSeleccionado::id();

        if (!$anioEscolarId) {
            return response()->json(['error' => 'No hay año escolar seleccionado'], 400);
        }

        $query = HorarioAsignacion::with([
            'cargaAcademica.docente.persona',
            'cargaAcademica.areaFormacion.aula',
            'cargaAcademica.gradoSeccion.seccion',
            'cargaAcademica.gradoSeccion.grado',
            'aula'
        ])
        ->where('anio_escolar_id', $anioEscolarId)
        ->where('conflicto_manual', false);

        // Filtrar por grado_seccion_id si se proporciona
        if (!empty($validado['grado_seccion_id'])) {
            $query->whereHas('cargaAcademica', function($q) use ($validado) {
                $q->where('grado_seccion_id', $validado['grado_seccion_id']);
            });
        }

        // Filtrar por grado_id si se proporciona
        if (isset($validado['grado_id']) && $validado['grado_id']) {
            $query->whereHas('cargaAcademica.gradoSeccion', function($q) use ($validado) {
                $q->where('grado_id', $validado['grado_id']);
            });
        }

        // Filtrar por seccion_id si se proporciona
        if (!empty($validado['seccion_id'])) {
            $query->whereHas('cargaAcademica.gradoSeccion', function($q) use ($validado) {
                $q->where('seccion_id', $validado['seccion_id']);
            });
        }

        // Filtrar por area_formacion_id si se proporciona
        if (isset($validado['area_formacion_id']) && $validado['area_formacion_id']) {
            $query->whereHas('cargaAcademica', function($q) use ($validado) {
                $q->where('area_formacion_id', $validado['area_formacion_id']);
            });
        }

        $asignaciones = $query->get()
            ->map(function ($asignacion) {
                $carga = $asignacion->cargaAcademica;
                $docente = $carga?->docente;
                $persona = $docente?->persona;
                $materia = $carga?->areaFormacion;
                $seccion = $carga?->gradoSeccion?->seccion;
                $grado = $carga?->gradoSeccion?->grado ?? $seccion?->grado;

                $diaVal = (int) $asignacion->dia;
                $bloqueVal = (int) $asignacion->bloque;
                $diaEnum = Dia::tryFrom($diaVal);

                $materiaData = [
                    'id' => $materia ? $materia->id : null,
                    'nombre' => $materia ? $materia->nombre_area_formacion : 'N/A',
                    'aula_id' => $materia ? $materia->aula_id : null,
                    'aula' => $materia && $materia->aula ? [
                        'id_aula' => $materia->aula->id_aula,
                        'nombre_aula' => $materia->aula->nombre_aula,
                        'tipo_aula' => $materia->aula->tipo_aula
                    ] : null,
                    'es_especializada' => $materia ? $materia->es_especializada : false
                ];

                $aulaRegular = $seccion ? $this->obtenerAulaRegularDeSeccion($seccion->id) : null;

                return [
                    'id' => $asignacion->id,
                    'carga_academica_id' => $asignacion->carga_academica_id,
                    'dia' => $diaVal,
                    'dia_nombre' => $diaEnum?->label() ?? ('Día ' . $diaVal),
                    'bloque' => $bloqueVal,
                    'bloque_nombre' => 'Bloque ' . $bloqueVal,
                    'fijada' => (bool) $asignacion->fijada,
                    'docente_id' => $docente?->id,
                    'docente_nombre' => $persona 
                        ? trim($persona->primer_nombre . ' ' . $persona->primer_apellido) 
                        : 'N/A',
                    'docente_cedula' => $persona 
                        ? $persona->numero_documento 
                        : 'N/A',
                    'materia' => $materiaData,
                    'materia_id' => $materia?->id,
                    'materia_nombre' => $materiaData['nombre'],
                    'seccion_id' => $seccion?->id,
                    'seccion_nombre' => $seccion ? $seccion->nombre : 'Sin Sección',
                    'seccion' => $seccion ? [
                        'id' => $seccion->id,
                        'nombre' => $seccion->nombre,
                        'aula_regular' => $aulaRegular
                    ] : null,
                    'grado_id' => $grado?->id,
                    'grado_nombre' => $grado 
                        ? $grado->numero_grado . '° Grado' 
                        : 'N/A',
                    'aula_id' => $asignacion->aula_id,
                    'aula_nombre' => $asignacion->aula ? $asignacion->aula->nombre_aula : 'N/A',
                    'aula_tipo' => $asignacion->aula ? $asignacion->aula->tipo_aula : 'N/A',
                    'cargaAcademica' => [
                        'id' => $carga?->id,
                        'docente_id' => $docente?->id,
                        'docente' => $docente ? [
                            'id' => $docente->id,
                            'nombre' => $persona ? trim($persona->primer_nombre . ' ' . $persona->primer_apellido) : 'N/A',
                        ] : null,
                        'materia' => $materiaData,
                        'areaFormacion' => $materiaData,
                        'seccion' => $seccion ? [
                            'id' => $seccion->id,
                            'nombre' => $seccion->nombre,
                        ] : null,
                    ],
                ];
            });

        return response()->json($asignaciones);
    }

    public function reacomodar(Request $request)
    {
        $validado = $request->validate([
            'docente_id' => 'required|integer',
            'seccion_id' => 'required|integer',
            'aula_id' => 'required|integer',
            'dia_actual' => 'required|integer',
            'bloque_actual' => 'required|integer',
            'asignaciones_existentes' => 'required|array',
            'anio_escolar_id' => 'required|integer',
            'total_dias' => 'nullable|integer',
            'total_bloques' => 'nullable|integer',
        ]);

        $resultado = $this->generador->reacomodarClase(
            $validado['docente_id'],
            $validado['seccion_id'],
            $validado['aula_id'],
            $validado['dia_actual'],
            $validado['bloque_actual'],
            $validado['asignaciones_existentes'],
            $validado['anio_escolar_id'],
            $validado['total_dias'] ?? 5,
            $validado['total_bloques'] ?? 8
        );

        // Si el reacomodo fue exitoso, actualizar en la base de datos
        if ($resultado['exito']) {
            if ($resultado['nivel'] == 1) {
                // Nivel 1: Mover la asignación
                $asignacion = HorarioAsignacion::where('anio_escolar_id', $validado['anio_escolar_id'])
                    ->whereHas('cargaAcademica', fn($q) => $q->where('docente_id', $validado['docente_id'])->whereHas('gradoSeccion', fn($gs) => $gs->where('seccion_id', $validado['seccion_id'])))
                    ->where('dia', $validado['dia_actual'])
                    ->where('bloque', $validado['bloque_actual'])
                    ->first();

                if ($asignacion) {
                    $nuevoDia = $resultado['nueva_posicion']['dia'];
                    $nuevoBloque = $resultado['nueva_posicion']['bloque'];
                    $asignacion->update([
                        'dia' => $nuevoDia,
                        'bloque' => $nuevoBloque,
                        'aula_id' => $resultado['nueva_posicion']['aula_id'],
                    ]);
                }
            } elseif ($resultado['nivel'] == 2) {
                // Nivel 2: Intercambio
                $claseOriginal = $resultado['detalles_intercambio']['clase_original'];
                $claseIntercambio = $resultado['detalles_intercambio']['clase_intercambio'];

                // Actualizar clase original
                $asignacionOriginal = HorarioAsignacion::where('anio_escolar_id', $validado['anio_escolar_id'])
                    ->whereHas('cargaAcademica', fn($q) => $q->where('docente_id', $claseOriginal['docente_id'])->whereHas('gradoSeccion', fn($gs) => $gs->where('seccion_id', $claseOriginal['seccion_id'])))
                    ->where('dia', $claseOriginal['dia_origen'])
                    ->where('bloque', $claseOriginal['bloque_origen'])
                    ->first();

                if ($asignacionOriginal) {
                    $origDiaDest = $claseOriginal['dia_destino'];
                    $origBloqueDest = $claseOriginal['bloque_destino'];
                    $asignacionOriginal->update([
                        'dia' => $origDiaDest,
                        'bloque' => $origBloqueDest,
                        'aula_id' => $claseOriginal['aula_destino'],
                    ]);
                }

                // Actualizar clase intercambio
                $asignacionIntercambio = HorarioAsignacion::where('anio_escolar_id', $validado['anio_escolar_id'])
                    ->whereHas('cargaAcademica', fn($q) => $q->where('docente_id', $claseIntercambio['docente_id'])->whereHas('gradoSeccion', fn($gs) => $gs->where('seccion_id', $claseIntercambio['seccion_id'])))
                    ->where('dia', $claseIntercambio['dia_origen'])
                    ->where('bloque', $claseIntercambio['bloque_origen'])
                    ->first();

                if ($asignacionIntercambio) {
                    $interDiaDest = $claseIntercambio['dia_destino'];
                    $interBloqueDest = $claseIntercambio['bloque_destino'];
                    $asignacionIntercambio->update([
                        'dia' => $interDiaDest,
                        'bloque' => $interBloqueDest,
                        'aula_id' => $claseIntercambio['aula_destino'],
                    ]);
                }
            }
        }

        return response()->json($resultado);
    }

    public function actualizarAula(Request $request, int $id)
    {
        $validado = $request->validate([
            'aula_id' => 'required|integer',
        ]);

        $asignacion = HorarioAsignacion::with('cargaAcademica')->find($id);
        if (!$asignacion) {
            return response()->json(['error' => 'Asignación no encontrada'], 404);
        }

        $aula_id = $validado['aula_id'];
        $seccionId = $asignacion->cargaAcademica?->gradoSeccion?->seccion_id ?? $asignacion->seccion_id;

        // Validar capacidad del aula
        if ($seccionId && !$this->generador->validarCapacidadAula($aula_id, $seccionId)) {
            return response()->json(['error' => 'El aula no tiene capacidad suficiente para esta sección'], 422);
        }

        // Verificar que el aula no esté ocupada en el mismo día y bloque
        $asigDia = $asignacion->dia;
        $asigBloque = $asignacion->bloque;
        $ocupada = HorarioAsignacion::where('aula_id', $aula_id)
            ->where('anio_escolar_id', $asignacion->anio_escolar_id)
            ->where('dia', $asigDia)
            ->where('bloque', $asigBloque)
            ->where('id', '!=', $id)
            ->exists();

        if ($ocupada) {
            return response()->json(['error' => 'El aula ya está ocupada en ese día y bloque'], 422);
        }

        // Actualizar el aula
        $asignacion->aula_id = $aula_id;
        $asignacion->save();

        return response()->json(['success' => true, 'asignacion' => $asignacion]);
    }

    public function actualizarPosicion(Request $request, int $id)
    {
        $validado = $request->validate([
            'dia' => 'required|integer',
            'bloque' => 'required|integer',
        ]);

        $dia = (int) $validado['dia'];
        $bloque = (int) $validado['bloque'];

        if ($dia <= 0 || $bloque <= 0) {
            return response()->json(['error' => 'Día y bloque son requeridos y deben ser válidos'], 422);
        }

        $asignacion = HorarioAsignacion::with(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'cargaAcademica.gradoSeccion.seccion', 'cargaAcademica.gradoSeccion.grado', 'aula'])->find($id);
        if (!$asignacion) {
            return response()->json(['error' => 'Asignación no encontrada'], 404);
        }

        // 1. Validar si la clase está fijada
        if ($asignacion->fijada) {
            return response()->json(['error' => 'No se puede mover una clase fijada (candado activo).'], 422);
        }

        // 2. Validar si la celda está reservada
        $esReservada = BloqueReservado::where('anio_escolar_id', $asignacion->anio_escolar_id)
            ->where('dia', $dia)
            ->where('bloque', $bloque)
            ->exists();

        if ($esReservada) {
            return response()->json(['error' => 'El bloque seleccionado está reservado institucionalmente.'], 422);
        }

        // 3. Validar si el docente tiene indisponibilidad prohibida
        $docenteId = $asignacion->cargaAcademica?->docente_id;
        if ($docenteId) {
            $esProhibido = DocenteIndisponibilidad::where('docente_id', $docenteId)
                ->where('anio_escolar_id', $asignacion->anio_escolar_id)
                ->where('dia', $dia)
                ->where('bloque', $bloque)
                ->where('estado', 'aprobada')
                ->where('tipo', 'prohibido')
                ->exists();

            if ($esProhibido) {
                return response()->json(['error' => 'El docente no está disponible en este día y bloque (indisponibilidad aprobada).'], 422);
            }
        }

        // 4. Validar unicidad de carga académica (misma clase en el mismo bloque)
        $cargaId = $asignacion->carga_academica_id;
        if ($cargaId) {
            $conflictoCarga = HorarioAsignacion::where('anio_escolar_id', $asignacion->anio_escolar_id)
                ->where('id', '!=', $id)
                ->where('carga_academica_id', $cargaId)
                ->where('dia', $dia)
                ->where('bloque', $bloque)
                ->exists();

            if ($conflictoCarga) {
                return response()->json(['error' => 'La clase ya está asignada en ese día y bloque'], 422);
            }
        }

        // 5. Validar conflicto de docente
        if ($docenteId) {
            $conflictoDocente = HorarioAsignacion::where('anio_escolar_id', $asignacion->anio_escolar_id)
                ->where('id', '!=', $id)
                ->where('dia', $dia)
                ->where('bloque', $bloque)
                ->whereHas('cargaAcademica', fn($q) => $q->where('docente_id', $docenteId))
                ->exists();

            if ($conflictoDocente) {
                return response()->json(['error' => 'El docente ya tiene clase en ese bloque'], 422);
            }
        }

        // 6. Validar conflicto de sección
        $seccionId = $asignacion->cargaAcademica?->gradoSeccion?->seccion_id;
        if ($seccionId) {
            $conflictoSeccion = HorarioAsignacion::where('anio_escolar_id', $asignacion->anio_escolar_id)
                ->where('id', '!=', $id)
                ->where('dia', $dia)
                ->where('bloque', $bloque)
                ->whereHas('cargaAcademica.gradoSeccion', fn($q) => $q->where('seccion_id', $seccionId))
                ->exists();

            if ($conflictoSeccion) {
                return response()->json(['error' => 'La sección ya tiene clase en ese bloque'], 422);
            }
        }

        // 6. Validar conflicto de aula si tiene aula asignada
        if ($asignacion->aula_id) {
            $conflictoAula = HorarioAsignacion::where('anio_escolar_id', $asignacion->anio_escolar_id)
                ->where('aula_id', $asignacion->aula_id)
                ->where('dia', $dia)
                ->where('bloque', $bloque)
                ->where('id', '!=', $id)
                ->exists();

            if ($conflictoAula) {
                return response()->json(['error' => 'El aula ya está ocupada en ese día y bloque'], 422);
            }
        }

        // Actualizar posición con captura de excepción de unicidad
        try {
            $asignacion->dia = $dia;
            $asignacion->bloque = $bloque;
            $asignacion->save();
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() == 23000 || str_contains($e->getMessage(), 'unique_carga_bloque') || str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                return response()->json(['error' => 'La clase ya está asignada en ese día y bloque'], 422);
            }
            throw $e;
        }

        // Recargar con relaciones para devolver datos completos
        $asignacion->load(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'cargaAcademica.gradoSeccion.seccion', 'cargaAcademica.gradoSeccion.grado', 'aula']);

        return response()->json(['success' => true, 'asignacion' => $asignacion]);
    }

    public function toggleFijar(Request $request, int $id)
    {
        $asignacion = HorarioAsignacion::with(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'cargaAcademica.gradoSeccion.seccion', 'cargaAcademica.gradoSeccion.grado', 'aula'])->find($id);
        if (!$asignacion) {
            return response()->json(['error' => 'Asignación no encontrada'], 404);
        }

        $nuevoEstado = $request->has('fijada') 
            ? (bool) $request->input('fijada') 
            : !$asignacion->fijada;

        $asignacion->fijada = $nuevoEstado;
        $asignacion->save();

        return response()->json([
            'success' => true,
            'fijada' => (bool) $asignacion->fijada,
            'mensaje' => $asignacion->fijada ? 'Clase fijada exitosamente' : 'Clase desbloqueada exitosamente',
            'asignacion' => $asignacion
        ]);
    }

    public function intercambiar(Request $request)
    {
        $validado = $request->validate([
            'horario_id_1' => 'required|integer',
            'horario_id_2' => 'required|integer',
        ]);

        // Cargar ambos registros con relaciones
        $asignacion1 = HorarioAsignacion::with(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'cargaAcademica.gradoSeccion.seccion', 'cargaAcademica.gradoSeccion.grado', 'aula'])
            ->find($validado['horario_id_1']);
        $asignacion2 = HorarioAsignacion::with(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'cargaAcademica.gradoSeccion.seccion', 'cargaAcademica.gradoSeccion.grado', 'aula'])
            ->find($validado['horario_id_2']);

        if (!$asignacion1 || !$asignacion2) {
            return response()->json(['error' => 'Una o ambas asignaciones no encontradas'], 404);
        }

        // 1. Validar si alguna de las dos está fijada
        if ($asignacion1->fijada || $asignacion2->fijada) {
            return response()->json(['error' => 'No se puede intercambiar una clase fijada (candado activo).'], 422);
        }

        // Posiciones actuales
        $dia1 = (int) $asignacion1->dia;
        $bloque1 = (int) $asignacion1->bloque;
        $dia2 = (int) $asignacion2->dia;
        $bloque2 = (int) $asignacion2->bloque;

        // 2. Validar si alguna celda destino está reservada
        $res1 = BloqueReservado::where('anio_escolar_id', $asignacion1->anio_escolar_id)->where('dia', $dia2)->where('bloque', $bloque2)->exists();
        $res2 = BloqueReservado::where('anio_escolar_id', $asignacion2->anio_escolar_id)->where('dia', $dia1)->where('bloque', $bloque1)->exists();
        if ($res1 || $res2) {
            return response()->json(['error' => 'No se puede intercambiar hacia una celda con bloque reservado.'], 422);
        }

        // 3. Validar indisponibilidad prohibida de docentes
        $doc1 = $asignacion1->cargaAcademica?->docente_id;
        $doc2 = $asignacion2->cargaAcademica?->docente_id;

        if ($doc1) {
            $prohibido1 = DocenteIndisponibilidad::where('docente_id', $doc1)
                ->where('anio_escolar_id', $asignacion1->anio_escolar_id)
                ->where('dia', $dia2)
                ->where('bloque', $bloque2)
                ->where('estado', 'aprobada')
                ->where('tipo', 'prohibido')
                ->exists();
            if ($prohibido1) {
                return response()->json(['error' => 'El docente de la primera asignación no está disponible en el horario destino.'], 422);
            }
        }

        if ($doc2) {
            $prohibido2 = DocenteIndisponibilidad::where('docente_id', $doc2)
                ->where('anio_escolar_id', $asignacion2->anio_escolar_id)
                ->where('dia', $dia1)
                ->where('bloque', $bloque1)
                ->where('estado', 'aprobada')
                ->where('tipo', 'prohibido')
                ->exists();
            if ($prohibido2) {
                return response()->json(['error' => 'El docente de la segunda asignación no está disponible en el horario destino.'], 422);
            }
        }

        // 4. Validar conflicto de docentes en destino
        if ($doc1) {
            $conflictoDocente1 = HorarioAsignacion::where('anio_escolar_id', $asignacion1->anio_escolar_id)
                ->where('id', '!=', $asignacion1->id)
                ->where('id', '!=', $asignacion2->id)
                ->where('dia', $dia2)
                ->where('bloque', $bloque2)
                ->whereHas('cargaAcademica', fn($q) => $q->where('docente_id', $doc1))
                ->exists();

            if ($conflictoDocente1) {
                return response()->json(['error' => 'El docente ya tiene clase en ese bloque'], 422);
            }
        }

        if ($doc2) {
            $conflictoDocente2 = HorarioAsignacion::where('anio_escolar_id', $asignacion2->anio_escolar_id)
                ->where('id', '!=', $asignacion1->id)
                ->where('id', '!=', $asignacion2->id)
                ->where('dia', $dia1)
                ->where('bloque', $bloque1)
                ->whereHas('cargaAcademica', fn($q) => $q->where('docente_id', $doc2))
                ->exists();

            if ($conflictoDocente2) {
                return response()->json(['error' => 'El docente ya tiene clase en ese bloque'], 422);
            }
        }

        // 5. Validar conflicto de secciones en destino
        $sec1 = $asignacion1->cargaAcademica?->gradoSeccion?->seccion_id;
        if ($sec1) {
            $conflictoSeccion1 = HorarioAsignacion::where('anio_escolar_id', $asignacion1->anio_escolar_id)
                ->where('id', '!=', $asignacion1->id)
                ->where('id', '!=', $asignacion2->id)
                ->where('dia', $dia2)
                ->where('bloque', $bloque2)
                ->whereHas('cargaAcademica.gradoSeccion', fn($q) => $q->where('seccion_id', $sec1))
                ->exists();

            if ($conflictoSeccion1) {
                return response()->json(['error' => 'La sección ya tiene clase en ese bloque'], 422);
            }
        }

        $sec2 = $asignacion2->cargaAcademica?->gradoSeccion?->seccion_id;
        if ($sec2) {
            $conflictoSeccion2 = HorarioAsignacion::where('anio_escolar_id', $asignacion2->anio_escolar_id)
                ->where('id', '!=', $asignacion1->id)
                ->where('id', '!=', $asignacion2->id)
                ->where('dia', $dia1)
                ->where('bloque', $bloque1)
                ->whereHas('cargaAcademica.gradoSeccion', fn($q) => $q->where('seccion_id', $sec2))
                ->exists();

            if ($conflictoSeccion2) {
                return response()->json(['error' => 'La sección ya tiene clase en ese bloque'], 422);
            }
        }

        // 5b. Validar unicidad de carga académica en destino
        $carga1 = $asignacion1->carga_academica_id;
        $carga2 = $asignacion2->carga_academica_id;
        if ($carga1) {
            $conflictoCarga1 = HorarioAsignacion::where('anio_escolar_id', $asignacion1->anio_escolar_id)
                ->where('id', '!=', $asignacion1->id)
                ->where('id', '!=', $asignacion2->id)
                ->where('carga_academica_id', $carga1)
                ->where('dia', $dia2)
                ->where('bloque', $bloque2)
                ->exists();

            if ($conflictoCarga1) {
                return response()->json(['error' => 'La clase ya está asignada en ese día y bloque'], 422);
            }
        }

        if ($carga2) {
            $conflictoCarga2 = HorarioAsignacion::where('anio_escolar_id', $asignacion2->anio_escolar_id)
                ->where('id', '!=', $asignacion1->id)
                ->where('id', '!=', $asignacion2->id)
                ->where('carga_academica_id', $carga2)
                ->where('dia', $dia1)
                ->where('bloque', $bloque1)
                ->exists();

            if ($conflictoCarga2) {
                return response()->json(['error' => 'La clase ya está asignada en ese día y bloque'], 422);
            }
        }

        // 6. Validar conflicto de aulas en destino
        if ($asignacion1->aula_id) {
            $conflictoAula1 = HorarioAsignacion::where('anio_escolar_id', $asignacion1->anio_escolar_id)
                ->where('aula_id', $asignacion1->aula_id)
                ->where('dia', $dia2)
                ->where('bloque', $bloque2)
                ->where('id', '!=', $asignacion1->id)
                ->where('id', '!=', $asignacion2->id)
                ->exists();

            if ($conflictoAula1) {
                return response()->json(['error' => 'El aula ya está ocupada en ese día y bloque'], 422);
            }
        }

        if ($asignacion2->aula_id) {
            $conflictoAula2 = HorarioAsignacion::where('anio_escolar_id', $asignacion2->anio_escolar_id)
                ->where('aula_id', $asignacion2->aula_id)
                ->where('dia', $dia1)
                ->where('bloque', $bloque1)
                ->where('id', '!=', $asignacion1->id)
                ->where('id', '!=', $asignacion2->id)
                ->exists();

            if ($conflictoAula2) {
                return response()->json(['error' => 'El aula ya está ocupada en ese día y bloque'], 422);
            }
        }

        // Realizar intercambio en transacción con captura de unicidad
        try {
            \DB::transaction(function() use ($asignacion1, $asignacion2, $dia1, $bloque1, $dia2, $bloque2) {
                $asignacion1->dia = $dia2;
                $asignacion1->bloque = $bloque2;
                $asignacion1->save();

                $asignacion2->dia = $dia1;
                $asignacion2->bloque = $bloque1;
                $asignacion2->save();
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() == 23000 || str_contains($e->getMessage(), 'unique_carga_bloque') || str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                return response()->json(['error' => 'La clase ya está asignada en ese día y bloque'], 422);
            }
            throw $e;
        }

        // Recargar relaciones para devolver datos completos
        $asignacion1->load(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'cargaAcademica.gradoSeccion.seccion', 'cargaAcademica.gradoSeccion.grado', 'aula']);
        $asignacion2->load(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'cargaAcademica.gradoSeccion.seccion', 'cargaAcademica.gradoSeccion.grado', 'aula']);

        return response()->json([
            'success' => true,
            'asignacion1' => $asignacion1,
            'asignacion2' => $asignacion2
        ]);
    }

    public function obtenerAreasPorGrado(Request $request)
    {
        $validado = $request->validate([
            'grado_id' => 'required|integer',
        ]);

        $anioEscolarId = AnioEscolarSeleccionado::id()
            ?: \App\Models\AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->orderByDesc('id')->value('id');

        $areaIdsConCarga = $anioEscolarId
            ? CargaAcademica::where('activa', true)
                ->whereNotNull('area_formacion_id')
                ->whereHas('calendarioAcademico', fn($c) => $c->where('anio_escolar_id', $anioEscolarId))
                ->whereHas('gradoSeccion', fn($g) => $g->where('grado_id', $validado['grado_id']))
                ->distinct()
                ->pluck('area_formacion_id')
            : collect();

        $areas = AreaFormacion::where('status', true)
            ->whereIn('id', $areaIdsConCarga)
            ->orderBy('nombre_area_formacion', 'asc')
            ->get()
            ->map(function($area) {
                return [
                    'id' => $area->id,
                    'nombre' => $area->nombre_area_formacion,
                ];
            });

        return response()->json($areas);
    }

    public function guardarAsignaciones(Request $request)
    {
        $validado = $request->validate([
            'asignaciones' => 'required|array',
            'anio_escolar_id' => 'nullable|integer',
        ]);

        // Si no se proporciona anio_escolar_id, usar el seleccionado o el activo
        $anioEscolarId = !empty($validado['anio_escolar_id'])
            ? (int) $validado['anio_escolar_id']
            : (AnioEscolarSeleccionado::id() ?: \App\Models\AnioEscolar::where('status', 'Activo')->value('id'));

        if (!$anioEscolarId) {
            return response()->json(['error' => 'No hay año escolar seleccionado ni activo en el sistema.'], 422);
        }

        return \DB::transaction(function() use ($validado, $anioEscolarId) {
            $asignacionesEntrantes = collect($validado['asignaciones']);
            $seccionIds = $asignacionesEntrantes->pluck('seccion_id')->filter()->unique();
            $materiaIds = $asignacionesEntrantes->pluck('materia_id')->filter()->unique();

            // Limpiar únicamente las asignaciones anteriores del ámbito que se está guardando
            $queryBorrar = HorarioAsignacion::where('anio_escolar_id', $anioEscolarId)
                ->where('fijada', false);

            if ($seccionIds->isNotEmpty()) {
                $queryBorrar->whereHas('cargaAcademica', function ($q) use ($seccionIds, $materiaIds) {
                    $q->whereHas('gradoSeccion', fn($gs) => $gs->whereIn('seccion_id', $seccionIds));
                    if ($materiaIds->isNotEmpty()) {
                        $q->whereIn('area_formacion_id', $materiaIds);
                    }
                });
                $queryBorrar->delete();
            } else {
                $queryBorrar->delete();
            }

            $asignacionesGuardadas = 0;
            $errores = [];

            // Precarga aulas, secciones y cargas académicas
            $coleccion = collect($validado['asignaciones']);
            $aulasPorId = \App\Models\Aula::whereIn('id_aula', $coleccion->pluck('aula_id')->filter()->unique())
                ->get()->keyBy('id_aula');
            $seccionesPorId = \App\Models\Seccion::whereIn('id', $coleccion->pluck('seccion_id')->filter()->unique())
                ->get()->keyBy('id');
            $cargasPorId = CargaAcademica::with('gradoSeccion')
                ->whereIn('id', $coleccion->pluck('carga_academica_id')->filter()->unique())
                ->get()->keyBy('id');

            // Seguimiento en memoria de ocupación dentro del lote que se guarda
            $cargasOcupadasBatch = [];
            $aulasOcupadasBatch = [];
            $docentesOcupadosBatch = [];
            $seccionesOcupadasBatch = [];

            foreach ($validado['asignaciones'] as $asignacion) {
                try {
                    // Validar que aula_id no sea 0
                    $aulaId = isset($asignacion['aula_id']) && $asignacion['aula_id'] > 0 ? (int) $asignacion['aula_id'] : null;

                    $cargaAcademicaId = $asignacion['carga_academica_id'] ?? null;
                    $docenteId = isset($asignacion['docente_id']) ? (int) $asignacion['docente_id'] : null;
                    $materiaId = isset($asignacion['materia_id']) ? (int) $asignacion['materia_id'] : null;
                    $seccionId = isset($asignacion['seccion_id']) ? (int) $asignacion['seccion_id'] : null;
                    $diaVal = (int) ($asignacion['dia'] ?? 0);
                    $bloqueVal = (int) ($asignacion['bloque'] ?? 0);

                    if ($cargaAcademicaId && (!$docenteId || !$seccionId || !$materiaId)) {
                        $cargaExistente = $cargasPorId->get($cargaAcademicaId);
                        if ($cargaExistente) {
                            $docenteId = $docenteId ?: $cargaExistente->docente_id;
                            $seccionId = $seccionId ?: $cargaExistente->gradoSeccion?->seccion_id;
                            $materiaId = $materiaId ?: $cargaExistente->area_formacion_id;
                        }
                    }

                    if (!$cargaAcademicaId && (!$docenteId || !$materiaId || !$seccionId)) {
                        $errores[] = [
                            'asignacion' => $asignacion,
                            'error' => 'Faltan datos obligatorios de carga académica (docente, materia, sección)'
                        ];
                        continue;
                    }

                    if ($diaVal <= 0 || $bloqueVal <= 0) {
                        $errores[] = [
                            'asignacion' => $asignacion,
                            'error' => 'Día o bloque inválido'
                        ];
                        continue;
                    }

                    if (!$cargaAcademicaId) {
                        $cal = \App\Models\CalendarioAcademico::firstOrCreate(['anio_escolar_id' => $anioEscolarId]);
                        $seccionModel = $seccionesPorId->get($seccionId);
                        $gradoSeccion = \App\Models\GradoSeccion::firstOrCreate([
                            'grado_id' => $seccionModel?->grado_id,
                            'seccion_id' => $seccionId,
                        ]);
                        $carga = CargaAcademica::firstOrCreate([
                            'calendario_academico_id' => $cal->id,
                            'docente_id' => $docenteId,
                            'tipo' => \App\Enums\TipoAsignacionNota::Area,
                            'area_formacion_id' => $materiaId,
                            'grado_seccion_id' => $gradoSeccion->id,
                        ]);
                        $cargaAcademicaId = $carga->id;
                    }

                    // 0. Validar unicidad de la misma carga académica en el mismo día y bloque
                    if ($cargaAcademicaId) {
                        $slotCarga = "{$diaVal}-{$bloqueVal}-{$cargaAcademicaId}";
                        if (isset($cargasOcupadasBatch[$slotCarga])) {
                            $errores[] = [
                                'asignacion' => $asignacion,
                                'error' => 'La clase ya está asignada en ese día y bloque'
                            ];
                            continue;
                        }

                        $cargaOcupadaBD = HorarioAsignacion::where('anio_escolar_id', $anioEscolarId)
                            ->where('dia', $diaVal)
                            ->where('bloque', $bloqueVal)
                            ->where('carga_academica_id', $cargaAcademicaId)
                            ->exists();

                        if ($cargaOcupadaBD) {
                            $errores[] = [
                                'asignacion' => $asignacion,
                                'error' => 'La clase ya está asignada en ese día y bloque'
                            ];
                            continue;
                        }
                    }

                    // 1. Validar capacidad del aula si se asigna
                    if ($aulaId && $seccionId) {
                        $aula = $aulasPorId->get($aulaId);
                        $seccion = $seccionesPorId->get($seccionId);

                        if ($aula && $seccion && $aula->capacidad_maxima !== null) {
                            if ($seccion->cantidad_actual > $aula->capacidad_maxima) {
                                $errores[] = [
                                    'asignacion' => $asignacion,
                                    'error' => 'La sección excede la capacidad máxima del aula'
                                ];
                                continue;
                            }
                        }
                    }

                    // 2. Validar concurrencia del aula (no 2 clases en la misma aula, día y bloque)
                    if ($aulaId) {
                        $slotAula = "{$diaVal}-{$bloqueVal}-{$aulaId}";
                        $aula = $aulasPorId->get($aulaId);
                        $aulaNombre = $aula?->nombre_aula ?? "Aula #{$aulaId}";

                        if (isset($aulasOcupadasBatch[$slotAula])) {
                            $errores[] = [
                                'asignacion' => $asignacion,
                                'error' => "El aula {$aulaNombre} ya está ocupada por otra clase en el Día {$diaVal}, Bloque {$bloqueVal}"
                            ];
                            continue;
                        }

                        $aulaOcupadaBD = HorarioAsignacion::where('anio_escolar_id', $anioEscolarId)
                            ->where('dia', $diaVal)
                            ->where('bloque', $bloqueVal)
                            ->where('aula_id', $aulaId)
                            ->exists();

                        if ($aulaOcupadaBD) {
                            $errores[] = [
                                'asignacion' => $asignacion,
                                'error' => "El aula {$aulaNombre} ya está ocupada en el Día {$diaVal}, Bloque {$bloqueVal}"
                            ];
                            continue;
                        }
                    }

                    // 3. Validar concurrencia del docente (no 2 clases para el mismo docente en el mismo día y bloque)
                    if ($docenteId) {
                        $slotDocente = "{$diaVal}-{$bloqueVal}-{$docenteId}";
                        if (isset($docentesOcupadosBatch[$slotDocente])) {
                            $errores[] = [
                                'asignacion' => $asignacion,
                                'error' => "El docente ya tiene una clase asignada en el Día {$diaVal}, Bloque {$bloqueVal}"
                            ];
                            continue;
                        }

                        $docenteOcupadoBD = HorarioAsignacion::where('anio_escolar_id', $anioEscolarId)
                            ->where('dia', $diaVal)
                            ->where('bloque', $bloqueVal)
                            ->whereHas('cargaAcademica', fn($q) => $q->where('docente_id', $docenteId))
                            ->exists();

                        if ($docenteOcupadoBD) {
                            $errores[] = [
                                'asignacion' => $asignacion,
                                'error' => "El docente ya tiene una clase asignada en el Día {$diaVal}, Bloque {$bloqueVal}"
                            ];
                            continue;
                        }
                    }

                    // 4. Validar concurrencia de la sección (no 2 clases para la misma sección en el mismo día y bloque)
                    if ($seccionId) {
                        $slotSeccion = "{$diaVal}-{$bloqueVal}-{$seccionId}";
                        if (isset($seccionesOcupadasBatch[$slotSeccion])) {
                            $errores[] = [
                                'asignacion' => $asignacion,
                                'error' => "La sección ya tiene una clase asignada en el Día {$diaVal}, Bloque {$bloqueVal}"
                            ];
                            continue;
                        }

                        $seccionOcupadaBD = HorarioAsignacion::where('anio_escolar_id', $anioEscolarId)
                            ->where('dia', $diaVal)
                            ->where('bloque', $bloqueVal)
                            ->whereHas('cargaAcademica', fn($q) => $q->whereHas('gradoSeccion', fn($gs) => $gs->where('seccion_id', $seccionId)))
                            ->exists();

                        if ($seccionOcupadaBD) {
                            $errores[] = [
                                'asignacion' => $asignacion,
                                'error' => "La sección ya tiene una clase asignada en el Día {$diaVal}, Bloque {$bloqueVal}"
                            ];
                            continue;
                        }
                    }

                    HorarioAsignacion::create([
                        'anio_escolar_id' => $anioEscolarId,
                        'carga_academica_id' => $cargaAcademicaId,
                        'aula_id' => $aulaId,
                        'dia' => $diaVal,
                        'bloque' => $bloqueVal,
                        'fijada' => !empty($asignacion['fijada']),
                        'conflicto_manual' => false,
                    ]);

                    if ($cargaAcademicaId) {
                        $cargasOcupadasBatch[$slotCarga] = true;
                    }

                    if ($aulaId) {
                        $aulasOcupadasBatch[$slotAula] = true;
                    }
                    if ($docenteId) {
                        $docentesOcupadosBatch[$slotDocente] = true;
                    }
                    if ($seccionId) {
                        $seccionesOcupadasBatch[$slotSeccion] = true;
                    }

                    $asignacionesGuardadas++;
                } catch (\Illuminate\Database\QueryException $e) {
                    $msg = ($e->getCode() == 23000 || str_contains($e->getMessage(), 'unique_carga_bloque') || str_contains($e->getMessage(), 'UNIQUE constraint failed'))
                        ? 'La clase ya está asignada en ese día y bloque'
                        : $e->getMessage();
                    $errores[] = [
                        'asignacion' => $asignacion,
                        'error' => $msg
                    ];
                } catch (\Exception $e) {
                    $errores[] = [
                        'asignacion' => $asignacion,
                        'error' => $e->getMessage()
                    ];
                }
            }

            if (count($errores) > 0) {
                return response()->json([
                    'success' => false,
                    'guardadas' => $asignacionesGuardadas,
                    'errores' => $errores,
                    'error' => $errores[0]['error'] ?? 'Se detectaron conflictos al guardar asignaciones',
                    'mensaje' => "Se guardaron {$asignacionesGuardadas} asignaciones con " . count($errores) . " errores: " . ($errores[0]['error'] ?? '')
                ], 207); // 207 Multi-Status
            }

            return response()->json([
                'success' => true,
                'guardadas' => $asignacionesGuardadas,
                'mensaje' => "Se guardaron {$asignacionesGuardadas} asignaciones exitosamente"
            ]);
        });
    }

    public function eliminarAsignacion($id)
    {
        $asignacion = HorarioAsignacion::find($id);
        
        if (!$asignacion) {
            return response()->json(['error' => 'Asignación no encontrada'], 404);
        }
        
        $asignacion->delete();
        
        return response()->json(['success' => true, 'mensaje' => 'Asignación eliminada correctamente']);
    }

    public function eliminarAsignacionesMultiples(Request $request)
    {
        $ids = $request->input('ids', []);
        
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['error' => 'Debe proporcionar un array de ids'], 422);
        }
        
        $eliminados = HorarioAsignacion::whereIn('id', $ids)->delete();
        
        return response()->json([
            'success' => true, 
            'mensaje' => "$eliminados asignación(es) eliminada(s) correctamente",
            'cantidad_eliminada' => $eliminados
        ]);
    }
}
