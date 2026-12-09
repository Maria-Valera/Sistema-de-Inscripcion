@extends('adminlte::page')

@section('title', 'Alertas de Rendimiento')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <style>
        .badge-estado { padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.78rem; font-weight: 600; }
        .badge-pendiente { background: #fee2e2; color: #991b1b; }
        .badge-atendida { background: #d1fae5; color: #065f46; }
        .resumen-bar { display: flex; flex-wrap: wrap; gap: 1rem; padding: 0.9rem 1.25rem; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 1.25rem; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-exclamation-triangle"></i></div>
                <div>
                    <h1 class="title-main">Alertas de Rendimiento (RF-09)</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            @if ($config)
                                · Umbral configurado: <strong>{{ rtrim(rtrim(number_format((float) $config->porcentaje_alerta_reprobados, 2, '.', ''), '0'), '.') }}%</strong> de reprobados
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
        @include('admin.lapsos._mensajes')

        <div class="resumen-bar">
            <div><i class="fas fa-bell text-danger me-1"></i> Pendientes: <strong>{{ $pendientes }}</strong></div>
            <div><i class="fas fa-check-circle text-success me-1"></i> Atendidas: <strong>{{ $atendidas }}</strong></div>
            <div><i class="fas fa-list me-1"></i> Total: <strong>{{ $alertas->count() }}</strong></div>
        </div>

        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-chart-line"></i></div>
                    <div>
                        <h3 class="mb-0">Evaluaciones con alto índice de reprobados</h3>
                        <p class="mb-0 text-muted">Una alerta por evaluación cuando supera el umbral configurado</p>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <select id="filtroEstadoAlerta" class="form-select form-select-sm" style="width: 160px;">
                        <option value="">Todos los estados</option>
                        <option value="pendiente">Pendientes</option>
                        <option value="atendida">Atendidas</option>
                    </select>
                    <input type="search" id="buscarAlerta" class="form-control form-control-sm" style="min-width: 240px;"
                        placeholder="Buscar por docente, área o evaluación...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Evaluación</th>
                                <th>Área / Sección</th>
                                <th>Docente</th>
                                <th style="text-align: center">Lapso / Corte</th>
                                <th style="text-align: center">% Reprobados</th>
                                <th style="text-align: center">Fecha alerta</th>
                                <th style="text-align: center">Estado</th>
                                <th style="text-align: center; width: 140px">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($alertas as $alerta)
                                @php
                                    $eval = $alerta->evaluacion;
                                    $carga = $eval?->cargaAcademica;
                                    $area = $carga?->areaFormacion
                                        ? $carga->areaFormacion->nombre_area_formacion . ' · ' . ($carga->gradoSeccion?->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion?->seccion?->nombre ?? '')
                                        : 'Grupo: ' . ($carga?->grupoEstable?->nombre_grupo_estable ?? '—');
                                    $docente = $carga?->docente?->nombre_completo ?? '—';
                                    $estadoStr = $alerta->atendida ? 'atendida' : 'pendiente';
                                @endphp
                                <tr class="fila-alerta"
                                    data-estado="{{ $estadoStr }}"
                                    data-texto="{{ strtolower(($eval?->nombre ?? '') . ' ' . $area . ' ' . $docente) }}">
                                    <td><strong>{{ $eval?->nombre ?? '—' }}</strong></td>
                                    <td>{{ $area }}</td>
                                    <td>{{ $docente }}</td>
                                    <td style="text-align: center">
                                        {{ $eval?->corte?->lapso?->nombre }} / {{ $eval?->corte?->nombre }}
                                    </td>
                                    <td style="text-align: center">
                                        <strong class="text-danger">{{ number_format((float) $alerta->porcentaje_reprobados, 2) }}%</strong>
                                    </td>
                                    <td style="text-align: center">{{ $alerta->fecha_alerta?->format('d/m/Y H:i') }}</td>
                                    <td style="text-align: center">
                                        <span class="badge-estado badge-{{ $estadoStr }}">
                                            {{ $alerta->atendida ? 'Atendida' : 'Pendiente' }}
                                        </span>
                                        @if ($alerta->atendida && $alerta->atendidaPor)
                                            <div class="small text-muted mt-1">{{ $alerta->atendidaPor->name }}</div>
                                        @endif
                                    </td>
                                    <td style="text-align: center">
                                        <div class="action-buttons">
                                            @if ($eval)
                                                @can('calificaciones.ver')
                                                    <a href="{{ route('admin.calificaciones.index', $eval) }}"
                                                        class="action-btn btn-view" title="Ver notas de la evaluación">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                @endcan
                                            @endif
                                            @can('alertas_rendimiento.gestionar')
                                                @if (! $alerta->atendida && \App\Support\AnioEscolarSeleccionado::esActual())
                                                    <button class="action-btn btn-edit" data-bs-toggle="modal"
                                                        data-bs-target="#atenderAlerta{{ $alerta->id }}" title="Marcar como atendida">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-check-circle"></i></div>
                                            <h4>No hay alertas de rendimiento registradas</h4>
                                            <p>Las alertas aparecerán automáticamente cuando una evaluación alcance el umbral de reprobados.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @can('alertas_rendimiento.gestionar')
                @if (\App\Support\AnioEscolarSeleccionado::esActual())
                    @foreach ($alertas as $alerta)
                        @if (! $alerta->atendida)
                            @include('admin.notas.alertas.modales.atenderModal')
                        @endif
                    @endforeach
                @endif
            @endcan
        </div>
    </div>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buscador = document.getElementById('buscarAlerta');
            const filtroEstado = document.getElementById('filtroEstadoAlerta');

            function aplicarFiltros() {
                const q = (buscador?.value || '').trim().toLowerCase();
                const est = filtroEstado?.value || '';
                document.querySelectorAll('tr.fila-alerta').forEach((tr) => {
                    const okTexto = tr.dataset.texto.includes(q);
                    const okEstado = !est || tr.dataset.estado === est;
                    tr.style.display = okTexto && okEstado ? '' : 'none';
                });
            }

            buscador?.addEventListener('input', aplicarFiltros);
            filtroEstado?.addEventListener('change', aplicarFiltros);
        });
    </script>
@stop
