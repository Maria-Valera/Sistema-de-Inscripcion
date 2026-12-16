<?php

namespace App\Http\Controllers;

use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AsignacionNotaMiembro;
use App\Models\BloqueReservado;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\Inscripcion;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class RepresentanteGrupoEstableController extends Controller
{
    /**
     * Lista los representados inscritos en el año escolar activo y su Grupo Estable actual.
     */
    public function index()
    {
        $anioId = AnioEscolarSeleccionado::id();
        $alumnosIds = Alumno::visiblesParaRepresentante(auth()->user())->pluck('id');

        $inscripciones = Inscripcion::activos()
            ->whereIn('alumno_id', $alumnosIds)
            ->when($anioId, fn ($q) => $q->where('anio_escolar_id', $anioId))
            ->with([
                'alumno.persona.tipoDocumento',
                'grado',
                'seccion',
                'anioEscolar',
                'asignacionNotaMiembro.cargaAcademica.grupoEstable',
                'asignacionNotaMiembro.cargaAcademica.docente.persona',
            ])
            ->orderByDesc('id')
            ->get();

        return view('representante.grupos_estables.index', [
            'inscripciones' => $inscripciones,
            'anioEscolarActivo' => (bool) $anioId,
        ]);
    }

    /**
     * Muestra la oferta de Grupos Estables disponibles para inscribir a un representado.
     */
    public function create($inscripcion_id)
    {
        $anioId = AnioEscolarSeleccionado::id();
        $inscripcion = $this->obtenerInscripcionDelRepresentante($inscripcion_id);

        if ($anioId && (int) $inscripcion->anio_escolar_id !== (int) $anioId) {
            return redirect()
                ->route('portal-representante.grupos-estables.index')
                ->with('error', 'La inscripción seleccionada no pertenece al año escolar activo.');
        }

        $calendario = CalendarioAcademico::where('anio_escolar_id', $inscripcion->anio_escolar_id)->first();
        if (! $calendario || ! ($calendario->estadoInscripcionGrupos()['permite_accion'] ?? false)) {
            return redirect()
                ->route('portal-representante.grupos-estables.index')
                ->with('error', 'El período de inscripción a grupos estables no está activo.');
        }

        if ($inscripcion->asignacionNotaMiembro) {
            return redirect()
                ->route('portal-representante.grupos-estables.index')
                ->with('error', 'El estudiante ya está inscrito en un Grupo Estable.');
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

        return view('representante.grupos_estables.create', [
            'inscripcion' => $inscripcion,
            'ofertas' => $ofertas,
            'bloquesHorario' => $bloquesHorario,
        ]);
    }

    /**
     * Registra la inscripción del representado en el Grupo Estable seleccionado.
     */
    public function store(Request $request, $inscripcion_id)
    {
        $request->validate([
            'carga_academica_id' => ['required', 'integer', 'exists:cargas_academicas,id'],
        ]);

        $anioId = AnioEscolarSeleccionado::id();
        $inscripcion = $this->obtenerInscripcionDelRepresentante($inscripcion_id);

        if ($anioId && (int) $inscripcion->anio_escolar_id !== (int) $anioId) {
            return redirect()
                ->route('portal-representante.grupos-estables.index')
                ->with('error', 'La inscripción seleccionada no pertenece al año escolar activo.');
        }

        $calendario = CalendarioAcademico::where('anio_escolar_id', $inscripcion->anio_escolar_id)->first();
        if (! $calendario || ! ($calendario->estadoInscripcionGrupos()['permite_accion'] ?? false)) {
            return redirect()
                ->route('portal-representante.grupos-estables.index')
                ->with('error', 'El período de inscripción a grupos estables no está activo.');
        }

        $carga = CargaAcademica::with('calendarioAcademico')
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->where('activa', true)
            ->whereHas('calendarioAcademico', function ($q) use ($inscripcion) {
                $q->where('anio_escolar_id', $inscripcion->anio_escolar_id);
            })
            ->find($request->carga_academica_id);

        if (! $carga) {
            return back()->with('error', 'El grupo estable seleccionado no es válido o no está activo para este año escolar.');
        }

        $calendarioId = $carga->calendario_academico_id;

        try {
            $yaInscrito = AsignacionNotaMiembro::where('inscripcion_id', $inscripcion->id)
                ->where('calendario_academico_id', $calendarioId)
                ->exists();

            if ($yaInscrito) {
                return redirect()
                    ->route('portal-representante.grupos-estables.index')
                    ->with('error', 'No se pudo inscribir. El estudiante ya tiene un grupo asignado este año.');
            }

            AsignacionNotaMiembro::create([
                'calendario_academico_id' => $calendarioId,
                'carga_academica_id' => $carga->id,
                'inscripcion_id' => $inscripcion->id,
            ]);
        } catch (QueryException $e) {
            return redirect()
                ->route('portal-representante.grupos-estables.index')
                ->with('error', 'No se pudo inscribir. El estudiante ya tiene un grupo asignado este año.');
        }

        return redirect()
            ->route('portal-representante.grupos-estables.index')
            ->with('success', 'Estudiante inscrito exitosamente en el Grupo Estable.');
    }

    /**
     * Obtiene una inscripción activa verificando que el alumno pertenezca al representante autenticado.
     */
    private function obtenerInscripcionDelRepresentante($inscripcion_id): Inscripcion
    {
        $alumnosIds = Alumno::visiblesParaRepresentante(auth()->user())->pluck('id');

        $inscripcion = Inscripcion::activos()
            ->with([
                'alumno.persona.tipoDocumento',
                'grado',
                'seccion',
                'anioEscolar',
                'asignacionNotaMiembro.cargaAcademica.grupoEstable',
            ])
            ->findOrFail($inscripcion_id);

        if (! $alumnosIds->contains($inscripcion->alumno_id)) {
            abort(403, 'No tiene permiso para gestionar la inscripción de este estudiante.');
        }

        return $inscripcion;
    }
}
