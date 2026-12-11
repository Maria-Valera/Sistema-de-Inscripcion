<div class="modal fade" id="atenderAlerta{{ $alerta->id }}" tabindex="-1"
    aria-labelledby="atenderAlertaLabel{{ $alerta->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern">
            <div class="modal-header-create">
                <div class="modal-icon-create"><i class="fas fa-check-circle"></i></div>
                <h5 class="modal-title-create" id="atenderAlertaLabel{{ $alerta->id }}">Atender alerta de rendimiento</h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-create">
                <p class="mb-2">
                    ¿Confirmas que Evaluación ha revisado y atendido la alerta de
                    <strong>{{ $alerta->cargaAcademica?->areaFormacion?->nombre_area_formacion ?? 'Carga #' . $alerta->carga_academica_id }}</strong>
                    en <strong>{{ $alerta->corte?->lapso?->nombre }} / {{ $alerta->corte?->nombre }}</strong>?
                </p>
                <p class="text-muted small mb-0">
                    Porcentaje de reprobados (&lt; 10): <strong>{{ number_format((float) $alerta->porcentaje_reprobados, 2) }}%</strong>.
                </p>
            </div>
            <div class="modal-footer-create">
                <form action="{{ route('admin.alertas_rendimiento.atender', $alerta) }}" method="POST" class="w-100">
                    @csrf
                    <div class="footer-buttons">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn-modal-create">
                            <i class="fas fa-check me-1"></i> Marcar como atendida
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
