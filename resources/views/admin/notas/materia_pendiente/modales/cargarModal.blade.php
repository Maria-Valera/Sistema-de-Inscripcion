@php
    $idModal = $modalId ?? 'cargarMateriaPendiente';
    $usarOld = old('_modal') === $idModal;
    $inscSel = $usarOld ? old('inscripcion_id') : ($fila['inscripcion']->id ?? '');
    $areaSel = $usarOld ? old('area_formacion_id') : ($fila['area']->id ?? '');
    $gradoOrigenSel = $usarOld ? old('grado_origen_id') : ($fila['grado_origen']?->id ?? '');
    $obsVal = $usarOld ? old('observacion') : ($fila['observacion'] ?? '');
    $esEdicion = isset($fila);
    $momentoAprob = $fila['momento_aprobacion'] ?? null;
@endphp

<div class="modal fade" id="{{ $idModal }}" tabindex="-1" aria-labelledby="{{ $idModal }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern">
            <div class="{{ $esEdicion ? 'modal-header-edit' : 'modal-header-create' }}">
                <div class="{{ $esEdicion ? 'modal-icon-edit' : 'modal-icon-create' }}">
                    <i class="fas {{ $esEdicion ? 'fa-pen' : 'fa-plus' }}"></i>
                </div>
                <h5 class="{{ $esEdicion ? 'modal-title-edit' : 'modal-title-create' }}" id="{{ $idModal }}Label">
                    {{ $esEdicion ? 'Momentos de materia pendiente' : 'Cargar notas de materia pendiente' }}
                </h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="{{ $esEdicion ? 'modal-body-edit' : 'modal-body-create' }}" style="overflow-y: auto;">
                <form action="{{ route('admin.materia_pendiente.guardar') }}" method="POST" class="form-materia-pendiente">
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $idModal }}">

                    @if ($esEdicion)
                        @php
                            $pEd = $fila['inscripcion']->alumno?->persona;
                            $nomEd = trim(($pEd?->primer_apellido ?? '') . ' ' . ($pEd?->primer_nombre ?? ''));
                            $cedEd = $pEd?->numero_documento ?? '—';
                            $cursaEd = trim(($fila['inscripcion']->grado?->nombre_grado ?? '') . ' ' . ($fila['inscripcion']->seccion?->nombre ?? ''));
                        @endphp
                        <input type="hidden" name="inscripcion_id" value="{{ $fila['inscripcion']->id }}">
                        <input type="hidden" name="area_formacion_id" value="{{ $fila['area']->id }}">

                        <div class="p-3 mb-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-5">
                                    <span class="small text-muted d-block">Estudiante</span>
                                    <strong style="color: #1e293b;">{{ $nomEd }}</strong>
                                    <span class="small text-muted d-block">C.I.: {{ $cedEd }} · Cursa {{ $cursaEd }}</span>
                                </div>
                                <div class="col-md-4">
                                    <span class="small text-muted d-block">Área pendiente</span>
                                    <strong style="color: #1e293b;">{{ $fila['area']->nombre_area_formacion }}</strong>
                                </div>
                                <div class="col-md-3">
                                    <label for="{{ $idModal }}_grado_origen_id" class="form-label-modern mb-1">Año de origen</label>
                                    <select class="form-control-modern" id="{{ $idModal }}_grado_origen_id" name="grado_origen_id">
                                        <option value="">Automático</option>
                                        @foreach ($grados as $g)
                                            <option value="{{ $g->id }}" @selected((string) $gradoOrigenSel === (string) $g->id)>
                                                {{ $g->nombre_grado }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="row">
                            <div class="col-md-5 form-group-modern">
                                <label for="{{ $idModal }}_inscripcion_id" class="form-label-modern">Estudiante</label>
                                <select class="form-control-modern mp-select-estudiante" id="{{ $idModal }}_inscripcion_id" name="inscripcion_id" required>
                                    <option value="">Seleccione un estudiante...</option>
                                    @foreach ($inscripciones as $insc)
                                        @php
                                            $p = $insc->alumno?->persona;
                                            $numGradoEst = (int) preg_replace('/\D+/', '', (string) ($insc->grado?->numero_grado ?? '0'));
                                            $gradoAntId = $gradoIdPorNumero[$numGradoEst - 1] ?? '';
                                            $pensumEstId = $insc->seccion?->pensum_id ?? '';
                                        @endphp
                                        <option value="{{ $insc->id }}"
                                            data-grado-num="{{ $numGradoEst }}"
                                            data-grado-anterior-id="{{ $gradoAntId }}"
                                            data-pensum-id="{{ $pensumEstId }}"
                                            @selected((string) $inscSel === (string) $insc->id)>
                                            {{ trim(($p?->primer_apellido ?? '') . ' ' . ($p?->primer_nombre ?? '')) }} · {{ $p?->numero_documento }}
                                            ({{ $insc->grado?->nombre_grado }} {{ $insc->seccion?->nombre }})
                                        </option>
                                    @endforeach
                                </select>
                                @if ($usarOld && $errors->first('inscripcion_id'))
                                    <small class="mensaje-error">{{ $errors->first('inscripcion_id') }}</small>
                                @endif
                            </div>

                            <div class="col-md-3 form-group-modern">
                                <label for="{{ $idModal }}_grado_origen_id" class="form-label-modern">Año de origen</label>
                                <select class="form-control-modern mp-select-grado-origen" id="{{ $idModal }}_grado_origen_id" name="grado_origen_id">
                                    <option value="">Automático (año ant.)</option>
                                    @foreach ($grados as $g)
                                        @php $numG = (int) preg_replace('/\D+/', '', (string) $g->numero_grado); @endphp
                                        <option value="{{ $g->id }}" data-grado-num="{{ $numG }}" @selected((string) $gradoOrigenSel === (string) $g->id)>
                                            {{ $g->nombre_grado }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($usarOld && $errors->first('grado_origen_id'))
                                    <small class="mensaje-error">{{ $errors->first('grado_origen_id') }}</small>
                                @endif
                            </div>

                            <div class="col-md-4 form-group-modern">
                                <label for="{{ $idModal }}_area_formacion_id" class="form-label-modern">Área pendiente (según pensum)</label>
                                <select class="form-control-modern mp-select-area" id="{{ $idModal }}_area_formacion_id" name="area_formacion_id" required>
                                    <option value="">Seleccione un área...</option>
                                    @foreach ($areas as $area)
                                        <option value="{{ $area->id }}" @selected((string) $areaSel === (string) $area->id)>
                                            {{ $area->nombre_area_formacion }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted mp-aviso-pensum d-block mt-1" style="font-size: 0.72rem;"></small>
                                @if ($usarOld && $errors->first('area_formacion_id'))
                                    <small class="mensaje-error">{{ $errors->first('area_formacion_id') }}</small>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($momentoAprob !== null)
                        <div class="alert alert-success small py-2 mb-3">
                            <i class="fas fa-award me-1"></i>
                            El estudiante <strong>aprobó en el {{ $momentoAprob }}° momento</strong>. Los momentos posteriores quedan marcados con <strong>*</strong> y no requieren carga.
                        </div>
                    @endif

                    <div class="row">
                        @for ($m = 1; $m <= $maxMomentos; $m++)
                            @php
                                $infoM = $calendarioMomentos[$m];
                                $esAsterisco = $momentoAprob !== null && $m > $momentoAprob;
                                $habilitado = $infoM['habilitado'] && ! $esAsterisco;
                                $notaM = $usarOld
                                    ? old("momentos.{$m}")
                                    : ($fila['momentos'][$m]?->nota ?? '');
                            @endphp
                            <div class="col-md-3 col-6 form-group-modern">
                                <label for="{{ $idModal }}_m{{ $m }}" class="form-label-modern">
                                    {{ $m }}° Mom.
                                    <span class="badge {{ $habilitado ? 'bg-success' : 'bg-secondary' }}" style="font-size: 0.7rem;">
                                        {{ $infoM['abreviado'] }}
                                    </span>
                                </label>
                                @if ($esAsterisco)
                                    <input type="text" class="form-control-modern text-center fw-bold" value="*" disabled
                                        title="Exento: materia ya aprobada">
                                    <small class="text-success" style="font-size: 0.72rem;">Aprobada (*)</small>
                                @else
                                    <input type="number" class="form-control-modern text-center fw-bold"
                                        id="{{ $idModal }}_m{{ $m }}"
                                        name="momentos[{{ $m }}]"
                                        min="{{ $notaMin }}" max="{{ $notaMax }}" step="1"
                                        placeholder="—"
                                        value="{{ $notaM }}"
                                        @disabled(! $habilitado)>
                                    @if (! $habilitado)
                                        <small class="text-muted" style="font-size: 0.72rem;">Solo en {{ $infoM['nombre'] }}</small>
                                    @endif
                                @endif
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
                            <button type="submit" class="{{ $esEdicion ? 'btn-modal-edit' : 'btn-modal-create' }}"
                                @disabled(! $hayMomentoHabilitado)>
                                {{ $esEdicion ? 'Guardar cambios' : 'Guardar momentos' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
