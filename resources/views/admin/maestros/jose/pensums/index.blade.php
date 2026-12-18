@extends('adminlte::page')

{{ Breadcrumbs::render('admin.pensums.index') }}

@section('title', 'Planes de Estudio (Pensums)')

@section('content_header')
    <div class="content-header-modern hero-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="icon-wrapper">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div>
                    <h1 class="title-main">Planes de Estudio (Pensums)</h1>
                    <p class="title-subtitle">Gestión de planes curriculares oficiales del MPPE (Circular N° 01 y Circular N° 02)</p>
                </div>
            </div>

            @can('pensums.gestionar')
                <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#modalCrearPensum" title="Nuevo Plan de Estudio">
                    <i class="fas fa-plus"></i>
                    <span>Nuevo Plan</span>
                </button>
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

        .badge-codigo-plan {
            background-color: #EFF6FF;
            color: #1E3A8A;
            border: 1px solid #DBEAFE;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.5px;
        }
        .badge-codigo-plan i {
            color: #3B82F6;
            font-size: 0.75rem;
        }
        .badge-vigente {
            background-color: #D1FAE5;
            color: #065F46;
            border: 1px solid #A7F3D0;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .badge-vigente i {
            color: #059669;
            font-size: 0.72rem;
        }
        .badge-historico {
            background-color: #F1F5F9;
            color: #475569;
            border: 1px solid #CBD5E1;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .badge-historico i {
            font-size: 0.72rem;
        }
        .btn-pill-modern {
            background-color: #FFFFFF;
            color: #1E293B;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 0.25rem 0.6rem;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            transition: all 0.15s ease-in-out;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .btn-pill-modern:hover {
            background-color: #F8FAFC;
            border-color: #CBD5E1;
            color: #0F172A;
            text-decoration: none;
        }
        .pill-counter-modern {
            background-color: #FFFFFF;
            color: #1E293B;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 0.25rem 0.6rem;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .table-modern td {
            color: #1e293b !important;
            vertical-align: middle;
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
            padding-top: 6px;
            padding-bottom: 6px;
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

        {{-- Alertas de éxito, advertencia o error --}}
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

        {{-- Tarjeta Principal con Filtros y Tabla --}}
        <div class="card-modern shadow-sm" style="border: 1px solid #E2E8F0; border-radius: 14px; overflow: hidden; background: #FFFFFF;">
            <div class="card-header-modern d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon d-flex align-items-center justify-content-center"
                         style="width: 40px; height: 40px; border-radius: 10px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-list-ul"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">Planes Curriculares</h3>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">{{ $pensums->total() }} planes registrados</p>
                    </div>
                </div>

                {{-- Buscador y Filtros Integrados (SaaS) --}}
                <div class="header-right">
                    <form action="{{ route('admin.pensums.index') }}" method="GET" class="d-flex align-items-center gap-2 m-0">
                        <div class="search-wrapper" style="width: 270px;">
                            <i class="fas fa-search"></i>
                            <input type="text"
                                   name="buscar"
                                   class="form-control"
                                   placeholder="Buscar por código o nombre..."
                                   value="{{ $busqueda }}">
                        </div>

                        <select name="estado" class="form-select" onchange="this.form.submit()" style="width: auto; min-width: 150px;">
                            <option value="">Todos los estados</option>
                            <option value="vigentes" {{ $estado === 'vigentes' ? 'selected' : '' }}>Solo Vigentes</option>
                            <option value="caducados" {{ $estado === 'caducados' ? 'selected' : '' }}>Históricos</option>
                            <option value="inactivos" {{ $estado === 'inactivos' ? 'selected' : '' }}>Inactivos</option>
                        </select>

                        @if(!empty($busqueda) || !empty($estado))
                            <a href="{{ route('admin.pensums.index') }}" class="btn btn-secondary-modern" style="height: 38px; padding: 0 12px; display: inline-flex; align-items: center; justify-content: center;" title="Limpiar filtros">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="card-body-modern p-0">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr style="text-align: center">
                                <th style="width: 60px;">#</th>
                                <th style="width: 140px;">Código MPPE</th>
                                <th style="text-align: left;">Nombre del Plan</th>
                                <th style="width: 190px;">Vigencia</th>
                                <th style="width: 120px;">Malla</th>
                                <th style="width: 110px;">Secciones</th>
                                <th style="width: 110px;">Estado</th>
                                <th style="width: 80px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody style="text-align: center">
                            @forelse ($pensums as $index => $pensum)
                                <tr>
                                    <td class="text-muted" style="font-size: 0.85rem;">{{ $pensums->firstItem() + $index }}</td>
                                    <td>
                                        <span class="badge-codigo-plan">
                                            <i class="fas fa-hashtag"></i>
                                            <span>{{ $pensum->codigo }}</span>
                                        </span>
                                    </td>
                                    <td style="text-align: left;">
                                        <div class="fw-bold text-dark" style="font-size: 0.92rem;">{{ $pensum->nombre }}</div>
                                        <small class="text-muted text-truncate d-inline-block" style="font-size: 12px; max-width: 340px;">
                                            {{ $pensum->descripcion ?: 'Sin descripción adicional' }}
                                        </small>
                                    </td>
                                    <td>
                                        @if($pensum->es_vigente)
                                            <span class="badge-vigente">
                                                <i class="fas fa-check-circle"></i>
                                                <span>Vigente (Desde {{ $pensum->anio_inicio }})</span>
                                            </span>
                                        @elseif(!empty($pensum->anio_fin))
                                            <span class="badge-historico">
                                                <i class="fas fa-history"></i>
                                                <span>{{ $pensum->anio_inicio }} - {{ $pensum->anio_fin }}</span>
                                            </span>
                                        @else
                                            <span class="badge-historico">
                                                <i class="fas fa-clock"></i>
                                                <span>Inactivo (Desde {{ $pensum->anio_inicio }})</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.pensums.malla', $pensum) }}"
                                           class="badge-count text-decoration-none shadow-sm"
                                           title="Ver Malla Curricular del Plan {{ $pensum->codigo }}"
                                           style="color: #0f172a !important; cursor: pointer; display: inline-flex; align-items: center; gap: 0.35rem; transition: all 0.2s ease;">
                                            <i class="fas fa-layer-group text-primary"></i>
                                            <strong style="color: #0f172a !important;">{{ $pensum->mallas_count }} mat.</strong>
                                            <i class="fas fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="pill-counter-modern" title="{{ $pensum->secciones_count }} secciones asociadas">
                                            <i class="fas fa-chalkboard text-muted" style="font-size: 0.8rem;"></i>
                                            <span>{{ $pensum->secciones_count }}</span>
                                        </span>
                                    </td>
                                    <td>
                                        @if($pensum->status)
                                            <span class="status-badge status-active">
                                                <span class="status-dot"></span>
                                                Activo
                                            </span>
                                        @else
                                            <span class="status-badge status-inactive">
                                                <span class="status-dot"></span>
                                                Inactivo
                                            </span>
                                        @endif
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
                                                        <a class="dropdown-item d-flex align-items-center text-primary"
                                                            href="{{ route('admin.pensums.malla', $pensum) }}"
                                                           title="Ver Malla Curricular">
                                                            <i class="fas fa-layer-group me-2 mr-2"></i>
                                                            Ver Malla Curricular
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <button class="dropdown-item d-flex align-items-center text-info"
                                                                type="button"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalVerPensum{{ $pensum->id }}"
                                                                title="Ver detalles">
                                                            <i class="fas fa-eye me-2 mr-2"></i>
                                                            Ver detalles
                                                        </button>
                                                    </li>
                                                    @can('pensums.gestionar')
                                                        @if(!$pensum->status)
                                                            <li>
                                                                <button class="dropdown-item d-flex align-items-center text-success"
                                                                        type="button"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#modalActivarPensum{{ $pensum->id }}"
                                                                        title="Activar como único pensum vigente">
                                                                    <i class="fas fa-check-circle me-2 mr-2"></i>
                                                                    Activar Plan
                                                                </button>
                                                            </li>
                                                        @endif
                                                        @if($pensum->puedeEditarse())
                                                            <li>
                                                                <button class="dropdown-item d-flex align-items-center text-warning"
                                                                        type="button"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#modalEditarPensum{{ $pensum->id }}"
                                                                        title="Editar">
                                                                    <i class="fas fa-edit me-2 mr-2"></i>
                                                                    Editar
                                                                </button>
                                                            </li>
                                                            <li>
                                                                <button class="dropdown-item d-flex align-items-center text-danger"
                                                                        type="button"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#confirmarEliminarPensum{{ $pensum->id }}"
                                                                        title="Desactivar / Eliminar">
                                                                    <i class="fas fa-power-off me-2 mr-2"></i>
                                                                    Desactivar / Borrar
                                                                </button>
                                                            </li>
                                                        @else
                                                            <li>
                                                                <span class="dropdown-item d-flex align-items-center text-muted disabled"
                                                                      title="El plazo de 5 días hábiles para editar ha vencido">
                                                                    <i class="fas fa-lock me-2 mr-2"></i>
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

                                {{-- Modales de fila --}}
                                @include('admin.maestros.jose.pensums.modales.showModal', ['pensum' => $pensum])
                                @if(!$pensum->status)
                                    <div class="modal fade" id="modalActivarPensum{{ $pensum->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">
                                                <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom" style="border-bottom-color: #F1F5F9 !important;">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                             style="width: 42px; height: 42px; border-radius: 12px; background-color: #D1FAE5; color: #059669;">
                                                            <i class="fas fa-check-circle" style="font-size: 1.15rem;"></i>
                                                        </div>
                                                        <div>
                                                            <h5 class="modal-title m-0 fw-bold" style="color: #1E293B; font-size: 1.1rem;">Activar Pensum {{ $pensum->codigo }}</h5>
                                                            <p class="text-muted m-0" style="font-size: 0.82rem;">Desactivará el plan actualmente vigente</p>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                </div>
                                                <form action="{{ route('admin.pensums.activar', $pensum) }}" method="POST" class="m-0">
                                                    @csrf
                                                    <div class="modal-body px-4 py-3 text-dark" style="background-color: #FFFFFF;">
                                                        <label class="form-label fw-bold" style="font-size: 0.88rem;">Momento del cambio</label>
                                                        <select name="momento_cambio" class="form-select mb-2" required>
                                                            <option value="nuevo_anio">Inicio de nuevo año escolar</option>
                                                            <option value="mitad_anio">A mitad del año escolar (exige reglas de conversión)</option>
                                                        </select>
                                                        <small class="text-muted d-block">
                                                            Solo puede existir un pensum activo. Si el cambio es a mitad de año, se protegen las cargas e inscripciones existentes y se verifican las reglas de conversión.
                                                        </small>
                                                    </div>
                                                    <div class="modal-footer d-flex justify-content-end gap-2 px-4 py-3 bg-white border-top" style="border-top-color: #F1F5F9 !important;">
                                                        <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-success px-3" style="border-radius: 8px; font-weight: 600;">Activar Plan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                @if($pensum->puedeEditarse())
                                    @include('admin.maestros.jose.pensums.modales.editModal', ['pensum' => $pensum])

                                    {{-- Modal Confirmar Eliminación / Desactivación --}}
                                    <div class="modal fade" id="confirmarEliminarPensum{{ $pensum->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">
                                                <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom" style="border-bottom-color: #F1F5F9 !important;">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                             style="width: 42px; height: 42px; border-radius: 12px; background-color: #FEE2E2; color: #DC2626;">
                                                            <i class="fas fa-exclamation-triangle" style="font-size: 1.15rem;"></i>
                                                        </div>
                                                        <div>
                                                            <h5 class="modal-title m-0 fw-bold" style="color: #1E293B; font-size: 1.1rem;">Confirmar Acción</h5>
                                                            <p class="text-muted m-0" style="font-size: 0.82rem;">Plan {{ $pensum->codigo }} - {{ $pensum->nombre }}</p>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                </div>
                                                <div class="modal-body px-4 py-3 text-dark" style="background-color: #FFFFFF;">
                                                    <p class="mb-2">¿Estás seguro de desactivar o eliminar el plan <strong>{{ $pensum->nombre }}</strong> (Código {{ $pensum->codigo }})?</p>
                                                    <div class="p-3 rounded" style="background-color: #FFFBEB; border-left: 4px solid #F59E0B; color: #92400E; font-size: 0.85rem;">
                                                        <i class="fas fa-shield-alt me-1"></i> Si el plan ya tiene secciones o asignaturas en la malla curricular, el sistema lo <strong>desactivará</strong> protegiendo los datos históricos.
                                                    </div>
                                                </div>
                                                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top" style="border-top-color: #F1F5F9 !important;">
                                                    <form action="{{ route('admin.pensums.destroy', $pensum) }}" method="POST" class="d-flex justify-content-end gap-2 m-0">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                                                            <i class="fas fa-times me-1"></i>
                                                            <span>Cancelar</span>
                                                        </button>
                                                        <button type="submit" class="btn-danger-modern" style="padding: 7px 16px; border-radius: 8px;">
                                                            <i class="fas fa-power-off me-1"></i>
                                                            <span>Proceder</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-graduation-cap fa-3x mb-3 text-secondary" style="opacity: 0.3;"></i>
                                        <p class="mb-0">No se encontraron planes de estudio registrados.</p>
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
                    Mostrando {{ $pensums->firstItem() ?? 0 }} a {{ $pensums->lastItem() ?? 0 }} de {{ $pensums->total() }} planes
                </div>
                <div>
                    {{ $pensums->links() }}
                </div>
            </div>
        </div>

    </div>

    {{-- Modal de creación --}}
    @include('admin.maestros.jose.pensums.modales.createModal')
@stop

