<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Boletín de Calificaciones</title>
    <style>
        @page {
            size: letter landscape;
            margin: 12mm 12mm 10mm 12mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9.5px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .pagina-boletin {
            width: 100%;
        }
        .salto-pagina {
            page-break-after: always;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .sin-borde td, .sin-borde th {
            border: none;
        }
        .header-table td {
            vertical-align: top;
        }
        .plantel-nombre {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .plantel-sub {
            font-size: 8.5px;
            color: #374151;
        }
        .titulo-boletin {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.6px;
            padding: 6px 0 4px 0;
            text-transform: uppercase;
        }
        .meta-derecha {
            font-size: 9px;
            text-align: right;
            line-height: 1.45;
        }
        .datos-estudiante {
            margin-top: 4px;
            margin-bottom: 6px;
            font-size: 9.5px;
        }
        .datos-estudiante td {
            padding: 2px 4px;
        }
        .valor-subrayado {
            border-bottom: 1px solid #374151;
            display: inline-block;
            padding: 0 6px;
            font-weight: bold;
        }
        .tabla-notas th, .tabla-notas td {
            border: 1px solid #1f2937;
            padding: 3px 4px;
            font-size: 9px;
        }
        .tabla-notas th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: center;
        }
        .texto-izq { text-align: left !important; }
        .texto-cen { text-align: center !important; }
        .texto-der { text-align: right !important; }
        .col-def { background-color: #f9fafb; font-weight: bold; }
        .cuadro-promedios {
            border: 1px solid #1f2937;
            padding: 6px;
            margin-bottom: 8px;
        }
        .cuadro-promedios-titulo {
            font-weight: bold;
            font-size: 9.5px;
            margin-bottom: 4px;
            text-decoration: underline;
        }
        .fila-prom td {
            padding: 2px 2px;
            font-size: 9px;
        }
        .caja-numero {
            border: 1px solid #1f2937;
            text-align: center;
            font-weight: bold;
            font-size: 10.5px;
            padding: 4px;
            margin-top: 2px;
            margin-bottom: 6px;
            background: #f9fafb;
        }
        .bloque-firma {
            margin-top: 22px;
            text-align: center;
            font-size: 8.5px;
        }
        .linea-firma {
            border-top: 1px solid #1f2937;
            width: 85%;
            margin: 0 auto 3px auto;
        }
        .leyenda {
            font-size: 8px;
            font-style: italic;
            color: #374151;
            margin: 3px 0 6px 0;
        }
        .pie-boletin {
            margin-top: 8px;
            font-size: 9px;
        }
    </style>
    @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
@foreach ($boletines as $idx => $b)
    @php
        $insc = $b['inscripcion'];
        $p = $insc->alumno?->persona;
        $nombreEst = mb_strtoupper(trim(
            ($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ' ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? '')
        ));
        $cedula = $p?->numero_documento ?? '—';
        $codigoEst = $b['codigo_estudiante'] ?? 'EST000';
        $esUltimo = $loop->last;
    @endphp

    <div class="pagina-boletin {{ $esUltimo ? '' : 'salto-pagina' }}">
        {{-- Encabezado institucional --}}
        <table class="sin-borde header-table">
            <tr>
                <td style="width: 10%;">
                    @if ($logo_path)
                        <img src="{{ $logo_path }}" alt="Logo" style="width: 56px; height: auto;">
                    @endif
                </td>
                <td style="width: 58%;">
                    <div class="plantel-nombre">{{ $institucion?->nombre ?? 'LICEO GRAL JUAN GUILLERMO IRIBARREN' }}</div>
                    <div class="plantel-sub">{{ $institucion?->direccion ?? 'Araure - Estado Portuguesa' }}</div>
                    @if ($institucion?->telefono)
                        <div class="plantel-sub">Tlf: {{ $institucion->telefono }}</div>
                    @endif
                </td>
                <td style="width: 32%;" class="meta-derecha">
                    <div>Año Escolar: <strong>{{ $anio->inicio_anio_escolar->format('Y') }}-{{ $anio->cierre_anio_escolar->format('Y') }}</strong></div>
                    <div>No. de Lista: <strong>{{ $b['numero_lista'] }}</strong></div>
                    <div>Posición en la Sección: <strong>{{ $b['posicion_seccion'] ?? '—' }}</strong></div>
                </td>
            </tr>
        </table>

        <div class="titulo-boletin">{{ (isset($cfgReporte) && trim((string) $cfgReporte->titulo) !== '') ? $cfgReporte->titulo : 'BOLETÍN DE CALIFICACIONES' }}</div>

        {{-- Datos del estudiante --}}
        <table class="sin-borde datos-estudiante">
            <tr>
                <td style="width: 34%;">
                    Año o Grado: <span class="valor-subrayado">{{ mb_strtoupper($seccion->grado?->nombre_grado ?? '') }}</span>
                </td>
                <td style="width: 18%;">
                    Sección: <span class="valor-subrayado">{{ $seccion->nombre }}</span>
                </td>
                <td style="width: 28%;">
                    Mención: <span class="valor-subrayado">{{ $seccion->nombre_mencion_boletin }}</span>
                </td>
                <td style="width: 20%;" class="texto-der">
                    Lapso: <span class="valor-subrayado">{{ $hasta_lapso }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    Estudiante: <span class="valor-subrayado">{{ $nombreEst }}</span>
                </td>
                <td>
                    C.I.: <span class="valor-subrayado">{{ $cedula }}</span>
                </td>
                <td class="texto-der">
                    Cód.: <span class="valor-subrayado">{{ $codigoEst }}</span>
                </td>
            </tr>
        </table>

        {{-- Cuerpo: Tabla de Áreas de Formación (izq) + Cuadro de Promedios y Firma (der) --}}
        <table class="sin-borde" style="margin-top: 4px;">
            <tr>
                <td style="width: 78%; vertical-align: top; padding-right: 10px;">
                    <table class="tabla-notas">
                        <thead>
                            <tr>
                                <th class="texto-izq" style="width: 40%;">ÁREAS DE FORMACIÓN</th>
                                <th style="width: 7%;">Lap. 1</th>
                                <th style="width: 7.5%;">Ina. 1</th>
                                <th style="width: 7%;">Lap. 2</th>
                                <th style="width: 7.5%;">Ina. 2</th>
                                <th style="width: 7%;">Lap. 3</th>
                                <th style="width: 7.5%;">Ina. 3</th>
                                <th style="width: 8%;">Definit.</th>
                                <th style="width: 8.5%;">Secc.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($b['filas_areas'] as $fila)
                                <tr>
                                    <td class="texto-izq"><strong>{{ $fila['nombre'] }}</strong></td>
                                    @for ($l = 1; $l <= 3; $l++)
                                        @php
                                            $valNota = $fila['lapsos'][$l] ?? null;
                                            $valIna = $fila['inas'][$l] ?? null;
                                        @endphp
                                        <td class="texto-cen">
                                            @if ($valNota !== null)
                                                {{ $fila['es_literal'] ? $valNota : str_pad((string) $valNota, 2, '0', STR_PAD_LEFT) }}
                                            @endif
                                        </td>
                                        <td class="texto-cen">
                                            @if ($valIna !== null && $valIna > 0)
                                                {{ rtrim(rtrim(number_format($valIna, 2, ',', '.'), '0'), ',') }}%
                                            @endif
                                        </td>
                                    @endfor
                                    <td class="texto-cen col-def">
                                        @if ($fila['definitiva'] !== null)
                                            {{ $fila['es_literal'] ? $fila['definitiva'] : str_pad((string) $fila['definitiva'], 2, '0', STR_PAD_LEFT) }}
                                        @endif
                                    </td>
                                    <td class="texto-cen">
                                        @if (! $fila['es_literal'] && $fila['secc'] !== null)
                                            {{ number_format($fila['secc'], 2, ',', '.') }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="texto-cen" style="padding: 10px; color: #6b7280;">
                                        Sin calificaciones oficiales registradas hasta el Lapso {{ $hasta_lapso }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{-- Tabla de Grupo(s) de Interés / Grupo Estable --}}
                    <table class="tabla-notas" style="margin-top: 7px;">
                        <thead>
                            <tr>
                                <th class="texto-izq" style="width: 40%;">Grupo(s) de Interés</th>
                                <th style="width: 15%;">Lapso I</th>
                                <th style="width: 15%;">Lapso II</th>
                                <th style="width: 15%;">Lapso III</th>
                                <th style="width: 15%;">Valor Cualitativo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($b['grupos_estables'] as $ge)
                                <tr>
                                    <td class="texto-izq"><strong>{{ $ge['nombre'] }}</strong></td>
                                    <td class="texto-cen">{{ $ge['lapsos'][1] ?? '' }}</td>
                                    <td class="texto-cen">{{ $ge['lapsos'][2] ?? '' }}</td>
                                    <td class="texto-cen">{{ $ge['lapsos'][3] ?? '' }}</td>
                                    <td class="texto-cen col-def">{{ $ge['definitiva'] ?? '' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="texto-izq">&nbsp;</td>
                                    <td>&nbsp;</td>
                                    <td>&nbsp;</td>
                                    <td>&nbsp;</td>
                                    <td>&nbsp;</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="leyenda">
                        Literal Grupos de Interés:
                        @if ($escalas->isNotEmpty())
                            {{ $escalas->map(fn ($e) => "{$e->letra}-{$e->descripcion}")->implode(' · ') }}
                        @else
                            A-Excelente · B-Bueno · C-Aprobado · D-Regular · E-Deficiente
                        @endif
                    </div>

                    {{-- Tabla de Materia Pendiente (4 Momentos) --}}
                    <table class="tabla-notas">
                        <thead>
                            <tr>
                                <th class="texto-izq" style="width: 40%;">Materia Pendiente:</th>
                                @for ($m = 1; $m <= $max_momentos; $m++)
                                    <th style="width: 15%;">{{ $m }}° Mom.</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($b['materias_pendientes'] as $mp)
                                <tr>
                                    <td class="texto-izq">
                                        <strong>{{ $mp['area'] }}</strong>
                                        @if ($mp['grado_origen'])
                                            <span style="font-size: 8px; color: #4b5563;">({{ $mp['grado_origen'] }})</span>
                                        @endif
                                    </td>
                                    @for ($m = 1; $m <= $max_momentos; $m++)
                                        <td class="texto-cen"><strong>{{ $mp['momentos'][$m] ?? '' }}</strong></td>
                                    @endfor
                                </tr>
                            @empty
                                <tr>
                                    <td class="texto-izq" style="color: #6b7280;">Ninguna</td>
                                    @for ($m = 1; $m <= $max_momentos; $m++)
                                        <td class="texto-cen">&nbsp;</td>
                                    @endfor
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>

                {{-- Columna derecha: Promedios + Firma y Sello --}}
                <td style="width: 22%; vertical-align: top;">
                    <div class="cuadro-promedios">
                        <div class="cuadro-promedios-titulo">Promedios:</div>
                        <table class="sin-borde fila-prom">
                            <tr>
                                <td>I Lapso:</td>
                                <td class="texto-der"><strong>{{ $b['promedios_lapso'][1] !== null ? number_format($b['promedios_lapso'][1], 2, ',', '.') : '—' }}</strong></td>
                            </tr>
                            <tr>
                                <td>II Lapso:</td>
                                <td class="texto-der"><strong>{{ $b['promedios_lapso'][2] !== null ? number_format($b['promedios_lapso'][2], 2, ',', '.') : '—' }}</strong></td>
                            </tr>
                            <tr>
                                <td>III Lapso:</td>
                                <td class="texto-der"><strong>{{ $b['promedios_lapso'][3] !== null ? number_format($b['promedios_lapso'][3], 2, ',', '.') : '—' }}</strong></td>
                            </tr>
                        </table>

                        <div style="font-weight: bold; font-size: 9px; margin-top: 6px; text-align: center;">Prom. del Estudiante</div>
                        <div class="caja-numero">{{ number_format($b['promedio_estudiante'], 2, ',', '.') }}</div>

                        <div style="font-weight: bold; font-size: 9px; text-align: center;">Prom. de la Sección:</div>
                        <div class="caja-numero">{{ number_format($b['promedio_seccion'], 2, ',', '.') }}</div>
                    </div>

                    <div class="bloque-firma">
                        <div style="height: 44px;"></div>
                        <div class="linea-firma"></div>
                        <div><strong>Director(a) / Evaluación</strong></div>
                        <div style="font-size: 7.5px; color: #4b5563;">Firma y Sello del Plantel</div>
                    </div>
                </td>
            </tr>
        </table>

        {{-- Pie: Observaciones y Fecha --}}
        <table class="sin-borde pie-boletin">
            <tr>
                <td style="width: 78%;">
                    <strong>OBSERVACIONES:</strong>
                    <span style="border-bottom: 1px solid #374151; display: inline-block; width: 78%;">&nbsp;</span>
                </td>
                <td style="width: 22%;" class="texto-der">
                    <strong>Fecha:</strong> {{ $fecha_emision }}
                </td>
            </tr>
        </table>
    </div>
@endforeach
@include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
