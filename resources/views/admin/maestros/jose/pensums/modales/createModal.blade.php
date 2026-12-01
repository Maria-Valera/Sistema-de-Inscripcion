<div class="modal fade" id="modalCrearPensum" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-labelledby="modalCrearPensumLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 680px;">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <!-- Header Limpio (Fondo Blanco) -->
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 42px; height: 42px; border-radius: 12px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-graduation-cap" style="font-size: 1.15rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalCrearPensumLabel"
                            style="color: #1E293B; font-size: 1.1rem;">
                            Nuevo Plan de Estudio (Pensum)
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.82rem;">Registro oficial de plan curricular (Circular 01 MPPE)</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.pensums.store') }}" method="POST" id="formCrearPensum" class="d-flex flex-column m-0">
                @csrf
                <div class="modal-body p-4" style="background-color: #FFFFFF;">
                    <div id="contenedorAlertaCrear"></div>

                    <!-- Fila 1: Código y Nombre -->
                    <div class="mb-3" style="display: grid; grid-template-columns: 1fr 3fr; gap: 16px;">
                        <div class="floating-group mb-0">
                            <label for="codigo">Código MPPE *</label>
                            <input type="text"
                                class="form-control @error('codigo') is-invalid @enderror"
                                id="codigo"
                                name="codigo"
                                maxlength="5"
                                pattern="[0-9]{5}"
                                value="{{ old('codigo') }}"
                                placeholder=" "
                                required>
                            <small class="text-muted" style="font-size: 11px;">Exactamente 5 dígitos oficiales (ej. 31059, 31060).</small>
                            @error('codigo')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="floating-group mb-0">
                            <label for="nombre">Nombre del Plan *</label>
                            <input type="text"
                                class="form-control @error('nombre') is-invalid @enderror"
                                id="nombre"
                                name="nombre"
                                value="{{ old('nombre') }}"
                                placeholder=" "
                                required>
                            <!-- El texto de ayuda debe ser invisible o estar vacío para mantener la alineación -->
                            <small class="text-muted" style="font-size: 11px;">&nbsp;</small>
                            @error('nombre')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Fila 2: Año Inicio y Fin -->
                    <div class="mb-3" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="floating-group mb-0">
                            <label for="anio_inicio">Año de Inicio *</label>
                            <input type="number"
                                class="form-control @error('anio_inicio') is-invalid @enderror"
                                id="anio_inicio"
                                name="anio_inicio"
                                min="1970"
                                max="2100"
                                value="{{ old('anio_inicio', date('Y')) }}"
                                placeholder=" "
                                required>
                            <small class="text-muted" style="font-size: 11px;">Año en que entró en vigencia.</small>
                            @error('anio_inicio')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="floating-group mb-0">
                            <label for="anio_fin">Año de Fin (Opcional)</label>
                            <input type="number"
                                class="form-control @error('anio_fin') is-invalid @enderror"
                                id="anio_fin"
                                name="anio_fin"
                                min="1970"
                                max="2100"
                                value="{{ old('anio_fin') }}"
                                placeholder=" ">
                            <small class="text-muted" style="font-size: 11px;">Dejar vacío si está vigente.</small>
                            @error('anio_fin')
                                <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Fila 3: Descripción -->
                    <div class="mb-3 floating-group">
                        <label for="descripcion">Descripción o Referencia Legal</label>
                        <textarea class="form-control @error('descripcion') is-invalid @enderror"
                            id="descripcion"
                            name="descripcion"
                            rows="3"
                            style="resize: vertical;"
                            placeholder=" ">{{ old('descripcion') }}</textarea>
                        @error('descripcion')
                            <div class="invalid-feedback d-block" style="font-size: 11px;">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Estado Activo --}}
                    <div class="pt-1">
                        <div class="form-check form-switch d-flex align-items-center gap-2">
                            <input class="form-check-input" type="checkbox" id="status" name="status" value="1"
                                {{ old('status', '1') == '1' ? 'checked' : '' }} style="cursor: pointer; width: 2.2rem; height: 1.2rem;">
                            <label class="form-check-label fw-bold text-dark mb-0" for="status" style="cursor: pointer; font-size: 0.88rem;">
                                Plan habilitado en el sistema
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Footer Alineado a la Derecha -->
                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top"
                    style="border-top-color: #F1F5F9 !important;">
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-primary-modern">
                        <i class="fas fa-save me-1"></i>
                        <span>Guardar Plan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
