@extends('adminlte::page')

@section('title', 'Alertas de Rendimiento')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
        <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .badge-tipo { padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.76rem; font-weight: 600; display: inline-block; }
        .badge-seccion { background: #fee2e2; color: #991b1b; }
        .badge-individual { background: #fef3c7; color: #92400e; }
        .resumen-bar { display: flex; flex-wrap: wrap; gap: 1.25rem; padding: 0.9rem 1.25rem; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 1.25rem; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-exclamation-triangle"></i></div>
                <div>
                    <h1 class="title-main">Alertas de Rendimiento (Solo Consulta)</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            @if ($config)
                                · Alerta grupal: &ge; <strong>{{ rtrim(rtrim(number_format((float) $config->porcentaje_alerta_reprobados, 2, '.', ''), '0'), '.') }}%</strong> reprobados en un corte
                                · Alerta individual: <strong>&ge; 2 cortes</strong> reprobados (&lt; {{ $config->nota_aprobatoria }})
                            @endif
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

      <div class="alert alert-info alert-fluida">
          <i class="fas fa-eye"></i>
          <div class="alert-cuerpo">
              <strong>Pantalla de solo consulta:</strong> las alertas se generan y actualizan automáticamente al cargar las notas de corte; no son editables manualmente.
          </div>
      </div>

        <div class="resumen-bar">
            <div><i class="fas fa-users text-danger me-1"></i> Por sección / corte (&ge; {{ $config ? rtrim(rtrim(number_format((float) $config->porcentaje_alerta_reprobados, 2, '.', ''), '0'), '.') : 30 }}%): <strong>{{ $totalSeccion }}</strong></div>
            <div><i class="fas fa-user-clock text-warning me-1"></i> Individuales (&ge; 2 cortes reprobados): <strong>{{ $totalIndividuales }}</strong></div>
            <div><i class="fas fa-list me-1"></i> Total de alertas: <strong>{{ $alertas->count() }}</strong></div>
        </div>

        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-chart-line"></i></div>
                    <div>
                        <h3 class="mb-0">Alertas detectadas en el año escolar</h3>
                        <p class="mb-0 text-muted">Sección/corte con alto índice de reprobados y estudiantes con 2 o más cortes reprobados</p>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <select id="filtroTipoAlerta" class="form-select form-select-sm" style="width: 220px;">
                        <option value="seccion_corte" selected>Sección / Corte (grupal)</option>
                        <option value="estudiante_cortes">Estudiante (&ge; 2 cortes)</option>
                        <option value="">Todos los tipos</option>
                    </select>
                    <input type="search" id="buscarAlerta" class="form-control form-control-sm" style="min-width: 240px;"
                        placeholder="Buscar por estudiante, docente, área, sección...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern table-ajustada">
                        <thead>
                            <tr>
                                <th style="text-align: center">Tipo</th>
                                <th>Área / Sección</th>
                                <th>Afectado / Alcance</th>
                                <th style="text-align: center">Lapso / Corte</th>
                                <th style="text-align: center">Indicador</th>
                                <th style="text-align: center; width: 170px">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($alertas as $alerta)
                                @php
                                    $carga = $alerta->cargaAcademica;
                                    $area = $carga?->areaFormacion
                                        ? $carga->areaFormacion->nombre_area_formacion . ' · ' . ($carga->gradoSeccion?->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion?->seccion?->nombre ?? '')
                                        : 'Grupo: ' . ($carga?->grupoEstable?->nombre_grupo_estable ?? '—');
                                    $docente = $carga?->docente?->nombre_completo ?? '—';
                                    $esSeccion = $alerta->tipo === \App\Models\AlertaRendimiento::TIPO_SECCION_CORTE;

                                    $personaEst = $alerta->inscripcion?->alumno?->persona;
                                    $afectado = $esSeccion
                                        ? 'Toda la sección'
                                        : trim(($personaEst?->primer_apellido ?? '') . ' ' . ($personaEst?->primer_nombre ?? '')) . ' (' . ($personaEst?->numero_documento ?? '—') . ')';

                                    $periodo = $esSeccion
                                        ? 'Lapso ' . ($alerta->lapso?->numero ?? '?') . ' / Corte ' . ($alerta->corte?->numero ?? '?')
                                        : 'Lapso ' . ($alerta->lapso?->numero ?? '?');

                                    $indicadorTexto = $esSeccion
                                        ? number_format((float) $alerta->porcentaje_reprobados, 2) . '% reprobados'
                                        : $alerta->cortes_reprobados . ' cortes reprobados';
                                    $tipoTexto = $esSeccion ? 'Sección / Corte (grupal)' : 'Estudiante (individual)';
                                    $fechaTexto = $alerta->fecha_alerta?->copy()->timezone('America/Caracas')->format('d/m/Y H:i') ?? '—';
                                @endphp
                                <tr class="fila-alerta"
                                    data-tipo="{{ $alerta->tipo }}"
                                    data-texto="{{ strtolower($area . ' ' . $docente . ' ' . $afectado . ' ' . $periodo . ' ' . ($alerta->detalle ?? '')) }}">
                                    <td style="text-align: center">
                                        @if ($esSeccion)
                                            <span class="badge-tipo badge-seccion">Sección / Corte</span>
                                        @else
                                            <span class="badge-tipo badge-individual">Estudiante</span>
                                        @endif
                                    </td>
                                    <td><strong>{{ $area }}</strong></td>
                                    <td>{{ $afectado }}</td>
                                    <td style="text-align: center"><strong>{{ $periodo }}</strong></td>
                                    <td style="text-align: center">
                                        @if ($esSeccion)
                                            <strong class="text-danger">{{ number_format((float) $alerta->porcentaje_reprobados, 2) }}% reprob.</strong>
                                        @else
                                            <strong class="text-danger">{{ $alerta->cortes_reprobados }} cortes reprob.</strong>
                                        @endif
                                    </td>
                                    <td style="text-align: center">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary btn-ver-alerta"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDetalleAlerta"
                                            data-tipo-label="{{ $tipoTexto }}"
                                            data-es-seccion="{{ $esSeccion ? '1' : '0' }}"
                                            data-area="{{ $area }}"
                                            data-docente="{{ $docente }}"
                                            data-afectado="{{ $afectado }}"
                                            data-periodo="{{ $periodo }}"
                                            data-indicador="{{ $indicadorTexto }}"
                                            data-detalle="{{ $alerta->detalle ?? 'Sin detalle adicional.' }}"
                                            data-fecha="{{ $fechaTexto }}">
                                            <i class="fas fa-eye me-1"></i> Ver más detalles
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-check-circle"></i></div>
                                            <h4>No hay alertas de rendimiento registradas</h4>
                                            <p>Las alertas aparecerán automáticamente si una sección alcanza el umbral de reprobados en un corte o si un estudiante reprueba 2 o más cortes.</p>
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

    {{-- Modal de solo consulta con el detalle completo de la alerta --}}
    <div class="modal fade" id="modalDetalleAlerta" tabindex="-1" aria-labelledby="modalDetalleAlertaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-modern">
                <div class="modal-header-view">
                    <div class="modal-icon-view"><i class="fas fa-exclamation-triangle"></i></div>
                    <h5 class="modal-title-view" id="modalDetalleAlertaLabel">Detalle de Alerta de Rendimiento</h5>
                    <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body-view">
                    <div class="mb-3">
                        <span id="detAlertaTipoBadge" class="badge-tipo badge-seccion"></span>
                    </div>
                    <dl class="row mb-0" style="font-size: 0.92rem;">
                        <dt class="col-sm-4 text-muted">Área / Sección:</dt>
                        <dd class="col-sm-8 fw-bold" id="detAlertaArea">—</dd>

                        <dt class="col-sm-4 text-muted">Docente:</dt>
                        <dd class="col-sm-8" id="detAlertaDocente">—</dd>

                        <dt class="col-sm-4 text-muted">Afectado / Alcance:</dt>
                        <dd class="col-sm-8" id="detAlertaAfectado">—</dd>

                        <dt class="col-sm-4 text-muted">Lapso / Corte:</dt>
                        <dd class="col-sm-8 fw-bold" id="detAlertaPeriodo">—</dd>

                        <dt class="col-sm-4 text-muted">Indicador:</dt>
                        <dd class="col-sm-8 fw-bold text-danger" id="detAlertaIndicador">—</dd>

                        <dt class="col-sm-4 text-muted">Fecha detección:</dt>
                        <dd class="col-sm-8" id="detAlertaFecha">—</dd>
                    </dl>
                    <div class="p-3 mt-2 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="small fw-bold text-muted mb-1"><i class="fas fa-info-circle me-1"></i> Detalle completo</div>
                        <p class="mb-0" id="detAlertaDetalle">—</p>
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
            const buscador = document.getElementById('buscarAlerta');
            const filtroTipo = document.getElementById('filtroTipoAlerta');

            function aplicarFiltros() {
                const q = (buscador?.value || '').trim().toLowerCase();
                const tipo = filtroTipo?.value || '';
                document.querySelectorAll('tr.fila-alerta').forEach((tr) => {
                    const okTexto = tr.dataset.texto.includes(q);
                    const okTipo = !tipo || tr.dataset.tipo === tipo;
                    tr.style.display = okTexto && okTipo ? '' : 'none';
                });
            }

            buscador?.addEventListener('input', aplicarFiltros);
            filtroTipo?.addEventListener('change', aplicarFiltros);
            aplicarFiltros();

            document.querySelectorAll('.btn-ver-alerta').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const badge = document.getElementById('detAlertaTipoBadge');
                    badge.textContent = btn.dataset.tipoLabel || '';
                    badge.className = 'badge-tipo ' + (btn.dataset.esSeccion === '1' ? 'badge-seccion' : 'badge-individual');

                    document.getElementById('detAlertaArea').textContent = btn.dataset.area || '—';
                    document.getElementById('detAlertaDocente').textContent = btn.dataset.docente || '—';
                    document.getElementById('detAlertaAfectado').textContent = btn.dataset.afectado || '—';
                    document.getElementById('detAlertaPeriodo').textContent = btn.dataset.periodo || '—';
                    document.getElementById('detAlertaIndicador').textContent = btn.dataset.indicador || '—';
                    document.getElementById('detAlertaFecha').textContent = btn.dataset.fecha || '—';
                    document.getElementById('detAlertaDetalle').textContent = btn.dataset.detalle || '—';
                });
            });
        });
    </script>
@stop
