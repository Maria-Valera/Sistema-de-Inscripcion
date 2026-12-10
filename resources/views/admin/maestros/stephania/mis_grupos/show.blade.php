@extends('adminlte::page')

{{ Breadcrumbs::render('admin.mis-grupos.show', $carga) }}

@section('title', $carga->grupoEstable?->nombre_grupo_estable ?? 'Detalle de Grupo Estable')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-futbol"></i>
                </div>
                <div>
                    <h1 class="title-main">
                        {{ $carga->grupoEstable?->nombre_grupo_estable ?? 'Grupo Estable' }}
                    </h1>
                    <p class="title-subtitle mb-0">
                        <strong>Código:</strong> {{ $carga->grupoEstable?->codigo ?? 'N/A' }}
                        &nbsp;|&nbsp;
                        <strong>Periodo:</strong> {{ $anioModelo?->nombre_completo ?? 'Activo' }}
                    </p>
                </div>
            </div>

            <a href="{{ route('admin.mis-grupos.index') }}" class="btn-hero-white text-decoration-none">
                <i class="fas fa-arrow-left"></i>
                <span>Volver</span>
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">

        {{-- Horario del Grupo Estable --}}
        <div class="card-modern mb-4">
            <div class="card-header-modern">
                <div class="header-left">
                    <div class="header-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <h3>Horario del Grupo Estable</h3>
                        <p>Bloques reservados de Recreación y Grupos Estables</p>
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
                @if ($bloquesHorario->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($bloquesHorario as $bloque)
                            @php
                                $diaVal = $bloque->dia instanceof \App\Enums\Dia ? $bloque->dia->value : (int) $bloque->dia;
                                $diaNombre = \App\Enums\Dia::tryFrom($diaVal)?->label() ?? "Día {$diaVal}";
                            @endphp
                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2" style="font-size: 0.85rem; font-weight: 600;">
                                <i class="fas fa-calendar-day me-1"></i>
                                {{ $diaNombre }} — Bloque {{ $bloque->bloque }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted mb-0 small">
                        <i class="fas fa-info-circle me-1"></i>
                        Aún no se han configurado bloques horarios para Grupos de Recreación.
                    </p>
                @endif
            </div>
        </div>

        {{-- Nómina de Estudiantes Inscritos --}}
        <div class="card-modern">
            <div class="card-header-modern">
                <div class="header-left">
                    <div class="header-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div>
                        <h3>Estudiantes Inscritos</h3>
                        <p>{{ $miembros->count() }} estudiante(s) en este grupo</p>
                    </div>
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern overflow-hidden">
                        <thead>
                            <tr style="text-align: center;">
                                <th style="width: 90px; text-align: center;">N° Lista</th>
                                <th style="text-align: center;">Cédula</th>
                                <th style="text-align: left;">Apellidos y Nombres</th>
                                <th style="text-align: center;">Grado / Sección</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($miembros as $miembro)
                                @php
                                    $inscripcion = $miembro->inscripcion;
                                    $persona = $inscripcion?->alumno?->persona;
                                    $apellidos = trim(($persona->primer_apellido ?? '') . ' ' . ($persona->segundo_apellido ?? ''));
                                    $nombres = trim(($persona->primer_nombre ?? '') . ' ' . ($persona->segundo_nombre ?? ''));
                                    $nombreCompleto = trim($apellidos . ', ' . $nombres, ', ');
                                    $cedula = trim(($persona?->tipoDocumento?->abreviatura ?? '') . ' ' . ($persona->numero_documento ?? 'N/A'));
                                @endphp
                                <tr class="row-12">
                                    <td class="text-center fw-bold">{{ $inscripcion?->numero_lista ?? '—' }}</td>
                                    <td class="text-center">{{ $cedula }}</td>
                                    <td class="title-main">{{ $nombreCompleto ?: 'N/A' }}</td>
                                    <td class="text-center">
                                        {{ $inscripcion?->grado?->nombre_grado ?? 'N/A' }}
                                        @if ($inscripcion?->seccion)
                                            — Sección {{ $inscripcion->seccion->nombre }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <div class="empty-icon">
                                                <i class="fas fa-user-friends"></i>
                                            </div>
                                            <h4>Aún no hay estudiantes inscritos</h4>
                                            <p>Cuando los estudiantes se inscriban en este grupo estable aparecerán aquí</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
