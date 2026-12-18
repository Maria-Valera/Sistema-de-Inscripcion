@extends('adminlte::page')

@section('title', 'Solicitudes de Disponibilidad')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div>
                    <h1 class="title-main">Solicitudes de Disponibilidad Docente</h1>
                    <p class="title-subtitle mb-0">
                        Revise, apruebe o rechace las solicitudes de indisponibilidad enviadas por los docentes
                    </p>
                </div>
            </div>
            <span class="badge bg-white text-primary px-3 py-2 fw-semibold" id="badge-conteo-pendientes" style="border-radius: 8px;">
                {{ $conteoPendientes }} pendiente(s)
            </span>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        <div class="alerts-container" id="alert-ajax-contenedor">
            @if (session('success'))
                <div class="alert-modern alert-success alert alert-dismissible fade show" role="alert">
                    <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="alert-content">
                        <h4>Éxito</h4>
                        <p>{{ session('success') }}</p>
                    </div>
                    <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            @endif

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

        <div class="card-modern shadow-sm">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3"
                 style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 1.25rem 1.5rem;">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-wrapper" style="background: white; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px; color: #4A6FC1;">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.1rem; color: #1E293B;">Listado de Docentes</h3>
                        <p class="text-muted mb-0" id="total-solicitudes-texto" style="font-size: 0.85rem;">{{ $docentes->total() }} docente(s) encontrado(s)</p>
                    </div>
                </div>

                <ul class="nav nav-pills gap-1" role="tablist" aria-label="Filtrar por estado" id="filtros-estado-nav">
                    <li class="nav-item">
                        <a href="{{ route('admin.solicitudes-disponibilidad.index', ['estado' => 'pendiente']) }}"
                           data-estado="pendiente"
                           class="nav-link filtro-estado-tab py-1 px-3 {{ $estado === 'pendiente' ? 'active' : 'text-secondary' }}"
                           style="font-size: 0.85rem; border-radius: 8px;">
                            Pendientes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.solicitudes-disponibilidad.index', ['estado' => 'aprobada']) }}"
                           data-estado="aprobada"
                           class="nav-link filtro-estado-tab py-1 px-3 {{ $estado === 'aprobada' ? 'active' : 'text-secondary' }}"
                           style="font-size: 0.85rem; border-radius: 8px;">
                            Aprobadas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.solicitudes-disponibilidad.index', ['estado' => 'rechazada']) }}"
                           data-estado="rechazada"
                           class="nav-link filtro-estado-tab py-1 px-3 {{ $estado === 'rechazada' ? 'active' : 'text-secondary' }}"
                           style="font-size: 0.85rem; border-radius: 8px;">
                            Rechazadas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.solicitudes-disponibilidad.index', ['estado' => 'todos']) }}"
                           data-estado="todos"
                           class="nav-link filtro-estado-tab py-1 px-3 {{ $estado === 'todos' ? 'active' : 'text-secondary' }}"
                           style="font-size: 0.85rem; border-radius: 8px;">
                            Todas
                        </a>
                    </li>
                </ul>
            </div>

            <div id="contenedor-tabla-solicitudes">
                @include('admin.maestros.stephania.solicitudes_disponibilidad._tabla', ['docentes' => $docentes])
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        (function () {
            const contenedorTabla = document.getElementById('contenedor-tabla-solicitudes');
            const totalTexto = document.getElementById('total-solicitudes-texto');
            const badgePendientes = document.getElementById('badge-conteo-pendientes');
            const alertContenedor = document.getElementById('alert-ajax-contenedor');
            let urlActual = window.location.href;

            function mostrarAlerta(tipo, mensaje) {
                const icono = tipo === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
                const titulo = tipo === 'success' ? 'Éxito' : 'Error';
                const clase = tipo === 'success' ? 'alert-success' : 'alert-error';

                alertContenedor.innerHTML = `
                    <div class="alert-modern ${clase} alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon"><i class="fas ${icono}"></i></div>
                        <div class="alert-content">
                            <h4>${titulo}</h4>
                            <p>${mensaje}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            }

            function actualizarPestanaActiva(estado) {
                document.querySelectorAll('.filtro-estado-tab').forEach(function (link) {
                    if (link.dataset.estado === estado) {
                        link.classList.add('active');
                        link.classList.remove('text-secondary');
                    } else {
                        link.classList.remove('active');
                        link.classList.add('text-secondary');
                    }
                });
            }

            async function cargarListado(url) {
                contenedorTabla.style.opacity = '0.55';
                try {
                    const resp = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!resp.ok) throw new Error('Error al cargar solicitudes');

                    const data = await resp.json();
                    contenedorTabla.innerHTML = data.html;
                    totalTexto.textContent = `${data.total} docente(s) encontrado(s)`;
                    badgePendientes.textContent = `${data.conteoPendientes} pendiente(s)`;
                    actualizarPestanaActiva(data.estado);
                    urlActual = url;
                    window.history.replaceState({}, '', url);
                } catch (e) {
                    mostrarAlerta('error', 'No se pudo actualizar la tabla en tiempo real.');
                } finally {
                    contenedorTabla.style.opacity = '1';
                }
            }

            document.getElementById('filtros-estado-nav').addEventListener('click', function (e) {
                const link = e.target.closest('.filtro-estado-tab');
                if (!link) return;
                e.preventDefault();
                cargarListado(link.href);
            });

            contenedorTabla.addEventListener('click', function (e) {
                const pageLink = e.target.closest('.pagination a');
                if (!pageLink) return;
                e.preventDefault();
                cargarListado(pageLink.href);
            });

            contenedorTabla.addEventListener('submit', async function (e) {
                const form = e.target.closest('.form-accion-solicitud');
                if (!form) return;
                e.preventDefault();

                const btn = form.querySelector('button[type="submit"]');
                if (btn) btn.disabled = true;

                try {
                    const resp = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                        },
                    });
                    const data = await resp.json();
                    if (!resp.ok || !data.ok) throw new Error(data.message || 'Error');

                    const modalAbierta = form.closest('.modal');
                    if (modalAbierta && window.bootstrap) {
                        const instance = window.bootstrap.Modal.getInstance(modalAbierta);
                        if (instance) instance.hide();
                    }
                    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.removeProperty('padding-right');
                    document.body.style.removeProperty('overflow');

                    mostrarAlerta('success', data.message);
                    await cargarListado(urlActual);
                } catch (err) {
                    mostrarAlerta('error', 'Ocurrió un error al procesar la solicitud.');
                    if (btn) btn.disabled = false;
                }
            });
        })();
    </script>
@stop
