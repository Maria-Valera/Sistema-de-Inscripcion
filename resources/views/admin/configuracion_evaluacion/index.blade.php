@extends('adminlte::page')

@section('title', 'Configuración de evaluación')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .hero-header-modern {
            background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%) !important;
            border: none !important;
            border-radius: 14px !important;
            box-shadow: 0 4px 14px rgba(74, 111, 193, 0.25) !important;
            padding: 1.25rem 1.5rem !important;
            margin-bottom: 1.5rem !important;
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
        /* Validación en tiempo real de M3 */
        .form-control-modern.campo-invalido { border-color: #dc3545; }
        .mensaje-error { display: block; color: #dc3545; font-size: 0.8rem; margin-top: 4px; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-header-modern">
        <div class="header-content d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="icon-wrapper">
                    <i class="fas fa-sliders-h"></i>
                </div>
                <div>
                    <h1 class="title-main">Configuración de evaluación</h1>
                    <p class="title-subtitle">Reglas de evaluación de cada año escolar</p>
                </div>
            </div>
            @can('configuracion_evaluacion.gestionar')
                {{-- Solo para el año activo, y solo si todavía no tiene configuración --}}
                @if (\App\Support\AnioEscolarSeleccionado::esActual() && $puedeCrear)
                    <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#modalCrear">
                        <i class="fas fa-plus"></i> <span>Nueva configuración</span>
                    </button>
                @endif
            @endcan
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">

        @can('configuracion_evaluacion.gestionar')
            @if ($puedeCrear)
                @include('admin.configuracion_evaluacion.modales.createModal')
            @endif
        @endcan

                {{-- Error del año escolar (no tiene campo en el formulario: el año siempre es el activo) --}}
        @error('anio_escolar_id')
            <div class="alerts-container">
                <div class="alert-modern alert-danger alert alert-dismissible fade show" role="alert">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div class="alert-content">
                        <h4>Error</h4>
                        <p>{{ $message }}</p>
                    </div>
                    <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @enderror

        {{-- Mensajes --}}
        @foreach (['success' => ['alert-success', 'fa-check-circle', 'Éxito'], 'error' => ['alert-danger', 'fa-exclamation-circle', 'Error']] as $clave => [$clase, $icono, $titulo])
            @if (session($clave))
                <div class="alerts-container">
                    <div class="alert-modern {{ $clase }} alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon"><i class="fas {{ $icono }}"></i></div>
                        <div class="alert-content">
                            <h4>{{ $titulo }}</h4>
                            <p>{{ session($clave) }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            @endif
        @endforeach

        @if ($errors->any())
            <div class="alerts-container">
                <div class="alert-modern alert-danger alert alert-dismissible fade show" role="alert">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div class="alert-content">
                        <h4>Revisa los datos</h4>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $mensaje)
                                <li>{{ $mensaje }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif

                <div class="card-modern">
            <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="header-left d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <i class="fas fa-list-ul"></i>
                    </div>
                    <div>
                        <h3 class="mb-0">Configuraciones por año escolar</h3>
                        <p class="mb-0 text-muted">{{ $configuraciones->total() }} registros encontrados</p>
                    </div>
                </div>
            </div>

            <div class="card-body-modern">
                <div class="table-wrapper">
                    <table class="table-modern table-ajustada">
                        <thead>
                            <tr>
                                <th style="text-align: center">Año escolar</th>
                                <th style="text-align: center">Escala</th>
                                <th style="text-align: center">Aprueba con</th>
                                <th style="text-align: center">Redondeo</th>
                                <th style="text-align: center">Alerta reprob.</th>
                                <th style="text-align: center">Máx. inasist.</th>
                                <th style="text-align: center">Máx. lapsos</th>
                                <th style="text-align: center">Máx. pendientes</th>
                                <th style="text-align: center">Meses momentos pend.</th>
                                @can('configuracion_evaluacion.gestionar')
                                    <th style="text-align: center; width: 120px">Acciones</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($configuraciones as $config)
                                <tr>
                                    <td style="text-align: center">
                                        <strong>{{ $config->anioEscolar->inicio_anio_escolar->format('Y') }} - {{ $config->anioEscolar->cierre_anio_escolar->format('Y') }}</strong>
                                    </td>
                                    <td style="text-align: center">{{ $config->nota_minima }} a {{ $config->nota_maxima }}</td>
                                    <td style="text-align: center">{{ $config->nota_aprobatoria }}</td>
                                    <td style="text-align: center">{{ $config->regla_redondeo->label() }}</td>
                                    <td style="text-align: center">{{ rtrim(rtrim(number_format((float) $config->porcentaje_alerta_reprobados, 2, '.', ''), '0'), '.') }}%</td>
                                    <td style="text-align: center">{{ rtrim(rtrim(number_format($config->porcentajeMaxInasistencias(), 2, '.', ''), '0'), '.') }}%</td>
                                    <td style="text-align: center">{{ $config->max_lapsos }}</td>
                                    <td style="text-align: center">{{ $config->max_areas_pendientes }}</td>
                                    <td style="text-align: center; font-size: 0.82rem;">
                                        M1: {{ \App\Models\ConfiguracionEvaluacion::nombreMes($config->mesDeMomento(1), true) }} ·
                                        M2: {{ \App\Models\ConfiguracionEvaluacion::nombreMes($config->mesDeMomento(2), true) }} ·
                                        M3: {{ \App\Models\ConfiguracionEvaluacion::nombreMes($config->mesDeMomento(3), true) }} ·
                                        M4: {{ \App\Models\ConfiguracionEvaluacion::nombreMes($config->mesDeMomento(4), true) }}
                                    </td>
                                    @can('configuracion_evaluacion.gestionar')
                                        <td style="text-align: center">
                                            {{-- Solo la del año activo se edita o elimina; las de años anteriores quedan como se usaron --}}
                                            @if ($config->anio_escolar_id === $anioActivo?->id)
                                                <div class="action-buttons">
                                                    <button class="action-btn btn-edit" data-bs-toggle="modal"
                                                    data-bs-target="#editarConfiguracion{{ $config->id }}" title="Editar">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button class="action-btn btn-delete" data-bs-toggle="modal"
                                                    data-bs-target="#eliminarConfiguracion{{ $config->id }}" title="Eliminar">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                                </div>
                                            @else
                                                <span class="text-muted" title="Año anterior: solo consulta">
                                                    <i class="fas fa-lock"></i> Solo consulta
                                                </span>
                                            @endif
                                        </td>
                                    @endcan
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10">
                                        <div class="empty-state">
                                            <div class="empty-icon"><i class="fas fa-sliders-h"></i></div>
                                            <h4>No hay configuraciones registradas</h4>
                                            <p>Crea la configuración de evaluación del año escolar.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @can('configuracion_evaluacion.gestionar')
                @foreach ($configuraciones as $config)
                    @if ($config->anio_escolar_id === $anioActivo?->id)
                        @include('admin.configuracion_evaluacion.modales.editModal')
                        @include('admin.configuracion_evaluacion.modales.deleteModal')
                    @endif
                @endforeach
            @endcan

            <div class="card-footer-modern d-flex flex-wrap align-items-center justify-content-between">
                <div>{{ $configuraciones->links() }}</div>
            </div>
        </div>
    </div>
@stop


@section('js')
    <script>
        // Validación en tiempo real (en español) de los formularios de crear y editar de M3.
        // Son las mismas reglas que ConfiguracionEvaluacionRequest: el servidor vuelve a validar al guardar.
        document.addEventListener('DOMContentLoaded', () => {
            const reglas = {
                nota_minima:                  { min: 0, max: 99,  nombre: 'La nota mínima', decimal: false },
                nota_maxima:                  { min: 1, max: 100, nombre: 'La nota máxima', decimal: false },
                nota_aprobatoria:             { min: 1, max: 99,  nombre: 'La nota aprobatoria', decimal: false },
                porcentaje_alerta_reprobados: { min: 0, max: 100, nombre: 'El porcentaje de alerta', decimal: true },
                porcentaje_max_inasistencias: { min: 0, max: 100, nombre: 'El porcentaje máximo de inasistencias', decimal: true },
                max_lapsos:                   { min: 1, max: 6,   nombre: 'El máximo de lapsos', decimal: false },
                momentos_quedada:             { min: 1, max: 6,   nombre: 'Los momentos para áreas quedadas', decimal: false },
                max_areas_pendientes:         { min: 0, max: 5,   nombre: 'El máximo de áreas pendientes', decimal: false },
            };

            function errorDe(campo, form) {
                const regla = reglas[campo.name];
                const texto = campo.value.trim();
                if (texto === '') return 'Este campo es obligatorio.';
                if (regla.decimal) {
                    if (isNaN(texto)) return 'Debe ser un número válido.';
                } else if (!/^-?\d+$/.test(texto)) {
                    return 'Debe ser un número entero.';
                }
                const valor = regla.decimal ? parseFloat(texto) : parseInt(texto, 10);
                if (valor < regla.min) return `${regla.nombre} debe ser como mínimo ${regla.min}.`;
                if (valor > regla.max) return `${regla.nombre} debe ser como máximo ${regla.max}.`;

                const leer = (nombre) => parseInt(form.querySelector(`[name="${nombre}"]`).value, 10);
                const minima = leer('nota_minima');
                const maxima = leer('nota_maxima');
                if (campo.name === 'nota_maxima' && !isNaN(minima) && valor <= minima) {
                    return 'La nota máxima debe ser mayor que la nota mínima.';
                }
                if (campo.name === 'nota_aprobatoria') {
                    if (!isNaN(minima) && valor <= minima) return 'La nota aprobatoria debe ser mayor que la nota mínima.';
                    if (!isNaN(maxima) && valor >= maxima) return 'La nota aprobatoria debe ser menor que la nota máxima.';
                }
                return '';
            }

            function mostrar(campo, mensaje) {
                let aviso = campo.parentElement.querySelector('.mensaje-error');
                if (!aviso) {
                    aviso = document.createElement('small');
                    aviso.className = 'mensaje-error';
                    campo.insertAdjacentElement('afterend', aviso);
                }
                aviso.textContent = mensaje;
                campo.classList.toggle('campo-invalido', mensaje !== '');
            }

            function validar(form, soloTocados) {
                let primero = null;
                form.querySelectorAll('input[type="number"]').forEach((campo) => {
                    if (!reglas[campo.name]) return;
                    const mensaje = errorDe(campo, form);
                    if (!soloTocados || campo.dataset.tocado) mostrar(campo, mensaje);
                    if (mensaje && !primero) primero = campo;
                });
                return primero;
            }

            document.querySelectorAll('form').forEach((form) => {
                if (!form.querySelector('[name="max_lapsos"]')) return; // solo los formularios de M3
                form.setAttribute('novalidate', 'novalidate'); // sin los avisos del navegador (salen en su idioma)

                form.querySelectorAll('input[type="number"]').forEach((campo) => {
                    campo.addEventListener('input', () => {
                        campo.dataset.tocado = '1';
                        validar(form, true);
                    });
                });

                form.addEventListener('submit', (evento) => {
                    form.querySelectorAll('input[type="number"]').forEach((campo) => campo.dataset.tocado = '1');
                    const primero = validar(form, false);
                    if (primero) {
                        evento.preventDefault();
                        primero.focus();
                    }
                });
            });
        });
    </script>
@stop
