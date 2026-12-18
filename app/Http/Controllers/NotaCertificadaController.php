<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotaCertificadaGenerarRequest;
use App\Models\Inscripcion;
use App\Models\NotaCertificada;
use App\Models\Pensum;
use App\Services\Notas\NotaCertificadaService;
use App\Support\AnioEscolarSeleccionado;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NotaCertificadaController extends Controller
{
    public function index(Request $request): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $anioId = $anio?->id;
        $pensumDestinoId = $request->query('pensum_destino_id');

        $certificadas = $anioId
            ? NotaCertificada::with([
                'inscripcion.alumno.persona',
                'pensumOrigen',
                'pensumDestino',
                'grado',
                'areaFormacion',
                'conversionRegla',
                'emitidaPor',
            ])
                ->where('anio_escolar_id', $anioId)
                ->when($pensumDestinoId, fn ($q) => $q->where('pensum_destino_id', (int) $pensumDestinoId))
                ->orderBy('inscripcion_id')
                ->orderBy('area_formacion_id')
                ->get()
            : collect();

        $inscripciones = $anioId
            ? Inscripcion::with(['alumno.persona', 'grado', 'seccion', 'pensum'])
                ->where('anio_escolar_id', $anioId)
                ->whereIn('status', ['Activo', '1', 1])
                ->when(Schema::hasColumn('inscripcions', 'fecha_retiro'), fn ($q) => $q->whereNull('fecha_retiro'))
                ->orderBy('grado_id')
                ->get()
            : collect();

        $pensums = Pensum::orderBy('codigo')->get();

        return view('admin.maestros.jose.nota_certificadas.index', compact(
            'anio',
            'certificadas',
            'inscripciones',
            'pensums',
            'pensumDestinoId'
        ));
    }

    public function generar(NotaCertificadaGenerarRequest $request, NotaCertificadaService $service): RedirectResponse
    {
        $datos = $request->validated();
        $inscripcion = Inscripcion::findOrFail((int) $datos['inscripcion_id']);
        $pensumDestino = Pensum::findOrFail((int) $datos['pensum_destino_id']);
        $pensumOrigenId = ! empty($datos['pensum_origen_id']) ? (int) $datos['pensum_origen_id'] : null;

        try {
            $emitidas = $service->generarParaEstudiante($inscripcion, $pensumDestino, auth()->user(), $pensumOrigenId);

            return redirect()
                ->route('admin.nota-certificadas.index', ['pensum_destino_id' => $pensumDestino->id])
                ->with('success', "Se generaron {$emitidas->count()} nota(s) certificada(s) en el plan {$pensumDestino->codigo}.");
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('_modal', 'modalGenerarCertificada')
                ->with('error', $e->getMessage());
        }
    }
}
