<div class="modal fade" id="modalCrearRegla" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-labelledby="modalCrearReglaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" style="max-width: 860px;">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <!-- Header Limpio (Fondo Blanco con Icono Azul Pastel) -->
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 42px; height: 42px; border-radius: 12px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-exchange-alt" style="font-size: 1.15rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalCrearReglaLabel"
                            style="color: #1E293B; font-size: 1.1rem;">
                            Nueva Regla de Conversión
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.82rem;">Equivalencia entre planes curriculares (Circular 01 MPPE)</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.conversion-reglas.store') }}" method="POST" id="formCrearRegla" class="d-flex flex-column m-0">
                @csrf
                {{-- Permite que el servidor sepa qué modal reabrir si hay errores de validación --}}
                <input type="hidden" name="_modal" value="modalCrearRegla">

                <div class="modal-body p-4" style="background-color: #FFFFFF;">
                    @if ($errors->any() && old('_modal') === 'modalCrearRegla')
                        <div class="alert alert-danger py-2 px-3 mb-3" style="font-size: 0.85rem; border-radius: 10px;">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- SECCIÓN 1: Planes y Grado (Fondo Azul Pastel) -->
                    <div style="background-color: #F0F9FF; border: 1px solid #E0F2FE; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                        <h6 class="d-flex align-items-center mb-3" style="font-size: 14px; font-weight: 600; text-transform: uppercase; color: #1E3A8A; letter-spacing: 0.3px;">
                            <i class="fas fa-graduation-cap me-2" style="color: #0284C7; font-size: 1rem;"></i>
                            <span>Planes y Grado</span>
                        </h6>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px;">
                            <!-- Plan Origen -->
                            <div class="floating-group mb-0">
                                <label for="pensum_origen_id">Plan Origen *</label>
                                <select name="pensum_origen_id" id="pensum_origen_id" class="form-select @error('pensum_origen_id') is-invalid @enderror" placeholder=" " required style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                    <option value="">Seleccione plan origen...</option>
                                    @foreach($pensums as $p)
                                        <option value="{{ $p->id }}" {{ old('pensum_origen_id', $origenId) == $p->id ? 'selected' : '' }}>
                                            {{ $p->codigo }} - {{ $p->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted" style="font-size: 11px;">Plan desde donde provienen las notas.</small>
                                @error('pensum_origen_id')
                                    <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Plan Destino -->
                            <div class="floating-group mb-0">
                                <label for="pensum_destino_id">Plan Destino *</label>
                                <select name="pensum_destino_id" id="pensum_destino_id" class="form-select @error('pensum_destino_id') is-invalid @enderror" placeholder=" " required style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                    <option value="">Seleccione plan destino...</option>
                                    @foreach($pensums as $p)
                                        <option value="{{ $p->id }}" {{ old('pensum_destino_id', $destinoId) == $p->id ? 'selected' : '' }}>
                                            {{ $p->codigo }} - {{ $p->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted" style="font-size: 11px;">Plan oficial al que se transfiere.</small>
                                @error('pensum_destino_id')
                                    <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Grado Destino -->
                            <div class="floating-group mb-0">
                                <label for="grado_destino_id">Grado Destino *</label>
                                <select name="grado_destino_id" id="grado_destino_id" class="form-select @error('grado_destino_id') is-invalid @enderror" placeholder=" " required style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                    <option value="">Seleccione grado...</option>
                                    @foreach($grados as $g)
                                        <option value="{{ $g->id }}" {{ old('grado_destino_id') == $g->id ? 'selected' : '' }}>
                                            {{ $g->nombre_grado ?? ($g->numero_grado ? $g->numero_grado . '° Año' : 'Grado ' . $g->id) }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted" style="font-size: 11px;">Año correspondiente en destino.</small>
                                @error('grado_destino_id')
                                    <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 2: Materias y Regla (Fondo Morado Pastel) -->
                    <div style="background-color: #F5F3FF; border: 1px solid #EDE9FE; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                        <h6 class="d-flex align-items-center mb-3" style="font-size: 14px; font-weight: 600; text-transform: uppercase; color: #6B21A8; letter-spacing: 0.3px;">
                            <i class="fas fa-exchange-alt me-2" style="color: #7C3AED; font-size: 1rem;"></i>
                            <span>Materias y Regla</span>
                        </h6>

                        <!-- Asignatura Resultante y Tipo de Regla -->
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 16px;">
                            <div class="floating-group mb-0">
                                <label for="area_destino_id">Asignatura Resultante (Destino) *</label>
                                <select name="area_destino_id" id="area_destino_id" class="form-select @error('area_destino_id') is-invalid @enderror" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                    <option value="">Seleccione la materia en pensum destino (o vacío)...</option>
                                    @foreach($areas as $a)
                                        <option value="{{ $a->id }}" {{ old('area_destino_id') == $a->id ? 'selected' : '' }}>
                                            [{{ $a->siglas }}] {{ $a->nombre_area_formacion }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted" style="font-size: 11px;">Materia que se aprobará u homologará.</small>
                                @error('area_destino_id')
                                    <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="floating-group mb-0">
                                <label for="tipo_regla">Tipo de Regla (Circular 01 MPPE) *</label>
                                <select name="tipo_regla" id="tipo_regla" class="form-select @error('tipo_regla') is-invalid @enderror" placeholder=" " required onchange="ajustarCamposOrigenes(this.value, 'crear')" style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                    <option value="directa" {{ old('tipo_regla', 'directa') == 'directa' ? 'selected' : '' }}>
                                        Homologación Directa (Pasa nota idéntica de 1 materia)
                                    </option>
                                    <option value="promedio" {{ old('tipo_regla') == 'promedio' ? 'selected' : '' }}>
                                        Promedio (Promedia notas de 2 o más materias)
                                    </option>
                                    <option value="exonerada" {{ old('tipo_regla') == 'exonerada' ? 'selected' : '' }}>
                                        Exonerada (Se imprime «EX», no lleva materias de origen)
                                    </option>
                                    <option value="no_cuenta" {{ old('tipo_regla') == 'no_cuenta' ? 'selected' : '' }}>
                                        No se toma en cuenta (PGCRP u otras sin equivalencia)
                                    </option>
                                </select>
                                <small class="text-muted" style="font-size: 11px;">• Directa: 1 origen | • Promedio: 2 o más | • Exonerada: 0</small>
                                @error('tipo_regla')
                                    <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Sub-bloque especial: Asignaturas del Plan de Origen (Sin línea morada, fondo blanco limpio) -->
                        <div id="bloqueOrigenesCrear" style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 14px;">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <div class="d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px; border-radius: 6px; background-color: #F1F5F9; color: #475569;">
                                    <i class="fas fa-link" style="font-size: 0.8rem;"></i>
                                </div>
                                <h6 class="fw-bold m-0" style="color: #1E293B; font-size: 0.88rem;">
                                    Asignaturas del Plan de Origen que aportan
                                </h6>
                            </div>
                            <p class="text-muted mb-3" id="ayudaOrigenesCrear" style="font-size: 11px;">
                                Seleccione la materia de origen que se homologará directamente a la materia destino.
                            </p>

                            {{-- Contenedor vertical d-flex flex-column gap-2 --}}
                            <div class="d-flex flex-column gap-2">
                                {{-- Origen 1 --}}
                                <div class="row g-2 align-items-center fila-origen m-0" id="filaOrigen1Crear">
                                    <div class="col-auto ps-0">
                                        <span class="badge" style="background-color: #F1F5F9; color: #1E293B; border: 1px solid #E2E8F0; font-size: 11px; padding: 2px 8px; border-radius: 50px; font-weight: 700;">#1</span>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="floating-group mb-0">
                                            <label for="origen_0_grado">Grado Origen</label>
                                            <select name="origenes[0][grado_origen_id]" id="origen_0_grado" class="form-select form-select-sm" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                                <option value="">Grado origen...</option>
                                                @foreach($grados as $g)
                                                    <option value="{{ $g->id }}" {{ old('origenes.0.grado_origen_id') == $g->id ? 'selected' : '' }}>
                                                        {{ $g->nombre_grado }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col pe-0">
                                        <div class="floating-group mb-0">
                                            <label for="origen_0_area">Materia de Origen</label>
                                            <select name="origenes[0][area_origen_id]" id="origen_0_area" class="form-select form-select-sm" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                                <option value="">Seleccione materia origen...</option>
                                                @foreach($areas as $a)
                                                    <option value="{{ $a->id }}" {{ old('origenes.0.area_origen_id') == $a->id ? 'selected' : '' }}>
                                                        [{{ $a->siglas }}] {{ $a->nombre_area_formacion }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                {{-- Origen 2 (Para regla Promedio) --}}
                                <div class="row g-2 align-items-center fila-origen m-0" id="filaOrigen2Crear" style="display: none;">
                                    <div class="col-auto ps-0">
                                        <span class="badge" style="background-color: #F1F5F9; color: #1E293B; border: 1px solid #E2E8F0; font-size: 11px; padding: 2px 8px; border-radius: 50px; font-weight: 700;">#2</span>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="floating-group mb-0">
                                            <label for="origen_1_grado">Grado Origen</label>
                                            <select name="origenes[1][grado_origen_id]" id="origen_1_grado" class="form-select form-select-sm" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                                <option value="">Grado origen...</option>
                                                @foreach($grados as $g)
                                                    <option value="{{ $g->id }}" {{ old('origenes.1.grado_origen_id') == $g->id ? 'selected' : '' }}>
                                                        {{ $g->nombre_grado }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col pe-0">
                                        <div class="floating-group mb-0">
                                            <label for="origen_1_area">Segunda Materia (Promedio)</label>
                                            <select name="origenes[1][area_origen_id]" id="origen_1_area" class="form-select form-select-sm" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                                <option value="">Segunda materia para promediar...</option>
                                                @foreach($areas as $a)
                                                    <option value="{{ $a->id }}" {{ old('origenes.1.area_origen_id') == $a->id ? 'selected' : '' }}>
                                                        [{{ $a->siglas }}] {{ $a->nombre_area_formacion }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @error('origenes')
                                <div class="text-danger small mt-2" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- SECCIÓN 3: Base Legal (Fondo Gris Muy Claro) -->
                    <div style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; padding: 16px; margin-bottom: 10px;">
                        <h6 class="d-flex align-items-center mb-3" style="font-size: 14px; font-weight: 600; text-transform: uppercase; color: #475569; letter-spacing: 0.3px;">
                            <i class="fas fa-file-contract me-2" style="color: #64748B; font-size: 1rem;"></i>
                            <span>Base Legal</span>
                        </h6>

                        <!-- Textarea Base Legal -->
                        <div class="floating-group mb-3">
                            <label for="observacion">Base Legal / Observación en Certificación</label>
                            <textarea class="form-control @error('observacion') is-invalid @enderror"
                                      id="observacion"
                                      name="observacion"
                                      rows="2"
                                      placeholder=" "
                                      style="min-height: 80px; background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">{{ old('observacion', 'Equivalencia según Circular N° 01 del MPPE (enero 2024)') }}</textarea>
                            <small class="text-muted" style="font-size: 11px;">Si hubo conversión, las notas oficiales deben citar esta circular.</small>
                            @error('observacion')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Checkbox Regla Activa -->
                        <div class="form-check form-switch d-flex align-items-center mb-0">
                            <input class="form-check-input me-2" type="checkbox" id="status_crear" name="status" value="1" {{ old('status', '1') == '1' ? 'checked' : '' }} style="cursor: pointer;">
                            <label class="form-check-label fw-bold text-dark" for="status_crear" style="cursor: pointer; font-size: 0.88rem;">
                                Regla activa para conversiones
                            </label>
                        </div>
                    </div>

                </div>

                <!-- Footer con botones -->
                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top"
                    style="border-top-color: #F1F5F9 !important;">
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-primary-modern">
                        <i class="fas fa-save me-1"></i>
                        <span>Guardar Regla</span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
    function ajustarCamposOrigenes(tipo, prefijo) {
        const bloque = document.getElementById('bloqueOrigenes' + (prefijo === 'crear' ? 'Crear' : ''));
        const fila2 = document.getElementById('filaOrigen2' + (prefijo === 'crear' ? 'Crear' : ''));
        const ayuda = document.getElementById('ayudaOrigenes' + (prefijo === 'crear' ? 'Crear' : ''));

        if (!bloque) return;

        if (tipo === 'exonerada' || tipo === 'no_cuenta') {
            bloque.style.display = 'none';
        } else if (tipo === 'directa') {
            bloque.style.display = 'block';
            if (fila2) fila2.style.display = 'none';
            if (ayuda) ayuda.innerText = 'Seleccione la única materia de origen para homologación directa 1 a 1.';
        } else if (tipo === 'promedio') {
            bloque.style.display = 'block';
            if (fila2) fila2.style.display = 'flex';
            if (ayuda) ayuda.innerText = 'Seleccione las dos o más materias de origen que se promediarán para calcular la nota final.';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const selectTipo = document.getElementById('tipo_regla');
        if (selectTipo) {
            ajustarCamposOrigenes(selectTipo.value, 'crear');
        }
    });
</script>
