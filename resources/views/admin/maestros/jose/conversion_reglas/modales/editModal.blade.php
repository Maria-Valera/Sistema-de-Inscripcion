<div class="modal fade" id="modalEditarRegla{{ $regla->id }}" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-labelledby="modalEditarReglaLabel{{ $regla->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" style="max-width: 860px;">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <!-- Header Limpio (Fondo Blanco con Icono Ámbar Pastel) -->
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 42px; height: 42px; border-radius: 12px; background-color: #FFFBEB; color: #D97706;">
                        <i class="fas fa-edit" style="font-size: 1.15rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalEditarReglaLabel{{ $regla->id }}"
                            style="color: #1E293B; font-size: 1.1rem;">
                            Editar Regla de Conversión
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.82rem;">
                            Destino: {{ $regla->areaDestino->nombre_area_formacion ?? 'Sin área destino' }} ({{ $regla->gradoDestino ? ($regla->gradoDestino->nombre_grado ?? ($regla->gradoDestino->numero_grado . '° Año')) : '' }})
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.conversion-reglas.update', $regla) }}" method="POST" id="formEditarRegla{{ $regla->id }}" class="d-flex flex-column m-0">
                @csrf
                @method('PUT')
                {{-- Permite que el servidor sepa qué modal reabrir si hay errores de validación --}}
                <input type="hidden" name="_modal" value="modalEditarRegla{{ $regla->id }}">

                <div class="modal-body p-4" style="background-color: #FFFFFF;">

                    <!-- Fila 1: 3 columnas (Plan Origen, Plan Destino, Grado Destino) -->
                    <div class="mb-3" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px;">
                        <div class="floating-group mb-0">
                            <label for="pensum_origen_id_{{ $regla->id }}">Plan Origen *</label>
                            <select name="pensum_origen_id" id="pensum_origen_id_{{ $regla->id }}" class="form-select @error('pensum_origen_id') is-invalid @enderror" placeholder=" " required style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                <option value="">Seleccione plan origen...</option>
                                @foreach($pensums as $p)
                                    <option value="{{ $p->id }}" {{ old('pensum_origen_id', $regla->pensum_origen_id) == $p->id ? 'selected' : '' }}>
                                        {{ $p->codigo }} - {{ $p->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">Plan desde donde provienen las notas.</small>
                            @error('pensum_origen_id')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="pensum_destino_id_{{ $regla->id }}">Plan Destino *</label>
                            <select name="pensum_destino_id" id="pensum_destino_id_{{ $regla->id }}" class="form-select @error('pensum_destino_id') is-invalid @enderror" placeholder=" " required style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                <option value="">Seleccione plan destino...</option>
                                @foreach($pensums as $p)
                                    <option value="{{ $p->id }}" {{ old('pensum_destino_id', $regla->pensum_destino_id) == $p->id ? 'selected' : '' }}>
                                        {{ $p->codigo }} - {{ $p->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">Plan oficial al que se transfiere.</small>
                            @error('pensum_destino_id')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="grado_destino_id_{{ $regla->id }}">Grado Destino *</label>
                            <select name="grado_destino_id" id="grado_destino_id_{{ $regla->id }}" class="form-select @error('grado_destino_id') is-invalid @enderror" placeholder=" " required style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                <option value="">Seleccione grado...</option>
                                @foreach($grados as $g)
                                    <option value="{{ $g->id }}" {{ old('grado_destino_id', $regla->grado_destino_id) == $g->id ? 'selected' : '' }}>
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

                    <!-- Fila 2: 2 columnas (Asignatura Resultante, Tipo de Regla) -->
                    <div class="mb-3" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
                        <div class="floating-group mb-0">
                            <label for="area_destino_id_{{ $regla->id }}">Asignatura Resultante (Destino) *</label>
                            <select name="area_destino_id" id="area_destino_id_{{ $regla->id }}" class="form-select @error('area_destino_id') is-invalid @enderror" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                <option value="">(Sin asignatura destino - No cuenta)</option>
                                @foreach($areas as $a)
                                    <option value="{{ $a->id }}" {{ old('area_destino_id', $regla->area_destino_id) == $a->id ? 'selected' : '' }}>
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
                            <label for="tipo_regla_{{ $regla->id }}">Tipo de Regla (Circular 01 MPPE) *</label>
                            <select name="tipo_regla" id="tipo_regla_{{ $regla->id }}" class="form-select @error('tipo_regla') is-invalid @enderror" placeholder=" " required onchange="ajustarCamposOrigenesEditar(this.value, '{{ $regla->id }}')" style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                <option value="directa" {{ old('tipo_regla', $regla->tipo_regla) == 'directa' ? 'selected' : '' }}>
                                    Homologación Directa (Pasa nota idéntica de 1 materia)
                                </option>
                                <option value="promedio" {{ old('tipo_regla', $regla->tipo_regla) == 'promedio' ? 'selected' : '' }}>
                                    Promedio (Promedia notas de 2 o más materias)
                                </option>
                                <option value="exonerada" {{ old('tipo_regla', $regla->tipo_regla) == 'exonerada' ? 'selected' : '' }}>
                                    Exonerada (Se imprime «EX», no lleva materias de origen)
                                </option>
                                <option value="no_cuenta" {{ old('tipo_regla', $regla->tipo_regla) == 'no_cuenta' ? 'selected' : '' }}>
                                    No se toma en cuenta (PGCRP u otras sin equivalencia)
                                </option>
                            </select>
                            <small class="text-muted" style="font-size: 11px;">• Directa: 1 origen | • Promedio: 2 o más | • Exonerada: 0</small>
                            @error('tipo_regla')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Fila 3: Bloque de Asignaturas de Origen (Sin línea morada, fondo blanco limpio) -->
                    @php
                        $orig1 = $regla->origenes->first();
                        $orig2 = $regla->origenes->skip(1)->first();
                    @endphp
                    <div class="mb-3" id="bloqueOrigenesEditar{{ $regla->id }}" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: 14px;">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <div class="d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px; border-radius: 6px; background-color: #EFF6FF; color: #4A6FC1;">
                                <i class="fas fa-link" style="font-size: 0.8rem;"></i>
                            </div>
                            <h6 class="fw-bold m-0" style="color: #1E293B; font-size: 0.88rem;">
                                Asignaturas del Plan de Origen que aportan
                            </h6>
                        </div>
                        <p class="text-muted mb-3" id="ayudaOrigenesEditar{{ $regla->id }}" style="font-size: 11px;">
                            Seleccione la materia de origen que se homologará a la materia destino.
                        </p>

                        {{-- Contenedor vertical d-flex flex-column gap-2 --}}
                        <div class="d-flex flex-column gap-2">
                            {{-- Origen 1 --}}
                            <div class="row g-2 align-items-center fila-origen m-0" id="filaOrigen1Editar{{ $regla->id }}">
                                <div class="col-auto ps-0">
                                    <span class="badge" style="background-color: #F1F5F9; color: #1E293B; border: 1px solid #E2E8F0; font-size: 11px; padding: 2px 8px; border-radius: 50px; font-weight: 700;">#1</span>
                                </div>
                                <div class="col-md-4">
                                    <div class="floating-group mb-0">
                                        <label for="origen_0_grado_{{ $regla->id }}">Grado Origen</label>
                                        <select name="origenes[0][grado_origen_id]" id="origen_0_grado_{{ $regla->id }}" class="form-select form-select-sm" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                            <option value="">Grado origen...</option>
                                            @foreach($grados as $g)
                                                <option value="{{ $g->id }}" {{ old('origenes.0.grado_origen_id', $orig1?->grado_origen_id) == $g->id ? 'selected' : '' }}>
                                                    {{ $g->nombre_grado }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col pe-0">
                                    <div class="floating-group mb-0">
                                        <label for="origen_0_area_{{ $regla->id }}">Materia de Origen</label>
                                        <select name="origenes[0][area_origen_id]" id="origen_0_area_{{ $regla->id }}" class="form-select form-select-sm" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                            <option value="">Seleccione materia origen...</option>
                                            @foreach($areas as $a)
                                                <option value="{{ $a->id }}" {{ old('origenes.0.area_origen_id', $orig1?->area_origen_id) == $a->id ? 'selected' : '' }}>
                                                    [{{ $a->siglas }}] {{ $a->nombre_area_formacion }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            {{-- Origen 2 (Para regla Promedio) --}}
                            <div class="row g-2 align-items-center fila-origen m-0" id="filaOrigen2Editar{{ $regla->id }}" style="{{ old('tipo_regla', $regla->tipo_regla) === 'promedio' ? '' : 'display: none;' }}">
                                <div class="col-auto ps-0">
                                    <span class="badge" style="background-color: #F1F5F9; color: #1E293B; border: 1px solid #E2E8F0; font-size: 11px; padding: 2px 8px; border-radius: 50px; font-weight: 700;">#2</span>
                                </div>
                                <div class="col-md-4">
                                    <div class="floating-group mb-0">
                                        <label for="origen_1_grado_{{ $regla->id }}">Grado Origen</label>
                                        <select name="origenes[1][grado_origen_id]" id="origen_1_grado_{{ $regla->id }}" class="form-select form-select-sm" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                            <option value="">Grado origen (si aplica)...</option>
                                            @foreach($grados as $g)
                                                <option value="{{ $g->id }}" {{ old('origenes.1.grado_origen_id', $orig2?->grado_origen_id) == $g->id ? 'selected' : '' }}>
                                                    {{ $g->nombre_grado }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col pe-0">
                                    <div class="floating-group mb-0">
                                        <label for="origen_1_area_{{ $regla->id }}">Segunda Materia (Promedio)</label>
                                        <select name="origenes[1][area_origen_id]" id="origen_1_area_{{ $regla->id }}" class="form-select form-select-sm" placeholder=" " style="background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">
                                            <option value="">Segunda materia para promediar...</option>
                                            @foreach($areas as $a)
                                                <option value="{{ $a->id }}" {{ old('origenes.1.area_origen_id', $orig2?->area_origen_id) == $a->id ? 'selected' : '' }}>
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

                    <!-- Fila 4: Base Legal (Textarea Floating Label) -->
                    <div class="mb-3">
                        <div class="floating-group mb-0">
                            <label for="observacion_{{ $regla->id }}">Base Legal / Observación en Certificación</label>
                            <textarea class="form-control @error('observacion') is-invalid @enderror"
                                      id="observacion_{{ $regla->id }}"
                                      name="observacion"
                                      rows="2"
                                      placeholder=" "
                                      style="min-height: 80px; background-color: #FFFFFF !important; border: 1px solid #E2E8F0 !important;">{{ old('observacion', $regla->observacion) }}</textarea>
                            <small class="text-muted" style="font-size: 11px;">Si hubo conversión, las notas oficiales deben citar esta circular.</small>
                            @error('observacion')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Checkbox Regla Activa -->
                    <div class="form-check form-switch d-flex align-items-center mt-2 mb-0">
                        <input class="form-check-input me-2" type="checkbox" id="status_{{ $regla->id }}" name="status" value="1" {{ old('status', $regla->status) ? 'checked' : '' }} style="cursor: pointer;">
                        <label class="form-check-label fw-bold text-dark" for="status_{{ $regla->id }}" style="cursor: pointer; font-size: 0.88rem;">
                            Regla activa para conversiones
                        </label>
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
                        <span>Actualizar Regla</span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
    function ajustarCamposOrigenesEditar(tipo, id) {
        const bloque = document.getElementById('bloqueOrigenesEditar' + id);
        const fila2 = document.getElementById('filaOrigen2Editar' + id);
        const ayuda = document.getElementById('ayudaOrigenesEditar' + id);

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
        const selectTipo = document.getElementById('tipo_regla_{{ $regla->id }}');
        if (selectTipo) {
            ajustarCamposOrigenesEditar(selectTipo.value, '{{ $regla->id }}');
        }
    });
</script>
