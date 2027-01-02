@extends('adminlte::page')

@section('title', 'Eventos Anuales y Feriados')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .hero-anuales {
            background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important;
            border-radius: 14px !important;
            padding: 1.25rem 1.5rem !important;
            margin-bottom: 1.25rem !important;
            color: #ffffff !important;
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25) !important;
        }
        .hero-anuales .icon-wrapper {
            width: 48px; height: 48px; border-radius: 12px;
            background: rgba(255, 255, 255, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            display: inline-flex; align-items: center; justify-content: center;
            color: #ffffff !important; font-size: 1.25rem;
        }
        .hero-anuales .title-main { color: #ffffff !important; font-size: 1.4rem !important; font-weight: 700 !important; margin: 0 !important; }
        .hero-anuales .title-subtitle { color: rgba(255, 255, 255, 0.88) !important; font-size: 0.88rem !important; margin: 0.2rem 0 0 0 !important; }
        .btn-hero-light {
            display: inline-flex; align-items: center; gap: 0.45rem;
            background: #ffffff; color: #4338ca; border: 1px solid #ffffff;
            padding: 0.5rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.88rem;
            text-decoration: none !important;
        }
        .btn-hero-light:hover { background: #eef2ff; color: #312e81; }
        .color-dot { display: inline-block; width: 12px; height: 12px; border-radius: 50%; border: 1px solid rgba(0,0,0,0.18); vertical-align: middle; margin-right: 5px; }
        .badge-ev { padding: 0.28rem 0.65rem; border-radius: 999px; font-size: 0.74rem; font-weight: 600; display: inline-block; }
        .ev-nolab { background: #fee2e2; color: #991b1b; }
        .ev-lab { background: #dbeafe; color: #1e40af; }
        .ev-ofic { background: #ede9fe; color: #5b21b6; }
        .ev-pers { background: #ecfdf5; color: #065f46; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-anuales">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="icon-wrapper"><i class="fas fa-sync-alt"></i></div>
                <div>
                    <h1 class="title-main">Eventos Anuales y Feriados Configurables</h1>
                    <p class="title-subtitle">
                        Catálogo recurrente global · Sincronizado con <strong>{{ $totalCalendarios }}</strong> calendario(s) escolar(es) y el Cronograma PDF
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.calendario_academico.index') }}" class="btn btn-sm btn-outline-light">
                    <i class="fas fa-arrow-left me-1"></i> Volver a Calendarios
                </a>
                @can('calendario_academico.gestionar')
                    <form action="{{ route('admin.calendario_academico.eventos_anuales.restaurar') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light" title="Recuperar feriados nacionales faltantes">
                            <i class="fas fa-undo me-1"></i> Restaurar feriados oficiales
                        </button>
                    </form>
                    <button type="button" class="btn-hero-light" id="btnNuevoEventoAnual"
                        data-bs-toggle="modal" data-bs-target="#modalEventoAnual">
                        <i class="fas fa-plus"></i> <span>Nuevo evento anual</span>
                    </button>
                @endcan
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('admin.lapsos._mensajes')

        {{-- Diferenciación clara respecto a los eventos puntuales de un solo año --}}
        <div class="alert alert-info alert-fluida mb-3" style="border-left: 5px solid #4f46e5;">
            <i class="fas fa-info-circle me-2 text-primary"></i>
            <div class="alert-cuerpo">
                <strong>¿En qué se diferencia este módulo del Calendario de cada año?</strong>
                Todo lo que configures aquí (feriados nacionales, efemérides o fechas institucionales recurrentes) <strong>se repite automáticamente cada año escolar</strong> y se actualiza de inmediato en <strong>todos los calendarios (pasados, activos y futuros)</strong> y en el <strong>Cronograma de Actividades PDF</strong>.
                Si necesitas un evento puntual solo para un año escolar, créalo entrando directamente a ese calendario.
            </div>
        </div>

        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-calendar-day"></i></div>
                    <div>
                        <h3 class="mb-0">Catálogo de eventos anuales ({{ $eventos->count() }})</h3>
                        <p class="mb-0 text-muted">
                            {{ $eventos->where('activo', true)->count() }} activo(s) ·
                            {{ $eventos->where('es_predeterminado', true)->count() }} feriado(s) oficial(es) ·
                            {{ $eventos->where('es_predeterminado', false)->count() }} personalizado(s)
                        </p>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <select id="filtroTipoAnual" class="form-select form-select-sm" style="width: 195px;">
                        <option value="">Todos los eventos</option>
                        <option value="oficial">Solo feriados oficiales</option>
                        <option value="personalizado">Solo personalizados</option>
                        <option value="inactivo">Solo inactivos</option>
                    </select>
                    <input type="search" id="buscarAnual" class="form-control form-control-sm" style="min-width: 230px;"
                        placeholder="Buscar por nombre, fecha o programación...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern table-ajustada">
                        <thead>
                            <tr>
                                <th>Evento / Feriado</th>
                                <th style="text-align: center">Fecha Anual</th>
                                <th style="text-align: center">Categoría</th>
                                <th>Programación (Cronograma PDF)</th>
                                <th style="text-align: center">Estado</th>
                                @can('calendario_academico.gestionar')
                                    <th style="text-align: center; width: 130px">Acciones</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($eventos as $ev)
                                @php
                                    $colorHex = $ev->colorEfectivo()->hex();
                                    $esNoLab = $ev->categoria === \App\Enums\CategoriaDia::NoLaborable;
                                    $alcance = match (true) {
                                        $ev->aplica_personal && $ev->aplica_estudiantes => 'Personal y Estudiantes',
                                        $ev->aplica_personal => 'Solo Personal',
                                        $ev->aplica_estudiantes => 'Solo Estudiantes',
                                        default => 'Informativo',
                                    };
                                @endphp
                                <tr class="fila-ev-anual"
                                    data-oficial="{{ $ev->es_predeterminado ? '1' : '0' }}"
                                    data-activo="{{ $ev->activo ? '1' : '0' }}"
                                    data-texto="{{ strtolower($ev->nombre . ' ' . $ev->etiquetaFecha() . ' ' . ($ev->programacion ?? '')) }}">
                                    <td>
                                        <span class="color-dot" style="background: {{ $colorHex }};"></span>
                                        <strong>{{ $ev->nombre }}</strong>
                                        <div class="small mt-1">
                                            <span class="badge-ev {{ $ev->es_predeterminado ? 'ev-ofic' : 'ev-pers' }}">
                                                {{ $ev->es_predeterminado ? 'Feriado Oficial' : 'Personalizado' }}
                                            </span>
                                            @if ($ev->es_efemeride)
                                                <span class="badge bg-info text-dark ms-1">Efeméride</span>
                                            @endif
                                            <span class="text-muted ms-1">{{ $alcance }}</span>
                                        </div>
                                    </td>
                                    <td class="celda-nowrap" style="text-align: center">
                                        <strong>{{ $ev->etiquetaFecha() }}</strong>
                                    </td>
                                    <td style="text-align: center">
                                        <span class="badge-ev {{ $esNoLab ? 'ev-nolab' : 'ev-lab' }}">
                                            {{ $ev->categoria->label() }}
                                        </span>
                                    </td>
                                    <td>{{ $ev->programacion ?: '—' }}</td>
                                    <td style="text-align: center">
                                        @if ($ev->activo)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    @can('calendario_academico.gestionar')
                                        <td style="text-align: center">
                                            <div class="action-buttons">
                                                <button type="button" class="action-btn btn-edit btn-editar-anual"
                                                    data-bs-toggle="modal" data-bs-target="#modalEventoAnual"
                                                    data-url="{{ route('admin.calendario_academico.eventos_anuales.update', $ev) }}"
                                                    data-nombre="{{ $ev->nombre }}"
                                                    data-es-movil="{{ $ev->es_movil ? '1' : '0' }}"
                                                    data-clave-movil="{{ $ev->clave_movil ?? '' }}"
                                                    data-mes="{{ $ev->mes ?? 1 }}"
                                                    data-dia="{{ $ev->dia ?? 1 }}"
                                                    data-categoria="{{ $ev->categoria->value }}"
                                                    data-efemeride="{{ $ev->es_efemeride ? '1' : '0' }}"
                                                    data-personal="{{ $ev->aplica_personal ? '1' : '0' }}"
                                                    data-estudiantes="{{ $ev->aplica_estudiantes ? '1' : '0' }}"
                                                    data-color="{{ $ev->color?->value ?? '' }}"
                                                    data-programacion="{{ $ev->programacion ?? '' }}"
                                                    data-activo="{{ $ev->activo ? '1' : '0' }}"
                                                    title="Editar y sincronizar">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button type="button" class="action-btn btn-delete btn-eliminar-anual"
                                                    data-bs-toggle="modal" data-bs-target="#modalEliminarAnual"
                                                    data-url="{{ route('admin.calendario_academico.eventos_anuales.destroy', $ev) }}"
                                                    data-nombre="{{ $ev->nombre }}"
                                                    title="Eliminar de todos los calendarios">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    @endcan
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No hay eventos anuales configurados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @can('calendario_academico.gestionar')
        {{-- Modal Crear / Editar Evento Anual --}}
        <div class="modal fade" id="modalEventoAnual" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content modal-modern">
                    <div class="modal-header-create">
                        <div class="modal-icon-create"><i class="fas fa-calendar-plus"></i></div>
                        <h5 class="modal-title-create" id="tituloModalAnual">Nuevo Evento Anual</h5>
                        <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <form id="formEventoAnual" method="POST" action="{{ route('admin.calendario_academico.eventos_anuales.store') }}">
                        @csrf
                        <input type="hidden" name="_method" id="methodEventoAnual" value="POST">
                        <div class="modal-body-create" style="max-height: 75vh; overflow-y: auto;">
                            <div class="form-group-modern mb-3">
                                <label for="ev_nombre" class="form-label-modern">Nombre del evento / feriado *</label>
                                <input type="text" id="ev_nombre" name="nombre" class="form-control-modern" maxlength="160"
                                    placeholder="Ej: Día del Maestro / Semana Aniversario" required>
                            </div>

                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="ev_es_movil" name="es_movil" value="1">
                                <label class="form-check-label small fw-bold" for="ev_es_movil">
                                    Es una fecha móvil ligada a Semana Santa / Carnaval
                                </label>
                            </div>

                            <div id="bloqueFechaFija" class="row mb-3">
                                <div class="col-md-7 form-group-modern">
                                    <label for="ev_mes" class="form-label-modern">Mes *</label>
                                    <select id="ev_mes" name="mes" class="form-control-modern">
                                        @foreach ($meses as $numM => $nomM)
                                            <option value="{{ $numM }}">{{ $nomM }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5 form-group-modern">
                                    <label for="ev_dia" class="form-label-modern">Día del mes (1–31) *</label>
                                    <input type="number" id="ev_dia" name="dia" class="form-control-modern" min="1" max="31" value="1">
                                </div>
                            </div>

                            <div id="bloqueFechaMovil" class="form-group-modern mb-3 d-none">
                                <label for="ev_clave_movil" class="form-label-modern">Fecha móvil oficial *</label>
                                <select id="ev_clave_movil" name="clave_movil" class="form-control-modern">
                                    @foreach ($clavesMoviles as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6 form-group-modern">
                                    <label for="ev_categoria" class="form-label-modern">Categoría *</label>
                                    <select id="ev_categoria" name="categoria" class="form-control-modern">
                                        <option value="no_laborable">No laborable (Feriado / Suspensión)</option>
                                        <option value="laborable">Laborable (Actividad / Efeméride)</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group-modern">
                                    <label for="ev_color" class="form-label-modern">Color (solo laborable no efeméride)</label>
                                    <select id="ev_color" name="color" class="form-control-modern">
                                        <option value="">Automático según regla</option>
                                        @foreach ($coloresSeleccionables as $col)
                                            <option value="{{ $col->value }}">{{ $col->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ev_personal" name="aplica_personal" value="1" checked>
                                    <label class="form-check-label small" for="ev_personal">Aplica al personal</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ev_estudiantes" name="aplica_estudiantes" value="1" checked>
                                    <label class="form-check-label small" for="ev_estudiantes">Aplica a estudiantes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ev_efemeride" name="es_efemeride" value="1">
                                    <label class="form-check-label small" for="ev_efemeride">Es efeméride</label>
                                </div>
                                <div class="form-check d-none" id="wrapActivoAnual">
                                    <input class="form-check-input" type="checkbox" id="ev_activo" name="activo" value="1" checked>
                                    <label class="form-check-label small fw-bold text-success" for="ev_activo">Activo (propagado)</label>
                                </div>
                            </div>

                            <div class="form-group-modern">
                                <label for="ev_programacion" class="form-label-modern">Programación / Responsable (para el Cronograma de Actividades PDF)</label>
                                <input type="text" id="ev_programacion" name="programacion" class="form-control-modern" maxlength="255"
                                    placeholder="Ej: Feriado Nacional / Coordinación de Cultura">
                            </div>
                        </div>
                        <div class="modal-footer-create">
                            <div class="footer-buttons">
                                <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn-modal-create">
                                    <i class="fas fa-sync-alt me-1"></i> Guardar y sincronizar calendarios
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal Confirmar Eliminación Global --}}
        <div class="modal fade" id="modalEliminarAnual" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content modal-modern">
                    <div class="modal-header-delete">
                        <div class="modal-icon-delete"><i class="fas fa-trash-alt"></i></div>
                        <h5 class="modal-title-delete">Eliminar Evento Anual</h5>
                        <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <form id="formEliminarAnual" method="POST" action="#">
                        @csrf
                        @method('DELETE')
                        <div class="modal-body-delete">
                            <p class="mb-2">¿Deseas eliminar <strong id="txtNombreEliminarAnual">—</strong> del catálogo anual?</p>
                            <small class="text-muted">Se quitará automáticamente de todos los calendarios académicos donde estaba propagado.</small>
                        </div>
                        <div class="modal-footer-delete">
                            <div class="footer-buttons">
                                <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn-modal-delete">Sí, eliminar globalmente</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buscador = document.getElementById('buscarAnual');
            const filtroTipo = document.getElementById('filtroTipoAnual');

            function aplicarFiltros() {
                const q = (buscador?.value || '').trim().toLowerCase();
                const t = filtroTipo?.value || '';
                document.querySelectorAll('tr.fila-ev-anual').forEach((tr) => {
                    const okTxt = tr.dataset.texto.includes(q);
                    let okTipo = true;
                    if (t === 'oficial') okTipo = tr.dataset.oficial === '1';
                    else if (t === 'personalizado') okTipo = tr.dataset.oficial === '0';
                    else if (t === 'inactivo') okTipo = tr.dataset.activo === '0';
                    tr.style.display = okTxt && okTipo ? '' : 'none';
                });
            }

            buscador?.addEventListener('input', aplicarFiltros);
            filtroTipo?.addEventListener('change', aplicarFiltros);

            const chkMovil = document.getElementById('ev_es_movil');
            const bFija = document.getElementById('bloqueFechaFija');
            const bMovil = document.getElementById('bloqueFechaMovil');

            function toggleMovil() {
                const m = !!chkMovil?.checked;
                bFija?.classList.toggle('d-none', m);
                bMovil?.classList.toggle('d-none', !m);
            }
            chkMovil?.addEventListener('change', toggleMovil);

            const urlStore = @json(route('admin.calendario_academico.eventos_anuales.store'));
            const formEv = document.getElementById('formEventoAnual');
            const methodEv = document.getElementById('methodEventoAnual');
            const tituloEv = document.getElementById('tituloModalAnual');
            const wrapActivo = document.getElementById('wrapActivoAnual');

            document.getElementById('btnNuevoEventoAnual')?.addEventListener('click', () => {
                formEv.action = urlStore;
                methodEv.value = 'POST';
                tituloEv.textContent = 'Nuevo Evento Anual';
                wrapActivo?.classList.add('d-none');
                document.getElementById('ev_nombre').value = '';
                chkMovil.checked = false;
                document.getElementById('ev_mes').value = '1';
                document.getElementById('ev_dia').value = '1';
                document.getElementById('ev_categoria').value = 'no_laborable';
                document.getElementById('ev_color').value = '';
                document.getElementById('ev_personal').checked = true;
                document.getElementById('ev_estudiantes').checked = true;
                document.getElementById('ev_efemeride').checked = false;
                document.getElementById('ev_programacion').value = '';
                document.getElementById('ev_activo').checked = true;
                toggleMovil();
            });

            document.querySelectorAll('.btn-editar-anual').forEach((btn) => {
                btn.addEventListener('click', () => {
                    formEv.action = btn.dataset.url;
                    methodEv.value = 'PUT';
                    tituloEv.textContent = 'Editar Evento Anual';
                    wrapActivo?.classList.remove('d-none');
                    document.getElementById('ev_nombre').value = btn.dataset.nombre || '';
                    chkMovil.checked = btn.dataset.esMovil === '1';
                    if (btn.dataset.claveMovil) document.getElementById('ev_clave_movil').value = btn.dataset.claveMovil;
                    document.getElementById('ev_mes').value = btn.dataset.mes || '1';
                    document.getElementById('ev_dia').value = btn.dataset.dia || '1';
                    document.getElementById('ev_categoria').value = btn.dataset.categoria || 'no_laborable';
                    document.getElementById('ev_color').value = btn.dataset.color || '';
                    document.getElementById('ev_personal').checked = btn.dataset.personal === '1';
                    document.getElementById('ev_estudiantes').checked = btn.dataset.estudiantes === '1';
                    document.getElementById('ev_efemeride').checked = btn.dataset.efemeride === '1';
                    document.getElementById('ev_programacion').value = btn.dataset.programacion || '';
                    document.getElementById('ev_activo').checked = btn.dataset.activo === '1';
                    toggleMovil();
                });
            });

            document.querySelectorAll('.btn-eliminar-anual').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.getElementById('formEliminarAnual').action = btn.dataset.url;
                    document.getElementById('txtNombreEliminarAnual').textContent = btn.dataset.nombre || '—';
                });
            });
        });
    </script>
@stop
