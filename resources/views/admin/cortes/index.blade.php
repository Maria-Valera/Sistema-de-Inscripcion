@extends('adminlte::page')

@section('title', 'Cortes de ' . $lapso->nombre)

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <style>
        .hero-header-modern {
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%) !important;
            border: none !important;
            border-radius: 14px !important;
            box-shadow: 0 4px 14px rgba(74, 111, 193, 0.25) !important;
            padding: 1.25rem 1.5rem !important;
            margin-bottom: 0.75rem !important;
            color: #FFFFFF !important;
        }
        .hero-header-modern .icon-wrapper {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.2) !important;
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
            box-shadow: none !important;
        }
        .hero-header-modern .icon-wrapper i { color: #FFFFFF !important; }
        .hero-header-modern .title-main {
            color: #FFFFFF !important;
            font-size: 1.45rem !important;
            font-weight: 700 !important;
            margin: 0 !important;
        }
        .hero-header-modern .title-subtitle {
            color: rgba(255, 255, 255, 0.85) !important;
            font-size: 0.88rem !important;
            margin: 0.25rem 0 0 0 !important;
        }
        .btn-hero-white {
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.5rem !important;
            background-color: #FFFFFF !important;
            color: #4A6FC1 !important;
            border: 1px solid #FFFFFF !important;
            padding: 0.55rem 1.15rem !important;
            border-radius: 8px !important;
            font-size: 0.9rem !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.12) !important;
            cursor: pointer !important;
            transition: all 0.18s ease !important;
        }
        .btn-hero-white i { color: #4A6FC1 !important; }
        .btn-hero-white:hover {
            background-color: #F8FAFC !important;
            color: #37549A !important;
            transform: translateY(-1px);
        }
        .mensaje-error { display: block; color: #dc3545; font-size: 0.8rem; margin-top: 4px; }
        .badge-estado { padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.78rem; font-weight: 600; }
        .badge-planificado { background: #e5e7eb; color: #374151; }
        .badge-abierto { background: #d1fae5; color: #065f46; }
        .badge-cerrado { background: #fee2e2; color: #991b1b; }
        .resumen-puntos { display: inline-flex; align-items: center; gap: 0.65rem; padding: 0.4rem 0.85rem; border-radius: 8px; margin-bottom: 0; font-size: 0.85rem; font-weight: 600; }
        .resumen-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .resumen-pendiente { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .resumen-puntos .cifra { font-size: 1.05rem; font-weight: 800; white-space: nowrap; }
        .resumen-alerta { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .form-control-modern.campo-invalido { border-color: #dc3545; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="icon-wrapper">
                    <i class="fas fa-cut"></i>
                </div>
                <div>
                    <h1 class="title-main">Cortes de {{ $lapso->nombre }}</h1>
                    <p class="title-subtitle">
                        Año escolar {{ $lapso->anioEscolar->inicio_anio_escolar->format('Y') }} - {{ $lapso->anioEscolar->cierre_anio_escolar->format('Y') }}
                        · del {{ $lapso->fecha_inicio->format('d/m/Y') }} al {{ $lapso->fecha_fin->format('d/m/Y') }}
                    </p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.lapsos.index') }}" class="btn btn-outline-light" style="border-radius: 8px; font-weight: 600;">
                    <i class="fas fa-arrow-left me-1"></i> Volver a lapsos
                </a>
                @can('cortes.gestionar')
                    @if ($puedeCrear && \App\Support\AnioEscolarSeleccionado::esActual() && $lapso->estado !== \App\Enums\EstadoLapso::Cerrado)
                        <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#crearCorte">
                            <i class="fas fa-plus"></i> <span>Nuevo corte</span>
                        </button>
                    @endif
                @endcan
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')
        @include('admin.lapsos._mensajes')

        @if ($config)
            @php $texto = fn ($n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.'); @endphp
                        @php $cantidad = $cortes->count(); @endphp
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="resumen-puntos {{ $cantidad > 0 ? 'resumen-ok' : 'resumen-pendiente' }}">
                    <span class="cifra">{{ $texto($totalLapso) }} pts</span>
                    <span>
                        @if ($cantidad > 0)
                            <i class="fas fa-check-circle"></i> {{ $cantidad }} {{ $cantidad === 1 ? 'corte' : 'cortes' }}: el lapso vale {{ $texto($totalLapso) }} puntos.
                        @else
                            <i class="fas fa-exclamation-triangle"></i> Este lapso todavía no tiene cortes: créalos antes de abrirlo.
                        @endif
                        @if ($lapso->estado !== \App\Enums\EstadoLapso::Planificado)
                            Con el lapso {{ strtolower($lapso->estado->label()) }} ya no se agregan ni se borran cortes.
                        @endif
                    </span>
                </div>
                @if ($cantidad > 0)
                    <p class="text-muted mb-0" style="font-size: 0.8rem;">
                        <i class="fas fa-calculator me-1"></i>
                        Nota del lapso = suma de los cortes ÷ {{ $cantidad }}
                        (ej.: {{ $texto($totalLapso) }} ÷ {{ $cantidad }} = {{ $texto($totalLapso / $cantidad) }}).
                    </p>
                @endif
            </div>
        @else
            <div class="alert alert-warning">
                Este año escolar no tiene configuración de evaluación. Créala primero en
                <a href="{{ route('admin.configuracion_evaluacion.index') }}">Configuración de Evaluación</a>.
            </div>
        @endif

        @if ($lapso->estado === \App\Enums\EstadoLapso::Cerrado)
            <div class="alert alert-secondary">
                <i class="fas fa-lock me-1"></i> {{ $lapso->nombre }} está cerrado: sus cortes ya no se pueden modificar.
            </div>
        @endif

        <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <i class="fas fa-list-ol"></i>
                    </div>
                    <div>
                        <h3 class="mb-0">Cortes del lapso</h3>
                        <p class="mb-0 text-muted">
                            {{ $cortes->count() }}
                            de {{ \App\Models\Corte::MAXIMO_POR_LAPSO }} como máximo
                        </p>
                    </div>
                </div>
                <div style="min-width: 240px;">
                    <input type="search" id="buscarCorte" class="form-control form-control-sm"
                        placeholder="Buscar corte por nombre o estado...">
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th style="text-align: center">N°</th>
                                <th>Nombre</th>
                                <th style="text-align: center">Vale</th>
                                <th style="text-align: center">Nota mín.</th>
                                <th style="text-align: center">Desde</th>
                                <th style="text-align: center">Hasta</th>
                                <th style="text-align: center">Límite de carga</th>
                                <th style="text-align: center">Estado</th>
                                <th style="text-align: center; width: 140px">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cortes as $corte)
                                <tr class="fila-corte" data-texto="{{ strtolower($corte->numero . ' ' . $corte->nombre . ' ' . $corte->estado->label()) }}">
                                    <td style="text-align: center"><strong>{{ $corte->numero }}</strong></td>
                                    <td>{{ $corte->nombre }}</td>
                                    <td style="text-align: center">{{ rtrim(rtrim(number_format((float) $corte->peso_lapso, 2, '.', ''), '0'), '.') }} pts</td>
                                    <td style="text-align: center">
                                        {{ $corte->nota_minima_corte !== null ? rtrim(rtrim(number_format((float) $corte->nota_minima_corte, 2, '.', ''), '0'), '.') . ' pts' : '—' }}
                                    </td>
                                    <td style="text-align: center">@fecha($corte->fecha_inicio)</td>
                                    <td style="text-align: center">@fecha($corte->fecha_fin)</td>
                                    <td style="text-align: center">@fecha($corte->fecha_limite_carga)</td>
                                    <td style="text-align: center">
                                        <span class="badge-estado badge-{{ $corte->estado->value }}">{{ $corte->estado->label() }}</span>
                                        @if ($corte->estado === \App\Enums\EstadoCorte::Cerrado)
                                            <div class="small text-muted mt-1">
                                                <i class="fas fa-lock"></i> {{ $corte->corte_notas_count }} notas
                                            </div>
                                        @endif
                                    </td>
                                    <td style="text-align: center">
                                        @can('cortes.gestionar')
                                            @if (\App\Support\AnioEscolarSeleccionado::esActual() && $lapso->estado !== \App\Enums\EstadoLapso::Cerrado)
                                                @if ($corte->estado === \App\Enums\EstadoCorte::Cerrado)
                                                    <span class="text-muted small" title="Corte cerrado: no editable">
                                                        <i class="fas fa-lock"></i> Cerrado
                                                    </span>
                                                @else
                                                    <div class="action-buttons">
                                                        @if ($corte->estado === \App\Enums\EstadoCorte::Planificado && $lapso->estado === \App\Enums\EstadoLapso::Abierto)
                                                            <button class="action-btn btn-view" data-bs-toggle="modal"
                                                                data-bs-target="#abrirCorte{{ $corte->id }}" title="Abrir corte">
                                                                <i class="fas fa-lock-open"></i>
                                                            </button>
                                                        @endif
                                                        @if ($corte->estado === \App\Enums\EstadoCorte::Abierto)
                                                            <button class="action-btn btn-delete" data-bs-toggle="modal"
                                                                data-bs-target="#cerrarCorte{{ $corte->id }}" title="Cerrar corte y calcular notas">
                                                                <i class="fas fa-lock"></i>
                                                            </button>
                                                        @endif
                                                        <button class="action-btn btn-edit" data-bs-toggle="modal"
                                                            data-bs-target="#editarCorte{{ $corte->id }}" title="Editar">
                                                            <i class="fas fa-pen"></i>
                                                        </button>
                                                        @if ($lapso->estado === \App\Enums\EstadoLapso::Planificado && $corte->estado === \App\Enums\EstadoCorte::Planificado)
                                                            <button class="action-btn btn-delete" data-bs-toggle="modal"
                                                                data-bs-target="#eliminarCorte{{ $corte->id }}" title="Eliminar">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-cut"></i></div>
                                            <h4>Este lapso no tiene cortes</h4>
                                            <p>Crea sus cortes hasta completar los puntos del lapso.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @can('cortes.gestionar')
                @if ($puedeCrear)
                    @include('admin.cortes.modales.createModal')
                @endif
                @foreach ($cortes as $corte)
                    @if ($corte->estado !== \App\Enums\EstadoCorte::Cerrado)
                        @include('admin.cortes.modales.editModal')
                        @if ($corte->estado === \App\Enums\EstadoCorte::Planificado && $lapso->estado === \App\Enums\EstadoLapso::Abierto)
                            @include('admin.cortes.modales.abrirModal')
                        @endif
                        @if ($corte->estado === \App\Enums\EstadoCorte::Abierto)
                            @include('admin.cortes.modales.cerrarModal')
                        @endif
                        @if ($lapso->estado === \App\Enums\EstadoLapso::Planificado && $corte->estado === \App\Enums\EstadoCorte::Planificado)
                            @include('admin.cortes.modales.deleteModal')
                        @endif
                    @endif
                @endforeach
            @endcan
        </div>
    </div>
@stop

@section('js')
    @include('admin.lapsos._reabrir_modal')
    @include('admin.lapsos._validacion_tiempo_real')

    @if ($config)
        @php
            // Los cortes del lapso, para revisar en el navegador números repetidos y puntos disponibles.
            $datosCortes = $cortes->map(fn ($c) => [
                'id' => (string) $c->id,
                'numero' => $c->numero,
                'peso' => (float) $c->peso_lapso,
            ])->values();
        @endphp
        <script>
            // Validación en tiempo real de los cortes: las mismas reglas que CorteRequest.
            document.addEventListener('DOMContentLoaded', () => {
                // Búsqueda en vivo en la tabla de cortes
                const buscador = document.getElementById('buscarCorte');
                if (buscador) {
                    buscador.addEventListener('input', () => {
                        const q = buscador.value.trim().toLowerCase();
                        document.querySelectorAll('tr.fila-corte').forEach((tr) => {
                            tr.style.display = tr.dataset.texto.includes(q) ? '' : 'none';
                        });
                    });
                }

                const lapso = {
                    inicio: @json($lapso->fecha_inicio->toDateString()),
                    fin: @json($lapso->fecha_fin->toDateString()),
                    estado: @json($lapso->estado->value),
                };
                const maxCortes = {{ \App\Models\Corte::MAXIMO_POR_LAPSO }};
                const maxPuntos = {{ (float) $config->nota_maxima }};

                const cortes = @json($datosCortes);

                document.querySelectorAll('form.form-corte').forEach((form) => {
                    ValidacionTiempoReal(form, (f) => {
                        const valor = (nombre) => f.querySelector(`[name="${nombre}"]`).value.trim();
                        const otros = cortes.filter((c) => c.id !== f.dataset.corteId);
                        const e = {};

                        const numero = valor('numero');
                        if (numero === '') e.numero = 'Debes indicar el número del corte.';
                        else if (!/^\d+$/.test(numero)) e.numero = 'Debe ser un número entero.';
                        else if (+numero < 1) e.numero = 'El número del corte debe ser como mínimo 1.';
                        else if (+numero > maxCortes) e.numero = `Un lapso tiene como máximo ${maxCortes} cortes.`;
                        else if (otros.some((c) => c.numero === +numero)) e.numero = 'Ya existe un corte con ese número en este lapso.';

                        if (valor('nombre') === '') e.nombre = 'Debes indicar el nombre del corte.';

                        // Puntos: más de 0 y sin pasar de la nota máxima del año
                        const peso = valor('peso_lapso');

                        if (peso === '') e.peso_lapso = 'Debes indicar cuántos puntos vale el corte.';
                        else if (isNaN(peso)) e.peso_lapso = 'Los puntos deben ser un número.';
                        else if (+peso <= 0) e.peso_lapso = 'El corte debe valer más de 0 puntos.';
                        else if (+peso - maxPuntos > 0.001) e.peso_lapso = `Un corte no puede valer más de ${numeroLegible(maxPuntos)} puntos.`;

                        const notaMin = valor('nota_minima_corte');
                        if (notaMin !== '') {
                            if (isNaN(notaMin)) e.nota_minima_corte = 'La nota mínima del corte debe ser un número.';
                            else if (+notaMin < 0) e.nota_minima_corte = 'La nota mínima del corte no puede ser negativa.';
                            else if (peso !== '' && !isNaN(peso) && +notaMin - +peso > 0.001) {
                                e.nota_minima_corte = 'La nota mínima del corte no puede superar los puntos que vale el corte.';
                            }
                        }

                        // Fechas (opcionales) dentro del lapso
                        const inicio = valor('fecha_inicio');
                        const fin = valor('fecha_fin');
                        const limite = valor('fecha_limite_carga');
                        const rango = `(${fechaLegible(lapso.inicio)} al ${fechaLegible(lapso.fin)})`;

                        if (inicio && inicio < lapso.inicio) e.fecha_inicio = `El corte no puede empezar antes que el lapso ${rango}.`;
                        else if (inicio && inicio > lapso.fin) e.fecha_inicio = `El corte no puede empezar después de que termine el lapso ${rango}.`;

                        if (fin && fin < lapso.inicio) e.fecha_fin = `El corte no puede terminar antes de que empiece el lapso ${rango}.`;
                        else if (fin && fin > lapso.fin) e.fecha_fin = `El corte no puede terminar después del lapso ${rango}.`;
                        else if (inicio && fin && fin < inicio) e.fecha_fin = 'La fecha de fin no puede ser anterior a la fecha de inicio.';

                        if (!limite) e.fecha_limite_carga = 'Debes indicar la fecha límite de carga de notas.';
                        else if (fin && limite < fin) e.fecha_limite_carga = 'La fecha límite de carga no puede ser anterior al fin del corte.';

                        if (valor('estado') === 'abierto' && lapso.estado !== 'abierto') {
                            e.estado = 'Solo se puede abrir un corte cuando su lapso está abierto.';
                        }

                        return e;
                    });
                });
            });
        </script>
    @endif
@stop
