<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Estadístico de Promedios Académicos</title>
    <style>
        @page {
            size: letter portrait;
            margin: 14mm 14mm 14mm 14mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .sin-borde td { border: none; }
        .banner-top {
            border-bottom: 2.5px solid #1e3a8a;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .plantel { font-size: 11px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; }
        .sub { font-size: 8.5px; color: #4b5563; }
        .titulo { font-size: 13px; font-weight: bold; text-align: center; margin: 8px 0 10px 0; color: #0f172a; text-transform: uppercase; }
        .kpi-table { margin-bottom: 12px; }
        .kpi-box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 7px 8px;
            text-align: center;
        }
        .kpi-lbl { font-size: 7.5px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .kpi-val { font-size: 14px; font-weight: bold; color: #1e3a8a; margin-top: 2px; }
        .sec-titulo {
            font-size: 10px;
            font-weight: bold;
            color: #1e3a8a;
            border-left: 3.5px solid #1e3a8a;
            padding-left: 6px;
            margin: 12px 0 6px 0;
            text-transform: uppercase;
        }
        .tabla-datos th, .tabla-datos td {
            border: 1px solid #cbd5e1;
            padding: 4px 5px;
            font-size: 8.5px;
        }
        .tabla-datos th {
            background: #1e3a8a;
            color: #ffffff;
            text-align: center;
            font-weight: bold;
        }
        .tabla-datos tr:nth-child(even) td { background: #f8fafc; }
        .izq { text-align: left !important; }
        .cen { text-align: center !important; }
        .barra-bg { background: #e2e8f0; height: 8px; width: 100%; }
        .barra-ok { background: #10b981; height: 8px; }
        .barra-warn { background: #f59e0b; height: 8px; }
        .barra-bad { background: #ef4444; height: 8px; }
        .barra-blue { background: #3b82f6; height: 8px; }
        .pie { margin-top: 16px; font-size: 8px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 5px; }
    </style>
    @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
    <table class="sin-borde banner-top">
        <tr>
            <td style="width: 12%; vertical-align: middle;">
                @if ($logo_path)
                    <img src="{{ $logo_path }}" alt="Logo" style="width: 48px; height: auto;">
                @endif
            </td>
            <td style="width: 63%;">
                <div class="plantel">{{ $institucion?->nombre ?? 'LICEO GENERAL JUAN GUILLERMO IRIBARREN' }}</div>
                <div class="sub">{{ $institucion?->direccion ?? 'Araure - Estado Portuguesa' }}</div>
                <div class="sub">Año Escolar: <strong>{{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}</strong> · Lapso: <strong>{{ $hasta_lapso }}</strong></div>
            </td>
            <td style="width: 25%; text-align: right; font-size: 8.5px; color: #374151;">
                <div><strong>Fecha de emisión:</strong></div>
                <div>{{ $fecha_emision }}</div>
            </td>
        </tr>
    </table>

    <div class="titulo">Reporte Estadístico de Rendimiento y Promedios Académicos</div>

    {{-- Resumen ejecutivo --}}
    <table class="kpi-table">
        <tr>
            <td style="width: 25%; padding-right: 4px;">
                <div class="kpi-box">
                    <div class="kpi-lbl">Promedio General</div>
                    <div class="kpi-val">{{ number_format($promedio_institucional, 2, ',', '.') }} / 20</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 2px;">
                <div class="kpi-box">
                    <div class="kpi-lbl">Estudiantes Evaluados</div>
                    <div class="kpi-val">{{ $total_estudiantes }}</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 2px;">
                <div class="kpi-box">
                    <div class="kpi-lbl">Índice de Aprobación</div>
                    <div class="kpi-val">{{ number_format($pct_aprobacion_global, 1, ',', '.') }}%</div>
                </div>
            </td>
            <td style="width: 25%; padding-left: 4px;">
                <div class="kpi-box">
                    <div class="kpi-lbl">Secciones Analizadas</div>
                    <div class="kpi-val">{{ $por_seccion->count() }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="sec-titulo">1. Rendimiento Académico por Sección</div>
    <table class="tabla-datos">
        <thead>
            <tr>
                <th class="izq">Año y Sección</th>
                <th>Est.</th>
                <th>Prom. Lapso</th>
                <th>Prom. Sección</th>
                <th>Mín / Máx</th>
                <th>Aprob / Reprob</th>
                <th style="width: 110px;">% Aprobación</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($por_seccion as $s)
                @php
                    $cls = $s['pct_aprobados'] >= 70 ? 'barra-ok' : ($s['pct_aprobados'] >= 50 ? 'barra-warn' : 'barra-bad');
                @endphp
                <tr>
                    <td class="izq"><strong>{{ $s['etiqueta'] }}</strong></td>
                    <td class="cen">{{ $s['estudiantes'] }}</td>
                    <td class="cen">{{ number_format($s['promedio_lapso'], 2, ',', '.') }}</td>
                    <td class="cen"><strong>{{ number_format($s['promedio_final'], 2, ',', '.') }}</strong></td>
                    <td class="cen">{{ number_format($s['min_promedio'], 2, ',', '.') }} / {{ number_format($s['max_promedio'], 2, ',', '.') }}</td>
                    <td class="cen">{{ $s['aprobados'] }} / {{ $s['reprobados'] }}</td>
                    <td>
                        <div class="barra-bg">
                            <div class="{{ $cls }}" style="width: {{ min(100, $s['pct_aprobados']) }}%;"></div>
                        </div>
                        <div class="cen" style="font-size: 7.5px; margin-top: 1px;"><strong>{{ number_format($s['pct_aprobados'], 1, ',', '.') }}%</strong></div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="cen">Sin registros consolidados.</td></tr>
            @endforelse
        </tbody>
    </table>

    @php
        $mostrarColEstPdf = collect($detalle_seccion_area)->pluck('estudiantes')->unique()->count() > 1;
    @endphp
    <div class="sec-titulo">2. Promedios de la Sección por Área de Formación</div>
    <table class="tabla-datos">
        <thead>
            <tr>
                <th class="izq">Sección</th>
                <th class="izq">Área de Formación</th>
                @if ($mostrarColEstPdf)
                    <th>Est.</th>
                @endif
                <th>Prom. Lapso</th>
                <th>Prom. Final</th>
                <th style="width: 110px;">Desempeño (1–20)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($detalle_seccion_area as $da)
                @php
                    $pct = min(100, round(($da['promedio_final'] / 20) * 100, 1));
                    $cls = $da['promedio_final'] >= $nota_aprobatoria ? 'barra-blue' : 'barra-bad';
                @endphp
                <tr>
                    <td class="izq">{{ $da['seccion'] }}</td>
                    <td class="izq"><strong>{{ $da['area_nombre'] }}</strong></td>
                    @if ($mostrarColEstPdf)
                        <td class="cen">{{ $da['estudiantes'] }}</td>
                    @endif
                    <td class="cen">{{ number_format($da['promedio_lapso'], 2, ',', '.') }}</td>
                    <td class="cen"><strong>{{ number_format($da['promedio_final'], 2, ',', '.') }}</strong></td>
                    <td>
                        <div class="barra-bg">
                            <div class="{{ $cls }}" style="width: {{ $pct }}%;"></div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $mostrarColEstPdf ? 6 : 5 }}" class="cen">Sin áreas evaluadas.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pie">
        Nota: Los promedios estadísticos consideran exclusivamente las áreas de formación numéricas (excluye Orientación y Convivencia y Grupos Estables). Escala de aprobación: &ge; {{ $nota_aprobatoria }} puntos.
    </div>
    @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
