@extends('adminlte::page')

@section('title', 'Reporte Estadístico de Promedios Académicos')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <style>
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .kpi-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.15rem 1.25rem; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04); }
        .kpi-label { font-size: 0.8rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-value { font-size: 1.85rem; font-weight: 700; color: #1e293b; margin-top: 0.25rem; }
        .barra-wrap { background: #e2e8f0; border-radius: 999px; height: 10px; overflow: hidden; min-width: 110px; }
        .barra-fill { height: 100%; border-radius: 999px; }
        .filtros-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; align-items: end; }
        @media (max-width: 767px) { .filtros-grid { grid-template-columns: 1fr; } }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-chart-bar"></i></div>
                <div>
                    <h1 class="title-main">Reporte Estadístico de Promedios Académicos</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Rendimiento consolidado por Sección y Área de Formación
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
                    <a href="{{ route('admin.reportes_notas.estadistica_pdf', ['anio_escolar_id' => $anio->id, 'lapso' => $hastaLapso, 'seccion_id' => $seccionId]) }}"
                        target="_blank" class="btn btn-danger">
                        <i class="fas fa-file-pdf me-1"></i> Exportar Reporte PDF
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
                    <form method="GET" action="{{ route('admin.reportes_notas.estadistica') }}" class="filtros-grid">
                        <div>
                            <label for="filtro_anio_est" class="form-label-modern">Año Escolar:</label>
                            <select id="filtro_anio_est" name="anio_escolar_id" class="form-control-modern w-100"
                                onchange="document.getElementById('filtro_seccion_est').value=''; document.getElementById('filtro_lapso_est').disabled=true; this.form.submit()">
                                @foreach ($anios as $anOpt)
                                    <option value="{{ $anOpt->id }}" @selected($anio->id === $anOpt->id)>
                                        {{ $anOpt->inicio_anio_escolar->format('Y') }} - {{ $anOpt->cierre_anio_escolar->format('Y') }}
                                        ({{ $anOpt->status }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filtro_seccion_est" class="form-label-modern">Filtrar por Año y Sección</label>
                            <select id="filtro_seccion_est" name="seccion_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todas las secciones del año</option>
                                @foreach ($secciones as $sec)
                                    <option value="{{ $sec->id }}" @selected($seccionId === $sec->id)>
                                        {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filtro_lapso_est" class="form-label-modern">Lapso:</label>
                            <select id="filtro_lapso_est" name="lapso" class="form-control-modern w-100" onchange="this.form.submit()">
                                @foreach ([1 => 'Lapso 1', 2 => 'Lapso 2', 3 => 'Lapso 3 (Final)'] as $numL => $etiqL)
                                    @php $tieneDatosL = in_array($numL, $lapsosConDatos ?? [], true); @endphp
                                    <option value="{{ $numL }}" @selected($hastaLapso === $numL)>
                                        {{ $etiqL }} {{ $tieneDatosL ? '· Con datos oficiales' : '· Sin cierre aún' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            @if (empty($lapsosConDatos))
                <div class="alert alert-warning mb-4">
                    <i class="fas fa-info-circle me-1"></i>
                    El año escolar <strong>{{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}</strong>
                    aún no tiene notas oficiales congeladas por Cierre de Lapso. Puedes cerrar un lapso o cambiar el filtro de <strong>Año Escolar</strong> arriba (por ejemplo a <strong>2025 - 2026</strong>) para consultar promedios cerrados.
                </div>
            @endif

            {{-- Tarjetas KPI --}}
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Promedio General</div>
                    <div class="kpi-value text-primary">{{ number_format($datos['promedio_institucional'], 2, ',', '.') }}</div>
                    <small class="text-muted">Escala 1 a 20 (aprueba con {{ $datos['nota_aprobatoria'] }})</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Estudiantes Evaluados</div>
                    <div class="kpi-value">{{ $datos['total_estudiantes'] }}</div>
                    <small class="text-muted">En {{ $datos['por_seccion']->count() }} sección(es) con notas oficiales</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Índice de Aprobación</div>
                    <div class="kpi-value {{ $datos['pct_aprobacion_global'] >= 70 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($datos['pct_aprobacion_global'], 2, ',', '.') }}%
                    </div>
                    <small class="text-muted">{{ $datos['total_aprobados'] }} de {{ $datos['total_estudiantes'] }} aprobados</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Áreas Numéricas Analizadas</div>
                    <div class="kpi-value">{{ $datos['por_area']->count() }}</div>
                    <small class="text-muted">Excluye literales y grupos estables</small>
                </div>
            </div>

            {{-- Tabla 1: Rendimiento por Sección --}}
            <div class="card-modern mb-4">
                <div class="card-header-modern">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-users"></i></div>
                        <div>
                            <h3 class="mb-0">Rendimiento Académico por Sección</h3>
                            <p class="mb-0 text-muted">Promedio de la sección, aprobación y rango de calificaciones</p>
                        </div>
                    </div>
                </div>
                <div class="card-body-modern">
                    <div class="table-wrapper">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Año y Sección</th>
                                    <th style="text-align: center">Estudiantes</th>
                                    <th style="text-align: center">Prom. Lapso</th>
                                    <th style="text-align: center">Prom. Sección</th>
                                    <th style="text-align: center">Mín / Máx</th>
                                    <th style="text-align: center">Aprob. / Reprob.</th>
                                    <th style="width: 190px">% Aprobación</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($datos['por_seccion'] as $s)
                                    @php
                                        $colorBarra = $s['pct_aprobados'] >= 70 ? '#10b981' : ($s['pct_aprobados'] >= 50 ? '#f59e0b' : '#ef4444');
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $s['etiqueta'] }}</strong></td>
                                        <td style="text-align: center">{{ $s['estudiantes'] }}</td>
                                        <td style="text-align: center">{{ number_format($s['promedio_lapso'], 2, ',', '.') }}</td>
                                        <td style="text-align: center"><strong class="text-primary">{{ number_format($s['promedio_final'], 2, ',', '.') }}</strong></td>
                                        <td style="text-align: center">
                                            {{ number_format($s['min_promedio'], 2, ',', '.') }} / {{ number_format($s['max_promedio'], 2, ',', '.') }}
                                        </td>
                                        <td style="text-align: center">
                                            <span class="text-success fw-bold">{{ $s['aprobados'] }}</span> /
                                            <span class="text-danger fw-bold">{{ $s['reprobados'] }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="barra-wrap flex-grow-1">
                                                    <div class="barra-fill" style="width: {{ min(100, $s['pct_aprobados']) }}%; background: {{ $colorBarra }};"></div>
                                                </div>
                                                <small class="fw-bold">{{ number_format($s['pct_aprobados'], 1, ',', '.') }}%</small>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <div class="empty-icon"><i class="fas fa-chart-bar"></i></div>
                                                <h4>Sin datos estadísticos todavía</h4>
                                                <p>Los promedios estadísticos se calculan a partir de las notas oficiales congeladas al cerrar lapsos.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Tabla 2: Rendimiento por Área de Formación --}}
            <div class="card-modern">
                <div class="card-header-modern">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-book"></i></div>
                        <div>
                            <h3 class="mb-0">Rendimiento Académico por Área de Formación</h3>
                            <p class="mb-0 text-muted">Comparativa de promedios por materia (desglosado por sección y área)</p>
                        </div>
                    </div>
                </div>
                <div class="card-body-modern">
                    @php
                        $mostrarColEstArea = collect($datos['detalle_seccion_area'])->pluck('estudiantes')->unique()->count() > 1;
                    @endphp
                    <div class="table-wrapper">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Sección</th>
                                    <th>Área de Formación</th>
                                    @if ($mostrarColEstArea)
                                        <th style="text-align: center">Estudiantes</th>
                                    @endif
                                    <th style="text-align: center">Prom. Lapso</th>
                                    <th style="text-align: center">Prom. Final</th>
                                    <th style="width: 190px">Desempeño (sobre 20)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($datos['detalle_seccion_area'] as $da)
                                    @php
                                        $pct20 = min(100, round(($da['promedio_final'] / 20) * 100, 1));
                                        $colorArea = $da['promedio_final'] >= $datos['nota_aprobatoria'] ? '#4a6fc1' : '#ef4444';
                                    @endphp
                                    <tr>
                                        <td>{{ $da['seccion'] }}</td>
                                        <td><strong>{{ $da['area_nombre'] }}</strong></td>
                                        @if ($mostrarColEstArea)
                                            <td style="text-align: center">{{ $da['estudiantes'] }}</td>
                                        @endif
                                        <td style="text-align: center">{{ number_format($da['promedio_lapso'], 2, ',', '.') }}</td>
                                        <td style="text-align: center"><strong class="text-primary">{{ number_format($da['promedio_final'], 2, ',', '.') }}</strong></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="barra-wrap flex-grow-1">
                                                    <div class="barra-fill" style="width: {{ $pct20 }}%; background: {{ $colorArea }};"></div>
                                                </div>
                                                <small class="fw-bold">{{ number_format($da['promedio_final'], 2, ',', '.') }}</small>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $mostrarColEstArea ? 6 : 5 }}">
                                            <div class="empty-state">
                                                <h4>Sin áreas evaluadas todavía</h4>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@stop
