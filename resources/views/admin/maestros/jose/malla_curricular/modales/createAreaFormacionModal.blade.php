<div class="modal fade" id="modalCrearAreaFormacionDesdeMalla" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern shadow-lg border-0" style="border-radius: 16px; overflow: hidden; max-height: 90vh;">

            <div class="modal-header py-3 px-4 d-flex align-items-center" style="background: #ffffff; border-bottom: 1px solid #f1f5f9; flex-shrink: 0;">
                <div style="width: 40px; height: 40px; min-width: 40px; border-radius: 10px; background: #EFF6FF; color: #4A6FC1; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; margin: 0;">
                    <i class="fas fa-book"></i>
                </div>
                <div class="ml-3 me-auto">
                    <h5 class="mb-0" style="font-size: 1.15rem; font-weight: 700; color: #1e293b;">Nueva Área de Formación</h5>
                    <small style="font-size: 0.8rem; color: #64748b;">Se creará para usar en el plan {{ $pensum->codigo }} — {{ $pensum->nombre }}</small>
                </div>
                <button type="button" class="btn-close-modal ml-auto" data-bs-dismiss="modal" aria-label="Cerrar" style="background: transparent; border: none; color: #64748b; font-size: 1.1rem; padding: 0.25rem 0.5rem;">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form action="{{ route('admin.pensums.malla.storeArea', $pensum) }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden;">
                @csrf
                @if(!empty($redirectTo))
                    <input type="hidden" name="_redirect_to" value="{{ $redirectTo }}">
                @endif
                <div class="modal-body-create p-4" style="max-height: calc(85vh - 140px); overflow-y: auto;">
                    <div class="row g-3 mb-3">
                        <div class="col-md-12 form-group-modern mb-1">
                            <label class="form-label-modern d-flex align-items-center mb-1">
                                <i class="fas fa-book text-success mr-2 me-2"></i>
                                <span class="fw-bold font-weight-bold">Nombre del Área de Formación</span>
                                <span class="text-danger ml-1 ms-1">*</span>
                            </label>
                            <input type="text" name="nombre_area_formacion" class="form-control" style="height: 46px; border-radius: 10px;" placeholder="Ej: Matemática, Castellano, Biología..." required>
                        </div>
                    </div>

                    <!-- Fila 2 -->
                    <div class="mb-3" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="floating-group">
                            <input type="number" name="codigo_area" id="malla_codigo_area" class="form-control" style="height: 56px;" placeholder=" " min="1" required>
                            <label for="malla_codigo_area">Código del Área <span class="text-danger">*</span></label>
                        </div>
                        <div class="floating-group">
                            <input type="text" name="siglas" id="malla_siglas" class="form-control" style="height: 56px;" placeholder=" " required>
                            <label for="malla_siglas">Siglas <span class="text-danger">*</span></label>
                        </div>
                    </div>

                    <!-- Fila 3 -->
                    <div class="mb-0" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="floating-group">
                            <input type="number" name="bloques_semanales" id="malla_bloques_semanales" class="form-control" style="height: 56px;" placeholder=" " min="1" max="40" required>
                            <label for="malla_bloques_semanales">Bloques Semanales <span class="text-danger">*</span></label>
                        </div>
                        <div class="floating-group">
                            <select name="aula_id" id="malla_aula_id" class="form-select" style="height: 56px;">
                                <option value="">Sin aula específica</option>
                                @foreach($aulas ?? [] as $aula)
                                    <option value="{{ $aula->id_aula }}">{{ $aula->nombre_aula }} — {{ $aula->tipo_aula }}</option>
                                @endforeach
                            </select>
                            <label for="malla_aula_id">Aula Asignada (Opcional)</label>
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-3 px-4 d-flex justify-content-end align-items-center border-top" style="background: #f8fafc; gap: 0.75rem; flex-shrink: 0;">
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-primary-modern">
                        <i class="fas fa-save mr-2 me-2"></i> Crear Área de Formación
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
