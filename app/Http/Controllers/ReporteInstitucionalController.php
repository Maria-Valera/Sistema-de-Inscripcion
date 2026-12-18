<?php

namespace App\Http\Controllers;

use App\Services\Notas\ConfiguracionReporteService;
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
    /** Listado de representados para que el Representante descargue su Constancia de Estudios. */
    public function misConstancias(): View
    {
        $user = auth()->user();
        abort_if($user->esSoloDocente(), 403, 'Los docentes no tienen acceso a las constancias de estudios.');
        abort_unless(
            $user->hasAnyRole(['Admin', 'Subdirectora', 'Representante']),
            403,
            'No tienes permiso para acceder a las constancias de estudios.'
        );

        $anio = AnioEscolarSeleccionado::modelo();
        $inscripciones = collect();

        if ($anio && $user->persona_id) {
            $personaId = (int) $user->persona_id;
            $inscripciones = Inscripcion::with(['alumno.persona', 'grado', 'seccion'])
                ->where('anio_escolar_id', $anio->id)
                ->whereIn('status', ['Activo', '1', 1])
                ->where(function ($q) use ($personaId) {
                    $q->whereHas('padre', fn ($p) => $p->where('persona_id', $personaId))
                        ->orWhereHas('madre', fn ($m) => $m->where('persona_id', $personaId))
                        ->orWhereHas('representanteLegal.representante', fn ($r) => $r->where('persona_id', $personaId));
                })
                ->get();
        }

        return view('admin.notas.reportes.mis_constancias', compact('anio', 'inscripciones'));
    }

    public function constanciaEstudio(Inscripcion $inscripcion, ReporteInstitucionalService $service,ConfiguracionReporteService $cfgService): Response
    {
        $user = auth()->user();
        abort_if($user->esSoloDocente(), 403, 'Los docentes no tienen acceso a la constancia de estudios.');

        $esAdminOSub = $user->hasAnyRole(['Admin', 'Subdirectora']) || $user->can('reportes_notas.ver');
        if (! $esAdminOSub) {
            abort_unless($user->hasRole('Representante'), 403, 'No tienes permiso para emitir constancias de estudios.');

            $inscripcion->loadMissing(['padre', 'madre', 'representanteLegal.representante']);
            $personaIds = array_map('intval', array_filter([
                $inscripcion->padre?->persona_id,
                $inscripcion->madre?->persona_id,
                $inscripcion->representanteLegal?->representante?->persona_id,
            ]));

            abort_unless(
                $user->persona_id !== null && in_array((int) $user->persona_id, $personaIds, true),
                403,
                'Solo puedes descargar la constancia de estudios de tus propios representados.'
            );
        }

        $datos = $service->datosConstanciaEstudio($inscripcion);
        $cedula = preg_replace('/\W+/', '', (string) ($inscripcion->alumno?->persona?->numero_documento ?? $inscripcion->id));

              $datos = $cfgService->enriquecerDatos('constancia_estudio', $service->datosConstanciaEstudio($inscripcion));
      $datos['cfgService'] = $cfgService;
      $cedula = preg_replace('/\W+/', '', (string) ($inscripcion->alumno?->persona?->numero_documento ?? $inscripcion->id));

      return $cfgService->aplicarPapel(
          Pdf::loadView('admin.notas.reportes.pdf.constancia_estudio', $datos),
          $datos['cfgReporte']
      )->stream("constancia_estudios_{$cedula}.pdf");
    }

    public function demografica(Request $request, ReporteInstitucionalService $service): View
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Los docentes no tienen acceso a la estadística demográfica.');

        $anio = AnioEscolarSeleccionado::modelo();
        $gradoId = $request->query('grado_id') ? (int) $request->query('grado_id') : null;

        $grados = Grado::where('status', true)->orderBy('numero_grado')->get();
        $datos = $anio ? $service->datosEstadisticaDemografica($anio, $gradoId) : null;

        return view('admin.notas.reportes.demografica', compact('anio', 'grados', 'gradoId', 'datos'));
    }

    public function demograficaPdf(Request $request, ReporteInstitucionalService $service,ConfiguracionReporteService $cfgService): Response
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Los docentes no tienen acceso a la estadística demográfica.');

        $anio = AnioEscolarSeleccionado::modelo();
        abort_if(! $anio, 404, 'No hay un año escolar seleccionado.');

        $gradoId = $request->query('grado_id') ? (int) $request->query('grado_id') : null;
        $datos = $service->datosEstadisticaDemografica($anio, $gradoId);

      $datos = $cfgService->enriquecerDatos('demografica', $service->datosEstadisticaDemografica($anio, $gradoId));

      return $cfgService->aplicarPapel(
          Pdf::loadView('admin.notas.reportes.pdf.demografica', $datos),
          $datos['cfgReporte']
      )->stream('estadistica_demografica_edad_sexo_nacionalidad.pdf');
    }
}
