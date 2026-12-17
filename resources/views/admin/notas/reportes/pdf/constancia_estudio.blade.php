<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Constancia de Estudios · {{ $estudiante_nombre }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 22mm 24mm 20mm 24mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 11.5px;
            color: #111827;
            line-height: 1.85;
            margin: 0;
            padding: 0;
        }
        table { border-collapse: collapse; width: 100%; }
        .encabezado {
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 10px;
            margin-bottom: 34px;
        }
        .mppe-izq {
            font-size: 9.5px;
            line-height: 1.35;
            color: #1f2937;
            border-left: 2px solid #1f2937;
            padding-left: 10px;
        }
        .titulo {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin: 10px 0 36px 0;
        }
        .parrafo {
            text-align: justify;
            margin-bottom: 24px;
            font-size: 11.5px;
        }
        .subrayado {
            font-weight: bold;
            text-decoration: underline;
        }
        .firma-bloque {
            margin-top: 85px;
            width: 55%;
            line-height: 1.45;
            font-size: 11px;
        }
        .linea-firma {
            border-top: 1px solid #1f2937;
            width: 220px;
            margin-bottom: 6px;
        }
        .pie-fijo {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            border-top: 2px solid #374151;
            padding-top: 6px;
            text-align: center;
            font-size: 8.5px;
            color: #374151;
            line-height: 1.4;
        }
    </style>
    @include('admin.notas.reportes.pdf._estilo_dinamico')
</head>
<body>
    @php
        $cfg = $cfgReporte ?? null;
        $varsConst = [
            'estudiante' => $estudiante_nombre,
            'cedula' => "{$estudiante_prefijo}.- {$estudiante_cedula}",
            'grado' => mb_strtolower($grado_nombre),
            'seccion' => $seccion_nombre,
            'anio_escolar' => $periodo_escolar,
            'director' => "Prof. {$director_nombre}",
            'cedula_director' => "{$director_prefijo}.- {$director_cedula}",
            'plantel' => $institucion?->nombre ?? 'Liceo General "Juan Guillermo Iribarren"',
            'ubicacion' => "{$ciudad}, Municipio {$municipio}, Estado {$estado}",
            'fecha' => "{$dia_expedicion} de {$mes_expedicion} de {$anio_expedicion}",
        ];
        $usaRedaccionCustom = $cfg && $cfg->exists && trim((string) $cfg->cuerpo_texto) !== '';
        $usaPieCustom = $cfg && $cfg->exists && trim((string) $cfg->pie_pagina) !== '';
    @endphp

    {{-- Encabezado institucional --}}
    <table class="encabezado">
        <tr>
            <td style="width: 14%; vertical-align: middle;">
                @if ($logo_path)
                    <img src="{{ $logo_path }}" alt="Logo" style="width: 56px; height: auto;">
                @endif
            </td>
            <td style="width: 62%; vertical-align: middle;">
                @if (! $cfg || $cfg->campoActivo('membrete_oficial'))
                    <div class="mppe-izq">
                        @if ($cfg && trim((string) $cfg->encabezado_superior) !== '')
                            {!! nl2br(e($cfg->encabezado_superior)) !!}<br>
                        @else
                            <strong>República Bolivariana de Venezuela</strong><br>
                            Ministerio del Poder Popular para la Educación<br>
                        @endif
                        {{ $institucion?->nombre ?? 'Liceo General "Juan Guillermo Iribarren"' }}
                    </div>
                @endif
            </td>
            <td style="width: 24%; text-align: right; vertical-align: middle; font-size: 8.5px; color: #4b5563;">
                @if ((! $cfg || $cfg->campoActivo('codigo_dea')) && $institucion?->codigo_plantel)
                    <div><strong>Cód. Plantel:</strong></div>
                    <div>{{ $institucion->codigo_plantel }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="titulo">{{ ($cfg && trim((string) $cfg->titulo) !== '') ? $cfg->titulo : 'CONSTANCIA DE ESTUDIOS' }}</div>

    @if ($usaRedaccionCustom && isset($cfgService))
        <p class="parrafo">{!! nl2br(e($cfgService->interpolar($cfg->cuerpo_texto, $varsConst))) !!}</p>
    @else
        <p class="parrafo">
            Quien suscribe, <strong>Prof. {{ $director_nombre }}</strong>, titular de la Cédula de Identidad N°
            <strong>{{ $director_prefijo }}.- {{ $director_cedula }}</strong>,
            <strong>{{ $director_cargo }} del {{ $institucion?->nombre ?? 'Liceo General "Juan Guillermo Iribarren"' }}</strong>,
            ubicada en el Municipio {{ $municipio }}, Estado {{ $estado }}; por medio de la presente, hace constar que
            el (la) estudiante (a): <span class="subrayado">{{ $estudiante_nombre }}</span>, titular de la Cédula de
            Identidad N° <span class="subrayado">{{ $estudiante_prefijo }}.- {{ $estudiante_cedula }}</span>, es estudiante
            regular de esta institución, cursando el <span class="subrayado">{{ mb_strtolower($grado_nombre) }}</span>,
            sección: <span class="subrayado">"{{ $seccion_nombre }}"</span> período escolar
            <strong>{{ $periodo_escolar }}</strong>.
        </p>
    @endif

    @if ($usaPieCustom && isset($cfgService))
        <p class="parrafo">{!! nl2br(e($cfgService->interpolar($cfg->pie_pagina, $varsConst))) !!}</p>
    @else
        <p class="parrafo">
            Constancia que se expide a solicitud de la parte interesada, en la Ciudad {{ $ciudad }} a los
            <span class="subrayado">{{ $dia_expedicion }}</span> días del mes de
            <span class="subrayado">{{ $mes_expedicion }}</span> de <strong>{{ $anio_expedicion }}</strong>.
        </p>
    @endif

    <div class="firma-bloque">
        <div class="linea-firma"></div>
        <div><strong>Prof. {{ $director_nombre }}</strong></div>
        <div><strong>{{ $director_prefijo }}. - {{ $director_cedula }}</strong></div>
        <div><strong>{{ ($cfg && trim((string) $cfg->firma_1) !== '') ? $cfg->firma_1 : $director_cargo }}</strong></div>
    </div>

    @if (! $cfg || $cfg->campoActivo('codigo_dea'))
        <div class="pie-fijo">
            <strong>{{ $institucion?->nombre ?? 'Liceo General "Juan Guillermo Iribarren"' }}</strong>
            @if ($institucion?->direccion)
                · Dirección: {{ $institucion->direccion }}
            @endif
            @if ($institucion?->telefono)
                <br>Telf.: {{ $institucion->telefono }}
            @endif
        </div>
    @endif
    @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
