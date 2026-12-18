<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Estudiantes en Reparación y Áreas Pendientes</title>
    <style>
        @page { size: letter landscape; margin: 11mm 12mm; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 8.5px; color: #111827; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .sin-borde td { border: none; }
        .banner { border-bottom: 2.5px solid #1e3a8a; padding-bottom: 5px; margin-bottom: 8px; }
        .plantel { font-size: 11px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; }
        .sub { font-size: 8px; color: #4b5563; }
        .titulo { text-align: center; font-size: 12px; font-weight: bold; text-transform: uppercase; color: #0f172a; margin: 6px 0 8px 0; }
        .sec-titulo { font-size: 9.5px; font-weight: bold; color: #1e3a8a; border-left: 3.5px solid #1e3a8a; padding-left: 6px; margin: 10px 0 5px 0; text-transform: uppercase; }
        .tabla thead { display: table-header-group; }
        .tabla th, .tabla td { border: 1px solid #cbd5e1; padding: 3.5px 5px; font-size: 8px; }
        .tabla th { background: #1e3a8a; color: #ffffff; text-align: center; }
        .tabla tr:nth-child(even) td { background: #f8fafc; }
        .izq { text-align: left !important; }
        .cen { text-align: center !important; }
        .ok { color: #065f46; font-weight: bold; }
        .bad { color: #991b1b; font-weight: bold; }
        .pie { margin-top: 12px; font-size: 7.5px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 4px; }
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
                <div class="sub">Año Escolar: <strong>{{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}</strong> · Nota aprobatoria: <strong>{{ $nota_aprobatoria }}</strong></div>
            </td>
            <td style="width: 22%; text-align: right; font-size: 8px; color: #374151;">
                <div><strong>Fecha de emisión:</strong></div>
                <div>{{ $fecha_emision }}</div>
            </td>
        </tr>
    </table>

    <div class="titulo">Listado de Estudiantes en Reparación y Áreas de Formación Pendientes</div>

    <div class="sec-titulo">1. Estudiantes Convocados / Evaluados en Proceso de Reparación ({{ $reparaciones->count() }})</div>
    <table class="tabla">
        <thead>
            <tr>
                <th style="width: 26px;">N°</th>
                <th style="width: 72px;">Cédula</th>
                <th class="izq">Apellidos y Nombres</th>
                <th style="width: 85px;">Año / Sección</th>
                <th class="izq">Área de Formación</th>
                <th style="width: 55px;">Def. Previa</th>
                <th style="width: 60px;">Reparación</th>
                <th style="width: 110px;">Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reparaciones as $i => $rep)
                @php
                    $p = $rep->inscripcion?->alumno?->persona;
                    $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ', ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? ''));
                    $prev = $rep->es_cualitativa ? ($rep->literal_previo ?? '—') : ($rep->nota_definitiva_previa !== null ? str_pad((string) $rep->nota_definitiva_previa, 2, '0', STR_PAD_LEFT) : '—');
                    $resVal = match ($rep->estado) {
                        'no_presento' => 'NP',
                        'convocado' => 'Pendiente',
                        default => $rep->es_cualitativa ? ($rep->literal_reparacion ?? '—') : ($rep->nota_reparacion !== null ? str_pad((string) $rep->nota_reparacion, 2, '0', STR_PAD_LEFT) : '—'),
                    };
                @endphp
                <tr>
                    <td class="cen">{{ $i + 1 }}</td>
                    <td class="cen">{{ $p?->numero_documento ?? '—' }}</td>
                    <td class="izq"><strong>{{ $nom }}</strong></td>
                    <td class="cen">{{ $rep->inscripcion?->grado?->nombre_grado }} {{ $rep->inscripcion?->seccion?->nombre }}</td>
                    <td class="izq">{{ $rep->areaFormacion?->nombre_area_formacion ?? '—' }}</td>
                    <td class="cen bad">{{ $prev }}</td>
                    <td class="cen {{ $rep->estado === 'aprobada' ? 'ok' : '' }}">{{ $resVal }}</td>
                    <td class="cen">{{ $rep->etiquetaEstado() }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="cen">No hay estudiantes convocados a reparación.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sec-titulo">2. Estudiantes con Áreas de Formación Pendientes de Años Anteriores ({{ $pendientes->count() }})</div>
    <table class="tabla">
        <thead>
            <tr>
                <th style="width: 26px;">N°</th>
                <th style="width: 72px;">Cédula</th>
                <th class="izq">Apellidos y Nombres</th>
                <th style="width: 85px;">Año Actual</th>
                <th class="izq">Área Pendiente</th>
                <th style="width: 75px;">Grado Origen</th>
                @for ($m = 1; $m <= $max_momentos; $m++)
                    <th style="width: 40px;">{{ $m }}° M</th>
                @endfor
                <th style="width: 75px;">Estatus</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pendientes as $i => $mp)
                @php
                    $p = $mp['inscripcion']?->alumno?->persona;
                    $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ', ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? ''));
                @endphp
                <tr>
                    <td class="cen">{{ $i + 1 }}</td>
                    <td class="cen">{{ $p?->numero_documento ?? '—' }}</td>
                    <td class="izq"><strong>{{ $nom }}</strong></td>
                    <td class="cen">{{ $mp['inscripcion']?->grado?->nombre_grado }} {{ $mp['inscripcion']?->seccion?->nombre }}</td>
                    <td class="izq"><strong>{{ $mp['area'] }}</strong></td>
                    <td class="cen">{{ $mp['grado_origen'] }}</td>
                    @for ($m = 1; $m <= $max_momentos; $m++)
                        <td class="cen"><strong>{{ $mp['momentos'][$m] ?? '—' }}</strong></td>
                    @endfor
                    <td class="cen {{ $mp['estado'] === 'Aprobada' ? 'ok' : ($mp['estado'] === 'Reprobada' ? 'bad' : '') }}">
                        {{ $mp['estado'] }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ 7 + $max_momentos }}" class="cen">No hay estudiantes cursando materias pendientes.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pie">
        Nota: En áreas pendientes, el asterisco (*) indica que el estudiante aprobó en una oportunidad anterior. Emitido el {{ $fecha_emision }}.
    </div>
    @include('admin.notas.reportes.pdf._extras_pie')
</body>
</html>
