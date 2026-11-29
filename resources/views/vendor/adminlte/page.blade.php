@extends('adminlte::master')

@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')
@inject('preloaderHelper', 'JeroenNoten\LaravelAdminLte\Helpers\PreloaderHelper')

@section('adminlte_css')
    @stack('css') 
    @yield('css')
    <link rel="stylesheet" href="{{ asset('css/sidebar-custom.css') }}?v={{ @filemtime(public_path('css/sidebar-custom.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <style>
/* FORZAR ESPACIADO DEL MENÚ */
.main-sidebar .nav-sidebar > .nav-item {
    margin-bottom: 12px !important;
}
.main-sidebar .nav-sidebar > .nav-item > .nav-link {
    padding: 12px 16px !important;
    border-radius: 8px !important;
}
.main-sidebar .nav-sidebar > .nav-item > .nav-link.active {
    background-color: rgba(96, 165, 250, 0.15) !important;
    color: #FFFFFF !important;
}

/* Submenús */
.main-sidebar .nav-sidebar .nav-treeview > .nav-item {
    margin-bottom: 4px !important;
}
.main-sidebar .nav-sidebar .nav-treeview > .nav-item > .nav-link {
    padding: 10px 16px 10px 45px !important;
    border-radius: 8px !important;
}
.main-sidebar .nav-sidebar .nav-treeview > .nav-item > .nav-link.active {
    background-color: rgba(96, 165, 250, 0.1) !important;
    color: #FFFFFF !important;
}
    </style>
@stop

@section('classes_body', $layoutHelper->makeBodyClasses())

@section('body_data', $layoutHelper->makeBodyData())

@section('body')
    <div class="wrapper">

        {{-- Preloader Animation (fullscreen mode) --}}
        @if($preloaderHelper->isPreloaderEnabled())
            @include('adminlte::partials.common.preloader')
        @endif

        {{-- Top Navbar --}}
        @if($layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.navbar.navbar-layout-topnav')
        @else
            @include('adminlte::partials.navbar.navbar')
        @endif

        {{-- Left Main Sidebar --}}
        @if(!$layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.sidebar.left-sidebar')
        @endif

        {{-- Content Wrapper --}}
        @empty($iFrameEnabled)
            @include('adminlte::partials.cwrapper.cwrapper-default')
        @else
            @include('adminlte::partials.cwrapper.cwrapper-iframe')
        @endempty

        {{-- Footer --}}
        @hasSection('footer')
            @include('adminlte::partials.footer.footer')
        @endif

        {{-- Right Control Sidebar --}}
        @if($layoutHelper->isRightSidebarEnabled())
            @include('adminlte::partials.sidebar.right-sidebar')
        @endif

    </div>
@stop

@section('adminlte_js')
    @stack('js')
    @yield('js')
    <script src="{{ asset('js/global.js') }}"></script>
@stop
