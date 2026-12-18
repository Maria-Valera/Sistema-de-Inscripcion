@extends('adminlte::page')

{{ Breadcrumbs::render('admin.mis-grupos.edit', $carga) }}

@section('title', 'Modificar Mi Grupo Estable')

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
                    <h1 class="title-main">Modificar Mi Grupo Estable</h1>
                    <p class="title-subtitle mb-0">
                        Actualiza el nombre o código de tu grupo estable para el periodo
                        <strong>{{ $anioModelo?->nombre_completo ?? 'Activo' }}</strong>
                    </p>
                </div>
            </div>

            <a href="{{ route('admin.mis-grupos.index') }}" class="btn-hero-white text-decoration-none">
                <i class="fas fa-arrow-left"></i>
                <span>Volver</span>
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @if (session('error') || $errors->any())
            <div class="alerts-container">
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

        <div class="card-modern shadow-sm">
            <div class="card-header-modern">
                <div class="header-left">
                    <div class="header-icon">
                        <i class="fas fa-edit"></i>
                    </div>
                    <div>
                        <h3>Editar Grupo Estable</h3>
                        <p>Modifica los datos de tu grupo estable ofertado</p>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.mis-grupos.update', $carga->id) }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="codigo" class="form-label fw-semibold text-dark">
                                Código <span class="text-muted small">(opcional)</span>
                            </label>
                            <input type="text"
                                   name="codigo"
                                   id="codigo"
                                   value="{{ old('codigo', $carga->grupoEstable?->codigo) }}"
                                   placeholder="Ej: AP-08"
                                   maxlength="20"
                                   class="form-control @error('codigo') is-invalid @enderror"
                                   style="border-radius: 8px; border: 1px solid #E2E8F0; height: 44px;">
                            @error('codigo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-8">
                            <label for="nombre_grupo_estable" class="form-label fw-semibold text-dark">
                                Nombre del Grupo Estable <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="nombre_grupo_estable"
                                   id="nombre_grupo_estable"
                                   value="{{ old('nombre_grupo_estable', $carga->grupoEstable?->nombre_grupo_estable) }}"
                                   placeholder="Ej: Teatro, Robótica, Danza..."
                                   maxlength="255"
                                   required
                                   class="form-control @error('nombre_grupo_estable') is-invalid @enderror"
                                   style="border-radius: 8px; border: 1px solid #E2E8F0; height: 44px;">
                            @error('nombre_grupo_estable')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('admin.mis-grupos.index') }}" class="btn btn-light border px-4 fw-semibold" style="border-radius: 8px;">
                            Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" style="border-radius: 8px;">
                            <i class="fas fa-save me-1"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop
