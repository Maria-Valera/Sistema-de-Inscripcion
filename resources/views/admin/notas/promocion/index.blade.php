@extends('adminlte::page')

@section('title', 'Promoción Anual')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.9rem; margin-bottom: 1.25rem; }
        .kpi-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1rem 1.15rem; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04); }
        .kpi-label { font-size: 0.76rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-value { font-size: 1.7rem; font-weight: 700; color: #1e293b; margin-top: 0.2rem; }
        .badge-prom { padding: 0.32rem 0.7rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
        .prom-ok { background: #dcfce7; color: #065f46; }
        .prom-rep { background: #fef3c7; color: #92400e; }
        .prom-mp { background: #dbeafe; color: #1e40af; }
        .prom-bad { background: #fee2e2; color: #991b1b; }
        .destino-pill { display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.78rem; font-weight: 700; padding: 0.26rem 0.6rem; border-radius: 8px; }
        .dest-sube { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .dest-repite { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .dest-pend { background: #f8fafc; color: #64748b; border: 1px solid #cbd5e1; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-graduation-cap"></i></div>
                <div>
                    <h1 class="title-main">Gestión de Promoción Anual</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Determinación automática por sección basada en definitivas numéricas, cualitativas, reparaciones y materia pendiente
                        @else
                            No hay un año escolar seleccionado
                        @endif
                    </p>
                </div>
            </div>
            @can('reparaciones.ver')
                <a href="{{ route('admin.reparaciones.index', array_filter(['seccion_id' => $seccionSeleccionada?->id])) }}" class="btn btn-outline-warning">
                    <i class="fas fa-redo-alt me-1"></i> Ir a Reparaciones
                </a>
            @endcan
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')
        @include('admin.lapsos._mensajes')

        @if (! $anio || $secciones->isEmpty())
            <div class="alert alert-info">No hay secciones con estudiantes inscritos activos en el año escolar seleccionado.</div>
        @else
            @php
                $puedeProcesar = auth()->user()->can('promocion_anual.gestionar') && \App\Support\AnioEscolarSeleccionado::esActual();
            @endphp

            {{-- Selector por tanda (Año y Sección) + botón Procesar --}}
            <div class="card-modern mb-4">
                <div class="card-body-modern p-3 d-flex flex-wrap align-items-end justify-content-between gap-3">
                    <form method="GET" action="{{ route('admin.promocion_anual.index') }}" style="min-width: 280px;">
                        <label for="prom_sec" class="form-label-modern">Año y Sección (por tanda):</label>
                        <select id="prom_sec" name="seccion_id" class="form-control-modern w-100" onchange="this.form.submit()">
                            @foreach ($secciones as $sec)
                                <option value="{{ $sec->id }}" @selected($seccionSeleccionada?->id === $sec->id)>
                                    {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if ($puedeProcesar && $seccionSeleccionada)
                        <form method="POST" action="{{ route('admin.promocion_anual.procesar') }}">
                            @csrf
                            <input type="hidden" name="seccion_id" value="{{ $seccionSeleccionada->id }}">
                            <button type="submit" class="btn-primary-modern">
                                <i class="fas fa-cogs me-1"></i>
                                Procesar Promoción · {{ $seccionSeleccionada->grado?->nombre_grado }} {{ $seccionSeleccionada->nombre }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- KPIs --}}
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-label">Promovidos</div>
                    <div class="kpi-value text-success">{{ $kpis['promovidos'] }}</div>
                    <small class="text-muted">Todas las áreas aprobadas</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">En Reparación</div>
                    <div class="kpi-value text-warning">{{ $kpis['en_reparacion'] }}</div>
                    <small class="text-muted">Pendientes por evaluación de reparación</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Promov. c/ Materia Pend.</div>
                    <div class="kpi-value text-primary">{{ $kpis['promovidos_pendiente'] }}</div>
                    <small class="text-muted">1 a {{ $config?->max_areas_pendientes ?? 2 }} áreas pendientes</small>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Reprobados (Repiten)</div>
                    <div class="kpi-value text-danger">{{ $kpis['reprobados'] }}</div>
                    <small class="text-muted">&gt; {{ $config?->max_areas_pendientes ?? 2 }} áreas o MP agotada</small>
                </div>
            </div>

            {{-- Tabla de resultados --}}
            <div class="card-modern">
                <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-user-graduate"></i></div>
                        <div>
                            <h3 class="mb-0">
                                Estatus de Promoción · {{ $seccionSeleccionada?->grado?->nombre_grado }} {{ $seccionSeleccionada?->nombre }}
                            </h3>
                            <p class="mb-0 text-muted">{{ $kpis['total'] }} estudiante(s) procesado(s)</p>
                        </div>
                    </div>
                    <input type="search" id="buscarProm" class="form-control form-control-sm" style="max-width: 260px;" placeholder="Buscar estudiante o estatus...">
                </div>

                <div class="card-body-modern">
                    <div class="table-wrapper">
                        <table class="table-modern table-ajustada">
                            <thead>
                                <tr>
                                    <th>Estudiante</th>
                                    <th style="text-align: center">Promedio</th>
                                    <th style="text-align: center">Numéricas (A / R)</th>
                                    <th style="text-align: center">Cualit. (A / R)</th>
                                    <th style="text-align: center">Estatus Final</th>
                                    <th style="text-align: center">Año Destino</th>
                                    <th style="text-align: center; width: 120px">Detalle</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($promociones as $prom)
                                    @php
                                        $p = $prom->inscripcion?->alumno?->persona;
                                        $nom = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                        $ced = $p?->numero_documento ?? '—';
                                        $cls = match ($prom->estatus) {
                                            'promovido' => 'prom-ok',
                                            'en_reparacion' => 'prom-rep',
                                            'promovido_materia_pendiente' => 'prom-mp',
                                            default => 'prom-bad',
                                        };
                                        $destinoLbl = $prom->etiquetaDestino();
                                        $clsDest = match ($prom->estatus) {
                                            'promovido', 'promovido_materia_pendiente' => 'dest-sube',
                                            'reprobado' => 'dest-repite',
                                            default => 'dest-pend',
                                        };
                                        $icoDest = match ($prom->estatus) {
                                            'promovido', 'promovido_materia_pendiente' => 'fa-arrow-right',
                                            'reprobado' => 'fa-undo-alt',
                                            default => 'fa-clock',
                                        };
                                    @endphp
                                    <tr class="fila-prom" data-texto="{{ strtolower($ced . ' ' . $nom . ' ' . $prom->etiquetaEstatus() . ' ' . $destinoLbl) }}">
                                        <td>
                                            <strong>{{ $nom }}</strong>
                                            <small class="d-block text-muted">C.I.: {{ $ced }}</small>
                                        </td>
                                        <td class="celda-nowrap" style="text-align: center"><strong>{{ number_format((float) $prom->promedio_final, 2, ',', '.') }}</strong></td>
                                        <td class="celda-nowrap" style="text-align: center">
                                            <span class="text-success fw-bold">{{ $prom->areas_aprobadas }}</span> /
                                            <span class="text-danger fw-bold">{{ $prom->areas_reprobadas }}</span>
                                        </td>
                                        <td class="celda-nowrap" style="text-align: center">
                                            <span class="text-success fw-bold">{{ $prom->areas_cualitativas_aprobadas }}</span> /
                                            <span class="text-danger fw-bold">{{ $prom->areas_cualitativas_reprobadas }}</span>
                                        </td>
                                        <td style="text-align: center"><span class="badge-prom {{ $cls }}">{{ $prom->etiquetaEstatus() }}</span></td>
                                        <td style="text-align: center">
                                            <span class="destino-pill {{ $clsDest }}">
                                                <i class="fas {{ $icoDest }}"></i> {{ $destinoLbl }}
                                            </span>
                                        </td>
                                        <td class="celda-nowrap" style="text-align: center">
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-det-prom"
                                                data-bs-toggle="modal" data-bs-target="#modalDetalleProm"
                                                data-est="{{ $nom }} (C.I. {{ $ced }})"
                                                data-estatus="{{ $prom->etiquetaEstatus() }}"
                                                data-destino="{{ $destinoLbl }}"
                                                data-cls-dest="{{ $clsDest }}"
                                                data-cls="{{ $cls }}"
                                                data-prom="{{ number_format((float) $prom->promedio_final, 2, ',', '.') }}"
                                                data-obs="{{ $prom->observacion ?? '—' }}"
                                                data-fecha="{{ $prom->procesado_at?->copy()->timezone('America/Caracas')->format('d/m/Y H:i') ?? '—' }}"
                                                data-areas='@json($prom->detalle_areas_reprobadas ?? [])'>
                                                <i class="fas fa-eye me-1"></i> Detalle
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <div class="empty-icon"><i class="fas fa-graduation-cap"></i></div>
                                                <h4>Promoción aún no procesada para esta sección</h4>
                                                <p>Haz clic en "Procesar Promoción" para calcular automáticamente el estatus final de todos los estudiantes.</p>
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

    {{-- Modal de desglose de promoción --}}
    <div class="modal fade" id="modalDetalleProm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-modern">
                <div class="modal-header-view">
                    <div class="modal-icon-view"><i class="fas fa-graduation-cap"></i></div>
                    <h5 class="modal-title-view">Dictamen de Promoción Anual</h5>
                    <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body-view">
                    <div class="mb-2 d-flex flex-wrap align-items-center gap-2">
                        <span id="detPromBadge" class="badge-prom prom-ok"></span>
                        <span id="detPromDestino" class="destino-pill dest-sube"></span>
                    </div>
                    <p class="mb-1"><strong id="detPromEst">—</strong></p>
                    <p class="small text-muted mb-3">Promedio final: <strong id="detPromVal">—</strong> · Procesado: <span id="detPromFecha">—</span></p>
                    <div class="p-3 rounded mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="small fw-bold text-muted mb-1">Dictamen automático</div>
                        <p class="mb-0" id="detPromObs">—</p>
                    </div>
                    <div id="detPromAreasWrap" class="d-none">
                        <div class="small fw-bold text-danger mb-1">Áreas con observaciones / reprobadas:</div>
                        <ul id="detPromAreasLista" class="small mb-0 ps-3"></ul>
                    </div>
                </div>
                <div class="modal-footer-view">
                    <div class="footer-buttons">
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
            const buscador = document.getElementById('buscarProm');
            buscador?.addEventListener('input', () => {
                const q = buscador.value.trim().toLowerCase();
                document.querySelectorAll('tr.fila-prom').forEach((tr) => {
                    tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                });
            });

            document.querySelectorAll('.btn-det-prom').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const badge = document.getElementById('detPromBadge');
                    badge.textContent = btn.dataset.estatus || '';
                    badge.className = 'badge-prom ' + (btn.dataset.cls || 'prom-ok');
                    const dest = document.getElementById('detPromDestino');
                    dest.textContent = btn.dataset.destino || '';
                    dest.className = 'destino-pill ' + (btn.dataset.clsDest || 'dest-pend');
                    document.getElementById('detPromEst').textContent = btn.dataset.est || '—';
                    document.getElementById('detPromVal').textContent = btn.dataset.prom || '—';
                    document.getElementById('detPromFecha').textContent = btn.dataset.fecha || '—';
                    document.getElementById('detPromObs').textContent = btn.dataset.obs || '—';

                    const areas = JSON.parse(btn.dataset.areas || '[]');
                    const wrap = document.getElementById('detPromAreasWrap');
                    const lista = document.getElementById('detPromAreasLista');
                    lista.innerHTML = '';

                    if (areas.length > 0) {
                        areas.forEach((a) => {
                            const li = document.createElement('li');
                            li.textContent = `${a.area}: previa ${a.nota_previa ?? '—'} · reparación ${a.reparacion ?? '—'} (${a.motivo ?? ''})`;
                            lista.appendChild(li);
                        });
                        wrap.classList.remove('d-none');
                    } else {
                        wrap.classList.add('d-none');
                    }
                });
            });
        });
    </script>
@stop
