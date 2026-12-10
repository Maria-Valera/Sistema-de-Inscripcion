<?php

namespace App\Http\Controllers;

use App\Enums\TipoAsignacionNota;
use App\Models\AsignacionNotaMiembro;
use App\Models\BloqueReservado;
use App\Models\CargaAcademica;
use App\Models\Inscripcion;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class InscripcionGrupoEstableController extends Controller
{
    /**
     * Muestra la oferta de Grupos Estables disponibles para inscribir al estudiante.
     */
    public function create($inscripcion_id)
    {
        $anioId = AnioEscolarSeleccionado::id();
        $anioModelo = AnioEscolarSeleccionado::modelo();

        $inscripcion = Inscripcion::with([
            'alumno.persona.tipoDocumento',
            'grado',
            'seccion',
            'anioEscolar',
            'asignacionNotaMiembro.cargaAcademica.grupoEstable',
        ])->findOrFail($inscripcion_id);

        if ($anioId && (int) $inscripcion->anio_escolar_id !== (int) $anioId) {
            return redirect()
                ->route('admin.transacciones.inscripcion.index')
                ->with('error', 'La inscripción seleccionada no pertenece al año escolar activo.');
        }

        if ($inscripcion->asignacionNotaMiembro) {
            return redirect()
                ->route('admin.transacciones.inscripcion.index')
                ->with('error', 'El estudiante ya está inscrito en un Grupo Estable');
        }

        $ofertas = CargaAcademica::with(['grupoEstable', 'docente.persona', 'calendarioAcademico'])
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->where('activa', true)
            ->whereHas('calendarioAcademico', function ($q) use ($inscripcion) {
                $q->where('anio_escolar_id', $inscripcion->anio_escolar_id);
            })
            ->withCount('asignacionNotaMiembros')
            ->get();

        $bloquesHorario = BloqueReservado::where('anio_escolar_id', $inscripcion->anio_escolar_id)
            ->where('tipo', BloqueReservado::TIPO_GRUPO_RECREACION)
            ->orderBy('dia')
            ->orderBy('bloque')
            ->get();

        return view('admin.maestros.stephania.inscripciones.grupo_estable', [
            'inscripcion' => $inscripcion,
            'ofertas' => $ofertas,
            'bloquesHorario' => $bloquesHorario,
            'anioModelo' => $anioModelo,
        ]);
    }

    /**
     * Registra la inscripción del estudiante en el Grupo Estable seleccionado.
     */
    public function store(Request $request, $inscripcion_id)
    {
        $request->validate([
            'carga_academica_id' => ['required', 'integer', 'exists:cargas_academicas,id'],
        ]);

        $inscripcion = Inscripcion::findOrFail($inscripcion_id);

        $carga = CargaAcademica::where('tipo', TipoAsignacionNota::GrupoEstable)
            ->where('activa', true)
            ->find($request->carga_academica_id);

        if (!$carga) {
            return back()->with('error', 'El grupo estable seleccionado no es válido o no está activo.');
        }

        $calendarioId = $carga->calendario_academico_id;

        try {
            $yaInscrito = AsignacionNotaMiembro::where('inscripcion_id', $inscripcion->id)
                ->where('calendario_academico_id', $calendarioId)
                ->exists();

            if ($yaInscrito) {
                return redirect()
                    ->route('admin.transacciones.inscripcion.index')
                    ->with('error', 'No se pudo inscribir. El estudiante ya tiene un grupo asignado este año.');
            }

            AsignacionNotaMiembro::create([
                'calendario_academico_id' => $calendarioId,
                'carga_academica_id' => $carga->id,
                'inscripcion_id' => $inscripcion->id,
            ]);
        } catch (QueryException $e) {
            return redirect()
                ->route('admin.transacciones.inscripcion.index')
                ->with('error', 'No se pudo inscribir. El estudiante ya tiene un grupo asignado este año.');
        }

        return redirect()
            ->route('admin.transacciones.inscripcion.index')
            ->with('success', 'Estudiante inscrito exitosamente en el Grupo Estable.');
    }
}
