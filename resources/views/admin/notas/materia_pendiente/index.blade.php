@extends('adminlte::page')

@section('title', 'Materia Pendiente (4 Momentos)')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <style>
        .mensaje-error { display: block; color: #dc3545; font-size: 0.8rem; margin-top: 4px; }
        .form-control-modern.campo-invalido { border-color: #dc3545; }
        .nota-pill { display: inline-block; min-width: 38px; padding: 0.2rem 0.5rem; border-radius: 8px; font-weight: 700; font-size: 0.88rem; }
        .nota-ok { background: #d1fae5; color: #065f46; }
        .nota-baja { background: #fee2e2; color: #991b1b; }
        .nota-vacia { color: #94a3b8; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-book-medical"></i></div>
                <div>
                    <h1 class="title-main">Materia Pendiente ({{ $maxMomentos }} Momentos)</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Máximo {{ $maxAreasPendientes }} áreas pendientes por estudiante · Las notas se muestran tal cual en el boletín
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
            @can('materia_pendiente.gestionar')
                @if ($anio && \App\Support\AnioEscolarSeleccionado::esActual())
                    <button type="button" class="btn-primary-modern" data-bs-toggle="modal" data-bs-target="#cargarMateriaPendiente">
                        <i class="fas fa-plus me-1"></i> <span>Cargar momentos</span>
                    </button>
                @endif
            @endcan
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')
        @include('admin.lapsos._mensajes')

        <div class="alert alert-info">
            <i class="fas fa-info-circle me-1"></i>
            Las notas de los <strong>{{ $maxMomentos }} momentos</strong> de materia pendiente
            <strong>no se suman ni se promedian</strong>: se cargan de forma definitiva ({{ $notaMin }}–{{ $notaMax }}) y se reflejan tal cual en el boletín.
        </div>

        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-list-alt"></i></div>
                    <div>
                        <h3 class="mb-0">Estudiantes con materia pendiente</h3>
                        <p class="mb-0 text-muted">{{ $filas->count() }} registros de áreas pendientes</p>
                    </div>
                </div>
                <div style="min-width: 260px;">
                    <input type="search" id="buscarPendiente" class="form-control form-control-sm"
                        placeholder="Buscar por estudiante, cédula o área...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Cédula</th>
                                <th>Área Pendiente</th>
                                @for ($m = 1; $m <= $maxMomentos; $m++)
                                    <th style="text-align: center">{{ $m }}° Mom.</th>
                                @endfor
                                <th style="text-align: center; width: 110px">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($filas as $idx => $fila)
                                @php
                                    $p = $fila['inscripcion']?->alumno?->persona;
                                    $est = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                    $ced = $p?->numero_documento ?? '—';
                                    $areaNom = $fila['area']?->nombre_area_formacion ?? '—';
                                @endphp
                                <tr class="fila-pendiente" data-texto="{{ strtolower($est . ' ' . $ced . ' ' . $areaNom) }}">
                                    <td><strong>{{ $est }}</strong></td>
                                    <td>{{ $ced }}</td>
                                    <td>{{ $areaNom }}</td>
                                    @for ($m = 1; $m <= $maxMomentos; $m++)
                                        @php $reg = $fila['momentos'][$m] ?? null; @endphp
                                        <td style="text-align: center">
                                            @if ($reg)
                                                <span class="nota-pill {{ $reg->nota >= $notaAprobatoria ? 'nota-ok' : 'nota-baja' }}">
                                                    {{ str_pad((string) $reg->nota, 2, '0', STR_PAD_LEFT) }}
                                                </span>
                                            @else
                                                <span class="nota-vacia">—</span>
                                            @endif
                                        </td>
                                    @endfor
                                    <td style="text-align: center">
                                        @can('materia_pendiente.gestionar')
                                            @if (\App\Support\AnioEscolarSeleccionado::esActual())
                                                <button class="action-btn btn-edit" data-bs-toggle="modal"
                                                    data-bs-target="#editarPendiente{{ $idx }}" title="Editar momentos">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 4 + $maxMomentos }}">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-book-medical"></i></div>
                                            <h4>No hay notas de materia pendiente cargadas</h4>
                                            <p>Usa el botón "Cargar momentos" para registrar las notas de un estudiante.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @can('materia_pendiente.gestionar')
                @if ($anio && \App\Support\AnioEscolarSeleccionado::esActual())
                    @include('admin.notas.materia_pendiente.modales.cargarModal', ['modalId' => 'cargarMateriaPendiente', 'fila' => null])
                    @foreach ($filas as $idx => $fila)
                        @include('admin.notas.materia_pendiente.modales.cargarModal', ['modalId' => 'editarPendiente' . $idx, 'fila' => $fila])
                    @endforeach
                @endif
            @endcan
        </div>
    </div>
@stop

@section('js')
    @include('admin.lapsos._reabrir_modal')
    @include('admin.lapsos._validacion_tiempo_real')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const notaMin = {{ $notaMin }};
            const notaMax = {{ $notaMax }};
            const maxMomentos = {{ $maxMomentos }};

            const buscador = document.getElementById('buscarPendiente');
            if (buscador) {
                buscador.addEventListener('input', () => {
                    const q = buscador.value.trim().toLowerCase();
                    document.querySelectorAll('tr.fila-pendiente').forEach((tr) => {
                        tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                    });
                });
            }

            document.querySelectorAll('form.form-materia-pendiente').forEach((form) => {
                ValidacionTiempoReal(form, (f) => {
                    const e = {};
                    const insc = f.querySelector('[name="inscripcion_id"]');
                    const area = f.querySelector('[name="area_formacion_id"]');
                    if (insc && insc.tagName === 'SELECT' && !insc.value) e.inscripcion_id = 'Debes seleccionar un estudiante.';
                    if (area && area.tagName === 'SELECT' && !area.value) e.area_formacion_id = 'Debes seleccionar el área pendiente.';

                    let algunoLleno = false;
                    for (let m = 1; m <= maxMomentos; m++) {
                        const campo = f.querySelector(`[name="momentos[${m}]"]`);
                        if (!campo) continue;
                        const raw = campo.value.trim();
                        if (raw === '') continue;
                        algunoLleno = true;
                        if (!/^\d+$/.test(raw)) {
                            e[`momentos[${m}]`] = 'Debe ser un entero.';
                        } else if (+raw < notaMin || +raw > notaMax) {
                            e[`momentos[${m}]`] = `Entre ${notaMin} y ${notaMax}.`;
                        }
                    }

                    if (!algunoLleno) {
                        e['momentos[1]'] = 'Ingresa al menos la nota de un momento.';
                    }

                    return e;
                });
            });
        });
    </script>
@stop
