<div class="modal fade" id="cerrarCorte{{ $corte->id }}" tabindex="-1"
    aria-labelledby="cerrarCorteLabel{{ $corte->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern">
            <div class="modal-header-delete">
                <div class="modal-icon-delete">
                    <i class="fas fa-lock"></i>
                </div>
                <h5 class="modal-title-delete" id="cerrarCorteLabel{{ $corte->id }}">Cerrar {{ $corte->nombre }}</h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-delete">
                <p class="mb-2">
                    ¿Confirmas el cierre de <strong>{{ $corte->nombre }}</strong> de <strong>{{ $lapso->nombre }}</strong>?
                </p>
                <ul class="text-muted small mb-0 ps-3">
                    <li>Se calculará y guardará la <strong>nota de corte</strong> de cada estudiante.</li>
                    <li>Las notas quedarán <strong>congeladas</strong> y el corte ya no se podrá editar.</li>
                    <li>Cualquier cambio posterior requerirá una solicitud de corrección.</li>
                </ul>
            </div>
            <div class="modal-footer-delete">
                <form action="{{ route('admin.cortes.cerrar', [$lapso, $corte]) }}" method="POST" class="w-100">
                    @csrf
                    <div class="footer-buttons">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn-modal-delete">
                            <i class="fas fa-lock me-1"></i> Cerrar y calcular notas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
