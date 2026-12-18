<div class="modal fade" id="modalCrearAreaFormacionDesdeMalla" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern shadow-lg border-0" style="border-radius: 16px; overflow: hidden; max-height: 90vh;">

            <div class="modal-header-create py-3 px-4 d-flex align-items-center" style="background: linear-gradient(135deg, #10b981, #059669); border-bottom: none; flex-shrink: 0;">
                <div style="width: 40px; height: 40px; min-width: 40px; border-radius: 10px; background: rgba(255,255,255,0.2); color: #fff; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; margin: 0;">
                    <i class="fas fa-book"></i>
                </div>
                <div class="ml-3 me-auto">
                    <h5 class="mb-0" style="font-size: 1.15rem; font-weight: 700; color: #fff;">Nueva Área de Formación</h5>
                    <small class="text-white-50" style="font-size: 0.8rem;">Se creará para usar en el plan {{ $pensum->codigo }} — {{ $pensum->nombre }}</small>
                </div>
                <button type="button" class="text-white ml-auto" data-bs-dismiss="modal" aria-label="Cerrar" style="background: transparent; border: none; font-size: 1.1rem; opacity: 0.8;">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form action="{{ route('admin.pensums.malla.storeArea', $pensum) }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden;">
                @csrf
                @if(!empty($redirectTo))
                    <input type="hidden" name="_redirect_to" value="{{ $redirectTo }}">
                @endif
                <div class="modal-body-create p-4" style="max-height: calc(85vh - 140px); overflow-y: auto;">
                    <div class="row g-3">
                        <div class="col-md-12 form-group-modern mb-3">
                            <label class="form-label-modern d-flex align-items-center mb-1">
                                <i class="fas fa-book text-success mr-2 me-2"></i>
                                <span class="fw-bold font-weight-bold">Nombre del Área de Formación</span>
                                <span class="text-danger ml-1 ms-1">*</span>
                            </label>
                            <input type="text" name="nombre_area_formacion" class="form-control" style="height: 46px; border-radius: 10px;" placeholder="Ej: Matemática, Castellano, Biología..." required>
                        </div>
                        <div class="col-md-4 form-group-modern mb-3">
                            <label class="form-label-modern d-flex align-items-center mb-1">
                                <i class="fas fa-hashtag text-success mr-2 me-2"></i>
                                <span class="fw-bold font-weight-bold">Código</span>
                                <span class="text-danger ml-1 ms-1">*</span>
                            </label>
                            <input type="text" name="codigo_area" class="form-control text-center" style="height: 46px; border-radius: 10px;" placeholder="Ej: 101" required inputmode="numeric" pattern="[0-9]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                        </div>
                        <div class="col-md-4 form-group-modern mb-3">
                            <label class="form-label-modern d-flex align-items-center mb-1">
                                <i class="fas fa-tag text-success mr-2 me-2"></i>
                                <span class="fw-bold font-weight-bold">Siglas</span>
                                <span class="text-danger ml-1 ms-1">*</span>
                            </label>
                            <input type="text" name="siglas" class="form-control text-center" style="height: 46px; border-radius: 10px;" placeholder="Ej: MAT, CS, BIO" required>
                        </div>
                        <div class="col-md-4 form-group-modern mb-3">
                            <label class="form-label-modern d-flex align-items-center mb-1">
                                <i class="fas fa-clock text-success mr-2 me-2"></i>
                                <span class="fw-bold font-weight-bold">Bloques Semanales</span>
                                <span class="text-danger ml-1 ms-1">*</span>
                            </label>
                            <input type="number" name="bloques_semanales" class="form-control text-center" style="height: 46px; border-radius: 10px;" placeholder="Ej: 4" min="1" max="40" required>
                        </div>
                        <div class="col-md-12 form-group-modern mb-3">
                            <label class="form-label-modern d-flex align-items-center mb-1">
                                <i class="fas fa-door-open text-success mr-2 me-2"></i>
                                <span class="fw-bold font-weight-bold">Aula Asignada</span>
                                <span class="text-muted ml-1 ms-1 font-weight-normal">(Opcional)</span>
                            </label>
                            <select name="aula_id" class="form-select" style="height: 46px; border-radius: 10px;">
                                <option value="">Sin aula específica</option>
                                @foreach($aulas ?? [] as $aula)
                                    <option value="{{ $aula->id_aula }}">{{ $aula->nombre_aula }} — {{ $aula->tipo_aula }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="py-3 px-4 d-flex justify-content-end align-items-center border-top" style="background: #f8fafc; gap: 0.75rem; flex-shrink: 0;">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 600;">
                        Cancelar
                    </button>
                    <button type="submit" class="btn px-4 shadow-sm" style="background: linear-gradient(135deg, #10b981, #059669); border: none; border-radius: 8px; font-weight: 600; color: #fff;">
                        <i class="fas fa-save mr-2 me-2"></i> Crear Área de Formación
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
