<?php

namespace App\Http\Controllers;

use App\Enums\Dia;
use App\Models\AnioEscolar;
use App\Models\Genero;
use App\Models\HorarioLaboral;
use App\Models\Persona;
use App\Models\Personal;
use App\Models\TipoDocumento;
use App\Services\ConfiguracionHorarioService;
use App\Services\HorarioLaboralService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HorarioLaboralController extends Controller
{
    public function index(Request $request)
    {
        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        $tipo = $request->query('tipo', '');
        $buscar = trim((string) $request->query('buscar', ''));
        $soloAsignados = $request->boolean('solo_asignados');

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
            ->when($soloAsignados && $anioId, function ($q) use ($anioId) {
                $q->whereHas('horarioLaboral', fn ($sub) => $sub->where('anio_escolar_id', $anioId));
            })
            ->orderBy('tipo')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $tiposDocumento = TipoDocumento::where('status', 1)->orderBy('id')->get();

        return view('admin.maestros.stephania.horario_laboral.index', [
            'personales'     => $personales,
            'anio'           => $anio,
            'tipo'           => $tipo,
            'buscar'         => $buscar,
            'soloAsignados'  => $soloAsignados,
            'tiposDocumento' => $tiposDocumento,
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
        $validated = $request->validate([
            'tipo_documento_id' => 'required|integer|exists:tipo_documentos,id',
            'numero_documento'  => 'required|string|max:20',
            'tipo'              => 'required|string|in:administrativo,obrero',
            'tipo_jornada'      => 'nullable|string|in:completa,parcial,rotativa',
            'bloques_por_dia'   => 'required_if:tipo_jornada,parcial|nullable|integer|min:1|max:20',
            'cargo'             => 'nullable|string|max:100',
            'primer_nombre'     => 'nullable|string|max:50',
            'primer_apellido'   => 'nullable|string|max:50',
            'telefono'          => 'nullable|string|max:20',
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
                'fecha_nacimiento'  => '1990-01-01',
                'genero_id'         => $genero->id,
                'status'            => 1,
            ]);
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
            'cargo'           => $validated['cargo'] ?? null,
            'status'          => true,
        ]);

        return redirect()
            ->route('admin.horario-laboral.index')
            ->with('success', 'Personal registrado correctamente.');
    }

    public function asignarCompleto(Request $request, HorarioLaboralService $service)
    {
        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');

        $validated = $request->validate([
            'personal_id'  => 'nullable|integer|exists:personal,id',
            'tipo'         => 'nullable|string|in:administrativo,obrero',
            'tipo_jornada' => 'nullable|string|in:completa,parcial,rotativa',
            'turno'        => 'nullable|string|in:mañana,tarde,noche',
        ]);

        $resumen = $service->asignarCompleto([
            'anio_escolar_id' => $anioId,
            'personal_id'     => $validated['personal_id'] ?? null,
            'tipo'            => $validated['tipo'] ?? null,
            'tipo_jornada'    => $validated['tipo_jornada'] ?? null,
            'turno'           => $validated['turno'] ?? null,
        ]);

        $textoResumen = "Horario completo aplicado a {$resumen['personas_procesadas']} persona(s): {$resumen['bloques_creados']} bloque(s) creado(s), {$resumen['bloques_omitidos']} omitido(s)";
        if ($resumen['personas_omitidas_rotativa'] > 0) {
            $textoResumen .= ", {$resumen['personas_omitidas_rotativa']} omitida(s) por jornada rotativa";
        }
        $textoResumen .= '.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'resumen' => $resumen,
                'mensaje' => $textoResumen,
            ]);
        }

        return redirect()->back()->with('success', $textoResumen);
    }

    public function show($personal_id, ConfiguracionHorarioService $configService)
    {
        $personal = Personal::with(['persona.tipoDocumento'])->findOrFail($personal_id);

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        $asignaciones = $anioId
            ? HorarioLaboral::where('personal_id', $personal->id)
                ->where('anio_escolar_id', $anioId)
                ->orderBy('dia')
                ->orderBy('bloque')
                ->get()
            : collect();

        $asignacionesMap = [];
        foreach ($asignaciones as $asig) {
            $asignacionesMap[$asig->dia . '_' . $asig->bloque] = $asig;
        }

        $config = $configService->actual();
        $bloques = $config ? $configService->bloques($config) : collect();

        $dias = collect(Dia::cases())
            ->filter(fn ($d) => $d->value >= 1 && $d->value <= 5)
            ->values();

        return view('admin.maestros.stephania.horario_laboral.show', [
            'personal'        => $personal,
            'anio'            => $anio,
            'bloques'         => $bloques,
            'dias'            => $dias,
            'asignacionesMap' => $asignacionesMap,
            'totalAsignados'  => $asignaciones->count(),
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

        $service->liberar((int) $id);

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
}
