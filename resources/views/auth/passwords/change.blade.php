<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Cambiar Contraseña - Sistema de Inscripción</title>

    <!-- Tipografía Global: Nunito -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito:400,600,700,800" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">

    <!-- AdminLTE / Bootstrap Grid & Components -->
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">

    <!-- Design System Global del Sistema -->
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    <style>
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

        .split-wrapper {
            min-height: 100vh;
            width: 100%;
            display: flex;
        }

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

        .visual-column::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(15, 23, 42, 0.65);
            z-index: 1;
        }

        .visual-column > * {
            position: relative;
            z-index: 2;
        }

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
            font-size: 2rem;
            line-height: 1.25;
            margin-bottom: 1rem;
        }

        .visual-description {
            color: rgba(255, 255, 255, 0.85);
            font-size: 15px;
            line-height: 1.6;
        }

        .visual-author-box {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.15);
        }

        .avatar-circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4A6FC1, #3B5998);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .visual-author-name {
            color: #FFFFFF;
            font-weight: 700;
            font-size: 14px;
            line-height: 1.2;
        }

        .visual-author-sub {
            color: rgba(255, 255, 255, 0.72);
            font-size: 12px;
        }

        .icon-badge {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background-color: #EFF6FF;
            color: #4A6FC1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 1.25rem;
        }

        .form-title {
            font-size: 1.65rem;
            font-weight: 800;
            color: #0F172A;
            margin-bottom: 0.4rem;
            letter-spacing: -0.02em;
        }

        .form-subtitle {
            color: #64748B;
            font-size: 14.5px;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .form-label-modern {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 0.4rem;
        }

        .modern-input {
            width: 100%;
            height: 46px;
            padding: 0 1rem;
            border: 1.5px solid #E2E8F0;
            border-radius: 10px;
            font-size: 14.5px;
            color: #0F172A;
            background-color: #F8FAFC;
            transition: all 0.2s ease;
        }

        .modern-input:focus {
            outline: none;
            border-color: #4A6FC1;
            background-color: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(74, 111, 193, 0.12);
        }

        .modern-input.is-invalid {
            border-color: #EF4444;
            background-color: #FEF2F2;
        }

        .alert-error {
            background-color: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            font-size: 13.5px;
            margin-bottom: 1.25rem;
        }

        .alert-error ul {
            margin: 0;
            padding-left: 1.25rem;
        }

        .alert-status {
            background-color: #DCFCE7;
            color: #166534;
            border: 1px solid #BBF7D0;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 1.25rem;
        }

        .btn-submit-modern {
            width: 100%;
            height: 46px;
            background-color: #4A6FC1;
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 10px rgba(74, 111, 193, 0.25);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-submit-modern:hover {
            background-color: #3B5998;
            box-shadow: 0 6px 14px rgba(74, 111, 193, 0.35);
            transform: translateY(-1px);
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

            <!-- COLUMNA IZQUIERDA: CAMBIO DE CONTRASEÑA -->
            <div class="col-12 col-md-7 col-lg-6 form-column">
                <div class="form-inner-container">

                    <!-- Header Superior -->
                    <div class="d-flex justify-content-between align-items-center mb-4 pb-2">
                        <a href="{{ url('/') }}" class="d-flex align-items-center text-decoration-none">
                            <img src="{{ asset('HomePage/comunidad/liceoLogo.png') }}" alt="Logo Liceo Gral Juan Guillermo Iribarren" style="height: 48px; width: auto;" class="mr-2">
                            <div class="d-none d-sm-block">
                                <span class="font-weight-bold text-dark d-block" style="font-size: 14px; line-height: 1.2;">Liceo Gral. Juan G. Iribarren</span>
                                <small class="text-muted" style="font-size: 11px;">Sistema de Inscripción</small>
                            </div>
                        </a>
                    </div>

                    <!-- Cuerpo Central -->
                    <div class="my-auto py-3">
                        <div class="icon-badge">
                            <i class="fas fa-key"></i>
                        </div>

                        <h1 class="form-title">Cambiar contraseña</h1>
                        <p class="form-subtitle">
                            Por seguridad, debes actualizar tu contraseña antes de continuar al sistema.
                        </p>

                        @if (session('status'))
                            <div class="alert-status">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert-error">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('password.change.post') }}" method="POST" novalidate>
                            @csrf

                            <div class="form-group mb-3">
                                <label for="current_password" class="form-label-modern">Contraseña actual</label>
                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    class="modern-input @error('current_password') is-invalid @enderror"
                                    placeholder="••••••••"
                                    required
                                    autofocus
                                >
                            </div>

                            <div class="form-group mb-3">
                                <label for="password" class="form-label-modern">Nueva contraseña</label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="modern-input @error('password') is-invalid @enderror"
                                    placeholder="Mínimo 8 caracteres, con letras y números"
                                    required
                                >
                            </div>

                            <div class="form-group mb-4">
                                <label for="password_confirmation" class="form-label-modern">Confirmar nueva contraseña</label>
                                <input
                                    type="password"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    class="modern-input"
                                    placeholder="Repite la nueva contraseña"
                                    required
                                >
                            </div>

                            <button type="submit" class="btn-submit-modern">
                                <i class="fas fa-check-circle"></i>
                                <span>Cambiar Contraseña</span>
                            </button>
                        </form>
                    </div>

                    <!-- Footer Inferior -->
                    <div class="mt-4 pt-3 text-center text-sm-left" style="border-top: 1px solid #F1F5F9;">
                        <span class="text-muted" style="font-size: 12px;">
                            &copy; {{ date('Y') }} Sistema de Inscripción. Todos los derechos reservados.
                        </span>
                    </div>

                </div>
            </div>

            <!-- COLUMNA DERECHA: VISUAL / MARKETING -->
            <div class="d-none d-md-flex col-md-5 col-lg-6 visual-column p-0">
                <div class="d-flex flex-column justify-content-center h-100 p-5 w-100" style="max-width: 520px; margin: 0 auto;">

                    <div class="mb-4 align-self-start">
                        <span class="badge-dark-premium">
                            <i class="fas fa-graduation-cap mr-2"></i> Plataforma Académica
                        </span>
                    </div>

                    <div class="mb-4">
                        <h2 class="visual-title">
                            Bienvenido al futuro de la gestión escolar.
                        </h2>
                        <p class="visual-description">
                            Administra inscripciones, notas y horarios en un solo lugar con la máxima rapidez y transparencia institucional.
                        </p>
                    </div>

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
