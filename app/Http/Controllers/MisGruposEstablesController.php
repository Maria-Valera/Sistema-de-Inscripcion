<?php

namespace App\Http\Controllers;

use App\Enums\TipoAsignacionNota;
use App\Models\BloqueReservado;
use App\Models\CargaAcademica;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Http\Request;

class MisGruposEstablesController extends Controller
{
    /**
     * Lista los grupos estables ofertados por el docente autenticado.
     */
    public function index()
    {
        $anioId = AnioEscolarSeleccionado::id();
        $anioModelo = AnioEscolarSeleccionado::modelo();
        $docente = auth()->user()?->persona?->docente;

        $grupos = collect();

        if ($docente) {
            $grupos = CargaAcademica::with(['grupoEstable', 'calendarioAcademico'])
                ->where('docente_id', $docente->id)
                ->where('tipo', TipoAsignacionNota::GrupoEstable)
                ->where('activa', true)
                ->when($anioId, function ($q) use ($anioId) {
                    $q->whereHas('calendarioAcademico', fn($c) => $c->where('anio_escolar_id', $anioId));
                })
                ->withCount('asignacionNotaMiembros')
                ->get();
        }

        return view('admin.maestros.stephania.mis_grupos.index', [
            'grupos' => $grupos,
            'docente' => $docente,
            'anioModelo' => $anioModelo,
        ]);
    }

    /**
     * Muestra el detalle del grupo estable, su horario y los estudiantes inscritos.
     */
    public function show($id)
    {
        $anioId = AnioEscolarSeleccionado::id();
        $anioModelo = AnioEscolarSeleccionado::modelo();
        $docente = auth()->user()?->persona?->docente;

        $carga = CargaAcademica::with([
            'grupoEstable',
            'calendarioAcademico',
            'horarioAsignaciones',
            'asignacionNotaMiembros.inscripcion.alumno.persona.tipoDocumento',
            'asignacionNotaMiembros.inscripcion.grado',
            'asignacionNotaMiembros.inscripcion.seccion',
        ])
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->findOrFail($id);

        abort_unless(
            $docente && (int) $carga->docente_id === (int) $docente->id,
            403,
            'No tienes permiso para ver este grupo estable.'
        );

        $miembros = $carga->asignacionNotaMiembros
            ->sortBy(function ($miembro) {
                $inscripcion = $miembro->inscripcion;
                $persona = $inscripcion?->alumno?->persona;
                $numLista = $inscripcion?->numero_lista ?? 9999;
                $apellido = mb_strtolower($persona->primer_apellido ?? '');
                return sprintf('%05d_%s', $numLista, $apellido);
            })
            ->values();

        $bloquesHorario = collect();
        if ($anioId) {
            $bloquesHorario = BloqueReservado::where('anio_escolar_id', $anioId)
                ->where('tipo', BloqueReservado::TIPO_GRUPO_RECREACION)
                ->orderBy('dia')
                ->orderBy('bloque')
                ->get();
        }

        return view('admin.maestros.stephania.mis_grupos.show', [
            'carga' => $carga,
            'miembros' => $miembros,
            'bloquesHorario' => $bloquesHorario,
            'anioModelo' => $anioModelo,
        ]);
    }
}
