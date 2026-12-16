@extends('adminlte::page')

@section('title', 'Detalle de Horario Laboral')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/horario-pilot.css') }}?v={{ @filemtime(public_path('css/horario-pilot.css')) }}">
    <style>
        .celda-laboral-vacia {
            min-height: 58px;
            border: 1px dashed #CBD5E1;
            border-radius: 8px;
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94A3B8;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .celda-laboral-vacia:hover {
            border-color: #4A6FC1;
            background-color: #EFF6FF;
            color: #4A6FC1;
        }
        .celda-laboral-ocupada {
            min-height: 58px;
            border: 1px solid #BFDBFE;
            border-radius: 8px;
            background-color: #EFF6FF;
            padding: 6px 8px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            transition: all 0.15s ease;
        }
        .celda-laboral-ocupada:hover {
            border-color: #4A6FC1;
            box-shadow: 0 3px 8px rgba(74, 111, 193, 0.16);
        }
        .celda-laboral-resp {
            font-size: 0.72rem;
            color: #1E293B;
            font-weight: 600;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }
    </style>
@stop

@php
    $persona = $personal->persona;
    $nombre = trim(($persona?->primer_nombre ?? '') . ' ' . ($persona?->primer_apellido ?? ''));
    $cedula = $persona?->cedula_formateada ?? 'S/D';
    $jornada = $personal->tipo_jornada ?: 'completa';
    $rangoParcial = $jornada === 'parcial' ? $personal->rangoParcial($maxBloques ?? 8) : null;
    $jornadaTexto = match ($jornada) {
        'parcial'  => "Jornada Parcial · B{$rangoParcial['inicio']}–B{$rangoParcial['fin']}",
        'rotativa' => 'Jornada Rotativa',
        default    => 'Jornada Completa',
    };
@endphp

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div>
                    <h1 class="title-main">{{ $nombre !== '' ? $nombre : 'Personal' }}</h1>
                    <p class="title-subtitle">
                        {{ ucfirst($personal->tipo) }}
                        @if(!empty($personal->cargo))
                            ({{ $personal->cargo }})
                        @endif
                        &bull; {{ $cedula }} &bull; {{ $jornadaTexto }}
                        @if($anio)
                            &bull; Año {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                        @endif
                        &bull; {{ ($origen ?? '') === 'personalizado' ? 'Horario generado' : 'Sin horario generado' }}
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('admin.horario-laboral.pdf.individual', $personal->id) }}" target="_blank" class="btn-hero-white">
                    <i class="fas fa-file-pdf"></i>
                    <span>Descargar PDF</span>
                </a>
                @can('horario_laboral.gestionar')
                    @if(!empty($puedeEnviarCorreo))
                        <button type="button"
                            class="btn-hero-white"
                            data-bs-toggle="modal"
                            data-bs-target="#modalConfirmarEnvioCorreo"
                            onclick="if(window.jQuery && !window.bootstrap) jQuery('#modalConfirmarEnvioCorreo').modal('show');">
                            <i class="fas fa-envelope"></i>
                            <span>Enviar por correo</span>
                        </button>
                    @else
                        <button type="button"
                            class="btn-hero-white"
                            disabled
                            style="opacity: 0.6; cursor: not-allowed;"
                            title="Sin correo registrado. Agrégalo en el registro de personal o en su usuario.">
                            <i class="fas fa-envelope"></i>
                            <span>Enviar por correo</span>
                        </button>
                    @endif
                @endcan
                <a href="{{ route('admin.horario-laboral.index') }}" class="btn-hero-white">
                    <i class="fas fa-arrow-left"></i>
                    <span>Volver al Listado</span>
                </a>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert" style="border-radius: 10px;">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert" style="border-radius: 10px;">
                <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert" style="border-radius: 10px;">
                <i class="fas fa-exclamation-circle me-2"></i>{{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if($jornada === 'rotativa')
            <div class="alert alert-info shadow-sm mb-3 py-2 px-3 d-flex align-items-center gap-2" role="alert" style="border-radius: 10px;">
                <i class="fas fa-sync-alt"></i>
                <span><strong>Rotativa:</strong> asignar manualmente bloque a bloque.</span>
            </div>
        @endif

        @if(($origen ?? '') === 'default')
            <div class="alert alert-secondary shadow-sm mb-3 py-2 px-3 d-flex align-items-center gap-2" role="alert" style="border-radius: 10px;">
                <i class="fas fa-info-circle"></i>
                <span>Sin generar &mdash; se muestra la plantilla como referencia.</span>
            </div>
        @endif

        <div class="card-modern shadow-sm">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-2" style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 1.15rem 1.5rem;">
                <div>
                    <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">Cuadrícula Semanal de Horario Laboral</h3>
                    <p class="text-muted mb-0" style="font-size: 0.85rem;">
                        Haz clic en un bloque vacío (+) para asignar o en un bloque ocupado para ver detalles y liberar.
                        @if(($origen ?? '') === 'personalizado')
                            @can('horario_laboral.gestionar')
                                <button type="button"
                                    class="btn btn-link btn-sm p-0 ms-2 align-baseline text-decoration-underline text-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalRestablecerHorario"
                                    onclick="if(window.jQuery && !window.bootstrap) jQuery('#modalRestablecerHorario').modal('show');">
                                    Restablecer al horario tipo
                                </button>
                            @endcan
                        @endif
                    </p>
                </div>
                <span class="badge rounded-pill px-3 py-2" style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #BFDBFE; font-weight: 600;">
                    {{ $totalAsignados }} {{ $totalAsignados === 1 ? 'bloque asignado' : 'bloques asignados' }}
                </span>
            </div>

            <div class="p-3 p-md-4">
                @if($bloques->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-clock fa-2x mb-2 opacity-50"></i>
                        <p class="mb-0">No hay bloques horarios configurados en el sistema.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" style="border-color: #E2E8F0;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center py-3" style="width: 130px; color: #475569;">Bloque / Hora</th>
                                    @foreach($dias as $diaEnum)
                                        <th class="text-center py-3" style="color: #1E293B;">{{ $diaEnum->label() }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bloques as $numBloque => $infoBloque)
                                    <tr>
                                        <td class="text-center bg-light">
                                            <div class="fw-bold" style="color: #1E293B;">Bloque {{ $numBloque }}</div>
                                            <div class="small text-muted">{{ $infoBloque['inicio'] }} - {{ $infoBloque['fin'] }}</div>
                                        </td>
                                        @foreach($dias as $diaEnum)
                                            @php
                                                $clave = $diaEnum->value . '_' . $numBloque;
                                                $asig = $asignacionesMap[$clave] ?? null;
                                            @endphp
                                            <td class="p-2" style="min-width: 150px;">
                                                @if($asig)
                                                    @php $esReferencia = ($origen ?? '') === 'default'; @endphp
                                                    <div class="celda-laboral-ocupada"
                                                         @if($esReferencia) style="background-color: #F1F5F9; border-color: #CBD5E1; color: #64748B;" @endif
                                                         onclick="abrirModalDetalle(this)"
                                                         data-id="{{ $asig->id }}"
                                                         data-dia="{{ $diaEnum->label() }}"
                                                         data-bloque="Bloque {{ $numBloque }} ({{ $infoBloque['inicio'] }} - {{ $infoBloque['fin'] }})"
                                                         data-turno="{{ $asig->turno ? ucfirst($asig->turno) : 'Sin turno definido' }}"
                                                         data-liberar-url="{{ route('admin.horario-laboral.liberar', $asig->id) }}">
                                                        <span class="badge rounded-pill" style="background-color: {{ $esReferencia ? '#94A3B8' : '#4A6FC1' }}; color: #FFFFFF; font-size: 0.68rem;">
                                                            {{ $asig->turno ? ucfirst($asig->turno) : 'Asignado' }}
                                                        </span>
                                                        <span class="celda-laboral-resp" @if($esReferencia) style="color: #64748B;" @endif>
                                                            {{ $esReferencia ? 'Referencia' : 'Jornada laboral' }}
                                                        </span>
                                                    </div>
                                                @else
                                                    @can('horario_laboral.gestionar')
                                                        <div class="celda-laboral-vacia"
                                                             onclick="abrirModalAsignar({{ $diaEnum->value }}, '{{ $diaEnum->label() }}', {{ $numBloque }}, '{{ $infoBloque['inicio'] }} - {{ $infoBloque['fin'] }}')">
                                                            <i class="fas fa-plus"></i>
                                                        </div>
                                                    @else
                                                        <div class="text-center text-muted small">—</div>
                                                    @endcan
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Asignar Bloque --}}
    @can('horario_laboral.gestionar')
        <div class="modal fade" id="modalAsignarBloque" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold" style="color: #1E293B;">
                            <i class="fas fa-plus-circle text-primary me-2"></i>Asignar Bloque Laboral
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.horario-laboral.asignar', $personal->id) }}">
                        @csrf
                        <input type="hidden" name="dia" id="asignar_dia">
                        <input type="hidden" name="bloque" id="asignar_bloque">
                        <div class="modal-body p-4">
                            <div class="alert alert-light border mb-3 py-2 px-3 small">
                                <strong>Horario seleccionado:</strong> <span id="asignar_resumen" class="text-primary fw-semibold"></span>
                            </div>
                            <div class="mb-0">
                                <label for="asignar_turno" class="form-label fw-semibold small text-secondary">Turno (opcional)</label>
                                <select name="turno" id="asignar_turno" class="form-select">
                                    <option value="">Sin turno específico</option>
                                    <option value="mañana">Mañana</option>
                                    <option value="tarde">Tarde</option>
                                    <option value="noche">Noche</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" style="background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-save me-1"></i> Guardar Asignación
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal Detalle / Liberar Bloque --}}
        <div class="modal fade" id="modalDetalleBloque" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold" style="color: #1E293B;">
                            <i class="fas fa-info-circle text-primary me-2"></i>Detalle del Bloque Laboral
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-2"><strong class="text-secondary small">Día:</strong> <span id="det_dia" class="fw-semibold"></span></div>
                        <div class="mb-2"><strong class="text-secondary small">Bloque:</strong> <span id="det_bloque" class="fw-semibold"></span></div>
                        <div class="mb-0"><strong class="text-secondary small">Turno:</strong> <span id="det_turno" class="badge bg-primary"></span></div>
                    </div>
                    <div class="modal-footer bg-light border-top d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <form id="formLiberarBloque" method="POST" action="">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="personal_id" value="{{ $personal->id }}">
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-trash-alt me-1"></i> Liberar Bloque
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        {{-- Modal Confirmar Restablecer al Horario Tipo --}}
        <div class="modal fade" id="modalRestablecerHorario" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold" style="color: #1E293B;">
                            <i class="fas fa-undo-alt text-primary me-2"></i>Restablecer al horario tipo
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.horario-laboral.restablecer', $personal->id) }}">
                        @csrf
                        <div class="modal-body p-4">
                            <p class="mb-2 text-dark">
                                ¿Restablecer el horario de <strong>{{ $nombre !== '' ? $nombre : 'esta persona' }}</strong> al horario tipo?
                            </p>
                            <div class="alert alert-light border text-muted small mb-0">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                Se reemplazarán los ajustes propios por la plantilla del tipo <strong>{{ ucfirst($personal->tipo) }}</strong>.
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" style="background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-check me-1"></i> Sí, restablecer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @if(!empty($puedeEnviarCorreo))
            {{-- Modal Confirmar Envío por Correo --}}
            <div class="modal fade" id="modalConfirmarEnvioCorreo" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                        <div class="modal-header bg-light border-bottom">
                            <h5 class="modal-title fw-bold" style="color: #1E293B;">
                                <i class="fas fa-envelope text-primary me-2"></i>Enviar horario por correo
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <form method="POST" action="{{ route('admin.horario-laboral.enviar-correo', $personal->id) }}">
                            @csrf
                            <div class="modal-body p-4">
                                <p class="mb-2 text-dark">
                                    ¿Enviar el horario a <strong>{{ $correoDestino }}</strong>?
                                </p>
                                <div class="alert alert-light border text-muted small mb-0">
                                    <i class="fas fa-file-pdf text-danger me-1"></i>
                                    Se adjuntará el horario laboral en formato PDF.
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-top">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-primary" style="background-color: #4A6FC1; border-color: #4A6FC1;">
                                    <i class="fas fa-paper-plane me-1"></i> Enviar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endcan
@stop

@section('js')
    <script>
        function abrirModalAsignar(dia, diaLabel, bloque, rangoHora) {
            document.getElementById('asignar_dia').value = dia;
            document.getElementById('asignar_bloque').value = bloque;
            document.getElementById('asignar_resumen').textContent = `${diaLabel} - Bloque ${bloque} (${rangoHora})`;
            document.getElementById('asignar_turno').value = '';

            const modalEl = document.getElementById('modalAsignarBloque');
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } else if (window.jQuery) {
                jQuery(modalEl).modal('show');
            }
        }

        function abrirModalDetalle(el) {
            const modalEl = document.getElementById('modalDetalleBloque');
            if (!modalEl) return;

            document.getElementById('det_dia').textContent = el.dataset.dia;
            document.getElementById('det_bloque').textContent = el.dataset.bloque;
            document.getElementById('det_turno').textContent = el.dataset.turno;
            document.getElementById('formLiberarBloque').action = el.dataset.liberarUrl;

            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } else if (window.jQuery) {
                jQuery(modalEl).modal('show');
            }
        }
    </script>
@stop
