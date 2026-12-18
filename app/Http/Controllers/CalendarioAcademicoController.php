<?php

namespace App\Http\Controllers;

use App\Services\Notas\ConfiguracionReporteService;
use App\Enums\EstadoCalendario;
use App\Models\AnioEscolar;
use App\Support\AnioEscolarSeleccionado;
use App\Models\CalendarioAcademico;
use App\Models\CalendarioDia;
use App\Models\CargaAcademica;
use App\Models\Lapso;
use App\Services\Calendario\ReporteCalendarioService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CalendarioAcademicoController extends Controller
{
    /**
     * Lista todos los calendarios cargados, con su año escolar y estado.
     */
    public function index(): View
    {
        $calendarios = CalendarioAcademico::with('anioEscolar')
            ->withCount('dias')
            ->latest()
            ->paginate(15);

                // Solo se crea calendario para el año activo, y solo si todavía no tiene uno.
        $anioActivo = $this->anioActivo();
        $puedeCrear = $anioActivo && ! $anioActivo->calendarioAcademico()->exists();
        $baseFecha = $anioActivo?->inicio_anio_escolar && now()->lt($anioActivo->inicio_anio_escolar)
            ? $anioActivo->inicio_anio_escolar->copy()
            : now();
        $defaultApertura = $baseFecha->format('Y-m-d');
        $defaultCierre = $baseFecha->copy()->addDays(7)->format('Y-m-d');

        return view('calendario_academico.index', compact(
            'calendarios',
            'anioActivo',
            'puedeCrear',
            'defaultApertura',
            'defaultCierre'
        ));
    }

    /** El año escolar activo (o extendido): el único para el que se crea calendario. */
    private function anioActivo(): ?AnioEscolar
    {
        return AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
    }

    /** Si no se puede crear calendario, devuelve el motivo; si se puede, null. */
    private function motivoNoCrear(?AnioEscolar $anio): ?string
    {
        if (! $anio) {
            return 'No hay un año escolar activo: el calendario solo se crea para el año activo.';
        }

        if ($anio->calendarioAcademico()->exists()) {
            return 'El año escolar activo ya tiene su calendario académico: no se puede crear otro.';
        }

        return null;

    }



    /**
     * Muestra el formulario para empezar un calendario 100% manual
     * — solo pide el año escolar, el resto se construye evento por evento.
     */
        public function createManual(): View|RedirectResponse
    {
        $anio = $this->anioActivo();

        if ($motivo = $this->motivoNoCrear($anio)) {
            return redirect()->route('admin.calendario_academico.index')->with('error', $motivo);
        }

        return view('calendario_academico.create-manual', compact('anio'));
    }

    /**
     *  Entrega los días ya registrados para las vistas de Calendario y Semana.
     */
    public function show(CalendarioAcademico $calendarioAcademico):View{

        $calendarioAcademico->load('anioEscolar');

        $dias = $calendarioAcademico->dias()
        ->orderBy('fecha')
        ->get();

        // solo los que tienen una fecha real (todos los eventos manuales la tienen)

        $diasParaCalendario = $dias
        ->whereNotNull('fecha')
        ->map(fn (CalendarioDia $dia) => [
            'id' => $dia->id,
            'fecha' => $dia->fecha->toDateString(),
            'texto' => $dia->texto_extraido,
            'programacion' => $dia->programacion,
            'categoria' => $dia->categoria->value,
            'categoriaLabel' => $dia->categoria->label(),
            'esEfemeride' => $dia->es_efemeride,
            'colorHex' => $dia->color?->hex(),
            'colorValue' => $dia->color?->value,
            'aplica_personal' => $dia->aplica_personal,
            'aplica_estudiantes' => $dia->aplica_estudiantes,
            'esSistema' => false,
        ])
        ->values();

        // Inyectar hitos de sistema (solo lectura, con color temático por módulo)
        $hitosSistema = [
            'hito_apertura_disp' => ['fecha' => $calendarioAcademico->fecha_apertura_disponibilidad, 'titulo' => 'Inicio Disp. Docente', 'colorHex' => '#4A6FC1', 'colorValue' => 'azul'],
            'hito_cierre_disp' => ['fecha' => $calendarioAcademico->fecha_cierre_disponibilidad, 'titulo' => 'Cierre Disp. Docente', 'colorHex' => '#4A6FC1', 'colorValue' => 'azul'],
            'hito_apertura_oferta' => ['fecha' => $calendarioAcademico->fecha_apertura_oferta_grupos, 'titulo' => 'Inicio Oferta Grupos Estables', 'colorHex' => '#ffc107', 'colorValue' => 'amarillo'],
            'hito_cierre_oferta' => ['fecha' => $calendarioAcademico->fecha_cierre_oferta_grupos, 'titulo' => 'Cierre Oferta Grupos Estables', 'colorHex' => '#ffc107', 'colorValue' => 'amarillo'],
            'hito_apertura_insc' => ['fecha' => $calendarioAcademico->fecha_apertura_inscripcion_grupos, 'titulo' => 'Inicio Inscripción Grupos Estables', 'colorHex' => '#198754', 'colorValue' => 'verde'],
            'hito_cierre_insc' => ['fecha' => $calendarioAcademico->fecha_cierre_inscripcion_grupos, 'titulo' => 'Cierre Inscripción Grupos Estables', 'colorHex' => '#198754', 'colorValue' => 'verde'],
        ];

        foreach ($hitosSistema as $hitoId => $hito) {
            if ($hito['fecha']) {
                $diasParaCalendario->push([
                    'id' => $hitoId,
                    'fecha' => $hito['fecha']->toDateString(),
                    'texto' => $hito['titulo'],
                    'categoria' => 'sistema',
                    'categoriaLabel' => 'Hito del Sistema',
                    'esEfemeride' => false,
                    'colorHex' => $hito['colorHex'],
                    'colorValue' => $hito['colorValue'],
                    'aplica_personal' => true,
                    'aplica_estudiantes' => false,
                    'esSistema' => true,
                ]);
            }
        }

                // Lapsos del año: se pintan como una franja de color en el calendario.
        $lapsos = \App\Models\Lapso::where('anio_escolar_id', $calendarioAcademico->anio_escolar_id)
            ->orderBy('numero')
            ->get();

        $lapsosParaCalendario = $lapsos->map(fn ($lapso) => [
            'nombre' => $lapso->nombre,
            'color' => ($lapso->numero - 1) % 4 + 1,
            'inicio' => $lapso->fecha_inicio->toDateString(),
            'fin' => $lapso->fecha_fin->toDateString(),
        ])->values();

        $inicioAnio = $calendarioAcademico->anioEscolar->inicio_anio_escolar;
        $baseFecha = $inicioAnio && now()->lt($inicioAnio) ? $inicioAnio->copy() : now();
        $defaultApertura = $baseFecha->format('Y-m-d');
        $defaultCierre = $baseFecha->copy()->addDays(7)->format('Y-m-d');

        return view('calendario_academico.show',[
            'calendario' =>$calendarioAcademico,
            'lapsos' => $lapsos,
            'lapsosParaCalendarioJson' => $lapsosParaCalendario->toJson(),
            'diasParaCalendarioJson' => $diasParaCalendario->toJson(),
            'inicioAnioEscolar' => $inicioAnio,
            'cierreAnioEscolar' => $calendarioAcademico->anioEscolar->cierre_anio_escolar,
            'defaultApertura' => $defaultApertura,
            'defaultCierre' => $defaultCierre,
        ]);


    }

    /**
     * Crea un calendario_academico para un año escolar que todavía no tiene
     * ninguno. Como ya no existe revisión de candidatos de PDF, el
     * calendario nace directamente confirmado: cada evento manual se
     * confirma por su cuenta en el momento en que se registra.
     */
    public function storeManual(): RedirectResponse
    {
        // El año no lo elige el usuario: siempre es el activo.
        $anio = $this->anioActivo();

        if ($motivo = $this->motivoNoCrear($anio)) {
            return redirect()->route('admin.calendario_academico.index')->with('error', $motivo);
        }

        $calendario = CalendarioAcademico::create([
            'anio_escolar_id' => $anio->id,
            'estado' => EstadoCalendario::Confirmado,
            'fecha_confirmacion' => now(),
        ]);


        // Los lapsos que ya tenga ese año quedan enlazados al calendario nuevo.
        \App\Models\Lapso::where('anio_escolar_id', $calendario->anio_escolar_id)->update(['calendario_academico_id' => $calendario->id]);

        return redirect()
            ->route('admin.calendario_academico.show',$calendario)
            ->with('exito','Calendario creado de manera manual. Ahora puedes agregar los días uno por uno.');
    }

    /** Edita el estado de un calendario. El año escolar no se cambia: cada calendario es de su año. */
    public function update(Request $request, CalendarioAcademico $calendarioAcademico): RedirectResponse
    {
        $validado = $request->validate([
            'estado' => ['required', \Illuminate\Validation\Rule::enum(EstadoCalendario::class)],
        ], [
            'estado.required' => 'Debes elegir el estado.',
            'estado.enum' => 'El estado elegido no es válido.',
        ]);

        $estado = EstadoCalendario::from($validado['estado']);

        $calendarioAcademico->update([
            'estado' => $estado,
            // La fecha de confirmación se pone al confirmar y se borra si vuelve a pendiente.
            'fecha_confirmacion' => $estado === EstadoCalendario::Confirmado
                ? ($calendarioAcademico->fecha_confirmacion ?? now())
                : null,
        ]);

        return redirect()
            ->route('admin.calendario_academico.index')
            ->with('exito', 'Calendario actualizado correctamente.');
    }

    /**
     * Guarda las 6 fechas de hitos del sistema (Disponibilidad Docente y Grupos Estables).
     */
    public function updateHitos(Request $request, CalendarioAcademico $calendarioAcademico): RedirectResponse
    {
        $validado = $request->validate([
            'fecha_apertura_disponibilidad' => ['required', 'date'],
            'fecha_cierre_disponibilidad' => ['required', 'date', 'after_or_equal:fecha_apertura_disponibilidad'],
            'fecha_apertura_oferta_grupos' => ['required', 'date'],
            'fecha_cierre_oferta_grupos' => ['required', 'date', 'after_or_equal:fecha_apertura_oferta_grupos'],
            'fecha_apertura_inscripcion_grupos' => ['required', 'date'],
            'fecha_cierre_inscripcion_grupos' => ['required', 'date', 'after_or_equal:fecha_apertura_inscripcion_grupos'],
        ], [
            'fecha_apertura_disponibilidad.required' => 'La fecha de apertura de disponibilidad es obligatoria.',
            'fecha_cierre_disponibilidad.required' => 'La fecha de cierre de disponibilidad es obligatoria.',
            'fecha_cierre_disponibilidad.after_or_equal' => 'La fecha de cierre de disponibilidad debe ser igual o posterior a la de apertura.',
            'fecha_apertura_oferta_grupos.required' => 'La fecha de apertura de oferta de grupos es obligatoria.',
            'fecha_cierre_oferta_grupos.required' => 'La fecha de cierre de oferta de grupos es obligatoria.',
            'fecha_cierre_oferta_grupos.after_or_equal' => 'La fecha de cierre de oferta de grupos debe ser igual o posterior a la de apertura.',
            'fecha_apertura_inscripcion_grupos.required' => 'La fecha de apertura de inscripción a grupos es obligatoria.',
            'fecha_cierre_inscripcion_grupos.required' => 'La fecha de cierre de inscripción a grupos es obligatoria.',
            'fecha_cierre_inscripcion_grupos.after_or_equal' => 'La fecha de cierre de inscripción a grupos debe ser igual o posterior a la de apertura.',
        ]);

        $calendarioAcademico->update([
            'fecha_apertura_disponibilidad' => $validado['fecha_apertura_disponibilidad'],
            'fecha_cierre_disponibilidad' => $validado['fecha_cierre_disponibilidad'],
            'fecha_apertura_oferta_grupos' => $validado['fecha_apertura_oferta_grupos'],
            'fecha_cierre_oferta_grupos' => $validado['fecha_cierre_oferta_grupos'],
            'fecha_apertura_inscripcion_grupos' => $validado['fecha_apertura_inscripcion_grupos'],
            'fecha_cierre_inscripcion_grupos' => $validado['fecha_cierre_inscripcion_grupos'],
        ]);

        return redirect()
            ->route('admin.calendario_academico.show', $calendarioAcademico)
            ->with('exito', 'Hitos del sistema actualizados correctamente.');
    }

    /**
     * Elimina un calendario y, por la llave foránea en cascada, todos sus eventos.
     * Los lapsos que lo usaban quedan sin calendario (nullOnDelete), no se borran.
     */
    public function destroy(CalendarioAcademico $calendarioAcademico): RedirectResponse
    {
        $totalCargas = CargaAcademica::where('calendario_academico_id', $calendarioAcademico->id)->count();
        $totalLapsos = Lapso::where('calendario_academico_id', $calendarioAcademico->id)->count();

        if ($totalCargas > 0 || $totalLapsos > 0) {
            $motivos = [];
            if ($totalCargas > 0) {
                $motivos[] = "{$totalCargas} carga(s) académica(s)";
            }
            if ($totalLapsos > 0) {
                $motivos[] = "{$totalLapsos} lapso(s)";
            }

            return redirect()
                ->route('admin.calendario_academico.index')
                ->with(
                    'error',
                    'No se puede eliminar este calendario académico porque tiene ' . implode(' y ', $motivos)
                    . ' asociados. Solo se pueden eliminar calendarios que aún no tengan estructura académica vinculada.'
                );
        }

        try {
            $totalEventos = $calendarioAcademico->dias()->count();
            $calendarioAcademico->delete();

            return redirect()
                ->route('admin.calendario_academico.index')
                ->with('exito', "Calendario eliminado junto con sus {$totalEventos} eventos.");
        } catch (QueryException) {
            return redirect()
                ->route('admin.calendario_academico.index')
                ->with('error', 'No se puede eliminar este calendario académico porque está vinculado a otros registros del sistema.');
        }
    }

    // funcio 8 : aqui se crea un envento manual, si es un rango de dias , genera  UNA fila por cada dia del rango
    // cada fila queda como registro independiente  despues de creada
    public function eventoStore(Request $request,CalendarioAcademico $calendarioAcademico) : JsonResponse
    {
        $calendarioAcademico->load('anioEscolar');
        $datos = $this->validarDatosEvento($request,$calendarioAcademico);

        $fechas = $this->expandirRangoDeFechas($datos['fecha_inicio'],$datos['fecha_fin']);

        // Validar si ya existe un evento con el mismo texto en alguna de las fechas del rango
        foreach ($fechas as $fecha) {
            $existeDuplicado = $calendarioAcademico->dias()
                ->where('fecha', $fecha)
                ->where('texto_extraido', $datos['nombre'])
                ->exists();

            if ($existeDuplicado) {
                return response()->json([
                    'message' => "El evento \"{$datos['nombre']}\" ya está asignado para la fecha {$fecha}.",
                    'errors' => [
                        'nombre' => ["El evento \"{$datos['nombre']}\" ya está asignado para la fecha {$fecha}."]
                    ]
                ], 422);
            }
        }

        $creados = [];

        foreach ($fechas as $fecha) {
            $creados[] = CalendarioDia::create([
                'calendario_id' => $calendarioAcademico->id,
                'fecha' => $fecha,
                'texto_extraido' => $datos['nombre'],
                'programacion' => $datos['programacion'],
                'categoria' => $datos['categoria']->value,
                'aplica_personal' => $datos['aplica_personal'],
                'aplica_estudiantes' => $datos['aplica_estudiantes'],
                'es_efemeride' => $datos['es_efemeride'],
                'color' => $datos['color']?->value,
            ]);
        }

        return response()->json([
            'creados' => collect($creados)->map(fn(CalendarioDia $d) => $this->serializarDia($d)),
        ],201);

    }

    /*
    eventoUpdate, se edita un dia puntual, si se crea como un rango de dias, esto edita solo la fila de ese dia especifico , no la "serie" de
    dias completa - cada dia es un registro independiente desde que se creo

    */

    public function eventoUpdate(Request $request, CalendarioAcademico $calendarioAcademico, CalendarioDia $calendarioDia) : JsonResponse{

        abort_if($calendarioDia->calendario_id !== $calendarioAcademico->id,404);

        $calendarioAcademico->load('anioEscolar');
        $datos = $this->validarDatosEvento($request,$calendarioAcademico, esEdicionDeUnSoloDia : true);

        // Validar si ya existe otro evento con la misma fecha y descripción
        $existeDuplicado = $calendarioAcademico->dias()
            ->where('id', '!=', $calendarioDia->id)
            ->where('fecha', $datos['fecha_inicio'])
            ->where('texto_extraido', $datos['nombre'])
            ->exists();

        if ($existeDuplicado) {
            return response()->json([
                'message' => "El evento \"{$datos['nombre']}\" ya está asignado para la fecha {$datos['fecha_inicio']}.",
                'errors' => [
                    'nombre' => ["El evento \"{$datos['nombre']}\" ya está asignado para la fecha {$datos['fecha_inicio']}."]
                ]
            ], 422);
        }

        $calendarioDia->update([
            'texto_extraido' => $datos['nombre'],
            'programacion' => $datos['programacion'],
            'fecha' => $datos['fecha_inicio'],
            'categoria' => $datos['categoria']->value,
            'aplica_personal' => $datos['aplica_personal'],
            'aplica_estudiantes' => $datos['aplica_estudiantes'],
            'es_efemeride' => $datos['es_efemeride'],
            'color' => $datos['color']?->value,
        ]);

        return response()->json($this->serializarDia($calendarioDia));

    }

    /*
    elimina un dia puntual registrado.
    */

    public function eventoDestroy(CalendarioAcademico $calendarioAcademico, CalendarioDia $calendarioDia) : JsonResponse{
        abort_if($calendarioDia->calendario_id !== $calendarioAcademico->id,404);

        $calendarioDia->delete();

        return response()->json(['eliminado' => true]);

    }



    private function validarDatosEvento(Request $request, CalendarioAcademico $calendarioAcademico, bool $esEdicionDeUnSoloDia = false): array
    {
        $anioEscolar = $calendarioAcademico->anioEscolar;

        $reglas = [
            // en el campo de nombre se aceptan Letras, números, espacios, paréntesis, comas, guiones, dos puntos, puntos y barras.
            'nombre' => ['required', 'string', 'max:255', 'regex:/^[\p{L}\p{N}\s\(\),\/:\.\-]+$/u'],
            'programacion' => ['nullable', 'string', 'max:200'],
            'fecha_inicio' => [
                'required', 'date',
                'after_or_equal:' . $anioEscolar->inicio_anio_escolar->copy()->startOfMonth()->toDateString(),
                'before_or_equal:' . $anioEscolar->cierre_anio_escolar->copy()->endOfMonth()->toDateString(),
            ],
            'es_no_laborable' => ['required', 'boolean'],
            'es_efemeride' => ['required', 'boolean'],
            'aplica_a' => ['required_if:es_no_laborable,1,true', 'nullable', 'in:estudiantes,docentes,ambos'],
            'color' => ['nullable', \Illuminate\Validation\Rule::in(
                array_map(fn ($c) => $c->value, \App\Enums\ColorEvento::seleccionables())
            )],
        ];

        // El rango de fechas solo aplica al crear; al editar, se edita un
        // único día puntual .
        if (! $esEdicionDeUnSoloDia) {
            $reglas['fecha_fin'] = ['nullable', 'date', 'after_or_equal:fecha_inicio',
                'before_or_equal:' . $anioEscolar->cierre_anio_escolar->copy()->endOfMonth()->toDateString()];
        }

        $mensajes = [
            'nombre.required' => 'El nombre del evento es obligatorio.',
            'nombre.string' => 'El nombre del evento no es válido.',
            'nombre.max' => 'El nombre del evento no puede tener más de 255 caracteres.',
            'nombre.regex' => 'El nombre solo puede tener letras, números, espacios, paréntesis, comas y barras (/).',

            'fecha_inicio.required' => 'Debes indicar la fecha de inicio del evento.',
            'fecha_inicio.date' => 'La fecha de inicio no es una fecha válida.',
            'fecha_inicio.after_or_equal' => 'La fecha de inicio no puede ser anterior al inicio del año escolar (:date).',
            'fecha_inicio.before_or_equal' => 'La fecha de inicio no puede ser posterior al cierre del año escolar (:date).',

            'fecha_fin.date' => 'La fecha de fin no es una fecha válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
            'fecha_fin.before_or_equal' => 'La fecha de fin no puede ser posterior al cierre del año escolar (:date).',

            'es_no_laborable.required' => 'Debes indicar si el día es laborable o no laborable.',
            'es_no_laborable.boolean' => 'El tipo de día no es válido.',

            'es_efemeride.required' => 'Debes indicar si el evento es una efeméride.',
            'es_efemeride.boolean' => 'El valor de efeméride no es válido.',

            'aplica_a.required_if' => 'Debes indicar a quién aplica el día no laborable: estudiantes, docentes o ambos.',
            'aplica_a.in' => 'La opción de "aplica a" seleccionada no es válida.',

            'color.in' => 'El color seleccionado no está disponible en la paleta.',
            'programacion.max' => 'El campo Eventos y programación no puede tener más de 200 caracteres.',
        ];

        $validado = $request->validate($reglas, $mensajes);

        $esNoLaborable = (bool) $validado['es_no_laborable'];
        $esEfemeride = (bool) $validado['es_efemeride'];
        $aplicaA = $validado['aplica_a'] ?? null;

        $aplicaPersonal = ! $esNoLaborable || in_array($aplicaA, ['docentes', 'ambos'], true);
        $aplicaEstudiantes = ! $esNoLaborable || in_array($aplicaA, ['estudiantes', 'ambos'], true);

        $colorElegido = isset($validado['color'])
            ? \App\Enums\ColorEvento::from($validado['color'])
            : null;

        $programacion = isset($validado['programacion']) && trim($validado['programacion']) !== ''
            ? trim($validado['programacion'])
            : null;

        return [
            'nombre' => $validado['nombre'],
            'programacion' => $programacion,
            'fecha_inicio' => $validado['fecha_inicio'],
            'fecha_fin' => $validado['fecha_fin'] ?? $validado['fecha_inicio'],
            'categoria' => $esNoLaborable ? \App\Enums\CategoriaDia::NoLaborable : \App\Enums\CategoriaDia::Laborable,
            'aplica_personal' => $aplicaPersonal,
            'aplica_estudiantes' => $aplicaEstudiantes,
            'es_efemeride' => $esEfemeride,
            'color' => CalendarioDia::determinarColor($esNoLaborable, $aplicaPersonal, $aplicaEstudiantes, $esEfemeride, $colorElegido),
        ];
    }

    // genera la lista de fechas (formato y-m-d)

 private function expandirRangoDeFechas(string $inicio, string $fin): array
    {
        $fechas = [];
        $cursor = \Carbon\Carbon::parse($inicio);
        $final = \Carbon\Carbon::parse($fin);

        while ($cursor->lte($final)) {
            $fechas[] = $cursor->toDateString();
            $cursor->addDay();
        }

        return $fechas;
    }

    private function serializarDia(CalendarioDia $dia): array
    {
        return [
            'id' => $dia->id,
            'fecha' => $dia->fecha->toDateString(),
            'texto' => $dia->texto_extraido,
            'programacion' => $dia->programacion,
            'categoria' => $dia->categoria->value,
            'categoriaLabel' => $dia->categoria->label(),
            'esEfemeride' => $dia->es_efemeride,
            'colorHex' => $dia->color?->hex(),
            'colorValue' => $dia->color?->value,
            'aplica_personal' => $dia->aplica_personal,
            'aplica_estudiantes' => $dia->aplica_estudiantes,
        ];
    }

    /** Reporte PDF del Calendario Escolar con sus Actividades, Feriados y Efemérides mes por mes. */
    public function reporteCalendarioPdf(CalendarioAcademico $calendarioAcademico, ReporteCalendarioService $service,ConfiguracionReporteService $cfgService): Response
    {
        $datos = $service->datosCalendarioPdf($calendarioAcademico);
        $anioTxt = $datos['anio']->inicio_anio_escolar->format('Y') . '_' . $datos['anio']->cierre_anio_escolar->format('Y');

              $datos = $cfgService->enriquecerDatos('calendario_escolar', $service->datosCalendarioPdf($calendarioAcademico));
      $anioTxt = $datos['anio']->inicio_anio_escolar->format('Y') . '_' . $datos['anio']->cierre_anio_escolar->format('Y');

      return $cfgService->aplicarPapel(
          Pdf::loadView('calendario_academico.pdf.calendario_actividades', $datos),
          $datos['cfgReporte']
      )->stream("calendario_academico_{$anioTxt}.pdf");
    }

    /** Reporte PDF del Cronograma de Actividades semanal por Momento Pedagógico (Lapso). */
    public function reporteCronogramaPdf(
        CalendarioAcademico $calendarioAcademico,
        Lapso $lapso,
        ReporteCalendarioService $service,
        ConfiguracionReporteService $cfgService
    ): Response {
        abort_if((int) $lapso->anio_escolar_id !== (int) $calendarioAcademico->anio_escolar_id, 404);

        $datos = $service->datosCronogramaPdf($calendarioAcademico, $lapso);

      $datos = $cfgService->enriquecerDatos('cronograma_actividades', $service->datosCronogramaPdf($calendarioAcademico, $lapso));

      return $cfgService->aplicarPapel(
          Pdf::loadView('calendario_academico.pdf.cronograma_actividades', $datos),
          $datos['cfgReporte']
      )->stream("cronograma_actividades_lapso{$lapso->numero}.pdf");
    }
}
