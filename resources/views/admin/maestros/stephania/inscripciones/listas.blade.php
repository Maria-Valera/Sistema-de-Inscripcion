@extends('adminlte::page')

{{ Breadcrumbs::render('admin.inscripciones.listas') }}

@section('title', 'Listas por Sección y Retiros')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-list-ol"></i>
                </div>
                <div>
                    <h1 class="title-main">Listas por Sección y Retiros</h1>
                    <p class="title-subtitle">Control de número de lista oficial y registro de retiros estudiantiles</p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">

        @if (!\App\Support\AnioEscolarSeleccionado::esActual())
            <div class="alert alert-info alert-dismissible fade show" role="alert" style="border-left: 4px solid #17a2b8;">
                <i class="fas fa-info-circle mr-2 me-2"></i>
                Estás viendo un año escolar anterior en modo <strong>Solo Consulta</strong>. No puedes registrar retiros.
            </div>
        @endif

        @if (session('success') || session('error') || $errors->any())
            <div class="alerts-container">
                @if (session('success'))
                    <div class="alert-modern alert-success alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Éxito</h4>
                            <p>{{ session('success') }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert-modern alert-error alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Error</h4>
                            <p>{{ session('error') }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert-modern alert-error alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Validación</h4>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        {{-- Filtros de Grado y Sección --}}
        <div class="card-modern shadow-sm mb-4">
            <div class="card-body p-3 p-md-4">
                <form method="GET" action="{{ route('admin.inscripciones.listas') }}" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="grado_id" class="form-label fw-semibold">Grado / Año</label>
                        <select name="grado_id" id="grado_id" class="form-select" onchange="this.form.submit()">
                            <option value="">Todos los grados</option>
                            @foreach ($grados as $grado)
                                <option value="{{ $grado->id }}" {{ (string) $gradoId === (string) $grado->id ? 'selected' : '' }}>
                                    {{ $grado->numero_grado }}° Año {{ $grado->nombre ? '- ' . $grado->nombre : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="seccion_id" class="form-label fw-semibold">Sección</label>
                        <select name="seccion_id" id="seccion_id" class="form-select" onchange="this.form.submit()">
                            @forelse ($secciones as $seccion)
                                <option value="{{ $seccion->id }}" {{ (string) $seccionId === (string) $seccion->id ? 'selected' : '' }}>
                                    {{ $seccion->grado?->numero_grado }}° Año - Sección {{ $seccion->nombre }}
                                </option>
                            @empty
                                <option value="">Sin secciones disponibles</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="mostrar_retirados" value="1"
                                   id="mostrar_retirados" {{ $mostrarRetirados ? 'checked' : '' }}
                                   onchange="this.form.submit()">
                            <label class="form-check-label" for="mostrar_retirados">
                                Mostrar retirados
                            </label>
                        </div>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-1"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabla de Estudiantes --}}
        <div class="card-modern shadow-sm">
            <div class="card-header-modern d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon d-flex align-items-center justify-content-center"
                         style="width: 40px; height: 40px; border-radius: 10px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">
                            @if ($seccionActual)
                                {{ $seccionActual->grado?->numero_grado }}° Año — Sección "{{ $seccionActual->nombre }}"
                            @else
                                Sin sección seleccionada
                            @endif
                        </h3>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">
                            {{ $estudiantes->count() }} estudiante(s) en lista — Periodo
                            <strong class="text-primary">{{ $anioModelo?->nombre_completo ?? 'Activo' }}</strong>
                        </p>
                    </div>
                </div>

                @if ($seccionActual)
                    <div class="header-right d-flex align-items-center gap-2">
                        @if ($seccionActual->estado === 'cerrada')
                            <span class="badge bg-success">Sección Cerrada</span>
                            @if ($seccionActual->cerrada_at)
                                <small class="text-muted">{{ $seccionActual->cerrada_at->format('d/m/Y H:i') }}</small>
                            @endif
                        @elseif (\App\Support\AnioEscolarSeleccionado::esActual())
                            @can('inscripciones_listas.gestionar')
                                <form method="POST" action="{{ route('admin.inscripciones.cerrar-seccion', $seccionActual->id) }}"
                                      onsubmit="return confirm('¿Deseas cerrar esta sección y consolidar los números de lista? Esta acción bloqueará nuevas inscripciones en la sección.');">
                                    @csrf
                                    <button type="submit" class="btn btn-danger">
                                        <i class="fas fa-lock me-1"></i> Cerrar Sección
                                    </button>
                                </form>
                            @endcan
                        @endif
                    </div>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 80px;" class="text-center">No.</th>
                            <th>Documento</th>
                            <th>Apellidos</th>
                            <th>Nombres</th>
                            <th>Estado</th>
                            <th class="text-end" style="width: 140px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($estudiantes as $inscripcion)
                            @php
                                $persona = $inscripcion->alumno?->persona;
                                $esRetirado = $inscripcion->fecha_retiro !== null || $inscripcion->status === 'Retirado';
                                $apellidos = trim(($persona->primer_apellido ?? '') . ' ' . ($persona->segundo_apellido ?? ''));
                                $nombres = trim(($persona->primer_nombre ?? '') . ' ' . ($persona->segundo_nombre ?? ''));
                                $doc = trim(($persona?->tipoDocumento?->abreviatura ?? '') . ' ' . ($persona->numero_documento ?? 'N/A'));
                            @endphp
                            <tr class="{{ $esRetirado ? 'table-secondary text-muted' : '' }}">
                                <td class="text-center fw-bold">
                                    {{ $inscripcion->numero_lista ?? '—' }}
                                </td>
                                <td>{{ $doc }}</td>
                                <td>{{ $apellidos ?: 'N/A' }}</td>
                                <td>{{ $nombres ?: 'N/A' }}</td>
                                <td>
                                    @if ($esRetirado)
                                        <span class="badge bg-danger">Retirado</span>
                                        <small class="d-block text-muted">
                                            {{ $inscripcion->fecha_retiro?->format('d/m/Y') }} — {{ $inscripcion->motivo_retiro }}
                                        </small>
                                    @else
                                        <span class="badge bg-success">{{ $inscripcion->status }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if (!$esRetirado && \App\Support\AnioEscolarSeleccionado::esActual())
                                        @can('inscripciones_listas.gestionar')
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger btn-abrir-retiro"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalRetirarEstudiante"
                                                    data-action="{{ route('admin.inscripciones.retirar', $inscripcion->id) }}"
                                                    data-estudiante="{{ trim($apellidos . ', ' . $nombres) }}"
                                                    data-numero="{{ $inscripcion->numero_lista ?? '—' }}"
                                                    data-fecha-inscripcion="{{ $inscripcion->fecha_inscripcion?->toDateString() ?? $inscripcion->created_at?->toDateString() }}">
                                                <i class="fas fa-user-times me-1"></i> Retirar
                                            </button>
                                        @endcan
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    No hay estudiantes registrados en esta sección.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal de Retiro --}}
    <div class="modal fade" id="modalRetirarEstudiante" tabindex="-1" aria-labelledby="modalRetirarLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="formRetirarEstudiante" method="POST" action="">
                    @csrf
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="modalRetirarLabel">
                            <i class="fas fa-user-times me-2"></i>Retirar Estudiante
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning small">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            El estudiante pasará a estado <strong>Retirado</strong> y su número de lista quedará libre sin renumerar al resto de la sección.
                        </div>
                        <p class="mb-3">
                            <strong>Estudiante:</strong> <span id="retiroNombreEstudiante">—</span><br>
                            <strong>N° de Lista:</strong> <span id="retiroNumeroLista">—</span>
                        </p>

                        <div class="mb-3">
                            <label for="fecha_retiro" class="form-label fw-semibold">Fecha de Retiro <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fecha_retiro" name="fecha_retiro" required>
                        </div>

                        <div class="mb-3">
                            <label for="motivo_retiro" class="form-label fw-semibold">Motivo del Retiro <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="motivo_retiro" name="motivo_retiro" rows="3"
                                      placeholder="Indique el motivo del retiro (mínimo 3 caracteres)..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" id="btnConfirmarRetiro" class="btn btn-danger" disabled>
                            <i class="fas fa-save me-1"></i> Confirmar Retiro
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalRetirarEstudiante');
    const form = document.getElementById('formRetirarEstudiante');
    const nombreSpan = document.getElementById('retiroNombreEstudiante');
    const numeroSpan = document.getElementById('retiroNumeroLista');
    const fechaInput = document.getElementById('fecha_retiro');
    const motivoInput = document.getElementById('motivo_retiro');
    const btnGuardar = document.getElementById('btnConfirmarRetiro');

    function validarFormularioRetiro() {
        const fechaValida = fechaInput.value.trim() !== '';
        const motivoValido = motivoInput.value.trim().length > 0;
        btnGuardar.disabled = !(fechaValida && motivoValido);
    }

    document.querySelectorAll('.btn-abrir-retiro').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = this.dataset.action;
            nombreSpan.textContent = this.dataset.estudiante;
            numeroSpan.textContent = this.dataset.numero;

            fechaInput.value = '';
            motivoInput.value = '';
            if (this.dataset.fechaInscripcion) {
                fechaInput.min = this.dataset.fechaInscripcion;
            } else {
                fechaInput.removeAttribute('min');
            }
            validarFormularioRetiro();
        });
    });

    fechaInput.addEventListener('input', validarFormularioRetiro);
    fechaInput.addEventListener('change', validarFormularioRetiro);
    motivoInput.addEventListener('input', validarFormularioRetiro);
});
</script>
@stop
