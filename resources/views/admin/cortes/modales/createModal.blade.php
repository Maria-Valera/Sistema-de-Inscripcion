<div class="modal fade" id="crearCorte" tabindex="-1" aria-labelledby="crearCorteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            {{-- Header Limpio (Fondo Blanco) --}}
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 40px; height: 40px; border-radius: 50%; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-plus" style="font-size: 1rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="crearCorteLabel"
                            style="color: #1E293B; font-size: 1.05rem;">
                            Nuevo corte
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.8rem;">Configura un nuevo corte para {{ $lapso->nombre }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.cortes.store', $lapso) }}" method="POST" class="form-corte" data-corte-id="">
                @csrf

                <div class="modal-body p-4" style="background-color: #FFFFFF; overflow-y: auto;">
                    @include('admin.cortes.modales._campos', ['corte' => null, 'idModal' => 'crearCorte', 'numeroPorDefecto' => $siguienteNumero, 'pesoPorDefecto' => $pesoSugerido])
                </div>

                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top"
                    style="border-top-color: #F1F5F9 !important;">
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-primary-modern">
                        <i class="fas fa-save me-1"></i>
                        <span>Guardar</span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
