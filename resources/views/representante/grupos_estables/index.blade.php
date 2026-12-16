@extends('adminlte::page')

@section('title', 'Mis Representados - Grupos Estables')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb" style="background: transparent; padding: 0; margin: 0; font-size: 0.85rem;">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" style="color: var(--primary); text-decoration: none;">
                        <i class="fas fa-home me-1"></i> Inicio
                    </a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('portal-representante.index') }}" style="color: var(--primary); text-decoration: none;">
                        Portal del Representante
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page" style="color: var(--gray-700); font-weight: 700;">
                    Grupos Estables
                </li>
            </ol>
        </nav>

        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-futbol"></i>
                </div>
                <div>
                    <h1 class="title-main">Grupos Estables</h1>
                    <p class="title-subtitle">Inscriba a sus representados en los grupos de recreación y formación</p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('portal-representante.index') }}" class="btn-create" style="background: var(--gray-500);">
                    <i class="fas fa-arrow-left"></i>
                    <span>Volver al Menú</span>
                </a>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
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
            </div>
        @endif

        @if (!$anioEscolarActivo)
            <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                    <div>
                        <h5 class="alert-heading mb-1">Atención: No hay Calendario Escolar activo</h5>
                        <p class="mb-0">
                            No es posible gestionar inscripciones a Grupos Estables mientras no exista un año escolar activo.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <h3 class="mb-0">Mis Representados</h3>
                        <p class="mb-0 text-muted">{{ $inscripciones->count() }} estudiante(s) con inscripción activa</p>
                    </div>
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr style="text-align: center">
                                <th style="text-align: left; padding-left: 2rem;">Estudiante / Cédula</th>
                                <th style="text-align: center">Grado / Sección</th>
                                <th style="text-align: center">Grupo Estable Actual</th>
                                <th style="text-align: center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody style="text-align: center">
                            @forelse ($inscripciones as $inscripcion)
                                @php
                                    $persona = $inscripcion->alumno?->persona;
                                    $nombre = trim(
                                        ($persona->primer_apellido ?? '') . ' ' .
                                        ($persona->segundo_apellido ?? '') . ', ' .
                                        ($persona->primer_nombre ?? '') . ' ' .
                                        ($persona->segundo_nombre ?? ''),
                                        ', '
                                    );
                                    $tipoDoc = $persona?->tipoDocumento?->nombre ?? 'V';
                                    $numDoc = $persona?->numero_documento ?? 'S/D';
                                    $miembro = $inscripcion->asignacionNotaMiembro;
                                    $grupoEstable = $miembro?->cargaAcademica?->grupoEstable;
                                    $docentePersona = $miembro?->cargaAcademica?->docente?->persona;
                                    $nombreDocente = $docentePersona
                                        ? trim(($docentePersona->primer_apellido ?? '') . ' ' . ($docentePersona->primer_nombre ?? ''))
                                        : null;
                                @endphp
                                <tr>
                                    <td class="tittle-main" style="font-weight: 700; text-align: left; padding-left: 2rem;">
                                        {{ $nombre ?: 'N/A' }}
                                        <div style="font-size: 0.75rem; color: var(--gray-500); font-weight: normal;">
                                            {{ $tipoDoc }}-{{ $numDoc }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-primary border" style="font-size: 0.8rem; font-weight: 600;">
                                            {{ $inscripcion->grado?->nombre_grado ?? 'Sin grado' }}
                                        </span>
                                        <div style="font-size: 0.78rem; color: var(--gray-600); margin-top: 2px;">
                                            {{ $inscripcion->seccion ? 'Sección ' . $inscripcion->seccion->nombre : 'Sin sección' }}
                                        </div>
                                    </td>
                                    <td>
                                        @if ($grupoEstable)
                                            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2" style="font-weight: 600;">
                                                <i class="fas fa-check-circle me-1"></i>
                                                {{ $grupoEstable->nombre_grupo_estable }}
                                            </span>
                                            @if ($nombreDocente)
                                                <div style="font-size: 0.75rem; color: var(--gray-600); margin-top: 3px;">
                                                    Docente: {{ $nombreDocente }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2" style="font-weight: 600;">
                                                Sin asignar
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (!$miembro)
                                            <a href="{{ route('portal-representante.grupos-estables.create', $inscripcion->id) }}"
                                               class="btn btn-sm btn-primary fw-semibold" style="border-radius: 8px;">
                                                <i class="fas fa-plus-circle me-1"></i> Inscribir Grupo
                                            </a>
                                        @else
                                            <span class="text-muted small fw-semibold">
                                                <i class="fas fa-lock me-1"></i> Inscrito
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <div class="empty-icon">
                                                <i class="fas fa-user-graduate"></i>
                                            </div>
                                            <h4>No hay representados inscritos en el año escolar activo</h4>
                                            <p>Cuando sus representados cuenten con una inscripción activa aparecerán aquí para inscribirlos en un Grupo Estable.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
