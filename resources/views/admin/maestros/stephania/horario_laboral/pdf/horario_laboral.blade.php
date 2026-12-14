<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $encabezado['titulo'] ?? 'Horario Laboral' }}</title>
    <style>
        .ficha-personal {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background-color: #F8FAFC;
        }
        .ficha-personal td {
            border: 1px solid #CBD5E1;
            padding: 5px 8px;
            font-size: 8.2pt;
            color: #1E293B;
        }
        .ficha-label {
            font-weight: bold;
            color: #475569;
        }
        .celda-ocupada {
            background-color: #EFF6FF;
            color: #1E3A8A;
            font-weight: bold;
            font-size: 8pt;
        }
        .celda-turno {
            display: block;
            font-weight: normal;
            font-size: 7.3pt;
            color: #475569;
            margin-top: 2px;
        }
        .celda-libre {
            color: #94A3B8;
            font-size: 8pt;
        }
        .consolidado-table th {
            font-size: 7.5pt;
            padding: 4px 3px;
        }
        .consolidado-table td {
            font-size: 7.5pt;
            padding: 4px 4px;
            text-align: left;
        }
        .consolidado-table td.dia-col {
            text-align: center;
            vertical-align: top;
        }
        .badge-bloque {
            display: inline-block;
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #1E3A8A;
            border-radius: 3px;
            padding: 1px 4px;
            margin: 1px;
            font-size: 7pt;
            font-weight: bold;
        }
    </style>
</head>
<body>
    @include('admin.horario.pdf._header', [
        'institucion' => $encabezado['institucion'] ?? null,
        'anio'        => $encabezado['anio'] ?? null,
        'titulo'      => $encabezado['titulo'] ?? 'Horario Laboral',
        'subtitulo'   => $encabezado['subtitulo'] ?? null,
    ])

    @if(($modo ?? 'individual') === 'individual')
        <table class="ficha-personal">
            <tr>
                <td><span class="ficha-label">Nombre:</span> {{ $encabezado['nombre'] ?? 'N/D' }}</td>
                <td><span class="ficha-label">Cédula:</span> {{ $encabezado['cedula'] ?? 'N/D' }}</td>
                <td><span class="ficha-label">Tipo:</span> {{ $encabezado['tipo'] ?? 'N/D' }}</td>
                <td><span class="ficha-label">Cargo:</span> {{ $encabezado['cargo'] ?? 'Sin cargo' }}</td>
                <td><span class="ficha-label">Jornada:</span> {{ $encabezado['jornada'] ?? 'Completa' }}</td>
            </tr>
            <tr>
                <td colspan="5">
                    <span class="ficha-label">Días laborables:</span> {{ $encabezado['dias_laborables'] ?? 'Lunes a Viernes' }}
                </td>
            </tr>
        </table>

        <table class="pdf-grid">
            <thead>
                <tr>
                    <th style="width: 14%;">Horario</th>
                    @foreach($dias as $dia)
                        <th>{{ $dia->label() }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($bloques as $numBloque => $infoBloque)
                    <tr>
                        <td class="bloque-col">
                            {{ $infoBloque['inicio'] }} – {{ $infoBloque['fin'] }}
                            <span class="bloque-hora" style="font-size: 6.8pt; color: #64748B;">Bloque {{ $numBloque }}</span>
                        </td>
                        @foreach($dias as $dia)
                            @php
                                $asig = $matriz[$dia->value][$numBloque] ?? null;
                            @endphp
                            <td class="{{ $asig ? 'celda-ocupada' : '' }}">
                                @if($asig)
                                    Asignado
                                    @if(!empty($asig->turno))
                                        <span class="celda-turno">Turno: {{ ucfirst($asig->turno) }}</span>
                                    @endif
                                @else
                                    <span class="celda-libre">&mdash;</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($dias) + 1 }}" style="padding: 14px; color: #64748B;">
                            No hay bloques horarios configurados para el año escolar activo.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        @forelse($listado as $item)
            <div @if(!$loop->last) style="page-break-after: always;" @endif>
                @if(!$loop->first)
                    @include('admin.horario.pdf._header', [
                        'institucion' => $encabezado['institucion'] ?? null,
                        'anio'        => $encabezado['anio'] ?? null,
                        'titulo'      => $encabezado['titulo'] ?? 'Horario Laboral',
                        'subtitulo'   => $encabezado['subtitulo'] ?? null,
                    ])
                @endif

                <table class="ficha-personal">
                    <tr>
                        <td><span class="ficha-label">Tipo:</span> {{ $item['tipo'] ?? 'N/D' }}</td>
                        <td><span class="ficha-label">Jornada:</span> {{ $item['jornada'] ?? 'Tiempo Completo' }}</td>
                        <td><span class="ficha-label">Días laborables:</span> {{ $item['dias_laborables'] ?? 'Lunes a Viernes' }}</td>
                    </tr>
                </table>

                <table class="pdf-grid">
                    <thead>
                        <tr>
                            <th style="width: 14%;">Horario</th>
                            @foreach($dias as $dia)
                                <th>{{ $dia->label() }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php $matrizPersona = $item['matriz'] ?? []; @endphp
                        @forelse($bloques as $numBloque => $infoBloque)
                            <tr>
                                <td class="bloque-col">
                                    {{ $infoBloque['inicio'] }} – {{ $infoBloque['fin'] }}
                                    <span class="bloque-hora" style="font-size: 6.8pt; color: #64748B;">Bloque {{ $numBloque }}</span>
                                </td>
                                @foreach($dias as $dia)
                                    @php $asig = $matrizPersona[$dia->value][$numBloque] ?? null; @endphp
                                    <td class="{{ $asig ? 'celda-ocupada' : '' }}">
                                        @if($asig)
                                            Asignado
                                            @if(!empty($asig->turno))
                                                <span class="celda-turno">Turno: {{ ucfirst($asig->turno) }}</span>
                                            @endif
                                        @else
                                            <span class="celda-libre">&mdash;</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($dias) + 1 }}" style="padding: 14px; color: #64748B;">
                                    No hay bloques horarios configurados para el año escolar activo.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @empty
            <div style="text-align: center; padding: 24px; color: #64748B; border: 1px solid #CBD5E1; border-radius: 6px;">
                No hay personal activo que coincida con los filtros seleccionados.
            </div>
        @endforelse
    @endif

    <div class="pdf-footer">
        Documento generado automáticamente por el Sistema de Inscripción.
    </div>
</body>
</html>
