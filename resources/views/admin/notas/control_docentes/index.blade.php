@extends('adminlte::page')

@section('title', 'Control de Docentes · Notas Pendientes')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 0.9rem; margin-bottom: 1.25rem; }
        .kpi-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1rem 1.15rem; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04); }
        .kpi-label { font-size: 0.76rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-value { font-size: 1.7rem; font-weight: 700; color: #1e293b; margin-top: 0.2rem; }
        .filtros-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0.85rem; align-items: end; }
        @media (max-width: 1199px) { .filtros-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 767px) { .filtros-grid { grid-template-columns: 1fr; } }
        .badge-est { padding: 0.32rem 0.68rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
        .badge-fuera { background: #fee2e2; color: #991b1b; }
        .badge-pend { background: #fef3c7; color: #92400e; }
        .badge-parc { background: #dbeafe; color: #1e40af; }
        .badge-ok { background: #dcfce7; color: #065f46; }
        .barra-wrap { background: #e2e8f0; border-radius: 999px; height: 8px; overflow: hidden; min-width: 80px; }
        .barra-fill { height: 100%; border-radius: 999px; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-user-clock"></i></div>
                <div>
                    <h1 class="title-main">Control de Docentes · Notas Pendientes</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Seguimiento en tiempo real de cargas pendientes o fuera de plazo por sección y área
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')
        @include('partials.alerta-cierre-en-proceso')

        @if (! $anio || ! $datos)
            <div class="alert alert-info">No hay un año escolar seleccionado.</div>
        @else
            {{-- Filtros en tiempo real --}}
            <div class="card-modern mb-3">
                <div class="card-body-modern p-3">
                    <form method="GET" action="{{ route('admin.control_docentes.index') }}" class="filtros-grid">
                        <div>
                            <label for="cd_lapso" class="form-label-modern">Lapso</label>
                            <select id="cd_lapso" name="lapso_id" class="form-control-modern w-100" onchange="document.getElementById('cd_corte').value=''; this.form.submit()">
                                @forelse ($datos['lapsos'] as $lap)
                                    <option value="{{ $lap->id }}" @selected($datos['lapso_seleccionado']?->id === $lap->id)>
                                        {{ $lap->nombre }} ({{ $lap->estado->label() }})
                                    </option>
                                @empty
                                    <option value="">Sin lapsos abiertos/cerrados</option>
                                @endforelse
                            </select>
                        </div>

                        <div>
                            <label for="cd_corte" class="form-label-modern">Corte</label>
                            <select id="cd_corte" name="corte_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todos los cortes del lapso</option>
                                @foreach ($datos['cortes_del_lapso'] as $c)
                                    <option value="{{ $c->id }}" @selected($datos['corte_seleccionado']?->id === $c->id)>
                                        Corte {{ $c->numero }} ({{ $c->estado->label() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="cd_seccion" class="form-label-modern">Año y Sección</label>
                            <select id="cd_seccion" name="seccion_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todas las secciones</option>
                                @foreach ($secciones as $sec)
                                    <option value="{{ $sec->id }}" @selected($seccionId === $sec->id)>
                                        {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="cd_area" class="form-label-modern">Área de Formación</label>
                            <select id="cd_area" name="area_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todas las áreas</option>
                                @foreach ($areas as $a)
                                    <option value="{{ $a->id }}" @selected($areaId === $a->id)>
                                        {{ $a->nombre_area_formacion }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="cd_docente" class="form-label-modern">Docente</label>
                            <select id="cd_docente" name="docente_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todos los docentes</option>
                                @foreach ($docentes as $doc)
                                    <option value="{{ $doc->id }}" @selected($docenteId === $doc->id)>
                                        {{ $doc->nombre_completo }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            {{-- KPIs --}}
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Fuera de Plazo</div>
                    <div class="kpi-value text-danger">{{ $datos['kpis']['fuera_de_plazo'] }}</div>
                    <small class="text-muted">Con notas faltantes tras el límite</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Pendientes / Parciales</div>
                    <div class="kpi-value text-warning">{{ $datos['kpis']['pendientes'] + $datos['kpis']['parciales'] }}</div>
                    <small class="text-muted">{{ $datos['kpis']['pendientes'] }} sin iniciar · {{ $datos['kpis']['parciales'] }} parciales</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Completas</div>
                    <div class="kpi-value text-success">{{ $datos['kpis']['completas'] }}</div>
                    <small class="text-muted">De {{ $datos['kpis']['total'] }} entregas monitoreadas</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Docentes con Pendientes</div>
                    <div class="kpi-value text-primary">{{ $datos['kpis']['docentes_pendientes'] }}</div>
                    <small class="text-muted">Con al menos 1 nota sin cargar</small>
                </div>
            </div>

                        {{-- Alerta oficial de docentes que no cargaron notas al cierre del lapso --}}
            @if (! empty($datos['docentes_alerta_cierre']))
                <div class="card-modern mb-3" style="border: 1px solid #fca5a5;">
                    <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #fef2f2;">
                        <div class="header-left d-flex align-items-center gap-3">
                            <div class="header-icon" style="background: #fee2e2; color: #b91c1c;"><i class="fas fa-bell"></i></div>
                            <div>
                                <h3 class="mb-0 text-danger">
                                    Alerta de Cierre de Lapso: Docentes sin cargar notas ({{ count($datos['docentes_alerta_cierre']) }})
                                </h3>
                                <p class="mb-0 text-muted small">Misma lista generada al cerrar {{ $datos['lapso_seleccionado']?->nombre }} · Usa el teléfono o correo para contactarlos</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body-modern p-3">
                        <div class="table-wrapper">
                            <table class="table-modern table-ajustada">
                                <thead>
                                    <tr>
                                        <th>Docente</th>
                                        <th>Contacto</th>
                                        <th>Área / Sección</th>
                                        <th>Cortes / Notas faltantes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($datos['docentes_alerta_cierre'] as $dp)
                                        <tr>
                                            <td>
                                                <strong>{{ $dp['docente'] ?? '—' }}</strong>
                                                <small class="d-block text-muted">C.I.: {{ $dp['cedula'] ?? '—' }}</small>
                                            </td>
                                            <td>
                                                <div><i class="fas fa-phone text-danger me-1"></i> <strong>{{ $dp['telefono'] ?? 'Sin teléfono' }}</strong></div>
                                                <small class="text-muted">{{ $dp['email'] ?? 'Sin correo' }}</small>
                                            </td>
                                            <td>
                                                <strong>{{ $dp['area'] ?? '—' }}</strong>
                                                <small class="d-block text-muted">{{ $dp['seccion'] ?? '—' }}</small>
                                            </td>
                                            <td>
                                                @foreach ($dp['cortes_faltantes'] ?? [] as $cf)
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle me-1 mb-1">{{ $cf }}</span>
                                                @endforeach
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Avance específico POR CORTE del lapso --}}
            @if (! empty($datos['resumen_cortes']) && $datos['resumen_cortes']->isNotEmpty())
                <div class="card-modern mb-3">
                    <div class="card-body-modern p-3">
                        <div class="fw-bold mb-2" style="color: #1e293b; font-size: 0.92rem;">
                            <i class="fas fa-layer-group text-primary me-1"></i>
                            Avance de carga por corte ({{ $datos['lapso_seleccionado']?->nombre }})
                        </div>
                        <div class="kpi-grid mb-0">
                            @foreach ($datos['resumen_cortes'] as $rc)
                                <div class="kpi-card" style="padding: 0.85rem 1rem;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong style="color: #1e293b;">{{ $rc['nombre'] }}</strong>
                                        <span class="badge bg-light text-dark border">{{ $rc['estado_corte'] }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <div class="barra-wrap flex-grow-1">
                                            <div class="barra-fill" style="width: {{ min(100, $rc['porcentaje']) }}%; background: {{ $rc['pendientes'] === 0 ? '#10b981' : '#f59e0b' }};"></div>
                                        </div>
                                        <small class="fw-bold">{{ number_format($rc['porcentaje'], 0) }}%</small>
                                    </div>
                                    <small class="text-muted d-block">
                                        <strong>{{ $rc['completas'] }}/{{ $rc['total_cargas'] }}</strong> cargas completas
                                        @if ($rc['pendientes'] > 0)
                                            · <span class="text-danger fw-semibold">{{ $rc['pendientes'] }} pendiente(s)</span>
                                        @endif
                                    </small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- Tabla interactiva --}}
            <div class="card-modern">
                <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-tasks"></i></div>
                        <div>
                            <h3 class="mb-0">Estado de entrega por docente, sección y área</h3>
                            <p class="mb-0 text-muted">Ordenado por prioridad (fuera de plazo y pendientes primero)</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <select id="filtroEstadoControl" class="form-select form-select-sm" style="width: 210px;">
                            <option value="solo_pendientes" selected>Pendientes y fuera de plazo</option>
                            <option value="fuera_de_plazo">Solo fuera de plazo</option>
                            <option value="">Mostrar todos (incl. completas)</option>
                            <option value="completa">Solo completas</option>
                        </select>
                        <input type="search" id="buscarControlDoc" class="form-control form-control-sm" style="min-width: 230px;"
                            placeholder="Buscar docente, área o sección...">
                    </div>
                </div>

                <div class="card-body-modern">
                    <div class="table-wrapper">
                        <table class="table-modern table-ajustada">
                            <thead>
                                <tr>
                                    <th>Docente</th>
                                    <th>Área / Sección</th>
                                    <th style="text-align: center">Período</th>
                                    <th style="width: 200px">Avance por corte</th>
                                    <th style="text-align: center">Estado</th>
                                    <th style="text-align: center; width: 150px">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($datos['filas'] as $f)
                                    @php
                                        $badgeClass = match ($f['estado']) {
                                            'fuera_de_plazo' => 'badge-fuera',
                                            'pendiente' => 'badge-pend',
                                            'parcial' => 'badge-parc',
                                            default => 'badge-ok',
                                        };
                                        $badgeLabel = match ($f['estado']) {
                                            'fuera_de_plazo' => 'Fuera de plazo' . ($f['dias_atraso'] > 0 ? " ({$f['dias_atraso']}d)" : ''),
                                            'pendiente' => 'Pendiente',
                                            'parcial' => 'En progreso',
                                            default => 'Completa',
                                        };
                                        $colorBarra = match ($f['estado']) {
                                            'fuera_de_plazo' => '#ef4444',
                                            'pendiente' => '#f59e0b',
                                            'parcial' => '#3b82f6',
                                            default => '#10b981',
                                        };
                                        $urlCarga = $f['es_cualitativa']
                                            ? route('admin.calificaciones.index', ['carga_id' => $f['carga_id'], 'lapso_id' => $f['lapso_id']])
                                            : route('admin.calificaciones.index', ['carga_id' => $f['carga_id'], 'corte_id' => $f['corte_id']]);
                                    @endphp
                                    <tr class="fila-control"
                                        data-estado="{{ $f['estado'] }}"
                                        data-pendientes="{{ $f['pendientes'] }}"
                                        data-texto="{{ strtolower($f['docente'] . ' ' . $f['cedula_docente'] . ' ' . $f['area'] . ' ' . $f['seccion'] . ' ' . $f['periodo_etiqueta']) }}">
                                        <td>
                                            <strong>{{ $f['docente'] }}</strong>
                                            <small class="d-block text-muted">C.I.: {{ $f['cedula_docente'] }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $f['area'] }}</strong>
                                            <small class="d-block text-muted">{{ $f['seccion'] }}</small>
                                        </td>
                                        <td style="text-align: center">
                                            <strong>{{ $f['periodo_etiqueta'] }}</strong>
                                            <small class="d-block text-muted">{{ $f['periodo_estado'] }}</small>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="barra-wrap flex-grow-1">
                                                    <div class="barra-fill" style="width: {{ min(100, $f['porcentaje_avance']) }}%; background: {{ $colorBarra }};"></div>
                                                </div>
                                                <small class="fw-bold">{{ number_format($f['porcentaje_avance'], 0) }}%</small>
                                            </div>
                                            <small class="d-block text-muted">
                                                @if ($f['es_cualitativa'])
                                                    Lapso: {{ $f['cargadas'] }}/{{ $f['esperadas'] }} cargadas
                                                @else
                                                    Cortes completos: <strong>{{ $f['cortes_completos'] ?? 0 }}/{{ $f['cortes_totales'] ?? 1 }}</strong>
                                                    · Corte {{ $f['corte_numero'] }}: {{ $f['cargadas'] }}/{{ $f['esperadas'] }}
                                                @endif
                                            </small>
                                            @if ($f['pendientes'] > 0)
                                                <small class="text-danger">Faltan {{ $f['pendientes'] }} nota(s)</small>
                                            @endif
                                        </td>
                                        <td style="text-align: center">
                                            <span class="badge-est {{ $badgeClass }}">{{ $badgeLabel }}</span>
                                        </td>
                                        <td style="text-align: center">
                                            <button type="button"
                                                class="btn btn-sm btn-outline-primary btn-det-control"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalDetalleControl"
                                                data-docente="{{ $f['docente'] }} (C.I. {{ $f['cedula_docente'] }})"
                                                data-area="{{ $f['area'] }} · {{ $f['seccion'] }}"
                                                data-periodo="{{ $f['periodo_etiqueta'] }} ({{ $f['periodo_estado'] }})"
                                                data-estado-label="{{ $badgeLabel }}"
                                                data-estado-class="{{ $badgeClass }}"
                                                data-avance="{{ $f['cargadas'] }} de {{ $f['esperadas'] }} estudiantes ({{ number_format($f['porcentaje_avance'], 1) }}%) · Faltan {{ $f['pendientes'] }}"
                                                data-limite="{{ $f['fecha_limite'] ? $f['fecha_limite']->format('d/m/Y H:i') : 'Sin fecha límite definida' }}"
                                                data-ultima="{{ $f['ultima_carga'] ? $f['ultima_carga']->format('d/m/Y H:i') : 'Sin registros todavía' }}"
                                                data-url="{{ $urlCarga }}">
                                                <i class="fas fa-eye me-1"></i> Detalle
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <div class="empty-state">
                                                <div class="empty-icon"><i class="fas fa-check-circle"></i></div>
                                                <h4>Sin cargas activas para monitorear</h4>
                                                <p>Verifica que existan lapsos/cortes abiertos o cerrados y cargas académicas con estudiantes activos.</p>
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
    </div>

    {{-- Modal de detalle del seguimiento --}}
    <div class="modal fade" id="modalDetalleControl" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-modern">
                <div class="modal-header-view">
                    <div class="modal-icon-view"><i class="fas fa-user-clock"></i></div>
                    <h5 class="modal-title-view">Detalle de Seguimiento Docente</h5>
                    <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body-view">
                    <div class="mb-3">
                        <span id="detCtrlBadge" class="badge-est badge-pend"></span>
                    </div>
                    <dl class="row mb-0" style="font-size: 0.92rem;">
                        <dt class="col-sm-4 text-muted">Docente:</dt>
                        <dd class="col-sm-8 fw-bold" id="detCtrlDocente">—</dd>

                        <dt class="col-sm-4 text-muted">Área / Sección:</dt>
                        <dd class="col-sm-8" id="detCtrlArea">—</dd>

                        <dt class="col-sm-4 text-muted">Período:</dt>
                        <dd class="col-sm-8" id="detCtrlPeriodo">—</dd>

                        <dt class="col-sm-4 text-muted">Avance de carga:</dt>
                        <dd class="col-sm-8 fw-bold" id="detCtrlAvance">—</dd>

                        <dt class="col-sm-4 text-muted">Fecha límite:</dt>
                        <dd class="col-sm-8" id="detCtrlLimite">—</dd>

                        <dt class="col-sm-4 text-muted">Última carga:</dt>
                        <dd class="col-sm-8" id="detCtrlUltima">—</dd>
                    </dl>
                </div>
                <div class="modal-footer-view">
                    <div class="footer-buttons">
                        <a href="#" id="detCtrlIrCarga" class="btn btn-sm btn-primary">
                            <i class="fas fa-clipboard-check me-1"></i> Ir a Carga de Notas
                        </a>
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buscador = document.getElementById('buscarControlDoc');
            const filtroEst = document.getElementById('filtroEstadoControl');

            function aplicarFiltros() {
                const q = (buscador?.value || '').trim().toLowerCase();
                const est = filtroEst?.value || '';

                document.querySelectorAll('tr.fila-control').forEach((tr) => {
                    const okTxt = tr.dataset.texto.includes(q);
                    let okEst = true;
                    if (est === 'solo_pendientes') {
                        okEst = parseInt(tr.dataset.pendientes || '0', 10) > 0;
                    } else if (est !== '') {
                        okEst = tr.dataset.estado === est;
                    }
                    tr.style.display = okTxt && okEst ? '' : 'none';
                });
            }

            buscador?.addEventListener('input', aplicarFiltros);
            filtroEst?.addEventListener('change', aplicarFiltros);
            aplicarFiltros();

            document.querySelectorAll('.btn-det-control').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const badge = document.getElementById('detCtrlBadge');
                    badge.textContent = btn.dataset.estadoLabel || '';
                    badge.className = 'badge-est ' + (btn.dataset.estadoClass || 'badge-pend');

                    document.getElementById('detCtrlDocente').textContent = btn.dataset.docente || '—';
                    document.getElementById('detCtrlArea').textContent = btn.dataset.area || '—';
                    document.getElementById('detCtrlPeriodo').textContent = btn.dataset.periodo || '—';
                    document.getElementById('detCtrlAvance').textContent = btn.dataset.avance || '—';
                    document.getElementById('detCtrlLimite').textContent = btn.dataset.limite || '—';
                    document.getElementById('detCtrlUltima').textContent = btn.dataset.ultima || '—';
                    document.getElementById('detCtrlIrCarga').href = btn.dataset.url || '#';
                });
            });
        });
    </script>
@stop
