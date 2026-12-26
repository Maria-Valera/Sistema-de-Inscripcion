<?php

namespace App\Http\Middleware;

use App\Models\ProcesoCierreLapso;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mientras existe un cierre de lapso en ejecución en el servidor,
 * bloquea cualquier escritura en los módulos de notas/carga para todos los usuarios
 * (el sistema queda en modo solo consulta hasta que finalice el proceso).
 */
class BloquearDuranteCierreLapso
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $activo = ProcesoCierreLapso::activoActual();
        if (! $activo) {
            return $next($request);
        }

        $lapsoTxt = $activo->lapso?->nombre ?? 'el lapso actual';
        $pct = number_format((float) $activo->porcentaje, 0);
        $mensaje = "Modo solo consulta activo: el servidor está ejecutando el cierre de {$lapsoTxt} ({$pct}% completado). No se permiten cambios ni carga de notas hasta que finalice.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje], 423);
        }

        return redirect()->back()->with('error', $mensaje);
    }
}
