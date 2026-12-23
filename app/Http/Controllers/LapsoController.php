<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCorte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Enums\EstadoLapso;
use App\Http\Requests\LapsoRequest;
use App\Models\CalendarioAcademico;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Lapso;
use App\Services\Notas\SincronizacionCronogramaService;
use App\Support\AnioEscolarSeleccionado;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// M4. Lapsos del año escolar seleccionado (los cortes de cada lapso están en CorteController).
class LapsoController extends Controller
{
    public function index(SincronizacionCronogramaService $sync): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $sync->sincronizar($anio, auth()->user());
        $config = $anio ? ConfiguracionEvaluacion::where('anio_escolar_id', $anio->id)->first() : null;

        $lapsos = $anio
            ? Lapso::where('anio_escolar_id', $anio->id)
                ->withCount('cortes')
                ->withSum('cortes', 'peso_lapso')
                ->withMin('cortes', 'fecha_inicio')
                ->withMax('cortes', 'fecha_fin')
                ->orderBy('numero')
                ->get()
            : collect();

        // Se puede crear otro lapso si hay configuración y todavía no se llegó al máximo de lapsos (3).
        $puedeCrear = $config && $lapsos->count() < $config->max_lapsos;

        // El primer número libre, para proponerlo en el modal de crear.
        $siguienteNumero = $config
            ? collect(range(1, $config->max_lapsos))->diff($lapsos->pluck('numero'))->first()
            : null;

        return view('admin.lapsos.index', compact('anio', 'config', 'lapsos', 'puedeCrear', 'siguienteNumero'));
    }

    public function store(LapsoRequest $request): RedirectResponse
    {
        $anio = $request->anioEscolar();
        $datos = $this->prepararDatos($request->validated(), null);
        $datos['anio_escolar_id'] = $anio->id;
        $datos['calendario_academico_id'] = CalendarioAcademico::where('anio_escolar_id', $anio->id)->value('id');

        Lapso::create($datos);

        return redirect()->route('admin.lapsos.index')->with('success', 'Lapso creado correctamente.');
    }

    public function update(LapsoRequest $request, Lapso $lapso): RedirectResponse
    {
        $lapso->update($this->prepararDatos($request->validated(), $lapso));

        return redirect()->route('admin.lapsos.index')->with('success', 'Lapso actualizado correctamente.');
    }

        /** Abre rápidamente un lapso planificado (validando año activo y cortes) y abre su primer corte. */
    public function abrir(Lapso $lapso): RedirectResponse
    {
        $lapso->loadMissing(['anioEscolar', 'cortes']);

        if (! $lapso->anioEscolar || ! in_array($lapso->anioEscolar->status, ['Activo', 'Extendido'], true)) {
            return redirect()->route('admin.lapsos.index')
                ->with('error', 'No se puede abrir un lapso en un año escolar de solo lectura.');
        }

        if ($lapso->estado !== EstadoLapso::Planificado) {
            return redirect()->route('admin.lapsos.index')
                ->with('error', "{$lapso->nombre} no está en estado Planificado (estado actual: {$lapso->estado->label()}).");
        }

        if ($lapso->cortes->isEmpty()) {
            return redirect()->route('admin.lapsos.index')
                ->with('error', "Para abrir {$lapso->nombre}, primero crea sus cortes.");
        }

        $ahora = now();
        $primerCorte = null;

        DB::transaction(function () use ($lapso, $ahora, &$primerCorte): void {
            $lapso->update(['estado' => EstadoLapso::Abierto]);

            $primerCorte = $lapso->cortes()
                ->where('estado', EstadoCorte::Planificado->value)
                ->orderBy('numero')
                ->first();

            if ($primerCorte) {
                $primerCorte->update([
                    'estado' => EstadoCorte::Abierto,
                    'abierto_por_id' => auth()->id(),
                    'abierto_at' => $ahora,
                ]);
            }
        });

        $extra = $primerCorte ? " y se aperturó automáticamente {$primerCorte->nombre}" : '';

        return redirect()->route('admin.lapsos.index')
            ->with('success', "{$lapso->nombre} aperturado correctamente{$extra}.");
    }

    /** Permite extender la fecha de fin y la fecha límite de carga de un lapso abierto. */
    public function extender(Request $request, Lapso $lapso): RedirectResponse
    {
        $lapso->loadMissing(['anioEscolar', 'cortes']);

        if (! $lapso->anioEscolar || ! in_array($lapso->anioEscolar->status, ['Activo', 'Extendido'], true)) {
            return redirect()->route('admin.lapsos.index')
                ->with('error', 'No se puede extender un lapso en un año escolar de solo lectura.');
        }

        if ($lapso->estado !== EstadoLapso::Abierto) {
            return redirect()->route('admin.lapsos.index')
                ->with('error', "Solo se pueden extender lapsos en estado Abierto ({$lapso->nombre} está {$lapso->estado->label()}).");
        }

        $anio = $lapso->anioEscolar;
        $datos = $request->validate([
            'nueva_fecha_fin' => [
                'required',
                'date',
                'after_or_equal:' . $lapso->fecha_fin->toDateString(),
                'before_or_equal:' . $anio->cierre_anio_escolar->toDateString(),
            ],
            'nueva_fecha_limite_carga' => [
                'required',
                'date',
                'after_or_equal:nueva_fecha_fin',
            ],
            'extender_ultimo_corte' => ['nullable', 'boolean'],
        ], [
            'nueva_fecha_fin.after_or_equal' => 'La nueva fecha de fin debe ser igual o posterior a la fecha de fin actual del lapso.',
            'nueva_fecha_fin.before_or_equal' => 'La extensión no puede superar la fecha de cierre del año escolar.',
            'nueva_fecha_limite_carga.after_or_equal' => 'La fecha límite de carga debe ser igual o posterior a la nueva fecha de fin.',
        ]);

        // Verificar que la extensión no se cruce con otro lapso del mismo año escolar
        $cruce = Lapso::where('anio_escolar_id', $anio->id)
            ->where('id', '!=', $lapso->id)
            ->where('fecha_inicio', '<=', $datos['nueva_fecha_fin'])
            ->where('fecha_fin', '>=', $lapso->fecha_inicio->toDateString())
            ->first();

        if ($cruce) {
            return redirect()->route('admin.lapsos.index')
                ->with('error', "La extensión se cruza con {$cruce->nombre} ({$cruce->fecha_inicio->format('d/m/Y')} al {$cruce->fecha_fin->format('d/m/Y')}).");
        }

        DB::transaction(function () use ($lapso, $datos): void {
            $nuevaLimite = Carbon::parse($datos['nueva_fecha_limite_carga'])->endOfDay();

            $lapso->update([
                'fecha_fin' => $datos['nueva_fecha_fin'],
                'fecha_limite_carga' => $nuevaLimite,
            ]);

            if (! empty($datos['extender_ultimo_corte'])) {
                $ultimoCorte = $lapso->cortes()
                    ->where('estado', '!=', EstadoCorte::Cerrado->value)
                    ->orderByDesc('numero')
                    ->first();

                if ($ultimoCorte) {
                    $ultimoCorte->update([
                        'fecha_fin' => $datos['nueva_fecha_fin'],
                        'fecha_limite_carga' => $nuevaLimite,
                    ]);
                }
            }
        });

        return redirect()->route('admin.lapsos.index')
            ->with('success', "{$lapso->nombre} extendido hasta el " . Carbon::parse($datos['nueva_fecha_fin'])->format('d/m/Y') . ' (límite de carga: ' . Carbon::parse($datos['nueva_fecha_limite_carga'])->format('d/m/Y') . ').');
    }

    public function destroy(Lapso $lapso): RedirectResponse
    {
        // Solo se borra un lapso que todavía no empezó: abierto o cerrado ya puede tener notas.
        if ($lapso->estado !== EstadoLapso::Planificado) {
            return redirect()
                ->route('admin.lapsos.index')
                ->with('error', "No se puede eliminar {$lapso->nombre}: solo se eliminan lapsos en estado Planificado.");
        }

        $totalCortes = $lapso->cortes()->count();
        $lapso->delete(); // sus cortes se borran en cascada

        return redirect()
            ->route('admin.lapsos.index')
            ->with('success', "Lapso eliminado junto con sus {$totalCortes} cortes.");
    }

    /** La fecha límite es hasta el final del día, y el cierre guarda quién y cuándo. */
    private function prepararDatos(array $datos, ?Lapso $lapso): array
    {
        $datos['fecha_limite_carga'] = Carbon::parse($datos['fecha_limite_carga'])->endOfDay();

        if ($datos['estado'] === EstadoLapso::Cerrado->value) {
            $datos['cerrado_por_id'] = $lapso?->cerrado_por_id ?? auth()->id();
            $datos['cerrado_at'] = $lapso?->cerrado_at ?? now();
        } else {
            $datos['cerrado_por_id'] = null;
            $datos['cerrado_at'] = null;
        }

        return $datos;
    }
}
