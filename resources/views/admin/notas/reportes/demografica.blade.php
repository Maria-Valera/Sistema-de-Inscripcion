@extends('adminlte::page')

@section('title', 'Estadística Demográfica · Edad, Sexo y Nacionalidad')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <style>
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 0.9rem; margin-bottom: 1.25rem; }
        .kpi-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1rem 1.15rem; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04); }
        .kpi-label { font-size: 0.76rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-value { font-size: 1.7rem; font-weight: 700; color: #1e293b; margin-top: 0.2rem; }
        .tabla-demo th, .tabla-demo td { text-align: center; padding: 0.45rem 0.4rem !important; font-size: 0.8rem; white-space: nowrap; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-users"></i></div>
                <div>
                    <h1 class="title-main">Estadística Demográfica por Edad, Sexo y Nacionalidad</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Población estudiantil activa segmentada por grado, mención, plan de estudio, nacionalidad, sexo y edad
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
                    <a href="{{ route('admin.reportes_notas.demografica_pdf', array_filter(['grado_id' => $gradoId])) }}"
                        target="_blank" class="btn btn-danger">
                        <i class="fas fa-file-pdf me-1"></i> Descargar Estadística PDF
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
            <div class="card-modern mb-3">
                <div class="card-body-modern p-3">
                    <form method="GET" action="{{ route('admin.reportes_notas.demografica') }}" style="max-width: 380px;">
                        <label for="demo_grado" class="form-label-modern">Filtrar por Grado / Año:</label>
                        <select id="demo_grado" name="grado_id" class="form-control-modern w-100" onchange="this.form.submit()">
                            <option value="">Todos los grados del año escolar</option>
                            @foreach ($grados as $g)
                                <option value="{{ $g->id }}" @selected($gradoId === $g->id)>{{ $g->nombre_grado }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>

            {{-- KPIs demográficos --}}
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Total Estudiantes Activos</div>
                    <div class="kpi-value text-primary">{{ $datos['totales']['total'] }}</div>
                    <small class="text-muted">En {{ $datos['totales']['num_secciones'] }} sección(es)</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Masculino (V / E)</div>
                    <div class="kpi-value">{{ $datos['totales']['ven_mas'] + $datos['totales']['ext_mas'] }}</div>
                    <small class="text-muted">Ven: {{ $datos['totales']['ven_mas'] }} · Ext: {{ $datos['totales']['ext_mas'] }}</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Femenino (V / E)</div>
                    <div class="kpi-value">{{ $datos['totales']['ven_fem'] + $datos['totales']['ext_fem'] }}</div>
                    <small class="text-muted">Ven: {{ $datos['totales']['ven_fem'] }} · Ext: {{ $datos['totales']['ext_fem'] }}</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Extranjeros</div>
                    <div class="kpi-value text-info">{{ $datos['totales']['ext_mas'] + $datos['totales']['ext_fem'] }}</div>
                    <small class="text-muted">Venezolanos: {{ $datos['totales']['ven_mas'] + $datos['totales']['ven_fem'] }}</small>
                </div>
            </div>

            {{-- Cuadro consolidado fiel al formato del liceo --}}
            <div class="card-modern">
                <div class="card-header-modern">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-table"></i></div>
                        <div>
                            <h3 class="mb-0">Estadística por Edad, Sexo y Nacionalidad</h3>
                            <p class="mb-0 text-muted">Cruce por Año/Grado, Mención, Plan de Estudio, Nacionalidad, Sexo y Edades (&lt;12 hasta &gt;20)</p>
                        </div>
                    </div>
                </div>
                <div class="card-body-modern">
                    <div class="table-wrapper">
                        <table class="table-modern tabla-demo">
                            <thead>
                                <tr>
                                    <th>Grado<br>Año</th>
                                    <th>Mención</th>
                                    <th>Cod. Plan<br>Estudio</th>
                                    <th>No.<br>Secc.</th>
                                    <th>Tot.<br>Est.</th>
                                    <th>Ven.<br>Mas.</th>
                                    <th>Ext.<br>Mas.</th>
                                    <th>Ven.<br>Fem.</th>
                                    <th>Ext.<br>Fem.</th>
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
                                @forelse ($datos['filas'] as $f)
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
                                        <td colspan="31" class="text-muted py-4">No hay estudiantes activos registrados en este año escolar.</td>
                                    </tr>
                                @endforelse
                                @if ($datos['filas']->isNotEmpty())
                                    <tr style="background: #f1f5f9; font-weight: 700;">
                                        <td colspan="3" style="text-align: right;">Total</td>
                                        <td>{{ $datos['totales']['num_secciones'] }}</td>
                                        <td>{{ $datos['totales']['total'] }}</td>
                                        <td>{{ $datos['totales']['ven_mas'] }}</td>
                                        <td>{{ $datos['totales']['ext_mas'] }}</td>
                                        <td>{{ $datos['totales']['ven_fem'] }}</td>
                                        <td>{{ $datos['totales']['ext_fem'] }}</td>
                                        @foreach (\App\Services\Notas\ReporteInstitucionalService::CLAVES_EDAD as $cl)
                                            <td>{{ $datos['totales']['edades'][$cl] }}</td>
                                        @endforeach
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@stop
