@php
    $idModal = 'notaIndividual' . $inscripcion->id;
    $usarOld = old('_modal') === $idModal;
    $notaActual = $calificacion
        ? rtrim(rtrim(number_format((float) $calificacion->nota, 2, '.', ''), '0'), '.')
        : '';
    $notaVal = $usarOld ? old('notas.0.nota', $notaActual) : $notaActual;
    $obsVal = $usarOld ? old('notas.0.observacion', $calificacion?->observacion ?? '') : ($calificacion?->observacion ?? '');
    $motivoVal = $usarOld ? old('notas.0.motivo', '') : '';
@endphp

<div class="modal fade" id="{{ $idModal }}" tabindex="-1" aria-labelledby="{{ $idModal }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern">
            <div class="modal-header-edit">
                <div class="modal-icon-edit"><i class="fas fa-user-edit"></i></div>
                <h5 class="modal-title-edit" id="{{ $idModal }}Label">
                    Nota individual · {{ $nombreCompleto }}
                </h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-edit">
                <form action="{{ route('admin.calificaciones.guardar', $evaluacion) }}" method="POST" class="form-nota-individual">
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $idModal }}">
                    <input type="hidden" name="notas[0][inscripcion_id]" value="{{ $inscripcion->id }}">

                    <div class="form-group-modern">
                        <label for="{{ $idModal }}_nota" class="form-label-modern">
                            Nota ({{ $notaMin }} a {{ $notaMax }})
                        </label>
                        <input type="number" class="form-control-modern" id="{{ $idModal }}_nota"
                            name="notas[0][nota]" min="{{ $notaMin }}" max="{{ $notaMax }}" step="0.01"
                            value="{{ $notaVal }}" required>
                        @if ($usarOld && $errors->first('notas.0.nota'))
                            <small class="mensaje-error">{{ $errors->first('notas.0.nota') }}</small>
                        @endif
                    </div>

                    <div class="form-group-modern">
                        <label for="{{ $idModal }}_obs" class="form-label-modern">Observación <span class="text-muted">(opcional)</span></label>
                        <textarea class="form-control-modern" id="{{ $idModal }}_obs"
                            name="notas[0][observacion]" rows="2" maxlength="500">{{ $obsVal }}</textarea>
                    </div>

                    @if ($calificacion)
                        <div class="form-group-modern">
                            <label for="{{ $idModal }}_motivo" class="form-label-modern">Motivo del cambio <span class="text-muted">(para historial)</span></label>
                            <input type="text" class="form-control-modern" id="{{ $idModal }}_motivo"
                                name="notas[0][motivo]" maxlength="500"
                                placeholder="Ej.: Revisión de ejercicio 3" value="{{ $motivoVal }}">
                        </div>
                    @endif

                    <div class="modal-footer-edit">
                        <div class="footer-buttons">
                            <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-modal-edit">Guardar nota</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
