<?php

namespace App\Http\Controllers;

use App\Enums\Dia;
use App\Mail\HorarioLaboralMailable;
use App\Models\AnioEscolar;
use App\Models\ConfiguracionHorario;
use App\Models\Genero;
use App\Models\HorarioLaboral;
use App\Models\Institucion;
use App\Models\Persona;
use App\Models\Personal;
use App\Models\TipoDocumento;
use App\Services\ConfiguracionHorarioService;
use App\Services\HorarioLaboralService;
use App\Support\AnioEscolarSeleccionado;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class HorarioLaboralController extends Controller
{
    public function index(Request $request, ConfiguracionHorarioService $configService)
    {
        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        $tipo = $request->query('tipo', '');
        $buscar = trim((string) $request->query('buscar', ''));

        $personales = Personal::with(['persona.tipoDocumento'])
            ->withCount([
                'horarioLaboral as bloques_count' => fn ($q) => $q->when($anioId, fn ($sub) => $sub->where('anio_escolar_id', $anioId)),
            ])
            ->where('status', true)
            ->when(in_array($tipo, [Personal::TIPO_ADMINISTRATIVO, Personal::TIPO_OBRERO], true), function ($q) use ($tipo) {
                $q->where('tipo', $tipo);
            })
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->whereHas('persona', function ($sub) use ($buscar) {
                    $sub->where('primer_nombre', 'like', "%{$buscar}%")
                        ->orWhere('primer_apellido', 'like', "%{$buscar}%")
                        ->orWhere('numero_documento', 'like', "%{$buscar}%");
                });
            })
            ->orderBy('tipo')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $overridesIds = ($anioId && $personales->isNotEmpty())
            ? HorarioLaboral::override()
                ->where('anio_escolar_id', $anioId)
                ->whereIn('personal_id', $personales->pluck('id'))
                ->distinct()
                ->pluck('personal_id')
                ->flip()
            : collect();

        $maxBloques = $configService->actual()?->numero_bloques ?? 8;
        $modificadosIds = collect();

        if ($anioId && $personales->isNotEmpty()) {
            $defaultsPorTipo = HorarioLaboral::default()
                ->where('anio_escolar_id', $anioId)
                ->get()
                ->groupBy('tipo_personal');

            $overridesPorPersonal = HorarioLaboral::override()
                ->where('anio_escolar_id', $anioId)
                ->whereIn('personal_id', $personales->pluck('id'))
                ->get()
                ->groupBy('personal_id');

            foreach ($personales as $p) {
                $filasPropias = $overridesPorPersonal->get($p->id);
                if (!$filasPropias || $filasPropias->isEmpty()) {
                    continue;
                }

                $jornadaP = $p->tipo_jornada ?: Personal::JORNADA_COMPLETA;
                if ($jornadaP === Personal::JORNADA_ROTATIVA) {
                    $modificadosIds->put($p->id, true);
                    continue;
                }

                $plantillaTipo = $defaultsPorTipo->get($p->tipo, collect());
                if ($plantillaTipo->isEmpty()) {
                    $modificadosIds->put($p->id, true);
                    continue;
                }

                if ($jornadaP === Personal::JORNADA_PARCIAL) {
                    $rangoP = $p->rangoParcial((int) $maxBloques);
                    $esperadas = $plantillaTipo
                        ->filter(fn ($d) => (int) $d->bloque >= $rangoP['inicio'] && (int) $d->bloque <= $rangoP['fin']);
                } else {
                    $esperadas = $plantillaTipo;
                }

                $firmaActual = $filasPropias
                    ->map(fn ($r) => "{$r->dia}_{$r->bloque}_" . ($r->turno ?? ''))
                    ->sort()
                    ->values()
                    ->all();

                $firmaEsperada = $esperadas
                    ->map(fn ($r) => "{$r->dia}_{$r->bloque}_" . ($r->turno ?? ''))
                    ->sort()
                    ->values()
                    ->all();

                if ($firmaActual !== $firmaEsperada) {
                    $modificadosIds->put($p->id, true);
                }
            }
        }

        $tiposDocumento = TipoDocumento::where('status', 1)->orderBy('id')->get();
        $config = $configService->actual();
        $bloquesConfig = $config ? $configService->bloques($config) : collect();
        $maxBloques = $config ? (int) $config->numero_bloques : 8;

        return view('admin.maestros.stephania.horario_laboral.index', [
            'personales'     => $personales,
            'anio'           => $anio,
            'tipo'           => $tipo,
            'buscar'         => $buscar,
            'tiposDocumento' => $tiposDocumento,
            'overridesIds'   => $overridesIds,
            'modificadosIds' => $modificadosIds,
            'maxBloques'     => $maxBloques,
            'bloquesConfig'  => $bloquesConfig,
        ]);
    }

    public function buscarPersona(Request $request)
    {
        $numero = trim((string) $request->query('numero_documento', ''));
        $numeroLimpio = preg_replace('/^[VEJPG]-/i', '', $numero);

        if ($numeroLimpio === '') {
            return response()->json(['encontrada' => false]);
        }

        $persona = Persona::with('tipoDocumento')
            ->where(function ($q) use ($numero, $numeroLimpio) {
                $q->where('numero_documento', $numero)
                    ->orWhere('numero_documento', $numeroLimpio);
            })
            ->when($request->filled('tipo_documento_id'), fn ($q) => $q->where('tipo_documento_id', $request->tipo_documento_id))
            ->first();

        if (!$persona) {
            return response()->json(['encontrada' => false]);
        }

        return response()->json([
            'encontrada' => true,
            'persona'    => [
                'id'                => $persona->id,
                'tipo_documento_id' => $persona->tipo_documento_id,
                'numero_documento'  => $persona->numero_documento,
                'primer_nombre'     => $persona->primer_nombre,
                'primer_apellido'   => $persona->primer_apellido,
                'telefono'          => $persona->telefono,
                'email'             => $persona->email,
            ],
        ]);
    }

    public function createPersonal()
    {
        $tiposDocumento = TipoDocumento::where('status', 1)->orderBy('id')->get();

        return view('admin.maestros.stephania.horario_laboral.create', [
            'tiposDocumento' => $tiposDocumento,
        ]);
    }

    public function storePersonal(Request $request)
    {
        $maxBloques = (int) (ConfiguracionHorario::first()?->numero_bloques ?? 8);

        $validated = $request->validate([
            'tipo_documento_id' => 'required|integer|exists:tipo_documentos,id',
            'numero_documento'  => ['required', 'regex:/^\d{1,8}$/'],
            'tipo'              => 'required|string|in:administrativo,obrero',
            'tipo_jornada'      => 'nullable|string|in:completa,parcial,rotativa',
            'bloques_por_dia'   => 'required_if:tipo_jornada,parcial|nullable|integer|min:1|max:20',
            'bloque_inicio'     => "nullable|integer|min:1|max:{$maxBloques}",
            'cargo'             => 'nullable|string|max:100',
            'primer_nombre'     => 'nullable|string|max:50',
            'primer_apellido'   => 'nullable|string|max:50',
            'telefono'          => 'nullable|string|max:20',
            'email'             => 'nullable|email|max:150',
        ], [
            'numero_documento.regex' => 'La cédula debe contener solo números y máximo 8 dígitos.',
        ]);

        $numRaw = trim($validated['numero_documento']);
        $numLimpio = preg_replace('/^[VEJPG]-/i', '', $numRaw);

        $persona = Persona::where('tipo_documento_id', $validated['tipo_documento_id'])
            ->where(function ($q) use ($numRaw, $numLimpio) {
                $q->where('numero_documento', $numRaw)
                    ->orWhere('numero_documento', $numLimpio);
            })
            ->first();

        if (!$persona) {
            $request->validate([
                'primer_nombre'   => 'required|string|max:50',
                'primer_apellido' => 'required|string|max:50',
            ], [
                'primer_nombre.required'   => 'El nombre es obligatorio para registrar una persona nueva.',
                'primer_apellido.required' => 'El apellido es obligatorio para registrar una persona nueva.',
            ]);

            $genero = Genero::firstOrCreate(
                ['genero' => 'No especificado'],
                ['status' => 1]
            );

            $persona = Persona::create([
                'tipo_documento_id' => $validated['tipo_documento_id'],
                'numero_documento'  => $numLimpio !== '' ? $numLimpio : $numRaw,
                'primer_nombre'     => trim($validated['primer_nombre']),
                'primer_apellido'   => trim($validated['primer_apellido']),
                'telefono'          => $validated['telefono'] ?? null,
                'email'             => !empty($validated['email']) ? trim($validated['email']) : null,
                'fecha_nacimiento'  => '1990-01-01',
                'genero_id'         => $genero->id,
                'status'            => 1,
            ]);
        } elseif (!empty($validated['email'])) {
            $persona->update(['email' => trim($validated['email'])]);
        }

        $yaExiste = Personal::where('persona_id', $persona->id)
            ->where('tipo', $validated['tipo'])
            ->exists();

        if ($yaExiste) {
            throw ValidationException::withMessages([
                'tipo' => ["Esta persona ya existe registrada como personal {$validated['tipo']}."],
            ]);
        }

        $tipoJornada = $validated['tipo_jornada'] ?? Personal::JORNADA_COMPLETA;

        Personal::create([
            'persona_id'      => $persona->id,
            'tipo'            => $validated['tipo'],
            'tipo_jornada'    => $tipoJornada,
            'bloques_por_dia' => $tipoJornada === Personal::JORNADA_PARCIAL ? ($validated['bloques_por_dia'] ?? null) : null,
            'bloque_inicio'   => $tipoJornada === Personal::JORNADA_PARCIAL ? ($validated['bloque_inicio'] ?? null) : null,
            'cargo'           => $validated['cargo'] ?? null,
            'status'          => true,
        ]);

        return redirect()
            ->route('admin.horario-laboral.index')
            ->with('success', 'Personal registrado correctamente.');
    }

    public function show($personal_id, HorarioLaboralService $service)
    {
        $personal = Personal::with(['persona.tipoDocumento', 'persona.user'])->findOrFail($personal_id);

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        $datos = $anioId
            ? $service->matrizEfectiva((int) $personal->id, (int) $anioId)
            : ['origen' => 'sin_horario', 'bloques' => collect(), 'dias' => collect(), 'asignaciones' => collect()];

        $asignacionesMap = [];
        foreach ($datos['asignaciones'] as $asig) {
            $asignacionesMap[$asig->dia . '_' . $asig->bloque] = $asig;
        }

        $maxBloques = $datos['bloques']->isNotEmpty()
            ? (int) $datos['bloques']->keys()->max()
            : (int) (ConfiguracionHorario::first()?->numero_bloques ?? 8);

        $correoDestino = $personal->persona?->email ?: $personal->persona?->user?->email;
        $puedeEnviarCorreo = !empty($correoDestino);

        return view('admin.maestros.stephania.horario_laboral.show', [
            'personal'          => $personal,
            'anio'              => $anio,
            'origen'            => $datos['origen'],
            'bloques'           => $datos['bloques'],
            'dias'              => $datos['dias'],
            'asignacionesMap'   => $asignacionesMap,
            'totalAsignados'    => $datos['asignaciones']->count(),
            'maxBloques'        => $maxBloques,
            'correoDestino'     => $correoDestino,
            'puedeEnviarCorreo' => $puedeEnviarCorreo,
        ]);
    }

    public function asignarBloque(Request $request, $personal_id, HorarioLaboralService $service)
    {
        $personal = Personal::findOrFail($personal_id);

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');

        $validated = $request->validate([
            'dia'    => 'required|integer|min:1|max:5',
            'bloque' => 'required|integer|min:1',
            'turno'  => 'nullable|string|in:mañana,tarde,noche',
        ]);

        try {
            $tieneOverride = HorarioLaboral::override()
                ->where('anio_escolar_id', $anioId)
                ->where('personal_id', $personal->id)
                ->exists();

            if (!$tieneOverride) {
                $defaults = HorarioLaboral::default()
                    ->delTipo($personal->tipo)
                    ->where('anio_escolar_id', $anioId)
                    ->get();

                foreach ($defaults as $def) {
                    if ($def->dia === (int) $validated['dia'] && $def->bloque === (int) $validated['bloque']) {
                        continue;
                    }
                    $service->asignar([
                        'anio_escolar_id' => $anioId,
                        'personal_id'     => $personal->id,
                        'dia'             => (int) $def->dia,
                        'bloque'          => (int) $def->bloque,
                        'turno'           => $def->turno,
                    ]);
                }
            }

            $registro = $service->asignar([
                'anio_escolar_id' => $anioId,
                'personal_id'     => $personal->id,
                'dia'             => (int) $validated['dia'],
                'bloque'          => (int) $validated['bloque'],
                'turno'           => $validated['turno'] ?? null,
            ]);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => collect($e->errors())->flatten()->first() ?? 'Error de validación.',
                    'errors'  => $e->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'mensaje'  => 'Bloque laboral asignado correctamente.',
                'registro' => $registro,
            ]);
        }

        return redirect()
            ->route('admin.horario-laboral.show', $personal->id)
            ->with('success', 'Bloque laboral asignado correctamente.');
    }

    public function liberarBloque(Request $request, $id, HorarioLaboralService $service)
    {
        $registro = HorarioLaboral::findOrFail($id);
        $personalId = $registro->personal_id;

        if ($personalId === null) {
            $personalId = (int) $request->input('personal_id');
            $personal = Personal::findOrFail($personalId);
            $anioId = $registro->anio_escolar_id;

            $defaults = HorarioLaboral::default()
                ->delTipo($personal->tipo)
                ->where('anio_escolar_id', $anioId)
                ->get();

            foreach ($defaults as $def) {
                if ((int) $def->id === (int) $registro->id) {
                    continue;
                }
                $service->asignar([
                    'anio_escolar_id' => $anioId,
                    'personal_id'     => $personal->id,
                    'dia'             => (int) $def->dia,
                    'bloque'          => (int) $def->bloque,
                    'turno'           => $def->turno,
                ]);
            }
        } else {
            $service->liberar((int) $id);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'mensaje' => 'Bloque laboral liberado correctamente.',
            ]);
        }

        return redirect()
            ->route('admin.horario-laboral.show', $personalId)
            ->with('success', 'Bloque laboral liberado correctamente.');
    }

    public function guardarDefault(Request $request, string $tipo, HorarioLaboralService $service)
    {
        abort_if(
            !in_array($tipo, [Personal::TIPO_ADMINISTRATIVO, Personal::TIPO_OBRERO], true),
            404,
            'Tipo de personal inválido.'
        );

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        abort_if(!$anioId, 422, 'No existe un año escolar activo.');

        $bloquesInput = $request->input('bloques');
        if (!is_array($bloquesInput)) {
            $celdas = $request->input('celdas', []);
            $bloquesInput = [];
            if (is_array($celdas)) {
                foreach ($celdas as $celda) {
                    if (is_string($celda) && preg_match('/^(\d+)_(\d+)$/', $celda, $m)) {
                        $bloquesInput[] = [
                            'dia'    => (int) $m[1],
                            'bloque' => (int) $m[2],
                        ];
                    }
                }
            }
        }

        $creados = $service->guardarDefault($tipo, (int) $anioId, $bloquesInput);
        $etiqueta = $tipo === Personal::TIPO_ADMINISTRATIVO ? 'Administrativo' : 'Obrero';

        return redirect()
            ->route('admin.horario-laboral.index')
            ->with('success', "Horario predeterminado de {$etiqueta} guardado ({$creados} bloque(s)).");
    }

    public function generar(Request $request, HorarioLaboralService $service)
    {
        $validated = $request->validate([
            'modo' => 'nullable|string|in:faltantes,sobrescribir',
        ]);

        $modo = $validated['modo'] ?? 'faltantes';
        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        abort_if(!$anioId, 422, 'No existe un año escolar activo.');

        $resumen = $service->generarTodos((int) $anioId, $modo);

        $mensaje = "Horarios generados: {$resumen['generadas']} persona(s), "
            . "{$resumen['parciales_ajustadas']} parcial(es) ajustada(s)"
            . ($resumen['parciales_recortados'] > 0 ? " ({$resumen['parciales_recortados']} recortado(s))" : '')
            . ", {$resumen['omitidas_por_edicion']} omitida(s) por edición, "
            . "{$resumen['omitidas_rotativa']} omitida(s) por jornada rotativa.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'resumen' => $resumen,
                'mensaje' => $mensaje,
            ]);
        }

        return redirect()
            ->route('admin.horario-laboral.index')
            ->with('success', $mensaje)
            ->with('resumen_generacion', $resumen);
    }

    public function restablecerPersonal($personal_id, HorarioLaboralService $service)
    {
        $personal = Personal::findOrFail($personal_id);

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        abort_if(!$anioId, 422, 'No existe un año escolar activo.');

        $creados = $service->restablecerDesdePlantilla((int) $personal->id, (int) $anioId);

        return redirect()
            ->route('admin.horario-laboral.show', $personal->id)
            ->with('success', "Horario restablecido al horario tipo ({$creados} bloques).");
    }

    public function limpiarOverride($personal_id, HorarioLaboralService $service)
    {
        $personal = Personal::findOrFail($personal_id);

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        abort_if(!$anioId, 422, 'No existe un año escolar activo.');

        $service->limpiarOverride((int) $personal->id, (int) $anioId);

        return redirect()
            ->route('admin.horario-laboral.show', $personal->id)
            ->with('success', 'La persona volvió al horario predeterminado de su tipo.');
    }

    public function pdfIndividual($personal_id)
    {
        $construido = $this->construirPdfLaboral((int) $personal_id);

        return $construido['pdf']->download($construido['filename']);
    }

    public function enviarCorreo(int $personal_id)
    {
        $personal = Personal::with(['persona.user', 'persona.tipoDocumento'])->findOrFail($personal_id);
        $email = $personal->persona?->email ?: $personal->persona?->user?->email;

        if (!$email) {
            return redirect()
                ->back()
                ->with('error', 'La persona no tiene correo registrado. Agrégalo en el registro de personal o en su usuario.');
        }

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        try {
            $construido = $this->construirPdfLaboral($personal->id);
            $mailable = new HorarioLaboralMailable(
                $construido['personal'],
                $construido['pdf']->output(),
                $construido['filename'],
                $anio
            );
            Mail::to($email)->send($mailable);
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->with('error', 'Error al enviar el correo: ' . $e->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', "Horario enviado a {$email}.");
    }

    public function enviarCorreosMasivo(Request $request)
    {
        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        $personales = Personal::with(['persona.user', 'persona.tipoDocumento'])
            ->where('status', true)
            ->orderBy('id')
            ->get();

        $enviados = 0;
        $sinCorreo = 0;
        $errores = 0;

        foreach ($personales as $personal) {
            $email = $personal->persona?->email ?: $personal->persona?->user?->email;
            if (!$email) {
                $sinCorreo++;
                continue;
            }

            try {
                $construido = $this->construirPdfLaboral($personal->id);
                $mailable = new HorarioLaboralMailable(
                    $construido['personal'],
                    $construido['pdf']->output(),
                    $construido['filename'],
                    $anio
                );
                Mail::to($email)->send($mailable);
                $enviados++;
            } catch (\Throwable $e) {
                $errores++;
            }
        }

        $resumen = [
            'enviados'   => $enviados,
            'sin_correo' => $sinCorreo,
            'errores'    => $errores,
        ];

        return redirect()
            ->back()
            ->with('success', "Enviados: {$enviados}. Sin correo: {$sinCorreo}. Errores: {$errores}.")
            ->with('resumen_envio_correos', $resumen);
    }

    private function construirPdfLaboral(int $personalId): array
    {
        $personal = Personal::with(['persona.tipoDocumento'])->findOrFail($personalId);

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        $service = app(HorarioLaboralService::class);
        $datos = $anioId
            ? $service->matrizEfectiva((int) $personal->id, (int) $anioId)
            : ['origen' => 'sin_horario', 'bloques' => collect(), 'dias' => collect(), 'matriz' => []];

        $persona = $personal->persona;
        $nombre = trim(($persona?->primer_nombre ?? '') . ' ' . ($persona?->primer_apellido ?? ''));
        $cedula = $persona?->cedula_formateada ?? 'SD';
        $cedulaArchivo = preg_replace('/[^A-Za-z0-9\-]/', '', $cedula) ?: (string) $personal->id;

        $jornada = $personal->tipo_jornada ?: 'completa';
        $jornadaTexto = match ($jornada) {
            'parcial'  => 'Parcial' . ($personal->bloques_por_dia ? " ({$personal->bloques_por_dia} bloques/día)" : ''),
            'rotativa' => 'Rotativa',
            default    => 'Completa',
        };

        $diasConBloques = $datos['dias']
            ->filter(fn ($d) => !empty($datos['matriz'][$d->value]))
            ->values();

        if ($diasConBloques->isEmpty()) {
            $diasLaborables = 'Sin días asignados';
        } elseif ($diasConBloques->count() === 5) {
            $diasLaborables = 'Lunes a Viernes';
        } else {
            $diasLaborables = $diasConBloques->map(fn ($d) => $d->label())->implode(', ');
        }

        $pdf = Pdf::loadView('admin.maestros.stephania.horario_laboral.pdf.horario_laboral', [
            'modo'       => 'individual',
            'personal'   => $personal,
            'bloques'    => $datos['bloques'],
            'dias'       => $datos['dias'],
            'matriz'     => $datos['matriz'],
            'encabezado' => [
                'institucion'     => Institucion::first(),
                'anio'            => $anio,
                'titulo'          => 'Horario Laboral Individual',
                'subtitulo'       => ($nombre !== '' ? $nombre : 'Personal') . ' (' . ucfirst($personal->tipo) . ')',
                'nombre'          => $nombre !== '' ? $nombre : 'Sin nombre',
                'cedula'          => $cedula,
                'tipo'            => ucfirst($personal->tipo),
                'cargo'           => $personal->cargo ?: 'Sin cargo',
                'jornada'         => $jornadaTexto,
                'dias_laborables' => $diasLaborables,
            ],
        ])->setPaper('letter', 'landscape');

        return [
            'pdf'      => $pdf,
            'filename' => "horario-laboral-{$cedulaArchivo}.pdf",
            'personal' => $personal,
            'origen'   => $datos['origen'] ?? 'sin_horario',
        ];
    }

    public function pdfConsolidado(Request $request, HorarioLaboralService $service, ConfiguracionHorarioService $configService)
    {
        $tipo = $request->query('tipo');
        abort_if(
            $tipo !== null && $tipo !== '' && !in_array($tipo, [Personal::TIPO_ADMINISTRATIVO, Personal::TIPO_OBRERO], true),
            422,
            'Tipo de personal inválido.'
        );

        $tipoJornada = $request->query('tipo_jornada');
        abort_if(
            $tipoJornada !== null && $tipoJornada !== '' && !in_array($tipoJornada, [Personal::JORNADA_COMPLETA, Personal::JORNADA_PARCIAL, Personal::JORNADA_ROTATIVA], true),
            422,
            'Tipo de jornada inválido.'
        );

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        $config = $configService->actual();
        $bloques = $config ? $configService->bloques($config) : collect();
        $maxBloques = $config ? (int) $config->numero_bloques : 8;
        $dias = collect(Dia::cases())
            ->filter(fn ($d) => $d->value >= 1 && $d->value <= 5)
            ->values();

        $tipos = $tipo ? [$tipo] : [Personal::TIPO_ADMINISTRATIVO, Personal::TIPO_OBRERO];
        $defaultsPorTipo = $anioId
            ? HorarioLaboral::default()
                ->where('anio_escolar_id', $anioId)
                ->whereIn('tipo_personal', $tipos)
                ->orderBy('dia')
                ->orderBy('bloque')
                ->get()
                ->groupBy('tipo_personal')
            : collect();

        $construirItem = function (string $t, string $jornadaTexto, $filas) use ($dias): array {
            $matriz = [];
            foreach ($filas as $asig) {
                $matriz[$asig->dia][$asig->bloque] = $asig;
            }

            $diasConBloques = $dias
                ->filter(fn ($d) => !empty($matriz[$d->value]))
                ->values();

            if ($diasConBloques->isEmpty()) {
                $diasLaborables = 'Sin días asignados';
            } elseif ($diasConBloques->count() === 5) {
                $diasLaborables = 'Lunes a Viernes';
            } else {
                $diasLaborables = $diasConBloques->map(fn ($d) => $d->label())->implode(', ');
            }

            return [
                'tipo'            => ucfirst($t),
                'jornada'         => $jornadaTexto,
                'dias_laborables' => $diasLaborables,
                'matriz'          => $matriz,
            ];
        };

        $listado = collect();

        foreach ($tipos as $t) {
            $plantilla = $defaultsPorTipo->get($t, collect());
            if ($plantilla->isEmpty()) {
                continue;
            }

            if (!$tipoJornada || $tipoJornada === Personal::JORNADA_COMPLETA) {
                $listado->push($construirItem($t, 'Tiempo Completo', $plantilla));
            }

            if (!$tipoJornada || $tipoJornada === Personal::JORNADA_PARCIAL) {
                $parciales = Personal::where('status', true)
                    ->where('tipo', $t)
                    ->where('tipo_jornada', Personal::JORNADA_PARCIAL)
                    ->get();

                if ($parciales->isNotEmpty()) {
                    $rangosVistos = [];
                    foreach ($parciales as $p) {
                        $rango = $p->rangoParcial($maxBloques);
                        $claveRango = "{$rango['inicio']}_{$rango['fin']}";
                        if (isset($rangosVistos[$claveRango])) {
                            continue;
                        }
                        $rangosVistos[$claveRango] = true;

                        $filasParcial = $plantilla->filter(
                            fn ($asig) => (int) $asig->bloque >= $rango['inicio'] && (int) $asig->bloque <= $rango['fin']
                        );
                        $listado->push($construirItem($t, "Medio Tiempo (B{$rango['inicio']}–B{$rango['fin']})", $filasParcial));
                    }
                } elseif ($tipoJornada === Personal::JORNADA_PARCIAL) {
                    $finDef = max(1, intdiv($maxBloques, 2));
                    $filasParcial = $plantilla->filter(fn ($asig) => (int) $asig->bloque <= $finDef);
                    $listado->push($construirItem($t, "Medio Tiempo (B1–B{$finDef})", $filasParcial));
                }
            }
        }

        $filtroTexto = match ($tipo) {
            Personal::TIPO_ADMINISTRATIVO => 'Administrativo',
            Personal::TIPO_OBRERO         => 'Obrero',
            default                       => 'Todos',
        };
        $jornadaFiltroTexto = match ($tipoJornada) {
            Personal::JORNADA_COMPLETA => 'Tiempo Completo',
            Personal::JORNADA_PARCIAL  => 'Medio Tiempo',
            Personal::JORNADA_ROTATIVA => 'Rotativa',
            default                    => 'Todas las jornadas',
        };

        $pdf = Pdf::loadView('admin.maestros.stephania.horario_laboral.pdf.horario_laboral', [
            'modo'        => 'consolidado',
            'listado'     => $listado,
            'bloques'     => $bloques,
            'dias'        => $dias,
            'matriz'      => [],
            'filtro_tipo' => "{$filtroTexto} · {$jornadaFiltroTexto}",
            'encabezado'  => [
                'institucion' => Institucion::first(),
                'anio'        => $anio,
                'titulo'      => 'Horario Laboral',
                'subtitulo'   => "{$filtroTexto} ({$jornadaFiltroTexto})",
            ],
        ])->setPaper('letter', 'landscape');

        return $pdf->download('horario-laboral-consolidado.pdf');
    }
}
