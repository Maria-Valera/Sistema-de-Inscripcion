<?php

namespace App\Http\Controllers;

use App\Models\AnioEscolar;
use App\Models\Auditoria;
use App\Models\Institucion;
use App\Support\AnioEscolarSeleccionado;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AuditoriaReporteController extends Controller
{
    public function exportarPdf(Request $request)
    {
        $query = $this->aplicarFiltros($request);
        $totalRegistros = (clone $query)->count();
        $auditorias = $query->limit(500)->get();
        $truncado = $totalRegistros > 500;

        $anioId = AnioEscolarSeleccionado::id()
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');
        $anio = $anioId ? AnioEscolar::find($anioId) : null;

        $filtrosActivos = $this->resumenFiltros($request);

        $pdf = Pdf::loadView('admin.auditoria.pdf.bitacora', [
            'auditorias'     => $auditorias,
            'truncado'       => $truncado,
            'totalRegistros' => $totalRegistros,
            'institucion'    => Institucion::first(),
            'anio'           => $anio,
            'subtitulo'      => $filtrosActivos !== '' ? $filtrosActivos : 'Todos los registros',
        ])->setPaper('letter', 'landscape');

        return $pdf->download('bitacora-' . now()->format('Y-m-d') . '.pdf');
    }

    public function exportarCsv(Request $request)
    {
        $auditorias = $this->aplicarFiltros($request)->get();
        $filename = 'bitacora-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($auditorias) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Fecha',
                'Hora',
                'Usuario (email)',
                'Acción',
                'Modelo',
                'ID',
                'Valores anteriores',
                'Valores nuevos',
                'Descripción',
                'IP',
            ]);

            foreach ($auditorias as $auditoria) {
                $email = $auditoria->usuario?->email ?? $auditoria->usuario_email ?? 'Sistema';
                $modelo = $auditoria->auditable_type ? class_basename($auditoria->auditable_type) : '';
                $anteriores = $auditoria->valores_anteriores !== null
                    ? json_encode($auditoria->valores_anteriores, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : '';
                $nuevos = $auditoria->valores_nuevos !== null
                    ? json_encode($auditoria->valores_nuevos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : '';

                fputcsv($handle, [
                    $auditoria->created_at?->format('Y-m-d') ?? '',
                    $auditoria->created_at?->format('H:i:s') ?? '',
                    $email,
                    $auditoria->accion ?? '',
                    $modelo,
                    $auditoria->auditable_id ?? '',
                    $anteriores,
                    $nuevos,
                    $auditoria->descripcion ?? '',
                    $auditoria->ip ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function aplicarFiltros(Request $request): Builder
    {
        $query = Auditoria::with('usuario')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        $searchUsuario = trim((string) $request->query('searchUsuario', ''));
        if ($searchUsuario !== '') {
            $query->where(function ($q) use ($searchUsuario) {
                $q->where('usuario_email', 'like', "%{$searchUsuario}%")
                    ->orWhereHas('usuario', function ($u) use ($searchUsuario) {
                        $u->where('name', 'like', "%{$searchUsuario}%")
                            ->orWhere('email', 'like', "%{$searchUsuario}%");
                    });
            });
        }

        $filtroAccion = trim((string) $request->query('filtroAccion', ''));
        if ($filtroAccion !== '') {
            $query->where('accion', $filtroAccion);
        }

        $filtroModelo = trim((string) $request->query('filtroModelo', ''));
        if ($filtroModelo !== '') {
            $query->where('auditable_type', 'like', "%{$filtroModelo}%");
        }

        $fechaDesde = trim((string) $request->query('fechaDesde', ''));
        if ($fechaDesde !== '') {
            $query->whereDate('created_at', '>=', $fechaDesde);
        }

        $fechaHasta = trim((string) $request->query('fechaHasta', ''));
        if ($fechaHasta !== '') {
            $query->whereDate('created_at', '<=', $fechaHasta);
        }

        return $query;
    }

    private function resumenFiltros(Request $request): string
    {
        $partes = [];
        if ($request->filled('searchUsuario')) {
            $partes[] = 'Usuario: ' . $request->query('searchUsuario');
        }
        if ($request->filled('filtroAccion')) {
            $partes[] = 'Acción: ' . $request->query('filtroAccion');
        }
        if ($request->filled('filtroModelo')) {
            $partes[] = 'Modelo: ' . class_basename((string) $request->query('filtroModelo'));
        }
        if ($request->filled('fechaDesde')) {
            $partes[] = 'Desde: ' . $request->query('fechaDesde');
        }
        if ($request->filled('fechaHasta')) {
            $partes[] = 'Hasta: ' . $request->query('fechaHasta');
        }

        return implode(' | ', $partes);
    }
}
