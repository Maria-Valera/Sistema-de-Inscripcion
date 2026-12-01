<div class="modal fade" id="modalCrearMalla" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-labelledby="modalCrearMallaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" style="max-width: 840px;">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <!-- Header Limpio (Fondo Blanco con Icono Azul Pastel) -->
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 42px; height: 42px; border-radius: 12px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-layer-group" style="font-size: 1.15rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalCrearMallaLabel"
                            style="color: #1E293B; font-size: 1.1rem;">
                            Nueva Asignatura en Malla
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.82rem;">Asignar área de formación a un nivel académico y pensum oficial</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.malla-curricular.store') }}" method="POST" id="formCrearMalla" class="d-flex flex-column m-0">
                @csrf
                <div class="modal-body p-4" style="background-color: #FFFFFF;">

                    <!-- Fila 1: 3 columnas (Pensum, Nivel Académico, Área de Formación) -->
                    <div class="mb-3" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px;">
                        <div class="floating-group mb-0">
                            <label for="pensum_id">Plan de Estudio (Pensum) *</label>
                            @if(isset($lockedPensum) && $lockedPensum)
                                <input type="hidden" name="pensum_id" value="{{ $lockedPensum->id }}">
                                <input type="hidden" name="_redirect_to" value="{{ route('admin.pensums.malla', $lockedPensum) }}">
                                <input type="text" class="form-control" value="{{ $lockedPensum->codigo }} - {{ $lockedPensum->nombre }}" readonly style="background-color: #f1f5f9; cursor: not-allowed;">
                                <small class="text-muted" style="font-size: 11px;">Plan curricular fijo en esta vista.</small>
                            @else
                                <select name="pensum_id" id="pensum_id" class="form-select @error('pensum_id') is-invalid @enderror" placeholder=" " required>
                                    <option value="">Seleccione el plan...</option>
                                    @foreach($pensums ?? [] as $p)
                                        <option value="{{ $p->id }}" {{ old('pensum_id', $pensumId ?? null) == $p->id ? 'selected' : '' }}>
                                            {{ $p->codigo }} - {{ $p->nombre }} {{ $p->es_vigente ? '(Vigente)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted" style="font-size: 11px;">Plan curricular oficial.</small>
                                @error('pensum_id')
                                    <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="floating-group mb-0">
                            <label for="grado_id">Nivel Académico *</label>
                            <select name="grado_id" id="grado_id" class="form-select @error('grado_id') is-invalid @enderror" placeholder=" " required>
                                <option value="">Seleccione el nivel...</option>
                                @foreach($grados as $g)
                                    <option value="{{ $g->id }}" {{ old('grado_id', $gradoId) == $g->id ? 'selected' : '' }}>
                                        {{ $g->nombre_grado ?? ($g->numero_grado ? $g->numero_grado . '° Año' : 'Nivel ' . $g->id) }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">Año o grado correspondiente.</small>
                            @error('grado_id')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="area_formacion_id">Área de Formación *</label>
                            <select name="area_formacion_id" id="area_formacion_id" class="form-select @error('area_formacion_id') is-invalid @enderror" placeholder=" " required>
                                <option value="">Seleccione el área...</option>
                                @foreach($areas as $a)
                                    <option value="{{ $a->id }}" data-siglas="{{ $a->siglas }}" {{ old('area_formacion_id') == $a->id ? 'selected' : '' }}>
                                        [{{ $a->siglas }}] {{ $a->nombre_area_formacion }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <small class="text-muted" style="font-size: 11px;">Asignatura a impartir.</small>
                                @if(isset($lockedPensum) && $lockedPensum)
                                    <button type="button"
                                            class="btn btn-outline-success btn-sm py-0 px-2"
                                            onclick="bootstrap.Modal.getInstance(document.getElementById('modalCrearMalla')).hide(); setTimeout(function(){ new bootstrap.Modal(document.getElementById('modalCrearAreaFormacionDesdeMalla')).show(); }, 350);"
                                            style="font-size: 11px; border-radius: 6px;">
                                        <i class="fas fa-plus me-1"></i> Nueva Área
                                    </button>
                                @endif
                            </div>
                            @error('area_formacion_id')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Fila 2: 4 columnas (Horas, Escala, Nota Aprobatoria, Orden) -->
                    <div class="mb-3" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px;">
                        <div class="floating-group mb-0">
                            <label for="horas">Horas / Bloques</label>
                            <input type="number"
                                   class="form-control text-center @error('horas') is-invalid @enderror"
                                   id="horas"
                                   name="horas"
                                   min="1"
                                   max="20"
                                   value="{{ old('horas', 4) }}"
                                   placeholder=" ">
                            <small class="text-muted" style="font-size: 11px;">Horas/semana.</small>
                            @error('horas')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="escala">Escala Evaluativa *</label>
                            <select name="escala" id="escala" class="form-select @error('escala') is-invalid @enderror" placeholder=" " required>
                                <option value="numerica" {{ old('escala', 'numerica') == 'numerica' ? 'selected' : '' }}>Numérica (1-20)</option>
                                <option value="literal" {{ old('escala') == 'literal' ? 'selected' : '' }}>Literal (A-E)</option>
                            </select>
                            <small class="text-muted" style="font-size: 11px;">Tipo nota.</small>
                            @error('escala')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="nota_aprobatoria">Nota Aprobatoria *</label>
                            <input type="number"
                                   step="0.01"
                                   class="form-control text-center @error('nota_aprobatoria') is-invalid @enderror"
                                   id="nota_aprobatoria"
                                   name="nota_aprobatoria"
                                   min="1"
                                   max="20"
                                   value="{{ old('nota_aprobatoria', '10.00') }}"
                                   placeholder=" "
                                   required>
                            <small class="text-muted" style="font-size: 11px;">Puntaje mín.</small>
                            @error('nota_aprobatoria')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="orden">Orden en Boletín *</label>
                            <input type="number"
                                   class="form-control text-center @error('orden') is-invalid @enderror"
                                   id="orden"
                                   name="orden"
                                   min="1"
                                   max="99"
                                   value="{{ old('orden', 1) }}"
                                   placeholder=" "
                                   required>
                            <small class="text-muted" style="font-size: 11px;">Posición lista.</small>
                            @error('orden')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Fila 3: 1 columna (Componente Curricular a ancho completo) -->
                    <div class="mb-3" style="display: grid; grid-template-columns: 1fr; gap: 16px;">
                        <div class="floating-group mb-0">
                            <label for="componente">Componente Curricular</label>
                            <input type="text"
                                   class="form-control @error('componente') is-invalid @enderror"
                                   id="componente"
                                   name="componente"
                                   value="{{ old('componente', 'Formación General') }}"
                                   placeholder=" ">
                            <small class="text-muted" style="font-size: 11px;">Clasificación pedagógica (ej. Formación General, Ciencia y Tecnología).</small>
                            @error('componente')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Checkbox de "Asignatura activa" en una sola línea -->
                    <div class="pt-2">
                        <div class="form-check form-switch d-inline-flex align-items-center gap-2 m-0">
                            <input class="form-check-input" type="checkbox" id="status" name="status" value="1"
                                {{ old('status', '1') == '1' ? 'checked' : '' }} style="cursor: pointer; width: 2.2rem; height: 1.2rem;">
                            <label class="form-check-label fw-bold text-dark mb-0" for="status" style="cursor: pointer; font-size: 0.88rem;">
                                Asignatura activa en la malla
                            </label>
                        </div>
                    </div>

                </div>

                <!-- Footer Alineado a la Derecha con Estilo Moderno -->
                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top"
                    style="border-top-color: #F1F5F9 !important;">
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-primary-modern">
                        <i class="fas fa-save me-1"></i>
                        <span>Asignar a Malla</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
