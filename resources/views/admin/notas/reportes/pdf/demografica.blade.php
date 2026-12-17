<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Estadística por Edad, Sexo y Nacionalidad</title>
    <style>
        @page {
            size: legal landscape;
            margin: 10mm 8mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 7.5px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        table { border-collapse: collapse; width: 100%; }
        .sin-borde td { border: none; }
        .header-top {
            border-bottom: 1.5px solid #1f2937;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .plantel { font-size: 8.5px; font-weight: bold; text-transform: uppercase; }
        .titulo-centro { text-align: center; font-size: 13px; font-weight: bold; }
        .tabla-demo th, .tabla-demo td {
            border: 1px solid #1f2937;
            padding: 3px 2px;
            text-align: center;
            font-size: 7px;
        }
        .tabla-demo th {
            background: #e5e7eb;
            font-weight: bold;
        }
        .fila-total td {
            background: #f3f4f6;
            font-weight: bold;
            border-top: 2px solid #1f2937;
        }
        .pie {
            margin-top: 10px;
            font-size: 7px;
            color: #4b5563;
        }
    </style>
     @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
    <table class="sin-borde header-top">
        <tr>
            <td style="width: 34%; vertical-align: top; line-height: 1.35;">
                <div class="plantel">{{ $institucion?->nombre ?? 'LICEO GRAL JUAN GUILLERMO IRIBARREN' }}</div>
                <div>{{ mb_strtoupper($institucion?->direccion ?? 'ARAURE - PORTUGUESA') }}</div>
                @if ($institucion?->telefono)
                    <div>Tlf: {{ $institucion->telefono }}</div>
                @endif
            </td>
            <td style="width: 40%; vertical-align: middle;">
                <div class="titulo-centro">Estadística por Edad, sexo y Nacionalidad</div>
            </td>
            <td style="width: 26%; text-align: right; vertical-align: bottom; font-size: 8px;">
                <div>Año Escolar: <strong>{{ $anio->inicio_anio_escolar->format('Y') }}-{{ $anio->cierre_anio_escolar->format('Y') }}</strong></div>
                <div>{{ $hora_emision }} &nbsp; {{ $fecha_emision }}</div>
            </td>
        </tr>
    </table>

    <table class="tabla-demo">
        <thead>
            <tr>
                <th style="width: 28px;">Grado<br>Año</th>
                <th style="width: 48px;">Mención</th>
                <th style="width: 38px;">Cod.Plan<br>Estudio</th>
                <th style="width: 24px;">No.<br>Secc.</th>
                <th style="width: 26px;">Tot.<br>Est.</th>
                <th style="width: 26px;">Ven.<br>Mas.</th>
                <th style="width: 24px;">Ext.<br>Mas.</th>
                <th style="width: 26px;">Ven.<br>Fem.</th>
                <th style="width: 24px;">Ext.<br>Fem.</th>
                <th>Mas<br>&lt;12</th>
                <th>Fem<br>&lt;12</th>
                @for ($e = 12; $e <= 20; $e++)
                    <th>M{{ $e }}</th>
                    <th>F{{ $e }}</th>
                @endfor
                <th>M&gt;20</th>
                <th>F&gt;20</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $f)
                <tr>
                    <td><strong>{{ $f['grado_corto'] }}</strong></td>
                    <td>{{ $f['mencion'] }}</td>
                    <td>{{ $f['cod_plan'] }}</td>
                    <td>{{ $f['num_secciones'] }}</td>
                    <td><strong>{{ $f['total'] }}</strong></td>
                    <td>{{ $f['ven_mas'] ?: '' }}</td>
                    <td>{{ $f['ext_mas'] ?: '' }}</td>
                    <td>{{ $f['ven_fem'] ?: '' }}</td>
                    <td>{{ $f['ext_fem'] ?: '' }}</td>
                    @foreach (\App\Services\Notas\ReporteInstitucionalService::CLAVES_EDAD as $cl)
                        <td>{{ $f['edades'][$cl] ?: '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="31" style="padding: 10px;">Sin estudiantes activos registrados en este año escolar.</td>
                </tr>
            @endforelse
            <tr class="fila-total">
                <td colspan="3" style="text-align: right; padding-right: 6px;">Total</td>
                <td>{{ $totales['num_secciones'] }}</td>
                <td>{{ $totales['total'] }}</td>
                <td>{{ $totales['ven_mas'] }}</td>
                <td>{{ $totales['ext_mas'] }}</td>
                <td>{{ $totales['ven_fem'] }}</td>
                <td>{{ $totales['ext_fem'] }}</td>
                @foreach (\App\Services\Notas\ReporteInstitucionalService::CLAVES_EDAD as $cl)
                    <td>{{ $totales['edades'][$cl] }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>

    <div class="pie">
        Población estudiantil activa consolidada por Grado/Año, Plan de Estudio, Nacionalidad, Sexo y Rango de Edad. Emitido el {{ $fecha_emision }}.
    </div>
    @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
