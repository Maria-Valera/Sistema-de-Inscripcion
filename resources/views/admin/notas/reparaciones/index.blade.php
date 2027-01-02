@extends('adminlte::page')

@section('title', 'Reparaciones y Áreas de Formación Pendientes')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 0.9rem; margin-bottom: 1.25rem; }
        .kpi-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1rem 1.15rem; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04); }
        .kpi-label { font-size: 0.76rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-value { font-size: 1.7rem; font-weight: 700; color: #1e293b; margin-top: 0.2rem; }
        .filtros-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; align-items: end; }
        @media (max-width: 767px) { .filtros-grid { grid-template-columns: 1fr; } }
        .badge-rep { padding: 0.3rem 0.65rem; border-radius: 999px; font-size: 0.74rem; font-weight: 600; display: inline-block; }
        .rep-conv { background: #fef3c7; color: #92400e; }
        .rep-ok { background: #dcfce7; color: #065f46; }
        .rep-bad { background: #fee2e2; color: #991b1b; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-redo-alt"></i></div>
                <div>
                    <h1 class="title-main">Reparaciones y Áreas de Formación Pendientes</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Convocatoria y calificación de reparaciones + seguimiento de arrastres de años anteriores
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                @can('materia_pendiente.ver')
                    <a href="{{ route('admin.materia_pendiente.index') }}" class="btn btn-outline-primary">
                        <i class="fas fa-book-medical me-1"></i> Gestionar 4 Momentos (Materia Pendiente)
                    </a>
                @endcan
                @if ($anio)
                    <a href="{{ route('admin.reparaciones.listado', array_filter(['seccion_id' => $seccionId, 'area_id' => $areaId])) }}"
                        class="btn btn-outline-danger">
                        <i class="fas fa-filter me-1"></i> Listado con Filtros
                    </a>
                    <a href="{{ route('admin.reparaciones.listado_pdf', array_filter(['seccion_id' => $seccionId, 'area_id' => $areaId])) }}"
                        target="_blank" class="btn btn-danger">
                        <i class="fas fa-file-pdf me-1"></i> Descargar Listado PDF
                    </a>
                @endif
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')
        @include('partials.alerta-cierre-en-proceso')
        @include('admin.lapsos._mensajes')

        @if (! $anio || ! $datosListado)
            <div class="alert alert-info">No hay un año escolar seleccionado.</div>
        @else
            @php
                $reparaciones = $datosListado['reparaciones'];
                $pendientes = $datosListado['pendientes'];
                $repHabilitada = (bool) ($habilitacionRep['habilitado'] ?? false);
                $puedeGestionar = auth()->user()->can('reparaciones.gestionar')
                    && \App\Support\AnioEscolarSeleccionado::esActual()
                    && $repHabilitada;
            @endphp

            @if (! $repHabilitada)
                <div class="alert alert-warning alert-fluida mb-3">
                    <i class="fas fa-lock me-2"></i>
                    <div class="alert-cuerpo">
                        <strong>Módulo de Reparaciones bloqueado (solo consulta):</strong>
                        {{ $habilitacionRep['motivo'] ?? 'Se habilita únicamente después de cerrar el 3er lapso del año escolar activo.' }}
                    </div>
                </div>
            @endif

            {{-- Filtros --}}
            <div class="card-modern mb-3">
                <div class="card-body-modern p-3">
                    <form method="GET" action="{{ route('admin.reparaciones.index') }}" class="filtros-grid">
                        <div>
                            <label for="rep_sec" class="form-label-modern">Filtrar por Año y Sección:</label>
                            <select id="rep_sec" name="seccion_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todas las secciones del año</option>
                                @foreach ($secciones as $sec)
                                    <option value="{{ $sec->id }}" @selected($seccionId === $sec->id)>
                                        {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="rep_area" class="form-label-modern">Filtrar por Área de Formación:</label>
                            <select id="rep_area" name="area_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todas las áreas</option>
                                @foreach ($areas as $a)
                                    <option value="{{ $a->id }}" @selected($areaId === $a->id)>{{ $a->nombre_area_formacion }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            {{-- KPIs --}}
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Convocados a Reparación</div>
                    <div class="kpi-value text-warning">{{ $reparaciones->where('estado', 'convocado')->count() }}</div>
                    <small class="text-muted">Pendientes por evaluar</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Aprobados en Reparación</div>
                    <div class="kpi-value text-success">{{ $reparaciones->where('estado', 'aprobada')->count() }}</div>
                    <small class="text-muted">Nota &ge; {{ $notaAprobatoria }} o literal aprobatorio</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Reprobados / NP</div>
                    <div class="kpi-value text-danger">{{ $reparaciones->whereIn('estado', ['reprobada', 'no_presento'])->count() }}</div>
                    <small class="text-muted">Pasan a criterio de materia pendiente o repitencia</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Áreas Pendientes (Arrastres)</div>
                    <div class="kpi-value text-primary">{{ $pendientes->count() }}</div>
                    <small class="text-muted">De años anteriores (4 momentos)</small>
                </div>
            </div>

            {{-- Barra de acciones de gestión --}}
            @if ($puedeGestionar)
                <div class="card-modern mb-4">
                    <div class="card-body-modern p-3 d-flex flex-wrap align-items-end justify-content-between gap-3">
                        <form method="POST" action="{{ route('admin.reparaciones.convocar') }}" class="d-flex flex-wrap align-items-end gap-2">
                            @csrf
                            <div>
                                <label for="conv_sec" class="form-label-modern mb-1">Detectar automáticamente aplazados al cierre anual por sección:</label>
                                <select id="conv_sec" name="seccion_id" class="form-control-modern" required style="min-width: 240px;">
                                    <option value="">Seleccione sección...</option>
                                    @foreach ($secciones as $sec)
                                        <option value="{{ $sec->id }}" @selected($seccionId === $sec->id)>
                                            {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-warning fw-bold">
                                <i class="fas fa-bolt me-1"></i> Convocar a Reparación
                            </button>
                        </form>

                        <button type="button" class="btn-primary-modern" data-bs-toggle="modal" data-bs-target="#modalReparacion" id="btnNuevaReparacion">
                            <i class="fas fa-plus me-1"></i> Registrar / Calificar Reparación
                        </button>
                    </div>
                </div>
            @endif

            {{-- Tabla 1: Estudiantes en Proceso de Reparación --}}
            <div class="card-modern mb-4">
                <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-clipboard-list"></i></div>
                        <div>
                            <h3 class="mb-0">1. Estudiantes Convocados / Evaluados en Reparación</h3>
                            <p class="mb-0 text-muted">Total: {{ $reparaciones->count() }} registro(s)</p>
                        </div>
                    </div>
                    <input type="search" id="buscarRep" class="form-control form-control-sm" style="max-width: 260px;" placeholder="Buscar estudiante, cédula o área...">
                </div>
                <div class="card-body-modern">
                    <div class="table-wrapper">
                        <table class="table-modern table-ajustada">
                            <thead>
                                <tr>
                                    <th>Estudiante</th>
                                    <th>Sección</th>
                                    <th>Área de Formación</th>
                                    <th style="text-align: center">Def. Previa</th>
                                    <th style="text-align: center">Reparación</th>
                                    <th style="text-align: center">Estado</th>
                                    @if ($puedeGestionar)
                                        <th style="text-align: center; width: 140px">Acciones</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($reparaciones as $rep)
                                    @php
                                        $p = $rep->inscripcion?->alumno?->persona;
                                        $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                        $ced = $p?->numero_documento ?? '—';
                                        $secLbl = trim(($rep->inscripcion?->grado?->nombre_grado ?? '') . ' ' . ($rep->inscripcion?->seccion?->nombre ?? ''));
                                        $prev = $rep->es_cualitativa ? ($rep->literal_previo ?? '—') : ($rep->nota_definitiva_previa !== null ? str_pad((string) $rep->nota_definitiva_previa, 2, '0', STR_PAD_LEFT) : '—');
                                        $resVal = match ($rep->estado) {
                                            'no_presento' => 'NP',
                                            'convocado' => 'Pendiente',
                                            default => $rep->es_cualitativa ? ($rep->literal_reparacion ?? '—') : ($rep->nota_reparacion !== null ? str_pad((string) $rep->nota_reparacion, 2, '0', STR_PAD_LEFT) : '—'),
                                        };
                                        $clsEst = match ($rep->estado) {
                                            'aprobada' => 'rep-ok',
                                            'reprobada', 'no_presento' => 'rep-bad',
                                            default => 'rep-conv',
                                        };
                                    @endphp
                                    <tr class="fila-rep" data-texto="{{ strtolower($ced . ' ' . $nom . ' ' . $secLbl . ' ' . ($rep->areaFormacion?->nombre_area_formacion ?? '')) }}">
                                        <td>
                                            <strong>{{ $nom }}</strong>
                                            <small class="d-block text-muted">C.I.: {{ $ced }}</small>
                                        </td>
                                        <td>{{ $secLbl }}</td>
                                        <td><strong>{{ $rep->areaFormacion?->nombre_area_formacion ?? '—' }}</strong></td>
                                        <td style="text-align: center"><strong class="text-danger">{{ $prev }}</strong></td>
                                        <td style="text-align: center"><strong>{{ $resVal }}</strong></td>
                                        <td style="text-align: center"><span class="badge-rep {{ $clsEst }}">{{ $rep->etiquetaEstado() }}</span></td>
                                        @if ($puedeGestionar)
                                            <td style="text-align: center">
                                                <div class="action-buttons">
                                                    <button type="button" class="action-btn btn-edit btn-calificar-rep"
                                                        data-bs-toggle="modal" data-bs-target="#modalReparacion"
                                                        data-inscripcion-id="{{ $rep->inscripcion_id }}"
                                                        data-area-id="{{ $rep->area_formacion_id }}"
                                                        data-nota="{{ $rep->nota_reparacion ?? '' }}"
                                                        data-literal="{{ $rep->literal_reparacion ?? '' }}"
                                                        data-np="{{ $rep->estado === 'no_presento' ? '1' : '0' }}"
                                                        data-fecha="{{ $rep->fecha_evaluacion?->toDateString() ?? now('America/Caracas')->toDateString() }}"
                                                        data-obs="{{ $rep->observacion ?? '' }}"
                                                        title="Calificar reparación">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    <button type="button" class="action-btn btn-delete btn-eliminar-rep"
                                                        data-bs-toggle="modal" data-bs-target="#modalEliminarRep"
                                                        data-url="{{ route('admin.reparaciones.destroy', $rep) }}"
                                                        data-nombre="{{ $nom }} — {{ $rep->areaFormacion?->nombre_area_formacion ?? 'Área' }}"
                                                        title="Eliminar">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $puedeGestionar ? 7 : 6 }}">
                                            <div class="empty-state">
                                                <div class="empty-icon"><i class="fas fa-check-circle"></i></div>
                                                <h4>Sin convocados a reparación</h4>
                                                <p>Usa el botón "Convocar a Reparación" al cerrar el 3er lapso o registra un caso manualmente.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Tabla 2: Áreas de Formación Pendientes (Arrastres de años anteriores) --}}
            <div class="card-modern">
                <div class="card-header-modern">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-book-medical"></i></div>
                        <div>
                            <h3 class="mb-0">2. Estudiantes con Áreas de Formación Pendientes (Años Anteriores)</h3>
                            <p class="mb-0 text-muted">Arrastres cursados en los {{ $datosListado['max_momentos'] }} momentos pedagógicos</p>
                        </div>
                    </div>
                </div>
                <div class="card-body-modern">
                    <div class="table-wrapper">
                        <table class="table-modern table-ajustada">
                            <thead>
                                <tr>
                                    <th>Estudiante</th>
                                    <th>Grado Actual</th>
                                    <th>Área Pendiente (Origen)</th>
                                    @for ($m = 1; $m <= $datosListado['max_momentos']; $m++)
                                        <th style="text-align: center">{{ $m }}° Mom.</th>
                                    @endfor
                                    <th style="text-align: center">Estatus</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pendientes as $mp)
                                    @php
                                        $p = $mp['inscripcion']?->alumno?->persona;
                                        $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                        $ced = $p?->numero_documento ?? '—';
                                        $estCls = $mp['estado'] === 'Aprobada' ? 'rep-ok' : ($mp['estado'] === 'Reprobada' ? 'rep-bad' : 'rep-conv');
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $nom }}</strong>
                                            <small class="d-block text-muted">C.I.: {{ $ced }}</small>
                                        </td>
                                        <td>{{ $mp['inscripcion']?->grado?->nombre_grado }} {{ $mp['inscripcion']?->seccion?->nombre }}</td>
                                        <td>
                                            <strong>{{ $mp['area'] }}</strong>
                                            <small class="d-block text-muted">Origen: {{ $mp['grado_origen'] }}</small>
                                        </td>
                                        @for ($m = 1; $m <= $datosListado['max_momentos']; $m++)
                                            <td style="text-align: center"><strong>{{ $mp['momentos'][$m] ?? '—' }}</strong></td>
                                        @endfor
                                        <td style="text-align: center"><span class="badge-rep {{ $estCls }}">{{ $mp['estado'] }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ 4 + $datosListado['max_momentos'] }}" class="text-center text-muted py-4">
                                            No hay registros de materias pendientes con los filtros actuales.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Modal para registrar o calificar reparación --}}
    @if ($anio && ($puedeGestionar ?? false))
        <div class="modal fade" id="modalReparacion" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content modal-modern">
                    <div class="modal-header-edit">
                        <div class="modal-icon-edit"><i class="fas fa-redo-alt"></i></div>
                        <h5 class="modal-title-edit">Registrar / Calificar Reparación</h5>
                        <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body-edit" style="max-height: 75vh; overflow-y: auto;">
                        <form action="{{ route('admin.reparaciones.guardar') }}" method="POST">
                            @csrf
                            <div class="filtros-grid mb-3">
                                <div>
                                    <label for="m_rep_insc" class="form-label-modern">Estudiante</label>
                                    <select id="m_rep_insc" name="inscripcion_id" class="form-control-modern w-100" required>
                                        <option value="">Seleccione un estudiante...</option>
                                        @foreach ($inscripciones as $i)
                                            @php $pe = $i->alumno?->persona; @endphp
                                            <option value="{{ $i->id }}">
                                                {{ trim(($pe?->primer_apellido ?? '') . ' ' . ($pe?->primer_nombre ?? '')) }} ({{ $pe?->numero_documento }}) · {{ $i->grado?->nombre_grado }} {{ $i->seccion?->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="m_rep_area" class="form-label-modern">Área de Formación</label>
                                    <select id="m_rep_area" name="area_formacion_id" class="form-control-modern w-100" required>
                                        <option value="">Seleccione el área...</option>
                                        @foreach ($areas as $a)
                                            <option value="{{ $a->id }}">{{ $a->nombre_area_formacion }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="filtros-grid mb-3">
                                <div>
                                    <label for="m_rep_nota" class="form-label-modern">Nota Reparación ({{ $notaMin }}–{{ $notaMax }})</label>
                                    <input type="number" id="m_rep_nota" name="nota_reparacion" class="form-control-modern w-100"
                                        min="{{ $notaMin }}" max="{{ $notaMax }}" step="1" placeholder="Ej: 14">
                                </div>

                                <div>
                                    <label for="m_rep_lit" class="form-label-modern">O Literal (si es cualitativa)</label>
                                    <select id="m_rep_lit" name="literal_reparacion" class="form-control-modern w-100">
                                        <option value="">— No aplica —</option>
                                        @foreach ($escalas as $esc)
                                            <option value="{{ $esc->letra }}">{{ $esc->letra }} ({{ $esc->descripcion }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" id="m_rep_np" name="no_presento" value="1">
                                <label class="form-check-label text-danger fw-bold" for="m_rep_np">
                                    El estudiante NO presentó la evaluación de reparación (NP)
                                </label>
                            </div>

                            <div class="filtros-grid mb-3">
                                <div>
                                    <label for="m_rep_fecha" class="form-label-modern">Fecha de evaluación</label>
                                    <input type="date" id="m_rep_fecha" name="fecha_evaluacion" class="form-control-modern w-100" value="{{ now('America/Caracas')->toDateString() }}">
                                </div>

                                <div>
                                    <label for="m_rep_obs" class="form-label-modern">Observación (opcional)</label>
                                    <input type="text" id="m_rep_obs" name="observacion" class="form-control-modern w-100" maxlength="500" placeholder="Observación opcional...">
                                </div>
                            </div>

                            <div class="modal-footer-edit">
                                <div class="footer-buttons">
                                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" class="btn-modal-edit">Guardar resultado</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

                <div class="modal fade" id="modalEliminarRep" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content modal-modern">
                    <div class="modal-header-delete">
                        <div class="modal-icon-delete"><i class="fas fa-trash-alt"></i></div>
                        <h5 class="modal-title-delete">Eliminar registro de reparación</h5>
                        <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <form id="formEliminarRep" method="POST" action="#">
                        @csrf
                        @method('DELETE')
                        <div class="modal-body-delete">
                            <p class="mb-0">¿Seguro que deseas eliminar la reparación de <strong id="txtEliminarRepNombre">—</strong>?</p>
                        </div>
                        <div class="modal-footer-delete">
                            <div class="footer-buttons">
                                <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn-modal-delete">Sí, eliminar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    @endif
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buscador = document.getElementById('buscarRep');
            buscador?.addEventListener('input', () => {
                const q = buscador.value.trim().toLowerCase();
                document.querySelectorAll('tr.fila-rep').forEach((tr) => {
                    tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                });
            });

            document.getElementById('btnNuevaReparacion')?.addEventListener('click', () => {
                document.getElementById('m_rep_insc').value = '';
                document.getElementById('m_rep_area').value = '';
                document.getElementById('m_rep_nota').value = '';
                document.getElementById('m_rep_lit').value = '';
                document.getElementById('m_rep_np').checked = false;
                document.getElementById('m_rep_obs').value = '';
            });

            document.querySelectorAll('.btn-calificar-rep').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.getElementById('m_rep_insc').value = btn.dataset.inscripcionId || '';
                    document.getElementById('m_rep_area').value = btn.dataset.areaId || '';
                    document.getElementById('m_rep_nota').value = btn.dataset.nota || '';
                    document.getElementById('m_rep_lit').value = btn.dataset.literal || '';
                    document.getElementById('m_rep_np').checked = btn.dataset.np === '1';
                    document.getElementById('m_rep_fecha').value = btn.dataset.fecha || '';
                    document.getElementById('m_rep_obs').value = btn.dataset.obs || '';
                });
            });

                        document.querySelectorAll('.btn-eliminar-rep').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.getElementById('formEliminarRep').action = btn.dataset.url || '#';
                    document.getElementById('txtEliminarRepNombre').textContent = btn.dataset.nombre || '—';
                });
            });
        });
    </script>
@stop
