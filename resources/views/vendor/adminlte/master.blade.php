<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    {{-- Base Meta Tags --}}
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Custom Meta Tags --}}
    @yield('meta_tags')

    {{-- Title --}}
    <title>
        @yield('title_prefix', config('adminlte.title_prefix', ''))
        @yield('title', config('adminlte.title', 'AdminLTE 3'))
        @yield('title_postfix', config('adminlte.title_postfix', ''))
    </title>

    {{-- Custom stylesheets (pre AdminLTE) --}}
    @yield('adminlte_css_pre')

    {{-- Base Stylesheets (depends on Laravel asset bundling tool) --}}
    @if(config('adminlte.enabled_laravel_mix', false))
        <link rel="stylesheet" href="{{ mix(config('adminlte.laravel_mix_css_path', 'css/app.css')) }}">
    @else
        @switch(config('adminlte.laravel_asset_bundling', false))
            @case('mix')
                <link rel="stylesheet" href="{{ mix(config('adminlte.laravel_css_path', 'css/app.css')) }}">
            @break

            @case('vite')
                @vite([config('adminlte.laravel_css_path', 'resources/css/app.css'), config('adminlte.laravel_js_path', 'resources/js/app.js')])
            @break

            @case('vite_js_only')
                @vite(config('adminlte.laravel_js_path', 'resources/js/app.js'))
            @break

            @default
                <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
                <link rel="stylesheet" href="{{ asset('vendor/overlayScrollbars/css/OverlayScrollbars.min.css') }}">
                <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">

                @if(config('adminlte.google_fonts.allowed', true))
                    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">
                @endif
        @endswitch
    @endif

    {{-- Extra Configured Plugins Stylesheets --}}
    @include('adminlte::plugins', ['type' => 'css'])

    {{-- Livewire Styles --}}
    @if(config('adminlte.livewire'))
        @if(intval(app()->version()) >= 7)
            @livewireStyles
        @else
            <livewire:styles />
        @endif
    @endif

    {{-- Custom Stylesheets (post AdminLTE) --}}
    @yield('adminlte_css')

    {{-- Favicon --}}
    @if(config('adminlte.use_ico_only'))
        <link rel="shortcut icon" href="{{ asset('favicons/favicon.ico') }}" />
    @elseif(config('adminlte.use_full_favicon'))
        <link rel="shortcut icon" href="{{ asset('favicons/favicon.ico') }}" />
        <link rel="apple-touch-icon" sizes="57x57" href="{{ asset('favicons/apple-icon-57x57.png') }}">
        <link rel="apple-touch-icon" sizes="60x60" href="{{ asset('favicons/apple-icon-60x60.png') }}">
        <link rel="apple-touch-icon" sizes="72x72" href="{{ asset('favicons/apple-icon-72x72.png') }}">
        <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('favicons/apple-icon-76x76.png') }}">
        <link rel="apple-touch-icon" sizes="114x114" href="{{ asset('favicons/apple-icon-114x114.png') }}">
        <link rel="apple-touch-icon" sizes="120x120" href="{{ asset('favicons/apple-icon-120x120.png') }}">
        <link rel="apple-touch-icon" sizes="144x144" href="{{ asset('favicons/apple-icon-144x144.png') }}">
        <link rel="apple-touch-icon" sizes="152x152" href="{{ asset('favicons/apple-icon-152x152.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicons/apple-icon-180x180.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicons/favicon-16x16.png') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicons/favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicons/favicon-96x96.png') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicons/android-icon-192x192.png') }}">
        <link rel="manifest" crossorigin="use-credentials" href="{{ asset('favicons/manifest.json') }}">
        <meta name="msapplication-TileColor" content="#ffffff">
        <meta name="msapplication-TileImage" content="{{ asset('favicons/ms-icon-144x144.png') }}">
    @endif
{{--     @vite(['resources/js/app.js'])
 --}}
</head>

<body class="@yield('classes_body')" @yield('body_data')>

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

    {{-- Body Content --}}
    @yield('body')

    {{-- Base Scripts (depends on Laravel asset bundling tool) --}}
    @if(config('adminlte.enabled_laravel_mix', false))
        <script src="{{ mix(config('adminlte.laravel_mix_js_path', 'js/app.js')) }}"></script>
    @else
        @switch(config('adminlte.laravel_asset_bundling', false))
            @case('mix')
                <script src="{{ mix(config('adminlte.laravel_js_path', 'js/app.js')) }}"></script>
            @break

            @case('vite')
            @case('vite_js_only')
            @break

            @default
                <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
                <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
                <script src="{{ asset('vendor/overlayScrollbars/js/jquery.overlayScrollbars.min.js') }}"></script>
                <script src="{{ asset('vendor/adminlte/dist/js/adminlte.min.js') }}"></script>
        @endswitch
    @endif

    {{-- Extra Configured Plugins Scripts --}}
    @include('adminlte::plugins', ['type' => 'js'])

    {{-- Livewire Script --}}
    @if(config('adminlte.livewire'))
        @if(intval(app()->version()) >= 7)
            @livewireScripts
        @else
            <livewire:scripts />
        @endif
    @endif

    {{-- Custom Scripts --}}
    @yield('adminlte_js')

    {{-- Script de Salida Suave del Preloader --}}
    <script>
        window.addEventListener('load', function() {
            const preloader = document.getElementById('app-preloader');
            if (preloader) {
                preloader.classList.add('fade-out');
                // Quitarlo del DOM después de la transición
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
                            if ((status === 0 && !navigator.onLine) || status === 500) {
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

    {{-- Buscador del Menú Lateral Multinivel (Tolerante a Acentos, Ñ y Mayúsculas) --}}
    <script>
        let catalogoSidebar = null;

        function normalizarTexto(texto) {
            if (!texto) return '';
            return texto
                .toString()
                .toLowerCase()
                .replace(/ñ/g, 'n')
                .replace(/Ñ/g, 'n')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .trim();
        }

        function indexarCatalogoSidebar() {
            catalogoSidebar = [];
            let categoriaActual = 'MENÚ PRINCIPAL';

            $('.main-sidebar .nav-sidebar').children().each(function() {
                const $el = $(this);

                if ($el.hasClass('nav-header')) {
                    categoriaActual = $el.text().trim() || 'MENÚ PRINCIPAL';
                    return;
                }

                if ($el.find('[data-widget="sidebar-search"]').length) {
                    return;
                }

                const $treeview = $el.find('> .nav-treeview');
                if ($treeview.length > 0) {
                    const $parentLink = $el.find('> .nav-link');
                    const tituloPadre = $parentLink.find('p').clone().children().remove().end().text().trim() 
                                     || $parentLink.text().trim();

                    $treeview.find('.nav-item > .nav-link').each(function() {
                        const $subLink = $(this);
                        const subHref = $subLink.attr('href');
                        const subTitulo = $subLink.find('p').clone().children().remove().end().text().trim() 
                                       || $subLink.text().trim();

                        if (subTitulo && subHref && subHref !== '#' && subHref !== 'javascript:void(0)') {
                            catalogoSidebar.push({
                                texto: subTitulo,
                                ruta: subHref,
                                categoria: tituloPadre || categoriaActual,
                                padre: tituloPadre,
                                header: categoriaActual
                            });
                        }
                    });
                } else {
                    const $link = $el.find('> .nav-link');
                    const href = $link.attr('href');
                    const titulo = $link.find('p').clone().children().remove().end().text().trim() 
                                 || $link.text().trim();

                    if (titulo && href && href !== '#' && href !== 'javascript:void(0)') {
                        catalogoSidebar.push({
                            texto: titulo,
                            ruta: href,
                            categoria: categoriaActual,
                            padre: '',
                            header: categoriaActual
                        });
                    }
                }
            });
        }

        function ejecutarBusquedaSidebar(query) {
            const busqueda = normalizarTexto(query);
            const $results = $('.sidebar-search-results');
            const $resultsGroup = $('.sidebar-search-results .list-group');
            const $widgetContainer = $('[data-widget="sidebar-search"]').parent();

            // Asegurar clase dropdown-resultados en el contenedor
            $resultsGroup.addClass('dropdown-resultados');

            // 1. Si el buscador está vacío: ocultar dropdown y restaurar menú completo
            if (busqueda === '') {
                $('body').removeClass('sidebar-is-searching');
                $results.hide();
                $resultsGroup.empty();
                $widgetContainer.removeClass('sidebar-search-open');
                $('[data-widget="sidebar-search"] .btn-sidebar i, .sidebar-search .btn i')
                    .removeClass('fa-times')
                    .addClass('fa-search');

                // Restaurar menú original del sidebar (todos los elementos y categorías)
                $('.nav-sidebar > li, .nav-sidebar .nav-item, .nav-sidebar .nav-header').show();
                $('.nav-sidebar .nav-treeview').each(function() {
                    const $parent = $(this).closest('.nav-item');
                    if (!$parent.hasClass('menu-open')) {
                        $(this).hide();
                    } else {
                        $(this).show();
                    }
                });
                return;
            }

            // 2. Si hay texto: ocultar el menú de fondo para evitar ruido visual
            $('body').addClass('sidebar-is-searching');
            $('.nav-sidebar > li').not(':has([data-widget="sidebar-search"])').hide();

            // Asegurar que el catálogo esté indexado
            if (!catalogoSidebar || catalogoSidebar.length === 0) {
                indexarCatalogoSidebar();
            }

            // 3. Filtrar en el catálogo completo de todos los niveles
            let resultados = [];
            let urlsAgregadas = new Set();

            catalogoSidebar.forEach(function(item) {
                const normTexto = normalizarTexto(item.texto);
                const normCat = normalizarTexto(item.categoria);
                const normPadre = normalizarTexto(item.padre);
                const normHeader = normalizarTexto(item.header);
                const normRuta = normalizarTexto(item.ruta);

                const coincide = normTexto.includes(busqueda) || 
                                 normCat.includes(busqueda) || 
                                 normPadre.includes(busqueda) || 
                                 normHeader.includes(busqueda) ||
                                 normRuta.includes(busqueda);

                if (coincide && !urlsAgregadas.has(item.ruta)) {
                    urlsAgregadas.add(item.ruta);
                    resultados.push(item);
                }
            });

            // 4. Renderizar TODOS los resultados en el dropdown
            $resultsGroup.empty();

            if (resultados.length === 0) {
                $resultsGroup.append(
                    $('<div class="list-group-item search-not-found" />').html(
                        '<div class="search-title">No se encontraron resultados</div>'
                    )
                );
            } else {
                resultados.forEach(function(resultado) {
                    const $itemA = $('<a />', {
                        href: resultado.ruta,
                        class: 'list-group-item dropdown-item'
                    });
                    const $title = $('<div class="search-title" />').text(resultado.texto);
                    const $cat = $('<div class="search-path" />').text(resultado.categoria.toUpperCase());

                    $itemA.append($title).append($cat);
                    $resultsGroup.append($itemA);
                });
            }

            $results.show();
            $widgetContainer.addClass('sidebar-search-open');
            $('[data-widget="sidebar-search"] .btn-sidebar i, .sidebar-search .btn i')
                .removeClass('fa-search')
                .addClass('fa-times');
        }

        $(document).ready(function() {
            indexarCatalogoSidebar();
        });

        $(document).on('keyup input search', '[data-widget="sidebar-search"] input, .form-control-sidebar, .sidebar-search input', function() {
            ejecutarBusquedaSidebar($(this).val());
        });

        // Asegurar que al hacer clic en el botón de cerrar o limpiar se oculte el dropdown y se restaure el menú
        $(document).on('click', '[data-widget="sidebar-search"] .btn-sidebar, .sidebar-search .btn', function() {
            setTimeout(function() {
                const $input = $('[data-widget="sidebar-search"] input, .form-control-sidebar, .sidebar-search input');
                if (!$input.val() || $input.val().trim() === '') {
                    $('body').removeClass('sidebar-is-searching');
                    $('.sidebar-search-results').hide();
                    $('.sidebar-search-results .list-group').empty();
                    $('[data-widget="sidebar-search"]').parent().removeClass('sidebar-search-open');
                    $('.nav-sidebar > li, .nav-sidebar .nav-item, .nav-sidebar .nav-header').show();
                } else {
                    $input.val('');
                    ejecutarBusquedaSidebar('');
                }
            }, 50);
        });
    </script>

</body>

</html>
