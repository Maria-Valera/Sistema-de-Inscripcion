@extends('adminlte::page')

@section('title', 'Portal del Representante')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <style>
        .hero-header-modern {
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%) !important;
            border: none !important;
            border-radius: 14px !important;
            box-shadow: 0 4px 14px rgba(74, 111, 193, 0.25) !important;
            padding: 1.5rem 1.75rem !important;
            margin-bottom: 1.5rem !important;
            color: #FFFFFF !important;
        }
        .hero-header-modern .icon-wrapper {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.2) !important;
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .hero-header-modern .title-main {
            color: #FFFFFF !important;
            font-size: 1.5rem !important;
            font-weight: 700 !important;
            margin: 0 !important;
            line-height: 1.25 !important;
        }
        .hero-header-modern .title-subtitle {
            color: rgba(255, 255, 255, 0.9) !important;
            font-size: 0.92rem !important;
            margin: 0.25rem 0 0 0 !important;
        }
        .portal-card-modern {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            transition: all 0.2s ease;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            max-width: 520px;
        }
        .portal-card-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(74, 111, 193, 0.12);
            border-color: #BFDBFE;
            text-decoration: none;
            color: inherit;
        }
        .portal-card-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background-color: #EFF6FF;
            color: #4A6FC1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.25rem;
        }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="icon-wrapper">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div>
                    <h1 class="title-main">¡Bienvenido al Portal del Representante!</h1>
                    <p class="title-subtitle">Gestión simplificada para la inscripción y prosecución de sus representados</p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @php
            $gOferta = $ventanasGrupos['oferta'] ?? ['estado' => 'sin_configurar', 'mensaje' => 'No configurado.'];
            $gInsc = $ventanasGrupos['inscripcion'] ?? ['estado' => 'sin_configurar', 'mensaje' => 'No configurado.'];
            $gClase = match ($gInsc['estado']) {
                'abierta' => 'alert-success',
                'proxima' => 'alert-warning',
                default => 'alert-secondary',
            };
        @endphp
        <div class="alert {{ $gClase }} d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4 shadow-sm" role="alert" style="border-radius: 12px;">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-futbol fa-lg"></i>
                <div>
                    <div><strong>Grupos Estables — Inscripción:</strong> {{ $gInsc['mensaje'] }}</div>
                    <div class="small"><strong>Oferta de Docentes:</strong> {{ $gOferta['mensaje'] }}</div>
                </div>
            </div>
            <a href="{{ route('portal-representante.grupos-estables.index') }}" class="btn btn-sm btn-primary fw-semibold" style="border-radius: 8px;">
                <i class="fas fa-futbol me-1"></i> Ir a Grupos Estables
            </a>
        </div>

        <div class="row g-4">
            <div class="col-12 col-md-6 col-lg-5">
                <a href="{{ route('portal-representante.prosecucion.index') }}" class="portal-card-modern h-100">
                    <div class="portal-card-icon">
                        <i class="fas fa-sync-alt"></i>
                    </div>
                    <h3 class="fw-bold mb-2" style="font-size: 1.25rem; color: #1E293B;">
                        Inscripción por Prosecución
                    </h3>
                    <p class="text-muted mb-4" style="font-size: 0.92rem; line-height: 1.6;">
                        Realice el proceso de inscripción y reinscripción para el año escolar activo de sus representados que ya forman parte de la institución.
                    </p>
                    <span class="btn-primary-modern mt-auto">
                        <span>Acceder</span>
                        <i class="fas fa-arrow-right ms-1"></i>
                    </span>
                </a>
            </div>

            <div class="col-12 col-md-6 col-lg-5">
                <a href="{{ route('portal-representante.grupos-estables.index') }}" class="portal-card-modern h-100">
                    <div class="portal-card-icon">
                        <i class="fas fa-futbol"></i>
                    </div>
                    <h3 class="fw-bold mb-2" style="font-size: 1.25rem; color: #1E293B;">
                        Grupos Estables
                    </h3>
                    <p class="text-muted mb-4" style="font-size: 0.92rem; line-height: 1.6;">
                        Inscriba a sus representados en los grupos de recreación y formación disponibles para el año escolar activo.
                    </p>
                    <span class="btn-primary-modern mt-auto">
                        <span>Acceder</span>
                        <i class="fas fa-arrow-right ms-1"></i>
                    </span>
                </a>
            </div>
        </div>
    </div>
@stop
