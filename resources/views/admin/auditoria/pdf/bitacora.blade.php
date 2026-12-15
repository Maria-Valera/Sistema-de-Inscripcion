<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bitácora de Auditoría</title>
    <style>
        .pdf-notice {
            background-color: #FEF3C7;
            border: 1px solid #FDE68A;
            color: #92400E;
            padding: 5px 8px;
            border-radius: 4px;
            font-size: 8pt;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .bitacora-table th {
            font-size: 7.8pt;
            padding: 4px 5px;
        }
        .bitacora-table td {
            font-size: 7.4pt;
            padding: 4px 5px;
            text-align: left;
            vertical-align: top;
        }
        .bitacora-table td.text-center {
            text-align: center;
        }
    </style>
</head>
<body>
    @include('admin.horario.pdf._header', [
        'institucion' => $institucion ?? null,
        'anio'        => $anio ?? null,
        'titulo'      => 'Bitácora de Auditoría',
        'subtitulo'   => $subtitulo ?? null,
    ])

    @if(!empty($truncado))
        <div class="pdf-notice">
            Mostrando primeros 500 — refine los filtros (total encontrados: {{ $totalRegistros }}).
        </div>
    @endif

    <table class="pdf-grid bitacora-table">
        <thead>
            <tr>
                <th style="width: 12%;">Fecha / Hora</th>
                <th style="width: 18%;">Usuario</th>
                <th style="width: 12%;">Acción</th>
                <th style="width: 12%;">Modelo</th>
                <th style="width: 6%;">ID</th>
                <th style="width: 30%;">Descripción</th>
                <th style="width: 10%;">IP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($auditorias as $auditoria)
                <tr>
                    <td class="text-center">
                        {{ $auditoria->created_at?->format('d/m/Y') }}<br>
                        <span style="color: #64748B;">{{ $auditoria->created_at?->format('H:i:s') }}</span>
                    </td>
                    <td>{{ $auditoria->usuario?->email ?? $auditoria->usuario_email ?? 'Sistema' }}</td>
                    <td class="text-center"><strong>{{ $auditoria->accion }}</strong></td>
                    <td class="text-center">{{ $auditoria->auditable_type ? class_basename($auditoria->auditable_type) : '—' }}</td>
                    <td class="text-center">{{ $auditoria->auditable_id ?? '—' }}</td>
                    <td>{{ $auditoria->descripcion ?? '—' }}</td>
                    <td class="text-center">{{ $auditoria->ip ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 16px; color: #64748B;">
                        No se encontraron registros de auditoría para los filtros seleccionados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="pdf-footer">
        Total mostrado: {{ $auditorias->count() }} registro(s).
    </div>
</body>
</html>
