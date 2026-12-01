{{-- Modal para agregar lapsos adicionales en el asistente de nuevo año --}}
<div class="modal fade" id="modalAgregarLapso" tabindex="-1" aria-labelledby="modalAgregarLapsoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            {{-- Cabecera con badge de icono, títulos alineados y botón cerrar X --}}
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom" style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 44px; height: 44px; border-radius: 12px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-layer-group" style="font-size: 1.15rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalAgregarLapsoLabel" style="color: #1E293B; font-size: 1.15rem;">
                            Agregar lapso adicional
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.82rem;">Período escolar: {{ $fecha($anio['inicio_anio_escolar']) }} al {{ $fecha($anio['cierre_anio_escolar']) }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            {{-- Cuerpo con espaciado uniforme --}}
            <div class="modal-body px-4 py-4" style="background-color: #FFFFFF;">
                <div id="modal-alert-error" class="alert alert-danger py-2 px-3 small border-0 mb-3" style="display: none; border-radius: 8px;">
                    <i class="fas fa-exclamation-circle me-1"></i> <span id="modal-error-texto"></span>
                </div>

                <div class="row g-3">
                    {{-- Nombre --}}
                    <div class="col-md-6">
                        <div class="floating-group">
                            <input type="text" class="form-control" id="modal_lapso_nombre" placeholder=" " maxlength="50">
                            <label for="modal_lapso_nombre">
                                <i class="fas fa-tag text-primary"></i> Nombre del lapso *
                            </label>
                        </div>
                    </div>

                    {{-- Fecha de Inicio --}}
                    <div class="col-md-6">
                        <div class="floating-group">
                            <input type="date" class="form-control" id="modal_lapso_fecha_inicio">
                            <label for="modal_lapso_fecha_inicio">
                                <i class="fas fa-calendar-alt text-primary"></i> Desde *
                            </label>
                        </div>
                    </div>

                    {{-- Fecha de Fin --}}
                    <div class="col-md-6">
                        <div class="floating-group">
                            <input type="date" class="form-control" id="modal_lapso_fecha_fin">
                            <label for="modal_lapso_fecha_fin">
                                <i class="fas fa-calendar-check text-primary"></i> Hasta *
                            </label>
                        </div>
                    </div>

                    {{-- Fecha Límite de Carga --}}
                    <div class="col-md-6">
                        <div class="floating-group">
                            <input type="date" class="form-control" id="modal_lapso_fecha_limite_carga">
                            <label for="modal_lapso_fecha_limite_carga">
                                <i class="fas fa-clock text-primary"></i> Límite de carga *
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pie con botones alineados al diseño general --}}
            <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top" style="border-top-color: #F1F5F9 !important;">
                <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Cancelar
                </button>
                <button type="button" class="btn-primary-modern" id="btn-guardar-modal-lapso">
                    <i class="fas fa-plus me-1"></i> <span>Agregar a la lista</span>
                </button>
            </div>
        </div>
    </div>
</div>
