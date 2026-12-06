<div class="modal fade" id="abrirCorte{{ $corte->id }}" tabindex="-1"
    aria-labelledby="abrirCorteLabel{{ $corte->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern">
            <div class="modal-header-create">
                <div class="modal-icon-create">
                    <i class="fas fa-lock-open"></i>
                </div>
                <h5 class="modal-title-create" id="abrirCorteLabel{{ $corte->id }}">Abrir {{ $corte->nombre }}</h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-create">
                <p class="mb-2">
                    ¿Deseas abrir <strong>{{ $corte->nombre }}</strong> de <strong>{{ $lapso->nombre }}</strong>?
                </p>
                <p class="text-muted small mb-0">
                    Al abrirlo, los docentes podrán planificar evaluaciones y cargar notas de este corte hasta el
                    <strong>@fecha($corte->fecha_limite_carga)</strong>.
                </p>
            </div>
            <div class="modal-footer-create">
                <form action="{{ route('admin.cortes.abrir', [$lapso, $corte]) }}" method="POST" class="w-100">
                    @csrf
                    <div class="footer-buttons">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn-modal-create">
                            <i class="fas fa-lock-open me-1"></i> Sí, abrir corte
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
