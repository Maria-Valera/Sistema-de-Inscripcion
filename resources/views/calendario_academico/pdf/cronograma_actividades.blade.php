<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cronograma de Actividades · {{ $lapso->nombre }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 12mm 12mm 12mm 12mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 8.5px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        table { border-collapse: collapse; width: 100%; }
        .sin-borde td { border: none; }
        .encabezado-top { margin-bottom: 8px; }
        .plantel { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #0f172a; }
        .mppe { font-size: 8.5px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; }
        .titulo-crono {
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 6px 0 2px 0;
        }
        .subtitulo-crono {
            text-align: center;
            font-size: 9px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .tabla-crono thead { display: table-header-group; }
        .tabla-crono th, .tabla-crono td {
            border: 1px solid #1f2937;
            padding: 4px 5px;
            vertical-align: middle;
        }
        .tabla-crono th {
            background-color: #e5e7eb;
            text-align: center;
            font-weight: bold;
            font-size: 8.2px;
            text-transform: uppercase;
        }
        .cen { text-align: center; }
        .act-item { margin-bottom: 2px; line-height: 1.3; }
        .obs-box {
            margin-top: 10px;
            font-size: 8px;
            line-height: 1.4;
        }
        .firmas-box {
            margin-top: 32px;
            text-align: center;
            font-size: 8.5px;
        }
        .linea-firma {
            border-top: 1px solid #1f2937;
            width: 78%;
            margin: 0 auto 3px auto;
        }
    </style>
    @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
    @php
        $momentoOrdinal = match ($lapso->numero) {
            1 => '1ER MOMENTO PEDAGÓGICO',
            2 => '2DO MOMENTO PEDAGÓGICO',
            3 => '3ER MOMENTO PEDAGÓGICO',
            default => mb_strtoupper($lapso->nombre),
        };
    @endphp

    {{-- Encabezado institucional --}}
    <table class="sin-borde encabezado-top">
        <tr>
            <td style="width: 12%; vertical-align: middle;">
                @if ($logo_path)
                    <img src="{{ $logo_path }}" alt="Logo" style="width: 52px; height: auto;">
                @endif
            </td>
            <td style="width: 58%; vertical-align: middle;">
                <div class="mppe">Ministerio del Poder Popular para la Educación</div>
                <div style="font-size: 8px; color: #4b5563;">República Bolivariana de Venezuela</div>
            </td>
            <td style="width: 30%; text-align: right; vertical-align: middle;">
                <div class="plantel">{{ $institucion?->nombre ?? 'Liceo General "Juan Guillermo Iribarren"' }}</div>
                <div style="font-size: 7.8px; color: #4b5563;">{{ $institucion?->codigo_plantel ?? '' }}</div>
            </td>
        </tr>
    </table>

    <div class="titulo-crono">CRONOGRAMA DE ACTIVIDADES {{ $momentoOrdinal }} (1ERO A 5TO AÑO)</div>
    <div class="subtitulo-crono">
        AÑO ESCOLAR {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
        (DESDE EL {{ $lapso->fecha_inicio->format('d/m/Y') }} AL {{ $lapso->fecha_fin->format('d/m/Y') }})
    </div>

    <table class="tabla-crono">
        <thead>
            <tr>
                <th style="width: 9%;">SEMANA</th>
                <th style="width: 9%;">DÍAS HÁBILES</th>
                <th style="width: 16%;">FECHA</th>
                <th style="width: 43%;">ACTIVIDADES</th>
                <th style="width: 23%;">EVENTOS Y PROGRAMACIÓN</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($semanas as $sem)
                <tr>
                    <td class="cen"><strong>{{ $sem['numero'] }}</strong></td>
                    <td class="cen"><strong>{{ $sem['dias_habiles'] }}</strong></td>
                    <td class="cen" style="font-size: 8px;">
                        {{ $sem['fecha_desde'] }}<br>Al<br>{{ $sem['fecha_hasta'] }}
                    </td>
                    <td>
                        @foreach ($sem['actividades'] as $act)
                            <div class="act-item">{{ $act }}</div>
                        @endforeach
                    </td>
                    <td class="cen" style="font-size: 8px;">{!! nl2br(e($sem['programacion'])) !!}</td>
                </tr>
            @endforeach
            <tr style="background: #f3f4f6; font-weight: bold;">
                <td class="cen">TOTAL</td>
                <td class="cen">{{ $total_dias_habiles }}</td>
                <td colspan="3" style="font-size: 8px;">
                    Total de semanas: {{ count($semanas) }} · Total de días hábiles del momento: {{ $total_dias_habiles }} días
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Observaciones --}}
    <div class="obs-box">
        <strong>Observaciones (Según Calendario Escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}):</strong>
        <ul style="margin: 3px 0 0 16px; padding: 0;">
            <li><strong>{{ $lapso->fecha_inicio->format('d/m/Y') }}:</strong> Inicio de {{ $lapso->nombre }}.</li>
            @foreach ($observaciones as $obs)
                <li><strong>{{ $obs->fecha->format('d/m/Y') }}:</strong> {{ $obs->texto_extraido }}</li>
            @endforeach
            <li><strong>{{ $lapso->fecha_fin->format('d/m/Y') }}:</strong> Cierre de {{ $lapso->nombre }}.</li>
        </ul>
    </div>

    {{-- Firmas y sello --}}
    <table class="sin-borde firmas-box">
        <tr>
            <td style="width: 38%;">
                <div class="linea-firma"></div>
                <div><strong>{{ $coord_control }}</strong></div>
                <div style="font-size: 7.5px; color: #4b5563;">Coord. Control de Estudio</div>
            </td>
            <td style="width: 24%; vertical-align: bottom; font-size: 7.5px; color: #64748b;">
                <div>Sello del Plantel</div>
                <div>Emitido: {{ $fecha_emision }}</div>
            </td>
            <td style="width: 38%;">
                <div class="linea-firma"></div>
                <div><strong>{{ $coord_evaluacion }}</strong></div>
                <div style="font-size: 7.5px; color: #4b5563;">Coord. Dpto. de Evaluación</div>
            </td>
        </tr>
    </table>
    @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
