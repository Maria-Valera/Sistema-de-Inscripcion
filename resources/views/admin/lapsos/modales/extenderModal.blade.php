<div class="modal fade" id="extenderLapso{{ $lapso->id }}" tabindex="-1"
    aria-labelledby="extenderLapsoLabel{{ $lapso->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 40px; height: 40px; border-radius: 50%; background-color: #DBEAFE; color: #1D4ED8;">
                        <i class="fas fa-calendar-plus" style="font-size: 1rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="extenderLapsoLabel{{ $lapso->id }}"
                            style="color: #1E293B; font-size: 1.05rem;">
                            Extender {{ $lapso->nombre }}
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.8rem;">
                            Fin actual: {{ $lapso->fecha_fin->format('d/m/Y') }} · Límite actual: {{ $lapso->fecha_limite_carga->format('d/m/Y') }}
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.lapsos.extender', $lapso) }}" method="POST">
                @csrf
                <div class="modal-body p-4" style="background-color: #FFFFFF;">
                    <div class="form-group-modern mb-3">
                        <label for="ext_fin_{{ $lapso->id }}" class="form-label-modern">Nueva fecha de fin del lapso *</label>
                        <input type="date" id="ext_fin_{{ $lapso->id }}" name="nueva_fecha_fin"
                            class="form-control-modern"
                            min="{{ $lapso->fecha_fin->toDateString() }}"
                            max="{{ $anio?->cierre_anio_escolar?->toDateString() }}"
                            value="{{ $lapso->fecha_fin->toDateString() }}" required>
                        <small class="text-muted">Debe ser igual o posterior al {{ $lapso->fecha_fin->format('d/m/Y') }} y dentro del año escolar.</small>
                    </div>

                    <div class="form-group-modern mb-3">
                        <label for="ext_limite_{{ $lapso->id }}" class="form-label-modern">Nueva fecha límite de carga de notas *</label>
                        <input type="date" id="ext_limite_{{ $lapso->id }}" name="nueva_fecha_limite_carga"
                            class="form-control-modern"
                            min="{{ $lapso->fecha_fin->toDateString() }}"
                            value="{{ $lapso->fecha_limite_carga->toDateString() }}" required>
                        <small class="text-muted">Hasta esta fecha los docentes podrán cargar calificaciones.</small>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1"
                            id="ext_corte_{{ $lapso->id }}" name="extender_ultimo_corte" checked>
                        <label class="form-check-label small" for="ext_corte_{{ $lapso->id }}">
                            Extender también las fechas del último corte que aún no esté cerrado
                        </label>
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top"
                    style="border-top-color: #F1F5F9 !important;">
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-primary-modern">
                        <i class="fas fa-calendar-check me-1"></i> <span>Guardar extensión</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
