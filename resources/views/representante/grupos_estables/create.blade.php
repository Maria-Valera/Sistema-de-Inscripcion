@extends('adminlte::page')

@section('title', 'Inscribir a Grupo Estable')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    @php
        $persona = $inscripcion->alumno?->persona;
        $nombreEstudiante = trim(
            ($persona->primer_apellido ?? '') . ' ' .
            ($persona->segundo_apellido ?? '') . ', ' .
            ($persona->primer_nombre ?? '') . ' ' .
            ($persona->segundo_nombre ?? ''),
            ', '
        );
    @endphp
    <div class="content-header-modern hero-header-horario">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb" style="background: transparent; padding: 0; margin: 0; font-size: 0.85rem;">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" style="color: rgba(255,255,255,0.85); text-decoration: none;">
                        <i class="fas fa-home me-1"></i> Inicio
                    </a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('portal-representante.index') }}" style="color: rgba(255,255,255,0.85); text-decoration: none;">
                        Portal del Representante
                    </a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('portal-representante.grupos-estables.index') }}" style="color: rgba(255,255,255,0.85); text-decoration: none;">
                        Grupos Estables
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page" style="color: #FFFFFF; font-weight: 700;">
                    Seleccionar Grupo
                </li>
            </ol>
        </nav>

        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-futbol"></i>
                </div>
                <div>
                    <h1 class="title-main">Inscripción a Grupo Estable</h1>
                    <p class="title-subtitle mb-0">
                        <strong>Estudiante:</strong> {{ $nombreEstudiante ?: 'N/A' }}
                        &nbsp;|&nbsp;
                        <strong>Grado:</strong> {{ $inscripcion->grado?->nombre_grado ?? 'N/A' }}
                        @if ($inscripcion->seccion)
                            — Sección {{ $inscripcion->seccion->nombre }}
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ route('portal-representante.grupos-estables.index') }}" class="btn-hero-white text-decoration-none">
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
            </div>
        @endif

        <div class="row g-4">
            @forelse ($ofertas as $oferta)
                @php
                    $docentePersona = $oferta->docente?->persona;
                    $nombreDocente = $docentePersona
                        ? trim(($docentePersona->primer_apellido ?? '') . ' ' . ($docentePersona->primer_nombre ?? ''))
                        : 'Sin docente asignado';
                @endphp
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card-modern shadow-sm h-100 d-flex flex-column justify-content-between p-4">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1 mb-1" style="font-size: 0.72rem;">
                                        {{ $oferta->grupoEstable?->codigo ?? 'GE' }}
                                    </span>
                                    <h4 class="fw-bold mb-0 text-dark">
                                        {{ $oferta->grupoEstable?->nombre_grupo_estable ?? 'Grupo Estable' }}
                                    </h4>
                                </div>
                                <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.75rem;">
                                    {{ $oferta->asignacion_nota_miembros_count }} inscrito(s)
                                </span>
                            </div>

                            <ul class="list-unstyled small text-muted mb-4">
                                <li class="mb-2">
                                    <i class="fas fa-chalkboard-teacher text-primary me-2"></i>
                                    <strong>Docente:</strong> {{ $nombreDocente }}
                                </li>
                                @if ($bloquesHorario->isNotEmpty())
                                    <li>
                                        <i class="fas fa-clock text-primary me-2"></i>
                                        <strong>Horario:</strong>
                                        @foreach ($bloquesHorario as $b)
                                            @php
                                                $diaVal = $b->dia instanceof \App\Enums\Dia ? $b->dia->value : (int) $b->dia;
                                                $diaNombre = \App\Enums\Dia::tryFrom($diaVal)?->label() ?? "Día {$diaVal}";
                                            @endphp
                                            <span class="d-inline-block">{{ $diaNombre }} B{{ $b->bloque }}{{ !$loop->last ? ',' : '' }}</span>
                                        @endforeach
                                    </li>
                                @endif
                            </ul>
                        </div>

                        <form method="POST" action="{{ route('portal-representante.grupos-estables.store', $inscripcion->id) }}">
                            @csrf
                            <input type="hidden" name="carga_academica_id" value="{{ $oferta->id }}">
                            <button type="submit" class="btn btn-primary w-100 fw-semibold" style="border-radius: 8px;">
                                <i class="fas fa-check-circle me-1"></i> Inscribir
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card-modern p-5 text-center text-muted">
                        <i class="fas fa-folder-open fa-2x mb-3 d-block"></i>
                        <h5 class="fw-semibold text-dark">No hay Grupos Estables ofertados</h5>
                        <p class="mb-0">Aún no existen grupos estables activos para el año escolar actual.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
@stop
