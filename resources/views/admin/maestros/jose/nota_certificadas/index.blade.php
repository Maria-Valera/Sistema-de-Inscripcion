@extends('adminlte::page')

{{ Breadcrumbs::render('admin.nota-certificadas.index') }}

@section('title', 'Conversión de Notas y Nota Certificada')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-file-signature"></i></div>
                <div>
                    <h1 class="title-main">Notas Certificadas y Conversión</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }} ·
                        @endif
                        Copia de definitivas y homologación entre planes de estudio (Circular 01, punto 2)
                    </p>
                </div>
            </div>
            @if (\App\Support\AnioEscolarSeleccionado::esActual() && auth()->user()->can('nota_certificadas.gestionar'))
                <button type="button" class="btn-create" data-bs-toggle="modal" data-bs-target="#modalGenerarCertificada">
                    <i class="fas fa-sync-alt"></i>
                    <span>Generar / Convertir Certificadas</span>
                </button>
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

        <div class="card-modern mb-3">
            <div class="card-body-modern p-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="busqueda-vivo-tj4" class="form-label fw-bold">Búsqueda en vivo</label>
                        <input type="search" id="busqueda-vivo-tj4" class="form-control" placeholder="Buscar por estudiante, área, plan o literal...">
                    </div>
                    <div class="col-md-4">
                        <form method="GET" action="{{ route('admin.nota-certificadas.index') }}">
                            <label for="filtro-pensum-tj4" class="form-label fw-bold">Pensum Destino</label>
                            <select id="filtro-pensum-tj4" name="pensum_destino_id" class="form-select" onchange="this.form.submit()">
                                <option value="">Todos los pensums</option>
                                @foreach ($pensums as $p)
                                    <option value="{{ $p->id }}" @selected((int) $pensumDestinoId === $p->id)>{{ $p->codigo }} — {{ $p->nombre }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-modern">
            <div class="card-body-modern p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0" id="tabla-nota-certificadas">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Conversión</th>
                                <th>Grado</th>
                                <th>Área de Formación</th>
                                <th class="text-center">Regla</th>
                                <th class="text-center">Resultado</th>
                                <th class="text-center">Tipo Eval. Original</th>
                                <th class="text-center">Fecha Original</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($certificadas as $nc)
                                @php $per = $nc->inscripcion?->alumno?->persona; @endphp
                                <tr class="fila-buscable">
                                    <td>{{ $per ? $per->primer_apellido . ' ' . $per->primer_nombre : 'Est.' }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $nc->pensumOrigen?->codigo }}</span>
                                        <i class="fas fa-arrow-right mx-1 text-primary"></i>
                                        <span class="badge bg-primary">{{ $nc->pensumDestino?->codigo }}</span>
                                    </td>
                                    <td>{{ $nc->grado?->nombre_grado }}</td>
                                    <td class="fw-bold">{{ $nc->areaFormacion?->nombre_area_formacion }}</td>
                                    <td class="text-center">
                                        @if ($nc->conversionRegla)
                                            <span class="badge bg-info text-dark">{{ $nc->conversionRegla->nombre_tipo_regla }}</span>
                                        @else
                                            <span class="badge bg-secondary">Directa (mismo plan)</span>
                                        @endif
                                    </td>
                                    <td class="text-center fw-bold">
                                        @if ($nc->tipo_resultado === 'exonerada')
                                            <span class="badge bg-warning text-dark">EX</span>
                                        @elseif ($nc->tipo_resultado === 'literal')
                                            <span class="badge bg-primary">{{ $nc->literal_certificado }}</span>
                                        @else
                                            {{ $nc->nota_certificada }} pts
                                        @endif
                                    </td>
                                    <td class="text-center">{{ ucfirst($nc->tipo_evaluacion_original) }}</td>
                                    <td class="text-center">{{ $nc->fecha_evaluacion_original?->format('d/m/Y') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-4 text-muted">No hay notas certificadas generadas en este año escolar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalGenerarCertificada" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content modal-modern">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-signature me-2 text-primary"></i> Generar / Convertir Nota Certificada</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('admin.nota-certificadas.generar') }}">
                    @csrf
                    <input type="hidden" name="_modal" value="modalGenerarCertificada">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Estudiante *</label>
                            <select name="inscripcion_id" class="form-select" required>
                                <option value="">Seleccione estudiante...</option>
                                @foreach ($inscripciones as $insc)
                                    @php $per = $insc->alumno?->persona; @endphp
                                    <option value="{{ $insc->id }}" @selected((int) old('inscripcion_id') === $insc->id)>
                                        {{ $per ? $per->primer_apellido . ' ' . $per->primer_nombre : 'Est.' }} — {{ $insc->grado?->nombre_grado }} (Pensum: {{ $insc->pensum?->codigo ?? $insc->seccion?->pensum?->codigo ?? 'N/D' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Pensum Origen (opcional)</label>
                                <select name="pensum_origen_id" class="form-select">
                                    <option value="">Tomar de la inscripción / sección</option>
                                    @foreach ($pensums as $p)
                                        <option value="{{ $p->id }}" @selected((int) old('pensum_origen_id') === $p->id)>{{ $p->codigo }} — {{ $p->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Pensum Destino *</label>
                                <select name="pensum_destino_id" class="form-select" required>
                                    <option value="">Seleccione pensum destino...</option>
                                    @foreach ($pensums as $p)
                                        <option value="{{ $p->id }}" @selected((int) old('pensum_destino_id') === $p->id)>{{ $p->codigo }} — {{ $p->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Generar Notas Certificadas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const buscador = document.getElementById('busqueda-vivo-tj4');
    buscador?.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('#tabla-nota-certificadas tbody tr.fila-buscable').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });

    const modalAReabrir = @json(session('_modal') ?? old('_modal'));
    if (modalAReabrir) {
        const el = document.getElementById(modalAReabrir);
        if (el && window.bootstrap) new bootstrap.Modal(el).show();
    } else if (@json($errors->any())) {
        const el = document.getElementById('modalGenerarCertificada');
        if (el && window.bootstrap) new bootstrap.Modal(el).show();
    }
});
</script>
@stop
