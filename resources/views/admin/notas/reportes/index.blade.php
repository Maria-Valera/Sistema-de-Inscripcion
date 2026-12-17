@extends('adminlte::page')

@section('title', 'Boletines y Sábana de Notas')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-file-pdf"></i></div>
                <div>
                    <h1 class="title-main">
                        {{ $esSoloDocente ? 'Planilla del Docente y Sábana de Notas' : 'Boletines de Calificaciones y Sábana de Notas' }}
                    </h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · {{ $esSoloDocente ? 'Sábana de Notas y Registro Informativo (4 Cortes) de tus cargas académicas' : 'Reportes PDF individuales, por tanda (sección completa) y Sábana de Notas' }}
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
            @if (! $esSoloDocente)
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.reportes_notas.estadistica', ['lapso' => $hastaLapso ?? 1]) }}" class="btn btn-outline-primary">
                        <i class="fas fa-chart-bar me-1"></i> Reporte Estadístico de Promedios
                    </a>
                    <a href="{{ route('admin.reportes_notas.aplazados') }}" class="btn btn-outline-danger">
                        <i class="fas fa-user-times me-1"></i> Reporte de Aplazados
                    </a>
                    <a href="{{ route('admin.reportes_notas.demografica') }}" class="btn btn-outline-info">
                        <i class="fas fa-users me-1"></i> Estadística Demográfica
                    </a>
                    @can('reparaciones.ver')
                        <a href="{{ route('admin.reparaciones.listado_pdf') }}" target="_blank" class="btn btn-outline-warning">
                            <i class="fas fa-redo-alt me-1"></i> Listado Reparación y Pendientes (PDF)
                        </a>
                    @endcan
                    <a href="{{ route('admin.reportes_notas.configuracion.index') }}" class="btn btn-dark" title="Personalizar diseño, hoja, logo, textos y campos de todos los reportes PDF">
                        <i class="fas fa-sliders-h me-1"></i> Configurar Reportes PDF
                    </a>
                    @can('institucion.ver')
                        <a href="{{ route('admin.institucion.index') }}" class="btn btn-outline-secondary" title="Configurar nombre, dirección y teléfono del plantel para los boletines">
                            <i class="fas fa-phone-alt me-1"></i> Teléfono / Datos del Plantel
                        </a>
                    @endcan
                </div>
            @endif
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        @if ($secciones->isEmpty())
            <div class="alert alert-info alert-fluida">
                <i class="fas fa-info-circle"></i>
                <div class="alert-cuerpo">No hay secciones con estudiantes inscritos activos en el año escolar seleccionado.</div>
            </div>
        @else
            <div class="card-modern mb-4">
                <div class="card-body-modern p-3">
                    <form method="GET" action="{{ route('admin.reportes_notas.index') }}" class="d-flex flex-wrap gap-3 align-items-end justify-content-between">
                        <div class="d-flex flex-wrap gap-3 align-items-end">
                            <div style="min-width: 240px;">
                                <label for="filtro_seccion" class="form-label-modern">Año y Sección</label>
                                <select id="filtro_seccion" name="seccion_id" class="form-control-modern" onchange="this.form.submit()">
                                    @foreach ($secciones as $sec)
                                        <option value="{{ $sec->id }}" @selected($seccionSeleccionada?->id === $sec->id)>
                                            {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @if (! $esSoloDocente)
                                <div style="min-width: 240px;">
                                    <label for="filtro_lapso_boletin" class="form-label-modern">Boletín hasta el Lapso (solo cerrados)</label>
                                    <select id="filtro_lapso_boletin" name="lapso" class="form-control-modern" onchange="this.form.submit()" @disabled($lapsosCerrados->isEmpty())>
                                        @forelse ($lapsosCerrados as $lapC)
                                            <option value="{{ $lapC->numero }}" @selected($hastaLapso === (int) $lapC->numero)>
                                                {{ $lapC->nombre }}{{ (int) $lapC->numero === 3 ? ' (Final)' : '' }} · Cerrado
                                            </option>
                                        @empty
                                            <option value="">Sin lapsos cerrados aún</option>
                                        @endforelse
                                    </select>
                                </div>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            @if ($seccionSeleccionada)
                                @if (! $esSoloDocente)
                                    @if ($hastaLapso !== null)
                                        <a href="{{ route('admin.reportes_notas.boletin_seccion', ['seccion' => $seccionSeleccionada->id, 'lapso' => $hastaLapso]) }}"
                                            target="_blank" class="btn btn-primary">
                                            <i class="fas fa-layer-group me-1"></i> Boletines de toda la sección (PDF)
                                        </a>
                                    @else
                                        <span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip"
                                            title="Solo disponible cuando al menos un lapso esté cerrado oficialmente." style="cursor: not-allowed;">
                                            <button type="button" class="btn btn-secondary" disabled style="pointer-events: none;">
                                                <i class="fas fa-lock me-1"></i> Boletines de toda la sección (PDF)
                                            </button>
                                        </span>
                                    @endif
                                @endif
                                <a href="{{ route('admin.reportes_notas.sabana', $seccionSeleccionada) }}"
                                    target="_blank" class="btn btn-danger">
                                    <i class="fas fa-table me-1"></i> Sábana de Notas (PDF)
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if (! $esSoloDocente)
                @if ($lapsosCerrados->isEmpty())
                    <div class="alert alert-warning alert-fluida">
                        <i class="fas fa-lock"></i>
                        <div class="alert-cuerpo">
                            <strong>Boletines bloqueados temporalmente:</strong> todavía no hay ningún lapso cerrado en este año escolar.
                            Cierra el Lapso 1 en <em>Lapsos y Cortes → Cierre de Lapso</em> para habilitar la emisión de boletines oficiales.
                        </div>
                    </div>
                @endif

                <div class="card-modern">
                    <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div class="header-left d-flex align-items-center gap-3">
                            <div class="header-icon"><i class="fas fa-user-graduate"></i></div>
                            <div>
                                <h3 class="mb-0">
                                    Boletín individual y Constancia · {{ $seccionSeleccionada?->grado?->nombre_grado }} {{ $seccionSeleccionada?->nombre }}
                                </h3>
                                <p class="mb-0 text-muted">{{ $estudiantes->count() }} estudiantes activos en la sección</p>
                            </div>
                        </div>
                        <div style="min-width: 260px;">
                            <input type="search" id="buscarEstudianteReporte" class="form-control form-control-sm"
                                placeholder="Buscar estudiante por nombre o cédula...">
                        </div>
                    </div>

                    <div class="card-body-modern">
                        <div class="table-wrapper">
                            <table class="table-modern table-ajustada">
                                <thead>
                                    <tr>
                                        <th style="text-align: center; width: 65px">N°</th>
                                        <th>Cédula</th>
                                        <th>Apellidos y Nombres</th>
                                        <th style="text-align: center; width: 320px">Documentos Individuales (PDF)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($estudiantes as $idx => $insc)
                                        @php
                                            $p = $insc->alumno?->persona;
                                            $ced = $p?->numero_documento ?? '—';
                                            $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->segundo_apellido ?? '') . ', ' . ($p?->primer_nombre ?? '') . ' ' . ($p?->segundo_nombre ?? ''));
                                        @endphp
                                        <tr class="fila-est-rep" data-texto="{{ strtolower($ced . ' ' . $nom) }}">
                                            <td style="text-align: center"><strong>{{ $insc->numero_lista ?? ($idx + 1) }}</strong></td>
                                            <td class="celda-nowrap">{{ $ced }}</td>
                                            <td><strong>{{ $nom }}</strong></td>
                                            <td class="celda-nowrap" style="text-align: center">
                                                <div class="d-inline-flex justify-content-center gap-1 flex-nowrap">
                                                    @if ($hastaLapso !== null)
                                                        <a href="{{ route('admin.reportes_notas.boletin_individual', ['inscripcion' => $insc->id, 'lapso' => $hastaLapso]) }}"
                                                            target="_blank" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-file-pdf me-1"></i> Boletín (L{{ $hastaLapso }})
                                                        </a>
                                                    @else
                                                        <span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip"
                                                            title="Aún no hay lapsos cerrados." style="cursor: not-allowed;">
                                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled style="pointer-events: none;">
                                                                <i class="fas fa-lock me-1"></i> Boletín
                                                            </button>
                                                        </span>
                                                    @endif
                                                    <a href="{{ route('admin.reportes_notas.constancia_estudio', $insc) }}"
                                                        target="_blank" class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-file-alt me-1"></i> Constancia
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                <div class="empty-state">
                                                    <div class="empty-icon"><i class="fas fa-user-slash"></i></div>
                                                    <h4>No hay estudiantes activos en esta sección</h4>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Planilla del Docente (Registro Informativo de los Procesos de Aprendizaje: 4 cortes + definitiva) --}}
            @if ($cargasDocente->isNotEmpty() && $lapsos->isNotEmpty())
                <div class="card-modern mt-4">
                    <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div class="header-left d-flex align-items-center gap-3">
                            <div class="header-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                            <div>
                                <h3 class="mb-0">
                                    Planilla del Docente · {{ $seccionSeleccionada?->grado?->nombre_grado }} {{ $seccionSeleccionada?->nombre }}
                                </h3>
                                <p class="mb-0 text-muted">Registro Informativo (4 Cortes) filtrado por la sección seleccionada arriba</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body-modern">
                        <div class="table-wrapper">
                            <table class="table-modern table-ajustada">
                                <thead>
                                    <tr>
                                        <th>Área / Grupo Estable</th>
                                        <th>Año y Sección</th>
                                        <th>Docente</th>
                                        <th style="text-align: center">Descargar por Lapso</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cargasDocente as $cDoc)
                                        @php
                                            $nomArea = $cDoc->areaFormacion?->nombre_area_formacion
                                                ?? ('[Grupo Estable] ' . ($cDoc->grupoEstable?->nombre_grupo_estable ?? '—'));
                                            $nomSec = $cDoc->gradoSeccion
                                                ? trim(($cDoc->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . ($cDoc->gradoSeccion->seccion?->nombre ?? ''))
                                                : 'Grupo Estable';
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $nomArea }}</strong></td>
                                            <td>{{ $nomSec }}</td>
                                            <td>{{ $cDoc->docente?->nombre_completo ?? '—' }}</td>
                                            <td class="celda-nowrap" style="text-align: center">
                                                <div class="d-inline-flex justify-content-center gap-1 flex-nowrap">
                                                    @foreach ($lapsos as $lap)
                                                        @php
                                                            $estP = $estadosPlanilla["{$cDoc->id}_{$lap->id}"] ?? ['habilitada' => false, 'motivo' => 'Aún no disponible.'];
                                                        @endphp
                                                        @if ($estP['habilitada'])
                                                            <a href="{{ route('admin.reportes_notas.planilla_docente', [$cDoc, $lap]) }}"
                                                                target="_blank" class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-file-pdf me-1"></i> L{{ $lap->numero }}
                                                            </a>
                                                        @else
                                                            <span class="d-inline-block" tabindex="0"
                                                                data-bs-toggle="tooltip" data-bs-placement="top"
                                                                title="{{ $estP['motivo'] }}"
                                                                style="cursor: not-allowed;">
                                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled style="pointer-events: none;">
                                                                    <i class="fas fa-lock me-1"></i> L{{ $lap->numero }}
                                                                </button>
                                                            </span>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buscador = document.getElementById('buscarEstudianteReporte');
            buscador?.addEventListener('input', () => {
                const q = buscador.value.trim().toLowerCase();
                document.querySelectorAll('tr.fila-est-rep').forEach((tr) => {
                    tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                });
            });

            if (window.bootstrap?.Tooltip) {
                document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new window.bootstrap.Tooltip(el));
            }
        });
    </script>
@stop
