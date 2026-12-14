@extends('adminlte::page')

@section('title', 'Horario Laboral')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/horario-pilot.css') }}?v={{ @filemtime(public_path('css/horario-pilot.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div>
                    <h1 class="title-main">Horario Laboral</h1>
                    <p class="title-subtitle">
                        Gestión de bloques y responsabilidades para personal administrativo y obrero
                        @if($anio)
                            &bull; Año {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px;">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        {{-- Filtros --}}
        <div class="card-modern shadow-sm mb-4">
            <div class="p-3 p-md-4">
                <form method="GET" action="{{ route('admin.horario-laboral.index') }}" class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold small text-muted" for="buscar">Buscar personal</label>
                        <input type="text" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Nombre, apellido o cédula...">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold small text-muted" for="tipo">Tipo de personal</label>
                        <select id="tipo" name="tipo" class="form-select select-modern w-100">
                            <option value="">Todos los tipos</option>
                            <option value="administrativo" {{ $tipo === 'administrativo' ? 'selected' : '' }}>Administrativo</option>
                            <option value="obrero" {{ $tipo === 'obrero' ? 'selected' : '' }}>Obrero</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="solo_asignados" name="solo_asignados" value="1" {{ $soloAsignados ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold text-secondary" for="solo_asignados">
                                Solo con bloques asignados
                            </label>
                        </div>
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100" style="background-color: #4A6FC1; border-color: #4A6FC1; border-radius: 8px; font-weight: 600;">
                            <i class="fas fa-search me-1"></i> Filtrar
                        </button>
                        @if($buscar !== '' || $tipo !== '' || $soloAsignados)
                            <a href="{{ route('admin.horario-laboral.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px;" title="Limpiar filtros">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabla de Personal --}}
        <div class="card-modern shadow-sm">
            <div class="card-header-modern d-flex align-items-center justify-content-between" style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 1.15rem 1.5rem;">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-wrapper" style="background: white; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px; color: #4A6FC1;">
                        <i class="fas fa-list"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">Listado de Personal</h3>
                        <p class="text-muted mb-0" style="font-size: 0.85rem;">{{ $personales->total() }} registros encontrados</p>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0;">
                        <tr>
                            <th class="text-center py-3 text-muted fw-semibold" style="width: 60px;">#</th>
                            <th class="py-3 text-muted fw-semibold">Personal</th>
                            <th class="py-3 text-center text-muted fw-semibold">Tipo</th>
                            <th class="py-3 text-center text-muted fw-semibold">Bloques Asignados</th>
                            <th class="py-3 text-center text-muted fw-semibold" style="width: 190px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($personales as $idx => $item)
                            @php
                                $persona = $item->persona;
                                $nombre = trim(($persona?->primer_nombre ?? '') . ' ' . ($persona?->primer_apellido ?? ''));
                                $tipoDoc = $persona?->tipoDocumento?->nombre ?? 'V';
                                $cedula = $persona?->numero_documento ? "{$tipoDoc}-{$persona->numero_documento}" : 'Sin cédula';
                                $esAdmin = $item->tipo === 'administrativo';
                            @endphp
                            <tr>
                                <td class="text-center text-muted fw-semibold">
                                    {{ $personales->firstItem() + $idx }}
                                </td>
                                <td>
                                    <div class="fw-bold" style="color: #1E293B;">{{ $nombre !== '' ? $nombre : 'Sin nombre' }}</div>
                                    <div class="small text-muted">{{ $cedula }}</div>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-3 py-2" style="background-color: {{ $esAdmin ? '#EFF6FF' : '#F1F5F9' }}; color: {{ $esAdmin ? '#1E3A8A' : '#334155' }}; border: 1px solid {{ $esAdmin ? '#BFDBFE' : '#CBD5E1' }}; font-weight: 600;">
                                        {{ ucfirst($item->tipo) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-3 py-2 {{ $item->bloques_count > 0 ? 'bg-success bg-opacity-10 text-success border border-success' : 'bg-secondary bg-opacity-10 text-secondary border border-secondary' }}">
                                        {{ $item->bloques_count }} {{ $item->bloques_count === 1 ? 'bloque' : 'bloques' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.horario-laboral.show', $item->id) }}" class="btn btn-sm btn-outline-primary" style="border-radius: 8px; font-weight: 600;">
                                        <i class="fas fa-calendar-alt me-1"></i> Ver / Asignar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-user-clock fa-2x mb-2 opacity-50"></i>
                                    <p class="mb-0">No se encontró personal activo con los filtros seleccionados.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($personales->hasPages())
                <div class="p-3 border-top bg-white">
                    {{ $personales->links() }}
                </div>
            @endif
        </div>
    </div>
@stop
