<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Estudiantes Aplazados</title>
    <style>
        @page { size: letter landscape; margin: 11mm 12mm; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 8.5px; color: #111827; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .sin-borde td { border: none; }
        .banner { border-bottom: 2.5px solid #991b1b; padding-bottom: 5px; margin-bottom: 8px; }
        .plantel { font-size: 11px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; }
        .sub { font-size: 8px; color: #4b5563; }
        .titulo { text-align: center; font-size: 12px; font-weight: bold; text-transform: uppercase; color: #991b1b; margin: 6px 0 8px 0; }
        .kpi-box { border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px; text-align: center; }
        .kpi-lbl { font-size: 7px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #991b1b; margin-top: 2px; }
        .sec-titulo { font-size: 9.5px; font-weight: bold; color: #1e3a8a; border-left: 3.5px solid #991b1b; padding-left: 6px; margin: 10px 0 5px 0; text-transform: uppercase; }
        .tabla thead { display: table-header-group; }
        .tabla th, .tabla td { border: 1px solid #cbd5e1; padding: 3.5px 5px; font-size: 8px; }
        .tabla th { background: #1e3a8a; color: #ffffff; text-align: center; }
        .tabla tr:nth-child(even) td { background: #f8fafc; }
        .izq { text-align: left !important; }
        .cen { text-align: center !important; }
        .rojo { color: #991b1b; font-weight: bold; }
        .barra-bg { background: #e2e8f0; height: 7px; width: 100%; }
        .barra-bad { background: #dc2626; height: 7px; }
        .barra-warn { background: #f59e0b; height: 7px; }
        .pie { margin-top: 10px; font-size: 7.5px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 4px; }
    </style>
    @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
    <table class="sin-borde banner">
        <tr>
            <td style="width: 10%; vertical-align: middle;">
                @if ($logo_path)
                    <img src="{{ $logo_path }}" alt="Logo" style="width: 46px; height: auto;">
                @endif
            </td>
            <td style="width: 68%;">
                <div class="plantel">{{ $institucion?->nombre ?? 'LICEO GENERAL JUAN GUILLERMO IRIBARREN' }}</div>
                <div class="sub">{{ $institucion?->direccion ?? 'Araure - Estado Portuguesa' }}</div>
                <div class="sub">
                    Año Escolar: <strong>{{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}</strong>
                    @if ($lapso_filtro) · <strong>{{ $lapso_filtro->nombre }}</strong> @endif
                    @if ($corte_filtro) · <strong>Corte {{ $corte_filtro->numero }}</strong> @endif
                    · Nota mínima aprobatoria: <strong>{{ $nota_aprobatoria }}</strong>
                </div>
            </td>
            <td style="width: 22%; text-align: right; font-size: 8px; color: #374151;">
                <div><strong>Fecha de emisión:</strong></div>
                <div>{{ $fecha_emision }}</div>
            </td>
        </tr>
    </table>

    <div class="titulo">Reporte Analítico de Estudiantes Aplazados por Sección, Área y Corte</div>

    <table style="margin-bottom: 10px;">
        <tr>
            <td style="width: 25%; padding-right: 4px;">
                <div class="kpi-box">
                    <div class="kpi-lbl">Evaluaciones Analizadas</div>
                    <div class="kpi-val" style="color: #1e3a8a;">{{ $kpis['total_evaluaciones'] }}</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 2px;">
                <div class="kpi-box">
                    <div class="kpi-lbl">Notas Aplazadas</div>
                    <div class="kpi-val">{{ $kpis['total_aplazados'] }}</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 2px;">
                <div class="kpi-box">
                    <div class="kpi-lbl">% Aplazamiento Global</div>
                    <div class="kpi-val">{{ number_format($kpis['porcentaje_global'], 2, ',', '.') }}%</div>
                </div>
            </td>
            <td style="width: 25%; padding-left: 4px;">
                <div class="kpi-box">
                    <div class="kpi-lbl">Estudiantes Únicos Aplazados</div>
                    <div class="kpi-val" style="color: #1e3a8a;">{{ $kpis['estudiantes_unicos'] }}</div>
                </div>
            </td>
        </tr>
    </table>

    @php
        $limiteResumenPdf = 150;
        $limiteDetallePdf = 250;
        $resumenPdf = $resumen->take($limiteResumenPdf);
        $detallePdf = $detalle->take($limiteDetallePdf);
    @endphp

    <div class="sec-titulo">
        1. Resumen Estadístico por Sección, Área de Formación y Corte
        @if ($resumen->count() > $limiteResumenPdf)
            (Top {{ $limiteResumenPdf }} de {{ $resumen->count() }} combinaciones con mayor % de aplazamiento)
        @endif
    </div>
    @forelse ($resumenPdf->chunk(45) as $chunkRes)
        <table class="tabla" style="margin-bottom: 4px;">
            <thead>
                <tr>
                    <th class="izq" style="width: 11%;">Sección</th>
                    <th class="izq" style="width: 24%;">Área de Formación</th>
                    <th class="izq" style="width: 21%;">Docente</th>
                    <th style="width: 14%;">Lapso / Corte</th>
                    <th style="width: 8%;">Eval.</th>
                    <th style="width: 8%;">Aplaz.</th>
                    <th style="width: 14%;">% Aplazados</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($chunkRes as $r)
                    <tr>
                        <td class="izq"><strong>{{ $r['seccion_etiqueta'] }}</strong></td>
                        <td class="izq">{{ $r['area_nombre'] }}</td>
                        <td class="izq">{{ $r['docente'] }}</td>
                        <td class="cen"><strong>{{ $r['periodo_etiqueta'] }}</strong></td>
                        <td class="cen">{{ $r['evaluados'] }}</td>
                        <td class="cen rojo">{{ $r['aplazados'] }}</td>
                        <td>
                            <div class="barra-bg">
                                <div class="{{ $r['porcentaje_aplazados'] >= 30 ? 'barra-bad' : 'barra-warn' }}" style="width: {{ min(100, $r['porcentaje_aplazados']) }}%;"></div>
                            </div>
                            <div class="cen rojo" style="font-size: 7.3px;">{{ number_format($r['porcentaje_aplazados'], 1, ',', '.') }}%</div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <table class="tabla">
            <tbody><tr><td colspan="7" class="cen">Sin estudiantes aplazados registrados.</td></tr></tbody>
        </table>
    @endforelse

    <div class="sec-titulo">
        2. Relación Nominal de Estudiantes Aplazados
        @if ($detalle->count() > $limiteDetallePdf)
            (Mostrando {{ $limiteDetallePdf }} de {{ $detalle->count() }} registros · filtre por Lapso, Corte, Sección o Área para el listado completo del grupo)
        @endif
    </div>
    @forelse ($detallePdf->chunk(50) as $bloqueIdx => $chunkDet)
        <table class="tabla" style="margin-bottom: 4px;">
            <thead>
                <tr>
                    <th style="width: 5%;">N°</th>
                    <th style="width: 11%;">Cédula</th>
                    <th class="izq" style="width: 24%;">Apellidos y Nombres</th>
                    <th class="izq" style="width: 11%;">Sección</th>
                    <th class="izq" style="width: 21%;">Área de Formación</th>
                    <th style="width: 13%;">Lapso / Corte</th>
                    <th style="width: 5%;">Corte</th>
                    <th style="width: 5%;">112</th>
                    <th style="width: 5%;">Def.</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($chunkDet as $i => $d)
                    <tr>
                        <td class="cen">{{ ($bloqueIdx * 50) + $i + 1 }}</td>
                        <td class="cen">{{ $d['cedula'] }}</td>
                        <td class="izq"><strong>{{ $d['estudiante'] }}</strong></td>
                        <td class="izq">{{ $d['seccion'] }}</td>
                        <td class="izq">{{ $d['area'] }}</td>
                        <td class="cen">{{ $d['periodo'] }}</td>
                        <td class="cen">{{ str_pad((string) $d['nota_corte'], 2, '0', STR_PAD_LEFT) }}</td>
                        <td class="cen">{{ $d['nota_art_112'] !== null ? str_pad((string) $d['nota_art_112'], 2, '0', STR_PAD_LEFT) : '—' }}</td>
                        <td class="cen rojo">{{ str_pad((string) $d['nota_efectiva'], 2, '0', STR_PAD_LEFT) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <table class="tabla">
            <tbody><tr><td colspan="9" class="cen">Sin registros de aplazados.</td></tr></tbody>
        </table>
    @endforelse

    <div class="pie">
        Indicador analítico de rendimiento por corte evaluativo (considera nota de Art. 112 cuando aplica). Emitido el {{ $fecha_emision }}.
        @if ($detalle->count() > $limiteDetallePdf)
            Nota: los KPIs contemplan el 100% de los {{ $kpis['total_evaluaciones'] }} registros; el detalle nominal se acota a {{ $limiteDetallePdf }} filas cuando no se aplica filtro específico.
        @endif
    </div>
    @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
