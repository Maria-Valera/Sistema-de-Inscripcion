<?php

namespace App\Http\Controllers;

use App\Models\Grado;
use App\Models\Inscripcion;
use App\Services\Notas\ReporteInstitucionalService;
use App\Support\AnioEscolarSeleccionado;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

// Constancia de Estudios (PDF) y Estadística Demográfica por Edad, Sexo y Nacionalidad.
class ReporteInstitucionalController extends Controller
{
    public function constanciaEstudio(Inscripcion $inscripcion, ReporteInstitucionalService $service): Response
    {
        $datos = $service->datosConstanciaEstudio($inscripcion);
        $cedula = preg_replace('/\W+/', '', (string) ($inscripcion->alumno?->persona?->numero_documento ?? $inscripcion->id));

        return Pdf::loadView('admin.notas.reportes.pdf.constancia_estudio', $datos)
            ->setPaper('letter', 'portrait')
            ->stream("constancia_estudios_{$cedula}.pdf");
    }

    public function demografica(Request $request, ReporteInstitucionalService $service): View
    {
        $anio = AnioEscolarSeleccionado::modelo();
        $gradoId = $request->query('grado_id') ? (int) $request->query('grado_id') : null;

        $grados = Grado::where('status', true)->orderBy('numero_grado')->get();
        $datos = $anio ? $service->datosEstadisticaDemografica($anio, $gradoId) : null;

        return view('admin.notas.reportes.demografica', compact('anio', 'grados', 'gradoId', 'datos'));
    }

    public function demograficaPdf(Request $request, ReporteInstitucionalService $service): Response
    {
        $anio = AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $gradoId = $request->query('grado_id') ? (int) $request->query('grado_id') : null;
        $datos = $service->datosEstadisticaDemografica($anio, $gradoId);

        return Pdf::loadView('admin.notas.reportes.pdf.demografica', $datos)
            ->setPaper('legal', 'landscape')
            ->stream('estadistica_demografica_edad_sexo_nacionalidad.pdf');
    }
}
