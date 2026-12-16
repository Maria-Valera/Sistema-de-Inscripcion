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
        .rep-avatar {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.88rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .card-modern {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            box-shadow: 0 6px 14px -4px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .rep-table thead th {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #475569;
            font-weight: 700;
            border-top: none;
            border-bottom: 1px solid #E2E8F0;
            padding: 0.85rem 1rem;
            white-space: nowrap;
        }
        .rep-table tbody td {
            padding: 0.85rem 1rem;
            vertical-align: middle;
            border-color: #F1F5F9;
        }
        .rep-table tbody tr {
            transition: background-color 0.15s ease;
        }
        .rep-table tbody tr:hover {
            background-color: #F8FAFC;
        }
        /* Rejilla de horario estilo "Ver Horario" */
        .rep-horario-wrapper {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            box-shadow: 0 4px 16px -4px rgba(15, 23, 42, 0.05);
            overflow-x: auto;
            overflow-y: visible;
            width: 100%;
        }
        .rep-horario-matrix {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border: none;
            min-width: 720px;
        }
        .rep-horario-matrix thead th {
            background: #F8FAFC;
            color: #475569;
            font-weight: 600;
            font-size: 0.82rem;
            text-align: center;
            padding: 0.75rem 0.5rem;
            border: none;
            border-bottom: 1px solid #E2E8F0;
        }
        .rep-horario-matrix thead th.time-header {
            border-right: 1px solid #E2E8F0;
            text-align: right;
            padding: 0.75rem 0.85rem 0.75rem 0.25rem;
            width: 120px;
        }
        .rep-horario-matrix tbody td.time-cell {
            background: #F8FAFC;
            color: #475569;
            font-size: 0.74rem;
            text-align: right;
            vertical-align: top;
            padding: 0.6rem 0.85rem 0.6rem 0.25rem;
            border: none;
            border-right: 1px solid #E2E8F0;
            border-bottom: 1px solid #F1F5F9;
            line-height: 1.35;
        }
        .rep-horario-matrix tbody td.time-cell strong {
            color: #1E293B;
            font-weight: 600;
            display: block;
            margin-bottom: 2px;
        }
        .rep-horario-matrix tbody td.time-cell small {
            color: #64748B;
            font-size: 0.71rem;
            white-space: nowrap;
        }
        .rep-horario-matrix tbody td.drop-zone {
            background: #FFFFFF;
            border: none;
            border-bottom: 1px solid #F1F5F9;
            border-right: 1px solid #F8FAFC;
            padding: 6px;
            min-height: 68px;
            vertical-align: top;
        }
        .rep-horario-matrix tbody td.celda-doble-span {
            height: 1px;
        }
        .rep-horario-matrix tbody tr:last-child td {
            border-bottom: none;
        }
        .rep-event-card {
            border-radius: 8px;
            padding: 7px 9px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            word-wrap: break-word;
        }
        .rep-event-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.09);
        }
        .rep-event-card.is-doble {
            height: 100%;
            min-height: 110px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .rep-event-materia {
            font-weight: 700;
            font-size: 0.76rem;
            line-height: 1.25;
            margin-bottom: 3px;
        }
        .rep-event-meta {
            font-size: 0.7rem;
            line-height: 1.25;
            opacity: 0.88;
        }
        .rep-event-card.card-pastel-blue { background-color: #EEF2FF; color: #312E81; border: 1px solid #C7D2FE; }
        .rep-event-card.card-pastel-purple { background-color: #F5F3FF; color: #4C1D95; border: 1px solid #DDD6FE; }
        .rep-event-card.card-pastel-green { background-color: #ECFDF5; color: #064E3B; border: 1px solid #A7F3D0; }
        .rep-event-card.card-pastel-orange { background-color: #FFF7ED; color: #7C2D12; border: 1px solid #FED7AA; }
        .rep-event-card.card-pastel-pink { background-color: #FDF2F8; color: #831843; border: 1px solid #FBCFE8; }
        .rep-event-card.card-pastel-teal { background-color: #F0FDFA; color: #134E4A; border: 1px solid #99F6E4; }
        .rep-event-card.card-reservado { background-color: #F8FAFC; color: #334155; border: 1px solid #CBD5E1; }
        .rep-horario-receso-row td {
            background-color: #FFFBEB !important;
            color: #B45309;
            font-weight: 700;
            font-size: 0.74rem;
            letter-spacing: 0.04em;
            border-top: 1px solid #FDE68A !important;
            border-bottom: 1px solid #FDE68A !important;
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
                    <p class="title-subtitle">Seleccione un estudiante para consultar su ficha completa y descargar su plantilla o horario</p>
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
            <div class="card-modern">
                <div class="px-4 py-3 bg-white d-flex align-items-center justify-content-between flex-wrap" style="border-bottom: 1px solid #E2E8F0; gap: 0.5rem;">
                    <div class="d-flex align-items-center" style="gap: 0.75rem;">
                        <span class="d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; border-radius: 10px; background: #EFF6FF; color: #4A6FC1;">
                            <i class="fas fa-user-graduate"></i>
                        </span>
                        <div>
                            <h2 class="fw-bold mb-0" style="font-size: 1rem; color: #1E293B;">Mis Representados</h2>
                            <p class="mb-0 text-muted" style="font-size: 0.8rem;">
                                {{ $representados->count() }} {{ $representados->count() === 1 ? 'estudiante' : 'estudiantes' }}
                            </p>
                        </div>
                    </div>
                    <span class="badge" style="background-color: #3B5BA5; color: #FFFFFF; border-radius: 999px; font-weight: 600; padding: 0.35rem 0.75rem;">
                        {{ $representados->count() }} {{ $representados->count() === 1 ? 'estudiante' : 'estudiantes' }}
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 rep-table">
                        <thead class="table-light">
                            <tr>
                                <th>Estudiante</th>
                                <th>Cédula</th>
                                <th class="text-center">Grado / Año</th>
                                <th class="text-center">Sección</th>
                                <th class="text-center">Estado</th>
                                <th>Docente Guía</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($representados as $rep)
                                @php
                                    $esSinGuia = empty($rep['docente_guia']) || $rep['docente_guia'] === 'Sin asignar';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 0.75rem; min-width: 180px;">
                                            <div class="rep-avatar">
                                                {{ $rep['iniciales'] }}
                                            </div>
                                            <span class="fw-bold" style="color: #1E293B; font-size: 0.92rem;" title="{{ $rep['nombre'] }}">
                                                {{ $rep['nombre'] }}
                                            </span>
                                        </div>
                                    </td>
                                    <td style="white-space: nowrap; color: #475569; font-size: 0.86rem;">
                                        <i class="far fa-id-card mr-1 text-muted"></i>{{ $rep['cedula'] }}
                                    </td>
                                    <td class="text-center" style="white-space: nowrap;">
                                        <span class="badge" style="background-color: {{ $rep['activa'] ? '#4A6FC1' : '#FEE2E2' }}; color: {{ $rep['activa'] ? '#FFFFFF' : '#991B1B' }}; border-radius: 999px; padding: 0.3rem 0.65rem; font-weight: 600;">
                                            {{ $rep['nivel'] }}
                                        </span>
                                    </td>
                                    <td class="text-center" style="white-space: nowrap;">
                                        <span class="badge" style="background-color: #F1F5F9; color: {{ $rep['seccion'] === 'Sin sección' ? '#64748B' : '#1E293B' }}; border: 1px solid #E2E8F0; border-radius: 999px; padding: 0.3rem 0.65rem; font-weight: 600;">
                                            {{ $rep['seccion'] }}
                                        </span>
                                    </td>
                                    <td class="text-center" style="white-space: nowrap;">
                                        @if($rep['activa'])
                                            <span class="badge" style="background-color: #DCFCE7; color: #166534; border-radius: 999px; padding: 0.32rem 0.68rem; font-weight: 600;">
                                                Activa
                                            </span>
                                        @else
                                            <span class="badge" style="background-color: #FEE2E2; color: #991B1B; border-radius: 999px; padding: 0.32rem 0.68rem; font-weight: 600;">
                                                Sin inscripción activa
                                            </span>
                                        @endif
                                    </td>
                                    <td style="font-size: 0.86rem; color: {{ $esSinGuia ? '#94A3B8' : '#334155' }};">
                                        {{ $esSinGuia ? 'Sin asignar' : $rep['docente_guia'] }}
                                    </td>
                                    <td class="text-right" style="white-space: nowrap;">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary font-weight-bold"
                                                style="border-radius: 8px;"
                                                data-toggle="modal"
                                                data-target="#modalRepresentado{{ $rep['id'] }}">
                                            <i class="fas fa-eye mr-1"></i> Ver detalle
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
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
                                    <div class="col-12 mb-3">
                                        <div class="detail-subcard">
                                            <h6 class="fw-bold mb-3" style="color: #1E293B;">Representante y Adicionales</h6>
                                            <div class="row">
                                                <div class="col-12 col-md-6">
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
                                                </div>
                                                <div class="col-12 col-md-6">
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
                                        </div>
                                    </div>

                                    {{-- Vista rápida del Horario (Rejilla semanal) --}}
                                    <div class="col-12">
                                        <div class="detail-subcard">
                                            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 0.5rem;">
                                                <h6 class="fw-bold mb-0" style="color: #1E293B;">Horario de Clases</h6>
                                                <span class="badge" style="background-color: #EFF6FF; color: #4A6FC1; border: 1px solid #DBEAFE; border-radius: 999px; font-weight: 600; padding: 0.3rem 0.7rem;">
                                                    {{ count($rep['horario_items']) }} bloques asignados
                                                </span>
                                            </div>
                                            @include('representante.representados._horario_grid', ['rep' => $rep])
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
