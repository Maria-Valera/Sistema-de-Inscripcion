<?php

namespace App\Http\Controllers;

use App\Enums\TipoAsignacionNota;
use App\Models\BloqueReservado;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\GrupoEstable;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
     * Muestra el formulario para que el docente oferte un nuevo Grupo Estable.
     */
    public function create()
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'No puedes ofertar grupos en un año escolar anterior (solo consulta).');
        }

        $anioId = AnioEscolarSeleccionado::id();
        $anioModelo = AnioEscolarSeleccionado::modelo();
        $docente = auth()->user()?->persona?->docente;

        if (!$docente) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'Tu usuario no tiene un perfil de docente vinculado.');
        }

        $calendario = $anioId
            ? CalendarioAcademico::where('anio_escolar_id', $anioId)->first()
            : null;

        if (! $calendario || ! ($calendario->estadoOfertaGrupos()['permite_accion'] ?? false)) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'El período para ofertar grupos estables no está activo.');
        }

        $yaTieneGrupo = CargaAcademica::where('calendario_academico_id', $calendario->id)
            ->where('docente_id', $docente->id)
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->where('activa', true)
            ->exists();

        if ($yaTieneGrupo) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'Ya tienes un grupo estable ofertado este año. No puedes crear otro.');
        }

        return view('admin.maestros.stephania.mis_grupos.create', [
            'anioModelo' => $anioModelo,
        ]);
    }

    /**
     * Crea y oferta un nuevo Grupo Estable para el docente autenticado.
     */
    public function store(Request $request)
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'No puedes ofertar grupos en un año escolar anterior (solo consulta).');
        }

        $validated = $request->validate([
            'nombre_grupo_estable' => ['required', 'string', 'max:255'],
            'codigo' => ['nullable', 'string', 'max:20'],
        ], [
            'nombre_grupo_estable.required' => 'El nombre del Grupo Estable es obligatorio.',
            'nombre_grupo_estable.max' => 'El nombre no puede superar los 255 caracteres.',
            'codigo.max' => 'El código no puede superar los 20 caracteres.',
        ]);

        $docente = auth()->user()?->persona?->docente;
        if (!$docente) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'Tu usuario no tiene un perfil de docente vinculado.');
        }

        $anioId = AnioEscolarSeleccionado::id();
        if (!$anioId) {
            return back()->with('error', 'No hay un año escolar activo seleccionado.');
        }

        $calendario = CalendarioAcademico::where('anio_escolar_id', $anioId)->first();

        if (! $calendario || ! ($calendario->estadoOfertaGrupos()['permite_accion'] ?? false)) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'El período para ofertar grupos estables no está activo.');
        }

        $yaTieneGrupo = CargaAcademica::where('calendario_academico_id', $calendario->id)
            ->where('docente_id', $docente->id)
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->where('activa', true)
            ->exists();

        if ($yaTieneGrupo) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'Ya tienes un grupo estable ofertado este año. No puedes crear otro.');
        }

        $nombre = trim($validated['nombre_grupo_estable']);
        $codigo = !empty($validated['codigo']) ? trim($validated['codigo']) : null;

        $ofertaMismoNombre = CargaAcademica::where('calendario_academico_id', $calendario->id)
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->where('activa', true)
            ->whereHas('grupoEstable', function ($q) use ($nombre) {
                $q->whereRaw('LOWER(nombre_grupo_estable) = ?', [mb_strtolower($nombre)]);
            })
            ->exists();

        if ($ofertaMismoNombre) {
            return back()
                ->withInput()
                ->with('error', 'Ya existe un Grupo Estable ofertado con ese nombre en el año escolar actual.');
        }

        DB::transaction(function () use ($calendario, $docente, $nombre, $codigo) {
            $grupoEstable = GrupoEstable::whereRaw('LOWER(nombre_grupo_estable) = ?', [mb_strtolower($nombre)])->first();

            if (!$grupoEstable) {
                $grupoEstable = GrupoEstable::create([
                    'codigo' => $codigo ?? ('GE-' . str_pad((string) (GrupoEstable::max('id') + 1), 2, '0', STR_PAD_LEFT)),
                    'nombre_grupo_estable' => $nombre,
                    'status' => true,
                ]);
            } elseif ($codigo && !$grupoEstable->codigo) {
                $grupoEstable->update(['codigo' => $codigo]);
            }

            CargaAcademica::create([
                'calendario_academico_id' => $calendario->id,
                'docente_id' => $docente->id,
                'tipo' => TipoAsignacionNota::GrupoEstable,
                'area_formacion_id' => null,
                'grado_seccion_id' => null,
                'grupo_estable_id' => $grupoEstable->id,
                'docente_area_grado_id' => null,
                'activa' => true,
                'sincronizada_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.mis-grupos.index')
            ->with('success', 'Grupo Estable ofertado exitosamente. Los estudiantes ya pueden inscribirse.');
    }

    /**
     * Muestra el formulario para modificar el Grupo Estable ofertado por el docente.
     */
    public function edit($id)
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'No puedes modificar grupos en un año escolar anterior (solo consulta).');
        }

        $anioModelo = AnioEscolarSeleccionado::modelo();
        $docente = auth()->user()?->persona?->docente;

        $carga = CargaAcademica::with(['grupoEstable', 'calendarioAcademico'])
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->findOrFail($id);

        abort_unless(
            $docente && (int) $carga->docente_id === (int) $docente->id,
            403,
            'No tienes permiso para modificar este grupo estable.'
        );

        return view('admin.maestros.stephania.mis_grupos.edit', [
            'carga' => $carga,
            'anioModelo' => $anioModelo,
        ]);
    }

    /**
     * Actualiza el Grupo Estable ofertado por el docente autenticado.
     */
    public function update(Request $request, $id)
    {
        if (!AnioEscolarSeleccionado::esActual()) {
            return redirect()
                ->route('admin.mis-grupos.index')
                ->with('error', 'No puedes modificar grupos en un año escolar anterior (solo consulta).');
        }

        $validated = $request->validate([
            'nombre_grupo_estable' => ['required', 'string', 'max:255'],
            'codigo' => ['nullable', 'string', 'max:20'],
        ], [
            'nombre_grupo_estable.required' => 'El nombre del Grupo Estable es obligatorio.',
            'nombre_grupo_estable.max' => 'El nombre no puede superar los 255 caracteres.',
            'codigo.max' => 'El código no puede superar los 20 caracteres.',
        ]);

        $docente = auth()->user()?->persona?->docente;

        $carga = CargaAcademica::with('grupoEstable')
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->findOrFail($id);

        abort_unless(
            $docente && (int) $carga->docente_id === (int) $docente->id,
            403,
            'No tienes permiso para modificar este grupo estable.'
        );

        $nombre = trim($validated['nombre_grupo_estable']);
        $codigo = array_key_exists('codigo', $validated) && $validated['codigo'] !== null
            ? trim($validated['codigo'])
            : $carga->grupoEstable?->codigo;

        $ocupadoPorOtro = CargaAcademica::where('calendario_academico_id', $carga->calendario_academico_id)
            ->where('tipo', TipoAsignacionNota::GrupoEstable)
            ->where('activa', true)
            ->where('id', '!=', $carga->id)
            ->whereHas('grupoEstable', function ($q) use ($nombre) {
                $q->whereRaw('LOWER(nombre_grupo_estable) = ?', [mb_strtolower($nombre)]);
            })
            ->exists();

        if ($ocupadoPorOtro) {
            return back()
                ->withInput()
                ->with('error', 'Ya existe otro docente ofertando un Grupo Estable con ese nombre.');
        }

        if ($carga->grupoEstable) {
            $carga->grupoEstable->update([
                'nombre_grupo_estable' => $nombre,
                'codigo' => $codigo ?: $carga->grupoEstable->codigo,
            ]);
        }

        $carga->update(['sincronizada_at' => now()]);

        return redirect()
            ->route('admin.mis-grupos.index')
            ->with('success', 'Grupo Estable actualizado exitosamente.');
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
