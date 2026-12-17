<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Calendario Académico {{ $anio->inicio_anio_escolar->format('Y') }}-{{ $anio->cierre_anio_escolar->format('Y') }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 12mm 14mm 12mm 14mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        table { border-collapse: collapse; width: 100%; }
        .salto { page-break-after: always; }

        /* Portada moderna institucional */
        .franja-tricolor {
            height: 6px;
            width: 100%;
            margin-bottom: 18px;
        }
        .portada-box {
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            padding: 26px 24px;
            text-align: center;
            background: #f8fafc;
        }
        .portada-mppe { font-size: 10px; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; }
        .portada-plantel { font-size: 15px; font-weight: bold; color: #1e3a8a; margin-top: 6px; text-transform: uppercase; }
        .portada-titulo { font-size: 24px; font-weight: bold; color: #0f172a; margin: 22px 0 6px 0; letter-spacing: 1px; }
        .portada-anio {
            display: inline-block;
            background: #b91c1c;
            color: #ffffff;
            font-size: 16px;
            font-weight: bold;
            padding: 6px 22px;
            border-radius: 999px;
            margin-bottom: 22px;
        }
        .resumen-kpi td {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 10px 6px;
            text-align: center;
        }
        .kpi-num { font-size: 16px; font-weight: bold; color: #1e3a8a; }
        .kpi-txt { font-size: 8px; color: #64748b; text-transform: uppercase; margin-top: 2px; }

        .tabla-lapsos-portada { margin-top: 18px; }
        .tabla-lapsos-portada th, .tabla-lapsos-portada td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 9px;
            text-align: center;
        }
        .tabla-lapsos-portada th { background: #1e3a8a; color: #ffffff; }

        /* Página mensual */
        .mes-topbar {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .mes-banner {
            color: #ffffff;
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            padding: 7px 10px;
            letter-spacing: 1px;
        }
        .matriz-mes th {
            background: #e2e8f0;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            padding: 5px 2px;
            text-align: center;
            font-size: 9px;
            font-weight: bold;
        }
        .matriz-mes td {
            border: 1px solid #cbd5e1;
            height: 26px;
            text-align: center;
            vertical-align: middle;
            font-size: 10px;
            font-weight: bold;
        }
        .celda-vacia { background: #f8fafc; }
        .celda-finde { background: #f1f5f9; color: #94a3b8; font-weight: normal !important; }
        .celda-nolab { background: #fee2e2; color: #b91c1c; }
        .celda-hito { background: #d1fae5; color: #065f46; border: 1.5px solid #059669 !important; }
        .celda-act { background: #dbeafe; color: #1d4ed8; }
        .celda-efem { background: #ccfbf1; color: #0f766e; }

        .leyenda-bar {
            margin: 6px 0 12px 0;
            padding: 5px 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 7.8px;
            color: #334155;
        }
        .punto { display: inline-block; width: 8px; height: 8px; margin-right: 3px; vertical-align: middle; }

        .bloque-lista {
            margin-bottom: 10px;
            border: 1px solid #e2e8f0;
            padding: 8px 10px;
            background: #ffffff;
        }
        .bloque-titulo {
            font-size: 9.5px;
            font-weight: bold;
            color: #1e3a8a;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 3px;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .item-evento {
            margin-bottom: 3.5px;
            font-size: 8.6px;
            line-height: 1.35;
        }
        .dia-badge {
            display: inline-block;
            min-width: 20px;
            text-align: center;
            font-weight: bold;
            color: #ffffff;
            border-radius: 3px;
            padding: 1px 4px;
            margin-right: 5px;
            font-size: 8px;
        }
        .pie-pagina {
            margin-top: 10px;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7.5px;
            color: #64748b;
        }
    </style>
    @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
    {{-- PORTADA --}}
    <div class="salto">
        <table class="franja-tricolor">
            <tr>
                <td style="background: #facc15; width: 34%;"></td>
                <td style="background: #1d4ed8; width: 33%;"></td>
                <td style="background: #dc2626; width: 33%;"></td>
            </tr>
        </table>

        <div class="portada-box">
            @if ($logo_path)
                <div style="margin-bottom: 10px;">
                    <img src="{{ $logo_path }}" alt="Logo" style="width: 78px; height: auto;">
                </div>
            @endif
            <div class="portada-mppe">República Bolivariana de Venezuela · Ministerio del Poder Popular para la Educación</div>
            <div class="portada-plantel">{{ $institucion?->nombre ?? 'LICEO GENERAL JUAN GUILLERMO IRIBARREN' }}</div>
            @if ($institucion?->direccion)
                <div style="font-size: 9px; color: #475569; margin-top: 3px;">{{ $institucion->direccion }}</div>
            @endif

            <div class="portada-titulo">CALENDARIO ACADÉMICO</div>
            <div class="portada-anio">AÑO ESCOLAR {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}</div>

            <div style="font-size: 9.5px; color: #334155; margin-bottom: 16px;">
                Vigencia: del <strong>{{ $anio->inicio_anio_escolar->format('d/m/Y') }}</strong>
                al <strong>{{ $anio->cierre_anio_escolar->format('d/m/Y') }}</strong>
            </div>

            <table class="resumen-kpi">
                <tr>
                    <td style="width: 25%;">
                        <div class="kpi-num">{{ count($meses) }}</div>
                        <div class="kpi-txt">Meses escolares</div>
                    </td>
                    <td style="width: 25%;">
                        <div class="kpi-num">{{ $lapsos->count() }}</div>
                        <div class="kpi-txt">Momentos / Lapsos</div>
                    </td>
                    <td style="width: 25%;">
                        <div class="kpi-num" style="color: #b91c1c;">{{ $total_feriados }}</div>
                        <div class="kpi-txt">Feriados / No lab.</div>
                    </td>
                    <td style="width: 25%;">
                        <div class="kpi-num" style="color: #0f766e;">{{ $total_actividades + $total_efemerides }}</div>
                        <div class="kpi-txt">Actividades y Efem.</div>
                    </td>
                </tr>
            </table>

            @if ($lapsos->isNotEmpty())
                <table class="tabla-lapsos-portada">
                    <thead>
                        <tr>
                            <th>Momento / Lapso</th>
                            <th>Fecha de Inicio</th>
                            <th>Fecha de Cierre</th>
                            <th>Límite de Carga</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lapsos as $l)
                            <tr>
                                <td><strong>{{ $l->nombre }}</strong></td>
                                <td>{{ $l->fecha_inicio->format('d/m/Y') }}</td>
                                <td>{{ $l->fecha_fin->format('d/m/Y') }}</td>
                                <td>{{ $l->fecha_limite_carga?->format('d/m/Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div style="margin-top: 24px; font-size: 8.5px; color: #64748b;">
                Documento emitido el {{ $fecha_emision }} · Incluye feriados nacionales oficiales de Venezuela y programación institucional.
            </div>
        </div>
    </div>

    {{-- UNA PÁGINA POR MES --}}
    @foreach ($meses as $mes)
        <div class="{{ $loop->last ? '' : 'salto' }}">
            <table class="mes-topbar">
                <tr>
                    <td style="width: 68%; font-weight: bold; color: #1e3a8a; font-size: 9.5px;">
                        {{ mb_strtoupper($institucion?->nombre ?? 'LICEO GENERAL JUAN GUILLERMO IRIBARREN') }}
                    </td>
                    <td style="width: 32%; text-align: right; font-size: 9px; color: #b91c1c; font-weight: bold;">
                        CALENDARIO ESCOLAR {{ $anio->inicio_anio_escolar->format('Y') }}-{{ $anio->cierre_anio_escolar->format('Y') }}
                    </td>
                </tr>
            </table>

            <div class="mes-banner" style="background-color: {{ $mes['color_header'] }};">
                {{ $mes['nombre'] }} {{ $mes['anio'] }}
            </div>

            <table class="matriz-mes">
                <thead>
                    <tr>
                        <th style="width: 14.28%;">Lu</th>
                        <th style="width: 14.28%;">Ma</th>
                        <th style="width: 14.28%;">Mi</th>
                        <th style="width: 14.28%;">Ju</th>
                        <th style="width: 14.28%;">Vi</th>
                        <th style="width: 14.28%; color: #64748b;">Sá</th>
                        <th style="width: 14.28%; color: #64748b;">Do</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($mes['semanas'] as $sem)
                        <tr>
                            @for ($dow = 1; $dow <= 7; $dow++)
                                @php $celda = $sem[$dow] ?? null; @endphp
                                @if (! $celda)
                                    <td class="celda-vacia"></td>
                                @else
                                    @php
                                        $clase = '';
                                        if ($celda['no_laborable']) $clase = 'celda-nolab';
                                        elseif ($celda['hito_lapso']) $clase = 'celda-hito';
                                        elseif ($celda['actividad']) $clase = 'celda-act';
                                        elseif ($celda['efemeride']) $clase = 'celda-efem';
                                        elseif ($celda['es_finde']) $clase = 'celda-finde';
                                    @endphp
                                    <td class="{{ $clase }}">{{ $celda['numero'] }}</td>
                                @endif
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="leyenda-bar">
                <span class="punto" style="background: #b91c1c;"></span>Feriado / No laborable &nbsp;&nbsp;
                <span class="punto" style="background: #059669;"></span>Inicio / Cierre de Lapso &nbsp;&nbsp;
                <span class="punto" style="background: #1d4ed8;"></span>Actividad institucional &nbsp;&nbsp;
                <span class="punto" style="background: #0f766e;"></span>Efeméride
            </div>

            {{-- Bloque 1: Actividades y programación del mes --}}
            <div class="bloque-lista">
                <div class="bloque-titulo">Actividades y Programación del Mes</div>
                @forelse ($mes['actividades'] as $act)
                    <div class="item-evento">
                        <span class="dia-badge" style="background: {{ $act['color'] }};">{{ str_pad((string) $act['dia'], 2, '0', STR_PAD_LEFT) }}</span>
                        <strong>{{ $act['texto'] }}</strong>
                    </div>
                @empty
                    <div style="font-size: 8.5px; color: #64748b;">Actividades pedagógicas regulares según cronograma institucional.</div>
                @endforelse
            </div>

            {{-- Bloque 2: Feriados nacionales y efemérides del mes --}}
            <div class="bloque-lista">
                <div class="bloque-titulo" style="color: #991b1b;">Feriados Nacionales y Efemérides</div>
                @forelse ($mes['feriados_efemerides'] as $fe)
                    <div class="item-evento">
                        <span class="dia-badge" style="background: {{ $fe['no_laborable'] ? '#b91c1c' : '#0f766e' }};">
                            {{ str_pad((string) $fe['dia'], 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <span style="{{ $fe['no_laborable'] ? 'color: #991b1b; font-weight: bold;' : '' }}">
                            {{ $fe['texto'] }}
                        </span>
                        @if ($fe['no_laborable'])
                            <span style="font-size: 7.5px; color: #b91c1c;">(No laborable)</span>
                        @endif
                    </div>
                @empty
                    <div style="font-size: 8.5px; color: #64748b;">Sin feriados nacionales ni efemérides registradas en este mes.</div>
                @endforelse
            </div>

            <div class="pie-pagina">
                <table>
                    <tr>
                        <td style="width: 70%;">{{ $institucion?->nombre ?? 'Liceo General Juan Guillermo Iribarren' }}</td>
                        <td style="width: 30%; text-align: right;">{{ $mes['nombre'] }} {{ $mes['anio'] }} · Emitido {{ $fecha_emision }}</td>
                    </tr>
                </table>
            </div>
        </div>
    @endforeach
     @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
