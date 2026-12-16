@extends('adminlte::page')

@section('title', 'Constancias de Estudios')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-file-alt"></i></div>
                <div>
                    <h1 class="title-main">Constancias de Estudios</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Descarga oficial de constancias de tus representados inscritos
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        <div class="card-modern">
            <div class="card-header-modern">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-user-graduate"></i></div>
                    <div>
                        <h3 class="mb-0">Mis Representados</h3>
                        <p class="mb-0 text-muted">{{ $inscripciones->count() }} estudiante(s) inscrito(s) en el año escolar</p>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern table-ajustada">
                        <thead>
                            <tr>
                                <th>Cédula</th>
                                <th>Apellidos y Nombres</th>
                                <th style="text-align: center">Año y Sección</th>
                                <th style="text-align: center; width: 220px">Constancia (PDF)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($inscripciones as $insc)
                                @php
                                    $p = $insc->alumno?->persona;
                                    $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ', ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? ''));
                                @endphp
                                <tr>
                                    <td class="celda-nowrap">{{ $p?->numero_documento ?? '—' }}</td>
                                    <td><strong>{{ $nom }}</strong></td>
                                    <td style="text-align: center">{{ $insc->grado?->nombre_grado }} {{ $insc->seccion?->nombre }}</td>
                                    <td class="celda-nowrap" style="text-align: center">
                                        <a href="{{ route('admin.reportes_notas.constancia_estudio', $insc) }}"
                                            target="_blank" class="btn btn-sm btn-success">
                                            <i class="fas fa-file-pdf me-1"></i> Descargar Constancia
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-user-graduate"></i></div>
                                            <h4>No tienes estudiantes inscritos activos en este año escolar</h4>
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
