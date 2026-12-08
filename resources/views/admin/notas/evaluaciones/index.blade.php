@extends('adminlte::page')

@section('title', 'Planificación de Evaluaciones')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <style>
        .mensaje-error { display: block; color: #dc3545; font-size: 0.8rem; margin-top: 4px; }
        .form-control-modern.campo-invalido { border-color: #dc3545; }
        .resumen-puntos { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-weight: 600; }
        .resumen-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .resumen-pendiente { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .resumen-alerta { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .resumen-puntos .cifra { font-size: 1.5rem; font-weight: 800; white-space: nowrap; }
        .badge-estado { padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.78rem; font-weight: 600; }
        .badge-planificado, .badge-planificacion { background: #e5e7eb; color: #374151; }
        .badge-abierto, .badge-en_carga { background: #d1fae5; color: #065f46; }
        .badge-entregada { background: #dbeafe; color: #1e40af; }
        .badge-cerrado, .badge-cerrada { background: #fee2e2; color: #991b1b; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-tasks"></i></div>
                <div>
                    <h1 class="title-main">Planificación de Evaluaciones</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
            @can('evaluaciones.gestionar')
                @if ($puedeEditar && $restante > 0)
                    <button type="button" class="btn-primary-modern" data-bs-toggle="modal" data-bs-target="#crearEvaluacion">
                        <i class="fas fa-plus me-1"></i> <span>Nueva evaluación</span>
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

        @if ($cargas->isEmpty())
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-1"></i>
                No hay cargas académicas activas disponibles para tu usuario en el año escolar seleccionado.
            </div>
        @elseif ($cortes->isEmpty())
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-1"></i>
                No hay cortes registrados para este año escolar.
            </div>
        @else
            {{-- Selector de carga y corte --}}
            <div class="card-modern mb-3">
                <div class="card-body-modern">
                    <form method="GET" action="{{ route('admin.evaluaciones.index') }}" class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label for="filtro_carga" class="form-label-modern">Carga académica</label>
                            <select id="filtro_carga" name="carga_id" class="form-control-modern" onchange="this.form.submit()">
                                @foreach ($cargas as $carga)
                                    @php
                                        $etiqueta = $carga->areaFormacion
                                            ? $carga->areaFormacion->nombre_area_formacion . ' · ' . ($carga->gradoSeccion?->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion?->seccion?->nombre ?? '')
                                            : 'Grupo: ' . ($carga->grupoEstable?->nombre_grupo_estable ?? 'Sin nombre');
                                    @endphp
                                    <option value="{{ $carga->id }}" @selected($cargaSeleccionada?->id === $carga->id)>
                                        {{ $etiqueta }} — {{ $carga->docente?->nombre_completo }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="filtro_corte" class="form-label-modern">Lapso y Corte</label>
                            <select id="filtro_corte" name="corte_id" class="form-control-modern" onchange="this.form.submit()">
                                @foreach ($cortes as $corte)
                                    <option value="{{ $corte->id }}" @selected($corteSeleccionado?->id === $corte->id)>
                                        {{ $corte->lapso->nombre }} · {{ $corte->nombre }} ({{ $corte->estado->label() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-primary w-100">
                                <i class="fas fa-filter me-1"></i> Ver
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @if ($cargaSeleccionada && $corteSeleccionado)
                @php
                    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
                @endphp

                {{-- Resumen de ponderación (20 pts exactos) --}}
                <div class="resumen-puntos {{ $planCompleto ? 'resumen-ok' : 'resumen-pendiente' }}">
                    <div class="d-flex align-items-center gap-3">
                        <span class="cifra">{{ $fmt($sumaPonderacion) }} / 20 pts</span>
                        <div>
                            @if ($planCompleto)
                                <i class="fas fa-check-circle"></i> Planificación completa (suma exactamente 20 puntos).
                            @else
                                <i class="fas fa-exclamation-triangle"></i> Faltan <strong>{{ $fmt($restante) }} pts</strong> para completar los 20 puntos del corte.
                            @endif
                            <div class="small mt-1">
                                Corte: <span class="badge-estado badge-{{ $corteSeleccionado->estado->value }}">{{ $corteSeleccionado->estado->label() }}</span>
                                @if ($cargaLapso)
                                    · Estado de carga en lapso: <span class="badge-estado badge-{{ $cargaLapso->estado->value }}">{{ $cargaLapso->estado->label() }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @can('evaluaciones.gestionar')
                        @if ($puedeEditar)
                            <form action="{{ route('admin.evaluaciones.confirmar', [$cargaSeleccionada, $corteSeleccionado]) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn-primary-modern" @disabled(! $planCompleto)>
                                    <i class="fas fa-check-double me-1"></i> Confirmar planificación (20 pts)
                                </button>
                            </form>
                        @endif
                    @endcan
                </div>

                @if ($corteSeleccionado->estado !== \App\Enums\EstadoCorte::Abierto)
                    <div class="alert alert-secondary">
                        <i class="fas fa-lock me-1"></i>
                        Este corte está en estado <strong>{{ $corteSeleccionado->estado->label() }}</strong>: solo se permite planificar en cortes abiertos.
                    </div>
                @endif

                <div class="card-modern">
                    <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div class="header-left d-flex align-items-center gap-3">
                            <div class="header-icon"><i class="fas fa-list-ul"></i></div>
                            <div>
                                <h3 class="mb-0">Evaluaciones del corte</h3>
                                <p class="mb-0 text-muted">{{ $evaluaciones->count() }} evaluaciones activas</p>
                            </div>
                        </div>
                        <div style="min-width: 250px;">
                            <input type="search" id="buscarEvaluacion" class="form-control form-control-sm"
                                placeholder="Buscar evaluación por nombre o fecha...">
                        </div>
                    </div>

                    <div class="card-body-modern">
                        <div class="table-wrapper">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Evaluación</th>
                                        <th>Descripción</th>
                                        <th style="text-align: center">Fecha</th>
                                        <th style="text-align: center">Ponderación</th>
                                        <th style="text-align: center">Notas cargadas</th>
                                        <th style="text-align: center; width: 150px">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($evaluaciones as $evaluacion)
                                        <tr class="fila-evaluacion" data-texto="{{ strtolower($evaluacion->nombre . ' ' . ($evaluacion->descripcion ?? '') . ' ' . $evaluacion->fecha_evaluacion->format('d/m/Y')) }}">
                                            <td><strong>{{ $evaluacion->nombre }}</strong></td>
                                            <td>{{ $evaluacion->descripcion ?: '—' }}</td>
                                            <td style="text-align: center">@fecha($evaluacion->fecha_evaluacion)</td>
                                            <td style="text-align: center"><strong>{{ $fmt($evaluacion->ponderacion) }} pts</strong></td>
                                            <td style="text-align: center">{{ $evaluacion->calificaciones_count }}</td>
                                            <td style="text-align: center">
                                                <div class="action-buttons">
                                                    @can('calificaciones.ver')
                                                        <a href="{{ route('admin.calificaciones.index', $evaluacion) }}"
                                                            class="action-btn btn-view" title="Cargar / ver notas">
                                                            <i class="fas fa-clipboard-check"></i>
                                                        </a>
                                                    @endcan
                                                    @can('evaluaciones.gestionar')
                                                        @if ($puedeEditar)
                                                            <button class="action-btn btn-edit" data-bs-toggle="modal"
                                                                data-bs-target="#editarEvaluacion{{ $evaluacion->id }}" title="Editar">
                                                                <i class="fas fa-pen"></i>
                                                            </button>
                                                            @if ($evaluacion->calificaciones_count === 0)
                                                                <button class="action-btn btn-delete" data-bs-toggle="modal"
                                                                    data-bs-target="#eliminarEvaluacion{{ $evaluacion->id }}" title="Eliminar">
                                                                    <i class="fas fa-trash-alt"></i>
                                                                </button>
                                                            @endif
                                                        @endif
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">
                                                <div class="empty-state">
                                                    <div class="empty-icon"><i class="fas fa-tasks"></i></div>
                                                    <h4>Sin evaluaciones planificadas</h4>
                                                    <p>Agrega evaluaciones hasta sumar exactamente 20 puntos.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @can('evaluaciones.gestionar')
                        @if ($puedeEditar)
                            @include('admin.notas.evaluaciones.modales.createModal')
                            @foreach ($evaluaciones as $evaluacion)
                                @include('admin.notas.evaluaciones.modales.editModal')
                                @if ($evaluacion->calificaciones_count === 0)
                                    @include('admin.notas.evaluaciones.modales.deleteModal')
                                @endif
                            @endforeach
                        @endif
                    @endcan
                </div>
            @endif
        @endif
    </div>
@stop

@section('js')
    @include('admin.lapsos._reabrir_modal')
    @include('admin.lapsos._validacion_tiempo_real')

    @if ($cargaSeleccionada && $corteSeleccionado)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                // Búsqueda en vivo de evaluaciones
                const buscador = document.getElementById('buscarEvaluacion');
                if (buscador) {
                    buscador.addEventListener('input', () => {
                        const q = buscador.value.trim().toLowerCase();
                        document.querySelectorAll('tr.fila-evaluacion').forEach((tr) => {
                            tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                        });
                    });
                }

                const sumaActual = {{ (float) $sumaPonderacion }};
                const rangoCorte = {
                    inicio: @json(($corteSeleccionado->fecha_inicio ?? $corteSeleccionado->lapso->fecha_inicio)?->toDateString()),
                    fin: @json(($corteSeleccionado->fecha_fin ?? $corteSeleccionado->lapso->fecha_fin)?->toDateString()),
                };

                document.querySelectorAll('form.form-evaluacion').forEach((form) => {
                    ValidacionTiempoReal(form, (f) => {
                        const valor = (campo) => f.querySelector(`[name="${campo}"]`).value.trim();
                        const pondPropia = parseFloat(f.dataset.ponderacionActual || '0');
                        const disponible = Math.round((20 - (sumaActual - pondPropia)) * 100) / 100;
                        const e = {};

                        if (valor('nombre') === '') e.nombre = 'Debes indicar el nombre de la evaluación.';

                        const pond = valor('ponderacion');
                        if (pond === '') e.ponderacion = 'Debes indicar la ponderación.';
                        else if (isNaN(pond)) e.ponderacion = 'La ponderación debe ser un número.';
                        else if (+pond <= 0) e.ponderacion = 'La ponderación debe ser mayor que 0.';
                        else if (+pond - disponible > 0.001) {
                            e.ponderacion = `La suma no puede pasar de 20 puntos (disponibles: ${numeroLegible(disponible)} pts).`;
                        }

                        const fecha = valor('fecha_evaluacion');
                        if (!fecha) e.fecha_evaluacion = 'Debes indicar la fecha de la evaluación.';
                        else if (rangoCorte.inicio && fecha < rangoCorte.inicio) {
                            e.fecha_evaluacion = `La fecha no puede ser anterior al inicio del corte (${fechaLegible(rangoCorte.inicio)}).`;
                        } else if (rangoCorte.fin && fecha > rangoCorte.fin) {
                            e.fecha_evaluacion = `La fecha no puede ser posterior al fin del corte (${fechaLegible(rangoCorte.fin)}).`;
                        }

                        return e;
                    });
                });
            });
        </script>
    @endif
@stop
