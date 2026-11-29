<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar Sesión - Sistema de Inscripción</title>

    <!-- Tipografía Global: Nunito (idéntica a layouts/app.blade.php y design-system.css) -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito:400,600,700,800" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">

    <!-- AdminLTE / Bootstrap Grid & Components -->
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">

    <!-- Design System Global del Sistema -->
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    <style>
        /* ==========================================================================
           RESET & TIPOGRAFÍA GLOBAL DEL SISTEMA
           ========================================================================== */
        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1E293B;
            background-color: #FFFFFF;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* ==========================================================================
           LAYOUT SPLIT-SCREEN
           ========================================================================== */
        .split-wrapper {
            min-height: 100vh;
            width: 100%;
            display: flex;
        }

        /* Columna Izquierda: Formulario */
        .form-column {
            background-color: #FFFFFF;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 2.5rem 3rem;
            position: relative;
            z-index: 2;
        }

        .form-inner-container {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 100%;
        }

        /* ==========================================================================
           COLUMNA DERECHA: VISUAL / MARKETING (VELO OSCURO PREMIUM)
           ========================================================================== */
        .visual-column {
            background-image: url('{{ asset("HomePage/comunidad/login.jpeg") }}');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            border-left: 1px solid rgba(255, 255, 255, 0.1);
            min-height: 100vh;
            display: flex;
            position: relative;
            overflow: hidden;
        }

        /* Capa oscura (Slate-900 con 65% de opacidad) */
        .visual-column::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(15, 23, 42, 0.65); /* Slate-900 con 65% de opacidad */
            z-index: 1;
        }

        /* Asegura que el contenido quede por encima de la capa */
        .visual-column > * {
            position: relative;
            z-index: 2;
        }

        /* Badge Superior en fondo oscuro */
        .badge-dark-premium {
            background: rgba(255, 255, 255, 0.12);
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            font-weight: 700;
            padding: 7px 16px;
            border-radius: 50px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
        }

        .visual-title {
            color: #FFFFFF !important;
            font-weight: 600;
            font-size: 26px;
            line-height: 1.35;
            margin-bottom: 0.75rem;
            letter-spacing: -0.01em;
        }

        .visual-description {
            color: #CBD5E1 !important;
            font-size: 15px;
            line-height: 1.65;
            margin-bottom: 0;
        }

        .visual-author-box {
            display: flex;
            align-items: center;
            padding-top: 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.18) !important;
        }

        .avatar-circle {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background-color: #4A6FC1;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(255, 255, 255, 0.35);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.3);
            flex-shrink: 0;
            margin-right: 0.85rem;
        }

        .visual-author-name {
            font-weight: 700;
            color: #FFFFFF !important;
            font-size: 14px;
            line-height: 1.2;
        }

        .visual-author-sub {
            color: #CBD5E1 !important;
            font-size: 12px;
        }

        /* ==========================================================================
           COMPONENTES Y ELEMENTOS DEL FORMULARIO
           ========================================================================== */
        .icon-badge {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background-color: #EDF2FC;
            color: #4A6FC1;
            font-size: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }

        .form-title {
            font-size: 28px;
            font-weight: 700;
            color: #1E293B;
            line-height: 1.25;
            margin-bottom: 0.35rem;
        }

        .form-subtitle {
            font-size: 14px;
            color: #64748B;
            margin-bottom: 1.75rem;
            line-height: 1.5;
        }

        .form-label-modern {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
            display: block;
        }

        .modern-input {
            width: 100%;
            height: 48px;
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 0 16px;
            font-size: 15px;
            color: #1E293B;
            transition: all 0.2s ease-in-out;
            outline: none;
        }

        .modern-input:focus {
            background-color: #FFFFFF;
            border-color: #4A6FC1;
            box-shadow: 0 0 0 3px rgba(74, 111, 193, 0.15);
        }

        .modern-input.is-invalid {
            border-color: #EF4444 !important;
            background-color: #FEF2F2 !important;
        }

        .invalid-feedback {
            color: #EF4444;
            display: block;
            font-size: 12px;
            margin-top: 4px;
            font-weight: 500;
        }

        .alert-error {
            background-color: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #991B1B;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 13px;
            margin-bottom: 1.25rem;
            line-height: 1.45;
            text-align: left;
        }

        .alert-error ul {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .alert-error li + li {
            margin-top: 4px;
        }

        .alert-status {
            background-color: #F0FDF4;
            border: 1px solid #86EFAC;
            color: #166534;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 13px;
            margin-bottom: 1.25rem;
            line-height: 1.45;
            text-align: left;
        }

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
        }

        .checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #475569;
            cursor: pointer;
            user-select: none;
            margin: 0;
        }

        .checkbox-input {
            width: 16px;
            height: 16px;
            accent-color: #4A6FC1;
            cursor: pointer;
            border-radius: 4px;
        }

        /* Botón de envío */
        .btn-submit-modern {
            width: 100%;
            height: 48px;
            background-color: #4A6FC1;
            color: #FFFFFF !important;
            border: none;
            border-radius: 50px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            box-shadow: 0 4px 10px rgba(74, 111, 193, 0.25);
            margin-top: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .btn-submit-modern:hover {
            background-color: #3B5998;
            box-shadow: 0 6px 14px rgba(74, 111, 193, 0.35);
            transform: translateY(-1px);
        }

        /* Enlaces secundarios */
        .login-links {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }

        .login-link {
            color: #4A6FC1;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .login-link:hover {
            color: #3B5998;
            text-decoration: none;
        }

        @media (max-width: 991px) {
            .form-column {
                padding: 2rem 1.5rem;
            }
            .visual-column {
                padding: 2.5rem 2rem;
            }
        }
    </style>
</head>
<body>

    <!-- Preloader Moderno del Sistema -->
    <div id="app-preloader">
        <div class="preloader-content">
            <img src="{{ asset('images/logo-liceo.png') }}" alt="Logo" class="preloader-logo">
            <div class="preloader-spinner"></div>
            <p class="preloader-text">Cargando sistema...</p>
        </div>
    </div>

    <!-- Contenedor Principal Split-Screen -->
    <div class="split-wrapper container-fluid p-0">
        <div class="row no-gutters w-100 min-vh-100">

            <!-- ==================================================================
                 COLUMNA IZQUIERDA: FORMULARIO DE INICIO DE SESIÓN
                 ================================================================== -->
            <div class="col-12 col-md-7 col-lg-6 form-column">
                <div class="form-inner-container">

                    <!-- Header Superior: Logo a la izquierda, Registro a la derecha -->
                    <div class="d-flex justify-content-between align-items-center mb-4 pb-2">
                        <a href="{{ url('/') }}" class="d-flex align-items-center text-decoration-none">
                            <img src="{{ asset('HomePage/comunidad/liceoLogo.png') }}" alt="Logo Liceo Gral Juan Guillermo Iribarren" style="height: 48px; width: auto;" class="mr-2">
                            <div class="d-none d-sm-block">
                                <span class="font-weight-bold text-dark d-block" style="font-size: 14px; line-height: 1.2;">Liceo Gral. Juan G. Iribarren</span>
                                <small class="text-muted" style="font-size: 11px;">Sistema de Inscripción</small>
                            </div>
                        </a>

                        @if (Route::has('register'))
                            <div class="d-flex align-items-center">
                                <span class="text-muted mr-2 d-none d-sm-inline" style="font-size: 13px;">¿No tienes cuenta?</span>
                                <a href="{{ route('register') }}" class="btn-secondary-modern">
                                    <i class="fas fa-user-plus mr-1"></i> Registrarse
                                </a>
                            </div>
                        @endif
                    </div>

                    <!-- Cuerpo Central: Ícono, Títulos y Formulario -->
                    <div class="my-auto py-3">
                        <!-- Ícono de Usuario/Login en Círculo Pastel -->
                        <div class="icon-badge">
                            <i class="fas fa-sign-in-alt"></i>
                        </div>

                        <h1 class="form-title">Bienvenido de nuevo</h1>
                        <p class="form-subtitle">Ingresa tus credenciales para acceder al sistema</p>

                        <!-- Alerta de sesión (por ejemplo, tras reset de password) -->
                        @if (session('status'))
                            <div class="alert-status">
                                {{ session('status') }}
                            </div>
                        @endif

                        <!-- Alertas de Error de Validación -->
                        @if ($errors->any())
                            <div class="alert-error">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Formulario de Iniciar Sesión -->
                        <form action="{{ route('login') }}" method="POST" novalidate>
                            @csrf

                            <!-- Campo Correo Electrónico -->
                            <div class="form-group mb-3">
                                <label for="email" class="form-label-modern">Correo electrónico</label>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    class="modern-input @error('email') is-invalid @enderror" 
                                    placeholder="correo123@gmail.com" 
                                    value="{{ old('email') }}" 
                                    required 
                                    autofocus 
                                    autocomplete="email"
                                >
                            </div>

                            <!-- Campo Contraseña -->
                            <div class="form-group mb-3">
                                <label for="password" class="form-label-modern">Contraseña</label>
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    class="modern-input @error('password') is-invalid @enderror" 
                                    placeholder="••••••••" 
                                    required 
                                    autocomplete="current-password"
                                >
                            </div>

                            <!-- Recordar sesión -->
                            <div class="form-options">
                                <label for="remember" class="checkbox-label">
                                    <input 
                                        type="checkbox" 
                                        id="remember" 
                                        name="remember" 
                                        class="checkbox-input"
                                        {{ old('remember') ? 'checked' : '' }}
                                    >
                                    <span>Recordar sesión</span>
                                </label>
                            </div>

                            <!-- Botón de Iniciar Sesión -->
                            <button type="submit" class="btn-submit-modern">
                                Iniciar Sesión
                            </button>
                        </form>

                        <!-- Enlaces Secundarios Centrados -->
                        <div class="login-links">
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="login-link">
                                    ¿Olvidaste tu contraseña?
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Footer Inferior -->
                    <div class="mt-4 pt-3 text-center text-sm-left" style="border-top: 1px solid #F1F5F9;">
                        <span class="text-muted" style="font-size: 12px;">
                            &copy; {{ date('Y') }} Sistema de Inscripción. Todos los derechos reservados.
                        </span>
                    </div>

                </div>
            </div>

            <!-- ==================================================================
                 COLUMNA DERECHA: VISUAL / MARKETING (Oculta en móviles)
                 ================================================================== -->
            <div class="d-none d-md-flex col-md-5 col-lg-6 visual-column p-0">
                <div class="d-flex flex-column justify-content-center h-100 p-5 w-100" style="max-width: 520px; margin: 0 auto;">
                    
                    <!-- Badge Superior alineado al inicio -->
                    <div class="mb-4 align-self-start">
                        <span class="badge-dark-premium">
                            <i class="fas fa-graduation-cap mr-2"></i> Plataforma Académica
                        </span>
                    </div>

                    <!-- Mensaje Inspirador Central -->
                    <div class="mb-4">
                        <h2 class="visual-title">
                            Bienvenido al futuro de la gestión escolar.
                        </h2>
                        <p class="visual-description">
                            Administra inscripciones, notas y horarios en un solo lugar con la máxima rapidez y transparencia institucional.
                        </p>
                    </div>

                    <!-- Footer / Firma del Autor -->
                    <div class="visual-author-box">
                        <div class="avatar-circle">
                            DA
                        </div>
                        <div>
                            <div class="visual-author-name">Dirección Académica</div>
                            <small class="visual-author-sub">Liceo Gral. Juan Guillermo Iribarren</small>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- Script de Salida Suave del Preloader -->
    <script>
        window.addEventListener('load', function() {
            const preloader = document.getElementById('app-preloader');
            if (preloader) {
                preloader.classList.add('fade-out');
                setTimeout(() => preloader.remove(), 500);
            }
        });
    </script>
</body>
</html>
