@extends('adminlte::page')

@section('title', 'Calendarios académicos')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <style>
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
        }
        .hero-header-modern .title-subtitle {
            color: rgba(255, 255, 255, 0.85) !important;
            font-size: 0.88rem !important;
            margin: 0.25rem 0 0 0 !important;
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
        }
        .btn-hero-white i { color: #4A6FC1 !important; }
        .btn-hero-white:hover {
            background-color: #F8FAFC !important;
            color: #37549A !important;
            transform: translateY(-1px);
        }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="icon-wrapper">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div>
                    <h1 class="title-main">Calendarios académicos</h1>
                    <p class="title-subtitle">Gestión de calendarios académicos</p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('admin.calendario_academico.eventos_anuales.index') }}" class="btn-hero-white" style="text-decoration: none;">
                    <i class="fas fa-sync-alt"></i> <span>Eventos Anuales y Feriados</span>
                </a>
                @can('calendario_academico.gestionar')
                    @if (\App\Support\AnioEscolarSeleccionado::esActual() && $puedeCrear)
                        <button class="btn-hero-white" onclick="window.location='{{ route('admin.calendario_academico.create_manual') }}'">
                            <i class="fas fa-calendar-plus me-1"></i> <span>Crear nuevo calendario</span>
                        </button>
                    @endif
                @endcan
            </div>

        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        {{-- Alertas modernas --}}
        @if (session('exito'))
            <div class="alerts-container">
                <div class="alert-modern alert-success alert alert-dismissible fade show" role="alert">
                    <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="alert-content">
                        <h4>Éxito</h4>
                        <p>{{ session('exito') }}</p>
                    </div>
                    <button type="button" class="alert-close btn-close" data-dismiss="alert" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif

                @if (session('error'))
            <div class="alerts-container">
                <div class="alert-modern alert-danger alert alert-dismissible fade show" role="alert">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div class="alert-content">
                        <h4>Error</h4>
                        <p>{{ session('error') }}</p>
                    </div>
                    <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="alerts-container">
                <div class="alert-modern alert-danger alert alert-dismissible fade show" role="alert">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div class="alert-content">
                        <h4>Revisa los datos</h4>
                        <p>{{ $errors->first() }}</p>
                    </div>
                    <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif

        <div class="card-modern">
            {{-- Cabecera de la tarjeta --}}
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <i class="fas fa-list-ul"></i>
                    </div>
                    <div>
                        <h3 class="mb-0">Listado de Calendarios Académicos</h3>
                        <p class="mb-0 text-muted">{{ $calendarios->total() }} registros encontrados</p>
                    </div>
                </div>

            </div>

            {{-- Tabla moderna --}}
            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th style="width: 60px">#</th>
                                <th style="text-align: center">Año escolar</th>
                                <th style="text-align: center">Estado</th>
                                <th style="text-align: center">Días registrados</th>
                                <th style="text-align: center; width: 120px">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($calendarios as $index => $calendario)
                                <tr>
                                    <td style="text-align: center">{{ $calendarios->firstItem() + $index }}</td>
                                    <td style="text-align: center">
                                        <strong>
                                            {{ \Carbon\Carbon::parse($calendario->anioEscolar->inicio_anio_escolar)->format('Y') }} -
                                            {{ \Carbon\Carbon::parse($calendario->anioEscolar->cierre_anio_escolar)->format('Y') }}
                                        </strong>
                                    </td>
                                    <td style="text-align: center">
                                        @if ($calendario->estaConfirmado())
                                            <span class="status-badge" style="background-color: #F3E8FF !important; color: #6B21A8 !important; border: 1px solid #E9D5FF !important;">
                                                <span class="status-dot" style="background-color: #8B5CF6 !important;"></span> Confirmado
                                            </span>
                                        @else
                                            <span class="status-badge status-inactive">
                                                <span class="status-dot"></span> Pendiente de revisión
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: center">{{ $calendario->dias_count }}</td>
                                    <td style="text-align: center">
                                        <div class="action-buttons">
                                            <div class="dropdown dropstart text-center">
                                                <button class="btn btn-light btn-sm rounded-circle shadow-sm action-btn"
                                                    type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                    <li>
                                                        <a href="{{ route('admin.calendario_academico.show', $calendario) }}"
                                                            class="dropdown-item d-flex align-items-center text-success">
                                                            <i class="fas fa-calendar-check me-2"></i> Revisar eventos
                                                        </a>
                                                    </li>

                                                                                                                                                            @can('calendario_academico.gestionar')
                                                        @if (\App\Support\AnioEscolarSeleccionado::esActual())
                                                            <li>
                                                                <button type="button" class="dropdown-item d-flex align-items-center text-warning"
                                                                    data-bs-toggle="modal" data-bs-target="#editarCalendario{{ $calendario->id }}">
                                                                    <i class="fas fa-pen me-2"></i> Editar estado                                                                </button>
                                                            </li>
                                                            <li>
                                                                <button type="button" class="dropdown-item d-flex align-items-center text-danger"
                                                                    data-bs-toggle="modal" data-bs-target="#eliminarCalendario{{ $calendario->id }}">
                                                                    <i class="fas fa-trash-alt me-2"></i> Eliminar
                                                                </button>
                                                            </li>
                                                        @endif
                                                    @endcan

                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <div class="empty-icon">
                                                <i class="fas fa-calendar-plus"></i>
                                            </div>
                                            <h4>No hay calendarios cargados</h4>
                                            <p>Crea un nuevo calendario académico de forma manual.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>


                        {{-- Modales de editar y eliminar (fuera de la tabla, uno por calendario) --}}
            @can('calendario_academico.gestionar')
                @foreach ($calendarios as $calendario)
                    @include('calendario_academico.modales.editModal')
                    @include('calendario_academico.modales.deleteModal')
                @endforeach
                @if ($anioActivo && $anioActivo->calendarioAcademico)
                    @include('calendario_academico.modales.hitos_sistema', ['calendario' => $anioActivo->calendarioAcademico])
                @endif
            @endcan

            {{-- Pie de tarjeta --}}
            <div class="card-footer-modern d-flex flex-wrap align-items-center justify-content-between">

                <div>
                    {{ $calendarios->links() }}
                </div>
            </div>
        </div>
    </div>
@stop

@if (request()->has('config_hitos') && $anioActivo && $anioActivo->calendarioAcademico)
    @section('js')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalEl = document.getElementById('modalHitosSistema');
                if (modalEl) {
                    if (window.bootstrap && window.bootstrap.Modal) {
                        new window.bootstrap.Modal(modalEl).show();
                    } else if (window.$) {
                        $(modalEl).modal('show');
                    }
                }
            });
        </script>
    @stop
@endif
