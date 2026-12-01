<div class="modal fade" id="modalEditarMalla{{ $malla->id }}" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-labelledby="modalEditarMallaLabel{{ $malla->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" style="max-width: 840px;">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <!-- Header Limpio (Fondo Blanco) -->
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 42px; height: 42px; border-radius: 12px; background-color: #FEF3C7; color: #D97706;">
                        <i class="fas fa-edit" style="font-size: 1.15rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalEditarMallaLabel{{ $malla->id }}"
                            style="color: #1E293B; font-size: 1.1rem;">
                            Editar Asignatura en Malla
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.82rem;">{{ $malla->area_formacion->nombre_area_formacion ?? 'Asignatura' }} - {{ $malla->grado ? ($malla->grado->nombre_grado ?? ($malla->grado->numero_grado . '° Año')) : 'Grado N/A' }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.malla-curricular.update', $malla) }}" method="POST" id="formEditarMalla{{ $malla->id }}" class="d-flex flex-column m-0">
                @csrf
                @method('PUT')

                <div class="modal-body-edit p-4" style="max-height: calc(85vh - 140px); overflow-y: auto; flex: 1 1 auto;">
                    <div class="row g-3">
                        {{-- Pensum / Plan de Estudio --}}
                        <div class="col-md-6 form-group-modern mb-3">
                            <label for="pensum_id_{{ $malla->id }}" class="form-label-modern d-flex align-items-center mb-1">
                                <i class="fas fa-graduation-cap text-warning mr-2 me-2"></i>
                                <span class="fw-bold font-weight-bold">Plan de Estudio (Pensum)</span>
                                <span class="text-danger ml-1 ms-1">*</span>
                            </label>
                            @if(isset($lockedPensum) && $lockedPensum)
                                <input type="hidden" name="pensum_id" value="{{ $malla->pensum_id }}">
                                <input type="hidden" name="_redirect_to" value="{{ route('admin.pensums.malla', $lockedPensum) }}">
                                <div class="form-control" style="height: 46px; border-radius: 10px; background: #f1f5f9; display: flex; align-items: center; padding: 0 1rem; color: #64748b; cursor: not-allowed;">
                                    <i class="fas fa-lock text-muted mr-2 me-2" style="font-size: 0.8rem;"></i>
                                    {{ $malla->pensum->codigo ?? '' }} — {{ $malla->pensum->nombre ?? '' }}
                                </div>
                                <small class="text-muted">El plan de estudio está fijo en esta vista.</small>
                            @else
                                <select name="pensum_id" id="pensum_id_{{ $malla->id }}" class="form-select @error('pensum_id') is-invalid @enderror" required style="height: 46px; border-radius: 10px; color: #0f172a !important; background-color: #ffffff !important;">
                                    @foreach($pensums as $p)
                                        <option value="{{ $p->id }}" {{ old('pensum_id', $malla->pensum_id) == $p->id ? 'selected' : '' }} style="color: #0f172a !important;">
                                            {{ $p->codigo }} - {{ $p->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('pensum_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="floating-group mb-0">
                            <label for="grado_id_{{ $malla->id }}">Nivel Académico *</label>
                            <select name="grado_id" id="grado_id_{{ $malla->id }}" class="form-select @error('grado_id') is-invalid @enderror" placeholder=" " required>
                                @foreach($grados as $g)
                                    <option value="{{ $g->id }}" {{ old('grado_id', $malla->grado_id) == $g->id ? 'selected' : '' }}>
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
                            <label for="area_formacion_id_{{ $malla->id }}">Área de Formación *</label>
                            <select name="area_formacion_id" id="area_formacion_id_{{ $malla->id }}" class="form-select @error('area_formacion_id') is-invalid @enderror" placeholder=" " required>
                                @foreach($areas as $a)
                                    <option value="{{ $a->id }}" {{ old('area_formacion_id', $malla->area_formacion_id) == $a->id ? 'selected' : '' }}>
                                        [{{ $a->siglas }}] {{ $a->nombre_area_formacion }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">Asignatura a impartir.</small>
                            @error('area_formacion_id')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Fila 2: 4 columnas (Horas, Escala, Nota Aprobatoria, Orden) -->
                    <div class="mb-3" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px;">
                        <div class="floating-group mb-0">
                            <label for="horas_{{ $malla->id }}">Horas / Bloques</label>
                            <input type="number"
                                   class="form-control text-center @error('horas') is-invalid @enderror"
                                   id="horas_{{ $malla->id }}"
                                   name="horas"
                                   min="1"
                                   max="20"
                                   value="{{ old('horas', $malla->horas) }}"
                                   placeholder=" ">
                            <small class="text-muted" style="font-size: 11px;">Horas/semana.</small>
                            @error('horas')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="escala_{{ $malla->id }}">Escala Evaluativa *</label>
                            <select name="escala" id="escala_{{ $malla->id }}" class="form-select @error('escala') is-invalid @enderror" placeholder=" " required>
                                <option value="numerica" {{ old('escala', $malla->escala) == 'numerica' ? 'selected' : '' }}>Numérica (1-20)</option>
                                <option value="literal" {{ old('escala', $malla->escala) == 'literal' ? 'selected' : '' }}>Literal (A-E)</option>
                            </select>
                            <small class="text-muted" style="font-size: 11px;">Tipo nota.</small>
                            @error('escala')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="nota_aprobatoria_{{ $malla->id }}">Nota Aprobatoria *</label>
                            <input type="number"
                                   step="0.01"
                                   class="form-control text-center @error('nota_aprobatoria') is-invalid @enderror"
                                   id="nota_aprobatoria_{{ $malla->id }}"
                                   name="nota_aprobatoria"
                                   min="1"
                                   max="20"
                                   value="{{ old('nota_aprobatoria', $malla->nota_aprobatoria) }}"
                                   placeholder=" "
                                   required>
                            <small class="text-muted" style="font-size: 11px;">Puntaje mín.</small>
                            @error('nota_aprobatoria')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="floating-group mb-0">
                            <label for="orden_{{ $malla->id }}">Orden en Boletín *</label>
                            <input type="number"
                                   class="form-control text-center @error('orden') is-invalid @enderror"
                                   id="orden_{{ $malla->id }}"
                                   name="orden"
                                   min="1"
                                   max="99"
                                   value="{{ old('orden', $malla->orden) }}"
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
                            <label for="componente_{{ $malla->id }}">Componente Curricular</label>
                            <input type="text"
                                   class="form-control @error('componente') is-invalid @enderror"
                                   id="componente_{{ $malla->id }}"
                                   name="componente"
                                   value="{{ old('componente', $malla->componente) }}"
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
                            <input class="form-check-input" type="checkbox" id="status_{{ $malla->id }}" name="status" value="1"
                                {{ old('status', $malla->status) ? 'checked' : '' }} style="cursor: pointer; width: 2.2rem; height: 1.2rem;">
                            <label class="form-check-label fw-bold text-dark mb-0" for="status_{{ $malla->id }}" style="cursor: pointer; font-size: 0.88rem;">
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
                        <span>Actualizar Asignatura</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
