@extends('adminlte::page')

{{ Breadcrumbs::render('admin.mis-grupos.index') }}

@section('title', 'Mis Grupos Estables')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-futbol"></i>
                </div>
                <div>
                    <h1 class="title-main">Mis Grupos Estables</h1>
                    <p class="title-subtitle">
                        Grupos de recreación y formación ofertados — Periodo
                        <strong>{{ $anioModelo?->nombre_completo ?? 'Activo' }}</strong>
                    </p>
                </div>
            </div>

            @if ($docente && $grupos->isEmpty() && \App\Support\AnioEscolarSeleccionado::esActual())
                <a href="{{ route('admin.mis-grupos.create') }}" class="btn-hero-white text-decoration-none">
                    <i class="fas fa-plus"></i>
                    <span>Ofertar Nuevo Grupo Estable</span>
                </a>
            @endif
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @if (session('success') || session('error'))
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
            </div>
        @endif

        @if (!$docente)
            <div class="alert alert-warning" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Tu usuario no tiene un perfil de docente vinculado.
            </div>
        @endif

        <div class="card-modern">
            <div class="card-header-modern">
                <div class="header-left">
                    <div class="header-icon">
                        <i class="fas fa-list-ul"></i>
                    </div>
                    <div>
                        <h3>Mi Grupo Estable</h3>
                        <p>{{ $grupos->count() }} grupo(s) encontrado(s)</p>
                    </div>
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern overflow-hidden">
                        <thead>
                            <tr style="text-align: center;">
                                <th style="width: 60px; text-align: center;">#</th>
                                <th style="text-align: center;">Código</th>
                                <th style="text-align: left;">Grupo Estable</th>
                                <th style="text-align: center;">Estudiantes Inscritos</th>
                                <th style="width: 280px; text-align: center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($grupos->isEmpty())
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <div class="empty-icon">
                                                <i class="fas fa-inbox"></i>
                                            </div>
                                            <h4>Sin grupos estables asignados</h4>
                                            <p>No tienes grupos estables ofertados para este año escolar</p>
                                        </div>
                                    </td>
                                </tr>
                            @else
                                @foreach ($grupos as $index => $carga)
                                    <tr class="row-12" style="text-align: center;">
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border rounded-pill px-3 py-1">
                                                {{ $carga->grupoEstable?->codigo ?? 'N/A' }}
                                            </span>
                                        </td>
                                        <td class="title-main text-start">
                                            {{ $carga->grupoEstable?->nombre_grupo_estable ?? 'Grupo Estable' }}
                                        </td>
                                        <td>
                                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1" style="font-weight: 600;">
                                                <i class="fas fa-users me-1"></i>
                                                {{ $carga->asignacion_nota_miembros_count }} inscrito(s)
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-inline-flex align-items-center justify-content-center gap-2">
                                                <a href="{{ route('admin.mis-grupos.show', $carga->id) }}"
                                                   class="btn btn-sm btn-outline-primary px-3"
                                                   style="border-radius: 8px;">
                                                    <i class="fas fa-eye me-1"></i> Ver Estudiantes
                                                </a>
                                                @if (\App\Support\AnioEscolarSeleccionado::esActual())
                                                    <a href="{{ route('admin.mis-grupos.edit', $carga->id) }}"
                                                       class="btn btn-sm btn-outline-secondary px-3"
                                                       style="border-radius: 8px;">
                                                        <i class="fas fa-pen me-1"></i> Editar
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
