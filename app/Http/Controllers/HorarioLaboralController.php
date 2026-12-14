<?php

namespace App\Http\Controllers;

use App\Enums\Dia;
use App\Models\AnioEscolar;
use App\Models\HorarioLaboral;
use App\Models\Personal;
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

        return view('admin.maestros.stephania.horario_laboral.index', [
            'personales'    => $personales,
            'anio'          => $anio,
            'tipo'          => $tipo,
            'buscar'        => $buscar,
            'soloAsignados' => $soloAsignados,
        ]);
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
            'dia'             => 'required|integer|min:1|max:5',
            'bloque'          => 'required|integer|min:1',
            'turno'           => 'nullable|string|in:mañana,tarde,noche',
            'responsabilidad' => 'nullable|string|max:150',
        ]);

        try {
            $registro = $service->asignar([
                'anio_escolar_id' => $anioId,
                'personal_id'     => $personal->id,
                'dia'             => (int) $validated['dia'],
                'bloque'          => (int) $validated['bloque'],
                'turno'           => $validated['turno'] ?? null,
                'responsabilidad' => $validated['responsabilidad'] ?? null,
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
