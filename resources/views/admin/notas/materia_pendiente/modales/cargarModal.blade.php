@php
    $idModal = $modalId ?? 'cargarMateriaPendiente';
    $usarOld = old('_modal') === $idModal;
    $inscSel = $usarOld ? old('inscripcion_id') : ($fila['inscripcion']->id ?? '');
    $areaSel = $usarOld ? old('area_formacion_id') : ($fila['area']->id ?? '');
    $obsVal = $usarOld ? old('observacion') : ($fila['observacion'] ?? '');
    $esEdicion = isset($fila);
@endphp

<div class="modal fade" id="{{ $idModal }}" tabindex="-1" aria-labelledby="{{ $idModal }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern">
            <div class="{{ $esEdicion ? 'modal-header-edit' : 'modal-header-create' }}">
                <div class="{{ $esEdicion ? 'modal-icon-edit' : 'modal-icon-create' }}">
                    <i class="fas {{ $esEdicion ? 'fa-pen' : 'fa-plus' }}"></i>
                </div>
                <h5 class="{{ $esEdicion ? 'modal-title-edit' : 'modal-title-create' }}" id="{{ $idModal }}Label">
                    {{ $esEdicion ? 'Editar momentos de materia pendiente' : 'Cargar notas de materia pendiente' }}
                </h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="{{ $esEdicion ? 'modal-body-edit' : 'modal-body-create' }}" style="overflow-y: auto;">
                <form action="{{ route('admin.materia_pendiente.guardar') }}" method="POST" class="form-materia-pendiente">
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $idModal }}">

                    <div class="row">
                        <div class="col-md-6 form-group-modern">
                            <label for="{{ $idModal }}_inscripcion_id" class="form-label-modern">Estudiante</label>
                            @if ($esEdicion)
                                <input type="hidden" name="inscripcion_id" value="{{ $fila['inscripcion']->id }}">
                                @php $p = $fila['inscripcion']->alumno?->persona; @endphp
                                <input type="text" class="form-control-modern" disabled
                                    value="{{ trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? '')) }} ({{ $p?->numero_documento }})">
                            @else
                                <select class="form-control-modern" id="{{ $idModal }}_inscripcion_id" name="inscripcion_id" required>
                                    <option value="">Seleccione un estudiante...</option>
                                    @foreach ($inscripciones as $insc)
                                        @php $p = $insc->alumno?->persona; @endphp
                                        <option value="{{ $insc->id }}" @selected((string) $inscSel === (string) $insc->id)>
                                            {{ trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? '')) }} · {{ $p?->numero_documento }}
                                            ({{ $insc->grado?->nombre_grado }} {{ $insc->seccion?->nombre }})
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                            @if ($usarOld && $errors->first('inscripcion_id'))
                                <small class="mensaje-error">{{ $errors->first('inscripcion_id') }}</small>
                            @endif
                        </div>

                        <div class="col-md-6 form-group-modern">
                            <label for="{{ $idModal }}_area_formacion_id" class="form-label-modern">Área de formación pendiente</label>
                            @if ($esEdicion)
                                <input type="hidden" name="area_formacion_id" value="{{ $fila['area']->id }}">
                                <input type="text" class="form-control-modern" disabled value="{{ $fila['area']->nombre_area_formacion }}">
                            @else
                                <select class="form-control-modern" id="{{ $idModal }}_area_formacion_id" name="area_formacion_id" required>
                                    <option value="">Seleccione un área...</option>
                                    @foreach ($areas as $area)
                                        <option value="{{ $area->id }}" @selected((string) $areaSel === (string) $area->id)>
                                            {{ $area->nombre_area_formacion }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                            @if ($usarOld && $errors->first('area_formacion_id'))
                                <small class="mensaje-error">{{ $errors->first('area_formacion_id') }}</small>
                            @endif
                        </div>
                    </div>

                    <div class="alert alert-light border small py-2 mb-3">
                        <i class="fas fa-info-circle text-primary me-1"></i>
                        Ingresa las notas definitivas enteras ({{ $notaMin }}–{{ $notaMax }}) de los momentos evaluados.
                        <strong>No se suman ni promedian</strong>: se reflejan tal cual en el boletín.
                    </div>

                    <div class="row">
                        @for ($m = 1; $m <= $maxMomentos; $m++)
                            @php
                                $notaM = $usarOld
                                    ? old("momentos.{$m}")
                                    : ($fila['momentos'][$m]?->nota ?? '');
                            @endphp
                            <div class="col-md-3 form-group-modern">
                                <label for="{{ $idModal }}_m{{ $m }}" class="form-label-modern">{{ $m }}° Momento</label>
                                <input type="number" class="form-control-modern text-center fw-bold"
                                    id="{{ $idModal }}_m{{ $m }}"
                                    name="momentos[{{ $m }}]"
                                    min="{{ $notaMin }}" max="{{ $notaMax }}" step="1"
                                    placeholder="—"
                                    value="{{ $notaM }}">
                                @if ($usarOld && $errors->first("momentos.{$m}"))
                                    <small class="mensaje-error">{{ $errors->first("momentos.{$m}") }}</small>
                                @endif
                            </div>
                        @endfor
                    </div>

                    @if ($usarOld && $errors->first('momentos'))
                        <small class="mensaje-error mb-2">{{ $errors->first('momentos') }}</small>
                    @endif

                    <div class="form-group-modern">
                        <label for="{{ $idModal }}_obs" class="form-label-modern">Observación <span class="text-muted">(opcional)</span></label>
                        <input type="text" class="form-control-modern" id="{{ $idModal }}_obs"
                            name="observacion" maxlength="500" value="{{ $obsVal }}">
                    </div>

                    <div class="{{ $esEdicion ? 'modal-footer-edit' : 'modal-footer-create' }}">
                        <div class="footer-buttons">
                            <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="{{ $esEdicion ? 'btn-modal-edit' : 'btn-modal-create' }}">
                                {{ $esEdicion ? 'Guardar cambios' : 'Guardar momentos' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
