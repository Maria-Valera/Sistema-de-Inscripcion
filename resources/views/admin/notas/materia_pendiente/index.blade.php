@extends('adminlte::page')

@section('title', 'Materia Pendiente (4 Momentos)')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .filtros-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; align-items: end; }
        @media (max-width: 767px) { .filtros-grid { grid-template-columns: 1fr; } }
        .mensaje-error { display: block; color: #dc3545; font-size: 0.8rem; margin-top: 4px; }
        .form-control-modern.campo-invalido { border-color: #dc3545; }
        .nota-pill { display: inline-block; min-width: 38px; padding: 0.2rem 0.5rem; border-radius: 8px; font-weight: 700; font-size: 0.88rem; }
        .nota-ok { background: #d1fae5; color: #065f46; }
        .nota-baja { background: #fee2e2; color: #991b1b; }
        .nota-asterisco { background: #e2e8f0; color: #334155; font-size: 1rem; }
        .nota-vacia { color: #94a3b8; }
        .calendario-momentos { display: flex; flex-wrap: wrap; gap: 0.65rem; margin-bottom: 1rem; }
        .chip-momento { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.75rem; border-radius: 10px; font-size: 0.83rem; font-weight: 600; border: 1px solid #cbd5e1; background: #f8fafc; color: #475569; }
        .chip-momento.activo { background: #ecfdf5; border-color: #34d399; color: #065f46; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-book-medical"></i></div>
                <div>
                    <h1 class="title-main">Materia Pendiente ({{ $maxMomentos }} Momentos Pedagógicos)</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Máximo {{ $maxAreasPendientes }} áreas pendientes · Notas definitivas tal cual para el boletín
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
                @include('partials.alerta-cierre-en-proceso')
        @include('admin.lapsos._mensajes')

        {{-- Alerta especial cuando el estudiante aprueba (promovida + *) o reprueba definitivamente (repite el año) --}}
        @if (session('alerta_mp_mensaje'))
            <div class="alert alert-{{ session('alerta_mp_tipo', 'info') }} alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas {{ session('alerta_mp_tipo') === 'danger' ? 'fa-exclamation-triangle' : 'fa-award' }} me-2"></i>
                <strong>{{ session('alerta_mp_mensaje') }}</strong>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        {{-- Estado de habilitación automática mensual de los 4 momentos --}}
        <div class="calendario-momentos">
            <span class="align-self-center small text-muted me-1">
                <i class="far fa-calendar-alt me-1"></i> Mes actual: <strong>{{ $mesActualNombre }}</strong>
            </span>
            @foreach ($calendarioMomentos as $numM => $infoM)
                <span class="chip-momento {{ $infoM['habilitado'] ? 'activo' : '' }}">
                    <i class="fas {{ $infoM['habilitado'] ? 'fa-unlock' : 'fa-lock' }}"></i>
                    {{ $numM }}° Momento: {{ $infoM['nombre'] }}
                    @if ($infoM['habilitado'])
                        <span class="badge bg-success ms-1">Habilitado</span>
                    @endif
                </span>
            @endforeach
        </div>

        @if (! $hayMomentoHabilitado && $anio && \App\Support\AnioEscolarSeleccionado::esActual())
            <div class="alert alert-warning alert-fluida">
                <i class="fas fa-calendar-times"></i>
                <div class="alert-cuerpo">
                    Durante <strong>{{ $mesActualNombre }}</strong> no hay ningún momento pedagógico habilitado según la configuración actual.
                    @can('configuracion_evaluacion.ver')
                        Puedes ajustar los meses en <a href="{{ route('admin.configuracion_evaluacion.index') }}" class="alert-link">Configuración de evaluación</a>.
                    @endcan
                </div>
            </div>
        @endif

        <div class="alert alert-info alert-fluida">
            <i class="fas fa-info-circle"></i>
            <div class="alert-cuerpo">
                Las notas de los <strong>{{ $maxMomentos }} momentos</strong> <strong>no se suman ni se promedian</strong>.
                Si el estudiante aprueba (&ge; {{ $notaAprobatoria }}) en una oportunidad, la materia queda <strong>promovida</strong> y los momentos restantes se marcan con <strong>*</strong> en el boletín.
                Si reprueba las {{ $maxMomentos }} oportunidades, pierde el año y repite con todas las materias.
            </div>
        </div>

        {{-- Filtros por tanda (Año y Sección + Área de Formación) desde BD --}}
        @if ($anio)
            <div class="card-modern mb-3">
                <div class="card-body-modern p-3">
                    <form method="GET" action="{{ route('admin.materia_pendiente.index') }}" class="filtros-grid">
                        <div>
                            <label for="mp_sec" class="form-label-modern">Filtrar por Año y Sección (por tanda):</label>
                            <select id="mp_sec" name="seccion_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="" @selected($seccionId === null)>Todas las secciones (2do a 5to Año)</option>
                                @foreach ($secciones as $sec)
                                    <option value="{{ $sec->id }}" @selected($seccionId === $sec->id)>
                                        {{ $sec->grado?->nombre_grado }} {{ $sec->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="mp_area" class="form-label-modern">Filtrar por Área de Formación:</label>
                            <select id="mp_area" name="area_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                <option value="">Todas las áreas</option>
                                @foreach ($areas as $a)
                                    <option value="{{ $a->id }}" @selected($areaId === $a->id)>
                                        {{ $a->nombre_area_formacion }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
            </div>
        @endif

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
                    <table class="table-modern table-ajustada">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Cursa actualmente</th>
                                <th>Área Pendiente (Año origen)</th>
                                @for ($m = 1; $m <= $maxMomentos; $m++)
                                    <th style="text-align: center">
                                        {{ $m }}° Mom.<br>
                                        <small class="text-muted fw-normal">({{ $calendarioMomentos[$m]['abreviado'] }})</small>
                                    </th>
                                @endfor
                                <th style="text-align: center">Situación</th>
                                <th style="text-align: center; width: 100px">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($filas as $idx => $fila)
                                @php
                                    $p = $fila['inscripcion']?->alumno?->persona;
                                    $est = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                    $ced = $p?->numero_documento ?? '—';
                                    $areaNom = $fila['area']?->nombre_area_formacion ?? '—';
                                    $cursa = trim(($fila['inscripcion']?->grado?->nombre_grado ?? '') . ' ' . ($fila['inscripcion']?->seccion?->nombre ?? ''));
                                    $gradoOrigen = $fila['grado_origen']?->nombre_grado;
                                    $momentoAprob = $fila['momento_aprobacion'];
                                @endphp
                                <tr class="fila-pendiente" data-texto="{{ strtolower($est . ' ' . $ced . ' ' . $areaNom . ' ' . $cursa) }}">
                                    <td>
                                        <strong>{{ $est }}</strong><br>
                                        <small class="text-muted">{{ $ced }}</small>
                                    </td>
                                    <td>{{ $cursa ?: '—' }}</td>
                                    <td>
                                        <strong>{{ $areaNom }}</strong>
                                        @if ($gradoOrigen)
                                            <br><small class="text-muted">Pendiente de {{ $gradoOrigen }}</small>
                                        @endif
                                    </td>
                                    @for ($m = 1; $m <= $maxMomentos; $m++)
                                        @php $reg = $fila['momentos'][$m] ?? null; @endphp
                                        <td style="text-align: center">
                                            @if ($momentoAprob !== null && $m > $momentoAprob)
                                                <span class="nota-pill nota-asterisco" title="Aprobada en {{ $momentoAprob }}° momento (se imprime * en boletín)">*</span>
                                            @elseif ($reg)
                                                <span class="nota-pill {{ $reg->nota >= $notaAprobatoria ? 'nota-ok' : 'nota-baja' }}">
                                                    {{ str_pad((string) $reg->nota, 2, '0', STR_PAD_LEFT) }}
                                                </span>
                                            @else
                                                <span class="nota-vacia">—</span>
                                            @endif
                                        </td>
                                    @endfor
                                    <td style="text-align: center">
                                        @if ($fila['estado'] === \App\Models\NotaMateriaPendiente::ESTADO_APROBADA)
                                            <span class="badge bg-success">Promovida</span>
                                        @elseif ($fila['estado'] === \App\Models\NotaMateriaPendiente::ESTADO_REPROBADA)
                                            <span class="badge bg-danger" title="Pierde el año y repite con todas las materias">Reprobada (Repite año)</span>
                                        @else
                                            <span class="badge bg-warning text-dark">En curso</span>
                                        @endif
                                    </td>
                                    <td style="text-align: center">
                                        @php
                                            $esCerradaMp = in_array($fila['estado'], [
                                                \App\Models\NotaMateriaPendiente::ESTADO_APROBADA,
                                                \App\Models\NotaMateriaPendiente::ESTADO_REPROBADA,
                                            ], true);
                                        @endphp
                                        <div class="action-buttons">
                                            @if ($esCerradaMp)
                                                <button type="button" class="action-btn btn-view" data-bs-toggle="modal"
                                                    data-bs-target="#verPendiente{{ $idx }}" title="Ver detalles (solo consulta)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            @else
                                                @can('materia_pendiente.gestionar')
                                                    @if (\App\Support\AnioEscolarSeleccionado::esActual())
                                                        <button type="button" class="action-btn btn-edit" data-bs-toggle="modal"
                                                            data-bs-target="#editarPendiente{{ $idx }}" title="Cargar / editar momentos">
                                                            <i class="fas fa-pen"></i>
                                                        </button>
                                                    @endif
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 5 + $maxMomentos }}">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-book-medical"></i></div>
                                            <h4>No hay notas de materia pendiente cargadas</h4>
                                            <p>Usa el botón "Cargar momentos" durante el mes habilitado para registrar las notas de un estudiante.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @foreach ($filas as $idx => $fila)
                @php
                    $esCerradaMp = in_array($fila['estado'], [
                        \App\Models\NotaMateriaPendiente::ESTADO_APROBADA,
                        \App\Models\NotaMateriaPendiente::ESTADO_REPROBADA,
                    ], true);
                @endphp
                @if ($esCerradaMp)
                    @include('admin.notas.materia_pendiente.modales.verModal', ['idx' => $idx, 'fila' => $fila])
                @endif
            @endforeach

            @can('materia_pendiente.gestionar')
                @if ($anio && \App\Support\AnioEscolarSeleccionado::esActual())
                    @include('admin.notas.materia_pendiente.modales.cargarModal', ['modalId' => 'cargarMateriaPendiente', 'fila' => null])
                    @foreach ($filas as $idx => $fila)
                        @if (! in_array($fila['estado'], [\App\Models\NotaMateriaPendiente::ESTADO_APROBADA, \App\Models\NotaMateriaPendiente::ESTADO_REPROBADA], true))
                            @include('admin.notas.materia_pendiente.modales.cargarModal', ['modalId' => 'editarPendiente' . $idx, 'fila' => $fila])
                        @endif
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
            const mapaPensum = @json($mapaPensum);

            // Filtrado dinámico en el modal de carga según Pensum y año de origen del estudiante
            document.querySelectorAll('form.form-materia-pendiente').forEach((form) => {
                const selEst = form.querySelector('.mp-select-estudiante');
                const selGrado = form.querySelector('.mp-select-grado-origen');
                const selArea = form.querySelector('.mp-select-area');
                const avisoPensum = form.querySelector('.mp-aviso-pensum');
                if (!selEst || !selGrado || !selArea) return;

                const actualizarOpcionesPensum = () => {
                    const optEst = selEst.options[selEst.selectedIndex];
                    const gradoNumEst = optEst ? parseInt(optEst.dataset.gradoNum || '0', 10) : 0;
                    const gradoAntId = optEst ? (optEst.dataset.gradoAnteriorId || '') : '';
                    const pensumId = optEst ? (optEst.dataset.pensumId || '') : '';

                    // 1. Solo permitir años de origen estrictamente anteriores al que cursa el estudiante
                    Array.from(selGrado.options).forEach((opt) => {
                        if (!opt.value) return;
                        const numG = parseInt(opt.dataset.gradoNum || '0', 10);
                        const valido = !gradoNumEst || numG < gradoNumEst;
                        opt.hidden = !valido;
                        opt.disabled = !valido;
                    });
                    if (selGrado.value && selGrado.options[selGrado.selectedIndex]?.disabled) {
                        selGrado.value = '';
                    }

                    // 2. Resolver grado de origen efectivo y sus áreas en el pensum
                    const gradoEfectivo = selGrado.value || gradoAntId;
                    let permitidas = null;
                    if (gradoEfectivo) {
                        const porPensum = pensumId && mapaPensum[pensumId] ? mapaPensum[pensumId][gradoEfectivo] : null;
                        const porDefecto = mapaPensum['default'] ? mapaPensum['default'][gradoEfectivo] : null;
                        permitidas = (porPensum && porPensum.length) ? porPensum : (porDefecto && porDefecto.length ? porDefecto : null);
                    }

                    Array.from(selArea.options).forEach((opt) => {
                        if (!opt.value) return;
                        const idNum = parseInt(opt.value, 10);
                        const permitida = !permitidas || permitidas.includes(idNum);
                        opt.hidden = !permitida;
                        opt.disabled = !permitida;
                    });
                    if (selArea.value && selArea.options[selArea.selectedIndex]?.disabled) {
                        selArea.value = '';
                    }

                    if (avisoPensum) {
                        avisoPensum.textContent = permitidas
                            ? `Mostrando ${permitidas.length} área(s) del pensum del año de origen.`
                            : '';
                    }
                };

                selEst.addEventListener('change', actualizarOpcionesPensum);
                selGrado.addEventListener('change', actualizarOpcionesPensum);
                actualizarOpcionesPensum();
            });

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
                    let primerHabilitado = null;
                    for (let m = 1; m <= maxMomentos; m++) {
                        const campo = f.querySelector(`[name="momentos[${m}]"]`);
                        if (!campo || campo.disabled) continue;
                        if (!primerHabilitado) primerHabilitado = `momentos[${m}]`;
                        const raw = campo.value.trim();
                        if (raw === '') continue;
                        algunoLleno = true;
                        if (!/^\d+$/.test(raw)) {
                            e[`momentos[${m}]`] = 'Debe ser un entero.';
                        } else if (+raw < notaMin || +raw > notaMax) {
                            e[`momentos[${m}]`] = `Entre ${notaMin} y ${notaMax}.`;
                        }
                    }

                    if (!algunoLleno && primerHabilitado) {
                        e[primerHabilitado] = 'Ingresa al menos la nota de un momento habilitado.';
                    }

                    return e;
                });
            });
        });
    </script>
@stop
