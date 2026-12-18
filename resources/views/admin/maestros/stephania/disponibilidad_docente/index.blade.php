@extends('adminlte::page')

@section('title', 'Mi Disponibilidad')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <style>
        .celda-vacia {
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            height: 48px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #CBD5E1;
            font-size: 0.75rem;
        }
        .celda-estado {
            position: relative;
            border-radius: 8px;
            padding: 8px 18px 8px 8px;
            min-height: 48px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            line-height: 1.2;
        }
        .celda-cancelar-btn {
            position: absolute;
            top: 4px;
            right: 5px;
            background: transparent;
            border: none;
            color: #92400E;
            padding: 0 3px;
            font-size: 0.72rem;
            line-height: 1;
            cursor: pointer;
            opacity: 0.75;
            transition: opacity 0.15s ease, transform 0.15s ease;
        }
        .celda-cancelar-btn:hover {
            opacity: 1;
            transform: scale(1.15);
            color: #DC2626;
        }
        .celda-motivo {
            font-size: 0.7rem;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            opacity: 0.85;
            margin-top: 2px;
        }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-calendar-times"></i>
                </div>
                <div>
                    <h1 class="title-main">Mi Disponibilidad</h1>
                    <p class="title-subtitle mb-0">
                        Consulta tu cuadrícula semanal y el estado de tus solicitudes enviadas a Subdirección.
                    </p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @if (session('success') || session('error'))
            <div class="alerts-container">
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
        @endif

        @php
            $ventanaAbierta = ($ventana['estado'] ?? 'sin_configurar') === 'abierta';
            $bannerClase = match ($ventana['estado'] ?? 'sin_configurar') {
                'abierta' => 'alert-success',
                'proxima' => 'alert-warning',
                default => 'alert-secondary',
            };
            $bannerIcono = match ($ventana['estado'] ?? 'sin_configurar') {
                'abierta' => 'fa-door-open',
                'proxima' => 'fa-hourglass-half',
                default => 'fa-lock',
            };
        @endphp

        <div class="alert {{ $bannerClase }} d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4 shadow-sm" role="alert" style="border-radius: 12px;">
            <div class="d-flex align-items-center gap-2">
                <i class="fas {{ $bannerIcono }} fa-lg"></i>
                <div>
                    <strong>Ventana de Disponibilidad:</strong>
                    <span>{{ $ventana['mensaje'] ?? 'No configurada.' }}</span>
                </div>
            </div>
        </div>

        {{-- Cuadrícula Semanal --}}
        <div class="card-modern shadow-sm">
            <div class="card-header-modern d-flex justify-content-between align-items-start flex-wrap gap-3"
                 style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 1.25rem 1.5rem;">
                <div class="w-100">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="icon-wrapper" style="background: white; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px; color: #4A6FC1;">
                                <i class="fas fa-th"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">Cuadrícula Semanal</h3>
                                <p class="text-muted mb-0" style="font-size: 0.82rem;">Vista general de tus bloques disponibles y solicitudes registradas.</p>
                            </div>
                        </div>
                        @if ($ventanaAbierta)
                            <a href="{{ route('admin.mi-disponibilidad.create') }}" class="btn btn-primary btn-sm fw-semibold px-3"
                               style="border-radius: 8px; background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-plus me-1"></i> Nueva Solicitud
                            </a>
                        @endif
                    </div>

                    <div class="d-flex align-items-center gap-3 flex-wrap mt-3 pt-2 border-top text-muted" style="font-size: 0.8rem;">
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="d-inline-block rounded-circle border bg-white" style="width: 10px; height: 10px;"></span>
                            Disponible
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="d-inline-block rounded-circle bg-warning" style="width: 10px; height: 10px;"></span>
                            Pendiente de aprobación
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="d-inline-block rounded-circle bg-success" style="width: 10px; height: 10px;"></span>
                            Aprobado (No asignar clases)
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="d-inline-block rounded-circle bg-danger" style="width: 10px; height: 10px;"></span>
                            Rechazado
                        </span>
                    </div>
                </div>
            </div>

            <div class="table-responsive p-3">
                <table class="table align-middle text-center mb-0" style="font-size: 0.84rem; border-collapse: separate; border-spacing: 6px;">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center fw-bold py-2 text-muted" style="width: 115px;">Bloque</th>
                            @foreach ($dias as $d)
                                <th class="text-center fw-bold py-2 text-dark">{{ $d->nombre }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bloques as $b)
                            <tr>
                                <td class="fw-bold bg-light rounded-2 py-2">
                                    B{{ $b->numero }}
                                    @if ($b->inicio)
                                        <div class="text-muted fw-normal" style="font-size: 0.72rem;">{{ $b->inicio }} - {{ $b->fin }}</div>
                                    @endif
                                </td>
                                @foreach ($dias as $d)
                                    @php
                                        $celda = $solicitudesPorCelda->get($d->valor . '_' . $b->numero);
                                    @endphp
                                    <td class="p-0" style="min-width: 105px;">
                                        @if ($celda)
                                            @php
                                                $celdaClass = match ($celda->estado) {
                                                    'aprobada' => 'bg-success bg-opacity-25 text-success-emphasis border border-success border-opacity-25',
                                                    'rechazada' => 'bg-danger bg-opacity-25 text-danger-emphasis border border-danger border-opacity-25',
                                                    default => 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning border-opacity-25',
                                                };
                                                $celdaIcon = match ($celda->estado) {
                                                    'aprobada' => 'fas fa-check-circle',
                                                    'rechazada' => 'fas fa-times-circle',
                                                    default => 'fas fa-clock',
                                                };
                                            @endphp
                                            <div class="celda-estado {{ $celdaClass }}" title="{{ $celda->motivo }}">
                                                @if ($celda->estado === 'pendiente' && $ventanaAbierta)
                                                    <button type="button"
                                                            class="celda-cancelar-btn btn-abrir-cancelar"
                                                            title="Cancelar solicitud"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalCancelarSolicitud"
                                                            data-action="{{ route('admin.mi-disponibilidad.destroy', $celda->id) }}"
                                                            data-bloque="{{ $d->nombre }} - Bloque {{ $b->numero }}"
                                                            data-motivo="{{ $celda->motivo }}">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                @endif
                                                <span class="fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                                    <i class="{{ $celdaIcon }}"></i>
                                                    {{ ucfirst($celda->estado) }}
                                                </span>
                                                @if ($celda->motivo)
                                                    <span class="celda-motivo">{{ $celda->motivo }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <div class="celda-vacia">—</div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal Moderna de Confirmación de Cancelación --}}
    <div class="modal fade" id="modalCancelarSolicitud" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0 !important; border-radius: 14px !important; overflow: hidden !important;">
                <form id="formCancelarSolicitud" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header d-flex align-items-center justify-content-between p-3 px-4" style="background-color: #FFFFFF !important; border-bottom: 1px solid #E2E8F0 !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="d-inline-flex align-items-center justify-content-center"
                                 style="width: 42px; height: 42px; min-width: 42px; border-radius: 10px; background-color: #FEF2F2 !important; color: #DC2626 !important; font-size: 1.15rem;">
                                <i class="fas fa-calendar-times"></i>
                            </div>
                            <div>
                                <h5 class="modal-title m-0 fw-bold" style="color: #1E293B !important; font-size: 1.1rem;">Cancelar Solicitud</h5>
                                <p class="m-0 text-muted" style="font-size: 0.8rem;">Acción sobre bloque pendiente</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" style="font-size: 0.85rem; box-shadow: none;"></button>
                    </div>
                    <div class="modal-body p-4" style="background-color: #FFFFFF !important;">
                        <p class="mb-3 text-dark" style="font-size: 0.96rem;">
                            ¿Deseas cancelar la solicitud pendiente para <strong id="cancelarBloqueNombre">—</strong>?
                        </p>
                        <div class="p-3 rounded-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; font-size: 0.85rem;">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            El bloque volverá a quedar disponible en tu cuadrícula semanal.
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-2 px-4 py-3" style="background-color: #F8FAFC !important; border-top: 1px solid #E2E8F0 !important;">
                        <button type="button" class="btn btn-light border px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px; color: #475569;">Volver</button>
                        <button type="submit" class="btn btn-danger px-4 fw-semibold" style="border-radius: 8px;">
                            <i class="fas fa-times-circle me-1"></i> Sí, Cancelar Solicitud
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        document.querySelectorAll('.btn-abrir-cancelar').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('formCancelarSolicitud').action = this.dataset.action;
                document.getElementById('cancelarBloqueNombre').textContent = this.dataset.bloque || 'este bloque';
            });
        });
    </script>
@stop
