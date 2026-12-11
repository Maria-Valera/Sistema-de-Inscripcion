@extends('adminlte::page')

@section('title', 'Cierre de ' . $lapso->nombre)

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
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
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-flag-checkered"></i></div>
                <div>
                    <h1 class="title-main">Cierre de {{ $lapso->nombre }} y Notas Oficiales</h1>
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
        @include('admin.lapsos._mensajes')

        {{-- Banner de estado del lapso y botón de cierre oficial --}}
        @php
            $claseBanner = $lapso->estado === \App\Enums\EstadoLapso::Cerrado
                ? 'resumen-cerrado'
                : ($puedeCerrarLapso ? 'resumen-ok' : 'resumen-pendiente');
        @endphp
        <div class="resumen-cierre {{ $claseBanner }}">
            <div>
                @if ($lapso->estado === \App\Enums\EstadoLapso::Cerrado)
                    <strong><i class="fas fa-lock me-1"></i> {{ $lapso->nombre }} cerrado oficialmente.</strong>
                    <div class="small mt-1">
                        Cerrado por {{ $lapso->cerradoPor?->name ?? 'Sistema' }}
                        @if ($lapso->cerrado_at) el {{ $lapso->cerrado_at->format('d/m/Y H:i') }} @endif
                        · {{ $notasOficiales->count() }} notas oficiales congeladas.
                    </div>
                @elseif ($puedeCerrarLapso)
                    <strong><i class="fas fa-check-circle me-1"></i> Todos los cortes ({{ $lapso->cortes->count() }}) están cerrados.</strong>
                    <div class="small mt-1">El lapso está listo para calcular las definitivas y congelar las notas oficiales.</div>
                @else
                    <strong><i class="fas fa-exclamation-triangle me-1"></i> Aún no se puede cerrar el lapso.</strong>
                    <div class="small mt-1">
                        El lapso debe estar en estado <strong>Abierto</strong> y todos sus cortes deben estar en estado <strong>Cerrado</strong>.
                    </div>
                @endif
            </div>

            @can('cierre_lapso.gestionar')
                @if ($puedeCerrarLapso)
                    <button type="button" class="btn-primary-modern" data-bs-toggle="modal" data-bs-target="#modalCerrarLapso">
                        <i class="fas fa-lock me-1"></i> Cerrar lapso y congelar notas oficiales
                    </button>
                @endif
            @endcan
        </div>

        {{-- Sección 1: Semáforo de entrega de cargas --}}
        <div class="card-modern mb-4">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-traffic-light"></i></div>
                    <div>
                        <h3 class="mb-0">Semáforo de entrega por carga académica</h3>
                        <p class="mb-0 text-muted">{{ $cargas->count() }} cargas activas en el año</p>
                    </div>
                </div>
                <div style="min-width: 260px;">
                    <input type="search" id="buscarCarga" class="form-control form-control-sm"
                        placeholder="Buscar por docente, área, sección o estado...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Área / Grupo</th>
                                <th>Grado y Sección</th>
                                <th>Docente</th>
                                <th style="text-align: center">Estado</th>
                                <th style="text-align: center">Entregada</th>
                                <th style="text-align: center; width: 140px">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cargas as $carga)
                                @php
                                    $cl = $cargaLapsos->get($carga->id);
                                    $estadoCarga = $cl?->estado ?? \App\Enums\EstadoCarga::Planificacion;
                                    $area = $carga->areaFormacion?->nombre_area_formacion
                                        ?? ('Grupo: ' . ($carga->grupoEstable?->nombre_grupo_estable ?? '—'));
                                    $seccion = $carga->gradoSeccion
                                        ? trim(($carga->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion->seccion?->nombre ?? ''))
                                        : '—';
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
                                        {{ $cl?->entregada_at ? $cl->entregada_at->format('d/m/Y H:i') : '—' }}
                                    </td>
                                    <td style="text-align: center">
                                        @can('calificaciones.gestionar')
                                            @if ($puedeCerrarLapso && $estadoCarga !== \App\Enums\EstadoCarga::Cerrada)
                                                <form action="{{ route('admin.cierre_lapso.entregar', [$lapso, $carga]) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-paper-plane me-1"></i>
                                                        {{ $estadoCarga === \App\Enums\EstadoCarga::Entregada ? 'Recalcular' : 'Entregar' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-traffic-light"></i></div>
                                            <h4>No hay cargas académicas activas</h4>
                                            <p>Genera las cargas del año antes de cerrar el lapso.</p>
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
        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-award"></i></div>
                    <div>
                        <h3 class="mb-0">Notas oficiales del lapso (<code>nota_lapsos</code>)</h3>
                        <p class="mb-0 text-muted">{{ $notasOficiales->count() }} registros oficiales</p>
                    </div>
                </div>
                <div style="min-width: 260px;">
                    <input type="search" id="buscarNotaOficial" class="form-control form-control-sm"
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
                                <th>Área de Formación</th>
                                <th style="text-align: center">Calculada</th>
                                <th style="text-align: center">Nota Lapso</th>
                                <th style="text-align: center">Definitiva</th>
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
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-award"></i></div>
                                            <h4>Sin notas oficiales congeladas todavía</h4>
                                            <p>Se generarán automáticamente al cerrar oficialmente el lapso.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Sección 3: Promedios por estudiante (para el boletín, 2 decimales, solo áreas numéricas) --}}
        <div class="card-modern mt-4">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon"><i class="fas fa-calculator"></i></div>
                    <div>
                        <h3 class="mb-0">Promedios de estudiantes (para boletín)</h3>
                        <p class="mb-0 text-muted">Calculados solo con áreas numéricas (excluye cualitativas y grupos estables)</p>
                    </div>
                </div>
                <div style="min-width: 260px;">
                    <input type="search" id="buscarPromedio" class="form-control form-control-sm"
                        placeholder="Buscar estudiante por nombre o cédula...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Cédula</th>
                                <th style="text-align: center">Áreas numéricas</th>
                                <th style="text-align: center">Suma {{ $lapso->nombre }}</th>
                                <th style="text-align: center">Promedio {{ $lapso->nombre }}</th>
                                <th style="text-align: center">Promedio General</th>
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
                                    <td><strong>{{ $est }}</strong></td>
                                    <td>{{ $ced }}</td>
                                    <td style="text-align: center">{{ $fila['lapso']['cantidad_areas'] }}</td>
                                    <td style="text-align: center">{{ $fila['lapso']['suma'] }}</td>
                                    <td style="text-align: center"><strong>{{ number_format($fila['lapso']['promedio'], 2, ',', '.') }}</strong></td>
                                    <td style="text-align: center"><strong>{{ number_format($fila['general']['promedio'], 2, ',', '.') }}</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-calculator"></i></div>
                                            <h4>Sin promedios calculados todavía</h4>
                                            <p>Aparecerán automáticamente al cerrar el lapso.</p>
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
        });
    </script>
@stop
