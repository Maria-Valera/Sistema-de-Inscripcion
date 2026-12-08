@extends('adminlte::page')

@section('title', 'Carga de Notas · ' . $evaluacion->nombre)

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <style>
        .mensaje-error { display: block; color: #dc3545; font-size: 0.78rem; margin-top: 3px; }
        .form-control-modern.campo-invalido, .input-nota.campo-invalido { border-color: #dc3545 !important; background: #fff5f5; }
        .input-nota { max-width: 110px; text-align: center; font-weight: 700; margin: 0 auto; }
        .nota-aprobada { color: #065f46; }
        .nota-reprobada { color: #991b1b; }
        .resumen-bar { display: flex; flex-wrap: wrap; gap: 1rem; padding: 0.9rem 1.25rem; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 1.25rem; }
        .resumen-item { font-size: 0.9rem; color: #334155; }
    </style>
@stop

@section('content_header')
    @php
        $carga = $evaluacion->cargaAcademica;
        $etiquetaCarga = $carga->areaFormacion
            ? $carga->areaFormacion->nombre_area_formacion . ' · ' . ($carga->gradoSeccion?->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion?->seccion?->nombre ?? '')
            : 'Grupo: ' . ($carga->grupoEstable?->nombre_grupo_estable ?? 'Sin nombre');
    @endphp
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-clipboard-check"></i></div>
                <div>
                    <h1 class="title-main">{{ $evaluacion->nombre }}</h1>
                    <p class="title-subtitle">
                        {{ $etiquetaCarga }} · {{ $evaluacion->corte->lapso->nombre }} / {{ $evaluacion->corte->nombre }}
                        · Ponderación: <strong>{{ rtrim(rtrim(number_format((float) $evaluacion->ponderacion, 2, '.', ''), '0'), '.') }} pts</strong>
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.evaluaciones.index', ['carga_id' => $carga->id, 'corte_id' => $evaluacion->corte_id]) }}"
                class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver a planificación
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')
        @include('admin.lapsos._mensajes')

        @if (! $puedeEditar)
            <div class="alert alert-secondary">
                <i class="fas fa-lock me-1"></i>
                Modo solo lectura: las notas solo se pueden cargar o modificar cuando el año está activo y el corte está abierto.
            </div>
        @endif

        <div class="resumen-bar">
            <div class="resumen-item"><i class="fas fa-users me-1"></i> Estudiantes activos: <strong>{{ $estudiantes->count() }}</strong></div>
            <div class="resumen-item"><i class="fas fa-check-circle text-success me-1"></i> Aprobados (&ge; {{ $notaAprobatoria }}): <strong id="cntAprobados">0</strong></div>
            <div class="resumen-item"><i class="fas fa-times-circle text-danger me-1"></i> Reprobados (&lt; {{ $notaAprobatoria }}): <strong id="cntReprobados">0</strong></div>
            <div class="resumen-item"><i class="fas fa-hourglass-half text-muted me-1"></i> Sin nota: <strong id="cntSinNota">0</strong></div>
        </div>

        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-list-ol"></i></div>
                    <div>
                        <h3 class="mb-0">Planilla de calificaciones</h3>
                        <p class="mb-0 text-muted">Escala permitida: {{ $notaMin }} a {{ $notaMax }} puntos</p>
                    </div>
                </div>
                <div style="min-width: 260px;">
                    <input type="search" id="buscarEstudiante" class="form-control form-control-sm"
                        placeholder="Buscar estudiante por nombre o cédula...">
                </div>
            </div>

            <div class="card-body-modern">
                @if ($estudiantes->isEmpty())
                    <div class="empty-state">
                        <div class="empty-icon"><i class="fas fa-user-slash"></i></div>
                        <h4>No hay estudiantes activos en esta sección/grupo</h4>
                        <p>Verifica que existan inscripciones activas asignadas a esta sección en el año escolar.</p>
                    </div>
                @else
                    <form action="{{ route('admin.calificaciones.guardar', $evaluacion) }}" method="POST" id="formNotasLote" novalidate>
                        @csrf
                        <div class="table-wrapper">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th style="text-align: center; width: 60px">N°</th>
                                        <th>Cédula</th>
                                        <th>Apellidos y Nombres</th>
                                        <th style="text-align: center; width: 150px">Nota ({{ $notaMin }}–{{ $notaMax }})</th>
                                        <th>Observación</th>
                                        <th style="text-align: center; width: 130px">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($estudiantes as $idx => $inscripcion)
                                        @php
                                            $persona = $inscripcion->alumno?->persona;
                                            $cedula = $persona?->numero_documento ?? '—';
                                            $nombreCompleto = trim(($persona?->primer_apellido ?? '') . ' ' . ($persona?->segundo_apellido ?? '') . ', ' . ($persona?->primer_nombre ?? '') . ' ' . ($persona?->segundo_nombre ?? ''));
                                            $calificacion = $calificaciones->get($inscripcion->id);
                                            $notaInicial = $calificacion ? rtrim(rtrim(number_format((float) $calificacion->nota, 2, '.', ''), '0'), '.') : '';
                                            $notaMostrada = old('_modal') ? $notaInicial : old("notas.{$idx}.nota", $notaInicial);
                                            $obsMostrada = old('_modal') ? ($calificacion?->observacion ?? '') : old("notas.{$idx}.observacion", $calificacion?->observacion ?? '');
                                        @endphp
                                        <tr class="fila-estudiante" data-texto="{{ strtolower($cedula . ' ' . $nombreCompleto) }}">
                                            <td style="text-align: center"><strong>{{ $inscripcion->numero_lista ?? ($idx + 1) }}</strong></td>
                                            <td>{{ $cedula }}</td>
                                            <td>{{ $nombreCompleto }}</td>
                                            <td style="text-align: center">
                                                <input type="hidden" name="notas[{{ $idx }}][inscripcion_id]" value="{{ $inscripcion->id }}">
                                                <input type="number"
                                                    class="form-control form-control-sm input-nota"
                                                    name="notas[{{ $idx }}][nota]"
                                                    min="{{ $notaMin }}"
                                                    max="{{ $notaMax }}"
                                                    step="0.01"
                                                    value="{{ $notaMostrada }}"
                                                    placeholder="—"
                                                    @disabled(! $puedeEditar || ! auth()->user()->can('calificaciones.gestionar'))>
                                                <small class="mensaje-error"></small>
                                            </td>
                                            <td>
                                                <input type="text"
                                                    class="form-control form-control-sm"
                                                    name="notas[{{ $idx }}][observacion]"
                                                    maxlength="500"
                                                    value="{{ $obsMostrada }}"
                                                    placeholder="Observación opcional..."
                                                    @disabled(! $puedeEditar || ! auth()->user()->can('calificaciones.gestionar'))>
                                            </td>
                                            <td style="text-align: center">
                                                <div class="action-buttons">
                                                    @can('calificaciones.gestionar')
                                                        @if ($puedeEditar)
                                                            <button type="button" class="action-btn btn-edit" data-bs-toggle="modal"
                                                                data-bs-target="#notaIndividual{{ $inscripcion->id }}" title="Cargar / editar individual">
                                                                <i class="fas fa-user-edit"></i>
                                                            </button>
                                                        @endif
                                                    @endcan
                                                    <button type="button" class="action-btn btn-view" data-bs-toggle="modal"
                                                        data-bs-target="#historialNota{{ $inscripcion->id }}" title="Ver historial de cambios">
                                                        <i class="fas fa-history"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @can('calificaciones.gestionar')
                            @if ($puedeEditar)
                                <div class="d-flex justify-content-end mt-3">
                                    <button type="submit" class="btn-primary-modern">
                                        <i class="fas fa-save me-1"></i> Guardar notas de la sección
                                    </button>
                                </div>
                            @endif
                        @endcan
                    </form>
                @endif
            </div>
        </div>

        {{-- Modales individuales e historial --}}
        @foreach ($estudiantes as $inscripcion)
            @php
                $persona = $inscripcion->alumno?->persona;
                $nombreCompleto = trim(($persona?->primer_apellido ?? '') . ' ' . ($persona?->segundo_apellido ?? '') . ', ' . ($persona?->primer_nombre ?? '') . ' ' . ($persona?->segundo_nombre ?? ''));
                $calificacion = $calificaciones->get($inscripcion->id);
            @endphp
            @can('calificaciones.gestionar')
                @if ($puedeEditar)
                    @include('admin.notas.calificaciones.modales.individualModal')
                @endif
            @endcan
            @include('admin.notas.calificaciones.modales.historialModal')
        @endforeach
    </div>
@stop

@section('js')
    @include('admin.lapsos._reabrir_modal')
    @include('admin.lapsos._validacion_tiempo_real')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const notaMin = {{ $notaMin }};
            const notaMax = {{ $notaMax }};
            const notaAprob = {{ $notaAprobatoria }};

            // Búsqueda en vivo por cédula o nombre
            const buscador = document.getElementById('buscarEstudiante');
            if (buscador) {
                buscador.addEventListener('input', () => {
                    const q = buscador.value.trim().toLowerCase();
                    document.querySelectorAll('tr.fila-estudiante').forEach((tr) => {
                        tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                    });
                });
            }

            // Validación en tiempo real de planilla por sección + contadores en vivo
            const inputsNota = document.querySelectorAll('.input-nota');

            function validarInput(input) {
                const raw = input.value.trim();
                const aviso = input.parentElement.querySelector('.mensaje-error');
                input.classList.remove('campo-invalido', 'nota-aprobada', 'nota-reprobada');
                if (aviso) aviso.textContent = '';

                if (raw === '') return true;

                const val = parseFloat(raw);
                if (isNaN(val) || val < notaMin || val > notaMax) {
                    input.classList.add('campo-invalido');
                    if (aviso) aviso.textContent = `Debe estar entre ${notaMin} y ${notaMax}.`;
                    return false;
                }

                input.classList.add(val >= notaAprob ? 'nota-aprobada' : 'nota-reprobada');
                return true;
            }

            function actualizarContadores() {
                let aprob = 0, reprob = 0, sin = 0;
                inputsNota.forEach((input) => {
                    const raw = input.value.trim();
                    if (raw === '') { sin++; return; }
                    const val = parseFloat(raw);
                    if (!isNaN(val) && val >= notaMin && val <= notaMax) {
                        if (val >= notaAprob) aprob++; else reprob++;
                    }
                });
                const eA = document.getElementById('cntAprobados');
                const eR = document.getElementById('cntReprobados');
                const eS = document.getElementById('cntSinNota');
                if (eA) eA.textContent = aprob;
                if (eR) eR.textContent = reprob;
                if (eS) eS.textContent = sin;
            }

            inputsNota.forEach((input) => {
                validarInput(input);
                input.addEventListener('input', () => {
                    validarInput(input);
                    actualizarContadores();
                });
            });
            actualizarContadores();

            const formLote = document.getElementById('formNotasLote');
            if (formLote) {
                formLote.addEventListener('submit', (evento) => {
                    let primeroInvalido = null;
                    inputsNota.forEach((input) => {
                        if (!validarInput(input) && !primeroInvalido) primeroInvalido = input;
                    });
                    if (primeroInvalido) {
                        evento.preventDefault();
                        primeroInvalido.focus();
                    }
                });
            }

            // Validación en tiempo real para modales individuales
            document.querySelectorAll('form.form-nota-individual').forEach((form) => {
                ValidacionTiempoReal(form, (f) => {
                    const e = {};
                    const campo = f.querySelector('[name="notas[0][nota]"]');
                    const raw = campo.value.trim();
                    if (raw === '') e['notas[0][nota]'] = 'Debes indicar la nota.';
                    else if (isNaN(raw) || +raw < notaMin || +raw > notaMax) {
                        e['notas[0][nota]'] = `La nota debe estar entre ${notaMin} y ${notaMax}.`;
                    }
                    return e;
                });
            });
        });
    </script>
@stop
