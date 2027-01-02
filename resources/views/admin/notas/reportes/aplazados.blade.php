@extends('adminlte::page')

@section('title', 'Reporte de Estudiantes Aplazados')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .kpi-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.1rem 1.25rem; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04); }
        .kpi-label { font-size: 0.78rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-value { font-size: 1.75rem; font-weight: 700; color: #1e293b; margin-top: 0.25rem; }
        .filtros-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.9rem; align-items: end; }
        @media (max-width: 991px) { .filtros-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 575px) { .filtros-grid { grid-template-columns: 1fr; } }
        .barra-wrap { background: #e2e8f0; border-radius: 999px; height: 9px; overflow: hidden; min-width: 90px; }
        .barra-fill { height: 100%; border-radius: 999px; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-user-times"></i></div>
                <div>
                    <h1 class="title-main">Reporte de Estudiantes Aplazados</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Relación, cantidad y porcentaje de reprobados (&lt; {{ $datos['nota_aprobatoria'] ?? 10 }}) por sección, área y corte evaluativo
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.reportes_notas.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver a Boletines y Sábana
                </a>
                @if ($anio)
                    <a href="{{ route('admin.reportes_notas.aplazados_pdf', array_filter(['lapso_id' => $lapsoId, 'corte_id' => $corteId, 'seccion_id' => $seccionId, 'area_id' => $areaId])) }}"
                        target="_blank" class="btn btn-danger">
                        <i class="fas fa-file-pdf me-1"></i> Descargar Reporte PDF
                    </a>
                @endif
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        @if (! $anio || ! $datos)
            <div class="alert alert-info">No hay un año escolar seleccionado.</div>
        @else
            {{-- Filtros --}}
            <div class="card-modern mb-4">
                <div class="card-body-modern p-3">
                    <form method="GET" action="{{ route('admin.reportes_notas.aplazados') }}" class="filtros-grid">
                        <div>
                            <label for="ap_lapso" class="form-label-modern">Lapso:</label>
                            <select id="ap_lapso" name="lapso_id" class="form-control-modern w-100" onchange="document.getElementById('ap_corte').value=''; this.form.submit()">
                                <option value="">Todos los lapsos</option>
                                @foreach ($datos['lapsos'] as $lap)
                                    <option value="{{ $lap->id }}" @selected($lapsoId === $lap->id)>{{ $lap->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ap_corte" class="form-label-modern">Corte evaluativo:</label>
                            <select id="ap_corte" name="corte_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todos los cortes</option>
                                @foreach ($cortesDisponibles as $c)
                                    <option value="{{ $c->id }}" @selected($corteId === $c->id)>
                                        Lapso {{ $c->lapso?->numero ?? '?' }} · Corte {{ $c->numero }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ap_seccion" class="form-label-modern">Año y Sección:</label>
                            <select id="ap_seccion" name="seccion_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todas las secciones</option>
                                @foreach ($secciones as $sec)
                                    <option value="{{ $sec->id }}" @selected($seccionId === $sec->id)>
                                        {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ap_area" class="form-label-modern">Área de Formación:</label>
                            <select id="ap_area" name="area_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todas las áreas</option>
                                @foreach ($areas as $a)
                                    <option value="{{ $a->id }}" @selected($areaId === $a->id)>{{ $a->nombre_area_formacion }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            {{-- KPIs --}}
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Notas Aplazadas</div>
                    <div class="kpi-value text-danger">{{ $datos['kpis']['total_aplazados'] }}</div>
                    <small class="text-muted">De {{ $datos['kpis']['total_evaluaciones'] }} notas de corte evaluadas</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">% Aplazamiento Global</div>
                    <div class="kpi-value {{ $datos['kpis']['porcentaje_global'] >= 30 ? 'text-danger' : 'text-warning' }}">
                        {{ number_format($datos['kpis']['porcentaje_global'], 2, ',', '.') }}%
                    </div>
                    <small class="text-muted">Nota mínima aprobatoria: {{ $datos['nota_aprobatoria'] }}</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Estudiantes Únicos Aplazados</div>
                    <div class="kpi-value text-primary">{{ $datos['kpis']['estudiantes_unicos'] }}</div>
                    <small class="text-muted">Con al menos 1 corte reprobado</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Área / Corte Más Crítico</div>
                    <div class="kpi-value" style="font-size: 1.05rem;">
                        @if ($datos['kpis']['area_critica'])
                            {{ $datos['kpis']['area_critica']['area_nombre'] }}
                            <span class="text-danger">({{ number_format($datos['kpis']['area_critica']['porcentaje_aplazados'], 1, ',', '.') }}%)</span>
                        @else
                            <span class="text-success">Sin aplazados</span>
                        @endif
                    </div>
                    <small class="text-muted">
                        {{ $datos['kpis']['area_critica'] ? ($datos['kpis']['area_critica']['seccion_etiqueta'] . ' · ' . $datos['kpis']['area_critica']['periodo_etiqueta']) : 'Todos aprobados' }}
                    </small>
                </div>
            </div>

            {{-- Tabla 1: Resumen estadístico por Sección, Área y Corte --}}
            <div class="card-modern mb-4">
                <div class="card-header-modern">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-chart-pie"></i></div>
                        <div>
                            <h3 class="mb-0">1. Cantidad y Porcentaje de Aplazados por Sección, Área y Corte</h3>
                            <p class="mb-0 text-muted">Ordenado de mayor a menor índice de aplazamiento</p>
                        </div>
                    </div>
                </div>
                <div class="card-body-modern">
                    <div class="table-wrapper">
                        <table class="table-modern table-ajustada">
                            <thead>
                                <tr>
                                    <th>Sección</th>
                                    <th>Área de Formación</th>
                                    <th>Docente</th>
                                    <th style="text-align: center">Lapso / Corte</th>
                                    <th style="text-align: center">Evaluados</th>
                                    <th style="text-align: center">Aplazados</th>
                                    <th style="width: 190px">% Aplazados</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($datos['resumen'] as $r)
                                    @php
                                        $colorB = $r['porcentaje_aplazados'] >= 30 ? '#ef4444' : '#f59e0b';
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $r['seccion_etiqueta'] }}</strong></td>
                                        <td>{{ $r['area_nombre'] }}</td>
                                        <td>{{ $r['docente'] }}</td>
                                        <td style="text-align: center"><strong>{{ $r['periodo_etiqueta'] }}</strong></td>
                                        <td style="text-align: center">{{ $r['evaluados'] }}</td>
                                        <td style="text-align: center"><strong class="text-danger">{{ $r['aplazados'] }}</strong></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="barra-wrap flex-grow-1">
                                                    <div class="barra-fill" style="width: {{ min(100, $r['porcentaje_aplazados']) }}%; background: {{ $colorB }};"></div>
                                                </div>
                                                <small class="fw-bold text-danger">{{ number_format($r['porcentaje_aplazados'], 1, ',', '.') }}%</small>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <div class="empty-icon"><i class="fas fa-check-circle"></i></div>
                                                <h4>No se registran estudiantes aplazados con los filtros seleccionados</h4>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Tabla 2: Relación nominal de estudiantes aplazados --}}
            <div class="card-modern">
                <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-list-alt"></i></div>
                        <div>
                            <h3 class="mb-0">2. Relación Nominal de Estudiantes Aplazados por Corte</h3>
                            <p class="mb-0 text-muted">Detalle exacto de cada estudiante y el corte evaluativo donde reprobó</p>
                        </div>
                    </div>
                    <div style="min-width: 250px;">
                        <input type="search" id="buscarAplazado" class="form-control form-control-sm"
                            placeholder="Buscar estudiante, cédula, área o corte...">
                    </div>
                </div>
                <div class="card-body-modern">
                    <div class="table-wrapper">
                        <table class="table-modern table-ajustada">
                            <thead>
                                <tr>
                                    <th>Cédula</th>
                                    <th>Estudiante</th>
                                    <th>Sección</th>
                                    <th>Área de Formación</th>
                                    <th style="text-align: center">Lapso / Corte</th>
                                    <th style="text-align: center">Nota Corte</th>
                                    <th style="text-align: center">Art. 112</th>
                                    <th style="text-align: center">Def. Corte</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $detalleWeb = $datos['detalle']->take(300); @endphp
                                @forelse ($detalleWeb as $d)
                                    <tr class="fila-aplazado" data-texto="{{ strtolower($d['cedula'] . ' ' . $d['estudiante'] . ' ' . $d['seccion'] . ' ' . $d['area'] . ' ' . $d['periodo']) }}">
                                        <td>{{ $d['cedula'] }}</td>
                                        <td><strong>{{ $d['estudiante'] }}</strong></td>
                                        <td>{{ $d['seccion'] }}</td>
                                        <td>{{ $d['area'] }}</td>
                                        <td style="text-align: center"><strong>{{ $d['periodo'] }}</strong></td>
                                        <td style="text-align: center">{{ str_pad((string) $d['nota_corte'], 2, '0', STR_PAD_LEFT) }}</td>
                                        <td style="text-align: center">{{ $d['nota_art_112'] !== null ? str_pad((string) $d['nota_art_112'], 2, '0', STR_PAD_LEFT) : '—' }}</td>
                                        <td style="text-align: center"><strong class="text-danger">{{ str_pad((string) $d['nota_efectiva'], 2, '0', STR_PAD_LEFT) }}</strong></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">Sin estudiantes aplazados registrados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($datos['detalle']->count() > 300)
                        <div class="alert alert-info small mt-3 mb-0">
                            <i class="fas fa-filter me-1"></i>
                            Mostrando los primeros <strong>300</strong> registros de <strong>{{ $datos['detalle']->count() }}</strong> aplazados totales para mantener la carga instantánea. Usa los filtros de <strong>Lapso, Corte, Sección o Área</strong> arriba para ver el listado completo de un grupo específico.
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buscador = document.getElementById('buscarAplazado');
            buscador?.addEventListener('input', () => {
                const q = buscador.value.trim().toLowerCase();
                document.querySelectorAll('tr.fila-aplazado').forEach((tr) => {
                    tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                });
            });
        });
    </script>
@stop
