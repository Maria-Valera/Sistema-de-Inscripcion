@extends('adminlte::page')

@section('title', 'Nuevo año escolar · Lapsos')

@section('classes_body', 'sidebar-collapse layout-auth-fullscreen')

@section('css')
    @include('asistente_anio._estilos')
@stop

@section('content')
    @php
        $fecha = fn ($f) => \Carbon\Carbon::parse($f)->format('d/m/Y');
        $rango = substr($anio['inicio_anio_escolar'], 0, 4) . ' - ' . substr($anio['cierre_anio_escolar'], 0, 4);
        // Lo escrito antes (si vuelve con "Atrás"), o vacío si entra por primera vez
        $valor = fn ($campo) => old($campo, $lapso[$campo] ?? '');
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
                        <h5>Lapsos del año escolar {{ $rango }}</h5>
                        <p>Del {{ $fecha($anio['inicio_anio_escolar']) }} al {{ $fecha($anio['cierre_anio_escolar']) }}. Ingresa los datos del primer lapso y añade más si lo requieres.</p>
                    </div>
                </div>

                <div class="asistente-cuerpo">
                    <div class="nota-info">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            Configura <strong>el primer lapso</strong> (con <strong>{{ \App\Models\Corte::CANTIDAD_POR_DEFECTO }} cortes de {{ \App\Models\Corte::PUNTOS_POR_DEFECTO }} puntos</strong>).
                            Puedes agregar los siguientes lapsos ahora con el botón <strong>"+"</strong> o continuar y completarlos más adelante desde el sistema.
                            @if ($origen)
                                La configuración de evaluación se copiará del año {{ $origen->inicio_anio_escolar->format('Y') }} - {{ $origen->cierre_anio_escolar->format('Y') }}.
                            @else
                                Se aplicará la configuración de evaluación estándar del sistema.
                            @endif
                        </div>
                    </div>

                    <form action="{{ route('admin.asistente.lapso.store') }}" method="POST" id="form-asistente-lapso">
                        @csrf

                        {{-- Campo oculto con los lapsos adicionales acumulados en memoria --}}
                        <input type="hidden" name="lapsos_adicionales" id="input_lapsos_adicionales" value="">

                        {{-- Formulario del Primer Lapso (Inicia completamente vacío) --}}
                        <div class="mb-2">
                            <h6 class="font-weight-bold text-dark mb-3">
                                <i class="fas fa-bookmark text-primary me-1"></i> Primer lapso (Requerido)
                            </h6>
                        </div>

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

                        {{-- Sección de Lapsos Adicionales con botón "+" --}}
                        <div class="mt-4 pt-3 border-top">
                            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                                <div>
                                    <h6 class="mb-0 font-weight-bold text-dark">
                                        <i class="fas fa-layer-group text-primary me-1"></i> Lapsos adicionales (Opcional)
                                    </h6>
                                    <small class="text-muted">Agrega los lapsos restantes ahora con el botón "+" o hazlo más tarde en el sistema.</small>
                                </div>
                                <button type="button" class="btn-primary-modern" id="btn-abrir-modal-lapso" style="padding: 0.45rem 1.1rem; font-size: 13.5px;">
                                    <i class="fas fa-plus"></i> <span>Agregar lapso</span>
                                </button>
                            </div>

                            {{-- Tabla de lapsos adicionales agregados en memoria --}}
                            <div id="contenedor-lapsos-adicionales" class="table-responsive" style="display: none;">
                                <table class="table table-bordered table-hover align-middle mb-0 bg-white" style="border-radius: 8px; overflow: hidden; font-size: 13.5px;">
                                    <thead style="background-color: #F8FAFC;">
                                        <tr>
                                            <th>Nombre</th>
                                            <th class="text-center">Desde</th>
                                            <th class="text-center">Hasta</th>
                                            <th class="text-center">Límite de carga</th>
                                            <th class="text-center" style="width: 80px;">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabla-lapsos-body">
                                        {{-- Se agregan dinámicamente con JS --}}
                                    </tbody>
                                </table>
                            </div>

                            {{-- Estado vacío --}}
                            <div id="vacio-lapsos-adicionales" class="p-3 text-center text-muted border rounded" style="background: #F8FAFC; font-size: 13px; border-style: dashed !important;">
                                <i class="fas fa-info-circle me-1"></i> No se han agregado lapsos adicionales. Puedes continuar con solo el primer lapso o hacer clic en <strong>"+ Agregar lapso"</strong>.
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

    {{-- Componente Modal para agregar lapsos adicionales --}}
    @include('asistente_anio._modal_lapso')
@stop

@section('js')
    @include('admin.lapsos._validacion_tiempo_real')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const anio = {
                inicio: @json($anio['inicio_anio_escolar']),
                cierre: @json($anio['cierre_anio_escolar'])
            };

            // Lapsos adicionales acumulados en memoria (si viene de volver "Atrás" o de sesión)
            let lapsosAdicionales = @json(is_string(old('lapsos_adicionales')) ? json_decode(old('lapsos_adicionales'), true) : old('lapsos_adicionales', $lapsosAdicionales ?? []));
            if (!Array.isArray(lapsosAdicionales)) lapsosAdicionales = [];

            const inputHidden = document.getElementById('input_lapsos_adicionales');
            const tablaBody = document.getElementById('tabla-lapsos-body');
            const contenedorTabla = document.getElementById('contenedor-lapsos-adicionales');
            const contenedorVacio = document.getElementById('vacio-lapsos-adicionales');
            const modalEl = document.getElementById('modalAgregarLapso');
            const modalInstance = new bootstrap.Modal(modalEl);

            // Función para renderizar la lista en memoria
            function renderizarLapsos() {
                tablaBody.innerHTML = '';
                if (lapsosAdicionales.length === 0) {
                    contenedorTabla.style.display = 'none';
                    contenedorVacio.style.display = 'block';
                } else {
                    contenedorVacio.style.display = 'none';
                    contenedorTabla.style.display = 'block';

                    lapsosAdicionales.forEach((lapso, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td><strong class="text-dark">${escapeHtml(lapso.nombre)}</strong></td>
                            <td class="text-center">${fechaLegible(lapso.fecha_inicio)}</td>
                            <td class="text-center">${fechaLegible(lapso.fecha_fin)}</td>
                            <td class="text-center">${fechaLegible(lapso.fecha_limite_carga)}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger" title="Eliminar lapso" onclick="eliminarLapsoAdicional(${index})">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        `;
                        tablaBody.appendChild(tr);
                    });
                }
                // Actualizar valor serializado para el envío al servidor
                inputHidden.value = JSON.stringify(lapsosAdicionales);
            }

            // Exponer función de eliminación a window
            window.eliminarLapsoAdicional = function(index) {
                lapsosAdicionales.splice(index, 1);
                renderizarLapsos();
            };

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            // Abrir modal con botón "+"
            document.getElementById('btn-abrir-modal-lapso').addEventListener('click', () => {
                const numSiguiente = 2 + lapsosAdicionales.length;
                document.getElementById('modal_lapso_nombre').value = `Lapso ${numSiguiente}`;
                document.getElementById('modal_lapso_fecha_inicio').value = '';
                document.getElementById('modal_lapso_fecha_fin').value = '';
                document.getElementById('modal_lapso_fecha_limite_carga').value = '';
                document.getElementById('modal-alert-error').style.display = 'none';
                modalInstance.show();
            });

            // Guardar en modal (acumulación en memoria)
            document.getElementById('btn-guardar-modal-lapso').addEventListener('click', () => {
                const nombre = document.getElementById('modal_lapso_nombre').value.trim();
                const inicio = document.getElementById('modal_lapso_fecha_inicio').value;
                const fin = document.getElementById('modal_lapso_fecha_fin').value;
                const limite = document.getElementById('modal_lapso_fecha_limite_carga').value;
                const errorBox = document.getElementById('modal-alert-error');
                const errorTexto = document.getElementById('modal-error-texto');

                function mostrarError(msg) {
                    errorTexto.textContent = msg;
                    errorBox.style.display = 'block';
                }

                errorBox.style.display = 'none';

                if (!nombre) return mostrarError('Debes indicar el nombre del lapso.');
                if (!inicio) return mostrarError('Debes indicar la fecha de inicio.');
                if (inicio < anio.inicio) return mostrarError(`No puede empezar antes del inicio del año escolar (${fechaLegible(anio.inicio)}).`);
                if (inicio > anio.cierre) return mostrarError(`No puede empezar después del cierre del año escolar (${fechaLegible(anio.cierre)}).`);

                if (!fin) return mostrarError('Debes indicar la fecha de fin.');
                if (fin <= inicio) return mostrarError('La fecha de fin debe ser posterior a la fecha de inicio.');
                if (fin > anio.cierre) return mostrarError(`No puede terminar después del cierre del año escolar (${fechaLegible(anio.cierre)}).`);

                if (!limite) return mostrarError('Debes indicar la fecha límite de carga de notas.');
                if (limite < fin) return mostrarError('La fecha límite de carga no puede ser anterior al fin del lapso.');

                // Validar que no se solape con el Lapso 1 del formulario principal
                const pInicio = document.getElementById('fecha_inicio').value;
                const pFin = document.getElementById('fecha_fin').value;
                if (pInicio && pFin) {
                    if (!(fin < pInicio || inicio > pFin)) {
                        return mostrarError('Las fechas coinciden o se solapan con las fechas del primer lapso.');
                    }
                }

                // Validar que no se solape con otros lapsos adicionales ya agregados
                for (const l of lapsosAdicionales) {
                    if (!(fin < l.fecha_inicio || inicio > l.fecha_fin)) {
                        return mostrarError(`Las fechas coinciden o se solapan con las de "${l.nombre}".`);
                    }
                }

                // Agregar al array en memoria y refrescar la vista
                lapsosAdicionales.push({
                    nombre: nombre,
                    fecha_inicio: inicio,
                    fecha_fin: fin,
                    fecha_limite_carga: limite
                });

                renderizarLapsos();
                modalInstance.hide();
            });

            // Inicializar renderizado inicial
            renderizarLapsos();

            // Validación en tiempo real del primer lapso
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
