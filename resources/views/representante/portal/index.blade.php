@extends('adminlte::page')

@section('title', 'Portal del Representante')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <style>
        body, .content-wrapper, .wrapper {
            background-color: #F1F5F9 !important;
        }
        .content-header {
            padding-bottom: 0.25rem !important;
        }
        .bento-title {
            font-size: 1.45rem;
            font-weight: 700;
            color: #1E293B;
            margin: 0;
        }
        .bento-subtitle {
            font-size: 0.86rem;
            color: #64748B;
            margin: 0.15rem 0 0 0;
        }
        .card-modern {
            background: #FFFFFF !important;
            border: 1px solid #E2E8F0 !important;
            border-radius: 16px !important;
            box-shadow: 0 10px 15px -3px rgba(15, 23, 42, 0.07), 0 4px 6px -2px rgba(15, 23, 42, 0.04) !important;
            overflow: hidden;
        }
        .bento-hero-card {
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%) !important;
            border: none !important;
            border-radius: 16px !important;
            box-shadow: 0 12px 24px -6px rgba(74, 111, 193, 0.35) !important;
            color: #FFFFFF !important;
            position: relative;
            overflow: hidden;
        }
        .bento-hero-card::after {
            content: '';
            position: absolute;
            right: -30px;
            bottom: -30px;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            pointer-events: none;
        }
        .bento-pill-btn-dark {
            background-color: #1E293B;
            color: #FFFFFF !important;
            border: none;
            border-radius: 999px;
            padding: 0.48rem 1rem;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: background-color 0.15s ease;
        }
        .bento-pill-btn-dark:hover {
            background-color: #0F172A;
            color: #FFFFFF !important;
            text-decoration: none;
        }
        .bento-pill-btn-light {
            background-color: #FFFFFF;
            color: #1E293B !important;
            border: none;
            border-radius: 999px;
            padding: 0.48rem 1rem;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: background-color 0.15s ease;
        }
        .bento-pill-btn-light:hover {
            background-color: #F1F5F9;
            color: #1E293B !important;
            text-decoration: none;
        }
        .kpi-mini-card {
            background: linear-gradient(135deg, #1E293B 0%, #27364F 100%);
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 0.95rem 1.1rem;
            box-shadow: 0 8px 16px -4px rgba(15, 23, 42, 0.18);
            color: #FFFFFF;
        }
        .widget-header-clean {
            background-color: #FFFFFF;
            border-bottom: 1px solid #E2E8F0;
        }
        .widget-icon-box {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: #EFF6FF;
            color: #4A6FC1;
            border: 1px solid #DBEAFE;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .representados-scroll {
            max-height: 290px;
            overflow-y: auto;
            padding-right: 6px;
        }
        .representados-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .representados-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .representados-scroll::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 999px;
        }
        .representados-scroll::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }
        .representados-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }
        @media (min-width: 768px) {
            .representados-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .student-row {
            padding: 8px 12px;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            background-color: #F8FAFC;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .student-row:hover {
            border-color: #4A6FC1;
            background-color: #FFFFFF;
        }
        .student-avatar-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: #3B5BA5;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .stacked-action-back {
            background: #EFF6FF;
            border: 1px solid #DBEAFE;
            border-radius: 12px 12px 0 0;
            padding: 0.6rem 1rem;
            margin: 0 0.5rem;
            color: #3B5BA5;
            font-size: 0.78rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }
        .stacked-action-back:hover {
            background: #DBEAFE;
            color: #1E3A8A;
            text-decoration: none;
        }
        .stacked-action-front {
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%);
            border-radius: 14px;
            padding: 1rem 1.15rem;
            color: #FFFFFF !important;
            box-shadow: 0 8px 16px -4px rgba(74, 111, 193, 0.3);
            display: block;
            text-decoration: none;
            transition: transform 0.15s ease;
        }
        .stacked-action-front:hover {
            transform: translateY(-2px);
            color: #FFFFFF !important;
            text-decoration: none;
        }
        .event-item {
            padding: 0.6rem 0.75rem;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            background-color: #F8FAFC;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .event-item:hover {
            border-color: #4A6FC1;
            background-color: #FFFFFF;
        }
        .event-day-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background-color: #4A6FC1;
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            line-height: 1;
        }
        .event-day-circle .day-num {
            font-size: 0.85rem;
            font-weight: 700;
            color: #FFFFFF;
        }
        .event-day-circle .day-month {
            font-size: 0.56rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            margin-top: 2px;
            color: #FFFFFF;
        }
        .event-color-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }
    </style>
@stop

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap px-1 pt-2" style="gap: 0.75rem;">
        <div>
            <h1 class="bento-title">Portal del Representante</h1>
            <p class="bento-subtitle">Resumen de sus representados, avisos y calendario escolar</p>
        </div>
        <span class="badge" style="background-color: #FFFFFF; color: #3B5BA5; border: 1px solid #E2E8F0; border-radius: 999px; padding: 0.45rem 0.9rem; font-weight: 600;">
            <i class="fas fa-user-shield mr-1"></i> Año Escolar {{ $anioEscolarActivo ? 'Activo' : 'Sin definir' }}
        </span>
    </div>
@stop

@section('content')
    @php
        $gOferta = $ventanasGrupos['oferta'] ?? ['estado' => 'sin_configurar', 'mensaje' => 'No configurado.'];
        $gInsc = $ventanasGrupos['inscripcion'] ?? ['estado' => 'sin_configurar', 'mensaje' => 'No configurado.'];
    @endphp

    <div class="main-container pb-4">
        <div class="row">
            {{-- COLUMNA IZQUIERDA (col-lg-8): Hero + 2 KPIs arriba, Mis Representados abajo --}}
            <div class="col-12 col-lg-8 d-flex flex-column" style="gap: 1rem;">
                {{-- Sub-fila superior: Hero Card (col-md-7) + 2 Mini Cards apiladas (col-md-5) --}}
                <div class="row">
                    <div class="col-12 col-md-7 mb-3 mb-md-0">
                        <div class="bento-hero-card h-100 p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="small" style="color: rgba(255,255,255,0.85); font-weight: 500;">Representados a cargo</span>
                                    <i class="fas fa-graduation-cap" style="color: rgba(255,255,255,0.75);"></i>
                                </div>
                                <div style="font-size: 2.1rem; font-weight: 800; line-height: 1.1; color: #FFFFFF;">
                                    {{ $representados->count() }} {{ $representados->count() === 1 ? 'Estudiante' : 'Estudiantes' }}
                                </div>
                                <p class="small mt-2 mb-3" style="color: rgba(255,255,255,0.88);">
                                    Gestione la prosecución escolar y la inscripción en grupos estables desde un solo lugar.
                                </p>
                            </div>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem; position: relative; z-index: 1;">
                                <a href="{{ route('portal-representante.prosecucion.index') }}" class="bento-pill-btn-dark">
                                    <i class="fas fa-sync-alt"></i> Prosecución
                                </a>
                                <a href="{{ route('portal-representante.grupos-estables.index') }}" class="bento-pill-btn-light">
                                    <i class="fas fa-futbol"></i> Grupos Estables
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-5 d-flex flex-column justify-content-between" style="gap: 0.85rem;">
                        <div class="kpi-mini-card flex-grow-1 d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold small" style="color: #FFFFFF;">Inscripción de Grupos</span>
                                <span class="badge" style="background-color: {{ $gInsc['estado'] === 'abierta' ? 'rgba(255, 255, 255, 0.18)' : 'rgba(255, 255, 255, 0.08)' }}; color: #FFFFFF; border: 1px solid {{ $gInsc['estado'] === 'abierta' ? 'rgba(255, 255, 255, 0.35)' : 'rgba(255, 255, 255, 0.18)' }}; border-radius: 999px; font-size: 0.68rem;">
                                    {{ ucfirst(str_replace('_', ' ', $gInsc['estado'])) }}
                                </span>
                            </div>
                            <p class="mb-0" style="font-size: 0.77rem; line-height: 1.35; color: #CBD5E1;">
                                {{ $gInsc['mensaje'] }}
                            </p>
                        </div>

                        <div class="kpi-mini-card flex-grow-1 d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold small" style="color: #FFFFFF;">Oferta de Docentes</span>
                                <span class="badge" style="background-color: {{ $gOferta['estado'] === 'abierta' ? 'rgba(255, 255, 255, 0.18)' : 'rgba(255, 255, 255, 0.08)' }}; color: #FFFFFF; border: 1px solid {{ $gOferta['estado'] === 'abierta' ? 'rgba(255, 255, 255, 0.35)' : 'rgba(255, 255, 255, 0.18)' }}; border-radius: 999px; font-size: 0.68rem;">
                                    {{ ucfirst(str_replace('_', ' ', $gOferta['estado'])) }}
                                </span>
                            </div>
                            <p class="mb-0" style="font-size: 0.77rem; line-height: 1.35; color: #CBD5E1;">
                                {{ $gOferta['mensaje'] }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Sub-fila inferior: Mis Representados --}}
                <div class="card-modern flex-grow-1 d-flex flex-column mb-3 mb-lg-0">
                    <div class="widget-header-clean px-4 py-3 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center" style="gap: 0.65rem;">
                            <div class="widget-icon-box">
                                <i class="fas fa-users"></i>
                            </div>
                            <div>
                                <h2 class="fw-bold mb-0" style="font-size: 1rem; color: #1E293B;">Mis Representados</h2>
                                <span class="small" style="color: #64748B;">Estudiantes a cargo en el año escolar</span>
                            </div>
                        </div>
                        <span class="badge" style="background-color: #3B5BA5; color: #FFFFFF; border-radius: 999px; font-weight: 600; padding: 0.35rem 0.75rem;">
                            {{ $representados->count() }} {{ $representados->count() === 1 ? 'estudiante' : 'estudiantes' }}
                        </span>
                    </div>

                    <div class="p-3">
                        @if($representados->isEmpty())
                            <div class="text-center py-4 px-3" style="background: #F8FAFC; border-radius: 10px; border: 1px dashed #CBD5E1;">
                                <p class="fw-semibold mb-1" style="color: #1E293B;">No hay estudiantes asociados</p>
                                <p class="small mb-0" style="color: #64748B;">Cuando sus representados estén inscritos en el año escolar activo aparecerán aquí.</p>
                            </div>
                        @else
                            <div class="representados-scroll">
                                <div class="representados-grid">
                                    @foreach($representados as $rep)
                                        @php
                                            $sinInscripcion = $rep['nivel'] === 'Sin inscripción activa';
                                            $sinSeccion = $rep['seccion'] === 'Sin sección';
                                        @endphp
                                        <div class="student-row d-flex align-items-center justify-content-between" style="gap: 0.5rem;">
                                            <div class="d-flex align-items-center" style="gap: 0.6rem; min-width: 0;">
                                                <div class="student-avatar-circle">
                                                    {{ $rep['iniciales'] }}
                                                </div>
                                                <div style="min-width: 0;">
                                                    <div class="fw-bold text-truncate" style="font-size: 0.84rem; color: #1E293B;" title="{{ $rep['nombre'] }}">
                                                        {{ $rep['nombre'] }}
                                                    </div>
                                                    <div style="font-size: 0.73rem; color: #64748B;">
                                                        <i class="far fa-id-card mr-1"></i>{{ $rep['cedula'] }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="d-flex flex-column align-items-end" style="gap: 0.2rem; flex-shrink: 0;">
                                                <span class="badge"
                                                      style="background-color: {{ $sinInscripcion ? '#FEE2E2' : '#4A6FC1' }}; color: {{ $sinInscripcion ? '#991B1B' : '#FFFFFF' }}; padding: 0.2rem 0.5rem; border-radius: 999px; font-weight: 600; font-size: 0.69rem;">
                                                    {{ $rep['nivel'] }}
                                                </span>
                                                <span class="badge"
                                                      style="background-color: #FFFFFF; color: {{ $sinSeccion ? '#64748B' : '#1E293B' }}; border: 1px solid #E2E8F0; padding: 0.18rem 0.5rem; border-radius: 999px; font-weight: 600; font-size: 0.68rem;">
                                                    {{ $rep['seccion'] }}
                                                </span>
                                                @if(!empty($rep['grupo_estable']))
                                                    <span class="badge" style="background-color: #EFF6FF; color: #4A6FC1; border: 1px solid #DBEAFE; padding: 0.18rem 0.45rem; border-radius: 999px; font-weight: 600; font-size: 0.67rem;">
                                                        <i class="fas fa-futbol mr-1"></i>{{ $rep['grupo_estable'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- COLUMNA DERECHA (col-lg-4): Panel alto con Accesos apilados + Calendario Académico --}}
            <div class="col-12 col-lg-4">
                <div class="card-modern h-100 d-flex flex-column p-3">
                    {{-- Cabecera del panel derecho --}}
                    <div class="d-flex align-items-center justify-content-between mb-3 px-1">
                        <span class="fw-bold" style="font-size: 0.98rem; color: #1E293B;">Accesos Directos</span>
                        <span class="badge" style="background-color: #F1F5F9; color: #4A6FC1; border: 1px solid #E2E8F0; border-radius: 999px; font-weight: 600; padding: 0.3rem 0.65rem;">
                            2 módulos
                        </span>
                    </div>

                    {{-- Tarjetas apiladas estilo wallet del mockup --}}
                    <div class="mb-4">
                        <a href="{{ route('portal-representante.prosecucion.index') }}" class="stacked-action-back">
                            <span><i class="fas fa-sync-alt mr-1"></i> Inscripción por Prosecución</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="{{ route('portal-representante.grupos-estables.index') }}" class="stacked-action-front">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold" style="font-size: 0.95rem;">Grupos Estables</span>
                                <i class="fas fa-futbol"></i>
                            </div>
                            <div class="small" style="color: rgba(255,255,255,0.88); line-height: 1.35;">
                                Inscriba a sus representados en actividades de recreación y formación.
                            </div>
                            <div class="mt-2 small fw-semibold" style="color: #FFFFFF;">
                                Acceder ahora <i class="fas fa-arrow-right ml-1"></i>
                            </div>
                        </a>
                    </div>

                    {{-- Lista inferior: Calendario Académico --}}
                    <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                        <span class="fw-bold" style="font-size: 0.98rem; color: #1E293B;">Calendario Académico</span>
                        <span class="small" style="color: #64748B;">Mes actual</span>
                    </div>

                    @if($eventosMes->isEmpty())
                        <div class="text-center py-4 px-3 flex-grow-1 d-flex flex-column justify-content-center" style="background: #F8FAFC; border-radius: 10px; border: 1px dashed #CBD5E1;">
                            <div class="widget-icon-box mx-auto mb-2">
                                <i class="far fa-calendar-check"></i>
                            </div>
                            <p class="fw-semibold mb-1" style="color: #1E293B;">Sin eventos este mes</p>
                            <p class="small mb-0" style="color: #64748B;">No hay actividades programadas.</p>
                        </div>
                    @else
                        <div class="d-flex flex-column" style="gap: 0.55rem;">
                            @foreach($eventosMes as $evento)
                                @php
                                    $esNoLaborable = $evento['descripcion'] === 'No laborable';
                                @endphp
                                <div class="event-item d-flex align-items-center" style="gap: 0.7rem;">
                                    <div class="event-day-circle">
                                        <span class="day-num">{{ $evento['dia'] }}</span>
                                        <span class="day-month">{{ $evento['mes'] }}</span>
                                    </div>
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <div class="fw-bold text-truncate" style="font-size: 0.85rem; color: #1E293B;" title="{{ $evento['titulo'] }}">
                                            {{ $evento['titulo'] }}
                                        </div>
                                        <div class="d-flex align-items-center small mt-1" style="gap: 0.35rem;">
                                            <span class="event-color-dot" style="background-color: {{ $esNoLaborable ? '#DC2626' : '#4A6FC1' }};"></span>
                                            <span style="color: #64748B; font-size: 0.76rem; font-weight: 500;">
                                                {{ $evento['descripcion'] }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop
