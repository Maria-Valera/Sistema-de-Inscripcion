@extends('adminlte::page')

{{ Breadcrumbs::render('admin.conversion-reglas.index') }}

@section('title', 'Reglas de Conversión entre Pensums')

@section('content_header')
    <div class="content-header-modern hero-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="icon-wrapper">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <div>
                    <h1 class="title-main">Reglas de Conversión entre Pensums</h1>
                    <p class="title-subtitle">Equivalencias, homologaciones y exoneraciones oficiales del MPPE (Circular 01 de enero 2024)</p>
                </div>
            </div>

            @can('conversion_reglas.gestionar')
                <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#modalCrearRegla" title="Nueva Regla">
                    <i class="fas fa-plus"></i>
                    <span>Nueva Regla</span>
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

        /* Tabla compacta y sin scroll horizontal */
        .table-modern {
            width: 100% !important;
            min-width: 0 !important;
        }
        .table-modern th,
        .table-modern td {
            padding: 8px 10px !important;
            vertical-align: middle !important;
        }
        .table-modern td {
            color: #1E293B !important;
            font-size: 0.85rem !important;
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

        .origen-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #F1F5F9;
            color: #334155;
            border: 1px solid #E2E8F0;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            margin: 0;
            line-height: 1.3;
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
                        <i class="fas fa-sync-alt"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">
                            Matriz de Conversión: {{ $pensumOrigen?->codigo ?? '31059' }} &rarr; {{ $pensumDestino?->codigo ?? '31060' }}
                        </h3>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">
                            {{ $reglas->total() }} reglas registradas
                            @if(!empty($gradoId))
                                &bull; <span class="badge" style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #DBEAFE; font-size: 0.75rem;">{{ $grados->firstWhere('id', $gradoId)?->nombre_grado ?? 'Grado filtrado' }}</span>
                            @endif
                            @if(!empty($tipo))
                                &bull; <span class="badge" style="background-color: #F1F5F9; color: #334155; border: 1px solid #CBD5E1; font-size: 0.75rem;">Tipo: {{ ucfirst($tipo) }}</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="header-right d-flex align-items-center gap-2">
                    {{-- Buscador en vivo con .search-wrapper --}}
                    <div class="search-wrapper" style="min-width: 220px; max-width: 280px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="filtroTablaConversion" class="form-control" placeholder="Buscar materia o tipo...">
                    </div>

                    {{-- Botón de Filtros Global (Offcanvas) --}}
                    <button class="btn btn-filter-global"
                            type="button"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#reglasFiltros"
                            aria-controls="reglasFiltros">
                        <i class="fas fa-sliders-h me-1"></i> Filtrar
                        @if(!empty($gradoId) || !empty($tipo))
                            <span class="badge rounded-pill bg-primary ms-1" style="font-size: 0.7rem; padding: 0.25em 0.6em;">
                                {{ (!empty($gradoId) ? 1 : 0) + (!empty($tipo) ? 1 : 0) }}
                            </span>
                        @endif
                    </button>

                    @if(!empty($gradoId) || !empty($tipo))
                        <a href="{{ route('admin.conversion-reglas.index', ['pensum_origen_id' => $origenId, 'pensum_destino_id' => $destinoId]) }}"
                           class="btn btn-secondary-modern d-inline-flex align-items-center justify-content-center"
                           style="height: 38px; padding: 0 12px;"
                           title="Restablecer filtros">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </div>

            <div class="card-body-modern p-0">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr style="text-align: center">
                                <th style="width: 45px;">#</th>
                                <th style="width: 95px;">Grado Destino</th>
                                <th style="text-align: left; min-width: 170px;">Materia Resultante (Destino)</th>
                                <th style="width: 140px; text-align: center;">Tipo de Regla</th>
                                <th style="text-align: left; min-width: 190px;">Materias de Origen (Aportan)</th>
                                <th class="d-none d-lg-table-cell" style="width: 160px;">Base Legal / Cita</th>
                                <th style="width: 90px;">Estado</th>
                                <th style="width: 60px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody style="text-align: center">
                            @forelse ($reglas as $index => $regla)
                                <tr>
                                    <td>{{ $reglas->firstItem() + $index }}</td>
                                    <td>
                                        <span class="badge" style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #BFDBFE; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                            {{ $regla->gradoDestino ? ($regla->gradoDestino->nombre_grado ?? ($regla->gradoDestino->numero_grado . '° Año')) : 'N/A' }}
                                        </span>
                                    </td>
                                    <td style="text-align: left;">
                                        @if($regla->areaDestino)
                                            <div class="fw-bold text-dark" style="font-size: 0.88rem; color: #1E293B;">{{ $regla->areaDestino->nombre_area_formacion }}</div>
                                            @if(!empty($regla->areaDestino->siglas))
                                                <span class="badge" style="background-color: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 11px; padding: 2px 8px; border-radius: 50px;">{{ $regla->areaDestino->siglas }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted font-italic small" style="font-size: 12px;">
                                                <i class="fas fa-ban me-1"></i> Sin área destino (Descartada)
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: center;">
                                        @if($regla->tipo_regla === 'directa')
                                            <span class="badge" style="background-color: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; gap: 6px;">
                                                <i class="fas fa-check-circle" style="font-size: 0.72rem; color: #16A34A;"></i> Directa
                                            </span>
                                        @elseif($regla->tipo_regla === 'promedio')
                                            <span class="badge" style="background-color: #F3E8FF; color: #6B21A8; border: 1px solid #E9D5FF; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; gap: 6px;">
                                                <i class="fas fa-calculator" style="font-size: 0.72rem; color: #7C3AED;"></i> Promedio
                                            </span>
                                        @elseif($regla->tipo_regla === 'exonerada')
                                            <span class="badge" style="background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; gap: 6px;" title="Exonerada por Circular N° 01">
                                                <i class="fas fa-ban" style="font-size: 0.72rem; color: #D97706;"></i> Exonerada (EX)
                                            </span>
                                        @else
                                            <span class="badge" style="background-color: #F1F5F9; color: #334155; border: 1px solid #E2E8F0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; gap: 6px;">
                                                <i class="fas fa-minus-circle" style="font-size: 0.72rem; color: #64748B;"></i> No cuenta
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: left;">
                                        <div class="d-flex flex-column gap-1 align-items-start">
                                            @forelse($regla->origenes as $orig)
                                                <span class="origen-pill">
                                                    <span>{{ $orig->areaOrigen->nombre_area_formacion ?? 'N/A' }}</span>
                                                    <small class="text-muted">({{ $orig->gradoOrigen->nombre_grado ?? '' }})</small>
                                                </span>
                                            @empty
                                                <span class="text-muted font-italic small" style="font-size: 12px;">
                                                    @if($regla->tipo_regla === 'exonerada')
                                                        Aprobación directa por ley (EX)
                                                    @else
                                                        Sin materias requeridas
                                                    @endif
                                                </span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <small class="text-muted text-truncate d-inline-block" style="max-width: 170px; font-size: 12px;" title="{{ $regla->observacion }}">
                                            {{ $regla->observacion ?: 'Circular N° 01' }}
                                        </small>
                                    </td>
                                    <td>
                                        @if($regla->status)
                                            <span class="badge" style="background-color: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                                <i class="fas fa-circle me-1" style="font-size: 0.5rem; vertical-align: middle; color: #10B981;"></i> Activa
                                            </span>
                                        @else
                                            <span class="badge" style="background-color: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                                <i class="fas fa-circle me-1" style="font-size: 0.5rem; vertical-align: middle; color: #EF4444;"></i> Inactiva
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
                                                        <button class="dropdown-item d-flex align-items-center text-primary"
                                                                type="button"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalVerRegla{{ $regla->id }}"
                                                                title="Ver detalles">
                                                            <i class="fas fa-eye me-2 mr-2"></i>
                                                            Ver detalles
                                                        </button>
                                                    </li>
                                                    @can('conversion_reglas.gestionar')
                                                        <li>
                                                            <button class="dropdown-item d-flex align-items-center text-warning"
                                                                    type="button"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#modalEditarRegla{{ $regla->id }}"
                                                                    title="Editar">
                                                                <i class="fas fa-edit me-2 mr-2"></i>
                                                                Editar
                                                            </button>
                                                        </li>
                                                        <li>
                                                            <button class="dropdown-item d-flex align-items-center text-danger"
                                                                    type="button"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#confirmarEliminarRegla{{ $regla->id }}"
                                                                    title="Eliminar regla">
                                                                <i class="fas fa-trash-alt me-2 mr-2"></i>
                                                                Eliminar
                                                            </button>
                                                        </li>
                                                    @endcan
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                {{-- Modales de fila --}}
                                @include('admin.maestros.jose.conversion_reglas.modales.showModal', ['regla' => $regla])
                                @include('admin.maestros.jose.conversion_reglas.modales.editModal', ['regla' => $regla])

                                {{-- Modal Confirmar Eliminación --}}
                                <div class="modal fade" id="confirmarEliminarRegla{{ $regla->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">
                                            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom" style="border-bottom-color: #F1F5F9 !important;">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; border-radius: 10px; background-color: #FEE2E2; color: #DC2626;">
                                                        <i class="fas fa-exclamation-triangle"></i>
                                                    </div>
                                                    <div>
                                                        <h5 class="modal-title m-0 fw-bold" style="color: #1E293B; font-size: 1.05rem;">Eliminar Regla</h5>
                                                        <small class="text-muted" style="font-size: 0.8rem;">Destino: {{ $regla->areaDestino->nombre_area_formacion ?? 'Sin área destino' }}</small>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <p class="mb-2" style="color: #1E293B;">¿Deseas eliminar la regla de conversión para <strong>{{ $regla->areaDestino->nombre_area_formacion ?? 'esta asignatura' }}</strong> de {{ $regla->gradoDestino->nombre_grado ?? '' }}?</p>
                                                <p class="text-danger small mb-0">Esta equivalencia dejará de estar disponible al transferir expedientes entre pensums.</p>
                                            </div>
                                            <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top" style="border-top-color: #F1F5F9 !important;">
                                                <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                                                    <i class="fas fa-times me-1"></i> Cancelar
                                                </button>
                                                <form action="{{ route('admin.conversion-reglas.destroy', $regla) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-danger-modern" style="padding: 7px 16px; border-radius: 8px;">
                                                        <i class="fas fa-trash-alt me-1"></i> Eliminar
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <div class="py-4">
                                            <i class="fas fa-exchange-alt fa-3x mb-3 text-secondary" style="opacity: 0.35; color: #94A3B8;"></i>
                                            <p class="mb-0 fw-semibold" style="color: #64748B; font-size: 0.95rem;">
                                                No hay reglas de conversión registradas para la transición de pensums seleccionada.
                                            </p>
                                            <small class="text-muted d-block mt-1" style="font-size: 0.82rem;">
                                                Prueba cambiando los planes de estudio o los filtros en el panel lateral.
                                            </small>
                                        </div>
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
                    Mostrando {{ $reglas->firstItem() ?? 0 }} a {{ $reglas->lastItem() ?? 0 }} de {{ $reglas->total() }} reglas
                </div>
                <div>
                    {{ $reglas->links() }}
                </div>
            </div>
        </div>

        {{-- Panel Lateral de Filtros (Offcanvas) --}}
        <x-ui.filter-panel target="reglasFiltros" formId="reglas-filtros-form" headerTitle="Filtrar Reglas de Conversión">
            <form id="reglas-filtros-form" method="GET" action="{{ route('admin.conversion-reglas.index') }}" class="d-flex flex-column gap-3">
                <!-- Plan de Origen -->
                <div>
                    <label for="filtro_pensum_origen" class="form-label fw-bold text-dark mb-1" style="font-size: 0.88rem;">
                        <i class="fas fa-sign-out-alt text-primary me-1"></i> Plan de Origen
                    </label>
                    <select id="filtro_pensum_origen" name="pensum_origen_id" class="form-select">
                        @foreach($pensums as $p)
                            <option value="{{ $p->id }}" {{ $origenId == $p->id ? 'selected' : '' }}>
                                {{ $p->codigo }} - {{ $p->nombre }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted" style="font-size: 11px;">Plan desde donde provienen las calificaciones.</small>
                </div>

                <!-- Plan de Destino -->
                <div>
                    <label for="filtro_pensum_destino" class="form-label fw-bold text-dark mb-1" style="font-size: 0.88rem;">
                        <i class="fas fa-sign-in-alt text-primary me-1"></i> Plan de Destino
                    </label>
                    <select id="filtro_pensum_destino" name="pensum_destino_id" class="form-select">
                        @foreach($pensums as $p)
                            <option value="{{ $p->id }}" {{ $destinoId == $p->id ? 'selected' : '' }}>
                                {{ $p->codigo }} - {{ $p->nombre }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted" style="font-size: 11px;">Plan oficial al que se transferirá el expediente.</small>
                </div>

                <!-- Grado Destino -->
                <div>
                    <label for="filtro_grado_id" class="form-label fw-bold text-dark mb-1" style="font-size: 0.88rem;">
                        <i class="fas fa-user-graduate text-primary me-1"></i> Grado Destino
                    </label>
                    <select id="filtro_grado_id" name="grado_id" class="form-select">
                        <option value="">Todos los grados</option>
                        @foreach($grados as $g)
                            <option value="{{ $g->id }}" {{ $gradoId == $g->id ? 'selected' : '' }}>
                                {{ $g->nombre_grado ?? ($g->numero_grado ? $g->numero_grado . '° Año' : 'Grado ' . $g->id) }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted" style="font-size: 11px;">Filtra por año escolar de la materia resultante.</small>
                </div>

                <!-- Tipo de Regla -->
                <div>
                    <label for="filtro_tipo_regla" class="form-label fw-bold text-dark mb-1" style="font-size: 0.88rem;">
                        <i class="fas fa-filter text-primary me-1"></i> Tipo de Regla
                    </label>
                    <select id="filtro_tipo_regla" name="tipo_regla" class="form-select">
                        <option value="">Todos los tipos</option>
                        <option value="directa" {{ $tipo === 'directa' ? 'selected' : '' }}>Homologación Directa</option>
                        <option value="promedio" {{ $tipo === 'promedio' ? 'selected' : '' }}>Promedio de Materias</option>
                        <option value="exonerada" {{ $tipo === 'exonerada' ? 'selected' : '' }}>Exonerada (EX)</option>
                        <option value="no_cuenta" {{ $tipo === 'no_cuenta' ? 'selected' : '' }}>No se toma en cuenta</option>
                    </select>
                    <small class="text-muted" style="font-size: 11px;">Modalidad de homologación según Circular 01.</small>
                </div>
            </form>
        </x-ui.filter-panel>

    </div>

    {{-- Modal de creación --}}
    @include('admin.maestros.jose.conversion_reglas.modales.createModal')
@stop

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('.offcanvas .form-select, .modal .form-select').each(function() {
                const $el = jQuery(this);
                if ($el.hasClass('select2-hidden-accessible')) return;
                const $parent = $el.closest('.modal, .offcanvas');
                $el.select2({
                    width: '100%',
                    dropdownParent: $parent.length ? $parent : jQuery(document.body),
                    minimumResultsForSearch: 8,
                    language: { noResults: () => 'Sin resultados' }
                }).on('select2:select select2:unselect', function() {
                    this.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        }

        // Filtro en vivo de la tabla
        const inputFiltro = document.getElementById('filtroTablaConversion');
        if (inputFiltro) {
            inputFiltro.addEventListener('input', function () {
                const term = this.value.toLowerCase().trim();
                const filas = document.querySelectorAll('.table-modern tbody tr');
                filas.forEach(fila => {
                    const texto = fila.innerText.toLowerCase();
                    fila.style.display = texto.includes(term) ? '' : 'none';
                });
            });
        }

        // Si hay errores de validación, reabrir el modal que envió los datos
        @if ($errors->any())
            const modalId = @json(old('_modal', 'modalCrearRegla'));
            const modalEl = document.getElementById(modalId);
            if (modalEl && window.bootstrap) {
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.show();
            }
        @endif
    });
</script>
@stop
