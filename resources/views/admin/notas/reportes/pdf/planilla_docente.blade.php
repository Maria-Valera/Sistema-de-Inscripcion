<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro Informativo de los Procesos de Aprendizaje</title>
    <style>
        @page {
            size: legal landscape;
            margin: 9mm 8mm 9mm 8mm;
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
        .sin-borde td, .sin-borde th {
            border: none;
        }
        .encabezado-oficial {
            text-align: center;
            line-height: 1.3;
        }
        .encabezado-mppe {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #1e3a8a;
        }
        .titulo-planilla {
            background-color: #1e3a8a;
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
            padding: 3px 6px;
            letter-spacing: 0.4px;
            margin: 3px 0;
            text-transform: uppercase;
        }
        .plantel-sub {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .meta-bar {
            margin: 4px 0 6px 0;
            border: 1px solid #1f2937;
            background: #f8fafc;
        }
        .meta-bar td {
            padding: 3px 6px;
            font-size: 8px;
            border: 1px solid #cbd5e1;
        }
        .tabla-registro thead {
            display: table-header-group;
        }
        .tabla-registro th, .tabla-registro td {
            border: 1px solid #1f2937;
            padding: 2px 2px;
            text-align: center;
            font-size: 7.3px;
        }
        .tabla-registro th {
            background-color: #e5e7eb;
            font-weight: bold;
        }
        .th-grupo {
            background-color: #dbeafe !important;
            color: #1e3a8a;
        }
        .th-def {
            background-color: #dcfce7 !important;
            color: #065f46;
        }
        .th-asis {
            background-color: #fef3c7 !important;
            color: #92400e;
        }
        .th-conv {
            background-color: #ede9fe !important;
            color: #4c1d95;
        }
        .col-izq {
            text-align: left !important;
            padding-left: 4px !important;
            white-space: nowrap;
        }
        .nota-baja {
            color: #991b1b;
            font-weight: bold;
        }
        .nota-ok {
            color: #065f46;
            font-weight: bold;
        }
        .col-resaltada {
            background-color: #f9fafb;
            font-weight: bold;
        }
        .pie-planilla {
            margin-top: 8px;
        }
        .tabla-escala th, .tabla-escala td {
            border: 1px solid #374151;
            padding: 2px 5px;
            font-size: 7.2px;
            text-align: center;
        }
        .tabla-escala th {
            background: #f3f4f6;
        }
        .linea-firma {
            border-top: 1px solid #1f2937;
            width: 80%;
            margin: 26px auto 3px auto;
        }
    </style>
    @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
    @php
        $nombreArea = $carga->areaFormacion?->nombre_area_formacion
            ?? ('GRUPO ESTABLE: ' . ($carga->grupoEstable?->nombre_grupo_estable ?? 'SIN NOMBRE'));
        $nombreGrado = $carga->gradoSeccion?->grado?->nombre_grado ?? '—';
        $nombreSeccion = $carga->gradoSeccion?->seccion?->nombre ?? '—';
        $nombreDocente = $carga->docente?->nombre_completo ?? '—';
        $momentoRomano = match ($lapso->numero) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            default => (string) $lapso->numero,
        };
    @endphp

    {{-- Encabezado institucional fiel al Registro Informativo --}}
    <table class="sin-borde">
        <tr>
            <td style="width: 10%; vertical-align: middle;">
                @if ($logo_path)
                    <img src="{{ $logo_path }}" alt="Logo" style="width: 48px; height: auto;">
                @endif
            </td>
            <td style="width: 80%;" class="encabezado-oficial">
                <div class="encabezado-mppe">República Bolivariana de Venezuela · Ministerio del Poder Popular para la Educación</div>
                <div class="titulo-planilla">{{ (isset($cfgReporte) && trim((string) $cfgReporte->titulo) !== '') ? $cfgReporte->titulo : 'REGISTRO INFORMATIVO DE LOS PROCESOS DE APRENDIZAJE' }}</div>
                <div class="plantel-sub">
                    {{ $institucion?->nombre ?? 'LICEO GENERAL JUAN GUILLERMO IRIBARREN' }}
                    @if ($institucion?->direccion)
                        — {{ $institucion->direccion }}
                    @endif
                </div>
            </td>
            <td style="width: 10%; text-align: right; font-size: 7.5px; vertical-align: top;">
                <div><strong>Fecha:</strong></div>
                <div>{{ $fecha_emision }}</div>
            </td>
        </tr>
    </table>

    {{-- Metadatos de la carga del docente --}}
    <table class="meta-bar">
        <tr>
            <td style="width: 18%;"><strong>Año Escolar:</strong> {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}</td>
            <td style="width: 15%;"><strong>Momento:</strong> {{ $momentoRomano }} ({{ $lapso->nombre }})</td>
            <td style="width: 16%;"><strong>Año:</strong> {{ mb_strtoupper($nombreGrado) }}</td>
            <td style="width: 11%;"><strong>Sección:</strong> "{{ $nombreSeccion }}"</td>
            <td style="width: 40%;"><strong>Área de Formación:</strong> {{ mb_strtoupper($nombreArea) }}</td>
        </tr>
        <tr>
            <td colspan="3"><strong>Docente:</strong> {{ mb_strtoupper($nombreDocente) }}</td>
            <td colspan="2">
                <strong>Clases Impartidas en el Lapso:</strong> {{ $clases_impartidas ?? '—' }}
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>Escala:</strong> {{ $es_cualitativa ? 'Cualitativa (Literal A–E)' : 'Cuantitativa (1 al 20)' }}
            </td>
        </tr>
    </table>

    {{-- Tabla principal con 4 Cortes + Promedio + Definitiva + Asistencia + Conversatorio --}}
    <table class="tabla-registro">
        <thead>
            <tr>
                <th rowspan="2" style="width: 20px;">N°</th>
                <th rowspan="2" style="width: 64px;">CÉDULA</th>
                <th rowspan="2" style="width: 175px;" class="col-izq">APELLIDOS Y NOMBRES</th>
                @for ($c = 1; $c <= 4; $c++)
                    <th colspan="3" class="th-grupo">CORTE N° {{ $c }}</th>
                @endfor
                <th rowspan="2" style="width: 38px;">Calif.<br>Previa<br>(Prom.)</th>
                <th colspan="2" class="th-def">DEFINITIVA</th>
                <th colspan="3" class="th-asis">ASISTENCIA (Art. 109)</th>
                <th colspan="2" class="th-conv">CONVERSATORIO</th>
            </tr>
            <tr>
                @for ($c = 1; $c <= 4; $c++)
                    <th style="width: 25px;">Cuant.</th>
                    <th style="width: 24px;">Art.112</th>
                    <th style="width: 24px;">Def.</th>
                @endfor
                <th class="th-def" style="width: 28px;">Cuant.</th>
                <th class="th-def" style="width: 28px;">Cualit.</th>
                <th class="th-asis" style="width: 26px;">Asist.</th>
                <th class="th-asis" style="width: 26px;">Inas.</th>
                <th class="th-asis" style="width: 32px;">% Asist.</th>
                <th class="th-conv" style="width: 44px; font-size: 6.2px;">AJUSTES EN EL<br>CONVERSATORIO</th>
                <th class="th-conv" style="width: 34px; font-size: 6.2px;">NOTA<br>FINAL</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $f)
                <tr>
                    <td><strong>{{ $f['numero'] }}</strong></td>
                    <td>{{ $f['cedula'] }}</td>
                    <td class="col-izq">{{ $f['nombre'] }}</td>

                    @for ($c = 1; $c <= 4; $c++)
                        @php
                            $corteCelda = $f['cortes'][$c] ?? ['cuant' => null, 'art_112' => null, 'def' => null];
                            $cuant = $corteCelda['cuant'] ?? null;
                            $art112 = $corteCelda['art_112'] ?? null;
                            $def = $corteCelda['def'] ?? null;
                        @endphp
                        <td class="{{ $cuant !== null ? ($cuant >= $nota_aprobatoria ? 'nota-ok' : 'nota-baja') : '' }}">
                            {{ $cuant !== null ? str_pad((string) $cuant, 2, '0', STR_PAD_LEFT) : '' }}
                        </td>
                        <td class="{{ $art112 !== null ? ($art112 >= $nota_aprobatoria ? 'nota-ok' : 'nota-baja') : '' }}">
                            {{ $art112 !== null ? str_pad((string) $art112, 2, '0', STR_PAD_LEFT) : '' }}
                        </td>
                        <td class="col-resaltada {{ $def !== null ? ($def >= $nota_aprobatoria ? 'nota-ok' : 'nota-baja') : '' }}">
                            {{ $def !== null ? str_pad((string) $def, 2, '0', STR_PAD_LEFT) : '' }}
                        </td>
                    @endfor

                    <td class="col-resaltada">
                        {{ $f['promedio'] !== null ? number_format($f['promedio'], 2, ',', '.') : '' }}
                    </td>
                    <td class="col-resaltada {{ $f['def_cuantitativa'] !== null ? ($f['def_cuantitativa'] >= $nota_aprobatoria ? 'nota-ok' : 'nota-baja') : '' }}">
                        {{ $f['def_cuantitativa'] !== null ? str_pad((string) $f['def_cuantitativa'], 2, '0', STR_PAD_LEFT) : '' }}
                    </td>
                    <td class="col-resaltada">
                        {{ $f['def_cualitativa'] ?? '' }}
                    </td>
                    <td>{{ $f['asistencias'] !== null ? $f['asistencias'] : '' }}</td>
                    <td>{{ $f['inasistencias'] !== null ? $f['inasistencias'] : '' }}</td>
                    <td>{{ $f['porc_asistencia'] !== null ? number_format($f['porc_asistencia'], 1, ',', '.') . '%' : '' }}</td>
                    {{-- Conversatorio: queda vacío por defecto para llenado manual del docente en físico --}}
                    <td></td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="23" style="padding: 12px; color: #6b7280;">
                        No hay estudiantes activos asignados a esta carga académica.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Pie: Cuadro de Escala + Firmas y Sello --}}
    <table class="sin-borde pie-planilla">
        <tr>
            <td style="width: 34%; vertical-align: top;">
                <table class="tabla-escala">
                    <thead>
                        <tr>
                            <th>Escala Cuantitativa</th>
                            <th>Literal</th>
                            <th>Escala Cualitativa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($escalas as $esc)
                            <tr>
                                <td>{{ str_pad((string) $esc->nota_desde, 2, '0', STR_PAD_LEFT) }} - {{ str_pad((string) $esc->nota_hasta, 2, '0', STR_PAD_LEFT) }}</td>
                                <td><strong>{{ $esc->letra }}</strong></td>
                                <td style="text-align: left;">{{ $esc->descripcion }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td style="width: 22%; text-align: center; vertical-align: bottom;">
                <div class="linea-firma"></div>
                <div><strong>{{ $nombreDocente }}</strong></div>
                <div style="font-size: 7px; color: #4b5563;">Firma del Docente</div>
            </td>
            <td style="width: 22%; text-align: center; vertical-align: bottom;">
                <div class="linea-firma"></div>
                <div><strong>Dpto. de Evaluación</strong></div>
                <div style="font-size: 7px; color: #4b5563;">Recibido por</div>
            </td>
            <td style="width: 22%; text-align: center; vertical-align: bottom;">
                <div class="linea-firma"></div>
                <div><strong>Dirección / Sello del Plantel</strong></div>
                <div style="font-size: 7px; color: #4b5563;">{{ $institucion?->codigo_plantel ?? '' }}</div>
            </td>
        </tr>
    </table>
    @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
