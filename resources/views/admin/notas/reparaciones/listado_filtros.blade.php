@extends('adminlte::page')

@section('title', 'Listado de Reparación y Áreas Pendientes')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .filtros-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.9rem; align-items: end; }
        @media (max-width: 991px) { .filtros-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 575px) { .filtros-grid-4 { grid-template-columns: 1fr; } }
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.9rem; margin-bottom: 1.25rem; }
        .kpi-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1rem 1.15rem; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04); }
        .kpi-label { font-size: 0.76rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-value { font-size: 1.65rem; font-weight: 700; color: #1e293b; margin-top: 0.2rem; }
        .badge-rep { padding: 0.28rem 0.65rem; border-radius: 999px; font-size: 0.74rem; font-weight: 600; display: inline-block; }
        .rep-conv { background: #fef3c7; color: #92400e; }
        .rep-ok { background: #dcfce7; color: #065f46; }
        .rep-bad { background: #fee2e2; color: #991b1b; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-file-alt"></i></div>
                <div>
                    <h1 class="title-main">Listado de Reparación y Áreas Pendientes</h1>
                    <p class="title-subtitle">
                        Filtra por año escolar, año/sección y área de formación antes de emitir el PDF oficial
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.reparaciones.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Gestión de Reparaciones
                </a>
                @if ($anio)
                    <a href="{{ route('admin.reparaciones.listado_pdf', array_filter([
                        'anio_escolar_id' => $anio->id,
                        'seccion_id' => $seccionId,
                        'area_id' => $areaId,
                    ])) }}" target="_blank" class="btn btn-danger">
                        <i class="fas fa-file-pdf me-1"></i> Descargar Listado PDF
                    </a>
                @endif
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-cierre-en-proceso')

        {{-- Filtros del listado --}}
        <div class="card-modern mb-3">
            <div class="card-body-modern p-3">
                <form method="GET" action="{{ route('admin.reparaciones.listado') }}" class="filtros-grid-4">
                    <div>
                        <label for="f_anio" class="form-label-modern">Año Escolar</label>
                        <select id="f_anio" name="anio_escolar_id" class="form-control-modern w-100"
                            onchange="document.getElementById('f_sec').value=''; this.form.submit()">
                            @foreach ($anios as $a)
                                <option value="{{ $a->id }}" @selected($anio?->id === $a->id)>
                                    {{ $a->inicio_anio_escolar->format('Y') }} - {{ $a->cierre_anio_escolar->format('Y') }}
                                    {{ in_array($a->status, ['Activo', 'Extendido']) ? '(Activo)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f_sec" class="form-label-modern">Año y Sección</label>
                        <select id="f_sec" name="seccion_id" class="form-control-modern w-100" onchange="this.form.submit()">
                            <option value="">Todas las secciones</option>
                            @foreach ($secciones as $sec)
                                <option value="{{ $sec->id }}" @selected($seccionId === $sec->id)>
                                    {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f_area" class="form-label-modern">Área de Formación</label>
                        <select id="f_area" name="area_id" class="form-control-modern w-100" onchange="this.form.submit()">
                            <option value="">Todas las áreas</option>
                            @foreach ($areas as $ar)
                                <option value="{{ $ar->id }}" @selected($areaId === $ar->id)>{{ $ar->nombre_area_formacion }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f_tipo" class="form-label-modern">Mostrar en vista previa</label>
                        <select id="f_tipo" name="tipo_vista" class="form-control-modern w-100" onchange="this.form.submit()">
                            <option value="todos" @selected($tipoVista === 'todos')>Reparaciones y Pendientes</option>
                            <option value="reparaciones" @selected($tipoVista === 'reparaciones')>Solo Reparaciones</option>
                            <option value="pendientes" @selected($tipoVista === 'pendientes')>Solo Áreas Pendientes</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        @if (! $anio || ! $datosListado)
            <div class="alert alert-info">No hay datos registrados para el año escolar seleccionado.</div>
        @else
            @php
                $reparaciones = $datosListado['reparaciones'];
                $pendientes = $datosListado['pendientes'];
            @endphp

            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Total en Reparación</div>
                    <div class="kpi-value text-warning">{{ $reparaciones->count() }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Aprobados en Reparación</div>
                    <div class="kpi-value text-success">{{ $reparaciones->where('estado', 'aprobada')->count() }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Reprobados / NP</div>
                    <div class="kpi-value text-danger">{{ $reparaciones->whereIn('estado', ['reprobada', 'no_presento'])->count() }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Áreas Pendientes (4 Mom.)</div>
                    <div class="kpi-value text-primary">{{ $pendientes->count() }}</div>
                </div>
            </div>

            @if ($tipoVista !== 'pendientes')
                <div class="card-modern mb-4">
                    <div class="card-header-modern">
                        <div class="header-left d-flex align-items-center gap-3">
                            <div class="header-icon"><i class="fas fa-redo-alt"></i></div>
                            <div>
                                <h3 class="mb-0">1. Estudiantes Convocados / Evaluados en Reparación</h3>
                                <p class="mb-0 text-muted">{{ $reparaciones->count() }} registro(s) filtrados</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body-modern">
                        <div class="table-wrapper">
                            <table class="table-modern table-ajustada">
                                <thead>
                                    <tr>
                                        <th>Estudiante</th>
                                        <th>Año y Sección</th>
                                        <th>Área de Formación</th>
                                        <th style="text-align: center">Def. Previa</th>
                                        <th style="text-align: center">Reparación</th>
                                        <th style="text-align: center">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($reparaciones as $rep)
                                        @php
                                            $p = $rep->inscripcion?->alumno?->persona;
                                            $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                            $ced = $p?->numero_documento ?? '—';
                                            $prev = $rep->es_cualitativa ? ($rep->literal_previo ?? '—') : ($rep->nota_definitiva_previa ?? '—');
                                            $resVal = match ($rep->estado) {
                                                'no_presento' => 'NP',
                                                'convocado' => 'Pendiente',
                                                default => $rep->es_cualitativa ? ($rep->literal_reparacion ?? '—') : ($rep->nota_reparacion ?? '—'),
                                            };
                                            $clsEst = $rep->estado === 'aprobada' ? 'rep-ok' : (in_array($rep->estado, ['reprobada', 'no_presento'], true) ? 'rep-bad' : 'rep-conv');
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $nom }}</strong><small class="d-block text-muted">C.I.: {{ $ced }}</small></td>
                                            <td>{{ $rep->inscripcion?->grado?->nombre_grado }} {{ $rep->inscripcion?->seccion?->nombre }}</td>
                                            <td><strong>{{ $rep->areaFormacion?->nombre_area_formacion ?? '—' }}</strong></td>
                                            <td style="text-align: center"><strong class="text-danger">{{ $prev }}</strong></td>
                                            <td style="text-align: center"><strong>{{ $resVal }}</strong></td>
                                            <td style="text-align: center"><span class="badge-rep {{ $clsEst }}">{{ $rep->etiquetaEstado() }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted py-4">Sin registros de reparación con estos filtros.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if ($tipoVista !== 'reparaciones')
                <div class="card-modern">
                    <div class="card-header-modern">
                        <div class="header-left d-flex align-items-center gap-3">
                            <div class="header-icon"><i class="fas fa-book-medical"></i></div>
                            <div>
                                <h3 class="mb-0">2. Estudiantes con Áreas de Formación Pendientes (Arrastres)</h3>
                                <p class="mb-0 text-muted">{{ $pendientes->count() }} registro(s) filtrados</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body-modern">
                        <div class="table-wrapper">
                            <table class="table-modern table-ajustada">
                                <thead>
                                    <tr>
                                        <th>Estudiante</th>
                                        <th>Grado Actual</th>
                                        <th>Área Pendiente (Origen)</th>
                                        @for ($m = 1; $m <= $datosListado['max_momentos']; $m++)
                                            <th style="text-align: center">{{ $m }}° Mom.</th>
                                        @endfor
                                        <th style="text-align: center">Estatus</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($pendientes as $mp)
                                        @php
                                            $p = $mp['inscripcion']?->alumno?->persona;
                                            $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                            $ced = $p?->numero_documento ?? '—';
                                            $estCls = $mp['estado'] === 'Aprobada' ? 'rep-ok' : ($mp['estado'] === 'Reprobada' ? 'rep-bad' : 'rep-conv');
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $nom }}</strong><small class="d-block text-muted">C.I.: {{ $ced }}</small></td>
                                            <td>{{ $mp['inscripcion']?->grado?->nombre_grado }} {{ $mp['inscripcion']?->seccion?->nombre }}</td>
                                            <td><strong>{{ $mp['area'] }}</strong><small class="d-block text-muted">Origen: {{ $mp['grado_origen'] }}</small></td>
                                            @for ($m = 1; $m <= $datosListado['max_momentos']; $m++)
                                                <td style="text-align: center"><strong>{{ $mp['momentos'][$m] ?? '—' }}</strong></td>
                                            @endfor
                                            <td style="text-align: center"><span class="badge-rep {{ $estCls }}">{{ $mp['estado'] }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ 4 + $datosListado['max_momentos'] }}" class="text-center text-muted py-4">Sin registros de áreas pendientes con estos filtros.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>
@stop
