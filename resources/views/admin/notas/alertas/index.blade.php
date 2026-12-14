@extends('adminlte::page')

@section('title', 'Alertas de Rendimiento')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <style>
        .badge-tipo { padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.76rem; font-weight: 600; display: inline-block; }
        .badge-seccion { background: #fee2e2; color: #991b1b; }
        .badge-individual { background: #fef3c7; color: #92400e; }
        .resumen-bar { display: flex; flex-wrap: wrap; gap: 1.25rem; padding: 0.9rem 1.25rem; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 1.25rem; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-exclamation-triangle"></i></div>
                <div>
                    <h1 class="title-main">Alertas de Rendimiento (Solo Consulta)</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            @if ($config)
                                · Alerta grupal: &ge; <strong>{{ rtrim(rtrim(number_format((float) $config->porcentaje_alerta_reprobados, 2, '.', ''), '0'), '.') }}%</strong> reprobados en un corte
                                · Alerta individual: <strong>&ge; 2 cortes</strong> reprobados (&lt; {{ $config->nota_aprobatoria }})
                            @endif
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        <div class="alert alert-info">
            <i class="fas fa-eye me-1"></i>
            <strong>Pantalla de solo consulta:</strong> las alertas se generan y actualizan automáticamente al cargar las notas de corte; no son editables manualmente.
        </div>

        <div class="resumen-bar">
            <div><i class="fas fa-users text-danger me-1"></i> Por sección / corte (&ge; {{ $config ? rtrim(rtrim(number_format((float) $config->porcentaje_alerta_reprobados, 2, '.', ''), '0'), '.') : 30 }}%): <strong>{{ $totalSeccion }}</strong></div>
            <div><i class="fas fa-user-clock text-warning me-1"></i> Individuales (&ge; 2 cortes reprobados): <strong>{{ $totalIndividuales }}</strong></div>
            <div><i class="fas fa-list me-1"></i> Total de alertas: <strong>{{ $alertas->count() }}</strong></div>
        </div>

        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-chart-line"></i></div>
                    <div>
                        <h3 class="mb-0">Alertas detectadas en el año escolar</h3>
                        <p class="mb-0 text-muted">Sección/corte con alto índice de reprobados y estudiantes con 2 o más cortes reprobados</p>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <select id="filtroTipoAlerta" class="form-select form-select-sm" style="width: 220px;">
                        <option value="">Todos los tipos</option>
                        <option value="seccion_corte">Sección / Corte (grupal)</option>
                        <option value="estudiante_cortes">Estudiante (&ge; 2 cortes)</option>
                    </select>
                    <input type="search" id="buscarAlerta" class="form-control form-control-sm" style="min-width: 240px;"
                        placeholder="Buscar por estudiante, docente, área, sección...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th style="text-align: center">Tipo</th>
                                <th>Área / Sección</th>
                                <th>Docente</th>
                                <th>Afectado / Alcance</th>
                                <th style="text-align: center">Lapso / Corte</th>
                                <th style="text-align: center">Indicador</th>
                                <th>Detalle</th>
                                <th style="text-align: center">Fecha detección</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($alertas as $alerta)
                                @php
                                    $carga = $alerta->cargaAcademica;
                                    $area = $carga?->areaFormacion
                                        ? $carga->areaFormacion->nombre_area_formacion . ' · ' . ($carga->gradoSeccion?->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion?->seccion?->nombre ?? '')
                                        : 'Grupo: ' . ($carga?->grupoEstable?->nombre_grupo_estable ?? '—');
                                    $docente = $carga?->docente?->nombre_completo ?? '—';
                                    $esSeccion = $alerta->tipo === \App\Models\AlertaRendimiento::TIPO_SECCION_CORTE;

                                    $personaEst = $alerta->inscripcion?->alumno?->persona;
                                    $afectado = $esSeccion
                                        ? 'Toda la sección'
                                        : trim(($personaEst?->primer_apellido ?? '') . ' ' . ($personaEst?->primer_nombre ?? '')) . ' (' . ($personaEst?->numero_documento ?? '—') . ')';

                                    $periodo = $esSeccion
                                        ? 'Lapso ' . ($alerta->lapso?->numero ?? '?') . ' / Corte ' . ($alerta->corte?->numero ?? '?')
                                        : 'Lapso ' . ($alerta->lapso?->numero ?? '?');
                                @endphp
                                <tr class="fila-alerta"
                                    data-tipo="{{ $alerta->tipo }}"
                                    data-texto="{{ strtolower($area . ' ' . $docente . ' ' . $afectado . ' ' . $periodo . ' ' . ($alerta->detalle ?? '')) }}">
                                    <td style="text-align: center">
                                        @if ($esSeccion)
                                            <span class="badge-tipo badge-seccion">Sección / Corte</span>
                                        @else
                                            <span class="badge-tipo badge-individual">Estudiante</span>
                                        @endif
                                    </td>
                                    <td><strong>{{ $area }}</strong></td>
                                    <td>{{ $docente }}</td>
                                    <td>{{ $afectado }}</td>
                                    <td style="text-align: center"><strong>{{ $periodo }}</strong></td>
                                    <td style="text-align: center">
                                        @if ($esSeccion)
                                            <strong class="text-danger">{{ number_format((float) $alerta->porcentaje_reprobados, 2) }}% reprob.</strong>
                                        @else
                                            <strong class="text-danger">{{ $alerta->cortes_reprobados }} cortes reprob.</strong>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $alerta->detalle ?? '—' }}</td>
                                    <td style="text-align: center">{{ $alerta->fecha_alerta?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-check-circle"></i></div>
                                            <h4>No hay alertas de rendimiento registradas</h4>
                                            <p>Las alertas aparecerán automáticamente si una sección alcanza el umbral de reprobados en un corte o si un estudiante reprueba 2 o más cortes.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buscador = document.getElementById('buscarAlerta');
            const filtroTipo = document.getElementById('filtroTipoAlerta');

            function aplicarFiltros() {
                const q = (buscador?.value || '').trim().toLowerCase();
                const tipo = filtroTipo?.value || '';
                document.querySelectorAll('tr.fila-alerta').forEach((tr) => {
                    const okTexto = tr.dataset.texto.includes(q);
                    const okTipo = !tipo || tr.dataset.tipo === tipo;
                    tr.style.display = okTexto && okTipo ? '' : 'none';
                });
            }

            buscador?.addEventListener('input', aplicarFiltros);
            filtroTipo?.addEventListener('change', aplicarFiltros);
        });
    </script>
@stop
