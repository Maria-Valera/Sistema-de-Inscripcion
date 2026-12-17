<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sábana de Notas</title>
    <style>
        @page {
            size: legal landscape;
            margin: 10mm 8mm 10mm 8mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 7.5px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .header-sabana td {
            border: none;
            vertical-align: bottom;
            padding-bottom: 4px;
        }
        .plantel {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .titulo {
            font-size: 11px;
            font-weight: bold;
            text-align: center;
        }
        .tabla-sabana thead {
            display: table-header-group;
        }
        .tabla-sabana th, .tabla-sabana td {
            border: 1px solid #1f2937;
            padding: 2px 1.5px;
            text-align: center;
        }
        .tabla-sabana th {
            background-color: #f3f4f6;
            font-weight: bold;
            font-size: 7.2px;
        }
        .col-nombre {
            text-align: left !important;
            padding-left: 4px !important;
            white-space: nowrap;
            overflow: hidden;
        }
        .col-df {
            background-color: #eef2ff;
            font-weight: bold;
        }
        .borde-area {
            border-left: 1.6px solid #111827 !important;
        }
        .leyenda-areas {
            margin-top: 6px;
            font-size: 7.2px;
            color: #374151;
        }
    </style>
    @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
    {{-- Encabezado oficial fiel a la sábana escaneada --}}
    <table class="header-sabana">
        <tr>
            <td style="width: 30%;">
                <div style="font-size: 7.5px; color: #374151;">Sistema Automatizado de Evaluación</div>
                <div class="plantel">{{ $institucion?->nombre ?? 'LICEO GRAL JUAN GUILLERMO IRIBARREN' }}</div>
            </td>
            <td style="width: 44%; text-align: center;">
                <div class="titulo">{{ (isset($cfgReporte) && trim((string) $cfgReporte->titulo) !== '') ? $cfgReporte->titulo : 'Notas de Lapso y Definitiva' }}</div>
                <div style="font-size: 8.5px; margin-top: 2px;">
                    Grado/Año: <strong>{{ $seccion->grado?->nombre_grado }}</strong>
                    &nbsp;&nbsp;·&nbsp;&nbsp;
                    Sección: <strong>{{ $seccion->nombre }}</strong>
                    &nbsp;&nbsp;·&nbsp;&nbsp;
                    Mención: <strong>{{ $seccion->nombre_mencion_boletin }}</strong>
                </div>
            </td>
            <td style="width: 26%; text-align: right; font-size: 8.5px;">
                <div>Año Escolar: <strong>{{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}</strong></div>
                <div>Fecha: <strong>{{ $fecha_emision }}</strong></div>
            </td>
        </tr>
    </table>

    @if ($columnas->isEmpty())
        <p style="text-align: center; margin-top: 20px; font-size: 10px; color: #6b7280;">
            No existen notas de lapso registradas para esta sección en el año escolar seleccionado.
        </p>
    @else
        <table class="tabla-sabana">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 22px;">N°</th>
                    <th rowspan="2" style="width: 190px;" class="col-nombre">Datos del Alumno</th>
                    @foreach ($columnas as $col)
                        <th colspan="4" class="borde-area">{{ $col['abrev'] }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($columnas as $col)
                        <th class="borde-area" style="width: 17px;">1</th>
                        <th style="width: 17px;">2</th>
                        <th style="width: 17px;">3</th>
                        <th class="col-df" style="width: 19px;">Df</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($filas as $fila)
                    <tr>
                        <td><strong>{{ $fila['numero'] }}</strong></td>
                        <td class="col-nombre">{{ $fila['nombre'] }}</td>
                        @foreach ($columnas as $col)
                            @php $c = $fila['celdas'][$col['clave']] ?? ['1' => '', '2' => '', '3' => '', 'df' => '']; @endphp
                            <td class="borde-area">{{ $c['1'] ?? '' }}</td>
                            <td>{{ $c['2'] ?? '' }}</td>
                            <td>{{ $c['3'] ?? '' }}</td>
                            <td class="col-df">{{ $c['df'] ?? '' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 2 + ($columnas->count() * 4) }}" style="padding: 12px; color: #6b7280;">
                            No hay estudiantes activos registrados en esta sección.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="leyenda-areas">
            <strong>Leyenda de áreas:</strong>
            {{ $columnas->map(fn ($c) => "{$c['abrev']}: {$c['nombre']}")->implode(' · ') }}
        </div>
    @endif
    @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
