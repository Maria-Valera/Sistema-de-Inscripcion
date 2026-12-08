<div class="modal fade" id="eliminarEvaluacion{{ $evaluacion->id }}" tabindex="-1"
    aria-labelledby="eliminarEvaluacionLabel{{ $evaluacion->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern">
            <div class="modal-header-delete">
                <div class="modal-icon-delete"><i class="fas fa-trash-alt"></i></div>
                <h5 class="modal-title-delete" id="eliminarEvaluacionLabel{{ $evaluacion->id }}">Eliminar evaluación</h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-delete">
                <p class="mb-0">
                    ¿Deseas eliminar la evaluación <strong>{{ $evaluacion->nombre }}</strong>
                    ({{ rtrim(rtrim(number_format((float) $evaluacion->ponderacion, 2, '.', ''), '0'), '.') }} pts)?
                </p>
            </div>
            <div class="modal-footer-delete">
                <form action="{{ route('admin.evaluaciones.destroy', $evaluacion) }}" method="POST" class="w-100">
                    @csrf
                    @method('DELETE')
                    <div class="footer-buttons">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn-modal-delete">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
