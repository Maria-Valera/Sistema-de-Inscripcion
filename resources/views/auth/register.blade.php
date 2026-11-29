<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Crear una cuenta - Sistema de Inscripción</title>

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
            max-width: 520px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 100%;
        }

        /* Columna Derecha: Visual / Marketing con Velo Oscuro Premium */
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

        /* Asegura que todo el contenido quede por encima de la capa */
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
           COMPONENTES Y ELEMENTOS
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
            margin-bottom: 1rem;
        }

        .form-title {
            font-size: 28px;
            font-weight: 700;
            color: #1E293B;
            line-height: 1.25;
            margin-bottom: 0.25rem;
        }

        .form-subtitle {
            font-size: 14px;
            color: #64748B;
            margin-bottom: 1.5rem;
        }

        .modern-alert-info {
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #1E40AF;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 13px;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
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
            height: 46px;
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 0 14px;
            font-size: 14px;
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

        .modern-input.is-valid {
            border-color: #10B981 !important;
        }

        .validation-message {
            font-size: 12px;
            margin-top: 4px;
            font-weight: 500;
        }

        .invalid-feedback {
            color: #EF4444;
            display: block;
        }

        /* Botón de envío */
        .btn-register-submit {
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
        }

        .btn-register-submit:hover {
            background-color: #3B5998;
            box-shadow: 0 6px 14px rgba(74, 111, 193, 0.35);
            transform: translateY(-1px);
        }

        /* Tarjeta flotante simulada en columna visual */
        .visual-preview-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.06);
            padding: 1.75rem;
            margin-bottom: 2rem;
            transition: transform 0.3s ease;
        }

        .visual-preview-card:hover {
            transform: translateY(-2px);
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
            box-shadow: 0 4px 10px rgba(74, 111, 193, 0.3);
            flex-shrink: 0;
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
                 COLUMNA IZQUIERDA: FORMULARIO
                 ================================================================== -->
            <div class="col-12 col-md-7 col-lg-6 form-column">
                <div class="form-inner-container">

                    <!-- Header Superior: Logo a la izquierda, Login a la derecha -->
                    <div class="d-flex justify-content-between align-items-center mb-4 pb-2">
                        <a href="{{ url('/') }}" class="d-flex align-items-center text-decoration-none">
                            <img src="{{ asset('HomePage/comunidad/liceoLogo.png') }}" alt="Logo Liceo Gral Juan Guillermo Iribarren" style="height: 48px; width: auto;" class="mr-2">
                            <div class="d-none d-sm-block">
                                <span class="font-weight-bold text-dark d-block" style="font-size: 14px; line-height: 1.2;">Liceo Gral. Juan G. Iribarren</span>
                                <small class="text-muted" style="font-size: 11px;">Sistema de Inscripción</small>
                            </div>
                        </a>

                        <div class="d-flex align-items-center">
                            <span class="text-muted mr-2 d-none d-sm-inline" style="font-size: 13px;">¿Ya tienes cuenta?</span>
                            <a href="{{ route('login') }}" class="btn-secondary-modern">
                                <i class="fas fa-sign-in-alt mr-1"></i> Inicia sesión
                            </a>
                        </div>
                    </div>

                    <!-- Cuerpo Central: Ícono, Título, Alerta y Campos -->
                    <div class="my-auto py-2">
                        <!-- Ícono de Agregar Usuario en Círculo Pastel -->
                        <div class="icon-badge">
                            <i class="fas fa-user-plus"></i>
                        </div>

                        <h1 class="form-title">Crear una cuenta</h1>
                        <p class="form-subtitle">Ingresa tus datos para registrarte en el sistema</p>

                        <!-- Alerta Informativa Suave -->
                        <div class="modern-alert-info" role="alert">
                            <i class="fas fa-info-circle flex-shrink-0" style="color: #3B82F6; font-size: 16px; margin-top: 2px;"></i>
                            <div>
                                Debes tener tu cédula registrada previamente en el sistema para crear una cuenta. Si no puedes registrarte, contacta a la institución.
                            </div>
                        </div>

                        <!-- Alertas de Error del Servidor -->
                        @if ($errors->any())
                            <div class="alert alert-danger py-2 px-3 mb-3 text-sm" style="border-radius: 8px;">
                                <ul class="mb-0 pl-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Formulario de Registro -->
                        <form action="{{ route('register') }}" method="post" id="registerForm">
                            @csrf

                            <!-- Fila: Tipo de Documento y Número de Documento en la misma fila -->
                            <div class="form-row">
                                <div class="form-group col-12 col-sm-4">
                                    <label for="tipo_documento_id" class="form-label-modern">Tipo Doc.</label>
                                    <select 
                                        name="tipo_documento_id" 
                                        id="tipo_documento_id" 
                                        class="modern-input @error('tipo_documento_id') is-invalid @enderror" 
                                        required 
                                        autofocus
                                    >
                                        <option value="">Seleccione</option>
                                        @php
                                            $tipos = isset($tipoDocumentos) ? $tipoDocumentos : \App\Models\TipoDocumento::where('status', 1)->get();
                                        @endphp
                                        @foreach ($tipos as $tipo)
                                            <option value="{{ $tipo->id }}" {{ old('tipo_documento_id') == $tipo->id ? 'selected' : '' }}>
                                                {{ $tipo->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('tipo_documento_id')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>

                                <div class="form-group col-12 col-sm-8">
                                    <label for="numero_documento" class="form-label-modern">Número de Documento</label>
                                    <input 
                                        type="text" 
                                        name="numero_documento" 
                                        id="numero_documento" 
                                        class="modern-input @error('numero_documento') is-invalid @enderror" 
                                        placeholder="Ej. 12345678" 
                                        value="{{ old('numero_documento') }}" 
                                        maxlength="20" 
                                        required
                                    >
                                    @error('numero_documento')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Correo Electrónico (Ancho Completo) -->
                            <div class="form-group">
                                <label for="email" class="form-label-modern">Correo Electrónico</label>
                                <input 
                                    type="email" 
                                    name="email" 
                                    id="email" 
                                    class="modern-input @error('email') is-invalid @enderror" 
                                    placeholder="nombre@correo.com" 
                                    value="{{ old('email') }}" 
                                    maxlength="255" 
                                    required
                                >
                                @error('email')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>

                            <!-- Contraseña (Ancho Completo) -->
                            <div class="form-group">
                                <label for="password" class="form-label-modern">Contraseña</label>
                                <input 
                                    type="password" 
                                    name="password" 
                                    id="password" 
                                    class="modern-input @error('password') is-invalid @enderror" 
                                    placeholder="Mínimo 8 caracteres (letras y números)" 
                                    required
                                >
                                @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>

                            <!-- Confirmar Contraseña (Ancho Completo) -->
                            <div class="form-group mb-4">
                                <label for="password_confirmation" class="form-label-modern">Confirmar Contraseña</label>
                                <input 
                                    type="password" 
                                    name="password_confirmation" 
                                    id="password_confirmation" 
                                    class="modern-input" 
                                    placeholder="Repite tu contraseña" 
                                    required
                                >
                            </div>

                            <!-- Botón de Registro a Ancho Completo -->
                            <button type="submit" class="btn-register-submit">
                                Registrar cuenta
                            </button>
                        </form>
                    </div>

                    <!-- Footer Inferior -->
                    <div class="mt-4 pt-3 text-center text-sm-left" style="border-top: 1px solid #F1F5F9;">
                        <span class="text-muted" style="font-size: 12px;">
                            &copy; {{ date('Y') }} Liceo Juan Guillermo Iribarren. Todos los derechos reservados.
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

    <!-- jQuery & Bootstrap Scripts -->
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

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

    <!-- Validación Dinámica en Tiempo Real -->
    <script>
    $(document).ready(function() {
        let emailTimeout;

        // Validación del tipo de documento
        $('select[name="tipo_documento_id"]').on('change', function() {
            const val = $(this).val();
            const $parent = $(this).parent();
            $parent.find('.validation-message').remove();
            $(this).removeClass('is-valid is-invalid');

            if (!val) {
                $(this).addClass('is-invalid');
                $parent.append('<div class="validation-message invalid-feedback">Seleccione un tipo de documento.</div>');
            } else {
                $(this).addClass('is-valid');
            }
        });

        // Validación del número de documento
        $('input[name="numero_documento"]').on('input', function() {
            const val = $(this).val().trim();
            const $parent = $(this).parent();
            $parent.find('.validation-message').remove();
            $(this).removeClass('is-valid is-invalid');

            if (val.length === 0) return;

            if (val.length > 20) {
                $(this).addClass('is-invalid');
                $parent.append('<div class="validation-message invalid-feedback">El número de documento no puede superar 20 caracteres.</div>');
            } else {
                $(this).addClass('is-valid');
            }
        });

        // Validación del email
        $('input[name="email"]').on('input', function() {
            const email = $(this).val().trim();
            const $parent = $(this).parent();
            
            $parent.find('.validation-message').remove();
            $(this).removeClass('is-valid is-invalid');
            
            clearTimeout(emailTimeout);
            if (email.length === 0) return;

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                $(this).addClass('is-invalid');
                $parent.append('<div class="validation-message invalid-feedback">El formato del correo electrónico no es válido.</div>');
                return;
            }

            if (email.length > 255) {
                $(this).addClass('is-invalid');
                $parent.append('<div class="validation-message invalid-feedback">El correo electrónico no puede tener más de 255 caracteres.</div>');
                return;
            }

            $(this).removeClass('is-invalid').addClass('is-valid');
        });

        // Validación de la contraseña (mínimo 8 caracteres, con letras y números)
        $('input[name="password"]').on('input', function() {
            const password = $(this).val();
            const $parent = $(this).parent();
            
            $parent.find('.validation-message').remove();
            $(this).removeClass('is-valid is-invalid');
            
            if (password.length === 0) return;

            const hasLetter = /[a-zA-Z]/.test(password);
            const hasNumber = /[0-9]/.test(password);

            if (password.length < 8) {
                $(this).addClass('is-invalid');
                $parent.append('<div class="validation-message invalid-feedback">La contraseña debe tener al menos 8 caracteres.</div>');
            } else if (!hasLetter || !hasNumber) {
                $(this).addClass('is-invalid');
                $parent.append('<div class="validation-message invalid-feedback">La contraseña debe contener al menos una letra y un número.</div>');
            } else {
                $(this).addClass('is-valid');
            }

            // Revalidar confirmación de contraseña si ya tiene valor
            if ($('input[name="password_confirmation"]').val().length > 0) {
                $('input[name="password_confirmation"]').trigger('input');
            }
        });

        // Validación de confirmación de contraseña
        $('input[name="password_confirmation"]').on('input', function() {
            const password = $('input[name="password"]').val();
            const confirmation = $(this).val();
            const $parent = $(this).parent();
            
            $parent.find('.validation-message').remove();
            $(this).removeClass('is-valid is-invalid');
            
            if (confirmation.length === 0) return;

            if (password !== confirmation) {
                $(this).addClass('is-invalid');
                $parent.append('<div class="validation-message invalid-feedback">La confirmación de contraseña no coincide.</div>');
            } else {
                $(this).addClass('is-valid');
            }
        });

        // Envío del formulario
        $('#registerForm').on('submit', function(e) {
            if (!$('select[name="tipo_documento_id"]').val()) {
                e.preventDefault();
                $('select[name="tipo_documento_id"]').addClass('is-invalid');
                return false;
            }
        });
    });
    </script>
</body>
</html>
