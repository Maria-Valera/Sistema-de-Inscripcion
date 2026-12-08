@extends('adminlte::page')

{{ Breadcrumbs::render('admin.secciones.show', $seccion) }}

@section('title', ($seccion->grado?->nombre_grado ?? 'Sección') . ' - Sección ' . $seccion->nombre)

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
@stop

@section('content_header')
    @php
        $estaCerrada = $seccion->estado === 'cerrada';
        $aulaNombre = $seccion->aulaFija?->aula?->nombre_aula ?? 'Sin aula asignada';
        $docenteGuiaObj = $seccion->docenteGuia?->docente;
        $docenteGuiaPersona = $docenteGuiaObj?->persona;
        $docenteGuiaNombre = $docenteGuiaPersona
            ? trim(($docenteGuiaPersona->primer_apellido ?? '') . ' ' . ($docenteGuiaPersona->primer_nombre ?? ''))
            : null;
    @endphp
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <h1 class="title-main">
                        {{ $seccion->grado?->nombre_grado ?? 'Grado' }} - Sección {{ $seccion->nombre }}
                    </h1>
                    <p class="title-subtitle mb-0">
                        <i class="fas fa-door-open me-1"></i> <strong>Aula:</strong> {{ $aulaNombre }}
                        &nbsp;|&nbsp;
                        <i class="fas fa-chalkboard-teacher me-1"></i> <strong>Docente Guía:</strong>
                        @if ($docenteGuiaNombre)
                            {{ $docenteGuiaNombre }}
                        @else
                            <span class="badge bg-light text-secondary rounded-pill px-2 py-1">Sin asignar</span>
                        @endif
                        &nbsp;|&nbsp;
                        <strong>Periodo:</strong> {{ $anioModelo?->nombre_completo ?? 'Activo' }}
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if ($estaCerrada)
                    <span class="badge bg-success rounded-pill px-3 py-2">
                        <i class="fas fa-lock me-1"></i> Sección Cerrada
                    </span>
                @elseif (\App\Support\AnioEscolarSeleccionado::esActual())
                    @can('inscripciones_listas.gestionar')
                        <button type="button"
                                class="btn-hero-white"
                                style="background: #FEF2F2 !important; color: #DC2626 !important; border: 1.5px solid #FCA5A5 !important;"
                                data-bs-toggle="modal"
                                data-bs-target="#modalCerrarSeccion">
                            <i class="fas fa-lock" style="color: #DC2626 !important;"></i>
                            <span>Cerrar Sección</span>
                        </button>
                    @endcan
                @endif
                <a href="{{ route('admin.secciones.index') }}" class="btn-hero-white text-decoration-none">
                    <i class="fas fa-arrow-left"></i>
                    <span>Volver</span>
                </a>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">

        @if (!\App\Support\AnioEscolarSeleccionado::esActual())
            <div class="alert alert-info alert-dismissible fade show" role="alert" style="border-left: 4px solid #17a2b8;">
                <i class="fas fa-info-circle mr-2 me-2"></i>
                Estás viendo un año escolar anterior en modo <strong>Solo Consulta</strong>. No puedes cerrar secciones ni registrar retiros.
            </div>
        @endif

        @if (session('success') || session('error') || $errors->any())
            <div class="alerts-container">
                @if (session('success'))
                    <div class="alert-modern alert-success alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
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
                        <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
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
                        <div class="alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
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

        {{-- Pestañas modernas (nav-pills) --}}
        <ul class="nav nav-pills mb-4 p-1 d-inline-flex gap-1"
            style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px;"
            id="seccionTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold px-3 py-2"
                        style="border-radius: 8px; font-size: 0.9rem;"
                        id="tab-estudiantes" data-bs-toggle="tab"
                        data-bs-target="#panel-estudiantes" type="button" role="tab">
                    <i class="fas fa-user-graduate me-1"></i> Estudiantes ({{ $estudiantes->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold px-3 py-2"
                        style="border-radius: 8px; font-size: 0.9rem;"
                        id="tab-cargas" data-bs-toggle="tab"
                        data-bs-target="#panel-cargas" type="button" role="tab">
                    <i class="fas fa-book me-1"></i> Cargas Académicas ({{ $cargasAcademicas->count() }})
                </button>
            </li>
        </ul>

        <div class="tab-content" id="seccionTabsContent">
            {{-- Tab Estudiantes --}}
            <div class="tab-pane fade show active" id="panel-estudiantes" role="tabpanel">
                <div class="card-modern">
                    <div class="card-header-modern">
                        <div class="header-left">
                            <div class="header-icon">
                                <i class="fas fa-list-ol"></i>
                            </div>
                            <div>
                                <h3>Nómina de Estudiantes</h3>
                                <p>{{ $estudiantes->count() }} registros encontrados — Ordenados por número de lista oficial</p>
                            </div>
                        </div>

                        <div class="header-right">
                            <form method="GET" action="{{ route('admin.secciones.show', $seccion->id) }}" class="d-flex align-items-center">
                                <label for="mostrar_retirados"
                                       class="d-inline-flex align-items-center gap-2 mb-0"
                                       style="background-color: #E2E8F0; border: 1px solid #CBD5E1; color: #1E293B; border-radius: 10px; padding: 0.5rem 0.95rem; cursor: pointer; user-select: none;">
                                    <input type="checkbox"
                                           name="mostrar_retirados"
                                           value="1"
                                           id="mostrar_retirados"
                                           {{ $mostrarRetirados ? 'checked' : '' }}
                                           onchange="this.form.submit()"
                                           style="position: static; margin: 0; flex-shrink: 0; width: 16px; height: 16px; accent-color: #4A6FC1; cursor: pointer;">
                                    <span class="small fw-semibold" style="line-height: 1;">Mostrar retirados</span>
                                </label>
                            </form>
                        </div>
                    </div>

                    <div class="card-body-modern">
                        <div class="table-wrapper">
                            <table class="table-modern overflow-hidden">
                                <thead>
                                    <tr style="text-align: center">
                                        <th style="width: 90px; text-align: center;">N° Lista</th>
                                        <th style="text-align: center;">Cédula</th>
                                        <th style="text-align: left;">Apellidos y Nombres</th>
                                        <th style="text-align: center;">Estado</th>
                                        <th style="width: 120px; text-align: center;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($estudiantes as $inscripcion)
                                        @php
                                            $persona = $inscripcion->alumno?->persona;
                                            $esRetirado = $inscripcion->fecha_retiro !== null || $inscripcion->status === 'Retirado';
                                            $apellidos = trim(($persona->primer_apellido ?? '') . ' ' . ($persona->segundo_apellido ?? ''));
                                            $nombres = trim(($persona->primer_nombre ?? '') . ' ' . ($persona->segundo_nombre ?? ''));
                                            $nombreCompleto = trim($apellidos . ', ' . $nombres, ', ');
                                            $cedula = trim(($persona?->tipoDocumento?->abreviatura ?? '') . ' ' . ($persona->numero_documento ?? 'N/A'));
                                        @endphp
                                        <tr class="row-12 {{ $esRetirado ? 'text-muted' : '' }}" style="{{ $esRetirado ? 'background-color: #F8FAFC;' : '' }}">
                                            <td class="text-center fw-bold">{{ $inscripcion->numero_lista ?? '—' }}</td>
                                            <td class="text-center">{{ $cedula }}</td>
                                            <td class="{{ $esRetirado ? 'fst-italic' : 'title-main' }}">{{ $nombreCompleto ?: 'N/A' }}</td>
                                            <td class="text-center">
                                                @if ($esRetirado)
                                                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3 py-1" style="font-weight: 600;">
                                                        Retirado
                                                    </span>
                                                    <small class="d-block text-muted mt-1" style="font-size: 0.75rem;">
                                                        {{ $inscripcion->fecha_retiro?->format('d/m/Y') }} — {{ $inscripcion->motivo_retiro }}
                                                    </small>
                                                @else
                                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1" style="font-weight: 600;">
                                                        Activo
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if (!$esRetirado && \App\Support\AnioEscolarSeleccionado::esActual())
                                                    @can('inscripciones_listas.gestionar')
                                                        <div class="action-buttons justify-content-center">
                                                            <button type="button"
                                                                    class="action-btn btn-delete btn-abrir-retiro"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#modalRetirarEstudiante"
                                                                    data-action="{{ route('admin.inscripciones.retirar', $inscripcion->id) }}"
                                                                    data-estudiante="{{ $nombreCompleto }}"
                                                                    data-numero="{{ $inscripcion->numero_lista ?? '—' }}"
                                                                    data-fecha-inscripcion="{{ $inscripcion->fecha_inscripcion?->toDateString() ?? $inscripcion->created_at?->toDateString() }}"
                                                                    title="Retirar Estudiante">
                                                                <i class="fas fa-user-times"></i>
                                                            </button>
                                                        </div>
                                                    @endcan
                                                @else
                                                    <span class="text-muted small">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5">
                                                <div class="empty-state">
                                                    <div class="empty-icon"><i class="fas fa-user-graduate"></i></div>
                                                    <h4>Sin estudiantes</h4>
                                                    <p>No hay estudiantes registrados en esta sección</p>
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

            {{-- Tab Cargas Académicas --}}
            <div class="tab-pane fade" id="panel-cargas" role="tabpanel">
                <div class="card-modern">
                    <div class="card-header-modern">
                        <div class="header-left">
                            <div class="header-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <div>
                                <h3>Cargas Académicas Asignadas</h3>
                                <p>{{ $cargasAcademicas->count() }} materias y docentes asignados</p>
                            </div>
                        </div>
                    </div>

                    <div class="card-body-modern">
                        <div class="table-wrapper">
                            <table class="table-modern overflow-hidden">
                                <thead>
                                    <tr>
                                        <th style="text-align: left;">Materia / Área de Formación</th>
                                        <th style="text-align: left;">Docente Asignado</th>
                                        <th style="text-align: center;">Tipo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($cargasAcademicas as $carga)
                                        @php
                                            $docentePersona = $carga->docente?->persona;
                                            $nombreDocente = $docentePersona
                                                ? trim(($docentePersona->primer_apellido ?? '') . ' ' . ($docentePersona->primer_nombre ?? ''))
                                                : 'Sin docente asignado';
                                            $materiaNombre = $carga->areaFormacion?->nombre_area_formacion
                                                ?? $carga->grupoEstable?->nombre_grupo_estable
                                                ?? 'N/A';
                                        @endphp
                                        <tr class="row-12">
                                            <td class="title-main">{{ $materiaNombre }}</td>
                                            <td>{{ $nombreDocente }}</td>
                                            <td class="text-center">
                                                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1" style="font-weight: 600;">
                                                    {{ $carga->tipo?->value ?? $carga->tipo ?? 'Regular' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3">
                                                <div class="empty-state">
                                                    <div class="empty-icon"><i class="fas fa-book-open"></i></div>
                                                    <h4>Sin cargas académicas</h4>
                                                    <p>No hay cargas académicas registradas para esta sección en el año seleccionado</p>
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
        </div>
    </div>

    {{-- Modal de Confirmación: Cerrar Sección (diseño moderno SaaS) --}}
    <div class="modal fade" id="modalCerrarSeccion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0 !important; border-radius: 14px !important; overflow: hidden !important;">
                <form method="POST" action="{{ route('admin.inscripciones.cerrar-seccion', $seccion->id) }}">
                    @csrf
                    <div class="modal-header d-flex align-items-center justify-content-between p-3 px-4" style="background-color: #FFFFFF !important; border-bottom: 1px solid #E2E8F0 !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="d-inline-flex align-items-center justify-content-center"
                                 style="width: 42px; height: 42px; min-width: 42px; border-radius: 10px; background-color: #FEF2F2 !important; color: #DC2626 !important; font-size: 1.15rem;">
                                <i class="fas fa-lock"></i>
                            </div>
                            <div>
                                <h5 class="modal-title m-0 fw-bold" style="color: #1E293B !important; font-size: 1.1rem;">Confirmar Cierre de Sección</h5>
                                <p class="m-0 text-muted" style="font-size: 0.8rem;">Consolidación de nómina oficial</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" style="font-size: 0.85rem; box-shadow: none;"></button>
                    </div>
                    <div class="modal-body p-4" style="background-color: #FFFFFF !important;">
                        <p class="mb-3 text-dark" style="font-size: 0.96rem;">
                            ¿Estás seguro de cerrar <strong>{{ $seccion->grado?->nombre_grado ?? 'Grado' }} - Sección {{ $seccion->nombre }}</strong>?
                        </p>
                        <div class="p-3 rounded-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; font-size: 0.85rem;">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Al cerrarse se consolidarán automáticamente los números de lista de los estudiantes activos y no se podrán inscribir más estudiantes en esta sección.
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-2 px-4 py-3" style="background-color: #F8FAFC !important; border-top: 1px solid #E2E8F0 !important;">
                        <button type="button" class="btn btn-light border px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px; color: #475569;">Cancelar</button>
                        <button type="submit" class="btn btn-danger px-4 fw-semibold" style="border-radius: 8px;">
                            <i class="fas fa-lock me-1"></i> Sí, Cerrar Sección
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal de Retiro (TS3) --}}
    <div class="modal fade" id="modalRetirarEstudiante" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0 !important; border-radius: 14px !important; overflow: hidden !important;">
                <form id="formRetirarEstudiante" method="POST" action="">
                    @csrf
                    <div class="modal-header d-flex align-items-center justify-content-between p-3 px-4" style="background-color: #FFFFFF !important; border-bottom: 1px solid #E2E8F0 !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="d-inline-flex align-items-center justify-content-center"
                                 style="width: 42px; height: 42px; border-radius: 10px; background-color: #FEF2F2 !important; color: #DC2626 !important; font-size: 1.15rem;">
                                <i class="fas fa-user-times"></i>
                            </div>
                            <div>
                                <h5 class="modal-title m-0 fw-bold" style="color: #1E293B !important; font-size: 1.1rem;">Retirar Estudiante</h5>
                                <p class="m-0 text-muted" style="font-size: 0.8rem;">Registro de retiro sin renumerar la lista</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" style="font-size: 0.85rem; box-shadow: none;"></button>
                    </div>
                    <div class="modal-body p-4" style="background-color: #FFFFFF !important;">
                        <div class="p-3 mb-3 rounded-3" style="background-color: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; font-size: 0.85rem;">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            El estudiante pasará a estado <strong>Retirado</strong> y su número de lista quedará libre sin renumerar al resto de la sección.
                        </div>
                        <div class="p-3 mb-3 rounded-3" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; font-size: 0.88rem;">
                            <div class="mb-1"><strong>Estudiante:</strong> <span id="retiroNombreEstudiante">—</span></div>
                            <div><strong>N° de Lista:</strong> <span id="retiroNumeroLista">—</span></div>
                        </div>

                        <div class="mb-3">
                            <label for="fecha_retiro" class="form-label fw-semibold text-dark">Fecha de Retiro <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fecha_retiro" name="fecha_retiro" required
                                   style="border: 1px solid #E2E8F0; border-radius: 8px;">
                        </div>

                        <div class="mb-0">
                            <label for="motivo_retiro" class="form-label fw-semibold text-dark">Motivo del Retiro <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="motivo_retiro" name="motivo_retiro" rows="3"
                                      placeholder="Indique el motivo del retiro (mínimo 3 caracteres)..." required
                                      style="border: 1px solid #E2E8F0; border-radius: 8px;"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end gap-2 px-4 py-3" style="background-color: #F8FAFC !important; border-top: 1px solid #E2E8F0 !important;">
                        <button type="button" class="btn btn-light border px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px; color: #475569;">Cancelar</button>
                        <button type="submit" id="btnConfirmarRetiro" class="btn btn-danger px-4 fw-semibold" style="border-radius: 8px;" disabled>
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
