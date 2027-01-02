@extends('adminlte::page')

@section('title', 'Cierre de Lapso ' . $lapso->numero)

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .badge-estado { padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.78rem; font-weight: 600; }
        .badge-planificado, .badge-planificacion { background: #e5e7eb; color: #374151; }
        .badge-abierto, .badge-en_carga { background: #fef3c7; color: #92400e; }
        .badge-entregada { background: #dbeafe; color: #1e40af; }
        .badge-cerrado, .badge-cerrada, .badge-definitiva { background: #d1fae5; color: #065f46; }
        .badge-reprobada { background: #fee2e2; color: #991b1b; }
        .resumen-cierre { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; }
        .resumen-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .resumen-pendiente { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .resumen-cerrado { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .promedio-seccion-card { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; border-radius: 12px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; margin-bottom: 1rem; }
        .area-chip { display: inline-block; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.15rem 0.45rem; font-size: 0.76rem; margin: 2px; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-flag-checkered"></i></div>
                <div>
                    <h1 class="title-main">
                        Cierre de Lapso {{ $lapso->numero }} ({{ $lapso->nombre }})
                        <span class="badge bg-primary ms-2" style="font-size: 0.85rem;">Lapso {{ $lapso->numero }}</span>
                    </h1>
                    <p class="title-subtitle">
                        Año escolar {{ $lapso->anioEscolar->inicio_anio_escolar->format('Y') }} - {{ $lapso->anioEscolar->cierre_anio_escolar->format('Y') }}
                        · Estado: <strong>{{ $lapso->estado->label() }}</strong>
                        @if ($config)
                            · Redondeo: <strong>{{ $config->regla_redondeo->label() }}</strong>
                            · Aprueba con: <strong>{{ $config->nota_aprobatoria }}</strong>
                        @endif
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.lapsos.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver a lapsos
                </a>
                @can('cortes.ver')
                    <a href="{{ route('admin.cortes.index', $lapso) }}" class="btn btn-outline-primary">
                        <i class="fas fa-cut me-1"></i> Ver cortes
                    </a>
                @endcan
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')
        @include('partials.alerta-cierre-en-proceso')
        @include('admin.lapsos._mensajes')

        {{-- Validación en 2 pasos + botón único de Cierre Completo del Lapso --}}
        @php
            $claseBanner = $lapso->estado === \App\Enums\EstadoLapso::Cerrado
                ? 'resumen-cerrado'
                : ($puedeCerrarLapso ? 'resumen-ok' : 'resumen-pendiente');
        @endphp
        <div class="resumen-cierre {{ $claseBanner }}">
            <div style="flex: 1 1 420px;">
                @if ($lapso->estado === \App\Enums\EstadoLapso::Cerrado)
                    <strong><i class="fas fa-lock me-1"></i> Lapso {{ $lapso->numero }} cerrado oficialmente en todos los años y secciones.</strong>
                    <div class="small mt-1">
                        Cerrado por {{ $lapso->cerradoPor?->name ?? 'Sistema' }}
                        @if ($lapso->cerrado_at) el {{ $lapso->cerrado_at->copy()->timezone('America/Caracas')->format('d/m/Y H:i') }} @endif
                        · Secciones procesadas: <strong>{{ $tandasCompletas }} / {{ $tandas->count() }}</strong>.
                    </div>
                @elseif ($procesoActual && $procesoActual->estaActivo())
                    <strong><i class="fas fa-cogs fa-spin me-1"></i> Cierre completo del Lapso {{ $lapso->numero }} en ejecución en el servidor...</strong>
                    <div class="small mt-1">
                        El proceso corre en segundo plano (puedes cerrar sesión y seguirá trabajando). Todos los módulos de carga permanecen en modo solo consulta hasta completar el 100%.
                    </div>
                @elseif ($puedeCerrarLapso)
                    <strong><i class="fas fa-check-circle me-1"></i> Paso 1 y Paso 2 listos para cerrar el Lapso {{ $lapso->numero }} completo.</strong>
                    <div class="small mt-1">
                        <span class="badge bg-success me-1">Paso 1 ✓</span> Plazo de carga finalizado ({{ $lapso->fecha_limite_carga?->format('d/m/Y') }}) ·
                        <span class="badge bg-success me-1">Cortes ✓</span> {{ $lapso->cortes->count() }} cortes cerrados.
                        Al ejecutar el cierre se procesarán automáticamente <strong>todos los años, secciones y grupos estables</strong> en segundo plano.
                    </div>
                @else
                    <strong><i class="fas fa-exclamation-triangle me-1"></i> Validación en 2 pasos — aún no se puede cerrar el Lapso {{ $lapso->numero }}.</strong>
                    <div class="small mt-1">
                        <div>
                            <span class="badge {{ $paso1Finalizado ? 'bg-success' : 'bg-warning text-dark' }} me-1">Paso 1</span>
                            Carga de notas hasta el <strong>{{ $lapso->fecha_limite_carga?->format('d/m/Y H:i') ?? '—' }}</strong>
                            ({{ $paso1Finalizado ? 'Finalizado' : 'Vigente: espera a que venza esta fecha para iniciar el cierre' }})
                        </div>
                        <div class="mt-1">
                            <span class="badge {{ $cortesCerrados ? 'bg-success' : 'bg-warning text-dark' }} me-1">Paso 2</span>
                            Todos los cortes del lapso deben estar <strong>Cerrados</strong> ({{ $lapso->cortes->where('estado', \App\Enums\EstadoCorte::Cerrado)->count() }}/{{ $lapso->cortes->count() }} cerrados).
                        </div>
                    </div>
                @endif
            </div>

            @can('cierre_lapso.gestionar')
                @if ($puedeCerrarLapso)
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalCerrarLapso">
                        <i class="fas fa-lock me-1"></i> Cerrar lapso completo
                    </button>
                @endif
            @endcan
        </div>

        {{-- Tarjeta de progreso en tiempo real (cuando está corriendo o acaba de fallar) --}}
        @if ($procesoActual && ($procesoActual->estaActivo() || $procesoActual->estado === \App\Models\ProcesoCierreLapso::ESTADO_FALLIDO))
            <div class="card-modern mb-4" id="cardProgresoCierre" data-activo="{{ $procesoActual->estaActivo() ? '1' : '0' }}">
                <div class="card-body-modern p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <strong id="txtMensajeCierre">
                            <i class="fas {{ $procesoActual->estaActivo() ? 'fa-spinner fa-spin text-primary' : 'fa-times-circle text-danger' }} me-1"></i>
                            {{ $procesoActual->mensaje_actual }}
                        </strong>
                                                <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary" id="txtPctCierre">{{ number_format((float) $procesoActual->porcentaje, 0) }}%</span>
                            @can('cierre_lapso.gestionar')
                                @if ($procesoActual->estaActivo())
                                    <form action="{{ route('admin.cierre_lapso.cancelar', $lapso) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Liberar si el servidor se interrumpió">
                                            <i class="fas fa-stop-circle me-1"></i> Liberar proceso
                                        </button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </div>
                    <div class="progress mb-2" style="height: 16px; border-radius: 999px;">
                        <div id="barraProgresoCierre"
                            class="progress-bar {{ $procesoActual->estaActivo() ? 'progress-bar-striped progress-bar-animated bg-primary' : 'bg-danger' }}"
                            role="progressbar"
                            style="width: {{ min(100, (float) $procesoActual->porcentaje) }}%;">
                            {{ number_format((float) $procesoActual->porcentaje, 0) }}%
                        </div>
                    </div>
                    <div class="small text-muted d-flex flex-wrap justify-content-between gap-2">
                        <span id="txtDetalleTandas">
                            Secciones procesadas: <strong>{{ $procesoActual->tandas_procesadas }} / {{ $procesoActual->total_tandas }}</strong>
                            (faltan <strong>{{ max(0, $procesoActual->total_tandas - $procesoActual->tandas_procesadas) }}</strong>)
                        </span>
                        <span>Iniciado por: {{ $procesoActual->iniciadoPor?->name ?? 'Sistema' }}</span>
                    </div>
                    @if ($procesoActual->error_detalle)
                        <div class="alert alert-danger mt-2 mb-0 small">{{ $procesoActual->error_detalle }}</div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Alerta de Docentes que NO cargaron notas completas al cierre del lapso --}}
        @if (! empty($docentesPendientesCierre))
            <div class="card-modern mb-4" style="border: 1px solid #fca5a5;">
                <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #fef2f2;">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon" style="background: #fee2e2; color: #b91c1c;"><i class="fas fa-bell"></i></div>
                        <div>
                            <h3 class="mb-0 text-danger">Alerta: Docentes con calificaciones sin cargar al cierre ({{ count($docentesPendientesCierre) }})</h3>
                            <p class="mb-0 text-muted small">Aviso para Coordinación / Dirección / Control de Estudios · Sus celdas vacías se registraron como 0</p>
                        </div>
                    </div>
                    @can('control_docentes.ver')
                        <a href="{{ route('admin.control_docentes.index', ['lapso_id' => $lapso->id]) }}" class="btn btn-sm btn-outline-danger">
                            <i class="fas fa-user-clock me-1"></i> Ver en Control de Docentes
                        </a>
                    @endcan
                </div>
                <div class="card-body-modern p-3">
                    <div class="table-wrapper" style="max-height: 360px; overflow-y: auto;">
                        <table class="table-modern table-ajustada">
                            <thead>
                                <tr>
                                    <th style="width: 22%;">Docente</th>
                                    <th style="width: 24%;">Contacto (para llamar)</th>
                                    <th style="width: 24%;">Área / Sección</th>
                                    <th style="width: 30%;">Detalle de faltantes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($docentesPendientesCierre as $dp)
                                    <tr>
                                        <td>
                                            <strong>{{ $dp['docente'] ?? '—' }}</strong>
                                            <small class="d-block text-muted">C.I.: {{ $dp['cedula'] ?? '—' }}</small>
                                        </td>
                                        <td>
                                            <div><i class="fas fa-phone text-danger me-1"></i> <strong>{{ $dp['telefono'] ?? 'Sin teléfono' }}</strong></div>
                                            <small class="text-muted" style="word-break: break-all;">{{ $dp['email'] ?? 'Sin correo' }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $dp['area'] ?? '—' }}</strong>
                                            <small class="d-block text-muted">{{ $dp['seccion'] ?? '—' }}</small>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach ($dp['cortes_faltantes'] ?? [] as $cf)
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle" style="white-space: normal; text-align: left;">{{ $cf }}</span>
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

        {{-- Filtro de consulta por Año y Sección (solo visualización de resultados) --}}
        @if ($tandas->isNotEmpty())
            <div class="card-modern mb-4">
                <div class="card-body-modern p-3">
                    <form method="GET" action="{{ route('admin.cierre_lapso.index', $lapso) }}">
                        <label for="filtro_tanda" class="form-label-modern">
                            Filtrar vista de notas y promedios por Año y Sección (Lapso {{ $lapso->numero }})
                        </label>
                        <select id="filtro_tanda" name="tanda" class="form-control-modern" onchange="this.form.submit()">
                            @foreach ($tandas as $t)
                                <option value="{{ $t['clave'] }}" @selected(($tandaActual['clave'] ?? '') === $t['clave'])>
                                    {{ $t['etiqueta'] }} — {{ $t['cerradas'] }}/{{ $t['total_cargas'] }} cargas cerradas
                                    {{ $t['completa'] ? '✓' : '(Pendiente)' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>
        @endif

        {{-- Sección 1: Estado de cargas de la tanda seleccionada (sin botón Entregar) --}}
        <div class="card-modern mb-4">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-traffic-light"></i></div>
                    <div>
                        <h3 class="mb-0">
                            Cargas de {{ $tandaActual['etiqueta'] ?? 'la tanda' }} · Lapso {{ $lapso->numero }}
                        </h3>
                        <p class="mb-0 text-muted">{{ $cargas->count() }} cargas activas en esta tanda</p>
                    </div>
                </div>
                <div style="min-width: 260px;">
                    <input type="search" id="buscarCarga" class="form-control form-control-sm"
                        placeholder="Buscar por docente, área o estado...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern table-ajustada">
                        <thead>
                            <tr>
                                <th>Área / Grupo</th>
                                <th>Grado y Sección</th>
                                <th>Docente</th>
                                <th style="text-align: center">Estado en Lapso {{ $lapso->numero }}</th>
                                <th style="text-align: center">Cerrada el</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cargas as $carga)
                                @php
                                    $cl = $cargaLapsos->get($carga->id);
                                    $estadoCarga = $cl?->estado ?? \App\Enums\EstadoCarga::Planificacion;
                                    $area = $carga->areaFormacion?->nombre_area_formacion
                                        ?? ('[Grupo Estable] ' . ($carga->grupoEstable?->nombre_grupo_estable ?? '—'));
                                    $seccion = $carga->gradoSeccion
                                        ? trim(($carga->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion->seccion?->nombre ?? ''))
                                        : 'Grupo Estable';
                                    $docente = $carga->docente?->nombre_completo ?? '—';
                                @endphp
                                <tr class="fila-carga" data-texto="{{ strtolower($area . ' ' . $seccion . ' ' . $docente . ' ' . $estadoCarga->label()) }}">
                                    <td><strong>{{ $area }}</strong></td>
                                    <td>{{ $seccion }}</td>
                                    <td>{{ $docente }}</td>
                                    <td style="text-align: center">
                                        <span class="badge-estado badge-{{ $estadoCarga->value }}">{{ $estadoCarga->label() }}</span>
                                    </td>
                                    <td style="text-align: center">
                                        {{ $cl?->cerrada_at ? $cl->cerrada_at->format('d/m/Y H:i') : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-traffic-light"></i></div>
                                            <h4>No hay cargas académicas activas en esta tanda</h4>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Sección 2: Notas oficiales congeladas (nota_lapsos) --}}
        <div class="card-modern mb-4">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-award"></i></div>
                    <div>
                        <h3 class="mb-0">Notas oficiales · Lapso {{ $lapso->numero }} ({{ $tandaActual['etiqueta'] ?? 'Todas' }})</h3>
                        <p class="mb-0 text-muted">{{ $notasOficiales->count() }} registros oficiales congelados</p>
                    </div>
                </div>
                <div style="min-width: 260px;">
                    <input type="search" id="buscarNotaOficial" class="form-control form-control-sm"
                        placeholder="Buscar por estudiante, cédula o área...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern table-ajustada">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Cédula</th>
                                <th>Área de Formación</th>
                                <th style="text-align: center">Prom. Cortes</th>
                                <th style="text-align: center">Nota Lapso {{ $lapso->numero }}</th>
                                <th style="text-align: center">Nota Final Acum.</th>
                                <th style="text-align: center">Ina. {{ $lapso->numero }}</th>
                                <th style="text-align: center">Condición</th>
                                <th style="text-align: center">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($notasOficiales as $nota)
                                @php
                                    $p = $nota->inscripcion?->alumno?->persona;
                                    $est = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                    $ced = $p?->numero_documento ?? '—';
                                    $areaNom = $nota->areaFormacion?->nombre_area_formacion ?? '—';
                                @endphp
                                <tr class="fila-nota-oficial" data-texto="{{ strtolower($est . ' ' . $ced . ' ' . $areaNom) }}">
                                    <td><strong>{{ $est }}</strong></td>
                                    <td>{{ $ced }}</td>
                                    <td>{{ $areaNom }}</td>
                                    <td style="text-align: center">
                                        {{ $nota->calificacion?->nota_calculada !== null ? number_format((float) $nota->calificacion->nota_calculada, 2) : '—' }}
                                    </td>
                                    <td style="text-align: center"><strong>{{ $nota->nota_lapso }}</strong></td>
                                    <td style="text-align: center"><strong>{{ $nota->nota_definitiva }}</strong></td>
                                    <td style="text-align: center">
                                        @if ($nota->inasistencias > 0 && $nota->porcentaje_inasistencias !== null)
                                            <strong>{{ rtrim(rtrim(number_format((float) $nota->porcentaje_inasistencias, 2, ',', '.'), '0'), ',') }}%</strong>
                                            <small class="d-block text-muted">({{ $nota->inasistencias }} inas.)</small>
                                        @elseif ($nota->inasistencias > 0)
                                            <span>{{ $nota->inasistencias }} inas.</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td style="text-align: center">
                                        <span class="badge-estado {{ $nota->aprobada ? 'badge-definitiva' : 'badge-reprobada' }}">
                                            {{ $nota->aprobada ? 'Aprobada' : 'Reprobada' }}
                                        </span>
                                    </td>
                                    <td style="text-align: center">
                                        <span class="badge-estado badge-{{ $nota->estado->value }}">{{ $nota->estado->label() }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-award"></i></div>
                                            <h4>Sin notas oficiales congeladas todavía en esta tanda</h4>
                                            <p>Usa el botón "Cerrar tanda" cuando los cortes del Lapso {{ $lapso->numero }} estén cerrados.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Sección 3: Promedios de estudiantes + Promedio de la Sección (para el boletín) --}}
        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-calculator"></i></div>
                    <div>
                        <h3 class="mb-0">Promedios de estudiantes · Lapso {{ $lapso->numero }} (para boletín)</h3>
                        <p class="mb-0 text-muted">Calculados solo con áreas numéricas (excluye Orientación y Convivencia y grupos estables)</p>
                    </div>
                </div>
                <div style="min-width: 260px;">
                    <input type="search" id="buscarPromedio" class="form-control form-control-sm"
                        placeholder="Buscar estudiante por nombre o cédula...">
                </div>
            </div>

            <div class="card-body-modern">
                @if ($promedioSeccion && $promedioSeccion['cantidad_estudiantes'] > 0)
                    <div class="promedio-seccion-card">
                        <div>
                            <strong><i class="fas fa-users me-1"></i> Promedio de la Sección ({{ $tandaActual['etiqueta'] }})</strong>
                            <div class="small mt-1">
                                Suma de promedios finales: <strong>{{ number_format($promedioSeccion['suma_promedios'], 2, ',', '.') }}</strong>
                                &divide; <strong>{{ $promedioSeccion['cantidad_estudiantes'] }}</strong> estudiantes de la sección
                            </div>
                        </div>
                        <div class="d-flex gap-4 align-items-center">
                            <div class="text-center">
                                <div class="small text-muted">Prom. Lapso {{ $lapso->numero }} (sección)</div>
                                <div class="h5 mb-0 fw-bold">{{ number_format($promedioSeccion['promedio_lapso_seccion'], 2, ',', '.') }}</div>
                            </div>
                            <div class="text-center">
                                <div class="small text-muted">Promedio de la Sección</div>
                                <div class="h3 mb-0 fw-bold text-primary">{{ number_format($promedioSeccion['promedio_seccion'], 2, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($promediosPorArea->isNotEmpty())
                    @php
                        $mostrarColEstArea = $promediosPorArea->pluck('cantidad_estudiantes')->unique()->count() > 1;
                    @endphp
                    <div class="mb-4 p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <h6 class="fw-bold mb-2" style="color: #1e293b;">
                            <i class="fas fa-book-open text-primary me-1"></i>
                            Promedio de la Sección ({{ $tandaActual['etiqueta'] }}) por Área de Formación
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Área de Formación</th>
                                        @if ($mostrarColEstArea)
                                            <th class="text-center">Estudiantes</th>
                                        @endif
                                        <th class="text-center">Promedio Lapso {{ $lapso->numero }} (Sección)</th>
                                        <th class="text-center">Promedio Final (Sección)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($promediosPorArea as $pa)
                                        <tr>
                                            <td><strong>{{ $pa['area_nombre'] }}</strong></td>
                                            @if ($mostrarColEstArea)
                                                <td class="text-center">{{ $pa['cantidad_estudiantes'] }}</td>
                                            @endif
                                            <td class="text-center">{{ number_format($pa['promedio_lapso'], 2, ',', '.') }}</td>
                                            <td class="text-center"><strong class="text-primary">{{ number_format($pa['promedio_final'], 2, ',', '.') }}</strong></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div class="table-wrapper">
                    <table class="table-modern table-ajustada">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Áreas numéricas del Lapso {{ $lapso->numero }} (y total)</th>
                                <th style="text-align: center">Suma Lapso {{ $lapso->numero }}</th>
                                <th style="text-align: center">Promedio Lapso {{ $lapso->numero }}</th>
                                <th style="text-align: center">Promedio del Estudiante</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($promedios as $fila)
                                @php
                                    $p = $fila['inscripcion']->alumno?->persona;
                                    $est = trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? ''));
                                    $ced = $p?->numero_documento ?? '—';
                                @endphp
                                <tr class="fila-promedio" data-texto="{{ strtolower($est . ' ' . $ced) }}">
                                    <td>
                                        <strong>{{ $est }}</strong><br>
                                        <small class="text-muted">{{ $ced }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($fila['lapso']['areas'] as $a)
                                                <span class="area-chip">
                                                    {{ $a['nombre'] }}: <strong>{{ str_pad((string) $a['nota'], 2, '0', STR_PAD_LEFT) }}</strong>
                                                </span>
                                            @endforeach
                                        </div>
                                        <small class="text-muted d-block mt-1">
                                            Total: <strong>{{ $fila['lapso']['cantidad_areas'] }}</strong> áreas de formación numéricas
                                        </small>
                                    </td>
                                    <td style="text-align: center">{{ $fila['lapso']['suma'] }}</td>
                                    <td style="text-align: center"><strong>{{ number_format($fila['lapso']['promedio'], 2, ',', '.') }}</strong></td>
                                    <td style="text-align: center"><strong>{{ number_format($fila['general']['promedio'], 2, ',', '.') }}</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-calculator"></i></div>
                                            <h4>Sin promedios calculados todavía en esta sección</h4>
                                            <p>Aparecerán automáticamente al cerrar la tanda del Lapso {{ $lapso->numero }}.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @can('cierre_lapso.gestionar')
            @if ($puedeCerrarLapso)
                @include('admin.notas.cierre_lapso.modales.cerrarLapsoModal')
            @endif
        @endcan
    </div>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const filtrar = (inputId, selector) => {
                const input = document.getElementById(inputId);
                if (!input) return;
                input.addEventListener('input', () => {
                    const q = input.value.trim().toLowerCase();
                    document.querySelectorAll(selector).forEach((tr) => {
                        tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                    });
                });
            };

            filtrar('buscarCarga', 'tr.fila-carga');
            filtrar('buscarNotaOficial', 'tr.fila-nota-oficial');
            filtrar('buscarPromedio', 'tr.fila-promedio');

                        const cardProg = document.getElementById('cardProgresoCierre');
            if (cardProg && cardProg.dataset.activo === '1') {
                const urlEstado = @json(route('admin.cierre_lapso.estado', $lapso));
                const timer = setInterval(async () => {
                    try {
                        const resp = await fetch(urlEstado, { headers: { 'Accept': 'application/json' } });
                        if (!resp.ok) return;
                        const data = await resp.json();
                        const pct = Math.min(100, Math.round(data.porcentaje || 0));
                        const barra = document.getElementById('barraProgresoCierre');
                        if (barra) {
                            barra.style.width = `${pct}%`;
                            barra.textContent = `${pct}%`;
                        }
                        const txtPct = document.getElementById('txtPctCierre');
                        if (txtPct) txtPct.textContent = `${pct}%`;
                        const txtMsg = document.getElementById('txtMensajeCierre');
                        if (txtMsg && data.mensaje_actual) {
                            txtMsg.innerHTML = `<i class="fas fa-spinner fa-spin text-primary me-1"></i> ${data.mensaje_actual}`;
                        }
                        const txtDet = document.getElementById('txtDetalleTandas');
                        if (txtDet) {
                            txtDet.innerHTML = `Secciones procesadas: <strong>${data.tandas_procesadas} / ${data.total_tandas}</strong> (faltan <strong>${data.faltan_tandas}</strong>)`;
                        }
                        if (!data.activo) {
                            clearInterval(timer);
                            window.location.reload();
                        }
                    } catch (e) {}
                }, 2000);
            }
        });
    </script>
@stop
