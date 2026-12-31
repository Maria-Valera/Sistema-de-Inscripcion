@extends('adminlte::page')

@section('title', 'Carga de Notas')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <style>
        .mensaje-error { display: block; color: #dc3545; font-size: 0.78rem; margin-top: 3px; }
        .form-control-modern.campo-invalido, .input-nota.campo-invalido { border-color: #dc3545 !important; background: #fff5f5; }
        .input-nota { max-width: 110px; text-align: center; font-weight: 700; margin: 0 auto; }
        .nota-aprobada { color: #065f46; }
        .nota-reprobada { color: #991b1b; }
        .resumen-bar { display: flex; flex-wrap: wrap; gap: 1rem; padding: 0.9rem 1.25rem; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 1.25rem; }
        .escala-chips { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; }
        .escala-chip { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.8rem; font-weight: 600; }
        .filtros-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; align-items: end; }
        @media (max-width: 767px) { .filtros-grid { grid-template-columns: 1fr; } }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-clipboard-check"></i></div>
                <div>
                    <h1 class="title-main">Carga de Notas</h1>
                    <p class="title-subtitle">
                        @if ($anio)
                            Año escolar {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                            · Notas definitivas por corte (numéricas 1–20) o por lapso (cualitativas A–E)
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
        @include('admin.lapsos._mensajes')

        @if ($cargas->isEmpty())
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-1"></i>
                No hay cargas académicas activas disponibles para tu usuario en el año escolar seleccionado.
            </div>
        @elseif ($lapsos->isEmpty() || (! $esCualitativa && $cortes->isEmpty()))
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-1"></i>
                No hay lapsos ni cortes <strong>abiertos o cerrados</strong> disponibles todavía para este año escolar (los planificados se habilitarán automáticamente en su fecha de inicio).
            </div>
        @else
            {{-- Filtros en cascada: Cédula / Docente -> Año y Sección -> Área de Formación -> Corte y Lapso --}}
            <div class="card-modern mb-3">
                <div class="card-body-modern p-3">
                    <form method="GET" action="{{ route('admin.calificaciones.index') }}" id="formFiltrosCarga">
                        @if (! $esSoloDocente)
                            <div class="filtros-grid mb-3">
                                <div>
                                    <label for="filtro_ced_doc" class="form-label-modern">Buscar docente por Cédula o Nombre</label>
                                    <div class="input-group input-group-sm">
                                        <input type="search" id="filtro_ced_doc" name="cedula_docente"
                                            class="form-control"
                                            value="{{ $cedulaDocenteBuscada }}"
                                            placeholder="Ej: 21000048 o Carolina Ramos..."
                                            onkeydown="if(event.key==='Enter'){document.getElementById('filtro_docente').value='';document.getElementById('filtro_sec_carga').value='';document.getElementById('filtro_carga').value='';}">
                                        <button type="submit" class="btn btn-outline-primary" title="Filtrar por cédula o nombre del docente"
                                            onclick="document.getElementById('filtro_docente').value=''; document.getElementById('filtro_sec_carga').value=''; document.getElementById('filtro_carga').value='';">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                    @if (! empty($busquedaDocenteSinResultado))
                                        <small class="text-danger d-block mt-1">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            No se encontró ningún docente con cargas activas para «{{ $cedulaDocenteBuscada }}».
                                        </small>
                                    @endif
                                </div>
                                <div>
                                    <label for="filtro_docente" class="form-label-modern">Docente (Cédula · Nombre)</label>
                                    <select id="filtro_docente" name="docente_id" class="form-control-modern w-100"
                                        onchange="document.getElementById('filtro_ced_doc').value=''; document.getElementById('filtro_sec_carga').value=''; document.getElementById('filtro_carga').value=''; this.form.submit()">
                                        <option value="">Todos los docentes</option>
                                        @foreach ($docentesFiltro as $doc)
                                            <option value="{{ $doc->id }}" @selected($docenteFiltroId === $doc->id)>
                                                C.I. {{ $doc->persona?->numero_documento ?? '—' }} — {{ preg_replace('/\s+/', ' ', trim($doc->nombre_completo ?? '')) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label for="filtro_sec_carga" class="form-label-modern">Año y Sección</label>
                                <select id="filtro_sec_carga" name="seccion_filtro" class="form-control-modern w-100"
                                    onchange="document.getElementById('filtro_carga').value=''; this.form.submit()">
                                    <option value="">Todas las secciones / grupos</option>
                                    @foreach ($seccionesFiltro as $sf)
                                        <option value="{{ $sf['clave'] }}" @selected($seccionFiltroKey === $sf['clave'])>
                                            {{ $sf['etiqueta'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-5">
                                <label for="filtro_carga" class="form-label-modern">
                                    {{ $esSoloDocente ? 'Área de Formación / Grupo Estable' : 'Área de Formación / Grupo Estable' }}
                                </label>
                                <select id="filtro_carga" name="carga_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                    @foreach ($cargas as $carga)
                                        @php
                                            $esGrupo = $carga->tipo === \App\Enums\TipoAsignacionNota::GrupoEstable;
                                            $etiqueta = $esGrupo
                                                ? '[Grupo Estable] ' . ($carga->grupoEstable?->nombre_grupo_estable ?? 'Sin nombre')
                                                : ($carga->areaFormacion?->nombre_area_formacion ?? 'Área') . ' · ' . ($carga->gradoSeccion?->grado?->nombre_grado ?? '') . ' ' . ($carga->gradoSeccion?->seccion?->nombre ?? '');
                                        @endphp
                                        <option value="{{ $carga->id }}" @selected($cargaSeleccionada?->id === $carga->id)>
                                            {{ $etiqueta }} — {{ $carga->docente?->nombre_completo }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                @if ($esCualitativa)
                                    <label for="filtro_lapso" class="form-label-modern">Lapso (cualitativa)</label>
                                    <select id="filtro_lapso" name="lapso_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                        @foreach ($lapsos as $lapso)
                                            <option value="{{ $lapso->id }}" @selected($lapsoSeleccionado?->id === $lapso->id)>
                                                {{ $lapso->nombre }} ({{ $lapso->estado->label() }})
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <label for="filtro_corte" class="form-label-modern">Corte y Lapso</label>
                                    <select id="filtro_corte" name="corte_id" class="form-control-modern w-100" onchange="this.form.submit()">
                                        @foreach ($cortes as $corte)
                                            <option value="{{ $corte->id }}" @selected($corteSeleccionado?->id === $corte->id)>
                                                Corte {{ $corte->numero }} · Lapso {{ $corte->lapso->numero }} ({{ $corte->estado->label() }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            </div>

            {{-- Indicador destacado de ubicación actual (Corte y Lapso) --}}
            @if ($lapsoSeleccionado)
                <div class="alert alert-primary d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <i class="fas fa-calendar-check me-1"></i>
                        <strong>Ubicación actual:</strong>
                        @if (! $esCualitativa && $corteSeleccionado)
                            <span class="badge bg-info text-dark ms-1">Corte {{ $corteSeleccionado->numero }}</span>
                            <span class="badge bg-primary ms-1">Lapso {{ $lapsoSeleccionado->numero }}</span>
                            <span class="badge {{ $corteSeleccionado->estado === \App\Enums\EstadoCorte::Abierto ? 'bg-success' : 'bg-warning text-dark' }} ms-1">
                                {{ $corteSeleccionado->estado->label() }}
                            </span>
                        @else
                            <span class="badge bg-primary ms-1">Lapso {{ $lapsoSeleccionado->numero }}</span>
                            <span class="badge bg-info text-dark ms-1">Escala cualitativa (A–E por lapso)</span>
                            <span class="badge {{ $lapsoSeleccionado->estado === \App\Enums\EstadoLapso::Abierto ? 'bg-success' : 'bg-warning text-dark' }} ms-1">
                                {{ $lapsoSeleccionado->estado->label() }}
                            </span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <small class="text-muted">
                            @if (! $esCualitativa && $corteSeleccionado?->fecha_limite_carga)
                                Fecha límite del corte: <strong>{{ $corteSeleccionado->fecha_limite_carga->format('d/m/Y') }}</strong>
                            @elseif ($lapsoSeleccionado->fecha_limite_carga)
                                Fecha límite del lapso: <strong>{{ $lapsoSeleccionado->fecha_limite_carga->format('d/m/Y') }}</strong>
                            @endif
                        </small>
                        @can('calificaciones.gestionar')
                            @if ($cargaSeleccionada && $puedeEditar)
                                <a href="{{ route('admin.calificaciones.plantilla_excel', array_filter([
                                    'cargaAcademica' => $cargaSeleccionada->id,
                                    'lapso_id' => $lapsoSeleccionado->id,
                                    'corte_id' => $esCualitativa ? null : $corteSeleccionado?->id,
                                ])) }}" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-file-excel me-1"></i> Plantilla Excel
                                </a>

                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalImportarExcel">
                                    <i class="fas fa-file-upload me-1"></i> Importar Excel
                                </button>
                            @endif
                        @endcan
                        @can('reportes_notas.ver')
                            @if ($cargaSeleccionada)
                                @if ($estadoPlanilla['habilitada'] ?? false)
                                    <a href="{{ route('admin.reportes_notas.planilla_docente', [$cargaSeleccionada, $lapsoSeleccionado]) }}"
                                        target="_blank" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-file-pdf me-1"></i> Planilla del Docente (Lapso {{ $lapsoSeleccionado->numero }})
                                    </a>
                                @else
                                    <span class="d-inline-block" tabindex="0"
                                        data-bs-toggle="tooltip" data-bs-placement="left"
                                        title="{{ $estadoPlanilla['motivo'] ?? 'Disponible al cerrar los 4 cortes con todas sus notas.' }}"
                                        style="cursor: not-allowed;">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled style="pointer-events: none;">
                                            <i class="fas fa-lock me-1"></i> Planilla (Lapso {{ $lapsoSeleccionado->numero }})
                                        </button>
                                    </span>
                                @endif
                            @endif
                        @endcan
                    </div>
                </div>
            @endif

            @if ($escalas->isNotEmpty())
                <div class="escala-chips">
                    <span class="text-muted small align-self-center me-1"><i class="fas fa-info-circle"></i> Escala del año:</span>
                    @foreach ($escalas as $esc)
                        <span class="escala-chip">{{ $esc->letra }}: {{ $esc->nota_desde }}–{{ $esc->nota_hasta }} ({{ $esc->descripcion }})</span>
                    @endforeach
                </div>
            @endif

            @if (! $puedeEditar)
                <div class="alert alert-warning alert-fluida">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    <strong>Carga bloqueada (solo lectura):</strong>
                    solo puedes cargar o editar notas cuando el año escolar está activo y el {{ $esCualitativa ? 'lapso' : 'corte' }} está abierto.
                </div>
            @endif

            @if (! $esCualitativa)
                <div class="resumen-bar">
                    <div><i class="fas fa-users me-1"></i> Estudiantes activos: <strong>{{ $estudiantes->count() }}</strong></div>
                    <div><i class="fas fa-check-circle text-success me-1"></i> Aprobados (&ge; {{ $notaAprobatoria }}): <strong id="cntAprobados">0</strong></div>
                    <div><i class="fas fa-times-circle text-danger me-1"></i> Reprobados (&lt; {{ $notaAprobatoria }}): <strong id="cntReprobados">0</strong></div>
                    <div><i class="fas fa-hourglass-half text-muted me-1"></i> Sin nota: <strong id="cntSinNota">0</strong></div>
                </div>
            @endif

            @if ($cargaSeleccionada && (($esCualitativa && $lapsoSeleccionado) || (! $esCualitativa && $corteSeleccionado)))
                @php
                    $formAction = $esCualitativa
                        ? route('admin.calificaciones.guardar_literal', [$cargaSeleccionada, $lapsoSeleccionado])
                        : route('admin.calificaciones.guardar_corte', [$cargaSeleccionada, $corteSeleccionado]);
                @endphp

                <div class="card-modern">
                    <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div class="header-left d-flex align-items-center gap-3">
                            <div class="header-icon"><i class="fas fa-list-ol"></i></div>
                            <div>
                                <h3 class="mb-0">
                                    {{ $esCualitativa ? 'Planilla cualitativa · ' . $lapsoSeleccionado->nombre : 'Planilla de notas · ' . $corteSeleccionado->nombre . ' · ' . $corteSeleccionado->lapso->nombre }}
                                </h3>
                                <p class="mb-0 text-muted">
                                    {{ $esCualitativa ? 'Calificación por letra (no entra al promedio numérico)' : "Enteros del {$notaMin} al {$notaMax} · Aprueba con {$notaAprobatoria} · Celdas vacías se guardan como 0" }}
                                </p>
                            </div>
                        </div>
                        <div style="min-width: 260px;">
                            <input type="search" id="buscarEstudiante" class="form-control form-control-sm"
                                placeholder="Buscar estudiante por nombre o cédula...">
                        </div>
                    </div>

                    <div class="card-body-modern">
                        @if ($estudiantes->isEmpty())
                            <div class="empty-state">
                                <div class="empty-icon"><i class="fas fa-user-slash"></i></div>
                                <h4>No hay estudiantes activos en esta sección/grupo</h4>
                                <p>Verifica que existan inscripciones activas asignadas a esta carga en el año escolar.</p>
                            </div>
                        @else
                            <form action="{{ $formAction }}" method="POST" id="formNotasLote" novalidate>
                                @csrf
                                @if (! $esCualitativa)
                                    <input type="hidden" name="rellenar_vacios_cero" value="1">
                                @endif

                                {{-- Total de clases impartidas por el docente en el Lapso (para % Ina. del boletín) --}}
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-3 rounded"
                                    style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <div>
                                        <label for="clases_impartidas" class="fw-bold mb-0" style="color: #1e293b;">
                                            <i class="fas fa-chalkboard-teacher text-primary me-1"></i>
                                            Clases impartidas en Lapso {{ $lapsoSeleccionado->numero }}:
                                        </label>
                                        <small class="d-block text-muted">
                                            Se usa para calcular el porcentaje de inasistencias (<code>Ina. {{ $lapsoSeleccionado->numero }}</code>) del boletín. Si el estudiante asistió a todas las clases, deja sus inasistencias vacías.
                                        </small>
                                    </div>
                                    <div style="width: 170px;">
                                        <input type="number"
                                            id="clases_impartidas"
                                            name="clases_impartidas"
                                            class="form-control form-control-sm text-center fw-bold"
                                            min="1" max="300" step="1"
                                            placeholder="Ej: 10"
                                            value="{{ old('_modal') ? ($clasesImpartidas ?? '') : old('clases_impartidas', $clasesImpartidas ?? '') }}"
                                            @disabled(! $puedeEditar || ! auth()->user()->can('calificaciones.gestionar'))>
                                        @error('clases_impartidas')
                                            <small class="mensaje-error">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="table-wrapper">
                                    <table class="table-modern">
                                        <thead>
                                            <tr>
                                                <th style="text-align: center; width: 60px">N°</th>
                                                <th>Cédula</th>
                                                <th>Apellidos y Nombres</th>
                                                <th style="text-align: center; width: 140px">
                                                    {{ $esCualitativa ? 'Letra (A–E)' : "Nota ({$notaMin}–{$notaMax})" }}
                                                </th>
                                                @if (! $esCualitativa)
                                                    <th style="text-align: center; width: 125px">
                                                        Art. 112<br>
                                                        <small class="text-muted fw-normal">(opcional)</small>
                                                    </th>
                                                @endif
                                                <th style="text-align: center; width: 155px">
                                                    Inasistencias<br>
                                                    <small class="text-muted fw-normal">(opcional)</small>
                                                </th>
                                                <th>Observación</th>
                                                <th style="text-align: center; width: 120px">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($estudiantes as $idx => $inscripcion)
                                                @php
                                                    $persona = $inscripcion->alumno?->persona;
                                                    $cedula = $persona?->numero_documento ?? '—';
                                                    $nombreCompleto = trim(($persona?->primer_apellido ?? '') . ' ' . ($persona?->segundo_apellido ?? '') . ', ' . ($persona?->primer_nombre ?? '') . ' ' . ($persona?->segundo_nombre ?? ''));
                                                    $registro = $notasActuales->get($inscripcion->id);
                                                    $notaMostrada = old('_modal') ? ($registro?->nota_corte ?? '') : old("notas.{$idx}.nota", $registro?->nota_corte ?? '');
                                                    $art112Db = (! $esCualitativa && $registro?->nota_art_112 !== null) ? (int) $registro->nota_art_112 : '';
                                                    $art112Mostrada = old('_modal') ? $art112Db : old("notas.{$idx}.nota_art_112", $art112Db);
                                                    $literalMostrada = old('_modal') ? ($registro?->literal ?? '') : old("notas.{$idx}.literal", $registro?->literal ?? '');
                                                    $inasValorDb = $registro?->inasistencias ? (int) $registro->inasistencias : '';
                                                    $inasMostrada = old('_modal') ? $inasValorDb : old("notas.{$idx}.inasistencias", $inasValorDb);
                                                    $inasOtros = $esCualitativa ? 0 : (int) ($inasistenciasOtrosCortes->get($inscripcion->id) ?? 0);
                                                    $obsMostrada = old('_modal') ? ($registro?->observacion ?? '') : old("notas.{$idx}.observacion", $registro?->observacion ?? '');
                                                @endphp
                                                <tr class="fila-estudiante" data-texto="{{ strtolower($cedula . ' ' . $nombreCompleto) }}">
                                                    <td style="text-align: center"><strong>{{ $inscripcion->numero_lista ?? ($idx + 1) }}</strong></td>
                                                    <td>{{ $cedula }}</td>
                                                    <td>{{ $nombreCompleto }}</td>
                                                    <td style="text-align: center">
                                                        <input type="hidden" name="notas[{{ $idx }}][inscripcion_id]" value="{{ $inscripcion->id }}">
                                                        @if ($esCualitativa)
                                                            <select class="form-select form-select-sm text-center fw-bold"
                                                                name="notas[{{ $idx }}][literal]"
                                                                @disabled(! $puedeEditar || ! auth()->user()->can('calificaciones.gestionar'))>
                                                                <option value="">—</option>
                                                                @foreach ($escalas as $esc)
                                                                    <option value="{{ $esc->letra }}" @selected(strtoupper((string) $literalMostrada) === strtoupper($esc->letra))>
                                                                        {{ $esc->letra }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        @else
                                                            <input type="number"
                                                                class="form-control form-control-sm input-nota"
                                                                name="notas[{{ $idx }}][nota]"
                                                                min="0"
                                                                max="{{ $notaMax }}"
                                                                step="1"
                                                                value="{{ $notaMostrada }}"
                                                                placeholder="0"
                                                                @disabled(! $puedeEditar || ! auth()->user()->can('calificaciones.gestionar'))>
                                                            <small class="mensaje-error"></small>
                                                        @endif
                                                    </td>
                                                    @if (! $esCualitativa)
                                                        <td style="text-align: center">
                                                            <input type="number"
                                                                class="form-control form-control-sm input-nota-art112"
                                                                style="max-width: 90px; text-align: center; font-weight: 700; margin: 0 auto;"
                                                                name="notas[{{ $idx }}][nota_art_112]"
                                                                min="{{ $notaMin }}"
                                                                max="{{ $notaMax }}"
                                                                step="1"
                                                                value="{{ $art112Mostrada }}"
                                                                placeholder="—"
                                                                @disabled(! $puedeEditar || ! auth()->user()->can('calificaciones.gestionar'))>
                                                            <small class="mensaje-error"></small>
                                                        </td>
                                                    @endif
                                                    <td style="text-align: center">
                                                        <input type="number"
                                                            class="form-control form-control-sm text-center input-inasistencia"
                                                            style="max-width: 90px; margin: 0 auto;"
                                                            name="notas[{{ $idx }}][inasistencias]"
                                                            data-otros-cortes="{{ $inasOtros }}"
                                                            min="0" max="255" step="1"
                                                            value="{{ $inasMostrada }}"
                                                            placeholder="—"
                                                            @disabled(! $puedeEditar || ! auth()->user()->can('calificaciones.gestionar'))>
                                                        <small class="d-block text-muted preview-ina" style="font-size: 0.72rem;"></small>
                                                    </td>
                                                    <td>
                                                        <input type="text"
                                                            class="form-control form-control-sm"
                                                            name="notas[{{ $idx }}][observacion]"
                                                            maxlength="500"
                                                            value="{{ $obsMostrada }}"
                                                            placeholder="Observación opcional..."
                                                            @disabled(! $puedeEditar || ! auth()->user()->can('calificaciones.gestionar'))>
                                                    </td>
                                                    <td style="text-align: center">
                                                        <div class="action-buttons">
                                                            @can('calificaciones.gestionar')
                                                                @if ($puedeEditar)
                                                                    <button type="button" class="action-btn btn-edit" data-bs-toggle="modal"
                                                                        data-bs-target="#notaIndividual{{ $inscripcion->id }}" title="Cargar / editar individual">
                                                                        <i class="fas fa-user-edit"></i>
                                                                    </button>
                                                                @endif
                                                            @endcan
                                                            <button type="button" class="action-btn btn-view" data-bs-toggle="modal"
                                                                data-bs-target="#historialNota{{ $inscripcion->id }}" title="Ver historial de cambios">
                                                                <i class="fas fa-history"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @can('calificaciones.gestionar')
                                    @if ($puedeEditar)
                                        <div class="d-flex justify-content-end mt-3">
                                            <button type="submit" class="btn-primary-modern">
                                                <i class="fas fa-save me-1"></i> Guardar notas de la sección
                                            </button>
                                        </div>
                                    @endif
                                @endcan
                            </form>
                        @endif
                    </div>
                </div>

                @foreach ($estudiantes as $inscripcion)
                    @php
                        $persona = $inscripcion->alumno?->persona;
                        $cedula = $persona?->numero_documento ?? '—';
                        $nombreCompleto = trim(($persona?->primer_apellido ?? '') . ' ' . ($persona?->segundo_apellido ?? '') . ', ' . ($persona?->primer_nombre ?? '') . ' ' . ($persona?->segundo_nombre ?? ''));
                        $registro = $notasActuales->get($inscripcion->id);
                    @endphp
                    @can('calificaciones.gestionar')
                        @if ($puedeEditar)
                            @include('admin.notas.calificaciones.modales.individualModal')
                        @endif
                    @endcan
                    @include('admin.notas.calificaciones.modales.historialModal')
                @endforeach
            @endif

            @can('calificaciones.gestionar')
                @if ($cargaSeleccionada && $lapsoSeleccionado && $puedeEditar && ($esCualitativa || $corteSeleccionado))
                    <div class="modal fade" id="modalImportarExcel" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content modal-modern" style="overflow: hidden;">
                                <div class="modal-header-edit" style="padding: 1.25rem 1.5rem;">
                                    <div class="modal-icon-edit" style="width: 48px; height: 48px; font-size: 1.35rem; margin-bottom: 0.5rem;">
                                        <i class="fas fa-file-excel"></i>
                                    </div>
                                    <h5 class="modal-title-edit" style="font-size: 1.25rem;">Importar Notas desde Excel</h5>
                                    <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <form method="POST"
                                    action="{{ $esCualitativa
                                        ? route('admin.calificaciones.importar_literal', [$cargaSeleccionada, $lapsoSeleccionado])
                                        : route('admin.calificaciones.importar_corte', [$cargaSeleccionada, $corteSeleccionado]) }}"
                                    enctype="multipart/form-data">
                                    @csrf
                                    <div class="modal-body-edit" style="overflow-y: auto; max-height: 60vh; padding: 1.25rem 1.5rem;">
                                        @php
                                            $impAreaNom = $cargaSeleccionada->tipo === \App\Enums\TipoAsignacionNota::GrupoEstable
                                                ? '[Grupo Estable] ' . ($cargaSeleccionada->grupoEstable?->nombre_grupo_estable ?? '—')
                                                : ($cargaSeleccionada->areaFormacion?->nombre_area_formacion ?? '—');
                                            $impSecNom = $cargaSeleccionada->gradoSeccion
                                                ? trim(($cargaSeleccionada->gradoSeccion->grado?->nombre_grado ?? '') . ' ' . ($cargaSeleccionada->gradoSeccion->seccion?->nombre ?? ''))
                                                : 'Grupo Estable';
                                        @endphp
                                        <div class="p-2 px-3 mb-3 rounded small" style="background: #f8fafc; border: 1px solid #cbd5e1;">
                                            <div><strong>Docente:</strong> {{ $cargaSeleccionada->docente?->nombre_completo ?? '—' }} (<strong>C.I. {{ $cargaSeleccionada->docente?->persona?->numero_documento ?? '—' }}</strong>)</div>
                                            <div><strong>Año y Sección:</strong> {{ $impSecNom }} · <strong>Materia:</strong> {{ $impAreaNom }}</div>
                                            <div><strong>Destino:</strong> {{ $esCualitativa ? $lapsoSeleccionado->nombre : "Corte {$corteSeleccionado->numero} · {$lapsoSeleccionado->nombre}" }}</div>
                                        </div>

                                        <div class="alert alert-info mb-3" style="display: block;">
                                            <strong>Formatos compatibles (.xlsx o .csv) con validación automática de Materia, Sección y Cédula del Docente:</strong>
                                            <ul class="mb-0 mt-1 ps-3 small">
                                                <li>La <strong>Plantilla Excel</strong> descargada aquí (con las cédulas ya precargadas).</li>
                                                <li>El formato oficial <strong>Registro Informativo de los Procesos de Aprendizaje</strong> (incluso multi-hoja: detecta automáticamente las cédulas de esta sección y el <strong>{{ $esCualitativa ? "Lapso {$lapsoSeleccionado->numero}" : "Corte {$corteSeleccionado->numero}" }}</strong>).</li>
                                            </ul>
                                        </div>

                                        <div class="mb-3">
                                            <label for="archivo_excel" class="form-label-modern">
                                                Archivo Excel (.xlsx) o CSV (.csv) <span class="required-badge">*</span>
                                            </label>
                                            <input type="file" id="archivo_excel" name="archivo_excel"
                                                accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                                                class="form-control" required>
                                        </div>

                                        <div class="mb-0">
                                            <label for="imp_clases" class="form-label-modern">Clases impartidas en el lapso (opcional)</label>
                                            <input type="number" id="imp_clases" name="clases_impartidas"
                                                class="form-control-modern" min="1" max="200"
                                                value="{{ $clasesImpartidas }}" placeholder="Ej: 10">
                                            <small class="text-muted">Se usa con las inasistencias del archivo para el % Ina. del boletín.</small>
                                        </div>
                                    </div>
                                    <div class="modal-footer-edit" style="padding: 1rem 1.5rem; background: #ffffff;">
                                        <div class="footer-buttons d-flex justify-content-end gap-2">
                                            <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                                            <button type="submit" class="btn btn-success fw-bold px-4">
                                                <i class="fas fa-upload me-1"></i> Importar Notas
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @endcan
        @endif
    </div>
@stop

@section('js')
    @include('admin.lapsos._reabrir_modal')
    @include('admin.lapsos._validacion_tiempo_real')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const notaMin = {{ $notaMin }};
            const notaMax = {{ $notaMax }};
            const notaAprob = {{ $notaAprobatoria }};
            const maxIna = {{ $config ? $config->porcentajeMaxInasistencias() : 70 }};

            const buscador = document.getElementById('buscarEstudiante');
            if (buscador) {
                buscador.addEventListener('input', () => {
                    const q = buscador.value.trim().toLowerCase();
                    document.querySelectorAll('tr.fila-estudiante').forEach((tr) => {
                        tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                    });
                });
            }

            const inputsNota = document.querySelectorAll('.input-nota');

            function validarInput(input) {
                const raw = input.value.trim();
                const aviso = input.parentElement.querySelector('.mensaje-error');
                input.classList.remove('campo-invalido', 'nota-aprobada', 'nota-reprobada');
                if (aviso) aviso.textContent = '';

                if (raw === '') return true;

                if (!/^\d+$/.test(raw)) {
                    input.classList.add('campo-invalido');
                    if (aviso) aviso.textContent = 'Debe ser un número entero.';
                    return false;
                }

                const val = parseInt(raw, 10);
                const minPermitido = input.classList.contains('input-nota') ? 0 : notaMin;
                if (val < minPermitido || val > notaMax) {
                    input.classList.add('campo-invalido');
                    if (aviso) aviso.textContent = `Debe estar entre ${minPermitido} y ${notaMax}.`;
                    return false;
                }

                input.classList.add(val >= notaAprob ? 'nota-aprobada' : 'nota-reprobada');
                return true;
            }

            function actualizarContadores() {
                let aprob = 0, reprob = 0, sin = 0;
                inputsNota.forEach((input) => {
                    const raw = input.value.trim();
                    if (raw === '') { sin++; return; }
                    if (/^\d+$/.test(raw)) {
                        const val = parseInt(raw, 10);
                        if (val >= 0 && val <= notaMax) {
                            if (val >= notaAprob) aprob++; else reprob++;
                        }
                    }
                });
                const eA = document.getElementById('cntAprobados');
                const eR = document.getElementById('cntReprobados');
                const eS = document.getElementById('cntSinNota');
                if (eA) eA.textContent = aprob;
                if (eR) eR.textContent = reprob;
                if (eS) eS.textContent = sin;
            }

            const inputsArt112 = document.querySelectorAll('.input-nota-art112');

            inputsNota.forEach((input) => {
                validarInput(input);
                input.addEventListener('input', () => {
                    validarInput(input);
                    actualizarContadores();
                });
            });
            inputsArt112.forEach((input) => {
                validarInput(input);
                input.addEventListener('input', () => validarInput(input));
            });
            actualizarContadores();

            const formLote = document.getElementById('formNotasLote');
            if (formLote && (inputsNota.length > 0 || inputsArt112.length > 0)) {
                formLote.addEventListener('submit', (evento) => {
                    let primeroInvalido = null;
                    [...inputsNota, ...inputsArt112].forEach((input) => {
                        if (!validarInput(input) && !primeroInvalido) primeroInvalido = input;
                    });
                    if (primeroInvalido) {
                        evento.preventDefault();
                        primeroInvalido.focus();
                    }
                });
            }

            document.querySelectorAll('form.form-nota-individual').forEach((form) => {
                if (form.dataset.cualitativa === '1') return;
                ValidacionTiempoReal(form, (f) => {
                    const e = {};
                    const raw = f.querySelector('[name="notas[0][nota]"]').value.trim();
                    if (raw === '') e['notas[0][nota]'] = 'Debes indicar la nota.';
                    else if (!/^\d+$/.test(raw)) e['notas[0][nota]'] = 'Debe ser un número entero (sin decimales).';
                    else if (+raw < notaMin || +raw > notaMax) {
                        e['notas[0][nota]'] = `La nota debe estar entre ${notaMin} y ${notaMax}.`;
                    }
                    return e;
                });
            });

            // Vista previa en vivo del % de inasistencias del lapso
            const inputClases = document.getElementById('clases_impartidas');
            const inputsIna = document.querySelectorAll('.input-inasistencia');

            function actualizarPreviewInasistencias() {
                const clases = parseInt(inputClases?.value || '', 10);
                inputsIna.forEach((inp) => {
                    const preview = inp.parentElement.querySelector('.preview-ina');
                    if (!preview) return;
                    const actual = parseInt(inp.value || '0', 10) || 0;
                    const otros = parseInt(inp.dataset.otrosCortes || '0', 10) || 0;
                    const totalLapso = actual + otros;

                    preview.classList.remove('text-danger', 'fw-bold');
                    preview.classList.add('text-muted');
                    if (totalLapso <= 0) {
                        preview.textContent = '';
                    } else if (!isNaN(clases) && clases > 0) {
                        const pct = Math.min(100, Math.round((totalLapso * 10000) / clases) / 100);
                        const txt = `Ina. lapso: ${pct.toFixed(2).replace(/\.00$/, '')}% (${totalLapso}/${clases})`;
                        if (maxIna > 0 && pct >= maxIna) {
                            preview.textContent = `${txt} · Aplazado`;
                            preview.classList.remove('text-muted');
                            preview.classList.add('text-danger', 'fw-bold');
                        } else {
                            preview.textContent = txt;
                        }
                    } else {
                        preview.textContent = `Total lapso: ${totalLapso}`;
                    }
                });
            }

            inputClases?.addEventListener('input', actualizarPreviewInasistencias);
            inputsIna.forEach((inp) => inp.addEventListener('input', actualizarPreviewInasistencias));
            actualizarPreviewInasistencias();

            if (window.bootstrap?.Tooltip) {
                document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new window.bootstrap.Tooltip(el));
            }
        });
    </script>
@stop
