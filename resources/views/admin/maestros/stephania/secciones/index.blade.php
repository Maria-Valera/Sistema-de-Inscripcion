@extends('adminlte::page')

{{ Breadcrumbs::render('admin.secciones.index') }}

@section('title', 'Gestión de Secciones')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div>
                    <h1 class="title-main">Gestión de Secciones</h1>
                    <p class="title-subtitle">
                        Panel centralizado de secciones, aulas, nóminas y cierre — Periodo
                        <strong>{{ $anioModelo?->nombre_completo ?? 'Activo' }}</strong>
                    </p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">

        @if (!\App\Support\AnioEscolarSeleccionado::esActual())
            <div class="alert alert-info alert-dismissible fade show" role="alert" style="border-left: 4px solid #17a2b8;">
                <i class="fas fa-info-circle mr-2 me-2"></i>
                Estás viendo un año escolar anterior en modo <strong>Solo Consulta</strong>. No puedes cerrar secciones ni registrar retiros.
            </div>
        @endif

        @if (session('success') || session('error') || $errors->any())
            <div class="alerts-container">
                @if (session('success'))
                    <div class="alert-modern alert-success alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="alert-content">
                            <h4>Éxito</h4>
                            <p>{{ session('success') }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert-modern alert-error alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                        <div class="alert-content">
                            <h4>Error</h4>
                            <p>{{ session('error') }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert-modern alert-error alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="alert-content">
                            <h4>Validación</h4>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        @php
            $seccionFilterFields = [
                [
                    'name' => 'grado_id',
                    'label' => 'Año / Grado',
                    'icon' => 'fas fa-graduation-cap',
                    'placeholder' => 'Todos los grados',
                    'value' => request('grado_id'),
                    'options' => $grados->map(fn ($g) => [
                        'value' => (string) $g->id,
                        'label' => $g->nombre_grado,
                    ])->values()->all(),
                ],
                [
                    'name' => 'estado',
                    'label' => 'Estado de la Sección',
                    'icon' => 'fas fa-lock',
                    'placeholder' => 'Todos los estados',
                    'value' => request('estado'),
                    'options' => [
                        ['value' => 'abierta', 'label' => 'Abierta'],
                        ['value' => 'cerrada', 'label' => 'Cerrada'],
                    ],
                ],
            ];

            $activeChips = [];
            if (request()->filled('buscar')) {
                $activeChips[] = ['name' => 'buscar', 'label' => 'Búsqueda: ' . request('buscar')];
            }
            if (request()->filled('grado_id')) {
                $gradoSel = $grados->firstWhere('id', request('grado_id'));
                if ($gradoSel) {
                    $activeChips[] = ['name' => 'grado_id', 'label' => 'Grado: ' . $gradoSel->nombre_grado];
                }
            }
            if (request()->filled('estado')) {
                $activeChips[] = ['name' => 'estado', 'label' => 'Estado: ' . ucfirst(request('estado'))];
            }

            $activeFiltersCount = collect(['grado_id', 'estado'])
                ->filter(fn ($k) => request()->filled($k))
                ->count();
        @endphp

        {{-- Panel Desplegable de Filtros (idéntico al módulo Horario) --}}
        <x-ui.filter-panel
            id="seccionFilterPanel"
            title="Filtros de Secciones"
            :action="route('admin.secciones.index')"
            external-search-selector="#seccionQuickSearch"
            :filters="$seccionFilterFields"
            results-target="#seccionesResultadosWrapper"
        />

        {{-- Chips de filtros activos --}}
        <div data-filter-sync-id="seccionesActiveChips">
            @if (!empty($activeChips))
                <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
                    <span class="text-muted fw-semibold" style="font-size: 0.82rem;">Filtros aplicados:</span>
                    @foreach ($activeChips as $chip)
                        <span class="filter-chip-saas">
                            <span>{{ $chip['label'] }}</span>
                            <button type="button"
                                class="filter-chip-remove"
                                data-panel-id="seccionFilterPanel"
                                data-quick-remove-filter="{{ $chip['name'] }}"
                                aria-label="Quitar {{ $chip['label'] }}">
                                &times;
                            </button>
                        </span>
                    @endforeach
                    <button type="button"
                        class="btn-clear-chips ms-1"
                        data-panel-id="seccionFilterPanel"
                        data-quick-remove-filter="__all__">
                        Limpiar todo
                    </button>
                </div>
            @endif
        </div>

        {{-- Listado de Secciones con Botón Filtrar y Barra de Búsqueda (estilo Horario) --}}
        <x-ui.data-table
            title="Listado de Secciones"
            :subtitle="$secciones->total() . ' registros encontrados'"
            sync-count-id="seccionesTotalCount"
            icon="fas fa-list-ul"
            search-id="seccionQuickSearch"
            search-name="buscar"
            :search-value="request('buscar', '')"
            search-placeholder="Buscar sección, grado o aula..."
            results-wrapper-id="seccionesResultadosWrapper"
        >
            <x-slot:headerActions>
                <x-ui.filter-bar target="seccionFilterPanel" label="Filtrar" :active-count="$activeFiltersCount" />
            </x-slot:headerActions>

            <x-slot:thead>
                <tr class="text-center">
                    <th class="text-center" style="width: 64px;">#</th>
                    <th class="text-center">Grado / Año</th>
                    <th class="text-center">Sección</th>
                    <th class="text-center">Aula</th>
                    <th class="text-center">Inscritos</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center" style="width: 110px;">Acciones</th>
                </tr>
            </x-slot:thead>

            @if ($secciones->isEmpty())
                <tr class="row-empty">
                    <td colspan="7">
                        <div class="empty-state-saas">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <h5 class="fw-bold mb-1">No hay secciones registradas</h5>
                            <p class="text-muted mb-0">No se encontraron secciones para los filtros seleccionados</p>
                        </div>
                    </td>
                </tr>
            @else
                @foreach ($secciones as $index => $seccion)
                    @php
                        $estaCerrada = $seccion->estado === 'cerrada';
                        $aulaNombre = $seccion->aulaFija?->aula?->nombre_aula ?? 'Sin asignar';
                        $maxSeccion = $seccion->grado?->max_seccion ?? '—';
                    @endphp
                    <tr class="text-center">
                        <td>{{ $secciones->firstItem() + $index }}</td>
                        <td>{{ $seccion->grado?->nombre_grado ?? 'N/A' }}</td>
                        <td class="fw-bold text-dark">{{ $seccion->nombre }}</td>
                        <td>
                            @if ($aulaNombre === 'Sin asignar')
                                <span class="text-muted"><i class="fas fa-door-closed me-1"></i>{{ $aulaNombre }}</span>
                            @else
                                <span><i class="fas fa-door-open text-secondary me-1"></i>{{ $aulaNombre }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary rounded-pill px-3 py-1">
                                <i class="fas fa-user-graduate me-1"></i> {{ $seccion->inscripciones_activas_count }} / {{ $maxSeccion }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $estaCerrada ? 'bg-danger' : 'bg-success' }} rounded-pill px-3 py-1">
                                {{ $estaCerrada ? 'Cerrada' : 'Abierta' }}
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons justify-content-center">
                                <a href="{{ route('admin.secciones.show', $seccion->id) }}"
                                   class="action-btn btn-edit"
                                   title="Ver Detalle">
                                    <i class="fas fa-eye"></i>
                                </a>

                                @if (!$estaCerrada && \App\Support\AnioEscolarSeleccionado::esActual())
                                    @can('inscripciones_listas.gestionar')
                                        <button type="button"
                                                class="action-btn btn-delete btn-abrir-cerrar-seccion"
                                                style="color: #DC2626 !important;"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalCerrarSeccion"
                                                data-action="{{ route('admin.inscripciones.cerrar-seccion', $seccion->id) }}"
                                                data-seccion="{{ ($seccion->grado?->nombre_grado ?? 'Grado') . ' - Sección ' . $seccion->nombre }}"
                                                title="Cerrar Sección">
                                            <i class="fas fa-lock" style="color: #DC2626 !important;"></i>
                                        </button>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            @endif
        </x-ui.data-table>

        @if ($secciones->hasPages())
            <div class="pagination-wrapper mt-3 d-flex justify-content-center">
                <nav aria-label="Paginación de secciones">
                    <ul class="pagination">
                        @if ($secciones->onFirstPage())
                            <li class="page-item disabled" aria-disabled="true">
                                <span class="page-link">&lsaquo;</span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $secciones->previousPageUrl() }}" rel="prev">&lsaquo;</a>
                            </li>
                        @endif

                        @foreach ($secciones->getUrlRange(1, $secciones->lastPage()) as $page => $url)
                            @if ($page == $secciones->currentPage())
                                <li class="page-item active" aria-current="page">
                                    <span class="page-link">{{ $page }}</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                </li>
                            @endif
                        @endforeach

                        @if ($secciones->hasMorePages())
                            <li class="page-item">
                                <a class="page-link" href="{{ $secciones->nextPageUrl() }}" rel="next">&rsaquo;</a>
                            </li>
                        @else
                            <li class="page-item disabled" aria-disabled="true">
                                <span class="page-link">&rsaquo;</span>
                            </li>
                        @endif
                    </ul>
                </nav>
            </div>
        @endif
    </div>

    {{-- Modal de Confirmación: Cerrar Sección (diseño moderno SaaS) --}}
    <div class="modal fade" id="modalCerrarSeccion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0 !important; border-radius: 14px !important; overflow: hidden !important;">
                <form id="formCerrarSeccion" method="POST" action="">
                    @csrf
                    <div class="modal-header d-flex align-items-center justify-content-between p-3 px-4" style="background-color: #FFFFFF !important; border-bottom: 1px solid #E2E8F0 !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="d-inline-flex align-items-center justify-content-center"
                                 style="width: 42px; height: 42px; min-width: 42px; border-radius: 10px; background-color: #FEF2F2 !important; color: #DC2626 !important; font-size: 1.15rem;">
                                <i class="fas fa-lock"></i>
                            </div>
                            <div>
                                <h5 class="modal-title m-0 fw-bold" style="color: #1E293B !important; font-size: 1.1rem;">Confirmar Cierre de Sección</h5>
                                <p class="m-0 text-muted" style="font-size: 0.8rem;">Consolidación de nómina oficial</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" style="font-size: 0.85rem; box-shadow: none;"></button>
                    </div>
                    <div class="modal-body p-4" style="background-color: #FFFFFF !important;">
                        <p class="mb-3 text-dark" style="font-size: 0.96rem;">
                            ¿Estás seguro de cerrar <strong id="cerrarSeccionNombre">—</strong>?
                        </p>
                        <div class="p-3 rounded-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; font-size: 0.85rem;">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Al cerrarse se consolidarán automáticamente los números de lista de los estudiantes activos y no se podrán inscribir más estudiantes en esta sección.
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-2 px-4 py-3" style="background-color: #F8FAFC !important; border-top: 1px solid #E2E8F0 !important;">
                        <button type="button" class="btn btn-light border px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px; color: #475569;">Cancelar</button>
                        <button type="submit" class="btn btn-danger px-4 fw-semibold" style="border-radius: 8px;">
                            <i class="fas fa-lock me-1"></i> Sí, Cerrar Sección
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formCerrar = document.getElementById('formCerrarSeccion');
    const cerrarNombreSpan = document.getElementById('cerrarSeccionNombre');

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-abrir-cerrar-seccion');
        if (!btn) return;
        formCerrar.action = btn.dataset.action;
        cerrarNombreSpan.textContent = btn.dataset.seccion;
    });
});
</script>
@stop
