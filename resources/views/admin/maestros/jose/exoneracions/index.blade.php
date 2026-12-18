@extends('adminlte::page')

{{ Breadcrumbs::render('admin.exoneraciones.index') }}

@section('title', 'Exoneraciones con Doble Validación (RF-10)')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-user-shield"></i></div>
                <div>
                    <h1 class="title-main">Exoneraciones (RF-10)</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }} ·
                        @endif
                        Un lapso por estudiante con doble validación cuando abarca el lapso completo
                    </p>
                </div>
            </div>
            @if (\App\Support\AnioEscolarSeleccionado::esActual() && auth()->user()->can('exoneracions.gestionar'))
                <button type="button" class="btn-create" data-bs-toggle="modal" data-bs-target="#modalCrearExoneracion">
                    <i class="fas fa-plus"></i>
                    <span>Nueva Exoneración</span>
                </button>
            @endif
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $puedeGestionar = \App\Support\AnioEscolarSeleccionado::esActual() && auth()->user()->can('exoneracions.gestionar');
        @endphp

        <div class="card-modern mb-3">
            <div class="card-body-modern p-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="busqueda-vivo-tj2" class="form-label fw-bold">Búsqueda en vivo</label>
                        <input type="search" id="busqueda-vivo-tj2" class="form-control" placeholder="Buscar por estudiante, cédula, lapso o motivo...">
                    </div>
                    <div class="col-md-4">
                        <form method="GET" action="{{ route('admin.exoneraciones.index') }}">
                            <label for="filtro-estado-tj2" class="form-label fw-bold">Estado</label>
                            <select id="filtro-estado-tj2" name="estado" class="form-select" onchange="this.form.submit()">
                                <option value="">Todos</option>
                                <option value="solicitada" @selected($estado === 'solicitada')>Solicitada</option>
                                <option value="validada" @selected($estado === 'validada')>Validada</option>
                                <option value="aplicada" @selected($estado === 'aplicada')>Aplicada</option>
                                <option value="rechazada" @selected($estado === 'rechazada')>Rechazada</option>
                            </select>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-modern">
            <div class="card-body-modern p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0" id="tabla-exoneraciones">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Estudiante</th>
                                <th>Lapso</th>
                                <th>Alcance</th>
                                <th>Motivo</th>
                                <th>Trazabilidad (RF-10)</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($exoneraciones as $exo)
                                @php
                                    $p = $exo->inscripcion?->alumno?->persona;
                                    $nombreEst = $p ? trim($p->primer_apellido . ' ' . $p->primer_nombre) : 'N/D';
                                @endphp
                                <tr class="fila-buscable">
                                    <td>{{ $exo->id }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $nombreEst }}</div>
                                        <small class="text-muted">{{ $exo->inscripcion?->grado?->nombre_grado }} {{ $exo->inscripcion?->seccion?->nombre }}</small>
                                    </td>
                                    <td>Lapso {{ $exo->lapso?->numero }}</td>
                                    <td>
                                        @if ($exo->esLapsoCompleto())
                                            <span class="badge bg-dark">Lapso completo</span>
                                        @else
                                            <span class="badge bg-info text-dark">{{ $exo->areaFormacion?->nombre_area_formacion }}</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $exo->motivo }}</small></td>
                                    <td>
                                        <div><small><strong>Sol:</strong> {{ $exo->solicitadoPor?->name }}</small></div>
                                        @if ($exo->validadoPor)
                                            <div><small><strong>Val:</strong> {{ $exo->validadoPor->name }}</small></div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($exo->estado === 'aplicada')
                                            <span class="badge bg-success">Aplicada</span>
                                        @elseif ($exo->estado === 'validada')
                                            <span class="badge bg-primary">Validada</span>
                                        @elseif ($exo->estado === 'rechazada')
                                            <span class="badge bg-danger">Rechazada</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Solicitada</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($puedeGestionar && $exo->estado === 'solicitada')
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalValidarExoneracion{{ $exo->id }}">
                                                <i class="fas fa-check-double me-1"></i> Validar
                                            </button>
                                        @elseif ($puedeGestionar && $exo->estado === 'validada')
                                            <form method="POST" action="{{ route('admin.exoneraciones.aplicar', $exo) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-stamp me-1"></i> Aplicar
                                                </button>
                                            </form>
                                        @else
                                            <small class="text-muted">—</small>
                                        @endif
                                    </td>
                                </tr>

                                @if ($puedeGestionar && $exo->estado === 'solicitada')
                                    <div class="modal fade" id="modalValidarExoneracion{{ $exo->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content modal-modern">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Validar Exoneración #{{ $exo->id }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="{{ route('admin.exoneraciones.validar', $exo) }}">
                                                    @csrf
                                                    <input type="hidden" name="_modal" value="modalValidarExoneracion{{ $exo->id }}">
                                                    <div class="modal-body">
                                                        @if ($exo->esLapsoCompleto() && (int) $exo->solicitado_por_id === (int) auth()->id())
                                                            <div class="alert alert-warning">
                                                                <i class="fas fa-shield-alt me-1"></i> Esta exoneración es de lapso completo: requiere que la valide una segunda persona distinta a quien la solicitó (RF-10).
                                                            </div>
                                                        @endif
                                                        <p class="mb-2"><strong>Estudiante:</strong> {{ $nombreEst }}</p>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Decisión *</label>
                                                            <select name="decision" class="form-select" required>
                                                                <option value="validada">Validar (autorizar aplicación)</option>
                                                                <option value="rechazada">Rechazar</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-0">
                                                            <label class="form-label fw-bold">Observación</label>
                                                            <textarea name="observacion_validacion" class="form-control" rows="2" maxlength="500"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Guardar Validación</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No hay exoneraciones registradas para este año escolar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCrearExoneracion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content modal-modern">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-shield me-2 text-primary"></i> Solicitar Exoneración</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('admin.exoneraciones.store') }}">
                    @csrf
                    <input type="hidden" name="_modal" value="modalCrearExoneracion">
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Estudiante *</label>
                                <select name="inscripcion_id" class="form-select" required>
                                    <option value="">Seleccione estudiante...</option>
                                    @foreach ($inscripciones as $insc)
                                        @php $p = $insc->alumno?->persona; @endphp
                                        <option value="{{ $insc->id }}" @selected((int) old('inscripcion_id') === $insc->id)>
                                            {{ $p ? $p->primer_apellido . ' ' . $p->primer_nombre : 'Est.' }} ({{ $insc->grado?->nombre_grado }} {{ $insc->seccion?->nombre }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Lapso *</label>
                                <select name="lapso_id" class="form-select" required>
                                    <option value="">Seleccione lapso...</option>
                                    @foreach ($lapsos as $lap)
                                        <option value="{{ $lap->id }}" @selected((int) old('lapso_id') === $lap->id)>Lapso {{ $lap->numero }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Área de Formación (dejar vacío para lapso completo)</label>
                            <select name="area_formacion_id" class="form-select">
                                <option value="">Lapso completo (requiere doble validación RF-10)</option>
                                @foreach ($areas as $area)
                                    <option value="{{ $area->id }}" @selected((int) old('area_formacion_id') === $area->id)>{{ $area->nombre_area_formacion }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Motivo *</label>
                            <textarea name="motivo" class="form-control" rows="2" minlength="5" maxlength="500" required>{{ old('motivo') }}</textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-bold">Soporte / Constancia (opcional)</label>
                            <input type="text" name="documento_soporte" class="form-control" maxlength="255" value="{{ old('documento_soporte') }}" placeholder="Ej: Reposo médico #123 o Constancia deportiva">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Registrar Exoneración</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const buscador = document.getElementById('busqueda-vivo-tj2');
    buscador?.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('#tabla-exoneraciones tbody tr.fila-buscable').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });

    const modalAReabrir = @json(session('_modal') ?? old('_modal'));
    if (modalAReabrir) {
        const el = document.getElementById(modalAReabrir);
        if (el && window.bootstrap) new bootstrap.Modal(el).show();
    } else if (@json($errors->any())) {
        const el = document.getElementById('modalCrearExoneracion');
        if (el && window.bootstrap) new bootstrap.Modal(el).show();
    }
});
</script>
@stop
