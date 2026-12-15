@php
    $idModal = 'notaIndividual' . $inscripcion->id;
    $usarOld = old('_modal') === $idModal;
    $accionUrl = $esCualitativa
        ? route('admin.calificaciones.guardar_literal', [$cargaSeleccionada, $lapsoSeleccionado])
        : route('admin.calificaciones.guardar_corte', [$cargaSeleccionada, $corteSeleccionado]);
    $notaVal = $usarOld ? old('notas.0.nota', $registro?->nota_corte ?? '') : ($registro?->nota_corte ?? '');
    $art112Db = (! $esCualitativa && $registro?->nota_art_112 !== null) ? (int) $registro->nota_art_112 : '';
    $art112Val = $usarOld ? old('notas.0.nota_art_112', $art112Db) : $art112Db;
    $literalVal = $usarOld ? old('notas.0.literal', $registro?->literal ?? '') : ($registro?->literal ?? '');
    $inasDb = $registro?->inasistencias ? (int) $registro->inasistencias : '';
    $inasVal = $usarOld ? old('notas.0.inasistencias', $inasDb) : $inasDb;
    $obsVal = $usarOld ? old('notas.0.observacion', $registro?->observacion ?? '') : ($registro?->observacion ?? '');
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
                <form action="{{ $accionUrl }}" method="POST" class="form-nota-individual" data-cualitativa="{{ $esCualitativa ? '1' : '0' }}">
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $idModal }}">
                    <input type="hidden" name="notas[0][inscripcion_id]" value="{{ $inscripcion->id }}">

                    @if ($esCualitativa)
                        <div class="form-group-modern">
                            <label for="{{ $idModal }}_literal" class="form-label-modern">Calificación cualitativa (Letra)</label>
                            <select class="form-control-modern" id="{{ $idModal }}_literal" name="notas[0][literal]" required>
                                <option value="">Seleccione una letra...</option>
                                @foreach ($escalas as $esc)
                                    <option value="{{ $esc->letra }}" @selected(strtoupper((string) $literalVal) === strtoupper($esc->letra))>
                                        {{ $esc->letra }} — {{ $esc->descripcion }} ({{ $esc->nota_desde }} a {{ $esc->nota_hasta }})
                                    </option>
                                @endforeach
                            </select>
                            @if ($usarOld && $errors->first('notas.0.literal'))
                                <small class="mensaje-error">{{ $errors->first('notas.0.literal') }}</small>
                            @endif
                        </div>
                    @else
                        <div class="form-group-modern">
                            <label for="{{ $idModal }}_nota" class="form-label-modern">
                                Nota definitiva del corte (entero {{ $notaMin }} a {{ $notaMax }})
                            </label>
                            <input type="number" class="form-control-modern" id="{{ $idModal }}_nota"
                                name="notas[0][nota]" min="{{ $notaMin }}" max="{{ $notaMax }}" step="1"
                                value="{{ $notaVal }}" required>
                            @if ($usarOld && $errors->first('notas.0.nota'))
                                <small class="mensaje-error">{{ $errors->first('notas.0.nota') }}</small>
                            @endif
                        </div>

                        <div class="form-group-modern">
                            <label for="{{ $idModal }}_art112" class="form-label-modern">
                                Art. 112 <span class="text-muted">(opcional — segunda forma de evaluación, entero {{ $notaMin }} a {{ $notaMax }})</span>
                            </label>
                            <input type="number" class="form-control-modern" id="{{ $idModal }}_art112"
                                name="notas[0][nota_art_112]" min="{{ $notaMin }}" max="{{ $notaMax }}" step="1"
                                placeholder="Dejar vacío si no aplica" value="{{ $art112Val }}">
                            @if ($usarOld && $errors->first('notas.0.nota_art_112'))
                                <small class="mensaje-error">{{ $errors->first('notas.0.nota_art_112') }}</small>
                            @endif
                        </div>
                    @endif

                    <div class="form-group-modern">
                        <label for="{{ $idModal }}_inasistencias" class="form-label-modern">
                            Inasistencias <span class="text-muted">(opcional — dejar vacío si asistió a todas las clases)</span>
                        </label>
                        <input type="number" class="form-control-modern" id="{{ $idModal }}_inasistencias"
                            name="notas[0][inasistencias]" min="0" max="255" step="1"
                            placeholder="Sin inasistencias" value="{{ $inasVal }}">
                        @if ($usarOld && $errors->first('notas.0.inasistencias'))
                            <small class="mensaje-error">{{ $errors->first('notas.0.inasistencias') }}</small>
                        @endif
                    </div>

                    <div class="form-group-modern">
                        <label for="{{ $idModal }}_obs" class="form-label-modern">Observación <span class="text-muted">(opcional)</span></label>
                        <textarea class="form-control-modern" id="{{ $idModal }}_obs"
                            name="notas[0][observacion]" rows="2" maxlength="500">{{ $obsVal }}</textarea>
                    </div>

                    @if ($registro)
                        <div class="form-group-modern">
                            <label for="{{ $idModal }}_motivo" class="form-label-modern">Motivo del cambio <span class="text-muted">(para historial)</span></label>
                            <input type="text" class="form-control-modern" id="{{ $idModal }}_motivo"
                                name="notas[0][motivo]" maxlength="500"
                                placeholder="Ej.: Revisión del docente" value="{{ $motivoVal }}">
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
