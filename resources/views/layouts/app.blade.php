<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts --> 
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="">

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])

    <!-- Tailwind CSS -->
    @vite(['resources/css/app.css'])

    <!-- Design System Global -->
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    
    
</head>
<body>
    <!-- Alerta Global de Sin Conexión -->
    <div id="offline-alert" class="alert alert-danger text-center mb-0 rounded-0 font-weight-bold fw-bold" style="display: none; position: fixed; top: 0; left: 0; right: 0; z-index: 999999; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
        <i class="fas fa-wifi mr-2 me-2"></i> Sin conexión a internet. Revisa tu red. Los cambios no se guardarán hasta que vuelvas a conectarte.
    </div>

    {{-- Preloader Moderno del Sistema --}}
    <div id="app-preloader">
        <div class="preloader-content">
            <img src="{{ asset('images/logo-liceo.png') }}" alt="Logo" class="preloader-logo">
            <div class="preloader-spinner"></div>
            <p class="preloader-text">Cargando sistema...</p>
        </div>
    </div>

    <div id="app">
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">
                    {{ config('app.name', 'Laravel') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left Side Of Navbar -->
                    <ul class="navbar-nav me-auto">

                    </ul>
                    

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                    {{ Auth::user()->name }}
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>

                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        <main class="py-4">
            @yield('content')
        </main>
    </div>

    {{-- Script de Salida Suave del Preloader --}}
    <script>
        window.addEventListener('load', function() {
            const preloader = document.getElementById('app-preloader');
            if (preloader) {
                preloader.classList.add('fade-out');
                // Eliminarlo del DOM después de la transición
                setTimeout(() => preloader.remove(), 500);
            }
        });
    </script>

    <!-- Script de Detección de Red y Manejo de Errores Livewire -->
    <script>
        (function() {
            function updateOnlineStatus() {
                const alertEl = document.getElementById('offline-alert');
                if (!alertEl) return;
                if (!navigator.onLine) {
                    alertEl.style.display = 'block';
                } else {
                    alertEl.style.display = 'none';
                }
            }

            window.addEventListener('offline', function() {
                const alertEl = document.getElementById('offline-alert');
                if (alertEl) alertEl.style.display = 'block';
            });

            window.addEventListener('online', function() {
                const alertEl = document.getElementById('offline-alert');
                if (alertEl) alertEl.style.display = 'none';
                if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Conexión restablecida',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            });

            // Verificar al cargar la página
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', updateOnlineStatus);
            } else {
                updateOnlineStatus();
            }

            // Manejo de Errores en Livewire (Evitar Botones Congelados)
            function initLivewireNetworkHook() {
                if (typeof Livewire !== 'undefined' && Livewire.hook) {
                    Livewire.hook('request', ({ fail }) => {
                        fail(({ status, preventDefault }) => {
                            if (status === 0 || status === 500) {
                                if (window.Swal) {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error de conexión',
                                        text: 'No se pudo conectar con el servidor. Verifica tu internet o contacta al administrador.'
                                    });
                                } else {
                                    alert('Error de conexión. Verifica tu internet o contacta al administrador.');
                                }
                                if (typeof preventDefault === 'function') {
                                    preventDefault(); // Evita que la interfaz se quede cargando
                                }
                            }
                        });
                    });
                }
            }

            document.addEventListener('livewire:init', initLivewireNetworkHook);
            if (window.Livewire) {
                initLivewireNetworkHook();
            }
        })();
    </script>
</body>
</html>
