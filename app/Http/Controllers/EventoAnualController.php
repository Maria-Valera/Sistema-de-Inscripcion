<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaDia;
use App\Enums\ColorEvento;
use App\Models\CalendarioAcademico;
use App\Models\ConfiguracionEvaluacion;
use App\Models\EventoAnual;
use App\Services\Calendario\EventoAnualService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Módulo independiente de Eventos Anuales y Feriados Nacionales configurables
// (impactan automáticamente a todos los calendarios pasados, activos y futuros).
class EventoAnualController extends Controller
{
    public function index(EventoAnualService $service): View
    {
        $service->asegurarPredeterminados();

        $eventos = EventoAnual::query()
            ->orderBy('es_movil')
            ->orderBy('mes')
            ->orderBy('dia')
            ->orderBy('nombre')
            ->get();

        $totalCalendarios = CalendarioAcademico::count();
        $meses = ConfiguracionEvaluacion::MESES;
        $coloresSeleccionables = ColorEvento::seleccionables();
        $clavesMoviles = EventoAnual::CLAVES_MOVILES;

        return view('calendario_academico.eventos_anuales.index', compact(
            'eventos',
            'totalCalendarios',
            'meses',
            'coloresSeleccionables',
            'clavesMoviles'
        ));
    }

    public function store(Request $request, EventoAnualService $service): RedirectResponse
    {
        $datos = $this->validar($request, null);
        $evento = EventoAnual::create($datos);
        $res = $service->sincronizarEventoEnTodosLosCalendarios($evento);

        return redirect()
            ->route('admin.calendario_academico.eventos_anuales.index')
            ->with(
                'success',
                "Evento anual \"{$evento->nombre}\" creado y sincronizado en {$res['calendarios']} calendario(s) ({$res['dias_actualizados']} fecha(s) registradas)."
            );
    }

    public function update(Request $request, EventoAnual $eventoAnual, EventoAnualService $service): RedirectResponse
    {
        $datos = $this->validar($request, $eventoAnual);
        $eventoAnual->update($datos);
        $res = $service->sincronizarEventoEnTodosLosCalendarios($eventoAnual->fresh());

        $extra = $eventoAnual->activo
            ? "sincronizado en {$res['calendarios']} calendario(s) ({$res['dias_actualizados']} fecha(s))."
            : 'desactivado y removido de los calendarios.';

        return redirect()
            ->route('admin.calendario_academico.eventos_anuales.index')
            ->with('success', "Evento anual \"{$eventoAnual->nombre}\" actualizado y {$extra}");
    }

    public function destroy(EventoAnual $eventoAnual, EventoAnualService $service): RedirectResponse
    {
        $nombre = $eventoAnual->nombre;
        $service->eliminarEventoGlobal($eventoAnual);

        return redirect()
            ->route('admin.calendario_academico.eventos_anuales.index')
            ->with('success', "Evento anual \"{$nombre}\" eliminado de todos los calendarios académicos.");
    }

    public function restaurar(EventoAnualService $service): RedirectResponse
    {
        $creados = $service->restaurarPredeterminados(true);

        return redirect()
            ->route('admin.calendario_academico.eventos_anuales.index')
            ->with(
                'success',
                $creados > 0
                    ? "Se restauraron {$creados} feriado(s) nacional(es) oficial(es) y se sincronizaron en todos los calendarios."
                    : 'Todos los feriados nacionales oficiales ya estaban presentes en el catálogo.'
            );
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?EventoAnual $actual): array
    {
        $esMovil = $request->boolean('es_movil');

        $rules = [
            'nombre' => ['required', 'string', 'max:160'],
            'es_movil' => ['nullable', 'boolean'],
            'categoria' => ['required', Rule::enum(CategoriaDia::class)],
            'es_efemeride' => ['nullable', 'boolean'],
            'aplica_personal' => ['nullable', 'boolean'],
            'aplica_estudiantes' => ['nullable', 'boolean'],
            'color' => ['nullable', Rule::enum(ColorEvento::class)],
            'programacion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ];

        if ($esMovil) {
            $rules['clave_movil'] = [
                'required',
                Rule::in(array_keys(EventoAnual::CLAVES_MOVILES)),
                Rule::unique('eventos_anuales', 'clave_movil')->ignore($actual?->id),
            ];
        } else {
            $rules['mes'] = ['required', 'integer', 'min:1', 'max:12'];
            $rules['dia'] = ['required', 'integer', 'min:1', 'max:31'];
        }

        $val = $request->validate($rules, [
            'nombre.required' => 'Debes indicar el nombre del evento anual.',
            'mes.required' => 'Selecciona el mes del evento.',
            'dia.required' => 'Indica el día del mes (1 al 31).',
            'clave_movil.required' => 'Selecciona el tipo de fecha móvil (Carnaval / Semana Santa).',
            'clave_movil.unique' => 'Ya existe un evento anual registrado para esa fecha móvil.',
        ]);

        $esNoLab = $val['categoria'] === CategoriaDia::NoLaborable->value;
        $aplicaPers = $request->boolean('aplica_personal', true);
        $aplicaEst = $request->boolean('aplica_estudiantes', true);
        if ($esNoLab && ! $aplicaPers && ! $aplicaEst) {
            $aplicaPers = true;
            $aplicaEst = true;
        }
        $esEfem = $request->boolean('es_efemeride', false);
        $colorElegido = ! empty($val['color']) ? ColorEvento::tryFrom($val['color']) : null;
        $colorFinal = \App\Models\CalendarioDia::determinarColor($esNoLab, $aplicaPers, $aplicaEst, $esEfem, $colorElegido);

        return [
            'nombre' => trim($val['nombre']),
            'es_movil' => $esMovil,
            'clave_movil' => $esMovil ? $val['clave_movil'] : null,
            'mes' => $esMovil ? null : (int) $val['mes'],
            'dia' => $esMovil ? null : (int) $val['dia'],
            'categoria' => $val['categoria'],
            'es_efemeride' => $esEfem,
            'aplica_personal' => $aplicaPers,
            'aplica_estudiantes' => $aplicaEst,
            'color' => $colorFinal->value,
            'programacion' => ! empty($val['programacion']) ? trim((string) $val['programacion']) : null,
            'activo' => $actual ? $request->boolean('activo') : true,
        ];
    }
}
