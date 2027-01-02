@extends('adminlte::page')

@section('title', 'Revisar calendario académico')

@section('css')
    @include('calendario_academico._colores_lapsos')
    <style>
        .calendario-cabecera-semana,
        .calendario-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
        }

        .calendario-cabecera-semana > div {
            text-align: center;
            font-weight: 600;
            padding: 6px 0;
            color: #6c757d;
            font-size: 0.85rem;
        }

        .celda-dia {
            min-height: 90px;
            border: 1px solid #e9ecef;
            padding: 4px;
            overflow: hidden;
            background: #fff;
            position: relative;
        }

        .celda-vacia { background: #fafafa; }

        .celda-con-eventos { cursor: pointer; transition: background-color 0.15s ease-in-out; }
        .celda-con-eventos:hover { background-color: #f0f7ff; }

        /* Indicador de "hoy" */
        .celda-hoy {
            border: 2px solid #007bff;
        }
        .celda-hoy .numero-dia {
            background: #007bff;
            color: #fff;
            display: inline-block;
            width: 20px;
            height: 20px;
            line-height: 20px;
            text-align: center;
            border-radius: 50%;
        }

        .numero-dia { font-size: 0.8rem; color: #495057; margin-bottom: 2px; }

        .evento-chip {
            font-size: 0.7rem;
            padding: 1px 5px;
            border-radius: 4px;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #fff;
        }
        .evento-chip.evento-no-laborable { background-color: #dc3545; }
        .evento-chip.evento-dudoso { background-color: #ffc107; color: #212529; }
        .evento-chip.evento-confirmado { background-color: #28a745 !important; color: #fff !important; }

        .calendario-leyenda-punto {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 2px;
        }

        /*  Vista semanal: misma cuadrícula, pero celdas más altas y
           texto completo  */
        .semana-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
        }
        .semana-grid .celda-dia {
            min-height: 220px;
        }
        .semana-grid .evento-chip {
            white-space: normal;
            font-size: 0.75rem;
            padding: 3px 6px;
        }

        /*  Modal de detalle del día  */
        #modal-dia-cuerpo .fila-evento { padding: 12px 0; }
        #modal-dia-cuerpo .fila-evento:not(:last-child) { border-bottom: 1px solid #e9ecef; }
        #modal-dia-cuerpo .fila-evento-texto { display: block; margin-bottom: 8px; word-break: break-word; font-size: 1.15rem; font-weight: 700; color: #1f2937; }
        #modal-dia-cuerpo .fila-evento-badges { margin-bottom: 10px; }
        #modal-dia-cuerpo .fila-evento-badges .badge { margin-right: 4px; margin-bottom: 4px; font-weight: 500; }
        #modal-dia-cuerpo .badge-light { background-color: #e9ecef; color: #495057; border: 1px solid #dee2e6; }
        #modal-dia-cuerpo .fila-evento-accion { display: flex; justify-content: flex-end; gap: 8px; }
        #modal-dia-cuerpo .fila-evento-accion .btn { min-width: 90px; }

        /* Pestañas Calendario / Semana: más visibles */
        #tabs-revision { border-bottom: 2px solid #e5e7eb; margin-bottom: 1rem; gap: 0.5rem; }
        #tabs-revision .nav-link {
            font-size: 1.05rem; font-weight: 600; color: #4b5563;
            border: none; border-bottom: 3px solid transparent;
            border-radius: 8px 8px 0 0; padding: 0.65rem 1.25rem;
        }
        #tabs-revision .nav-link:hover { color: #4f46e5; background-color: #eef2ff; }
        #tabs-revision .nav-link.active { color: #4f46e5; background-color: #eef2ff; border-bottom-color: #4f46e5; }

        /*  Selector de colores  */
        .selector-colores {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(32px, 1fr));
            gap: 8px;
        }
        .selector-colores .swatch {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            border: 2px solid transparent;
            position: relative;
        }
        .selector-colores .swatch.seleccionado {
            border-color: #212529;
        }
        .selector-colores .swatch.seleccionado::after {
            content: "\2713";
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 14px;
            text-shadow: 0 0 2px rgba(0,0,0,0.6);
        }

        /*  Estilos de Drag & Drop y Paleta de Eventos  */
        .palette-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            margin-bottom: 20px;
        }

        .palette-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            row-gap: 6px;
            column-gap: 8px;
        }

        .palette-title > span:first-child {
            white-space: nowrap;
        }

        .palette-items-container {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 16px;
        }

        .palette-badge-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #ffffff;
            cursor: grab;
            user-select: none;
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.12);
        }

        .palette-badge-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.18);
        }

        .palette-badge-item:active,
        .palette-badge-item.dragging-palette {
            cursor: grabbing;
            opacity: 0.6;
            transform: scale(0.96);
        }

        .palette-badge-item .drag-handle {
            font-size: 0.75rem;
            opacity: 0.7;
        }

        .palette-badge-item .btn-remove-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.35);
            color: #ffffff;
            font-size: 10px;
            cursor: pointer;
            margin-left: 2px;
            line-height: 1;
            transition: background-color 0.15s ease;
        }
        .palette-badge-item .btn-remove-badge:hover {
            background: rgba(0, 0, 0, 0.4);
        }

        .custom-badge-form {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 12px;
        }

        .form-group-badge .badge-form-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            color: #495057;
            margin-bottom: 4px;
        }

        .form-group-badge .badge-form-radio-label {
            font-size: 0.78rem;
        }

        .selector-colores-sm {
            grid-template-columns: repeat(auto-fill, minmax(20px, 1fr));
            gap: 5px;
        }

        .selector-colores-sm .swatch {
            width: 20px;
            height: 20px;
        }

        .selector-colores-sm .swatch.seleccionado::after {
            font-size: 10px;
        }

        /* Target Drop Cell */
        .celda-dia {
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .celda-dia.drag-over {
            border: 2px dashed #007bff !important;
            background-color: #eef6ff !important;
            box-shadow: inset 0 0 8px rgba(0, 123, 255, 0.18);
        }

        /* Event Chips inside calendar cells */
        .evento-chip {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            gap: 4px;
            cursor: grab;
            user-select: none;
            transition: transform 0.1s ease, opacity 0.1s ease;
        }

        .evento-chip:active,
        .evento-chip.chip-dragging {
            cursor: grabbing;
            opacity: 0.4;
        }

        .evento-chip .chip-text {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex-grow: 1;
        }

        .evento-chip .btn-eliminar-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.2);
            color: #ffffff;
            font-size: 11px;
            line-height: 1;
            cursor: pointer;
            flex-shrink: 0;
            transition: background-color 0.15s ease;
        }

        .evento-chip .btn-eliminar-chip:hover {
            background: rgba(0, 0, 0, 0.6);
            color: #ffffff;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
@stop







@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div>
                    <h1 class="title-main">Revisar calendario académico</h1>
                    <p class="title-subtitle">
                        {{ \Carbon\Carbon::parse($calendario->anioEscolar->inicio_anio_escolar)->format('Y') }} -
                        {{ \Carbon\Carbon::parse($calendario->anioEscolar->cierre_anio_escolar)->format('Y') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">

        {{-- Alerta de éxito con estilo moderno --}}
        @if (session('exito'))
            <div class="alerts-container">
                <div class="alert-modern alert-success alert alert-dismissible fade show" role="alert">
                    <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="alert-content">
                        <h4>Éxito</h4>
                        <p>{{ session('exito') }}</p>
                    </div>
                    <button type="button" class="alert-close btn-close" data-dismiss="alert" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif

        <div class="card-modern">
            {{-- Cabecera de la tarjeta --}}
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <i class="fas fa-list-ul"></i>
                    </div>
                    <div>
                        <h3 class="mb-0">Revisión de días</h3>
                        <p class="mb-0 text-muted">
                            {{ $calendario->dias()->count() }} candidatos detectados
                        </p>
                    </div>
                </div>
                <div class="header-right d-flex align-items-center gap-2 flex-wrap">
                    @if ($calendario->estaConfirmado())
                        <span class="status-badge status-active">
                            <span class="status-dot"></span> Confirmado
                            <span class="text-muted ms-1" style="font-size:0.8rem;">
                                el {{ $calendario->fecha_confirmacion?->format('d/m/Y') }}
                            </span>
                        </span>
                    @else
                        <span class="status-badge status-inactive">
                            <span class="status-dot"></span> Pendiente de revisión
                        </span>
                    @endif

                    <a href="{{ route('admin.calendario_academico.eventos_anuales.index') }}" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-sync-alt mr-1"></i> Eventos Anuales y Feriados
                    </a>

                    <a href="{{ route('admin.calendario_academico.pdf', $calendario) }}" target="_blank" class="btn btn-sm btn-danger">
                        <i class="fas fa-file-pdf mr-1"></i> Calendario Escolar (PDF)
                    </a>

                    @if ($lapsos->isNotEmpty())
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-primary dropdown-toggle" data-toggle="dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-calendar-week mr-1"></i> Cronograma (PDF)
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                                @foreach ($lapsos as $lap)
                                    <a class="dropdown-item" target="_blank"
                                        href="{{ route('admin.calendario_academico.cronograma_pdf', [$calendario, $lap]) }}">
                                        <i class="fas fa-file-pdf text-danger mr-1"></i> {{ $lap->nombre }} ({{ $lap->fecha_inicio->format('d/m') }} al {{ $lap->fecha_fin->format('d/m') }})
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <button class="btn-create" onclick="window.location='{{ route('admin.calendario_academico.index') }}'">
                        <i class="fas fa-arrow-left"></i> Volver al listado
                    </button>
                </div>

            </div>

            {{-- Pestañas --}}
            <ul class="nav nav-tabs" id="tabs-revision" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="tab-calendario-link" data-toggle="tab" href="#tab-calendario" role="tab">                        <i class="fas fa-calendar-alt mr-1"></i> Calendario
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-semana-link" data-toggle="tab" href="#tab-semana" role="tab">
                        <i class="fas fa-calendar-week mr-1"></i> Semana
                    </a>
                </li>

            </ul>

            <div class="tab-content">
                {{--  VISTA DE CALENDARIO   --}}
                <div class="tab-pane fade show active" id="tab-calendario" role="tabpanel">
                    <div class="card-body">
                        <div class="row align-items-start">
                            {{-- Panel lateral: Paleta de Eventos (a la derecha) --}}
                            <div class="col-lg-3 col-md-4 mb-3 order-2">
                                <div class="palette-card">
                                    <div class="palette-title">
                                        <span><i class="fas fa-grip-vertical text-primary mr-1"></i> Paleta de Eventos</span>
                                        <span class="badge badge-primary" style="font-size: 0.7rem;">Drag & Drop</span>
                                    </div>
                                    <p class="text-muted small mb-2" style="font-size: 0.78rem;">
                                        Arrastra un evento y suéltalo sobre cualquier día del calendario.
                                    </p>

                                    <div id="palette-items-mes" class="palette-items-container"></div>

                                    <div class="custom-badge-form mt-2">
                                        <label class="form-label text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                                            <i class="fas fa-plus-circle mr-1"></i> Crear Badge Personalizado
                                        </label>

                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" id="input-badge-nombre-mes" class="form-control" placeholder="Ej: Entrega de Notas" maxlength="40">
                                        </div>

                                        <div class="form-group-badge mb-2">
                                            <label class="badge-form-label">¿Es efeméride?</label>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-efemeride-mes" id="badge-efemeride-si-mes" value="1">
                                                <label class="custom-control-label badge-form-radio-label" for="badge-efemeride-si-mes">Sí</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-efemeride-mes" id="badge-efemeride-no-mes" value="0" checked>
                                                <label class="custom-control-label badge-form-radio-label" for="badge-efemeride-no-mes">No</label>
                                            </div>
                                        </div>

                                        <div class="form-group-badge mb-2">
                                            <label class="badge-form-label">Tipo de día</label>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-tipo-mes" id="badge-tipo-laborable-mes" value="0" checked>
                                                <label class="custom-control-label badge-form-radio-label" for="badge-tipo-laborable-mes">Laborable</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-tipo-mes" id="badge-tipo-no-laborable-mes" value="1">
                                                <label class="custom-control-label badge-form-radio-label" for="badge-tipo-no-laborable-mes">No laborable</label>
                                            </div>
                                        </div>

                                        <div class="form-group-badge mb-2 d-none" id="grupo-badge-aplica-a-mes">
                                            <label class="badge-form-label">Aplica a</label>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-aplica-a-mes" id="badge-aplica-ambos-mes" value="ambos" checked>
                                                <label class="custom-control-label badge-form-radio-label" for="badge-aplica-ambos-mes">Ambos</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-aplica-a-mes" id="badge-aplica-docentes-mes" value="docentes">
                                                <label class="custom-control-label badge-form-radio-label" for="badge-aplica-docentes-mes">Docentes</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-aplica-a-mes" id="badge-aplica-estudiantes-mes" value="estudiantes">
                                                <label class="custom-control-label badge-form-radio-label" for="badge-aplica-estudiantes-mes">Estudiantes</label>
                                            </div>
                                        </div>

                                        <div class="form-group-badge mb-2" id="grupo-badge-color-mes">
                                            <label class="badge-form-label">Color</label>
                                            <div id="selector-colores-badge-mes" class="selector-colores selector-colores-sm"></div>
                                            <input type="hidden" id="badge-color-mes" value="gris">
                                        </div>

                                        <button type="button" id="btn-crear-badge-mes" class="btn btn-sm btn-outline-primary btn-block" style="font-size: 0.78rem;">
                                            <i class="fas fa-plus mr-1"></i> Agregar a paleta
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Matriz del Calendario (a la izquierda) --}}
                            <div class="col-lg-9 col-md-8 order-1">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <button type="button" id="btn-mes-anterior" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-chevron-left"></i> Mes anterior
                                    </button>
                                    <h4 id="calendario-titulo" class="mb-0 text-capitalize"></h4>
                                    <div>
                                        @can('calendario_academico.gestionar')
                                            <button type="button" id="btn-config-hitos" class="btn btn-outline-secondary btn-sm mr-2"
                                                    data-toggle="modal" data-target="#modalHitosSistema"
                                                    data-bs-toggle="modal" data-bs-target="#modalHitosSistema">
                                                <i class="fas fa-sliders-h"></i> Configurar Hitos
                                            </button>
                                        @endcan
                                        <button type="button" id="btn-nuevo-evento" class="btn btn-primary btn-sm mr-2">
                                            <i class="fas fa-plus"></i> Nuevo evento
                                        </button>
                                        <button type="button" id="btn-mes-siguiente" class="btn btn-outline-secondary btn-sm">
                                            Mes siguiente <i class="fas fa-chevron-right"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="calendario-cabecera-semana">
                                    <div>Lu</div><div>Ma</div><div>Mi</div><div>Ju</div><div>Vi</div><div>Sá</div><div>Do</div>
                                </div>
                                <div id="calendario-grid" class="calendario-grid"></div>

                                <div class="mt-3">
                                    <span class="calendario-leyenda-punto" style="background:#dc3545"></span> No laborable (ambos)
                                    <span class="calendario-leyenda-punto ml-3" style="background:#0047AB"></span> No laborable (docentes)
                                    <span class="calendario-leyenda-punto ml-3" style="background:#B57EDC"></span> No laborable (estudiantes)
                                    <span class="calendario-leyenda-punto ml-3" style="background:#117A8B"></span> Efeméride
                                    <span class="text-muted ml-3">— Arrastra eventos de la paleta o haz clic en un día para gestionarlo</span>
                                </div>
                                    @if ($lapsos->isNotEmpty())
                                       <div class="mt-2">
                                           @foreach ($lapsos as $lapso)
                                               <span class="leyenda-lapso">
                                                   <span class="muestra lapso-color-{{ ($lapso->numero - 1) % 4 + 1 }}"></span>
                                                   {{ $lapso->nombre }} ({{ $lapso->fecha_inicio->format('d/m') }} al {{ $lapso->fecha_fin->format('d/m/Y') }})
                                               </span>
                                           @endforeach
                                       </div>
                                   @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{--  VISTA SEMANAL  --}}
                <div class="tab-pane fade" id="tab-semana" role="tabpanel">
                    <div class="card-body">
                        <div class="row align-items-start">
                            {{-- Panel lateral: Paleta de Eventos para Semana (a la derecha) --}}
                            <div class="col-lg-3 col-md-4 mb-3 order-2">
                                <div class="palette-card">
                                    <div class="palette-title">
                                        <span><i class="fas fa-grip-vertical text-primary mr-1"></i> Paleta de Eventos</span>
                                        <span class="badge badge-primary" style="font-size: 0.7rem;">Drag & Drop</span>
                                    </div>
                                    <p class="text-muted small mb-2" style="font-size: 0.78rem;">
                                        Arrastra un evento y suéltalo sobre cualquier día de la semana.
                                    </p>

                                    <div id="palette-items-semana" class="palette-items-container"></div>

                                    <div class="custom-badge-form mt-2">
                                        <label class="form-label text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                                            <i class="fas fa-plus-circle mr-1"></i> Crear Badge Personalizado
                                        </label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" id="input-badge-nombre-semana" class="form-control" placeholder="Ej: Entrega de Notas" maxlength="40">
                                        </div>

                                        <div class="form-group-badge mb-2">
                                            <label class="badge-form-label">¿Es efeméride?</label>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-efemeride-semana" id="badge-efemeride-si-semana" value="1">
                                                <label class="custom-control-label badge-form-radio-label" for="badge-efemeride-si-semana">Sí</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-efemeride-semana" id="badge-efemeride-no-semana" value="0" checked>
                                                <label class="custom-control-label badge-form-radio-label" for="badge-efemeride-no-semana">No</label>
                                            </div>
                                        </div>

                                        <div class="form-group-badge mb-2">
                                            <label class="badge-form-label">Tipo de día</label>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-tipo-semana" id="badge-tipo-laborable-semana" value="0" checked>
                                                <label class="custom-control-label badge-form-radio-label" for="badge-tipo-laborable-semana">Laborable</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-tipo-semana" id="badge-tipo-no-laborable-semana" value="1">
                                                <label class="custom-control-label badge-form-radio-label" for="badge-tipo-no-laborable-semana">No laborable</label>
                                            </div>
                                        </div>

                                        <div class="form-group-badge mb-2 d-none" id="grupo-badge-aplica-a-semana">
                                            <label class="badge-form-label">Aplica a</label>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-aplica-a-semana" id="badge-aplica-ambos-semana" value="ambos" checked>
                                                <label class="custom-control-label badge-form-radio-label" for="badge-aplica-ambos-semana">Ambos</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-aplica-a-semana" id="badge-aplica-docentes-semana" value="docentes">
                                                <label class="custom-control-label badge-form-radio-label" for="badge-aplica-docentes-semana">Docentes</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline">
                                                <input type="radio" class="custom-control-input" name="badge-aplica-a-semana" id="badge-aplica-estudiantes-semana" value="estudiantes">
                                                <label class="custom-control-label badge-form-radio-label" for="badge-aplica-estudiantes-semana">Estudiantes</label>
                                            </div>
                                        </div>

                                        <div class="form-group-badge mb-2" id="grupo-badge-color-semana">
                                            <label class="badge-form-label">Color</label>
                                            <div id="selector-colores-badge-semana" class="selector-colores selector-colores-sm"></div>
                                            <input type="hidden" id="badge-color-semana" value="gris">
                                        </div>

                                        <button type="button" id="btn-crear-badge-semana" class="btn btn-sm btn-outline-primary btn-block" style="font-size: 0.78rem;">
                                            <i class="fas fa-plus mr-1"></i> Agregar a paleta
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Matriz Semanal (a la izquierda) --}}
                            <div class="col-lg-9 col-md-8 order-1">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <button type="button" id="btn-semana-anterior" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-chevron-left"></i> Semana anterior
                                    </button>
                                    <h4 id="semana-titulo" class="mb-0 text-capitalize"></h4>
                                    <button type="button" id="btn-semana-siguiente" class="btn btn-outline-secondary btn-sm">
                                        Semana siguiente <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>

                                <div class="calendario-cabecera-semana">
                                    <div>Lu</div><div>Ma</div><div>Mi</div><div>Ju</div><div>Vi</div><div>Sá</div><div>Do</div>
                                </div>
                                <div id="semana-grid" class="semana-grid"></div>
                            </div>
                        </div>
                    </div>

                </div>






            </div>
        </div>
    </div>



{{--  Modal: detalle del día  --}}
<div class="modal fade" id="modal-dia" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom" style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 40px; height: 40px; border-radius: 50%; background-color: #FEF3C7; color: #92400E;">
                        <i class="fas fa-calendar-day" style="font-size: 1rem;"></i>
                    </div>
                    <h5 class="modal-title m-0 fw-bold text-capitalize" id="modal-dia-titulo" style="color: #1E293B; font-size: 1.05rem;"></h5>
                </div>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4" id="modal-dia-cuerpo" style="background-color: #FFFFFF;"></div>

            <div class="modal-footer d-flex justify-content-between align-items-center px-4 py-3 bg-white border-top" style="border-top-color: #F1F5F9 !important;">
                <button type="button" class="btn-primary-modern" id="btn-agregar-desde-modal">
                    <i class="fas fa-plus me-1"></i>
                    <span>Agregar evento este día</span>
                </button>
                <button type="button" class="btn-secondary-modern" data-dismiss="modal">Cerrar</button>
            </div>

        </div>
    </div>
</div>

@can('calendario_academico.gestionar')
    @include('calendario_academico.modales.hitos_sistema', ['calendario' => $calendario])
@endcan

{{--  Modal: crear / editar evento manual  --}}
<div class="modal fade" id="modal-evento-form" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom" id="modal-evento-form-header" style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0" id="modal-evento-form-icon"
                        style="width: 40px; height: 40px; border-radius: 50%; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-calendar-plus" style="font-size: 1rem;"></i>
                    </div>
                    <h5 class="modal-title m-0 fw-bold" id="modal-evento-form-titulo" style="color: #1E293B; font-size: 1.05rem;">Nuevo evento</h5>
                </div>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4" style="background-color: #FFFFFF;">
                <style>
                    #modal-evento-form .error-message {
                        background: transparent !important;
                        border: none !important;
                        padding: 3px 0 0 0 !important;
                        margin: 0 !important;
                        font-size: 12px !important;
                        color: #DC2626 !important;
                        font-weight: 600 !important;
                    }
                    #modal-evento-form .selector-colores {
                        display: flex !important;
                        flex-wrap: wrap !important;
                        gap: 6px !important;
                        align-items: center !important;
                    }
                    #modal-evento-form .selector-colores > * {
                        width: 24px !important;
                        height: 24px !important;
                        min-width: 24px !important;
                        min-height: 24px !important;
                    }
                </style>

                <div class="p-2 mb-3 d-none" id="evento-form-error" style="background-color: #FEE2E2; color: #991B1B; border-radius: 8px; font-size: 12px; font-weight: 600;">
                    <div class="alert-content"><p class="mb-0"></p></div>
                </div>

                <!-- Fila 1: Nombre del evento (ancho completo) -->
                <div class="mb-3">
                    <div class="floating-group mb-0">
                        <label for="evento-nombre">Nombre del evento *</label>
                        <input type="text" class="form-control" id="evento-nombre" maxlength="255" placeholder=" " autocomplete="off">
                    </div>
                    <div class="error-message" id="error-evento-nombre-vacio">El nombre del evento es obligatorio.</div>
                    <div class="error-message" id="error-evento-nombre-formato">Solo se permiten letras, números, espacios, paréntesis, comas y barras (/).</div>
                    <div class="error-message" id="ok-evento-nombre" style="color: #166534 !important; display:none;">Nombre válido.</div>
                </div>

                <!-- Fila 2: Fecha de inicio + Checkbox rango -->
                <div class="mb-3" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start;">
                    <div>
                        <div class="floating-group mb-0">
                            <label for="evento-fecha-inicio">Fecha de inicio *</label>
                            <input type="date" class="form-control" id="evento-fecha-inicio" placeholder=" ">
                        </div>
                        <div class="error-message" id="error-evento-fecha-inicio-vacia">Debes indicar la fecha de inicio.</div>
                        <div class="error-message" id="error-evento-fecha-inicio-rango">Debe estar dentro del año escolar.</div>
                    </div>
                    <div class="d-flex align-items-center" style="min-height: 42px;">
                        <div class="custom-control custom-checkbox m-0">
                            <input type="checkbox" class="custom-control-input" id="evento-es-rango">
                            <label class="custom-control-label" for="evento-es-rango" style="font-size: 13.5px; color: #334155; font-weight: 600;">
                                Es un rango de varios días
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Fecha fin (visible solo si es rango) -->
                <div class="mb-3" id="grupo-fecha-fin">
                    <div class="floating-group mb-0">
                        <label for="evento-fecha-fin">Fecha de fin *</label>
                        <input type="date" class="form-control" id="evento-fecha-fin" placeholder=" ">
                    </div>
                    <div class="error-message" id="error-evento-fecha-fin-vacia">Debes indicar la fecha de fin.</div>
                    <div class="error-message" id="error-evento-fecha-fin-rango">Debe ser igual o posterior a la fecha de inicio, y dentro del año escolar.</div>
                </div>

                <!-- Eventos y programación / Responsables (opcional, aparece en el Cronograma PDF) -->
                <div class="mb-3">
                    <div class="floating-group mb-0">
                        <label for="evento-programacion">Eventos y programación / Responsables (opcional · Cronograma PDF)</label>
                        <input type="text" class="form-control" id="evento-programacion" maxlength="200"
                               list="sugerencias-programacion" placeholder=" " autocomplete="off">
                    </div>
                    <datalist id="sugerencias-programacion">
                        <option value="Equipo Directivo / Docente / Administrativo">
                        <option value="Proceso de Inscripción / Equipo Directivo / Docente / Administrativo">
                        <option value="Entrega de Planificación / Dpto. Evaluación y Control de Estudio / Sub Dirección Académica">
                        <option value="Dpto. de Evaluación y Control de Estudio">
                        <option value="Asueto Navideño">
                    </datalist>
                    <small class="form-text text-muted" style="font-size: 11.5px;">
                        Si lo dejas vacío, el Cronograma PDF asignará "Equipo Directivo / Docente / Administrativo" (o "Asueto" si la semana es no laborable).
                    </small>
                </div>

                <!-- Fila 3: ¿Es efeméride? + Tipo de día -->
                <div class="mb-3" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; font-weight: 700; color: #475569;">¿Es efeméride?</label>
                        <div class="d-flex align-items-center gap-3">
                            <div class="custom-control custom-radio custom-control-inline m-0">
                                <input type="radio" class="custom-control-input" name="evento-efemeride" id="evento-efemeride-si" value="1">
                                <label class="custom-control-label" for="evento-efemeride-si" style="font-size: 13px;">Sí</label>
                            </div>
                            <div class="custom-control custom-radio custom-control-inline m-0">
                                <input type="radio" class="custom-control-input" name="evento-efemeride" id="evento-efemeride-no" value="0" checked>
                                <label class="custom-control-label" for="evento-efemeride-no" style="font-size: 13px;">No</label>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="d-block mb-1" style="font-size: 12px; font-weight: 700; color: #475569;">Tipo de día</label>
                        <div class="d-flex align-items-center gap-3">
                            <div class="custom-control custom-radio custom-control-inline m-0">
                                <input type="radio" class="custom-control-input" name="evento-tipo" id="evento-tipo-laborable" value="0" checked>
                                <label class="custom-control-label" for="evento-tipo-laborable" style="font-size: 13px;">Laborable</label>
                            </div>
                            <div class="custom-control custom-radio custom-control-inline m-0">
                                <input type="radio" class="custom-control-input" name="evento-tipo" id="evento-tipo-no-laborable" value="1">
                                <label class="custom-control-label" for="evento-tipo-no-laborable" style="font-size: 13px;">No laborable</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-3 d-none" id="grupo-aplica-a">
                    <label class="d-block mb-1" style="font-size: 12px; font-weight: 700; color: #475569;">Aplica a</label>
                    <div class="d-flex align-items-center gap-3">
                        <div class="custom-control custom-radio custom-control-inline m-0">
                            <input type="radio" class="custom-control-input" name="evento-aplica-a" id="aplica-ambos" value="ambos" checked>
                            <label class="custom-control-label" for="aplica-ambos" style="font-size: 13px;">Ambos</label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline m-0">
                            <input type="radio" class="custom-control-input" name="evento-aplica-a" id="aplica-docentes" value="docentes">
                            <label class="custom-control-label" for="aplica-docentes" style="font-size: 13px;">Solo docentes</label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline m-0">
                            <input type="radio" class="custom-control-input" name="evento-aplica-a" id="aplica-estudiantes" value="estudiantes">
                            <label class="custom-control-label" for="aplica-estudiantes" style="font-size: 13px;">Solo estudiantes</label>
                        </div>
                    </div>
                </div>

                <!-- Fila 4: Color -->
                <div class="mb-0" id="grupo-color">
                    <label class="d-block mb-2" style="font-size: 12px; font-weight: 700; color: #475569;">Color</label>
                    <div id="selector-colores" class="selector-colores"></div>
                    <input type="hidden" id="evento-color" value="">
                </div>
            </div>

            <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top" style="border-top-color: #F1F5F9 !important;">
                <button type="button" class="btn-secondary-modern" data-dismiss="modal">
                    <i class="fas fa-times me-1"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="btn-primary-modern" id="btn-guardar-evento">
                    <i class="fas fa-save me-1"></i>
                    <span>Guardar</span>
                </button>
            </div>

        </div>
    </div>
</div>

{{--  Modal: confirmar eliminación de evento manual  --}}
<div class="modal fade" id="modal-eliminar-evento" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content modal-modern">

            <div class="modal-header-delete">
                <div class="modal-icon-delete">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h5 class="modal-title-delete">Confirmar eliminación</h5>
                <button type="button" class="btn-close-modal" data-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body-delete">
                <p>¿Deseas eliminar el evento <strong id="eliminar-evento-nombre"></strong>?</p>
                <p class="delete-warning">Esta acción no se puede deshacer.</p>
            </div>

            <div class="modal-footer-delete">
                <div class="footer-buttons">
                    <button type="button" class="btn-modal-cancel" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn-modal-delete" id="btn-confirmar-eliminar-evento">
                        <i class="fas fa-trash-alt"></i> Eliminar
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>
@stop

{{--  JS   --}}

@section('js')
    <script>
        const CSRF_TOKEN = '{{ csrf_token() }}';
        const DIAS = {!! $diasParaCalendarioJson !!};
        // Lapsos del año: cada uno pinta sus días con una franja de color (ver _colores_lapsos).
        const LAPSOS = {!! $lapsosParaCalendarioJson !!};
        const lapsoDeFecha = (fechaStr) => LAPSOS.find((l) => fechaStr >= l.inicio && fechaStr <= l.fin);
        const INICIO_ANIO_ESCOLAR = '{{ \Carbon\Carbon::parse($inicioAnioEscolar)->startOfMonth()->toDateString() }}';
        const CIERRE_ANIO_ESCOLAR = '{{ \Carbon\Carbon::parse($cierreAnioEscolar)->endOfMonth()->toDateString() }}';
                function formatearFechaDDMMYYYY(fechaStr) {
            if (!fechaStr) return '-';
            const partes = fechaStr.split('T')[0].split('-');
            if (partes.length === 3) {
                return `${partes[2]}/${partes[1]}/${partes[0]}`;
            }
            return fechaStr;
        }
        let draggedEventPayload = null;
        const HOY = (() => {
            const ahora = new Date();
            const anio = ahora.getFullYear();
            const mes = String(ahora.getMonth() + 1).padStart(2, '0');
            const dia = String(ahora.getDate()).padStart(2, '0');
            return `${anio}-${mes}-${dia}`;
        })();
        const URL_BASE = '{{ url('admin/calendario_academico/'.$calendario->id) }}';
        const CALENDARIO_CONFIRMADO = {{ $calendario->estaConfirmado() ? 'true' : 'false' }};

        // Paleta seleccionable, generada desde el enum ColorEvento (solo los 19, sin los colores fijos).
        const COLORES_SELECCIONABLES = [
            @foreach (\App\Enums\ColorEvento::seleccionables() as $color)
                { valor: '{{ $color->value }}', etiqueta: '{{ $color->label() }}', hex: '{{ $color->hex() }}' },
            @endforeach
        ];

        let mesActual;
        let modoFormulario = 'crear'; // 'crear' | 'editar'
        let idEventoEnEdicion = null;
        let colorSeleccionado = 'gris';

        function claveMes(fecha) { return fecha.getFullYear() * 12 + fecha.getMonth(); }
        function formatearFecha(anio, mes, dia) {
            return `${anio}-${String(mes + 1).padStart(2, '0')}-${String(dia).padStart(2, '0')}`;
        }

        //  Funciones de Drag & Drop y Paleta de Eventos  --}}

        // Colores fijos que el sistema asigna solo (coherentes con
        // CalendarioDia::determinarColor en el backend), usados para que el
        // badge se vea con el color correcto en la paleta sin que el
        // usuario tenga que elegirlo cuando no aplica.
        const COLOR_FIJO_NO_LABORABLE_AMBOS = '#E53935';
        const COLOR_FIJO_NO_LABORABLE_DOCENTES = '#0047AB';
        const COLOR_FIJO_NO_LABORABLE_ESTUDIANTES = '#B57EDC';
        const COLOR_FIJO_EFEMERIDE = '#117A8B';
        const COLOR_GRIS_DEFECTO = '#9E9E9E';

        function colorFijoDeBadge(categoria, esEfemeride, aplicaA) {
            if (categoria === 'no_laborable') {
                if (aplicaA === 'docentes') return COLOR_FIJO_NO_LABORABLE_DOCENTES;
                if (aplicaA === 'estudiantes') return COLOR_FIJO_NO_LABORABLE_ESTUDIANTES;
                return COLOR_FIJO_NO_LABORABLE_AMBOS;
            }
            if (esEfemeride) return COLOR_FIJO_EFEMERIDE;
            return null; // laborable sin efeméride: el color lo elige el usuario
        }

        function obtenerCustomBadges() {
            try {
                const raw = localStorage.getItem('calendario_custom_badges');
                return raw ? JSON.parse(raw) : [];
            } catch (e) {
                return [];
            }
        }

        function guardarCustomBadges(badges) {
            try {
                localStorage.setItem('calendario_custom_badges', JSON.stringify(badges));
            } catch (e) {}
        }

        function crearBadgeElemento(texto, colorHex, colorValue, categoria, esEfemeride, aplicaA, esRemovible, containerId) {
            const container = document.getElementById(containerId);
            if (!container) return;

            const item = document.createElement('div');
            item.className = 'palette-badge-item';
            item.setAttribute('draggable', 'true');
            item.style.backgroundColor = colorHex;
            item.dataset.texto = texto;
            item.dataset.colorHex = colorHex;
            item.dataset.colorValue = colorValue || '';
            item.dataset.categoria = categoria;
            item.dataset.esEfemeride = esEfemeride ? 'true' : 'false';
            item.dataset.aplicaA = aplicaA || '';

            const handle = document.createElement('i');
            handle.className = 'fas fa-grip-vertical drag-handle';
            item.appendChild(handle);

            const span = document.createElement('span');
            span.textContent = texto;
            item.appendChild(span);

            if (esRemovible) {
                const btnRemove = document.createElement('span');
                btnRemove.className = 'btn-remove-badge';
                btnRemove.innerHTML = '&times;';
                btnRemove.title = 'Quitar de la paleta';
                btnRemove.addEventListener('click', (e) => {
                    e.stopPropagation();
                    let customBadges = obtenerCustomBadges();
                    customBadges = customBadges.filter(b => !(b.texto === texto && b.colorHex === colorHex));
                    guardarCustomBadges(customBadges);
                    inicializarPaletas();
                });
                item.appendChild(btnRemove);
            }

            item.addEventListener('dragstart', (e) => {
                draggedEventPayload = {
                    tipo: 'nuevo_paleta',
                    texto: item.dataset.texto,
                    colorHex: item.dataset.colorHex,
                    colorValue: item.dataset.colorValue || null,
                    categoria: item.dataset.categoria,
                    esEfemeride: item.dataset.esEfemeride === 'true',
                    aplicaA: item.dataset.aplicaA || null
                };
                const jsonStr = JSON.stringify(draggedEventPayload);
                try {
                    e.dataTransfer.setData('text/plain', jsonStr);
                    e.dataTransfer.setData('text', jsonStr);
                } catch (err) {}
                e.dataTransfer.effectAllowed = 'copy';
                item.classList.add('dragging-palette');
            });

            item.addEventListener('dragend', () => {
                item.classList.remove('dragging-palette');
                setTimeout(() => { draggedEventPayload = null; }, 200);
            });

            container.appendChild(item);
        }

        function inicializarPaletas() {
            ['palette-items-mes', 'palette-items-semana'].forEach(containerId => {
                const container = document.getElementById(containerId);
                if (!container) return;
                container.innerHTML = '';

                const customBadges = obtenerCustomBadges();

                if (customBadges.length === 0) {
                    const vacio = document.createElement('p');
                    vacio.className = 'text-muted mb-0';
                    vacio.style.fontSize = '0.78rem';
                    vacio.textContent = 'Aún no has creado ningún badge. Créalo abajo y luego arrástralo.';
                    container.appendChild(vacio);
                    return;
                }

                customBadges.forEach(b => {
                    crearBadgeElemento(b.texto, b.colorHex, b.colorValue, b.categoria, b.esEfemeride, b.aplicaA, true, containerId);
                });
            });
        }

        // Selector de color para el formulario de creación de badges
        // (uno independiente por panel: mes y semana).
        const colorBadgeSeleccionado = { mes: 'gris', semana: 'gris' };

        function renderizarSelectorColoresBadge(suffix) {
            const contenedor = document.getElementById('selector-colores-badge-' + suffix);
            if (!contenedor) return;
            contenedor.innerHTML = '';

            COLORES_SELECCIONABLES.forEach(color => {
                const swatch = document.createElement('div');
                swatch.className = 'swatch' + (color.valor === colorBadgeSeleccionado[suffix] ? ' seleccionado' : '');
                swatch.style.backgroundColor = color.hex;
                swatch.title = color.etiqueta;
                swatch.addEventListener('click', () => {
                    colorBadgeSeleccionado[suffix] = color.valor;
                    document.getElementById('badge-color-' + suffix).value = color.valor;
                    renderizarSelectorColoresBadge(suffix);
                });
                contenedor.appendChild(swatch);
            });
        }

        // Muestra/oculta "Aplica a" y "Color" según el tipo de día y si es
        // efeméride, igual que en el formulario de evento manual.
        function actualizarVisibilidadFormularioBadge(suffix) {
            const esNoLaborable = document.getElementById('badge-tipo-no-laborable-' + suffix).checked;
            const esEfemeride = document.getElementById('badge-efemeride-si-' + suffix).checked;

            document.getElementById('grupo-badge-aplica-a-' + suffix).classList.toggle('d-none', !esNoLaborable);
            document.getElementById('grupo-badge-color-' + suffix).classList.toggle('d-none', esNoLaborable || esEfemeride);
        }

        function limpiarFormularioBadge(suffix) {
            document.getElementById('input-badge-nombre-' + suffix).value = '';
            document.getElementById('badge-efemeride-no-' + suffix).checked = true;
            document.getElementById('badge-tipo-laborable-' + suffix).checked = true;
            document.getElementById('badge-aplica-ambos-' + suffix).checked = true;
            colorBadgeSeleccionado[suffix] = 'gris';
            document.getElementById('badge-color-' + suffix).value = 'gris';
            renderizarSelectorColoresBadge(suffix);
            actualizarVisibilidadFormularioBadge(suffix);
        }

        function setupPaletaHandlers(suffix) {
            const input = document.getElementById('input-badge-nombre-' + suffix);
            const btn = document.getElementById('btn-crear-badge-' + suffix);

            if (!btn || !input) return;

            renderizarSelectorColoresBadge(suffix);
            actualizarVisibilidadFormularioBadge(suffix);

            document.querySelectorAll(
                `input[name="badge-tipo-${suffix}"], input[name="badge-efemeride-${suffix}"]`
            ).forEach(radio => {
                radio.addEventListener('change', () => actualizarVisibilidadFormularioBadge(suffix));
            });

            const handler = () => {
                const texto = input.value.trim();
                if (!texto) {
                    mostrarNotificacion('Escribe un nombre para el badge.', 'error');
                    return;
                }

                const esNoLaborable = document.getElementById('badge-tipo-no-laborable-' + suffix).checked;
                const esEfemeride = document.getElementById('badge-efemeride-si-' + suffix).checked;
                const categoria = esNoLaborable ? 'no_laborable' : 'laborable';
                const aplicaA = esNoLaborable
                    ? (document.querySelector(`input[name="badge-aplica-a-${suffix}"]:checked`)?.value ?? 'ambos')
                    : null;

                // El color solo aplica si es laborable y no es efeméride;
                // en los demás casos el sistema asigna un color fijo.
                const colorAplica = !esNoLaborable && !esEfemeride;
                const colorVal = colorAplica ? document.getElementById('badge-color-' + suffix).value : null;
                const colorHex = colorFijoDeBadge(categoria, esEfemeride, aplicaA)
                    || (colorAplica
                        ? (COLORES_SELECCIONABLES.find(c => c.valor === colorVal)?.hex || COLOR_GRIS_DEFECTO)
                        : COLOR_GRIS_DEFECTO);

                const nuevoBadge = { texto, colorHex, colorValue: colorVal, categoria, esEfemeride, aplicaA };
                const customBadges = obtenerCustomBadges();
                if (customBadges.some(b => b.texto.toLowerCase() === texto.toLowerCase())) {
                    mostrarNotificacion(`Ya existe un badge llamado "${texto}".`, 'error');
                    return;
                }

                customBadges.push(nuevoBadge);
                guardarCustomBadges(customBadges);
                inicializarPaletas();
                limpiarFormularioBadge(suffix);
                mostrarNotificacion('Badge creado. Ya puedes arrastrarlo al calendario.', 'exito');
            };

            btn.addEventListener('click', handler);
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handler();
                }
            });
        }

        function mostrarNotificacion(mensaje, tipo = 'info') {
            let container = document.getElementById('toast-notification-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toast-notification-container';
                container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; max-width: 360px;';
                document.body.appendChild(container);
            }

            const toast = document.createElement('div');
            const bgStyle = tipo === 'exito' ? 'background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;'
                : (tipo === 'error' ? 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;'
                : 'background: #eef2ff; color: #1e40af; border: 1px solid #c7d2fe;');
            const iconClass = tipo === 'exito' ? 'fa-check-circle' : (tipo === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle');

            toast.style.cssText = `padding: 10px 14px; border-radius: 8px; font-size: 0.85rem; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.12); ${bgStyle}`;
            toast.innerHTML = `
                <div style="font-size: 1.1rem;"><i class="fas ${iconClass}"></i></div>
                <div style="flex-grow: 1;">
                    <p style="margin: 0; font-weight: 500;">${mensaje}</p>
                </div>
                <span style="cursor: pointer; opacity: 0.6; font-size: 0.9rem;" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </span>
            `;

            container.appendChild(toast);

            setTimeout(() => {
                if (toast.parentElement) {
                    toast.style.opacity = '0';
                    toast.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => toast.remove(), 300);
                }
            }, 3500);
        }

        function obtenerColorValueDeHex(hex) {
            if (!hex) return null;
            const match = COLORES_SELECCIONABLES.find(c => c.hex.toLowerCase() === hex.toLowerCase());
            return match ? match.valor : null;
        }

        function procesarDropEnFecha(data, fechaDestino) {
            if (fechaDestino < INICIO_ANIO_ESCOLAR || fechaDestino > CIERRE_ANIO_ESCOLAR) {
                mostrarNotificacion(`La fecha (${formatearFechaDDMMYYYY(fechaDestino)}) está fuera del año escolar (${formatearFechaDDMMYYYY(INICIO_ANIO_ESCOLAR)} a ${formatearFechaDDMMYYYY(CIERRE_ANIO_ESCOLAR)}).`, 'error');
                return;
            }

            if (data.tipo === 'nuevo_paleta') {
                const existeDuplicadoLocal = DIAS.some(d => d.fecha === fechaDestino && String(d.texto).trim().toLowerCase() === String(data.texto).trim().toLowerCase());
                if (existeDuplicadoLocal) {
                    mostrarNotificacion(`El evento "${data.texto}" ya está asignado para la fecha ${formatearFechaDDMMYYYY(fechaDestino)}.`, 'error');
                    return;
                }

                const esNoLaborable = data.categoria === 'no_laborable';
                const esEfemeride = !!data.esEfemeride;
                const colorAplica = !esNoLaborable && !esEfemeride;
                const aplicaA = esNoLaborable ? (data.aplicaA || 'ambos') : null;

                let colorVal = null;
                if (colorAplica) {
                    const cVal = data.colorValue || obtenerColorValueDeHex(data.colorHex);
                    colorVal = COLORES_SELECCIONABLES.some(c => c.valor === cVal) ? cVal : null;
                }

                const tempId = 'temp_drop_' + Date.now() + '_' + Math.random().toString(36).substring(2, 6);

                const eventoTemp = {
                    id: tempId,
                    fecha: fechaDestino,
                    texto: data.texto,
                    categoria: data.categoria || 'laborable',
                    categoriaLabel: esNoLaborable ? 'No laborable' : 'Laborable',
                    confianza: 'manual',
                    confianzaLabel: 'Manual',
                    confirmado: true,
                    esManual: true,
                    esEfemeride: esEfemeride,
                    colorHex: data.colorHex || '#4F86C6',
                    colorValue: colorVal,
                    aplica_personal: !esNoLaborable || aplicaA === 'docentes' || aplicaA === 'ambos',
                    aplica_estudiantes: !esNoLaborable || aplicaA === 'estudiantes' || aplicaA === 'ambos'
                };

                DIAS.push(eventoTemp);
                renderizarCalendario();
                renderizarSemana();
                renderizarLista();

                const payload = {
                    nombre: data.texto,
                    fecha_inicio: fechaDestino,
                    fecha_fin: fechaDestino,
                    es_no_laborable: esNoLaborable ? 1 : 0,
                    es_efemeride: esEfemeride ? 1 : 0,
                    aplica_a: aplicaA,
                    color: colorVal
                };

                fetch(`${URL_BASE}/eventos`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                .then(async r => {
                    const resData = await r.json();
                    if (!r.ok) throw resData;
                    return resData;
                })
                .then(resData => {
                    const tempIdx = DIAS.findIndex(d => d.id === tempId);
                    if (tempIdx !== -1) DIAS.splice(tempIdx, 1);

                    if (resData.creados && resData.creados.length > 0) {
                        resData.creados.forEach(nuevoDia => {
                            DIAS.push(nuevoDia);
                        });
                    }
                    renderizarCalendario();
                    renderizarSemana();
                    renderizarLista();
                    mostrarNotificacion('Evento asignado correctamente.', 'exito');
                })
                .catch(err => {
                    const tempIdx = DIAS.findIndex(d => d.id === tempId);
                    if (tempIdx !== -1) DIAS.splice(tempIdx, 1);
                    renderizarCalendario();
                    renderizarSemana();
                    renderizarLista();

                    const msg = err.errors
                        ? Object.values(err.errors).flat().join(' ')
                        : (err.message || 'No se pudo guardar el evento.');
                    mostrarNotificacion(msg, 'error');
                });

            } else if (data.tipo === 'relocalizar') {
                const idx = DIAS.findIndex(d =>
                    (d.id && String(d.id) === String(data.eventId)) ||
                    (d.fecha === data.fechaOrig && d.texto === data.texto)
                );

                if (idx === -1) return;

                const evento = DIAS[idx];
                const fechaOriginal = evento.fecha;

                if (fechaOriginal === fechaDestino) return;

                const existeDuplicadoDestino = DIAS.some(d => d.fecha === fechaDestino && String(d.texto).trim().toLowerCase() === String(evento.texto).trim().toLowerCase() && String(d.id) !== String(evento.id));
                if (existeDuplicadoDestino) {
                    mostrarNotificacion(`El evento "${evento.texto}" ya existe en la fecha ${fechaDestino}.`, 'error');
                    return;
                }

                evento.fecha = fechaDestino;
                renderizarCalendario();
                renderizarSemana();
                renderizarLista();

                let aplicaA = null;
                if (evento.categoria === 'no_laborable') {
                    if (evento.aplica_personal && !evento.aplica_estudiantes) aplicaA = 'docentes';
                    else if (!evento.aplica_personal && evento.aplica_estudiantes) aplicaA = 'estudiantes';
                    else aplicaA = 'ambos';
                }

                const esNoLaborable = evento.categoria === 'no_laborable';
                const esEfemeride = !!evento.esEfemeride;
                const colorAplica = !esNoLaborable && !esEfemeride;
                const colorVal = colorAplica ? (evento.colorValue || obtenerColorValueDeHex(evento.colorHex)) : null;

                const payload = {
                    nombre: evento.texto,
                    fecha_inicio: fechaDestino,
                    es_no_laborable: esNoLaborable ? 1 : 0,
                    es_efemeride: esEfemeride ? 1 : 0,
                    aplica_a: aplicaA,
                    color: colorVal
                };

                if (evento.id && !String(evento.id).startsWith('temp_') && !String(evento.id).startsWith('local_')) {
                    fetch(`${URL_BASE}/eventos/${evento.id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(async r => {
                        const updatedData = await r.json();
                        if (!r.ok) throw updatedData;
                        return updatedData;
                    })
                    .then(updatedData => {
                        DIAS[idx] = updatedData;
                        renderizarCalendario();
                        renderizarSemana();
                        renderizarLista();
                        mostrarNotificacion(`Evento movido al ${formatearFechaDDMMYYYY(fechaDestino)}.`, 'exito');
                    })
                    .catch(err => {
                        evento.fecha = fechaOriginal;
                        renderizarCalendario();
                        renderizarSemana();
                        renderizarLista();
                        const msg = err.errors
                            ? Object.values(err.errors).flat().join(' ')
                            : (err.message || 'No se pudo mover el evento.');
                        mostrarNotificacion(msg, 'error');
                    });
                }
            }
        }

        function eliminarEventoLocal(evento) {
            const idx = DIAS.findIndex(d =>
                (d.id && String(d.id) === String(evento.id)) ||
                (d.fecha === evento.fecha && d.texto === evento.texto)
            );

            if (idx === -1) return;

            if (!evento.id || String(evento.id).startsWith('temp_') || String(evento.id).startsWith('local_')) {
                DIAS.splice(idx, 1);
                renderizarCalendario();
                renderizarSemana();
                renderizarLista();
                return;
            }

            mostrarNotificacion('Eliminando evento...', 'info');

            fetch(`${URL_BASE}/eventos/${evento.id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json'
                }
            })
            .then(async r => {
                const res = await r.json();
                if (!r.ok) throw res;
                return res;
            })
            .then(() => {
                DIAS.splice(idx, 1);
                renderizarCalendario();
                renderizarSemana();
                renderizarLista();
                mostrarNotificacion('Evento eliminado correctamente.', 'exito');
            })
            .catch(err => {
                const msg = err.message || 'No se pudo eliminar el evento del servidor.';
                mostrarNotificacion(msg, 'error');
            });
        }

        function crearCeldaVacia() {
            const div = document.createElement('div');
            div.className = 'celda-dia celda-vacia';
            return div;
        }

        function crearCeldaDia(numeroDia, fechaStr, eventos) {
            const div = document.createElement('div');
            div.className = 'celda-dia';
            div.dataset.fecha = fechaStr;
            if (fechaStr === HOY) div.classList.add('celda-hoy');

            const numero = document.createElement('div');
            numero.className = 'numero-dia';
            numero.textContent = numeroDia;
            div.appendChild(numero);


               // Franja del lapso, con una etiqueta el primer y el último día.
               const lapso = lapsoDeFecha(fechaStr);
               if (lapso) {
                   div.classList.add('lapso-color-' + lapso.color);
                   div.title = lapso.nombre;
                   if (fechaStr === lapso.inicio || fechaStr === lapso.fin) {
                       const etiqueta = document.createElement('span');
                       etiqueta.className = 'lapso-etiqueta';
                       etiqueta.textContent = (fechaStr === lapso.inicio ? 'Inicio ' : 'Fin ') + lapso.nombre;
                       div.appendChild(etiqueta);
                   }
               }

            eventos.forEach((evento, index) => {
                const chip = document.createElement('div');
                chip.className = 'evento-chip';
                chip.setAttribute('draggable', 'true');
                chip.dataset.eventId = evento.id || (`temp_${fechaStr}_${index}`);
                chip.dataset.fechaOrig = fechaStr;

                if (evento.colorHex) {
                    chip.style.backgroundColor = evento.colorHex;
                } else {
                    chip.classList.add(evento.confirmado
                        ? 'evento-confirmado'
                        : (evento.categoria === 'no_laborable' ? 'evento-no-laborable' : 'evento-dudoso'));
                }

                const spanTexto = document.createElement('span');
                spanTexto.className = 'chip-text';
                spanTexto.textContent = evento.texto;
                spanTexto.title = evento.texto;
                chip.appendChild(spanTexto);

                const closeBtn = document.createElement('span');
                closeBtn.className = 'btn-eliminar-chip';
                closeBtn.innerHTML = '&times;';
                closeBtn.title = 'Eliminar evento del calendario';
                closeBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    eliminarEventoLocal(evento);
                });
                chip.appendChild(closeBtn);

                chip.addEventListener('dragstart', (e) => {
                    e.stopPropagation();
                    draggedEventPayload = {
                        tipo: 'relocalizar',
                        eventId: evento.id || chip.dataset.eventId,
                        fechaOrig: fechaStr,
                        texto: evento.texto
                    };
                    const jsonStr = JSON.stringify(draggedEventPayload);
                    try {
                        e.dataTransfer.setData('text/plain', jsonStr);
                        e.dataTransfer.setData('text', jsonStr);
                    } catch (err) {}
                    e.dataTransfer.effectAllowed = 'move';
                    chip.classList.add('chip-dragging');
                });

                chip.addEventListener('dragend', () => {
                    chip.classList.remove('chip-dragging');
                    setTimeout(() => { draggedEventPayload = null; }, 200);
                });

                chip.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (!e.target.classList.contains('btn-eliminar-chip')) {
                        if (evento.esManual) {
                            abrirModalEditarEvento(evento);
                        } else {
                            abrirModalDia(fechaStr, eventos);
                        }
                    }
                });

                div.appendChild(chip);
            });

            div.classList.add('celda-con-eventos');
            div.addEventListener('click', (e) => {
                if (!e.target.classList.contains('btn-eliminar-chip')) {
                    abrirModalDia(fechaStr, eventos);
                }
            });

            // Area de destino: event listeners Drag & Drop
            div.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
                div.classList.add('drag-over');
            });

            div.addEventListener('dragenter', (e) => {
                e.preventDefault();
                div.classList.add('drag-over');
            });

            div.addEventListener('dragleave', (e) => {
                if (!div.contains(e.relatedTarget)) {
                    div.classList.remove('drag-over');
                }
            });

            div.addEventListener('drop', (e) => {
                e.preventDefault();
                div.classList.remove('drag-over');

                let data = draggedEventPayload;
                if (!data) {
                    const rawData = e.dataTransfer.getData('text/plain') || e.dataTransfer.getData('text');
                    if (rawData) {
                        try { data = JSON.parse(rawData); } catch (err) {}
                    }
                }

                if (!data) {
                    console.warn('No hay datos para procesar el soltado del evento.');
                    return;
                }

                procesarDropEnFecha(data, fechaStr);
                draggedEventPayload = null;
            });

            return div;
        }

        function renderizarCalendario() {
            const contenedor = document.getElementById('calendario-grid');
            contenedor.innerHTML = '';

            const anio = mesActual.getFullYear();
            const mes = mesActual.getMonth();

            document.getElementById('calendario-titulo').textContent =
                mesActual.toLocaleDateString('es-VE', { month: 'long', year: 'numeric' });

            const primerDiaMes = new Date(anio, mes, 1);
            const ultimoDiaMes = new Date(anio, mes + 1, 0);

            let diaSemanaInicio = primerDiaMes.getDay();
            diaSemanaInicio = diaSemanaInicio === 0 ? 6 : diaSemanaInicio - 1;

            for (let i = 0; i < diaSemanaInicio; i++) contenedor.appendChild(crearCeldaVacia());

            for (let dia = 1; dia <= ultimoDiaMes.getDate(); dia++) {
                const fechaStr = formatearFecha(anio, mes, dia);
                const eventosDelDia = DIAS.filter(d => d.fecha === fechaStr);
                contenedor.appendChild(crearCeldaDia(dia, fechaStr, eventosDelDia));
            }

            document.getElementById('btn-mes-anterior').disabled =
                claveMes(mesActual) <= claveMes(new Date(INICIO_ANIO_ESCOLAR + 'T00:00:00'));
            document.getElementById('btn-mes-siguiente').disabled =
                claveMes(mesActual) >= claveMes(new Date(CIERRE_ANIO_ESCOLAR + 'T00:00:00'));
        }

        //  Vista semanal

        let semanaActual; // Date: el lunes de la semana que se muestra

        function obtenerLunesDeSemana(fecha) {
            const copia = new Date(fecha);
            const diaSemana = copia.getDay(); // 0=domingo
            const diferencia = diaSemana === 0 ? -6 : 1 - diaSemana; // retrocede hasta el lunes
            copia.setDate(copia.getDate() + diferencia);
            return copia;
        }

        // aqui lo que se es Traducir los valores del enum a clases de badge
function badgeCategoria(categoria) {
    return categoria === 'no_laborable' ? 'badge-danger' : 'badge-secondary';
}
function badgeConfianza(confianza) {
    if (confianza === 'alta')    return 'badge-success';
    if (confianza === 'dudosa')  return 'badge-warning';
    return 'badge-info';


}


function labelCategoria(v) {

    if (v === 'no_laborable') return 'No laborable';
    if (v === 'laborable')    return 'Laborable';
    return v ?? '';
}

function labelConfianza(v) {
    if (v === 'alta')   return 'Alta';
    if (v === 'dudosa') return 'Dudosa';
    if (v === 'manual') return 'Manual';
    return v ?? '';
}

function renderizarLista() {
    const cont = document.getElementById('lista-dias-contenedor');
    if (!cont) return;

    if (DIAS.length === 0) {
        cont.innerHTML = '<p class="text-muted">No se detectaron candidatos en este PDF.</p>';
        return;
    }

    // aqui agrupamos los eventos por el mes (mes_pagina)
    const grupos = {};
    DIAS.forEach(d => {
        let mes = d.mesPagina;
        if (!mes && d.fecha) mes = parseInt(d.fecha.slice(5, 7), 10);
        if (!mes) mes = 0;
        if (!grupos[mes]) grupos[mes] = [];
        grupos[mes].push(d);
    });

    const nombresMes = ['', 'Enero','Febrero','Marzo','Abril','Mayo','Junio',
                        'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

    cont.innerHTML = Object.keys(grupos)
        .sort((a, b) => a - b)
        .map(mes => {
            const dias = grupos[mes].slice().sort((a, b) =>
                (a.fecha || '').localeCompare(b.fecha || '')
            );
            const titulo = nombresMes[mes] || 'Sin mes';

            const filas = dias.map(d => `
                <tr data-dia-id="${d.id}">
                    <td>
                        <input type="checkbox"
                               name="ids_aprobados[]"
                               value="${d.id}"
                               class="chk-aprobado"
                               ${d.confirmado ? 'checked' : ''}>
                    </td>
                    <td>${formatearFechaDDMMYYYY(d.fecha)}</td>
                    <td>${d.texto ?? ''}</td>
                    <td>
    <span class="badge ${badgeCategoria(d.categoria)}">
        ${labelCategoria(d.categoria)}
    </span>
</td>
<td>
    <span class="badge ${badgeConfianza(d.confianza)}">
        ${labelConfianza(d.confianza)}
    </span>
</td>
                    <td>
                        ${d.aplica_personal    ? '<span class="badge badge-info">Personal</span>'    : ''}
                        ${d.aplica_estudiantes ? '<span class="badge badge-info">Estudiantes</span>' : ''}
                    </td>
                </tr>
            `).join('');

            return `
                <div class="card mb-3">
                    <div class="card-header bg-light">
                        <strong>${titulo}</strong>
                        <span class="text-muted ms-2">(${dias.length})</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="width:32px"></th>
                                    <th>Fecha</th>
                                    <th>Texto</th>
                                    <th>Categoría</th>
                                    <th>Confianza</th>
                                    <th>Aplica a</th>
                                </tr>
                            </thead>
                            <tbody>${filas}</tbody>
                        </table>
                    </div>
                </div>
            `;
        }).join('');
}

        function renderizarSemana() {
            const contenedor = document.getElementById('semana-grid');
            contenedor.innerHTML = '';

            const domingo = new Date(semanaActual);
            domingo.setDate(domingo.getDate() + 6);

            const formatoCorto = { day: 'numeric', month: 'short' };
            const inicioTexto = semanaActual.toLocaleDateString('es-VE', formatoCorto);
            const finTexto = domingo.toLocaleDateString('es-VE', { day: 'numeric', month: 'short', year: 'numeric' });
            document.getElementById('semana-titulo').textContent = `${inicioTexto} — ${finTexto}`;

            for (let i = 0; i < 7; i++) {
                const fecha = new Date(semanaActual);
                fecha.setDate(fecha.getDate() + i);
                const fechaStr = formatearFecha(fecha.getFullYear(), fecha.getMonth(), fecha.getDate());
                const eventosDelDia = DIAS.filter(d => d.fecha === fechaStr);
                contenedor.appendChild(crearCeldaDia(fecha.getDate(), fechaStr, eventosDelDia));
            }

            const lunesInicioAnio = obtenerLunesDeSemana(new Date(INICIO_ANIO_ESCOLAR + 'T00:00:00'));
            const lunesCierreAnio = obtenerLunesDeSemana(new Date(CIERRE_ANIO_ESCOLAR + 'T00:00:00'));

            document.getElementById('btn-semana-anterior').disabled = semanaActual <= lunesInicioAnio;
            document.getElementById('btn-semana-siguiente').disabled = semanaActual >= lunesCierreAnio;
        }

        document.getElementById('btn-semana-anterior').addEventListener('click', () => {
            semanaActual.setDate(semanaActual.getDate() - 7);
            renderizarSemana();
        });

        document.getElementById('btn-semana-siguiente').addEventListener('click', () => {
            semanaActual.setDate(semanaActual.getDate() + 7);
            renderizarSemana();
        });



        let fechaDelModalActual = null;

        function abrirModalDia(fechaStr, eventos) {
            fechaDelModalActual = fechaStr;
            const cuerpo = document.getElementById('modal-dia-cuerpo');
            cuerpo.innerHTML = '';

            const fechaFormateada = new Date(fechaStr + 'T00:00:00')
                .toLocaleDateString('es-VE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            document.getElementById('modal-dia-titulo').textContent = fechaFormateada;

            if (eventos.length === 0) {
                cuerpo.innerHTML = '<p class="text-muted mb-0">No hay eventos este día.</p>';
            }

            eventos.forEach(evento => {
                const fila = document.createElement('div');
                fila.className = 'fila-evento';

                const info = document.createElement('div');
                info.innerHTML = `
                    <span class="fila-evento-texto">${evento.texto}</span>
                    ${evento.programacion ? `<div class="small text-muted mb-1"><i class="fas fa-sitemap mr-1"></i> ${evento.programacion}</div>` : ''}
                    <div class="fila-evento-badges">
                        <span class="badge ${evento.categoria === 'no_laborable' ? 'badge-danger' : 'badge-secondary'}">${evento.categoriaLabel}</span>

                        ${evento.esEfemeride ? '<span class="badge badge-light">Efeméride</span>' : ''}
                    </div>
                `;

                const accion = document.createElement('div');
                accion.className = 'fila-evento-accion';

                if (evento.esSistema) {
                    const soloLectura = document.createElement('span');
                    soloLectura.className = 'badge badge-secondary px-2 py-1';
                    soloLectura.innerHTML = '<i class="fas fa-lock mr-1"></i> Hito del sistema (Solo lectura)';
                    accion.appendChild(soloLectura);
                } else {
                    // Todo evento es manual ahora (ya no existe el camino PDF),
                    // así que siempre se ofrecen Editar/Eliminar.
                    const acciones = document.createElement('div');
                    acciones.className = 'action-buttons';

                    const btnEditar = document.createElement('button');
                    btnEditar.type = 'button';
                    btnEditar.className = 'action-btn btn-edit';
                    btnEditar.title = 'Editar';
                    btnEditar.innerHTML = '<i class="fas fa-pen"></i>';
                    btnEditar.addEventListener('click', () => abrirModalEditarEvento(evento));

                    const btnEliminar = document.createElement('button');
                    btnEliminar.type = 'button';
                    btnEliminar.className = 'action-btn btn-delete';
                    btnEliminar.title = 'Eliminar';
                    btnEliminar.innerHTML = '<i class="fas fa-trash-alt"></i>';
                    btnEliminar.addEventListener('click', () => abrirModalEliminarEvento(evento));

                    acciones.appendChild(btnEditar);
                    acciones.appendChild(btnEliminar);
                    accion.appendChild(acciones);
                }

                fila.appendChild(info);
                fila.appendChild(accion);
                cuerpo.appendChild(fila);
            });

            $('#modal-dia').modal('show');
        }

        //  Formulario de evento manual (crear  y editar)

        function renderizarSelectorColores() {
            const contenedor = document.getElementById('selector-colores');
            contenedor.innerHTML = '';

            COLORES_SELECCIONABLES.forEach(color => {
                const swatch = document.createElement('div');
                swatch.className = 'swatch' + (color.valor === colorSeleccionado ? ' seleccionado' : '');
                swatch.style.backgroundColor = color.hex;
                swatch.title = color.etiqueta;
                swatch.addEventListener('click', () => {
                    colorSeleccionado = color.valor;
                    document.getElementById('evento-color').value = color.valor;
                    renderizarSelectorColores();
                });
                contenedor.appendChild(swatch);
            });
        }

        function actualizarVisibilidadFormulario() {
            const esNoLaborable = document.getElementById('evento-tipo-no-laborable').checked;
            const esEfemeride = document.getElementById('evento-efemeride-si').checked;

            document.getElementById('grupo-aplica-a').classList.toggle('d-none', !esNoLaborable);

            // El color solo tiene sentido si es laborable Y no es efeméride
            // (no laborable siempre es rojo/cobalto/lavanda; efeméride siempre pavo real).
            document.getElementById('grupo-color').classList.toggle('d-none', esNoLaborable || esEfemeride);
        }

        document.querySelectorAll('input[name="evento-tipo"], input[name="evento-efemeride"]').forEach(input => {
            input.addEventListener('change', actualizarVisibilidadFormulario);
        });

        document.getElementById('evento-es-rango').addEventListener('change', function () {
            document.getElementById('grupo-fecha-fin').classList.toggle('d-none', !this.checked);
        });

        function limpiarFormularioEvento() {
            document.getElementById('evento-form-error').classList.add('d-none');
            limpiarValidacionEvento();
            document.getElementById('evento-nombre').value = '';
            document.getElementById('evento-programacion').value = '';
            document.getElementById('evento-fecha-inicio').value = '';
            document.getElementById('evento-fecha-fin').value = '';
            document.getElementById('evento-es-rango').checked = false;
            document.getElementById('grupo-fecha-fin').classList.remove('d-none');
            document.getElementById('evento-efemeride-no').checked = true;
            document.getElementById('evento-tipo-laborable').checked = true;
            document.getElementById('aplica-ambos').checked = true;
            colorSeleccionado = 'gris';
            document.getElementById('evento-color').value = 'gris';
            renderizarSelectorColores();
            actualizarVisibilidadFormulario();

            // El rango solo tiene sentido al crear, no al editar un día puntual, asi que no se coloca.
            const rangoContenedor = document.getElementById('evento-es-rango')?.closest('.d-flex, .form-group-modern');
            if (rangoContenedor) {
                rangoContenedor.style.display = modoFormulario === 'crear' ? '' : 'none';
            }
            document.getElementById('evento-es-rango').dispatchEvent(new Event('change'));
        }

        // validaciones en tiempo real

        const PATRON_NOMBRE = /^[\p{L}\p{N}\s(),/]+$/u;

        function mostrarError(idError, mostrar) {
            document.getElementById(idError).style.display = mostrar ? 'flex' : 'none';
        }

        function validarNombre() {
            const valor = document.getElementById('evento-nombre').value.trim();
            const vacio = valor.length === 0;
            const formatoInvalido = !vacio && !PATRON_NOMBRE.test(valor);

            mostrarError('error-evento-nombre-vacio', vacio);
            mostrarError('error-evento-nombre-formato', formatoInvalido);
            mostrarError('ok-evento-nombre', !vacio && !formatoInvalido);

            return !vacio && !formatoInvalido;
        }

        function validarFechaInicio() {
            const valor = document.getElementById('evento-fecha-inicio').value;
            const vacia = valor === '';
            const fueraDeRango = !vacia && (valor < INICIO_ANIO_ESCOLAR || valor > CIERRE_ANIO_ESCOLAR);

            mostrarError('error-evento-fecha-inicio-vacia', vacia);
            mostrarError('error-evento-fecha-inicio-rango', fueraDeRango);

            // Si la fecha de inicio cambia, la fecha de fin puede haber
            // quedado inválida respecto a la nueva fecha de inicio.
            if (document.getElementById('evento-es-rango').checked) validarFechaFin();

            return !vacia && !fueraDeRango;
        }

        function validarFechaFin() {
            const esRango = document.getElementById('evento-es-rango').checked;
            if (!esRango || modoFormulario === 'editar') {
                mostrarError('error-evento-fecha-fin-vacia', false);
                mostrarError('error-evento-fecha-fin-rango', false);
                return true;
            }

            const inicio = document.getElementById('evento-fecha-inicio').value;
            const fin = document.getElementById('evento-fecha-fin').value;
            const vacia = fin === '';
            const invalida = !vacia && (fin < inicio || fin > CIERRE_ANIO_ESCOLAR);

            mostrarError('error-evento-fecha-fin-vacia', vacia);
            mostrarError('error-evento-fecha-fin-rango', invalida);

            return !vacia && !invalida;
        }

        function validarFormularioEvento() {
            const nombreOk = validarNombre();
            const inicioOk = validarFechaInicio();
            const finOk = validarFechaFin();
            const esValido = nombreOk && inicioOk && finOk;

            document.getElementById('btn-guardar-evento').disabled = !esValido;
            return esValido;
        }

        document.getElementById('evento-nombre').addEventListener('input', validarFormularioEvento);
        document.getElementById('evento-fecha-inicio').addEventListener('input', validarFormularioEvento);
        document.getElementById('evento-fecha-fin').addEventListener('input', validarFormularioEvento);
        document.getElementById('evento-es-rango').addEventListener('change', validarFormularioEvento);



        function limpiarValidacionEvento() {
    [
        'error-evento-nombre-vacio',
        'error-evento-nombre-formato',
        'ok-evento-nombre',
        'error-evento-fecha-inicio-vacia',
        'error-evento-fecha-inicio-rango',
        'error-evento-fecha-fin-vacia',
        'error-evento-fecha-fin-rango',
    ].forEach(id => mostrarError(id, false));

    document.getElementById('btn-guardar-evento').disabled = false;
}

        function aplicarEstiloEncabezadoFormulario(modo) {
            const header = document.getElementById('modal-evento-form-header');
            const icono = document.getElementById('modal-evento-form-icon');

            header.classList.remove('modal-header-create', 'modal-header-edit');
            header.classList.add(modo === 'crear' ? 'modal-header-create' : 'modal-header-edit');

            icono.classList.remove('modal-icon-create', 'modal-icon-edit');
            icono.classList.add(modo === 'crear' ? 'modal-icon-create' : 'modal-icon-edit');
            icono.innerHTML = modo === 'crear' ? '<i class="fas fa-calendar-plus"></i>' : '<i class="fas fa-pen"></i>';
        }

        function abrirModalNuevoEvento(fechaPreseleccionada) {
            modoFormulario = 'crear';
            idEventoEnEdicion = null;
            limpiarFormularioEvento();
            aplicarEstiloEncabezadoFormulario('crear');
            document.getElementById('modal-evento-form-titulo').textContent = 'Nuevo evento';
            document.getElementById('evento-fecha-inicio').value = fechaPreseleccionada || HOY;
            $('#modal-dia').modal('hide');
            $('#modal-evento-form').modal('show');
            validarFormularioEvento();
        }



        function abrirModalEditarEvento(evento) {
    modoFormulario = 'editar';
    idEventoEnEdicion = evento.id;
    limpiarFormularioEvento();
    aplicarEstiloEncabezadoFormulario('editar');

    document.getElementById('modal-evento-form-titulo').textContent = 'Editar evento';
    document.getElementById('evento-nombre').value       = evento.texto;
    document.getElementById('evento-programacion').value = evento.programacion || '';
    document.getElementById('evento-fecha-inicio').value = evento.fecha;
    document.getElementById('grupo-fecha-fin').classList.add('d-none');

    document.getElementById('evento-efemeride-' + (evento.esEfemeride ? 'si' : 'no')).checked = true;
    document.getElementById('evento-tipo-' +
        (evento.categoria === 'no_laborable' ? 'no-laborable' : 'laborable')
    ).checked = true;

    //  Restaurar "aplica a"
    if (evento.categoria === 'no_laborable') {
        let aplica = 'ambos';
        if (evento.aplica_personal && !evento.aplica_estudiantes)      aplica = 'docentes';
        else if (!evento.aplica_personal && evento.aplica_estudiantes) aplica = 'estudiantes';
        document.getElementById('aplica-' + aplica).checked = true;
    }

    //  Restaurar color
    // Solo tiene sentido marcar el swatch si el color es seleccionable

    const colorEvento = evento.colorValue ?? null;
    const esSeleccionable = colorEvento
        && COLORES_SELECCIONABLES.some(c => c.valor === colorEvento);

    colorSeleccionado = esSeleccionable ? colorEvento : (colorEvento || 'gris');
    document.getElementById('evento-color').value = colorSeleccionado;
    renderizarSelectorColores();

    actualizarVisibilidadFormulario();

    $('#modal-dia').modal('hide');
    validarFormularioEvento();
    $('#modal-evento-form').modal('show');


}

        document.getElementById('btn-nuevo-evento').addEventListener('click', () => abrirModalNuevoEvento(null));
        document.getElementById('btn-agregar-desde-modal').addEventListener('click', () => abrirModalNuevoEvento(fechaDelModalActual));

        document.getElementById('btn-guardar-evento').addEventListener('click', function () {
            if (!validarFormularioEvento()) return;

            const boton = this;
            const errorBox = document.getElementById('evento-form-error');
            errorBox.classList.add('d-none');

            const esRango = document.getElementById('evento-es-rango').checked && modoFormulario === 'crear';

            // el color solo aplica a días laborables que NO son efeméride
            const esNoLaborable = document.getElementById('evento-tipo-no-laborable').checked;
            const esEfemeride  = document.getElementById('evento-efemeride-si').checked;
            const colorAplica  = !esNoLaborable && !esEfemeride;



            const payload = {
                    nombre:          document.getElementById('evento-nombre').value,
                    programacion:    document.getElementById('evento-programacion').value.trim() || null,
                    fecha_inicio:    document.getElementById('evento-fecha-inicio').value,
                    fecha_fin:       esRango ? document.getElementById('evento-fecha-fin').value : null,
                    es_efemeride:    esEfemeride ? 1 : 0,
                    es_no_laborable: esNoLaborable ? 1 : 0,
                    aplica_a:        document.querySelector('input[name="evento-aplica-a"]:checked')?.value ?? null,
                    // se envia null cuando no aplica entonces el backend asigna el color fijo correcto
                    color:           colorAplica
                                        ? (document.getElementById('evento-color').value || null)
                                        : null,
            };

            const esEdicion = modoFormulario === 'editar'; //
            const url = esEdicion
            ? `${URL_BASE}/eventos/${idEventoEnEdicion}`
            : `${URL_BASE}/eventos`;

            boton.disabled = true;

            fetch(url, {
                method: esEdicion ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            })
                .then(async r => {
                    const datos = await r.json();
                    if (!r.ok) throw datos;
                    return datos;
                })
                .then(datos => {
                    if (esEdicion) {
                        const indice = DIAS.findIndex(d => d.id === idEventoEnEdicion);
                        if (indice !== -1) DIAS[indice] = datos;
                    } else {
                        datos.creados.forEach(d => DIAS.push(d));
                    }
                    $('#modal-evento-form').modal('hide');
                    renderizarCalendario();
                    renderizarSemana();
                    renderizarLista();
                    boton.disabled = false;
                })
                .catch(errores => {
                    boton.disabled = false;
                    const mensajes = errores.errors
                        ? Object.values(errores.errors).flat().join(' ')
                        : (errores.message || 'Ocurrió un error al guardar.');
                    errorBox.querySelector('p').textContent = mensajes;
                    errorBox.classList.remove('d-none');
                });
        });

        let idEventoAEliminar = null;

        function abrirModalEliminarEvento(evento) {
            idEventoAEliminar = evento.id;
            document.getElementById('eliminar-evento-nombre').textContent = evento.texto;
            $('#modal-dia').modal('hide');
            $('#modal-eliminar-evento').modal('show');
        }

        document.getElementById('btn-confirmar-eliminar-evento').addEventListener('click', function () {
            const boton = this;
            boton.disabled = true;

            fetch(`${URL_BASE}/eventos/${idEventoAEliminar}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            })
                .then(r => { if (!r.ok) throw new Error(); return r.json(); })
                .then(() => {
                    const indice = DIAS.findIndex(d => d.id === idEventoAEliminar);
                    if (indice !== -1) DIAS.splice(indice, 1);
                    boton.disabled = false;
                    $('#modal-eliminar-evento').modal('hide');
                    renderizarCalendario();
                    renderizarSemana();
                    renderizarLista();
                })
                .catch(() => {
                    boton.disabled = false;
                    alert('No se pudo eliminar el evento.');
                });
        });

        //  Navegación de mes y cierre de las  modales

        document.getElementById('btn-mes-anterior').addEventListener('click', () => {
            mesActual = new Date(mesActual.getFullYear(), mesActual.getMonth() - 1, 1);
            renderizarCalendario();
            renderizarSemana();
        });

        document.getElementById('btn-mes-siguiente').addEventListener('click', () => {
            mesActual = new Date(mesActual.getFullYear(), mesActual.getMonth() + 1, 1);
            renderizarCalendario();
            renderizarSemana();
        });

        document.querySelectorAll('.modal [data-dismiss="modal"]').forEach(boton => {
            boton.addEventListener('click', function () {
                $(this).closest('.modal').modal('hide');
            });
        });

        renderizarSelectorColores();
        inicializarPaletas();
        setupPaletaHandlers('mes');
        setupPaletaHandlers('semana');
        mesActual = new Date(INICIO_ANIO_ESCOLAR + 'T00:00:00');
        renderizarCalendario();
        renderizarLista();
        const hoyComoFecha = new Date(HOY + 'T00:00:00');
        const inicioAnioComoFecha = new Date(INICIO_ANIO_ESCOLAR + 'T00:00:00');
        const cierreAnioComoFecha = new Date(CIERRE_ANIO_ESCOLAR + 'T00:00:00');
        const hoyEstaDentroDelAnio = hoyComoFecha >= inicioAnioComoFecha && hoyComoFecha <= cierreAnioComoFecha;
        semanaActual = obtenerLunesDeSemana(hoyEstaDentroDelAnio ? hoyComoFecha : inicioAnioComoFecha);
        renderizarSemana();

        @if(request()->has('config_hitos') || $errors->has('fecha_cierre_disponibilidad') || $errors->has('fecha_cierre_oferta_grupos') || $errors->has('fecha_cierre_inscripcion_grupos'))
            document.addEventListener('DOMContentLoaded', function () {
                const modalEl = document.getElementById('modalHitosSistema');
                if (modalEl) {
                    if (window.bootstrap && window.bootstrap.Modal) {
                        new window.bootstrap.Modal(modalEl).show();
                    } else if (window.$) {
                        $(modalEl).modal('show');
                    }
                }
            });
        @endif
    </script>
@stop
