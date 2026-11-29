@extends('adminlte::page')

@section('title', 'Nuevo año escolar · Lapso 1')

@section('classes_body', 'sidebar-collapse layout-auth-fullscreen')

@section('css')
    @include('asistente_anio._estilos')
@stop

@section('content')
    @php
        $fecha = fn ($f) => \Carbon\Carbon::parse($f)->format('d/m/Y');
        $rango = substr($anio['inicio_anio_escolar'], 0, 4) . ' - ' . substr($anio['cierre_anio_escolar'], 0, 4);
        // Lo escrito antes (si vuelve con "Atrás"), lo propuesto, o lo que mandó con errores.
        $valor = fn ($campo) => old($campo, $lapso[$campo]);
    @endphp
    <div class="bg-asistente">
        <div class="asistente-content asistente">
            @include('asistente_anio._pasos', ['pasoActual' => 2])

            @if (session('error'))
                <div class="alert alert-danger py-2 px-3 small border-0 mb-3" style="border-radius: 8px;">
                    <i class="fas fa-exclamation-circle me-1 mr-1"></i> {{ session('error') }}
                </div>
            @endif

            <div class="asistente-tarjeta">
                {{-- Hero Header Blanco --}}
                <div class="asistente-cabecera">
                    <div class="asistente-cabecera-icon">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="asistente-cabecera-text">
                        <h5>Lapso 1 del año escolar {{ $rango }}</h5>
                        <p>Del {{ $fecha($anio['inicio_anio_escolar']) }} al {{ $fecha($anio['cierre_anio_escolar']) }}. Revisa las fechas propuestas y ajústalas si hace falta.</p>
                    </div>
                </div>

                <div class="asistente-cuerpo">
                    <div class="nota-info">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            Aquí se crea <strong>el lapso 1</strong>, con <strong>{{ \App\Models\Corte::CANTIDAD_POR_DEFECTO }} cortes de {{ \App\Models\Corte::PUNTOS_POR_DEFECTO }} puntos</strong>
                            generados automáticamente. Los siguientes lapsos se configuran posteriormente dentro del módulo de <em>Lapsos</em>.
                            @if ($origen)
                                La configuración de evaluación se copiará del año {{ $origen->inicio_anio_escolar->format('Y') }} - {{ $origen->cierre_anio_escolar->format('Y') }}.
                            @else
                                Se aplicará la configuración de evaluación estándar del sistema.
                            @endif
                        </div>
                    </div>

                    <form action="{{ route('admin.asistente.lapso.store') }}" method="POST" id="form-asistente-lapso">
                        @csrf

                        <div class="row g-3">
                            {{-- Nombre del Lapso --}}
                            <div class="col-md-3">
                                <div class="floating-group">
                                    <input type="text"
                                           class="form-control @error('nombre') is-invalid @enderror"
                                           id="nombre"
                                           name="nombre"
                                           maxlength="50"
                                           value="{{ $valor('nombre') }}"
                                           placeholder=" "
                                           required>
                                    <label for="nombre">
                                        <i class="fas fa-tag text-primary"></i> Nombre del lapso *
                                    </label>
                                </div>
                                @error('nombre')
                                    <small class="mensaje-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Fecha de Inicio --}}
                            <div class="col-md-3">
                                <div class="floating-group">
                                    <input type="date"
                                           class="form-control @error('fecha_inicio') is-invalid @enderror"
                                           id="fecha_inicio"
                                           name="fecha_inicio"
                                           value="{{ $valor('fecha_inicio') }}"
                                           required>
                                    <label for="fecha_inicio">
                                        <i class="fas fa-calendar-alt text-primary"></i> Desde *
                                    </label>
                                </div>
                                @error('fecha_inicio')
                                    <small class="mensaje-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Fecha de Fin --}}
                            <div class="col-md-3">
                                <div class="floating-group">
                                    <input type="date"
                                           class="form-control @error('fecha_fin') is-invalid @enderror"
                                           id="fecha_fin"
                                           name="fecha_fin"
                                           value="{{ $valor('fecha_fin') }}"
                                           required>
                                    <label for="fecha_fin">
                                        <i class="fas fa-calendar-check text-primary"></i> Hasta *
                                    </label>
                                </div>
                                @error('fecha_fin')
                                    <small class="mensaje-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Fecha Límite de Carga --}}
                            <div class="col-md-3">
                                <div class="floating-group">
                                    <input type="date"
                                           class="form-control @error('fecha_limite_carga') is-invalid @enderror"
                                           id="fecha_limite_carga"
                                           name="fecha_limite_carga"
                                           value="{{ $valor('fecha_limite_carga') }}"
                                           required>
                                    <label for="fecha_limite_carga">
                                        <i class="fas fa-clock text-primary"></i> Límite de carga *
                                    </label>
                                </div>
                                @error('fecha_limite_carga')
                                    <small class="mensaje-error">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        {{-- Acciones --}}
                        <div class="acciones">
                            <a href="{{ route('admin.asistente.anio') }}" class="btn-secondary-modern">
                                <i class="fas fa-arrow-left"></i> Atrás
                            </a>
                            <button type="submit" class="btn-primary-modern">
                                <span>Siguiente: calendario</span> <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    @include('admin.lapsos._validacion_tiempo_real')
    <script>
        // Validación en tiempo real: las mismas reglas que AsistenteLapsoRequest.
        document.addEventListener('DOMContentLoaded', () => {
            const anio = { inicio: @json($anio['inicio_anio_escolar']), cierre: @json($anio['cierre_anio_escolar']) };

            ValidacionTiempoReal(document.getElementById('form-asistente-lapso'), (f) => {
                const valor = (campo) => f.querySelector(`[name="${campo}"]`).value.trim();
                const nombre = valor('nombre'), inicio = valor('fecha_inicio'), fin = valor('fecha_fin'), limite = valor('fecha_limite_carga');
                const e = {};

                if (nombre === '') e.nombre = 'Debes indicar el nombre del lapso.';

                if (!inicio) e.fecha_inicio = 'Debes indicar la fecha de inicio.';
                else if (inicio < anio.inicio) e.fecha_inicio = `No puede empezar antes del inicio del año escolar (${fechaLegible(anio.inicio)}).`;
                else if (inicio > anio.cierre) e.fecha_inicio = `No puede empezar después del cierre del año escolar (${fechaLegible(anio.cierre)}).`;

                if (!fin) e.fecha_fin = 'Debes indicar la fecha de fin.';
                else if (inicio && fin <= inicio) e.fecha_fin = 'La fecha de fin debe ser posterior a la fecha de inicio.';
                else if (fin > anio.cierre) e.fecha_fin = `No puede terminar después del cierre del año escolar (${fechaLegible(anio.cierre)}).`;

                if (!limite) e.fecha_limite_carga = 'Debes indicar la fecha límite de carga de notas.';
                else if (fin && limite < fin) e.fecha_limite_carga = 'La fecha límite de carga no puede ser anterior al fin del lapso.';

                return e;
            });
        });
    </script>
@stop
