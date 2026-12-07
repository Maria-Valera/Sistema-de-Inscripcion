{{-- Modal para editar el estado de un calendario --}}
<div class="modal fade" id="editarCalendario{{ $calendario->id }}" tabindex="-1"
    aria-labelledby="editarCalendarioLabel{{ $calendario->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            {{-- Header Limpio (Fondo Blanco) --}}
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 40px; height: 40px; border-radius: 50%; background-color: #FEF3C7; color: #92400E;">
                        <i class="fas fa-calendar-check" style="font-size: 1rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="editarCalendarioLabel{{ $calendario->id }}"
                            style="color: #1E293B; font-size: 1.05rem;">
                            Editar Estado del Calendario
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.8rem;">Actualiza el estado del período académico</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.calendario_academico.update', $calendario) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="modal-body p-4" style="background-color: #FFFFFF;">
                    <div class="d-flex flex-column gap-3">
                        {{-- Año escolar (Solo lectura) --}}
                        <div class="floating-group mb-0">
                            <label for="anio_escolar_id_{{ $calendario->id }}" class="text-muted" style="font-size: 12px;">
                                Año escolar
                            </label>
                            <input type="text"
                                class="form-control"
                                id="anio_escolar_id_{{ $calendario->id }}"
                                placeholder=" "
                                disabled
                                style="background-color: #F8FAFC !important; border: 1px solid #E2E8F0 !important; color: #475569; font-weight: 600;"
                                value="{{ $calendario->anioEscolar->inicio_anio_escolar->format('Y') }} - {{ $calendario->anioEscolar->cierre_anio_escolar->format('Y') }}">
                        </div>

                        {{-- Estado --}}
                        <div class="floating-group mb-0">
                            <label for="estado_{{ $calendario->id }}" class="text-muted" style="font-size: 12px;">
                                Estado <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="estado_{{ $calendario->id }}" name="estado" placeholder=" " required>
                                @foreach (\App\Enums\EstadoCalendario::cases() as $estado)
                                    <option value="{{ $estado->value }}" @selected($calendario->estado === $estado)>
                                        {{ $estado->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top"
                    style="border-top-color: #F1F5F9 !important;">
                    <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-primary-modern">
                        <i class="fas fa-save me-1"></i>
                        <span>Guardar cambios</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
