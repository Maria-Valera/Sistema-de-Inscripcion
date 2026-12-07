{{-- Modal para confirmar la eliminación de un calendario y todos sus eventos --}}
<div class="modal fade" id="eliminarCalendario{{ $calendario->id }}" tabindex="-1"
    aria-labelledby="eliminarCalendarioLabel{{ $calendario->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            {{-- Header Limpio (Fondo Blanco) --}}
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 40px; height: 40px; border-radius: 50%; background-color: #FEE2E2; color: #991B1B;">
                        <i class="fas fa-trash-alt" style="font-size: 1rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="eliminarCalendarioLabel{{ $calendario->id }}"
                            style="color: #1E293B; font-size: 1.05rem;">
                            Confirmar Eliminación
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.8rem;">Esta acción no se puede deshacer</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4" style="background-color: #FFFFFF;">
                <p class="mb-2" style="color: #1E293B; font-size: 0.95rem;">
                    ¿Estás seguro de que deseas eliminar el calendario
                    <strong>{{ $calendario->anioEscolar->inicio_anio_escolar->format('Y') }} - {{ $calendario->anioEscolar->cierre_anio_escolar->format('Y') }}</strong>?
                </p>
                @if ($calendario->dias_count > 0)
                    <div class="p-3 mt-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; border-radius: 10px; color: #991B1B; font-size: 0.86rem;">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        También se eliminarán sus <strong>{{ $calendario->dias_count }} eventos</strong> asociados.
                    </div>
                @endif
            </div>

            <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top"
                style="border-top-color: #F1F5F9 !important;">
                <form action="{{ route('admin.calendario_academico.destroy', $calendario) }}" method="POST" class="d-flex gap-2 m-0">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-danger-modern"
                        style="background-color: #DC2626; color: #FFFFFF; border: none; border-radius: 10px; padding: 0.55rem 1.25rem; font-weight: 600; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-trash-alt"></i>
                        <span>Eliminar</span>
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>
