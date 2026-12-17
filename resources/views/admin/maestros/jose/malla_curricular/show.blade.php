@extends('adminlte::page')

{{ Breadcrumbs::render('admin.pensums.malla', $pensum) }}

@section('title', 'Malla: ' . $pensum->codigo)

@push('css')
    <link rel="stylesheet" href="{{ asset('css/malla-custom.css') }}?v={{ @filemtime(public_path('css/malla-custom.css')) }}">
    <style>
        #tabla-malla th,
        #tabla-malla td {
            padding: 6px 8px !important;
            vertical-align: middle !important;
        }
        #tabla-malla th { font-size: 12px !important; }
        #tabla-malla td { font-size: 13px !important; }
    </style>
@endpush

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <h1 class="title-main">Malla Curricular</h1>
                    <p class="title-subtitle">
                        <strong>{{ $pensum->codigo }}</strong> — {{ $pensum->nombre }}
                        @if($pensum->es_vigente)
                            <span class="badge badge-success ml-2 me-2" style="font-size: 0.75rem;">★ Vigente</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2" style="gap: 0.5rem;">
                <a href="{{ route('admin.pensums.index') }}"
                   class="btn btn-outline-secondary btn-sm"
                   style="border-radius: 8px; font-weight: 600;">
                    <i class="fas fa-arrow-left mr-1 me-1"></i> Volver a Pensums
                </a>
                @can('malla_curricular.gestionar')
                    <button type="button" class="btn-create" data-bs-toggle="modal" data-bs-target="#modalCrearMalla">
                        <i class="fas fa-plus"></i>
                        <span>Nueva Asignatura</span>
                    </button>
                @endcan
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
    <style>
        .badge-orden {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #cbd5e1;
        }
        .badge-literal,
        .badge-numerica {
            display: inline-flex !important;
            align-items: center;
            white-space: nowrap !important;
            gap: 0.4rem;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.82rem;
            font-weight: 600;
            line-height: 1.2;
        }
        .badge-literal {
            background-color: #fdf2f8;
            color: #be185d;
            border: 1px solid #fbcfe8;
        }
        .badge-numerica {
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .filter-panel {
            background: #ffffff;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            margin-bottom: 1.25rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }
        .badge-grado {
            background-color: #f1f5f9;
            color: #0f172a !important;
            border: 1px solid #cbd5e1;
            font-weight: 700;
            padding: 0.3rem 0.65rem;
            border-radius: 6px;
            font-size: 0.85rem;
            display: inline-block;
        }
        .table-modern td {
            color: #1e293b !important;
        }
        .modal-body-create,
        .modal-body-edit,
        .modal-body-view {
            max-height: calc(88vh - 140px) !important;
            overflow-y: auto !important;
        }
        .modal-body-create::-webkit-scrollbar,
        .modal-body-edit::-webkit-scrollbar,
        .modal-body-view::-webkit-scrollbar {
            width: 8px;
        }
        .modal-body-create::-webkit-scrollbar-thumb,
        .modal-body-edit::-webkit-scrollbar-thumb,
        .modal-body-view::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 4px;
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

        {{-- Panel de Filtros (grado y búsqueda, pensum bloqueado) --}}
        <div class="filter-panel">
            <form action="{{ route('admin.pensums.malla', $pensum) }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label font-weight-bold text-muted small mb-1">
                        <i class="fas fa-graduation-cap text-primary mr-1"></i> Plan de Estudio (Pensum)
                    </label>
                    <div class="form-control form-control-sm d-flex align-items-center"
                         style="background: #f1f5f9; color: #64748b; cursor: not-allowed; border-radius: 8px;">
                        <i class="fas fa-lock text-muted mr-2 me-2" style="font-size: 0.8rem;"></i>
                        {{ $pensum->codigo }} — {{ $pensum->nombre }}
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label font-weight-bold text-muted small mb-1">
                        <i class="fas fa-user-graduate text-primary mr-1"></i> Grado / Año Escolar
                    </label>
                    <select name="grado_id" class="form-select form-select-sm" onchange="this.form.submit()" style="color: #0f172a !important; background-color: #ffffff !important;">
                        <option value="">Todos los años escolares (grados)</option>
                        @foreach($grados as $g)
                            <option value="{{ $g->id }}" {{ $gradoId == $g->id ? 'selected' : '' }} style="color: #0f172a !important;">
                                {{ $g->nombre_grado ?? ($g->numero_grado ? $g->numero_grado . '° Año' : 'Grado ' . $g->id) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label font-weight-bold text-muted small mb-1">
                        <i class="fas fa-search text-primary mr-1"></i> Buscar Asignatura
                    </label>
                    <div class="input-group input-group-sm">
                        <input type="text"
                               name="buscar"
                               class="form-control"
                               placeholder="Nombre o siglas..."
                               value="{{ $busqueda }}">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-1 text-end">
                    @if(!empty($gradoId) || !empty($busqueda))
                        <a href="{{ route('admin.pensums.malla', $pensum) }}" class="btn btn-outline-secondary btn-sm w-100" title="Restablecer">
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tarjeta Principal con Listado --}}
        <div class="card-modern">
            <div class="card-header-modern">
                <div class="header-left">
                    <div class="header-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div>
                        <h3>Malla Curricular: {{ $pensum->codigo }} - {{ $pensum->nombre }}</h3>
                        <p>{{ $mallas->total() }} asignaturas registradas</p>
                    </div>
                </div>
            </div>

            <div class="card-body-modern p-0">
                <div class="table-wrapper" style="overflow-x: hidden !important; min-width: 0 !important; max-width: 100% !important;">
                    <table id="tabla-malla" class="table table-modern" style="width: 100% !important; table-layout: fixed !important; min-width: 0 !important; max-width: 100% !important; margin-bottom: 0;">
                        <thead>
                            <tr style="text-align: center">
                                <th>Orden</th>
                                <th class="d-none d-md-table-cell">Código</th>
                                <th class="d-none d-lg-table-cell">Grado</th>
                                <th class="text-start" style="text-align: left;">Área de Formación</th>
                                <th class="text-center">Horas</th>
                                <th class="text-center">Mínima</th>
                                <th class="d-none d-lg-table-cell">Componente</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody style="text-align: center">
                            @php $currentGradoId = null; @endphp
                            @forelse ($mallas as $malla)
                                @if (empty($gradoId) && $currentGradoId !== $malla->grado_id)
                                    @php $currentGradoId = $malla->grado_id; @endphp
                                    <tr style="background-color: #f1f5f9; border-top: 2px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                                        <td colspan="8" class="text-start text-left py-2 px-3 font-weight-bold" style="color: #0f172a !important; background-color: #f1f5f9 !important; font-size: 0.95rem;">
                                            <i class="fas fa-graduation-cap text-primary mr-2 me-2"></i>
                                            <strong>{{ $malla->grado ? ($malla->grado->nombre_grado ?? ($malla->grado->numero_grado . '° Año de Educación Media General')) : 'Año ' . $malla->grado_id }}</strong>
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td>
                                        <span class="badge-orden">{{ $malla->orden }}</span>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <span class="font-monospace font-weight-bold text-dark" style="font-size: 13px;">{{ $malla->codigo }}</span>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="text-muted" style="font-size: 12px;">
                                            {{ $malla->grado ? ($malla->grado->nombre_grado ?? ($malla->grado->numero_grado . '° Año')) : 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="text-start col-area-formacion" style="text-align: left; white-space: normal !important; word-wrap: break-word !important;">
                                        <div class="font-weight-bold text-dark" style="font-size: 14px;">{{ $malla->area_formacion->nombre_area_formacion ?? 'N/A' }}</div>
                                        <small class="text-muted" style="font-size: 12px;">Siglas: {{ $malla->area_formacion->siglas ?? '-' }}</small>
                                    </td>
                                    <td class="text-center">
                                        @if($malla->horas)
                                            <span class="font-weight-bold" style="font-size: 14px;">{{ $malla->horas }} h</span>
                                        @else
                                            <span class="text-muted font-italic">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($malla->escala === 'literal')
                                            <span class="font-weight-bold text-success" style="font-size: 14px;">C</span>
                                        @else
                                            <span class="font-weight-bold text-success" style="font-size: 14px;">{{ number_format($malla->nota_aprobatoria, 0) }} pts</span>
                                        @endif
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <small class="text-muted">{{ $malla->componente ?: 'Formación General' }}</small>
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
                                                            <i class="fas fa-eye me-2 mr-2"></i>
                                                            Ver detalles
                                                        </button>
                                                    </li>
                                                    @can('malla_curricular.gestionar')
                                                        <li>
                                                            <button class="dropdown-item d-flex align-items-center text-warning"
                                                                    type="button"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#modalEditarMalla{{ $malla->id }}"
                                                                    title="Editar">
                                                                <i class="fas fa-edit me-2 mr-2"></i>
                                                                Editar
                                                            </button>
                                                        </li>
                                                        <li>
                                                            <button class="dropdown-item d-flex align-items-center text-danger"
                                                                    type="button"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#confirmarEliminarMalla{{ $malla->id }}"
                                                                    title="Remover de la malla">
                                                                <i class="fas fa-trash-alt me-2 mr-2"></i>
                                                                Remover
                                                            </button>
                                                        </li>
                                                    @endcan
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                {{-- Modales de Fila --}}
                                @include('admin.maestros.jose.malla_curricular.modales.showModal', ['malla' => $malla])
                                @include('admin.maestros.jose.malla_curricular.modales.editModal', ['malla' => $malla, 'lockedPensum' => $pensum])

                                {{-- Modal Confirmar Eliminación --}}
                                <div class="modal fade" id="confirmarEliminarMalla{{ $malla->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content modal-modern shadow-lg border-0" style="border-radius: 16px; overflow: hidden;">
                                            <div class="modal-header-delete py-3 px-4 d-flex align-items-center">
                                                <div class="modal-icon-delete" style="width: 40px; height: 40px; min-width: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0;">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                </div>
                                                <div class="ml-3 me-auto">
                                                    <h5 class="modal-title-delete mb-0" style="font-size: 1.15rem; font-weight: 700;">Remover de la Malla</h5>
                                                    <small class="text-muted" style="font-size: 0.8rem;">{{ $malla->area_formacion->nombre_area_formacion ?? '' }}</small>
                                                </div>
                                                <button type="button" class="btn-close-modal ml-auto" data-bs-dismiss="modal" aria-label="Cerrar" style="background: transparent; border: none; font-size: 1.1rem;">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                            <div class="modal-body-delete p-4">
                                                <p>¿Deseas remover el área <strong>{{ $malla->area_formacion->nombre_area_formacion ?? '' }}</strong> de <strong>{{ $malla->grado->nombre_grado ?? '' }}</strong> en el plan <strong>{{ $malla->pensum->codigo ?? '' }}</strong>?</p>
                                                <p class="delete-warning mb-0">Esta acción desvinculará la asignatura del plan de estudio seleccionado.</p>
                                            </div>
                                            <div class="modal-footer-delete py-3 px-4 d-flex justify-content-end align-items-center border-top" style="background: #f9fafb; gap: 0.75rem;">
                                                <form action="{{ route('admin.malla-curricular.destroy', $malla) }}" method="POST" class="w-100 d-flex justify-content-end gap-2">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="_redirect_to" value="{{ route('admin.pensums.malla', $pensum) }}">
                                                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal" style="border-radius: 8px;">
                                                        Cancelar
                                                    </button>
                                                    <button type="submit" class="btn btn-danger px-3 shadow-sm" style="border-radius: 8px;">
                                                        <i class="fas fa-trash-alt mr-1"></i> Remover
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="fas fa-layer-group fa-3x mb-3 text-secondary" style="opacity: 0.3;"></i>
                                        <p class="mb-0">No hay asignaturas configuradas para este pensum con los filtros seleccionados.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Paginación --}}
                <div class="card-footer-modern">
                    <div class="pagination-info">
                        Mostrando {{ $mallas->firstItem() ?? 0 }} a {{ $mallas->lastItem() ?? 0 }} de {{ $mallas->total() }} asignaturas
                    </div>
                    <div>
                        @if ($mallas->hasPages())
                            <nav aria-label="Navegación de páginas">
                                <ul class="pagination mb-0">
                                    {{-- Anterior --}}
                                    @if ($mallas->onFirstPage())
                                        <li class="page-item disabled" aria-disabled="true">
                                            <span class="page-link" aria-hidden="true">&laquo;</span>
                                        </li>
                                    @else
                                        <li class="page-item">
                                            <a class="page-link" href="{{ $mallas->previousPageUrl() }}" rel="prev">&laquo;</a>
                                        </li>
                                    @endif

                                    {{-- Números de página --}}
                                    @foreach ($mallas->getUrlRange(1, $mallas->lastPage()) as $page => $url)
                                        @if ($page == $mallas->currentPage())
                                            <li class="page-item active" aria-current="page">
                                                <span class="page-link">{{ $page }}</span>
                                            </li>
                                        @else
                                            <li class="page-item">
                                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                            </li>
                                        @endif
                                    @endforeach

                                    {{-- Siguiente --}}
                                    @if ($mallas->hasMorePages())
                                        <li class="page-item">
                                            <a class="page-link" href="{{ $mallas->nextPageUrl() }}" rel="next">&raquo;</a>
                                        </li>
                                    @else
                                        <li class="page-item disabled" aria-disabled="true">
                                            <span class="page-link" aria-hidden="true">&raquo;</span>
                                        </li>
                                    @endif
                                </ul>
                            </nav>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Modal de creación (pensum bloqueado) --}}
    @include('admin.maestros.jose.malla_curricular.modales.createModal', ['lockedPensum' => $pensum])

    {{-- Modal de crear Área de Formación desde esta vista --}}
    @include('admin.maestros.jose.malla_curricular.modales.createAreaFormacionModal', ['pensum' => $pensum, 'aulas' => $aulas])
@stop
