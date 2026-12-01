@extends('adminlte::page')

@section('title', 'Nuevo año escolar · Año escolar')

@section('classes_body', 'sidebar-collapse layout-auth-fullscreen')

@section('css')
    @include('asistente_anio._estilos')
@stop

@section('content')
    @php
        // Lo escrito antes (si vuelve con "Atrás") o lo que mandó con errores.
        $valor = fn ($campo) => old($campo, $borrador[$campo] ?? '');
    @endphp
    <div class="bg-asistente">
        <div class="asistente-content asistente">
            @include('asistente_anio._pasos', ['pasoActual' => 1])

            @if (session('error'))
                <div class="alert alert-danger py-2 px-3 small border-0 mb-3" style="border-radius: 8px;">
                    <i class="fas fa-exclamation-circle me-1 mr-1"></i> {{ session('error') }}
                </div>
            @endif

            <div class="asistente-tarjeta">
                {{-- Hero Header Blanco --}}
                <div class="asistente-cabecera">
                    <div class="asistente-cabecera-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="asistente-cabecera-text">
                        <h5>Nuevo año escolar</h5>
                        <p>Escribe las fechas del año. Nada se guarda hasta el último paso: puedes volver atrás cuando quieras.</p>
                    </div>
                </div>

                <div class="asistente-cuerpo">
                    @if ($anioActivo)
                        <div class="nota-info">
                            <i class="fas fa-info-circle"></i>
                            <div>
                                El año escolar <strong>{{ $anioActivo->inicio_anio_escolar->format('Y') }} - {{ $anioActivo->cierre_anio_escolar->format('Y') }}</strong>
                                está activo actualmente. Al guardar, el nuevo período quedará activo y el anterior pasará a inactivo.
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('admin.asistente.anio.store') }}" method="POST" id="form-asistente-anio">
                        @csrf

                        <div class="row g-3">
                            {{-- Fecha de Inicio --}}
                            <div class="col-md-4">
                                <div class="floating-group">
                                    <input type="date"
                                           class="form-control @error('inicio_anio_escolar') is-invalid @enderror"
                                           id="inicio_anio_escolar"
                                           name="inicio_anio_escolar"
                                           value="{{ $valor('inicio_anio_escolar') }}"
                                           required>
                                    <label for="inicio_anio_escolar">
                                        <i class="fas fa-calendar-alt text-primary"></i> Fecha de inicio *
                                    </label>
                                </div>
                                @error('inicio_anio_escolar')
                                    <small class="mensaje-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Fecha de Cierre --}}
                            <div class="col-md-4">
                                <div class="floating-group">
                                    <input type="date"
                                           class="form-control @error('cierre_anio_escolar') is-invalid @enderror"
                                           id="cierre_anio_escolar"
                                           name="cierre_anio_escolar"
                                           value="{{ $valor('cierre_anio_escolar') }}"
                                           required>
                                    <label for="cierre_anio_escolar">
                                        <i class="fas fa-calendar-check text-primary"></i> Fecha de cierre *
                                    </label>
                                </div>
                                @error('cierre_anio_escolar')
                                    <small class="mensaje-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Fecha de Extensión --}}
                            <div class="col-md-4">
                                <div class="floating-group">
                                    <input type="date"
                                           class="form-control @error('extencion_anio_escolar') is-invalid @enderror"
                                           id="extencion_anio_escolar"
                                           name="extencion_anio_escolar"
                                           value="{{ $valor('extencion_anio_escolar') }}">
                                    <label for="extencion_anio_escolar">
                                        <i class="fas fa-calendar-plus text-primary"></i> Fecha de extensión (opcional)
                                    </label>
                                </div>
                                @error('extencion_anio_escolar')
                                    <small class="mensaje-error">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        {{-- Acciones --}}
                        <div class="acciones">
                            <a href="{{ route('admin.anio-escolar.seleccionar') }}" class="btn-secondary-modern">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                            <button type="submit" class="btn-primary-modern">
                                <span>Siguiente: lapso 1</span> <i class="fas fa-arrow-right"></i>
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
        // Validación en tiempo real: las mismas reglas que AsistenteAnioRequest.
        document.addEventListener('DOMContentLoaded', () => {
            ValidacionTiempoReal(document.getElementById('form-asistente-anio'), (f) => {
                const valor = (campo) => f.querySelector(`[name="${campo}"]`).value;
                const inicio = valor('inicio_anio_escolar'), cierre = valor('cierre_anio_escolar'), extension = valor('extencion_anio_escolar');
                const e = {};

                if (!inicio) e.inicio_anio_escolar = 'La fecha de inicio del año escolar es obligatoria.';
                if (!cierre) e.cierre_anio_escolar = 'La fecha de cierre del año escolar es obligatoria.';
                else if (inicio && cierre <= inicio) e.cierre_anio_escolar = 'La fecha de cierre debe ser posterior a la fecha de inicio.';
                if (extension && cierre && extension <= cierre) e.extencion_anio_escolar = 'La fecha de extensión debe ser posterior a la fecha de cierre.';

                return e;
            });
        });
    </script>
@stop
