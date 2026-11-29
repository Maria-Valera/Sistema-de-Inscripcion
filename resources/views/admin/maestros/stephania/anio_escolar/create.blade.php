@extends('adminlte::page')

@section('title', 'Nuevo año escolar · Configuración')

@section('classes_body', 'sidebar-collapse layout-auth-fullscreen')

@section('css')
    @include('asistente_anio._estilos')
@stop

@section('content')
    <div class="bg-asistente">
        <div class="asistente-content asistente">
            @include('asistente_anio._pasos', ['pasoActual' => 1])

            {{-- Tarjeta Principal --}}
            <div class="asistente-tarjeta">
            {{-- Hero Header Blanco --}}
            <div class="asistente-cabecera">
                <div class="asistente-cabecera-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="asistente-cabecera-text">
                    <h5>Nuevo año escolar</h5>
                    <p id="subtitulo_fechas">Del 01/09/{{ date('Y') }} al 30/06/{{ date('Y') + 1 }}. Configura las fechas de apertura y cierre del nuevo período.</p>
                </div>
            </div>

            {{-- Cuerpo del Formulario --}}
            <div class="asistente-cuerpo">
                {{-- Alerta Informativa --}}
                <div class="nota-info">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        Configura las fechas del nuevo año escolar. En los siguientes pasos podrás definir los lapsos y el calendario académico.
                    </div>
                </div>

                <form action="{{ route('admin.anio-escolar.store') }}" method="POST" id="form-crear-anio-asistente">
                    @csrf

                    <div class="row g-3">
                        {{-- Fecha de Inicio --}}
                        <div class="col-md-6">
                            <div class="floating-group">
                                <input type="date"
                                       class="form-control @error('inicio_anio_escolar') is-invalid @enderror"
                                       id="inicio_anio_escolar"
                                       name="inicio_anio_escolar"
                                       value="{{ old('inicio_anio_escolar') }}"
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
                        <div class="col-md-6">
                            <div class="floating-group">
                                <input type="date"
                                       class="form-control @error('cierre_anio_escolar') is-invalid @enderror"
                                       id="cierre_anio_escolar"
                                       name="cierre_anio_escolar"
                                       value="{{ old('cierre_anio_escolar') }}"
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
                        <div class="col-md-6">
                            <div class="floating-group">
                                <input type="date"
                                       class="form-control @error('extencion_anio_escolar') is-invalid @enderror"
                                       id="extencion_anio_escolar"
                                       name="extencion_anio_escolar"
                                       value="{{ old('extencion_anio_escolar') }}">
                                <label for="extencion_anio_escolar">
                                    <i class="fas fa-calendar-plus text-primary"></i> Fecha de extensión (opcional)
                                </label>
                            </div>
                            @error('extencion_anio_escolar')
                                <small class="mensaje-error">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- Estado --}}
                        <div class="col-md-6">
                            <div class="floating-group">
                                <select class="form-control form-select @error('status') is-invalid @enderror"
                                        id="status"
                                        name="status"
                                        required>
                                    <option value="Activo" {{ old('status', 'Activo') === 'Activo' ? 'selected' : '' }}>Activo</option>
                                    <option value="Inactivo" {{ old('status') === 'Inactivo' ? 'selected' : '' }}>Inactivo</option>
                                    <option value="Extendido" {{ old('status') === 'Extendido' ? 'selected' : '' }}>Extendido</option>
                                </select>
                                <label for="status">
                                    <i class="fas fa-toggle-on text-primary"></i> Estado *
                                </label>
                            </div>
                            @error('status')
                                <small class="mensaje-error">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- Duración / Validación dinámica --}}
                        <div class="col-12">
                            <div id="error_validacion_fechas" class="alert alert-danger py-2 px-3 small border-0 d-none" style="border-radius: 8px;">
                                <i class="fas fa-exclamation-triangle me-1 mr-1"></i>
                                <span id="texto_error_fechas"></span>
                            </div>
                            <div id="info_duracion" class="alert alert-success py-2 px-3 small border-0 d-none" style="background-color: #ecfdf5; color: #047857; border-radius: 8px;">
                                <i class="fas fa-clock me-1 mr-1"></i>
                                <strong>Duración estimada:</strong> <span id="texto_duracion"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Acciones --}}
                    <div class="acciones">
                        <a href="{{ route('admin.anio-escolar.seleccionar') }}" class="btn-secondary-modern">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="submit" class="btn-primary-modern" id="btn-guardar-seguir">
                            <span>Guardar y continuar a Lapsos</span> <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputInicio = document.getElementById('inicio_anio_escolar');
        const inputCierre = document.getElementById('cierre_anio_escolar');
        const subtitulo = document.getElementById('subtitulo_fechas');
        const errorDiv = document.getElementById('error_validacion_fechas');
        const textoError = document.getElementById('texto_error_fechas');
        const infoDuracion = document.getElementById('info_duracion');
        const textoDuracion = document.getElementById('texto_duracion');
        const btnGuardar = document.getElementById('btn-guardar-seguir');

        // Prellenar con fechas estándar si están vacías
        if (inputInicio && inputCierre && !inputInicio.value && !inputCierre.value) {
            const hoy = new Date();
            const anioActual = hoy.getFullYear();
            const mesActual = hoy.getMonth();
            const anioInicio = mesActual >= 7 ? anioActual : anioActual - 1;
            inputInicio.value = `${anioInicio}-09-01`;
            inputCierre.value = `${anioInicio + 1}-06-30`;
        }

        function formatearFecha(cadenaFecha) {
            if (!cadenaFecha) return '';
            const partes = cadenaFecha.split('-');
            if (partes.length === 3) {
                return `${partes[2]}/${partes[1]}/${partes[0]}`;
            }
            return cadenaFecha;
        }

        function actualizarSubtituloYValidacion() {
            if (!inputInicio || !inputCierre) return;

            const valInicio = inputInicio.value;
            const valCierre = inputCierre.value;

            // Actualizar subtítulo dinámico de la cabecera
            if (valInicio && valCierre && subtitulo) {
                subtitulo.textContent = `Del ${formatearFecha(valInicio)} al ${formatearFecha(valCierre)}. Configura las fechas de apertura y cierre del nuevo período.`;
            }

            if (errorDiv) errorDiv.classList.add('d-none');
            inputInicio.classList.remove('is-invalid');
            inputCierre.classList.remove('is-invalid');
            if (btnGuardar) btnGuardar.disabled = false;

            if (!valInicio || !valCierre) {
                if (infoDuracion) infoDuracion.classList.add('d-none');
                return;
            }

            const inicio = new Date(valInicio + 'T00:00:00');
            const cierre = new Date(valCierre + 'T00:00:00');

            if (cierre <= inicio) {
                if (textoError) textoError.textContent = 'La fecha de cierre debe ser posterior a la fecha de inicio.';
                if (errorDiv) errorDiv.classList.remove('d-none');
                if (infoDuracion) infoDuracion.classList.add('d-none');
                inputCierre.classList.add('is-invalid');
                if (btnGuardar) btnGuardar.disabled = true;
                return;
            }

            const diffTiempo = cierre - inicio;
            const dias = Math.floor(diffTiempo / (1000 * 60 * 60 * 24));
            const meses = Math.floor(dias / 30);

            if (meses < 6) {
                if (textoError) textoError.textContent = 'El año escolar debe tener una duración mínima recomendada de 6 meses.';
                if (errorDiv) errorDiv.classList.remove('d-none');
            }

            if (textoDuracion) textoDuracion.textContent = `${meses} meses (${dias} días)`;
            if (infoDuracion) infoDuracion.classList.remove('d-none');
        }

        if (inputInicio) inputInicio.addEventListener('input', actualizarSubtituloYValidacion);
        if (inputCierre) inputCierre.addEventListener('input', actualizarSubtituloYValidacion);
        if (inputInicio) inputInicio.addEventListener('change', actualizarSubtituloYValidacion);
        if (inputCierre) inputCierre.addEventListener('change', actualizarSubtituloYValidacion);

        actualizarSubtituloYValidacion();
    });
</script>
@stop
