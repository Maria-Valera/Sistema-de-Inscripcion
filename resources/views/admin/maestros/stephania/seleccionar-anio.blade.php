@extends('adminlte::page')

@section('title', 'Seleccionar Año Escolar')

@section('classes_body', 'sidebar-collapse layout-auth-fullscreen')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <style>
        /* ==========================================================================
           RESET & ESTILOS DE PANTALLA COMPLETA (LAYOUT AUTH FULLSCREEN)
           ========================================================================== */
        /* Body sin scroll SOLO en esta vista */
        body.layout-auth-fullscreen {
            overflow: hidden !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Ocultar navbar, sidebar y footer SOLO en esta vista */
        body.layout-auth-fullscreen .main-header,
        body.layout-auth-fullscreen .navbar,
        body.layout-auth-fullscreen .main-sidebar, 
        body.layout-auth-fullscreen .sidebar, 
        body.layout-auth-fullscreen [class*="sidebar-dark-"],
        body.layout-auth-fullscreen .main-footer {
            display: none !important;
        }

        /* Ajustar el contenedor principal para que ocupe toda la pantalla sin márgenes */
        body.layout-auth-fullscreen .content-wrapper, 
        body.layout-auth-fullscreen:not(.sidebar-mini-md):not(.sidebar-mini-xs):not(.layout-top-nav) .content-wrapper {
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
        }

        /* Ocultar el botón hamburguesa en el navbar */
        body.layout-auth-fullscreen .nav-item [data-widget="pushmenu"] {
            display: none !important;
        }

        /* ==========================================================================
           CONTENEDOR PRINCIPAL CON IMAGEN DEL LICEO DE BORDE A BORDE
           ========================================================================== */
        body.layout-auth-fullscreen .bg-auth-image {
            position: fixed !important; /* Lo fija a la ventana completa */
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important; /* 100% del ancho de la ventana */
            height: 100vh !important; /* 100% del alto de la ventana */
            margin: 0 !important;
            padding: 1.5rem 1rem !important;
            background-image: url('{{ asset("HomePage/comunidad/login.jpeg") }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000; /* Asegura que esté por encima de otros elementos */
            overflow-y: auto;
        }

        /* Capa oscura sobre la imagen (Slate-900 con 70% de opacidad) */
        body.layout-auth-fullscreen .bg-auth-image::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(15, 23, 42, 0.7);
            z-index: 1;
        }

        /* Asegura que la tarjeta quede por encima de la capa oscura */
        body.layout-auth-fullscreen .bg-auth-image > .card-container {
            position: relative;
            z-index: 1001; /* Por encima de la capa de 1000 */
            width: 100%;
            max-width: 500px; /* Tamaño solicitado */
            margin: auto;
        }

        /* Tarjeta central minimalista (Card Moderna) */
        .select-year-card {
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 20px 30px -5px rgba(0, 0, 0, 0.3), 0 10px 15px -5px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 2.5rem;
            animation: fadeInCard 0.35s ease-out;
        }

        @keyframes fadeInCard {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Encabezado */
        .card-header-minimal {
            text-align: center;
            margin-bottom: 1.75rem;
        }

        .liceo-logo-img {
            max-height: 78px;
            width: auto;
            object-fit: contain;
            margin-bottom: 1.25rem;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.04));
        }

        .card-custom-title {
            font-size: 24px;
            font-weight: 700;
            color: #1E293B;
            line-height: 1.25;
            margin-bottom: 0.35rem;
        }

        .card-custom-subtitle {
            font-size: 14px;
            color: #64748B;
            line-height: 1.5;
            margin-bottom: 0;
        }

        /* Formulario y Selector */
        .form-label-modern {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
            display: block;
        }

        .modern-select {
            width: 100%;
            height: 48px;
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 0 40px 0 16px;
            font-size: 14px;
            font-weight: 500;
            color: #1E293B;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2364748B' viewBox='0 0 16 16'%3E%3Cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 14px 14px;
            transition: all 0.2s ease-in-out;
            outline: none;
            cursor: pointer;
        }

        .modern-select:focus {
            background-color: #FFFFFF;
            border-color: #4A6FC1;
            box-shadow: 0 0 0 3px rgba(74, 111, 193, 0.15);
        }

        /* Alerta sutil de "Sin Año Activo" (Paso de Configuración Inicial) */
        .alert-no-activo {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-left: 4px solid #F59E0B;
            border-radius: 8px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-no-activo-icon {
            color: #F59E0B;
            font-size: 20px;
            flex-shrink: 0;
        }

        .alert-no-activo-title {
            font-size: 14px;
            font-weight: 700;
            color: #1E293B;
            line-height: 1.3;
        }

        .alert-no-activo-subtitle {
            font-size: 13px;
            color: #64748B;
            line-height: 1.4;
            margin-top: 1px;
        }

        /* Alertas informativas dinámicas */
        .alert-info-pastel {
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #1E40AF;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13px;
            line-height: 1.45;
            display: flex;
            align-items: center;
        }

        .alert-warning-pastel {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            color: #92400E;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13px;
            line-height: 1.45;
            display: flex;
            align-items: center;
        }

        /* Botón Primario Moderno Azul Institucional */
        .btn-primary-modern,
        .btn-submit-modern {
            width: 100%;
            height: 48px;
            background-color: #4A6FC1;
            color: #FFFFFF !important;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
            box-shadow: 0 4px 10px rgba(74, 111, 193, 0.22);
            text-decoration: none !important;
        }

        .btn-primary-modern:hover,
        .btn-submit-modern:hover {
            background-color: #3B5998;
            box-shadow: 0 6px 14px rgba(74, 111, 193, 0.32);
            transform: translateY(-1px);
            color: #FFFFFF !important;
            text-decoration: none !important;
        }

        .btn-primary-modern:active,
        .btn-submit-modern:active {
            transform: translateY(0);
        }

        .btn-submit-modern {
            margin-top: 1.25rem;
        }

        /* Footer sutil */
        .card-custom-footer {
            margin-top: 1.75rem;
            padding-top: 1.25rem;
            border-top: 1px solid #F1F5F9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            color: #64748B;
        }

        .link-logout {
            color: #64748B;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: color 0.15s ease;
        }

        .link-logout:hover {
            color: #EF4444;
            text-decoration: none;
        }
    </style>
@stop

@section('content')
    <div class="bg-auth-image">
        <div class="select-year-card card-container">
            
            {{-- Encabezado Minimalista con Logo del Liceo --}}
            <div class="card-header-minimal">
                <img src="{{ asset('HomePage/comunidad/liceoLogo.png') }}" 
                     alt="Logo Liceo Gral Juan Guillermo Iribarren" 
                     class="liceo-logo-img">
                <h1 class="card-custom-title">Seleccionar Año Escolar</h1>
                <p class="card-custom-subtitle">Elige el período académico con el que deseas trabajar</p>
            </div>

            {{-- Alertas de Sesión --}}
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 mb-3" style="border-radius: 8px; font-size: 13px;" role="alert">
                    <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert-info-pastel mb-3">
                    <i class="fas fa-info-circle mr-2"></i>
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            {{-- Aviso sutil y botón cuando no hay ningún año escolar activo --}}
            @if(!$anioActivo)
                <div class="alert-no-activo mb-3">
                    <i class="fas fa-exclamation-triangle alert-no-activo-icon"></i>
                    <div class="alert-no-activo-content">
                        <div class="alert-no-activo-title">No hay ningún año escolar activo</div>
                        <div class="alert-no-activo-subtitle">Crea y activa un nuevo período para operar.</div>
                    </div>
                </div>

                @can('anio_escolar.gestionar')
                    @if (auth()->user()->can('lapsos.gestionar') && auth()->user()->can('calendario_academico.gestionar') && Route::has('admin.asistente.anio'))
                        <a href="{{ route('admin.asistente.anio') }}" class="btn-primary-modern mb-3">
                            <i class="fas fa-plus mr-1"></i>
                            <span>Crear Nuevo Año Escolar</span>
                        </a>
                    @elseif (Route::has('admin.anio-escolar.create'))
                        <a href="{{ route('admin.anio-escolar.create') }}" class="btn-primary-modern mb-3">
                            <i class="fas fa-plus mr-1"></i>
                            <span>Crear Nuevo Año Escolar</span>
                        </a>
                    @endif
                @endcan
            @endif

            @if($anios->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-calendar-times fa-3x mb-3 text-secondary" style="opacity: 0.5;"></i>
                    <h6 class="font-weight-bold mb-1" style="color: #334155;">Sin años escolares disponibles</h6>
                    <p class="small text-muted mb-0">Crea el primer año escolar usando el botón superior para ingresar al sistema.</p>
                </div>
            @else
                {{-- Formulario de selección --}}
                <form action="{{ route('admin.anio-escolar.guardar') }}" method="POST" id="formSeleccionarAnio">
                    @csrf
                    
                    <div class="form-group mb-3">
                        <label for="anio_escolar_id" class="form-label-modern">
                            Período Académico
                        </label>
                        <select name="anio_escolar_id" id="anio_escolar_id" class="modern-select" required>
                            @foreach($anios as $anio)
                                @php
                                    $esActivo = in_array($anio->status, ['Activo', 'Extendido']);
                                    $esSeleccionado = ($anio->id === $anioSeleccionadoId);
                                    $inicioAnio = $anio->inicio_anio_escolar ? \Carbon\Carbon::parse($anio->inicio_anio_escolar)->format('Y') : '';
                                    $cierreAnio = $anio->cierre_anio_escolar ? \Carbon\Carbon::parse($anio->cierre_anio_escolar)->format('Y') : '';
                                    $etiqueta = $esActivo ? 'Activo' : 'Solo consulta';
                                @endphp
                                <option value="{{ $anio->id }}" 
                                        data-activo="{{ $esActivo ? '1' : '0' }}"
                                        {{ $esSeleccionado || ($loop->first && !$anioSeleccionadoId) ? 'selected' : '' }}>
                                    Período {{ $inicioAnio }} - {{ $cierreAnio }} ({{ $etiqueta }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Banner dinámico informativo según el período elegido --}}
                    <div id="banner-estado" class="mb-4">
                        <div id="estado-consulta" class="alert-warning-pastel d-none">
                            <i class="fas fa-lock mr-2 text-warning flex-shrink-0"></i>
                            <span>Ha seleccionado un <strong>año anterior</strong>. El sistema operará en modo de <strong>solo consulta</strong>.</span>
                        </div>
                        <div id="estado-activo" class="alert-info-pastel d-none">
                            <i class="fas fa-info-circle mr-2 text-primary flex-shrink-0"></i>
                            <span>Ha seleccionado el <strong>año activo</strong>. Podrá realizar inscripciones y modificaciones.</span>
                        </div>
                    </div>

                    {{-- Botón de Ingreso --}}
                    <button type="submit" class="btn-submit-modern">
                        <i class="fas fa-sign-in-alt mr-1"></i>
                        <span>Ingresar al sistema</span>
                    </button>
                </form>
            @endif

            {{-- Pie de tarjeta con info de usuario y cierre de sesión sutil --}}
            <div class="card-custom-footer">
                <span class="d-flex align-items-center">
                    <i class="fas fa-user-circle mr-1.5 text-secondary" style="font-size: 15px;"></i>
                    {{ auth()->user()->name ?? 'Administrador' }}
                </span>
                <a href="{{ route('logout') }}" 
                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();" 
                   class="link-logout">
                    <i class="fas fa-sign-out-alt mr-1"></i> Cerrar sesión
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>

        </div>
    </div>
@stop

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const select = document.getElementById('anio_escolar_id');
        const estadoConsulta = document.getElementById('estado-consulta');
        const estadoActivo = document.getElementById('estado-activo');

        function actualizarBanner() {
            if (!select) return;
            const selectedOption = select.options[select.selectedIndex];
            const esActivo = selectedOption && selectedOption.getAttribute('data-activo') === '1';

            if (esActivo) {
                if (estadoActivo) estadoActivo.classList.remove('d-none');
                if (estadoConsulta) estadoConsulta.classList.add('d-none');
            } else {
                if (estadoConsulta) estadoConsulta.classList.remove('d-none');
                if (estadoActivo) estadoActivo.classList.add('d-none');
            }
        }

        if (select) {
            select.addEventListener('change', actualizarBanner);
            actualizarBanner();
        }
    });
</script>
@stop
