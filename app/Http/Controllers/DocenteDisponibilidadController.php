<?php

namespace App\Http\Controllers;

use App\Enums\Dia;
use App\Models\CalendarioAcademico;
use App\Models\Docente;
use App\Models\DocenteIndisponibilidad;
use App\Services\ConfiguracionHorarioService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocenteDisponibilidadController extends Controller
{
    public function index(ConfiguracionHorarioService $configService)
    {
        $docente = $this->obtenerDocenteAutenticado();

        if (! $docente) {
            return redirect()->route('dashboard.docente')
                ->with('error', 'Tu usuario no tiene un perfil de docente vinculado.');
        }

        $anioId = AnioEscolarSeleccionado::id();
        $data = $this->construirGrillaData($configService, $docente, $anioId);
        $data['ventana'] = $this->obtenerVentanaDisponibilidad($anioId);

        return view('admin.maestros.stephania.disponibilidad_docente.index', $data);
    }

    public function create(ConfiguracionHorarioService $configService)
    {
        $docente = $this->obtenerDocenteAutenticado();

        if (! $docente) {
            return redirect()->route('dashboard.docente')
                ->with('error', 'Tu usuario no tiene un perfil de docente vinculado.');
        }

        $anioId = AnioEscolarSeleccionado::id();
        $ventana = $this->obtenerVentanaDisponibilidad($anioId);

        if (! $ventana['permite_solicitudes']) {
            return redirect()
                ->route('admin.mi-disponibilidad.index')
                ->with('error', $this->mensajeVentanaCerrada($ventana));
        }

        $data = $this->construirGrillaData($configService, $docente, $anioId);
        $data['ventana'] = $ventana;

        return view('admin.maestros.stephania.disponibilidad_docente.create', $data);
    }

    public function store(Request $request)
    {
        $docente = $this->obtenerDocenteAutenticado();

        if (! $docente) {
            return redirect()->route('dashboard.docente')
                ->with('error', 'Tu usuario no tiene un perfil de docente vinculado.');
        }

        $anioId = AnioEscolarSeleccionado::id();
        if (! $anioId) {
            return back()->with('error', 'No hay un año escolar activo seleccionado.');
        }

        $ventana = $this->obtenerVentanaDisponibilidad($anioId);
        if (! $ventana['permite_solicitudes']) {
            return redirect()
                ->route('admin.mi-disponibilidad.index')
                ->with('error', $this->mensajeVentanaCerrada($ventana));
        }

        $validated = $request->validate([
            'solicitudes' => ['required', 'array', 'min:1'],
            'solicitudes.*.dia' => ['required', 'integer', 'min:1', 'max:5'],
            'solicitudes.*.bloque' => ['required', 'integer', 'min:1', 'max:20'],
            'solicitudes.*.tipo' => ['required', 'in:prohibido,no_preferente'],
            'solicitudes.*.motivo' => ['required', 'string', 'max:255'],
        ], [
            'solicitudes.required' => 'Debes seleccionar al menos un bloque en la cuadrícula.',
            'solicitudes.min' => 'Debes seleccionar al menos un bloque en la cuadrícula.',
            'solicitudes.*.motivo.required' => 'Cada bloque seleccionado debe tener un motivo.',
        ]);

        $calendarioId = CalendarioAcademico::where('anio_escolar_id', $anioId)->value('id');
        $creadas = 0;

        DB::transaction(function () use ($validated, $docente, $anioId, $calendarioId, &$creadas) {
            foreach ($validated['solicitudes'] as $item) {
                $dia = (int) $item['dia'];
                $bloque = (int) $item['bloque'];

                $existente = DocenteIndisponibilidad::where('docente_id', $docente->id)
                    ->where('anio_escolar_id', $anioId)
                    ->where('dia', $dia)
                    ->where('bloque', $bloque)
                    ->first();

                if ($existente && in_array($existente->estado, ['aprobada', 'pendiente'], true)) {
                    continue;
                }

                DocenteIndisponibilidad::updateOrCreate(
                    [
                        'docente_id' => $docente->id,
                        'anio_escolar_id' => $anioId,
                        'dia' => $dia,
                        'bloque' => $bloque,
                    ],
                    [
                        'calendario_academico_id' => $calendarioId,
                        'tipo' => $item['tipo'],
                        'estado' => 'pendiente',
                        'motivo' => $item['motivo'],
                    ]
                );

                $creadas++;
            }
        });

        if ($creadas === 0) {
            return back()
                ->withInput()
                ->with('error', 'Los bloques seleccionados ya cuentan con una solicitud pendiente o aprobada.');
        }

        return redirect()
            ->route('admin.mi-disponibilidad.index')
            ->with('success', "Se enviaron {$creadas} solicitud(es) de disponibilidad. Quedan pendientes de aprobación.");
    }

    public function destroy($id)
    {
        $docente = $this->obtenerDocenteAutenticado();

        if (! $docente) {
            return redirect()->route('dashboard.docente')
                ->with('error', 'Tu usuario no tiene un perfil de docente vinculado.');
        }

        $anioId = AnioEscolarSeleccionado::id();
        $ventana = $this->obtenerVentanaDisponibilidad($anioId);

        if (! $ventana['permite_solicitudes']) {
            return redirect()
                ->route('admin.mi-disponibilidad.index')
                ->with('error', $this->mensajeVentanaCerrada($ventana));
        }

        $solicitud = DocenteIndisponibilidad::where('docente_id', $docente->id)->findOrFail($id);

        if ($solicitud->estado !== 'pendiente') {
            return back()->with('error', 'Solo puedes cancelar solicitudes que estén en estado pendiente.');
        }

        $solicitud->delete();

        return redirect()
            ->route('admin.mi-disponibilidad.index')
            ->with('success', 'Solicitud cancelada correctamente.');
    }

    private function obtenerVentanaDisponibilidad(?int $anioId): array
    {
        $calendario = $anioId
            ? CalendarioAcademico::where('anio_escolar_id', $anioId)->first()
            : null;

        if (! $calendario) {
            return [
                'estado' => 'sin_configurar',
                'fecha_apertura' => null,
                'fecha_cierre' => null,
                'fecha_apertura_formato' => null,
                'fecha_cierre_formato' => null,
                'permite_solicitudes' => false,
                'mensaje' => 'El período para solicitar disponibilidad aún no ha sido configurado.',
            ];
        }

        return $calendario->estadoVentanaDisponibilidad();
    }

    private function mensajeVentanaCerrada(array $ventana): string
    {
        if (! empty($ventana['fecha_apertura_formato']) && ! empty($ventana['fecha_cierre_formato'])) {
            return "El periodo para solicitar disponibilidad no está activo. Del {$ventana['fecha_apertura_formato']} al {$ventana['fecha_cierre_formato']}.";
        }

        return 'El periodo para solicitar disponibilidad no está activo.';
    }

    private function construirGrillaData(ConfiguracionHorarioService $configService, Docente $docente, ?int $anioId): array
    {
        $anioModelo = AnioEscolarSeleccionado::modelo();

        $config = $configService->actual();
        $numeroBloques = (int) ($config->numero_bloques ?? 8);
        $bloquesCalculados = $configService->bloques($config);

        $dias = collect(Dia::cases())->map(fn (Dia $d) => (object) [
            'valor' => $d->value,
            'nombre' => $d->label(),
        ]);

        $bloques = collect(range(1, $numeroBloques))->map(function (int $b) use ($bloquesCalculados) {
            $info = $bloquesCalculados->get($b, ['inicio' => '', 'fin' => '']);

            return (object) [
                'numero' => $b,
                'inicio' => $info['inicio'] ?? '',
                'fin' => $info['fin'] ?? '',
            ];
        });

        $solicitudes = DocenteIndisponibilidad::where('docente_id', $docente->id)
            ->when($anioId, fn ($q) => $q->where('anio_escolar_id', $anioId))
            ->orderBy('dia')
            ->orderBy('bloque')
            ->get();

        $solicitudesPorCelda = $solicitudes->keyBy(function (DocenteIndisponibilidad $item) {
            $diaNum = $item->dia instanceof Dia ? $item->dia->value : (int) $item->dia;

            return $diaNum . '_' . (int) $item->bloque;
        });

        return [
            'docente' => $docente,
            'anioModelo' => $anioModelo,
            'dias' => $dias,
            'bloques' => $bloques,
            'numeroBloques' => $numeroBloques,
            'solicitudes' => $solicitudes,
            'solicitudesPorCelda' => $solicitudesPorCelda,
        ];
    }

    private function obtenerDocenteAutenticado(): ?Docente
    {
        return auth()->user()?->persona?->docente;
    }
}
