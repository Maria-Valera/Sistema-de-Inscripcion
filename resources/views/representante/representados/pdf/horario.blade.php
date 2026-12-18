<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Horario del Estudiante</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1E293B;
            margin: 16px;
        }
        .header {
            border-bottom: 2px solid #4A6FC1;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 15px;
            color: #1E293B;
        }
        .header p {
            margin: 2px 0 0 0;
            font-size: 10px;
            color: #64748B;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background-color: #4A6FC1;
            color: #FFFFFF;
            padding: 6px;
            border: 1px solid #3B5BA5;
            text-align: center;
            font-size: 10px;
        }
        td {
            border: 1px solid #CBD5E1;
            padding: 5px 6px;
            vertical-align: top;
            text-align: center;
        }
        td.hora-col {
            background-color: #F8FAFC;
            font-weight: bold;
            color: #1E293B;
            width: 14%;
        }
        .materia {
            font-weight: bold;
            color: #1E3A8A;
            display: block;
            margin-bottom: 2px;
        }
        .meta {
            font-size: 8.5px;
            color: #475569;
        }
        .empty {
            color: #94A3B8;
        }
        .footer {
            margin-top: 12px;
            text-align: center;
            font-size: 9px;
            color: #64748B;
        }
    </style>
</head>
<body>
    @php
        $persona = $alumno->persona;
        $tipoDoc = $persona?->tipoDocumento?->nombre ?? 'V';
        $cedula = $persona?->numero_documento ? "{$tipoDoc}-{$persona->numero_documento}" : 'No registrada';
        $nombre = trim(implode(' ', array_filter([
            $persona->primer_nombre ?? '',
            $persona->primer_apellido ?? '',
        ])));
    @endphp

    <div class="header">
        <h1>{{ $institucion->nombre_institucion ?? 'Institución Educativa' }} — Horario de Clases</h1>
        <p>
            <strong>Estudiante:</strong> {{ $nombre }} ({{ $cedula }}) &bull;
            <strong>Grado:</strong> {{ $inscripcion?->grado ? $inscripcion->grado->numero_grado . '° Año' : 'N/A' }} &bull;
            <strong>Sección:</strong> {{ $inscripcion?->seccion ? $inscripcion->seccion->nombre : 'N/A' }} &bull;
            <strong>Año Escolar:</strong> {{ $anioActivo ? ($anioActivo->inicio_anio_escolar->format('Y') . ' - ' . $anioActivo->cierre_anio_escolar->format('Y')) : 'N/A' }}
        </p>
    </div>

    @if(empty($bloques))
        <p style="text-align: center; color: #64748B; padding: 20px;">No hay configuración de bloques horarios disponible.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Hora / Bloque</th>
                    @foreach($dias as $diaNombre)
                        <th>{{ $diaNombre }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($bloques as $bloque)
                    @php $numBloque = $bloque['numero']; @endphp
                    <tr>
                        <td class="hora-col">
                            Bloque {{ $numBloque }}<br>
                            <span class="meta">{{ $bloque['inicio'] }} - {{ $bloque['fin'] }}</span>
                        </td>
                        @foreach($dias as $diaNum => $diaNombre)
                            @php $celda = $matriz[$numBloque][$diaNum] ?? null; @endphp
                            <td>
                                @if($celda)
                                    <span class="materia">{{ $celda['materia'] }}</span>
                                    <span class="meta">{{ $celda['docente'] }}</span><br>
                                    <span class="meta">{{ $celda['aula'] }}</span>
                                @else
                                    <span class="empty">—</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Documento generado desde el Portal del Representante el {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
