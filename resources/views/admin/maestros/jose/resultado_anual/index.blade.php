@extends('adminlte::page')

{{ Breadcrumbs::render('admin.resultado-anual.index') }}

@section('title', 'Resultado Anual y Áreas Quedadas')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-clipboard-check"></i></div>
                <div>
                    <h1 class="title-main">Resultado Anual y Áreas Quedadas</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }} ·
                        @endif
                        Aprobación con definitiva &ge; 10, máximo 2 áreas quedadas y seguimiento en 4 momentos (oct, dic, ene, jun)
                    </p>
                </div>
            </div>
            @if (\App\Support\AnioEscolarSeleccionado::esActual() && auth()->user()->can('resultado_anual.gestionar') && $seccionSeleccionada)
                <form method="POST" action="{{ route('admin.resultado-anual.procesar') }}">
                    @csrf
                    <input type="hidden" name="seccion_id" value="{{ $seccionSeleccionada->id }}">
                    <button type="submit" class="btn-create">
                        <i class="fas fa-cogs"></i>
                        <span>Procesar Resultado Anual</span>
                    </button>
                </form>
            @endif
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
        @endif

        @php
            $puedeGestionar = \App\Support\AnioEscolarSeleccionado::esActual() && auth()->user()->can('resultado_anual.gestionar');
        @endphp

        <div class="card-modern mb-3">
            <div class="card-body-modern p-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <form method="GET" action="{{ route('admin.resultado-anual.index') }}">
                            <label for="sec_tj3" class="form-label fw-bold">Sección</label>
                            <select id="sec_tj3" name="seccion_id" class="form-select" onchange="this.form.submit()">
                                @forelse ($secciones as $sec)
                                    <option value="{{ $sec->id }}" @selected($seccionSeleccionada?->id === $sec->id)>
                                        {{ $sec->grado?->nombre_grado }} — Sección {{ $sec->nombre }}
                                    </option>
                                @empty
                                    <option value="">Sin secciones activas</option>
                                @endforelse
                            </select>
                        </form>
                    </div>
                    <div class="col-md-7">
                        <label for="busqueda-vivo-tj3" class="form-label fw-bold">Búsqueda en vivo</label>
                        <input type="search" id="busqueda-vivo-tj3" class="form-control" placeholder="Filtrar estudiante, área, condición o momento...">
                    </div>
                </div>
            </div>
        </div>

        <div class="card-modern mb-4">
            <div class="card-header"><h5 class="mb-0 fw-bold">Resumen de Estudiantes en la Sección</h5></div>
            <div class="card-body-modern p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0" id="tabla-resultado-resumen">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th class="text-center">Aprobadas</th>
                                <th class="text-center">Quedadas / Reprobadas</th>
                                <th class="text-center">Estatus Anual</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($promociones as $prom)
                                @php $p = $prom->inscripcion?->alumno?->persona; @endphp
                                <tr class="fila-buscable">
                                    <td>{{ $p ? $p->primer_apellido . ' ' . $p->primer_nombre : 'Est.' }}</td>
                                    <td class="text-center">{{ $prom->areas_aprobadas }}</td>
                                    <td class="text-center">{{ $prom->areas_reprobadas }}</td>
                                    <td class="text-center">
                                        @if ($prom->estatus === 'promovido')
                                            <span class="badge bg-success">Promovido</span>
                                        @elseif ($prom->estatus === 'promovido_materia_pendiente')
                                            <span class="badge bg-warning text-dark">Promovido con áreas quedadas</span>
                                        @else
                                            <span class="badge bg-danger">Pierde el año</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-3 text-muted">Aún no se ha procesado el resultado anual para esta sección.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card-modern">
            <div class="card-header"><h5 class="mb-0 fw-bold">Detalle por Área y Seguimiento de Áreas Quedadas (4 Momentos)</h5></div>
            <div class="card-body-modern p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0" id="tabla-prosecucion-areas">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Área de Formación</th>
                                <th class="text-center">Condición</th>
                                <th class="text-center">Proceso</th>
                                <th class="text-center">Momento</th>
                                <th class="text-center">Nota</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($prosecucionAreas as $pa)
                                @php
                                    $insc = $pa->inscripcion ?? $pa->inscripcionProsecucion?->inscripcion;
                                    $p = $insc?->alumno?->persona;
                                @endphp
                                <tr class="fila-buscable">
                                    <td>{{ $p ? $p->primer_apellido . ' ' . $p->primer_nombre : 'Est.' }}</td>
                                    <td>{{ $pa->gradoAreaFormacion?->area_formacion?->nombre_area_formacion ?? 'N/D' }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $pa->condicion === 'aprobada' || $pa->condicion === 'exonerada' ? 'bg-success' : ($pa->condicion === 'reprobada' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                            {{ ucfirst($pa->condicion ?? $pa->status) }}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $pa->tipo_proceso ?? 'regular' }}</td>
                                    <td class="text-center text-uppercase fw-bold">{{ $pa->momento ?? '—' }}</td>
                                    <td class="text-center fw-bold">{{ $pa->nota_resultado ?? '—' }}</td>
                                    <td class="text-center">
                                        @if ($puedeGestionar && in_array($pa->condicion, ['quedada', 'reprobada'], true) || ($puedeGestionar && $pa->status === 'pendiente'))
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalMomentoArea{{ $pa->id }}">
                                                <i class="fas fa-calendar-check me-1"></i> Momento
                                            </button>
                                        @else
                                            <small class="text-muted">—</small>
                                        @endif
                                    </td>
                                </tr>

                                @if ($puedeGestionar)
                                    <div class="modal fade" id="modalMomentoArea{{ $pa->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content modal-modern">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Evaluar Área Quedada</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="{{ route('admin.resultado-anual.momento') }}">
                                                    @csrf
                                                    <input type="hidden" name="_modal" value="modalMomentoArea{{ $pa->id }}">
                                                    <input type="hidden" name="prosecucion_area_id" value="{{ $pa->id }}">
                                                    <div class="modal-body">
                                                        <p class="mb-2"><strong>Estudiante:</strong> {{ $p ? $p->primer_apellido . ' ' . $p->primer_nombre : 'Est.' }}</p>
                                                        <p class="mb-3"><strong>Área:</strong> {{ $pa->gradoAreaFormacion?->area_formacion?->nombre_area_formacion }}</p>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Momento (obligatorio) *</label>
                                                            <select name="momento" class="form-select" required>
                                                                <option value="oct">1er Momento — Octubre (oct)</option>
                                                                <option value="dic">2do Momento — Diciembre (dic)</option>
                                                                <option value="ene">3er Momento — Enero (ene)</option>
                                                                <option value="jun">4to Momento — Junio (jun · último)</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Nota Resultado (1-20) *</label>
                                                            <input type="number" name="nota_resultado" class="form-control" min="1" max="20" required>
                                                        </div>
                                                        <div class="mb-0">
                                                            <label class="form-label fw-bold">Carga Académica (opcional)</label>
                                                            <select name="carga_academica_id" class="form-select">
                                                                <option value="">Mantener carga actual</option>
                                                                @foreach ($cargasAnio as $carga)
                                                                    <option value="{{ $carga->id }}" @selected($pa->carga_academica_id === $carga->id)>
                                                                        {{ $carga->areaFormacion?->nombre_area_formacion }} — {{ $carga->gradoSeccion?->grado?->nombre_grado }} {{ $carga->gradoSeccion?->seccion?->nombre }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Guardar Momento</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">No hay registros de áreas para esta sección.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const buscador = document.getElementById('busqueda-vivo-tj3');
    buscador?.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('#tabla-resultado-resumen tbody tr.fila-buscable, #tabla-prosecucion-areas tbody tr.fila-buscable').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });

    const modalAReabrir = @json(session('_modal') ?? old('_modal'));
    if (modalAReabrir) {
        const el = document.getElementById(modalAReabrir);
        if (el && window.bootstrap) new bootstrap.Modal(el).show();
    }
});
</script>
@stop
