@extends('adminlte::page')

{{ Breadcrumbs::render('admin.solicitud-correcciones.index') }}

@section('title', 'Solicitudes de Corrección de Notas')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-edit"></i></div>
                <div>
                    <h1 class="title-main">Solicitudes de Corrección</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }} ·
                        @endif
                        Modificación controlada de notas en cortes o lapsos cerrados con doble historial
                    </p>
                </div>
            </div>
            @if (\App\Support\AnioEscolarSeleccionado::esActual() && (auth()->user()->can('solicitud_correccions.solicitar') || auth()->user()->can('solicitud_correccions.resolver')))
                <button type="button" class="btn-create" data-bs-toggle="modal" data-bs-target="#modalSolicitarCorreccion">
                    <i class="fas fa-plus"></i>
                    <span>Solicitar Corrección</span>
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
            $puedeGestionar = \App\Support\AnioEscolarSeleccionado::esActual();
            $puedeResolver = $puedeGestionar && auth()->user()->can('solicitud_correccions.resolver') && !auth()->user()->esSoloDocente();
        @endphp

        <div class="card-modern mb-3">
            <div class="card-body-modern p-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="busqueda-vivo-tj1" class="form-label fw-bold">Búsqueda en vivo</label>
                        <input type="search" id="busqueda-vivo-tj1" class="form-control" placeholder="Filtrar por estudiante, cédula, área o motivo..." value="{{ $buscar }}">
                    </div>
                    <div class="col-md-4">
                        <form method="GET" action="{{ route('admin.solicitud-correcciones.index') }}">
                            <label for="filtro-estado-tj1" class="form-label fw-bold">Estado</label>
                            <select id="filtro-estado-tj1" name="estado" class="form-select" onchange="this.form.submit()">
                                <option value="">Todos los estados</option>
                                <option value="pendiente" @selected($estado === 'pendiente')>Pendiente</option>
                                <option value="aprobada" @selected($estado === 'aprobada')>Aprobada</option>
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
                    <table class="table table-modern mb-0" id="tabla-solicitud-correcciones">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Estudiante</th>
                                <th>Origen</th>
                                <th>Área / Sección</th>
                                <th class="text-center">Cambio</th>
                                <th>Motivo</th>
                                <th>Solicitado / Resuelto</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($solicitudes as $sol)
                                @php
                                    $esCorte = $sol->corte_nota_id !== null;
                                    $registro = $esCorte ? $sol->corteNota : $sol->calificacion;
                                    $persona = $registro?->inscripcion?->alumno?->persona;
                                    $nombreEst = $persona ? trim($persona->primer_apellido . ' ' . $persona->primer_nombre) : 'N/D';
                                    $areaNombre = $registro?->cargaAcademica?->areaFormacion?->nombre_area_formacion ?? 'Grupo Estable';
                                    $seccionTxt = $registro?->cargaAcademica?->gradoSeccion
                                        ? ($registro->cargaAcademica->gradoSeccion->grado?->nombre_grado . ' ' . $registro->cargaAcademica->gradoSeccion->seccion?->nombre)
                                        : '';
                                    $valAnt = $sol->literal_anterior ?? $sol->nota_anterior;
                                    $valNue = $sol->literal_nueva ?? $sol->nota_nueva;
                                @endphp
                                <tr class="fila-buscable">
                                    <td>{{ $sol->id }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $nombreEst }}</div>
                                        <small class="text-muted">{{ $persona?->numero_documento }}</small>
                                    </td>
                                    <td>
                                        @if ($esCorte)
                                            <span class="badge bg-info text-dark">Corte {{ $registro?->corte?->numero }} · Lapso {{ $registro?->lapso?->numero }}</span>
                                        @else
                                            <span class="badge bg-primary">Calificación · Lapso {{ $registro?->lapso?->numero }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold">{{ $areaNombre }}</div>
                                        <small class="text-muted">{{ $seccionTxt }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="text-muted">{{ $valAnt }}</span>
                                        <i class="fas fa-arrow-right mx-1 text-primary"></i>
                                        <span class="fw-bold text-dark">{{ $valNue }}</span>
                                    </td>
                                    <td><small>{{ $sol->motivo }}</small></td>
                                    <td>
                                        <div><small><strong>Sol:</strong> {{ $sol->solicitadoPor?->name }}</small></div>
                                        @if ($sol->resueltoPor)
                                            <div><small><strong>Res:</strong> {{ $sol->resueltoPor->name }}</small></div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($sol->estado === 'aprobada')
                                            <span class="badge bg-success">Aprobada</span>
                                        @elseif ($sol->estado === 'rechazada')
                                            <span class="badge bg-danger">Rechazada</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Pendiente</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($puedeResolver && $sol->estaPendiente() && (int) $sol->solicitado_por_id !== (int) auth()->id())
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalResolverCorreccion{{ $sol->id }}">
                                                <i class="fas fa-gavel me-1"></i> Resolver
                                            </button>
                                        @elseif ($sol->estaPendiente() && (int) $sol->solicitado_por_id === (int) auth()->id())
                                            <small class="text-muted">Requiere otro usuario</small>
                                        @else
                                            <small class="text-muted">—</small>
                                        @endif
                                    </td>
                                </tr>

                                @if ($puedeResolver && $sol->estaPendiente())
                                    <div class="modal fade" id="modalResolverCorreccion{{ $sol->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content modal-modern">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Resolver Solicitud #{{ $sol->id }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="{{ route('admin.solicitud-correcciones.resolver', $sol) }}">
                                                    @csrf
                                                    <input type="hidden" name="_modal" value="modalResolverCorreccion{{ $sol->id }}">
                                                    <div class="modal-body">
                                                        <p class="mb-2"><strong>Estudiante:</strong> {{ $nombreEst }} ({{ $areaNombre }})</p>
                                                        <p class="mb-3"><strong>Cambio solicitado:</strong> {{ $valAnt }} &rarr; <strong>{{ $valNue }}</strong></p>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Decisión *</label>
                                                            <select name="decision" class="form-select" required>
                                                                <option value="aprobada" @selected(old('decision') === 'aprobada')>Aprobar y actualizar nota + historiales</option>
                                                                <option value="rechazada" @selected(old('decision') === 'rechazada')>Rechazar solicitud</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-0">
                                                            <label class="form-label fw-bold">Comentario de Control de Estudios</label>
                                                            <textarea name="comentario_resolucion" class="form-control" rows="2" maxlength="500">{{ old('comentario_resolucion') }}</textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Confirmar Resolución</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No hay solicitudes de corrección registradas en este año escolar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Solicitar Corrección --}}
    <div class="modal fade" id="modalSolicitarCorreccion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content modal-modern">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2 text-primary"></i> Nueva Solicitud de Corrección</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('admin.solicitud-correcciones.store') }}" id="formSolicitarCorreccion">
                    @csrf
                    <input type="hidden" name="_modal" value="modalSolicitarCorreccion">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold d-block">Tipo de registro cerrado *</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="tipo_origen_ui" id="tipoOrigenCorte" value="corte" @checked(old('tipo_origen_ui', 'corte') === 'corte')>
                                <label class="btn btn-outline-primary" for="tipoOrigenCorte">Nota de Corte Cerrado</label>
                                <input type="radio" class="btn-check" name="tipo_origen_ui" id="tipoOrigenLapso" value="lapso" @checked(old('tipo_origen_ui') === 'lapso')>
                                <label class="btn btn-outline-primary" for="tipoOrigenLapso">Calificación de Lapso Cerrado</label>
                            </div>
                        </div>

                        <div class="mb-3" id="grupoCorteNota">
                            <label for="corte_nota_id" class="form-label fw-bold">Nota de Corte Cerrado *</label>
                            <select name="corte_nota_id" id="corte_nota_id" class="form-select">
                                <option value="">Seleccione un corte cerrado...</option>
                                @foreach ($corteNotasCerradas as $cn)
                                    @php $p = $cn->inscripcion?->alumno?->persona; @endphp
                                    <option value="{{ $cn->id }}" @selected((int) old('corte_nota_id') === $cn->id)>
                                        {{ $p ? $p->primer_apellido . ' ' . $p->primer_nombre : 'Est.' }} —
                                        {{ $cn->cargaAcademica?->areaFormacion?->nombre_area_formacion ?? 'Grupo' }}
                                        (L{{ $cn->lapso?->numero }} C{{ $cn->corte?->numero }} · Actual: {{ $cn->nota_corte }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3 d-none" id="grupoCalificacion">
                            <label for="calificacion_id" class="form-label fw-bold">Calificación de Lapso Cerrado *</label>
                            <select name="calificacion_id" id="calificacion_id" class="form-select">
                                <option value="">Seleccione una calificación de lapso cerrado...</option>
                                @foreach ($calificacionesCerradas as $cal)
                                    @php $p = $cal->inscripcion?->alumno?->persona; @endphp
                                    <option value="{{ $cal->id }}" @selected((int) old('calificacion_id') === $cal->id)>
                                        {{ $p ? $p->primer_apellido . ' ' . $p->primer_nombre : 'Est.' }} —
                                        {{ $cal->cargaAcademica?->areaFormacion?->nombre_area_formacion ?? 'Grupo' }}
                                        (Lapso {{ $cal->lapso?->numero }} · Actual: {{ $cal->literal ?? $cal->nota }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="nota_nueva" class="form-label fw-bold">Nota Numérica Propuesta (1-20)</label>
                                <input type="number" name="nota_nueva" id="nota_nueva" class="form-control" min="1" max="20" value="{{ old('nota_nueva') }}" placeholder="Ej: 15">
                                <small class="text-danger d-none" id="errNotaNueva">La nota debe estar entre 1 y 20.</small>
                            </div>
                            <div class="col-md-6">
                                <label for="literal_nueva" class="form-label fw-bold">O Literal Propuesto (A-E)</label>
                                <select name="literal_nueva" id="literal_nueva" class="form-select">
                                    <option value="">No aplica (numérica)</option>
                                    @foreach (['A','B','C','D','E'] as $lit)
                                        <option value="{{ $lit }}" @selected(old('literal_nueva') === $lit)>{{ $lit }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-0">
                            <label for="motivo_tj1" class="form-label fw-bold">Motivo / Justificación *</label>
                            <textarea name="motivo" id="motivo_tj1" class="form-control" rows="3" minlength="5" maxlength="500" required placeholder="Explique la razón del ajuste...">{{ old('motivo') }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Enviar Solicitud</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const buscador = document.getElementById('busqueda-vivo-tj1');
    if (buscador) {
        buscador.addEventListener('input', function () {
            const q = this.value.toLowerCase().trim();
            document.querySelectorAll('#tabla-solicitud-correcciones tbody tr.fila-buscable').forEach(tr => {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }

    const rCorte = document.getElementById('tipoOrigenCorte');
    const rLapso = document.getElementById('tipoOrigenLapso');
    const gCorte = document.getElementById('grupoCorteNota');
    const gCal = document.getElementById('grupoCalificacion');
    const selCorte = document.getElementById('corte_nota_id');
    const selCal = document.getElementById('calificacion_id');

    function syncOrigen() {
        if (!rCorte || !rLapso) return;
        if (rCorte.checked) {
            gCorte.classList.remove('d-none');
            gCal.classList.add('d-none');
            if (selCal) selCal.value = '';
        } else {
            gCorte.classList.add('d-none');
            gCal.classList.remove('d-none');
            if (selCorte) selCorte.value = '';
        }
    }
    rCorte?.addEventListener('change', syncOrigen);
    rLapso?.addEventListener('change', syncOrigen);
    syncOrigen();

    const notaInput = document.getElementById('nota_nueva');
    const errNota = document.getElementById('errNotaNueva');
    notaInput?.addEventListener('input', function () {
        const val = parseInt(this.value, 10);
        const invalido = this.value !== '' && (isNaN(val) || val < 1 || val > 20);
        errNota?.classList.toggle('d-none', !invalido);
    });

    const modalAReabrir = @json(session('_modal') ?? old('_modal'));
    if (modalAReabrir) {
        const el = document.getElementById(modalAReabrir);
        if (el && window.bootstrap) {
            new bootstrap.Modal(el).show();
        }
    } else if (@json($errors->any())) {
        const el = document.getElementById('modalSolicitarCorreccion');
        if (el && window.bootstrap) {
            new bootstrap.Modal(el).show();
        }
    }
});
</script>
@stop
