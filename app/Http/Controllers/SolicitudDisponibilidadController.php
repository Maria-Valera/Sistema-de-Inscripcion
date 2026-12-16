<?php

namespace App\Http\Controllers;

use App\Models\Docente;
use App\Models\DocenteIndisponibilidad;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Http\Request;

class SolicitudDisponibilidadController extends Controller
{
    public function index(Request $request)
    {
        $anioId = AnioEscolarSeleccionado::id();
        $estado = $request->input('estado', 'pendiente');

        $filtroSolicitudes = function ($q) use ($anioId, $estado) {
            $q->when($anioId, fn ($sub) => $sub->where('anio_escolar_id', $anioId))
                ->when($estado && $estado !== 'todos', fn ($sub) => $sub->where('estado', $estado))
                ->orderByRaw("CASE WHEN estado = 'pendiente' THEN 0 WHEN estado = 'aprobada' THEN 1 ELSE 2 END")
                ->orderBy('dia')
                ->orderBy('bloque');
        };

        $docentes = Docente::whereHas('noDisponibilidades', $filtroSolicitudes)
            ->with([
                'persona.tipoDocumento',
                'noDisponibilidades' => $filtroSolicitudes,
            ])
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $conteoPendientes = DocenteIndisponibilidad::pendientes()
            ->when($anioId, fn ($q) => $q->where('anio_escolar_id', $anioId))
            ->count();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('admin.maestros.stephania.solicitudes_disponibilidad._tabla', [
                    'docentes' => $docentes,
                ])->render(),
                'total' => $docentes->total(),
                'conteoPendientes' => $conteoPendientes,
                'estado' => $estado,
            ]);
        }

        return view('admin.maestros.stephania.solicitudes_disponibilidad.index', [
            'docentes' => $docentes,
            'estado' => $estado,
            'conteoPendientes' => $conteoPendientes,
        ]);
    }

    public function aprobar(Request $request, $id)
    {
        $solicitud = DocenteIndisponibilidad::findOrFail($id);
        $solicitud->update(['estado' => 'aprobada']);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Solicitud de disponibilidad aprobada correctamente.',
            ]);
        }

        return back()->with('success', 'Solicitud de disponibilidad aprobada correctamente.');
    }

    public function rechazar(Request $request, $id)
    {
        $solicitud = DocenteIndisponibilidad::findOrFail($id);
        $solicitud->update(['estado' => 'rechazada']);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Solicitud de disponibilidad rechazada.',
            ]);
        }

        return back()->with('success', 'Solicitud de disponibilidad rechazada.');
    }
}
