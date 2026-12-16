<div class="modal fade" id="eliminarCorte{{ $corte->id }}" tabindex="-1"
    aria-labelledby="eliminarCorteLabel{{ $corte->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content modal-modern" style="border-radius: 16px; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden;">
            <div class="modal-header" style="background: #ffffff; border-bottom: 1px solid #f1f5f9; padding: 1.15rem 1.35rem; display: flex; align-items: center; justify-content: space-between;">
                <div class="d-flex align-items-center gap-3">
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                    <h5 class="modal-title mb-0" id="eliminarCorteLabel{{ $corte->id }}" style="font-weight: 700; font-size: 1.05rem; color: #1e293b;">
                        Confirmar eliminación
                    </h5>
                </div>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar" style="background: transparent; border: none; color: #64748b; font-size: 1.1rem; padding: 0.25rem 0.5rem;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body text-center" style="padding: 1.35rem 1.5rem; color: #334155;">
                <p class="mb-0" style="font-size: 0.95rem;">
                    ¿Eliminar <strong>{{ $corte->nombre }}</strong> de {{ $lapso->nombre }}?
                </p>
            </div>
            <div class="modal-footer" style="border-top: 1px solid #f1f5f9; padding: 0.9rem 1.35rem; background: #f8fafc; justify-content: flex-end; gap: 0.65rem;">
                <form action="{{ route('admin.cortes.destroy', [$lapso, $corte]) }}" method="POST" class="d-flex gap-2 m-0">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" style="border-radius: 10px; padding: 0.5rem 1.15rem; font-weight: 600; font-size: 0.88rem; background-color: #DC2626; border-color: #DC2626;">Eliminar</button>
                </form>
            </div>
        </div>
    </div>
</div>
