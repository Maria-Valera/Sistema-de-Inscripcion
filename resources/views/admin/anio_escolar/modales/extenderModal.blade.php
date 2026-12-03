<div class="modal fade" id="viewModalExtender{{ $datos->id }}" tabindex="-1"
    aria-labelledby="viewModalExtenderLabel{{ $datos->id }}" aria-hidden="true" data-cierre-actual="{{ $datos->cierre_anio_escolar }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0 !important; border-radius: 14px !important; overflow: hidden !important;">
            <div class="modal-header d-flex align-items-center justify-content-between p-3 px-4 border-bottom" style="background-color: #FFFFFF !important; border-bottom: 1px solid #E2E8F0 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center" style="width: 42px; height: 42px; min-width: 42px; border-radius: 10px; background-color: #EFF6FF !important; color: #4A6FC1 !important; font-size: 1.15rem; flex-shrink: 0;">
                        <i class="fas fa-calendar-plus" style="color: #4A6FC1 !important;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="viewModalExtenderLabel{{ $datos->id }}" style="color: #1E293B !important; font-size: 1.15rem;">
                            Extender Calendario Escolar
                        </h5>
                        <p class="m-0 text-muted" style="font-size: 0.82rem;">Ampliar la fecha de cierre del período lectivo</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.85rem; box-shadow: none;"></button>
            </div>

            <div class="modal-body p-4" style="background: #ffffff;">
                <form action="{{ route('admin.anio_escolar.modales.extender', $datos->id) }}" method="POST" id="formExtender{{ $datos->id }}">
                    @csrf
                    <input type="hidden" name="id" value="{{ $datos->id }}">

                    <div class="alert alert-warning d-flex align-items-center mb-3" style="font-size: 0.85rem; padding: 0.75rem;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <span>Solo puede extender hasta <strong>1 mes</strong> después de la fecha de cierre actual.</span>
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Inicio del Calendario Escolar
                        </label>
                        <input type="date" 
                            class="form-control-modern" 
                            value="{{ \Carbon\Carbon::parse($datos->inicio_anio_escolar)->format('Y-m-d') }}" 
                            readonly 
                            style="background-color: #f8f9fa; cursor: not-allowed;">
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern">
                            <i class="fas fa-clock me-2"></i>
                            Fecha de Cierre Actual
                        </label>
                        <input type="date" 
                            class="form-control-modern" 
                            value="{{ \Carbon\Carbon::parse($datos->cierre_anio_escolar)->format('Y-m-d') }}"
                            readonly
                            style="background-color: #f8f9fa; cursor: not-allowed;">
                    </div>

                    <div class="form-group-modern">
                        <label class="form-label-modern text-primary">
                            <i class="fas fa-calendar-plus me-2"></i>
                            Nueva Fecha de Cierre <span class="text-danger">*</span>
                        </label>
                        <input type="date" 
                            class="form-control-modern" 
                            id="extenderHasta{{ $datos->id }}" 
                            name="cierre_anio_escolar"
                            min="{{ $datos->cierre_anio_escolar }}"
                            max="{{ \Carbon\Carbon::parse($datos->cierre_anio_escolar)->addMonth()->format('Y-m-d') }}"
                            required>
                        
                        <div id="extender_error_{{ $datos->id }}" class="error-message d-none mt-2">
                            <i class="fas fa-exclamation-circle me-1"></i>
                            <span id="texto_error_{{ $datos->id }}"></span>
                        </div>

                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle me-1"></i>
                            Fecha máxima permitida: <strong>{{ \Carbon\Carbon::parse($datos->cierre_anio_escolar)->addMonth()->format('d/m/Y') }}</strong>
                        </small>
                    </div>

                    @if($datos->extencion_anio_escolar)
                    <div class="alert alert-info d-flex align-items-center" style="font-size: 0.85rem; padding: 0.75rem;">
                        <i class="fas fa-info-circle me-2"></i>
                        <span>Este Calendario Escolar ya fue extendido anteriormente hasta el <strong>{{ \Carbon\Carbon::parse($datos->extencion_anio_escolar)->format('d/m/Y') }}</strong></span>
                    </div>
                    @endif

                    <div class="modal-footer d-flex justify-content-end gap-2 p-3 px-4 border-top mt-3" style="background-color: #FFFFFF !important; border-top: 1px solid #E2E8F0 !important; margin: 1rem -1.5rem -1.5rem -1.5rem;">
                        <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn-primary-modern" id="btnGuardarExtension{{ $datos->id }}">
                            <i class="fas fa-save me-1"></i> Guardar Extensión
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalId = 'viewModalExtender{{ $datos->id }}';
    const modal = document.getElementById(modalId);
    const inputNuevoCierre = document.getElementById('extenderHasta{{ $datos->id }}');
    const errorDiv = document.getElementById('extender_error_{{ $datos->id }}');
    const textoError = document.getElementById('texto_error_{{ $datos->id }}');
    const btnGuardar = document.getElementById('btnGuardarExtension{{ $datos->id }}');

    const cierreActual = new Date('{{ $datos->cierre_anio_escolar }}');
    const limiteExtension = new Date(cierreActual);
    limiteExtension.setMonth(limiteExtension.getMonth() + 1);

    inputNuevoCierre.addEventListener('change', function() {
        const nuevoCierre = new Date(this.value);
        
        errorDiv.classList.add('d-none');
        inputNuevoCierre.classList.remove('is-invalid');
        btnGuardar.disabled = false;

        if (!this.value) {
            return;
        }

        if (nuevoCierre < cierreActual) {
            mostrarError('La nueva fecha no puede ser anterior a la fecha de cierre actual.');
            inputNuevoCierre.classList.add('is-invalid');
            btnGuardar.disabled = true;
            return;
        }

        if (nuevoCierre > limiteExtension) {
            mostrarError('No puede extender más de 1 mes desde la fecha de cierre actual.');
            inputNuevoCierre.classList.add('is-invalid');
            btnGuardar.disabled = true;
            return;
        }
    });

    function mostrarError(mensaje) {
        textoError.textContent = mensaje;
        errorDiv.classList.remove('d-none');
    }

    modal.addEventListener('hidden.bs.modal', function() {
        inputNuevoCierre.value = '';
        errorDiv.classList.add('d-none');
        inputNuevoCierre.classList.remove('is-invalid');
        btnGuardar.disabled = false;
    });
});
</script>