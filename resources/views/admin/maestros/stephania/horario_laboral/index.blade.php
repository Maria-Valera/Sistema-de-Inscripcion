@extends('adminlte::page')

@section('title', 'Horario Laboral')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/horario-pilot.css') }}?v={{ @filemtime(public_path('css/horario-pilot.css')) }}">
    <style>
        #personalTableCard .card-saas-tools {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        #personalTableCard .card-saas-tools > .personal-action-btn {
            order: 1;
        }
        #personalTableCard .card-saas-tools > .search-pill-saas {
            order: 2;
        }
        #personalTableCard .card-saas-tools > .personal-filter-btn-wrap {
            order: 3;
        }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap flex-lg-nowrap gap-3">
            <div class="header-title" style="min-width: 0; flex: 1 1 auto;">
                <div class="icon-wrapper flex-shrink-0">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div>
                    <h1 class="title-main">Horario Laboral</h1>
                    <p class="title-subtitle">
                        Gestión de bloques y responsabilidades para personal administrativo y obrero
                        @if($anio)
                            &bull; Año {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                        @endif
                    </p>
                </div>
            </div>
            @can('horario_laboral.gestionar')
                <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                    <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#modalGenerarHorarios" onclick="if(window.jQuery && !window.bootstrap) jQuery('#modalGenerarHorarios').modal('show');">
                        <i class="fas fa-magic"></i>
                        <span>Generar horarios del personal</span>
                    </button>
                    <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#modalEnviarCorreosMasivo" onclick="if(window.jQuery && !window.bootstrap) jQuery('#modalEnviarCorreosMasivo').modal('show');">
                        <i class="fas fa-paper-plane"></i>
                        <span>Enviar horarios por correo</span>
                    </button>
                </div>
            @endcan
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px;">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px;">
                <i class="fas fa-exclamation-circle me-2"></i>{{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @php
            $activeFiltersCount = $tipo !== '' ? 1 : 0;
            $personalFilterFields = [
                [
                    'name'        => 'tipo',
                    'label'       => 'Tipo de personal',
                    'icon'        => 'fas fa-user-tag',
                    'placeholder' => 'Todos los tipos',
                    'value'       => $tipo,
                    'options'     => [
                        ['value' => 'administrativo', 'label' => 'Administrativo'],
                        ['value' => 'obrero', 'label' => 'Obrero'],
                    ],
                ],
            ];

            $activeChips = [];
            if ($buscar !== '') {
                $activeChips[] = ['name' => 'buscar', 'label' => 'Búsqueda: ' . $buscar];
            }
            if ($tipo !== '') {
                $activeChips[] = ['name' => 'tipo', 'label' => 'Tipo: ' . ucfirst($tipo)];
            }
        @endphp

        <x-ui.filter-panel
            id="personalFilterPanel"
            title="Filtros de Personal"
            :action="route('admin.horario-laboral.index')"
            external-search-selector="#personalQuickSearch"
            :filters="$personalFilterFields"
            results-target="#personalResultadosWrapper"
        />

        <div data-filter-sync-id="personalActiveChips">
            @if(!empty($activeChips))
                <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
                    <span class="text-muted fw-semibold" style="font-size: 0.82rem;">Filtros aplicados:</span>
                    @foreach($activeChips as $chip)
                        <span class="filter-chip-saas">
                            <span>{{ $chip['label'] }}</span>
                            <button type="button"
                                class="filter-chip-remove"
                                data-panel-id="personalFilterPanel"
                                data-quick-remove-filter="{{ $chip['name'] }}"
                                aria-label="Quitar {{ $chip['label'] }}">
                                &times;
                            </button>
                        </span>
                    @endforeach
                    <button type="button"
                        class="btn-clear-chips ms-1"
                        data-panel-id="personalFilterPanel"
                        data-quick-remove-filter="__all__">
                        Limpiar todo
                    </button>
                </div>
            @endif
        </div>

        {{-- Tabla de Personal --}}
        <x-ui.data-table
            id="personalTableCard"
            title="Listado de Personal"
            :subtitle="$personales->total() . ' registros encontrados'"
            sync-count-id="personalTotalCount"
            icon="fas fa-list"
            search-id="personalQuickSearch"
            search-name="buscar"
            :search-value="$buscar"
            search-placeholder="Nombre, apellido o cédula..."
            results-wrapper-id="personalResultadosWrapper"
        >
            <x-slot:headerActions>
                @can('horario_laboral.gestionar')
                    <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1 personal-action-btn" style="border-radius: 8px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#modalRegistrarPersonal" onclick="if(window.jQuery && !window.bootstrap) jQuery('#modalRegistrarPersonal').modal('show');">
                        <i class="fas fa-user-plus"></i>
                        <span>Registrar Personal</span>
                    </button>
                @endcan
                <button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1 personal-action-btn" style="border-radius: 8px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#modalReportePdfLaboral" onclick="if(window.jQuery && !window.bootstrap) jQuery('#modalReportePdfLaboral').modal('show');">
                    <i class="fas fa-file-pdf"></i>
                    <span>Reporte PDF</span>
                </button>
                <span class="personal-filter-btn-wrap d-inline-flex">
                    <x-ui.filter-bar target="personalFilterPanel" label="Filtrar" :active-count="$activeFiltersCount" />
                </span>
            </x-slot:headerActions>

            <x-slot:thead>
                <tr>
                    <th class="text-center" style="width: 60px;">#</th>
                    <th class="text-start">Personal</th>
                    <th class="text-center">Tipo</th>
                    <th class="text-center">Jornada</th>
                    <th class="text-center">Bloques Asignados</th>
                    <th class="text-center" style="width: 190px;">Acciones</th>
                </tr>
            </x-slot:thead>

            @forelse($personales as $idx => $item)
                @php
                    $persona = $item->persona;
                    $nombre = trim(($persona?->primer_nombre ?? '') . ' ' . ($persona?->primer_apellido ?? ''));
                    $cedula = $persona?->cedula_formateada ?? 'S/D';
                    $esAdmin = $item->tipo === 'administrativo';
                    $jornada = $item->tipo_jornada ?: 'completa';
                    $rangoParcial = $jornada === 'parcial' ? $item->rangoParcial($maxBloques ?? 8) : null;
                    $jornadaBadge = match ($jornada) {
                        'parcial'  => ['bg' => '#FEF3C7', 'color' => '#92400E', 'border' => '#FDE68A', 'label' => "Parcial · B{$rangoParcial['inicio']}–B{$rangoParcial['fin']}"],
                        'rotativa' => ['bg' => '#DBEAFE', 'color' => '#1E40AF', 'border' => '#BFDBFE', 'label' => 'Rotativa'],
                        default    => ['bg' => '#DCFCE7', 'color' => '#166534', 'border' => '#BBF7D0', 'label' => 'Completa'],
                    };
                @endphp
                <tr>
                    <td class="text-center text-muted fw-semibold">
                        {{ $personales->firstItem() + $idx }}
                    </td>
                    <td class="text-start">
                        <div class="fw-bold" style="color: #1E293B;">
                            {{ $nombre !== '' ? $nombre : 'Sin nombre' }}
                            @if(isset($modificadosIds) && $modificadosIds->has($item->id))
                                <span class="text-primary fw-normal small ms-1">&bull; Horario modificado</span>
                            @elseif(isset($overridesIds) && $overridesIds->has($item->id))
                                <span class="text-muted fw-normal small ms-1">&bull; Generado</span>
                            @elseif($jornada === 'rotativa')
                                <span class="text-muted fw-normal small ms-1">&bull; Pendiente por rotativa</span>
                            @else
                                <span class="text-muted fw-normal small ms-1">&bull; Sin generar</span>
                            @endif
                        </div>
                        <div class="small text-muted">
                            {{ $cedula }}
                            @if(!empty($item->cargo))
                                &bull; <span class="fw-semibold text-secondary">{{ $item->cargo }}</span>
                            @endif
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill px-3 py-2" style="background-color: {{ $esAdmin ? '#EFF6FF' : '#F1F5F9' }}; color: {{ $esAdmin ? '#1E3A8A' : '#334155' }}; border: 1px solid {{ $esAdmin ? '#BFDBFE' : '#CBD5E1' }}; font-weight: 600;">
                            {{ ucfirst($item->tipo) }}
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill px-3 py-2" style="background-color: {{ $jornadaBadge['bg'] }}; color: {{ $jornadaBadge['color'] }}; border: 1px solid {{ $jornadaBadge['border'] }}; font-weight: 600;">
                            {{ $jornadaBadge['label'] }}
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill px-3 py-2 {{ $item->bloques_count > 0 ? 'bg-success bg-opacity-10 text-success border border-success' : 'bg-secondary bg-opacity-10 text-secondary border border-secondary' }}">
                            {{ $item->bloques_count }} {{ $item->bloques_count === 1 ? 'bloque' : 'bloques' }}
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="d-inline-flex align-items-center gap-1">
                            <a href="{{ route('admin.horario-laboral.show', $item->id) }}" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;" title="Ver / Asignar" aria-label="Ver / Asignar">
                                <i class="fas fa-calendar-alt"></i>
                            </a>
                            @if(isset($modificadosIds) && $modificadosIds->has($item->id))
                                <a href="{{ route('admin.horario-laboral.pdf.individual', $item->id) }}" target="_blank" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;" title="Descargar PDF individual (horario modificado)">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr class="row-empty">
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="fas fa-user-clock fa-2x mb-2 opacity-50"></i>
                        <p class="mb-0">No se encontró personal activo con los filtros seleccionados.</p>
                    </td>
                </tr>
            @endforelse
        </x-ui.data-table>

        @if($personales->hasPages())
            <div class="mt-3 d-flex justify-content-end">
                {{ $personales->links() }}
            </div>
        @endif
    </div>

    @can('horario_laboral.gestionar')
        {{-- Modal Registrar Personal --}}
        <div class="modal fade" id="modalRegistrarPersonal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold" style="color: #1E293B;">
                            <i class="fas fa-user-plus text-primary me-2"></i>Registrar Personal
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.horario-laboral.personal.store') }}">
                        @csrf
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-4">
                                    <label class="form-label-modern" for="reg_tipo_doc">
                                        <i class="fas fa-id-card text-primary me-1"></i> Doc.
                                    </label>
                                    <select name="tipo_documento_id" id="reg_tipo_doc" class="form-select select-modern w-100" required>
                                        @foreach($tiposDocumento as $td)
                                            <option value="{{ $td->id }}">{{ $td->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-8">
                                    <label class="form-label-modern" for="reg_cedula">
                                        <i class="fas fa-hashtag text-primary me-1"></i> Cédula
                                    </label>
                                    <div class="input-group">
                                        <input type="text" name="numero_documento" id="reg_cedula" class="form-control form-control-modern" maxlength="8" inputmode="numeric" pattern="[0-9]{1,8}" placeholder="Ej. 21000048" required>
                                        <button type="button" id="btnBuscarCedulaPersonal" class="btn btn-outline-primary" style="border-radius: 0 10px 10px 0;" title="Buscar persona existente">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                    <small id="reg_persona_estado" class="text-muted d-block mt-1"></small>
                                </div>
                                <div class="col-6">
                                    <label class="form-label-modern" for="reg_nombre">
                                        <i class="fas fa-user text-primary me-1"></i> Nombre
                                    </label>
                                    <input type="text" name="primer_nombre" id="reg_nombre" class="form-control form-control-modern" maxlength="50" placeholder="Ej. María">
                                </div>
                                <div class="col-6">
                                    <label class="form-label-modern" for="reg_apellido">
                                        <i class="fas fa-user text-primary me-1"></i> Apellido
                                    </label>
                                    <input type="text" name="primer_apellido" id="reg_apellido" class="form-control form-control-modern" maxlength="50" placeholder="Ej. Pérez">
                                </div>
                                <div class="col-6">
                                    <label class="form-label-modern" for="reg_telefono">
                                        <i class="fas fa-phone text-primary me-1"></i> Teléfono (opcional)
                                    </label>
                                    <input type="text" name="telefono" id="reg_telefono" class="form-control form-control-modern" maxlength="20" placeholder="Ej. 04141234567">
                                </div>
                                <div class="col-6">
                                    <label class="form-label-modern" for="reg_email">
                                        <i class="fas fa-envelope text-primary me-1"></i> Correo electrónico (opcional)
                                    </label>
                                    <input type="email" name="email" id="reg_email" class="form-control form-control-modern" maxlength="150" placeholder="ej. carolina@liceo.edu.ve">
                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                        Se usará para enviar el horario laboral. Si la persona tiene usuario, se usa su email de usuario como respaldo.
                                    </small>
                                </div>
                                <div class="col-6">
                                    <label class="form-label-modern" for="reg_tipo">
                                        <i class="fas fa-user-tag text-primary me-1"></i> Tipo
                                    </label>
                                    <select name="tipo" id="reg_tipo" class="form-select select-modern w-100" required>
                                        <option value="administrativo">Administrativo</option>
                                        <option value="obrero">Obrero</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label-modern" for="reg_cargo">
                                        <i class="fas fa-briefcase text-primary me-1"></i> Cargo (opcional)
                                    </label>
                                    <select name="cargo" id="reg_cargo" class="form-select select-modern w-100">
                                        <option value="">Sin cargo específico</option>
                                        @foreach(\App\Models\Personal::CARGOS as $cargoOpt)
                                            <option value="{{ $cargoOpt }}">{{ $cargoOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label-modern" for="reg_jornada">
                                        <i class="fas fa-clock text-primary me-1"></i> Tipo de jornada
                                    </label>
                                    <select name="tipo_jornada" id="reg_jornada" class="form-select select-modern w-100" required>
                                        <option value="completa">Completa</option>
                                        <option value="parcial">Parcial</option>
                                        <option value="rotativa">Rotativa</option>
                                    </select>
                                </div>
                                <div class="col-6 d-none" id="grupo_bloques_por_dia">
                                    <label class="form-label-modern" for="reg_bloques_dia">
                                        <i class="fas fa-layer-group text-primary me-1"></i> Bloques por día
                                    </label>
                                    <input type="number" name="bloques_por_dia" id="reg_bloques_dia" class="form-control form-control-modern" min="1" max="20" placeholder="Ej. 4">
                                </div>
                                <div class="col-6 d-none" id="grupo_bloque_inicio">
                                    <label class="form-label-modern" for="reg_bloque_inicio">
                                        <i class="fas fa-hourglass-start text-primary me-1"></i> Bloque de inicio
                                    </label>
                                    <select name="bloque_inicio" id="reg_bloque_inicio" class="form-select select-modern w-100">
                                        <option value="">Bloque 1 (por defecto)</option>
                                        @foreach(($bloquesConfig ?? collect()) as $numB => $infoB)
                                            <option value="{{ $numB }}">Bloque {{ $numB }} ({{ $infoB['inicio'] }} - {{ $infoB['fin'] }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" style="background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-save me-1"></i> Guardar Personal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal Generar Horarios del Personal --}}
        <div class="modal fade" id="modalGenerarHorarios" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold" style="color: #1E293B;">
                            <i class="fas fa-magic text-primary me-2"></i>Generar horarios del personal
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.horario-laboral.generar') }}">
                        @csrf
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary d-block">Modo de generación</label>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="modo" id="modo_faltantes" value="faltantes" checked>
                                    <label class="form-check-label fw-semibold text-dark" for="modo_faltantes">
                                        Solo personas sin horario (recomendado)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="modo" id="modo_sobrescribir" value="sobrescribir">
                                    <label class="form-check-label fw-semibold text-dark" for="modo_sobrescribir">
                                        Sobrescribir todos
                                    </label>
                                </div>
                            </div>
                            <div class="alert alert-light border text-muted small mb-0">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                Los rotativos se omiten; los parciales se generan con sus bloques por día.
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" style="background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-check me-1"></i> Generar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        {{-- Modal Enviar Horarios por Correo (Bulk) --}}
        <div class="modal fade" id="modalEnviarCorreosMasivo" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold" style="color: #1E293B;">
                            <i class="fas fa-paper-plane text-primary me-2"></i>Enviar horarios por correo
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.horario-laboral.enviar-correos-masivo') }}">
                        @csrf
                        <div class="modal-body p-4">
                            <p class="mb-2 text-dark">
                                Se enviará el horario a todas las personas activas del año que tengan correo registrado. ¿Continuar?
                            </p>
                            <div class="alert alert-light border text-muted small mb-0">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                Las personas sin correo se omitirán y se reportarán.
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" style="background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-paper-plane me-1"></i> Enviar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    {{-- Modal Reporte PDF Individual por Filtros --}}
    <div class="modal fade" id="modalReportePdfLaboral" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold" style="color: #1E293B;">
                        <i class="fas fa-file-pdf text-danger me-2"></i>Generar Reporte PDF de Horario Laboral
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form method="GET" action="{{ route('admin.horario-laboral.pdf.consolidado') }}" target="_blank">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label-modern" for="pdf_tipo">
                                <i class="fas fa-user-tag text-primary me-1"></i> Tipo de personal
                            </label>
                            <select name="tipo" id="pdf_tipo" class="form-select select-modern w-100" required>
                                <option value="administrativo" {{ $tipo === 'administrativo' ? 'selected' : '' }}>Administrativo</option>
                                <option value="obrero" {{ $tipo === 'obrero' ? 'selected' : '' }}>Obrero</option>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label-modern" for="pdf_jornada">
                                <i class="fas fa-clock text-primary me-1"></i> Tipo de jornada
                            </label>
                            <select name="tipo_jornada" id="pdf_jornada" class="form-select select-modern w-100">
                                <option value="">Todas las jornadas</option>
                                <option value="completa">Tiempo Completo</option>
                                <option value="parcial">Medio Tiempo (Parcial)</option>
                                <option value="rotativa">Rotativa</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger" style="border-radius: 8px; font-weight: 600;">
                            <i class="fas fa-download me-1"></i> Descargar PDF
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @if(session('envio_masivo_resumen'))
        @php
            $resEnvio = session('envio_masivo_resumen');
            $tieneErroresEnvio = ($resEnvio['errores'] ?? 0) > 0;
        @endphp
        <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1085;">
            <div id="toastEnvioMasivo"
                 class="toast align-items-center border-0 shadow {{ $tieneErroresEnvio ? 'text-bg-warning' : 'text-bg-success' }}"
                 role="alert"
                 aria-live="assertive"
                 aria-atomic="true"
                 data-bs-autohide="true"
                 data-bs-delay="5000"
                 style="border-radius: 10px; min-width: 310px;">
                <div class="d-flex align-items-center p-2">
                    <div class="toast-body">
                        <div class="fw-bold mb-1">
                            <i class="fas fa-envelope-open-text me-1"></i> Resumen de envío
                        </div>
                        <div>
                            Enviados: {{ $resEnvio['enviados'] ?? 0 }} &middot;
                            Sin correo: {{ $resEnvio['sin_correo'] ?? 0 }} &middot;
                            Errores: {{ $resEnvio['errores'] ?? 0 }}
                        </div>
                    </div>
                    <button type="button"
                            class="btn-close {{ $tieneErroresEnvio ? '' : 'btn-close-white' }} me-2 m-auto"
                            data-bs-dismiss="toast"
                            aria-label="Cerrar"></button>
                </div>
            </div>
        </div>
    @endif
@stop

@section('js')
    <script>
        (function () {
            const btnBuscar = document.getElementById('btnBuscarCedulaPersonal');
            const inputCedula = document.getElementById('reg_cedula');
            const selectTipoDoc = document.getElementById('reg_tipo_doc');
            const inputNombre = document.getElementById('reg_nombre');
            const inputApellido = document.getElementById('reg_apellido');
            const inputTel = document.getElementById('reg_telefono');
            const inputEmail = document.getElementById('reg_email');
            const estadoEl = document.getElementById('reg_persona_estado');

            function consultarPersona() {
                if (!inputCedula || !inputCedula.value.trim()) return;
                const params = new URLSearchParams({
                    numero_documento: inputCedula.value.trim(),
                    tipo_documento_id: selectTipoDoc ? selectTipoDoc.value : ''
                });
                fetch(`{{ route('admin.horario-laboral.buscar-persona') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.encontrada && data.persona) {
                        inputNombre.value = data.persona.primer_nombre || '';
                        inputApellido.value = data.persona.primer_apellido || '';
                        inputTel.value = data.persona.telefono || '';
                        if (inputEmail) inputEmail.value = data.persona.email || '';
                        estadoEl.textContent = 'Persona encontrada y autocompletada.';
                        estadoEl.className = 'text-success d-block mt-1';
                    } else {
                        estadoEl.textContent = 'Persona nueva: completa nombre y apellido.';
                        estadoEl.className = 'text-muted d-block mt-1';
                    }
                })
                .catch(() => {});
            }

            if (btnBuscar) btnBuscar.addEventListener('click', consultarPersona);
            if (inputCedula) {
                inputCedula.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0, 8);
                });
                inputCedula.addEventListener('blur', consultarPersona);
            }

            const selectJornada = document.getElementById('reg_jornada');
            const grupoBloques = document.getElementById('grupo_bloques_por_dia');
            const grupoBloqueInicio = document.getElementById('grupo_bloque_inicio');
            const inputBloquesDia = document.getElementById('reg_bloques_dia');
            const inputBloqueInicio = document.getElementById('reg_bloque_inicio');

            function toggleBloquesPorDia() {
                if (!selectJornada || !grupoBloques || !inputBloquesDia) return;
                const esParcial = selectJornada.value === 'parcial';
                grupoBloques.classList.toggle('d-none', !esParcial);
                if (grupoBloqueInicio) grupoBloqueInicio.classList.toggle('d-none', !esParcial);
                inputBloquesDia.required = esParcial;
                if (!esParcial) {
                    inputBloquesDia.value = '';
                    if (inputBloqueInicio) inputBloqueInicio.value = '';
                }
            }

            if (selectJornada) {
                selectJornada.addEventListener('change', toggleBloquesPorDia);
                toggleBloquesPorDia();
            }

            const toastEl = document.getElementById('toastEnvioMasivo');
            if (toastEl) {
                if (window.bootstrap && bootstrap.Toast) {
                    new bootstrap.Toast(toastEl).show();
                } else if (window.jQuery && typeof jQuery(toastEl).toast === 'function') {
                    jQuery(toastEl).toast('show');
                }
            }
        })();
    </script>
@stop
