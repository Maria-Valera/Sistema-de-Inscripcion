@extends('adminlte::page')

@section('title', 'Mis Representados')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/horario-pilot.css') }}?v={{ @filemtime(public_path('css/horario-pilot.css')) }}">
    <style>
        body, .content-wrapper, .wrapper {
            background-color: #F1F5F9 !important;
        }
        .rep-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            box-shadow: 0 6px 14px -4px rgba(15, 23, 42, 0.08);
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
            cursor: pointer;
        }
        .rep-card:hover {
            transform: translateY(-3px);
            border-color: #4A6FC1;
            box-shadow: 0 14px 24px -6px rgba(74, 111, 193, 0.18);
        }
        .rep-avatar {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .rep-modal-avatar {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 1.25rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .detail-subcard {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 1rem 1.15rem;
            height: 100%;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.35rem 0;
            font-size: 0.84rem;
            border-bottom: 1px solid #F1F5F9;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            color: #64748B;
            font-weight: 500;
            flex-shrink: 0;
        }
        .detail-value {
            color: #1E293B;
            font-weight: 600;
            text-align: right;
            word-break: break-word;
        }
        .pdf-download-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            padding: 0.6rem 0.8rem;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            background-color: #F8FAFC;
            color: #1E293B;
            text-decoration: none;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .pdf-download-card:hover {
            border-color: #4A6FC1;
            background-color: #EFF6FF;
            color: #1E293B;
            text-decoration: none;
        }
        .pdf-badge-icon {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background-color: #FEE2E2;
            color: #DC2626;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <h1 class="title-main">Mis Representados</h1>
                    <p class="title-subtitle">Seleccione la tarjeta de un estudiante para consultar su ficha completa y descargar su plantilla o horario</p>
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <a href="{{ route('portal-representante.index') }}" class="btn-hero-white">
                    <i class="fas fa-arrow-left"></i>
                    <span>Volver al Portal</span>
                </a>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container pb-4">
        @if($representados->isEmpty())
            <div class="card border-0 shadow-sm p-5 text-center" style="border-radius: 14px;">
                <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px; border-radius: 50%; background: #EFF6FF; color: #4A6FC1;">
                    <i class="fas fa-user-graduate fa-lg"></i>
                </div>
                <h3 class="fw-bold mb-1" style="font-size: 1.1rem; color: #1E293B;">No tiene estudiantes asociados</h3>
                <p class="text-muted mb-0">Cuando sus representados estén registrados en el sistema aparecerán en esta sección.</p>
            </div>
        @else
            <div class="row">
                @foreach($representados as $rep)
                    <div class="col-12 col-md-6 col-lg-4 mb-4">
                        <div class="rep-card h-100 p-4 d-flex flex-column"
                             data-toggle="modal"
                             data-target="#modalRepresentado{{ $rep['id'] }}">
                            <div class="d-flex align-items-center justify-content-between mb-3" style="gap: 0.75rem;">
                                <div class="d-flex align-items-center" style="gap: 0.8rem; min-width: 0;">
                                    <div class="rep-avatar">
                                        {{ $rep['iniciales'] }}
                                    </div>
                                    <div style="min-width: 0;">
                                        <div class="fw-bold text-truncate" style="font-size: 1rem; color: #1E293B;" title="{{ $rep['nombre'] }}">
                                            {{ $rep['nombre'] }}
                                        </div>
                                        <div class="small" style="color: #64748B;">
                                            <i class="far fa-id-card mr-1"></i>{{ $rep['cedula'] }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap mb-3" style="gap: 0.4rem;">
                                <span class="badge" style="background-color: {{ $rep['activa'] ? '#4A6FC1' : '#FEE2E2' }}; color: {{ $rep['activa'] ? '#FFFFFF' : '#991B1B' }}; border-radius: 999px; padding: 0.32rem 0.65rem; font-weight: 600;">
                                    {{ $rep['nivel'] }}
                                </span>
                                <span class="badge" style="background-color: #F1F5F9; color: #1E293B; border: 1px solid #E2E8F0; border-radius: 999px; padding: 0.32rem 0.65rem; font-weight: 600;">
                                    {{ $rep['seccion'] }}
                                </span>
                            </div>

                            <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between" style="border-color: #F1F5F9 !important;">
                                <span class="small" style="color: #64748B;">
                                    <i class="fas fa-chalkboard-teacher mr-1"></i>Guía: {{ $rep['docente_guia'] }}
                                </span>
                                <span class="small fw-semibold" style="color: #4A6FC1;">
                                    Ver detalle <i class="fas fa-chevron-right ml-1"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Modales de Detalle por Representado --}}
            @foreach($representados as $rep)
                <div class="modal fade" id="modalRepresentado{{ $rep['id'] }}" tabindex="-1" role="dialog" aria-labelledby="modalLabel{{ $rep['id'] }}" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
                        <div class="modal-content border-0" style="border-radius: 16px; overflow: hidden; box-shadow: 0 20px 35px -10px rgba(15, 23, 42, 0.25);">
                            <div class="modal-header bg-white px-4 py-3" style="border-bottom: 1px solid #E2E8F0;">
                                <span class="fw-semibold small" style="color: #64748B;">Detalle del Representado</span>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>

                            <div class="modal-body p-4" style="background-color: #F8FAFC;">
                                {{-- Cabecera del estudiante dentro de la modal --}}
                                <div class="bg-white p-3 mb-3 d-flex align-items-center justify-content-between flex-wrap" style="border: 1px solid #E2E8F0; border-radius: 12px; gap: 1rem;">
                                    <div class="d-flex align-items-center" style="gap: 0.9rem;">
                                        <div class="rep-modal-avatar">
                                            {{ $rep['iniciales'] }}
                                        </div>
                                        <div>
                                            <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                                                <h4 class="fw-bold mb-0" id="modalLabel{{ $rep['id'] }}" style="font-size: 1.2rem; color: #1E293B;">
                                                    {{ $rep['nombre'] }}
                                                </h4>
                                                <span class="badge" style="background-color: {{ $rep['activa'] ? '#EFF6FF' : '#FEE2E2' }}; color: {{ $rep['activa'] ? '#4A6FC1' : '#991B1B' }}; border-radius: 999px; padding: 0.3rem 0.65rem; font-weight: 600; font-size: 0.74rem;">
                                                    ● {{ $rep['activa'] ? 'Inscripción Activa' : 'Sin inscripción activa' }}
                                                </span>
                                            </div>
                                            <div class="small mt-1" style="color: #64748B;">
                                                {{ $rep['nivel'] }} &bull; {{ $rep['seccion'] }} &bull; Año Escolar {{ $rep['anio_escolar'] }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Cuadrícula 2x2 de tarjetas estilo referencia --}}
                                <div class="row">
                                    {{-- Datos Personales --}}
                                    <div class="col-12 col-md-6 mb-3">
                                        <div class="detail-subcard">
                                            <h6 class="fw-bold mb-3" style="color: #1E293B;">Datos Personales</h6>
                                            <div class="detail-row">
                                                <span class="detail-label">Cédula</span>
                                                <span class="detail-value">{{ $rep['cedula'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Correo electrónico</span>
                                                <span class="detail-value">{{ $rep['email'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Teléfono</span>
                                                <span class="detail-value">{{ $rep['telefono'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Género</span>
                                                <span class="detail-value">{{ $rep['genero'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Fecha de nacimiento</span>
                                                <span class="detail-value">{{ $rep['fecha_nacimiento'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Dirección</span>
                                                <span class="detail-value">{{ $rep['direccion'] }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Información Académica + Descargas PDF --}}
                                    <div class="col-12 col-md-6 mb-3">
                                        <div class="detail-subcard d-flex flex-column justify-content-between">
                                            <div>
                                                <h6 class="fw-bold mb-3" style="color: #1E293B;">Información Académica</h6>
                                                <div class="detail-row">
                                                    <span class="detail-label">Nivel / Año</span>
                                                    <span class="detail-value">{{ $rep['nivel'] }}</span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">Sección</span>
                                                    <span class="detail-value">{{ $rep['seccion'] }}</span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">N° de Lista</span>
                                                    <span class="detail-value">{{ $rep['numero_lista'] }}</span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">Docente Guía</span>
                                                    <span class="detail-value">{{ $rep['docente_guia'] }}</span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">Grupo Estable</span>
                                                    <span class="detail-value">{{ $rep['grupo_estable'] }}</span>
                                                </div>
                                            </div>

                                            {{-- Tarjetas de descarga PDF (Plantilla de Datos y Horario) --}}
                                            <div class="row mt-3 pt-2">
                                                <div class="col-12 col-sm-6 mb-2 mb-sm-0">
                                                    <a href="{{ route('portal-representante.representados.ficha-pdf', $rep['id']) }}" class="pdf-download-card">
                                                        <div class="d-flex align-items-center" style="gap: 0.55rem; min-width: 0;">
                                                            <span class="pdf-badge-icon"><i class="fas fa-file-pdf"></i></span>
                                                            <span class="fw-semibold small text-truncate">Plantilla Datos</span>
                                                        </div>
                                                        <i class="fas fa-download text-muted"></i>
                                                    </a>
                                                </div>
                                                <div class="col-12 col-sm-6">
                                                    <a href="{{ route('portal-representante.representados.horario-pdf', $rep['id']) }}" class="pdf-download-card">
                                                        <div class="d-flex align-items-center" style="gap: 0.55rem; min-width: 0;">
                                                            <span class="pdf-badge-icon"><i class="fas fa-file-pdf"></i></span>
                                                            <span class="fw-semibold small text-truncate">Horario PDF</span>
                                                        </div>
                                                        <i class="fas fa-download text-muted"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Representante y Datos Adicionales --}}
                                    <div class="col-12 col-md-5 mb-3 mb-md-0">
                                        <div class="detail-subcard">
                                            <h6 class="fw-bold mb-3" style="color: #1E293B;">Representante y Adicionales</h6>
                                            <div class="detail-row">
                                                <span class="detail-label">Representante</span>
                                                <span class="detail-value">{{ $rep['representante_nombre'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Teléfono</span>
                                                <span class="detail-value">{{ $rep['representante_telefono'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Correo</span>
                                                <span class="detail-value">{{ $rep['representante_email'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Lateralidad</span>
                                                <span class="detail-value">{{ $rep['lateralidad'] }}</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Etnia indígena</span>
                                                <span class="detail-value">{{ $rep['etnia'] }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Vista rápida del Horario --}}
                                    <div class="col-12 col-md-7">
                                        <div class="detail-subcard">
                                            <div class="d-flex align-items-center justify-content-between mb-3">
                                                <h6 class="fw-bold mb-0" style="color: #1E293B;">Horario de Clases</h6>
                                                <span class="small" style="color: #64748B;">{{ count($rep['horario_items']) }} bloques asignados</span>
                                            </div>
                                            @if(empty($rep['horario_items']))
                                                <div class="text-center py-4" style="background: #F8FAFC; border-radius: 8px; border: 1px dashed #CBD5E1;">
                                                    <p class="small mb-0" style="color: #64748B;">Aún no hay bloques de horario publicados para la sección de este estudiante.</p>
                                                </div>
                                            @else
                                                <div class="table-responsive" style="max-height: 210px;">
                                                    <table class="table table-sm table-hover mb-0" style="font-size: 0.8rem;">
                                                        <thead style="background: #F8FAFC; color: #64748B;">
                                                            <tr>
                                                                <th>Día</th>
                                                                <th>Hora</th>
                                                                <th>Área / Grupo</th>
                                                                <th>Docente</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($rep['horario_items'] as $h)
                                                                <tr>
                                                                    <td class="fw-semibold" style="color: #1E293B;">{{ $h['dia'] }}</td>
                                                                    <td style="color: #64748B;">{{ $h['hora'] }}</td>
                                                                    <td class="fw-semibold" style="color: #4A6FC1;">{{ $h['materia'] }}</td>
                                                                    <td style="color: #1E293B;">{{ $h['docente'] }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
@stop
