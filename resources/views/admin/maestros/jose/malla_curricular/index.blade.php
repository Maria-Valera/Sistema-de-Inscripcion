@extends('adminlte::page')

{{ Breadcrumbs::render('admin.malla-curricular.index') }}

@section('title', 'Malla Curricular')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/malla-custom.css') }}?v={{ @filemtime(public_path('css/malla-custom.css')) }}">
@endpush

@section('content_header')
    <div class="content-header-modern hero-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="icon-wrapper">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <h1 class="title-main">Malla Curricular</h1>
                    <p class="title-subtitle">Configuración oficial de áreas de formación por grado y pensum (Circular 01 MPPE)</p>
                </div>
            </div>

            @can('malla_curricular.gestionar')
                @if(!$pensumSeleccionado || $pensumSeleccionado->puedeEditarse())
                    <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#modalCrearMalla" title="Nueva Asignatura">
                        <i class="fas fa-plus"></i>
                        <span>Nueva Asignatura</span>
                    </button>
                @else
                    <span class="badge bg-light text-secondary px-3 py-2" style="border-radius: 8px; font-size: 0.85rem;">
                        <i class="fas fa-lock me-1"></i> Solo lectura (+5 días hábiles)
                    </span>
                @endif
            @endcan
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <style>
        /* Hero Header Azul Institucional */
        .hero-header-modern {
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%) !important;
            border: none !important;
            border-radius: 14px !important;
            box-shadow: 0 4px 14px rgba(74, 111, 193, 0.25) !important;
            padding: 1.25rem 1.5rem !important;
            margin-bottom: 1.5rem !important;
            color: #FFFFFF !important;
        }
        .hero-header-modern .icon-wrapper {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.2) !important;
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
            box-shadow: none !important;
        }
        .hero-header-modern .icon-wrapper i {
            color: #FFFFFF !important;
        }
        .hero-header-modern .title-main {
            color: #FFFFFF !important;
            font-size: 1.45rem !important;
            font-weight: 700 !important;
            margin: 0 !important;
            line-height: 1.25 !important;
        }
        .hero-header-modern .title-subtitle {
            color: rgba(255, 255, 255, 0.9) !important;
            font-size: 0.88rem !important;
            margin: 0.25rem 0 0 0 !important;
            line-height: 1.35 !important;
        }
        .btn-hero-white {
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.5rem !important;
            background-color: #FFFFFF !important;
            color: #4A6FC1 !important;
            border: 1px solid #FFFFFF !important;
            padding: 0.55rem 1.15rem !important;
            border-radius: 8px !important;
            font-size: 0.9rem !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.12) !important;
            cursor: pointer !important;
            transition: all 0.18s ease !important;
            text-decoration: none !important;
        }
        .btn-hero-white i {
            color: #4A6FC1 !important;
        }
        .btn-hero-white:hover {
            background-color: #F8FAFC !important;
            color: #37549A !important;
            border-color: #F8FAFC !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18) !important;
        }
        .btn-hero-white:hover i {
            color: #37549A !important;
        }

        .table-modern {
            width: 100% !important;
            min-width: 0 !important;
        }
        .table-modern th,
        .table-modern td {
            padding: 6px 8px !important;
            vertical-align: middle !important;
        }
        .table-modern th {
            font-size: 12px !important;
        }
        .table-modern td {
            color: #1E293B !important;
            font-size: 13px !important;
        }
        #tabla-malla {
            width: 100% !important;
            table-layout: fixed !important;
            min-width: 0 !important;
        }
        #tabla-malla th:nth-child(1) { width: 5% !important; }
        #tabla-malla th:nth-child(2) { width: 13% !important; }
        #tabla-malla th:nth-child(3) { width: 10% !important; }
        #tabla-malla th:nth-child(4) { width: 35% !important; }
        #tabla-malla th:nth-child(5) { width: 8% !important; }
        #tabla-malla th:nth-child(6) { width: 8% !important; }
        #tabla-malla th:nth-child(7) { width: 11% !important; }
        #tabla-malla th:nth-child(8) { width: 5% !important; }
        #tabla-malla th:nth-child(9) { width: 5% !important; }
        #tabla-malla .col-area-formacion {
            white-space: normal !important;
            word-wrap: break-word !important;
        }
        .badge-orden {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            background-color: #F1F5F9;
            color: #334155;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #CBD5E1;
            font-size: 0.78rem;
        }
        .badge-literal,
        .badge-numerica {
            display: inline-flex !important;
            align-items: center;
            white-space: nowrap !important;
            gap: 4px;
            padding: 2px 8px !important;
            border-radius: 50px !important;
            font-size: 11px !important;
        }
        .badge-literal i,
        .badge-numerica i {
            font-size: 10px !important;
        }
            font-weight: 600;
            line-height: 1.2;
        }
        .badge-literal {
            background-color: #FDF2F8;
            color: #BE185D;
            border: 1px solid #FBCFE8;
        }
        .badge-numerica {
            background-color: #EFF6FF;
            color: #1D4ED8;
            border: 1px solid #BFDBFE;
        }
        .badge-grado {
            background-color: #F1F5F9;
            color: #0F172A !important;
            border: 1px solid #CBD5E1;
            font-weight: 600;
            padding: 4px 12px !important;
            border-radius: 50px !important;
            font-size: 12px !important;
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
        }
        .search-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            background-color: #FFFFFF;
            height: 38px;
            transition: all 0.2s ease;
        }
        .search-wrapper i {
            position: absolute;
            left: 12px;
            color: #64748B;
            pointer-events: none;
            font-size: 0.85rem;
        }
        .search-wrapper input {
            padding-left: 36px !important;
            height: 38px;
            border: none !important;
            outline: none !important;
            background-color: transparent !important;
            border-radius: 8px;
            font-size: 0.86rem;
            color: #1E293B;
            width: 100%;
            box-shadow: none !important;
        }
        .search-wrapper:focus-within {
            border-color: #4A6FC1 !important;
            box-shadow: 0 0 0 3px rgba(74, 111, 193, 0.1) !important;
        }
        select.form-select {
            height: 38px !important;
            border: 1px solid #E2E8F0 !important;
            border-radius: 8px !important;
            background-color: #FFFFFF !important;
            color: #1E293B !important;
            box-shadow: none !important;
            font-size: 0.86rem;
        }
        select.form-select:focus {
            border-color: #4A6FC1 !important;
            box-shadow: 0 0 0 3px rgba(74, 111, 193, 0.1) !important;
            outline: none !important;
        }
        .card-footer-modern {
            background-color: #FFFFFF !important;
            border-top: 1px solid #F1F5F9 !important;
            border-bottom-left-radius: 14px;
            border-bottom-right-radius: 14px;
            box-shadow: none !important;
        }
        .card-footer-modern .pagination-info {
            background: transparent !important;
            border: none !important;
            border-radius: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            color: #64748B !important;
            font-size: 0.85rem !important;
            font-weight: 500 !important;
            box-shadow: none !important;
        }
        .card-footer-modern .pagination-info:hover {
            background: transparent !important;
        }
        .card-footer-modern .pagination {
            margin: 0 !important;
        }
    </style>
@stop

@section('content')
    <div class="main-container">

        {{-- Alertas --}}
        @if (session('success') || session('error') || session('warning'))
            <div class="alerts-container">
                @if (session('success'))
                    <div class="alert-modern alert-success alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Éxito</h4>
                            <p>{{ session('success') }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
                @if (session('warning'))
                    <div class="alert-modern alert alert-dismissible fade show" role="alert" style="background-color: #fffbeb; border-left: 4px solid #f59e0b; color: #92400e;">
                        <div class="alert-icon" style="color: #f59e0b;">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Advertencia</h4>
                            <p>{{ session('warning') }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert-modern alert-error alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Error</h4>
                            <p>{{ session('error') }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        {{-- Tarjeta Principal con Listado --}}
        <div class="card-modern shadow-sm" style="border: 1px solid #E2E8F0; border-radius: 14px; overflow: hidden; background: #FFFFFF;">
            <div class="card-header-modern d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon d-flex align-items-center justify-content-center"
                         style="width: 40px; height: 40px; border-radius: 10px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">
                            Malla Curricular: {{ $pensumSeleccionado?->codigo ?? '31059' }} - {{ $pensumSeleccionado?->nombre ?? 'Plan Oficial' }}
                        </h3>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">
                            {{ $mallas->total() }} asignaturas registradas
                            @if(!empty($gradoId))
                                &bull; <span class="badge" style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #DBEAFE; font-size: 0.75rem;">{{ $grados->firstWhere('id', $gradoId)?->nombre_grado ?? 'Grado filtrado' }}</span>
                            @endif
                            @if(!empty($busqueda))
                                &bull; <span class="text-primary font-weight-bold" style="font-size: 0.78rem;">"{{ $busqueda }}"</span>
                            @endif
                        </p>
                    </div>
                </div>

                {{-- Botón de Filtros Global (Offcanvas) --}}
                <div class="header-right d-flex align-items-center gap-2">
                    <button class="btn btn-filter-global"
                            type="button"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#mallaFiltros"
                            aria-controls="mallaFiltros">
                        <i class="fas fa-sliders-h me-1"></i> Filtrar
                        @if(!empty($gradoId) || !empty($busqueda))
                            <span class="badge rounded-pill bg-primary ms-1" style="font-size: 0.7rem; padding: 0.25em 0.6em;">
                                {{ (!empty($gradoId) ? 1 : 0) + (!empty($busqueda) ? 1 : 0) }}
                            </span>
                        @endif
                    </button>

                    @if(!empty($gradoId) || !empty($busqueda))
                        <a href="{{ route('admin.malla-curricular.index', ['pensum_id' => $pensumId]) }}"
                           class="btn btn-secondary-modern d-inline-flex align-items-center justify-content-center"
                           style="height: 38px; padding: 0 12px;"
                           title="Limpiar filtros">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </div>

            <div class="card-body-modern p-0">
                <div class="table-wrapper" style="overflow-x: hidden !important; min-width: 0 !important; max-width: 100% !important;">
                    <table id="tabla-malla" class="table table-modern" style="width: 100% !important; table-layout: fixed !important; min-width: 0 !important; max-width: 100% !important; margin-bottom: 0;">
                        <thead>
                            <tr style="text-align: center">
                                <th style="width: 45px; text-align: center;">#</th>
                                <th style="width: 105px; text-align: center;">Código</th>
                                <th class="d-none d-lg-table-cell" style="width: 100px; text-align: center;">Nivel</th>
                                <th style="text-align: left;">Área de Formación</th>
                                <th style="width: 65px; text-align: center;">Horas</th>
                                <th style="width: 110px; text-align: center;">Escala</th>
                                <th style="width: 80px; text-align: center;">Mínima</th>
                                <th class="d-none d-lg-table-cell" style="width: 155px; text-align: center;">Componente</th>
                                <th style="width: 60px; text-align: center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody style="text-align: center">
                            @php $currentGradoId = null; @endphp
                            @forelse ($mallas as $malla)
                                @if (empty($gradoId) && $currentGradoId !== $malla->grado_id)
                                    @php $currentGradoId = $malla->grado_id; @endphp
                                    <tr style="background-color: #f1f5f9; border-top: 2px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                                        <td colspan="9" class="text-start text-left py-2 px-3 font-weight-bold" style="color: #0f172a !important; background-color: #f1f5f9 !important; font-size: 0.95rem;">
                                            <i class="fas fa-graduation-cap text-primary mr-2 me-2"></i>
                                            <strong>{{ $malla->grado ? ($malla->grado->nombre_grado ?? ($malla->grado->numero_grado . '° Año de Educación Media General')) : 'Año ' . $malla->grado_id }}</strong>
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td>
                                        <span class="badge-orden">{{ $malla->orden }}</span>
                                    </td>
                                    <td style="text-align: center;">
                                        @php
                                            $partesCodigo = explode('-', (string) $malla->codigo);
                                            $ultimaParteCodigo = count($partesCodigo) > 2 ? array_pop($partesCodigo) : null;
                                        @endphp
                                        <span class="font-monospace fw-bold text-dark d-inline-block" style="font-size: 0.82rem; line-height: 1.25;">
                                            {{ implode('-', $partesCodigo) }}@if($ultimaParteCodigo)<br><small class="text-muted">-{{ $ultimaParteCodigo }}</small>@endif
                                        </span>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="text-muted" style="font-size: 12px;">
                                            {{ $malla->grado ? ($malla->grado->nombre_grado ?? ($malla->grado->numero_grado . '° Año')) : 'N/A' }}
                                        </span>
                                    </td>
                                    <td style="text-align: left;">
                                        <div class="fw-bold text-dark"
                                             title="{{ $malla->area_formacion->nombre_area_formacion ?? 'N/A' }}"
                                             style="font-size: 0.88rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; max-width: 240px; white-space: normal; line-height: 1.25;">{{ $malla->area_formacion->nombre_area_formacion ?? 'N/A' }}</div>
                                        <small class="text-muted" style="font-size: 11px;">Siglas: {{ $malla->area_formacion->siglas ?? '-' }}</small>
                                    </td>
                                    <td class="text-center">
                                        @if($malla->horas)
                                            <span class="fw-bold" style="font-size: 14px;">{{ $malla->horas }} h</span>
                                        @else
                                            <span class="text-muted font-italic">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($malla->escala === 'literal')
                                            <span class="badge-literal">
                                                <i class="fas fa-font me-1"></i> Literal
                                            </span>
                                        @else
                                            <span class="badge-numerica">
                                                <i class="fas fa-hashtag me-1"></i> Numérica
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($malla->escala === 'literal')
                                            <span class="font-weight-bold text-success">C</span>
                                        @else
                                            <span class="font-weight-bold text-success">{{ number_format($malla->nota_aprobatoria, 0) }} pts</span>
                                        @endif
                                    </td>
                                    <td class="d-none d-lg-table-cell" style="text-align: center;">
                                        <small class="text-muted"
                                               title="{{ $malla->componente ?: 'Formación General' }}"
                                               style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; max-width: 145px; margin: 0 auto; white-space: normal; line-height: 1.25;">{{ $malla->componente ?: 'Formación General' }}</small>
                                    </td>
                                    <td>
                                        <div class="action-buttons justify-content-center">
                                            <div class="dropdown dropstart text-center">
                                                <button class="btn btn-light btn-sm rounded-circle shadow-sm action-btn"
                                                        type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Acciones">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                    <li>
                                                        <button class="dropdown-item d-flex align-items-center text-primary"
                                                                type="button"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalVerMalla{{ $malla->id }}"
                                                                title="Ver detalles">
                                                            <i class="fas fa-eye me-2"></i>
                                                            Ver detalles
                                                        </button>
                                                    </li>
                                                    @can('malla_curricular.gestionar')
                                                        @if($malla->puedeEditarse())
                                                            <li>
                                                                <button class="dropdown-item d-flex align-items-center text-warning"
                                                                        type="button"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#modalEditarMalla{{ $malla->id }}"
                                                                        title="Editar">
                                                                    <i class="fas fa-edit me-2"></i>
                                                                    Editar
                                                                </button>
                                                            </li>
                                                            <li>
                                                                <button class="dropdown-item d-flex align-items-center text-danger"
                                                                        type="button"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#confirmarEliminarMalla{{ $malla->id }}"
                                                                        title="Remover de la malla">
                                                                    <i class="fas fa-trash-alt me-2"></i>
                                                                    Remover
                                                                </button>
                                                            </li>
                                                        @else
                                                            <li>
                                                                <span class="dropdown-item d-flex align-items-center text-muted disabled"
                                                                      title="El plazo de 5 días hábiles para editar ha vencido">
                                                                    <i class="fas fa-lock me-2"></i>
                                                                    Solo lectura (+5 días hábiles)
                                                                </span>
                                                            </li>
                                                        @endif
                                                    @endcan
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                {{-- Modales de Fila --}}
                                @include('admin.maestros.jose.malla_curricular.modales.showModal', ['malla' => $malla])
                                @if($malla->puedeEditarse())
                                    @include('admin.maestros.jose.malla_curricular.modales.editModal', ['malla' => $malla])

                                    {{-- Modal Confirmar Eliminación (Modern) --}}
                                    <div class="modal fade" id="confirmarEliminarMalla{{ $malla->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
                                            <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">
                                                <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom" style="border-bottom-color: #F1F5F9 !important;">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                             style="width: 42px; height: 42px; border-radius: 12px; background-color: #FEE2E2; color: #DC2626;">
                                                            <i class="fas fa-exclamation-triangle" style="font-size: 1.15rem;"></i>
                                                        </div>
                                                        <div>
                                                            <h5 class="modal-title m-0 fw-bold" style="color: #1E293B; font-size: 1.1rem;">Remover de la Malla</h5>
                                                            <p class="text-muted m-0" style="font-size: 0.82rem;">{{ $malla->area_formacion->nombre_area_formacion ?? '' }}</p>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                </div>
                                                <div class="modal-body px-4 py-3 text-dark" style="background-color: #FFFFFF;">
                                                    <p class="mb-2">¿Deseas remover el área <strong>{{ $malla->area_formacion->nombre_area_formacion ?? '' }}</strong> de <strong>{{ $malla->grado->nombre_grado ?? '' }}</strong> en el plan <strong>{{ $malla->pensum->codigo ?? '' }}</strong>?</p>
                                                    <div class="p-3 rounded" style="background-color: #FFFBEB; border-left: 4px solid #F59E0B; color: #92400E; font-size: 0.85rem;">
                                                        <i class="fas fa-info-circle me-1"></i> Esta acción desvinculará la asignatura del plan de estudio seleccionado.
                                                    </div>
                                                </div>
                                                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top" style="border-top-color: #F1F5F9 !important;">
                                                    <form action="{{ route('admin.malla-curricular.destroy', $malla) }}" method="POST" class="d-flex justify-content-end gap-2 m-0">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                                                            <i class="fas fa-times me-1"></i>
                                                            <span>Cancelar</span>
                                                        </button>
                                                        <button type="submit" class="btn-danger-modern" style="padding: 7px 16px; border-radius: 8px;">
                                                            <i class="fas fa-trash-alt me-1"></i>
                                                            <span>Remover</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="fas fa-layer-group fa-3x mb-3 text-secondary" style="opacity: 0.3;"></i>
                                        <p class="mb-0">No hay asignaturas configuradas para el pensum y filtros seleccionados.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Paginación y Resumen Integrada en el Fondo de la Tabla --}}
            <div class="card-footer-modern d-flex justify-content-between align-items-center flex-wrap gap-2 px-4 py-3">
                <div class="pagination-info text-start m-0">
                    Mostrando {{ $mallas->firstItem() ?? 0 }} a {{ $mallas->lastItem() ?? 0 }} de {{ $mallas->total() }} asignaturas
                </div>
                <div>
                    {{ $mallas->links() }}
                </div>
            </div>
        </div>

        {{-- Panel Lateral de Filtros (Offcanvas) --}}
        <x-ui.filter-panel target="mallaFiltros" formId="malla-filtros-form" headerTitle="Filtrar Malla Curricular">
            <form id="malla-filtros-form" method="GET" action="{{ route('admin.malla-curricular.index') }}" class="d-flex flex-column gap-3">
                <!-- Pensum -->
                <div>
                    <label for="filtro_pensum_id" class="form-label fw-bold text-dark mb-1" style="font-size: 0.88rem;">
                        <i class="fas fa-graduation-cap text-primary me-1"></i> Plan de Estudio (Pensum)
                    </label>
                    <select id="filtro_pensum_id" name="pensum_id" class="form-select">
                        @foreach($pensums as $p)
                            <option value="{{ $p->id }}" {{ $pensumId == $p->id ? 'selected' : '' }}>
                                {{ $p->codigo }} - {{ $p->nombre }} {{ $p->es_vigente ? '★ (Vigente)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted" style="font-size: 11px;">Selecciona el plan curricular oficial.</small>
                </div>

                <!-- Grado / Año Escolar -->
                <div>
                    <label for="filtro_grado_id" class="form-label fw-bold text-dark mb-1" style="font-size: 0.88rem;">
                        <i class="fas fa-user-graduate text-primary me-1"></i> Grado / Año Escolar
                    </label>
                    <select id="filtro_grado_id" name="grado_id" class="form-select">
                        <option value="">Todos los años escolares (grados)</option>
                        @foreach($grados as $g)
                            <option value="{{ $g->id }}" {{ $gradoId == $g->id ? 'selected' : '' }}>
                                {{ $g->nombre_grado ?? ($g->numero_grado ? $g->numero_grado . '° Año' : 'Grado ' . $g->id) }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted" style="font-size: 11px;">Filtra por año escolar específico o deja todos.</small>
                </div>

                <!-- Buscador de Asignatura -->
                <div>
                    <label for="filtro_buscar" class="form-label fw-bold text-dark mb-1" style="font-size: 0.88rem;">
                        <i class="fas fa-search text-primary me-1"></i> Buscar Asignatura
                    </label>
                    <div class="search-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text"
                               id="filtro_buscar"
                               name="buscar"
                               class="form-control"
                               placeholder="Nombre o siglas..."
                               value="{{ $busqueda }}">
                    </div>
                    <small class="text-muted" style="font-size: 11px;">Filtra por nombre o siglas de materia.</small>
                </div>
            </form>
        </x-ui.filter-panel>

    </div>

    {{-- Modal de creación --}}
    @include('admin.maestros.jose.malla_curricular.modales.createModal')

    @if($pensumSeleccionado)
        @include('admin.maestros.jose.malla_curricular.modales.createAreaFormacionModal', [
            'pensum'     => $pensumSeleccionado,
            'aulas'      => $aulas ?? collect(),
            'redirectTo' => route('admin.malla-curricular.index', ['pensum_id' => $pensumSeleccionado->id, 'grado_id' => $gradoId]),
        ])
    @endif
@stop

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const panel = document.getElementById('mallaFiltros');
            if (panel) {
                const btnLimpiar = panel.querySelector('.btn-secondary-modern');
                if (btnLimpiar) {
                    btnLimpiar.addEventListener('click', function (e) {
                        e.preventDefault();
                        window.location.href = "{{ route('admin.malla-curricular.index', ['pensum_id' => $pensumId]) }}";
                    });
                }
            }
        });
    </script>
@endpush
