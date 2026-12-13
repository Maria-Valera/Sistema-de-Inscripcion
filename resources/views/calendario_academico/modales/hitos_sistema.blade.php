{{-- Modal: Configurar Hitos del Sistema --}}
<div class="modal fade" id="modalHitosSistema" tabindex="-1" role="dialog" aria-labelledby="modalHitosSistemaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom" style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 40px; height: 40px; border-radius: 50%; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-calendar-check" style="font-size: 1rem; color: #4A6FC1;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalHitosSistemaLabel" style="color: #1E293B; font-size: 1.05rem;">
                            Configurar Hitos del Año Escolar
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.8rem;">
                            Ventanas de Disponibilidad Docente y Grupos Estables
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            @php
                $valAperturaDisp = old('fecha_apertura_disponibilidad', $calendario->fecha_apertura_disponibilidad?->format('Y-m-d') ?? ($defaultApertura ?? ''));
                $valCierreDisp = old('fecha_cierre_disponibilidad', $calendario->fecha_cierre_disponibilidad?->format('Y-m-d') ?? ($defaultCierre ?? ''));

                $valAperturaOferta = old('fecha_apertura_oferta_grupos', $calendario->fecha_apertura_oferta_grupos?->format('Y-m-d') ?? ($defaultApertura ?? ''));
                $valCierreOferta = old('fecha_cierre_oferta_grupos', $calendario->fecha_cierre_oferta_grupos?->format('Y-m-d') ?? ($defaultCierre ?? ''));

                $valAperturaInsc = old('fecha_apertura_inscripcion_grupos', $calendario->fecha_apertura_inscripcion_grupos?->format('Y-m-d') ?? ($defaultApertura ?? ''));
                $valCierreInsc = old('fecha_cierre_inscripcion_grupos', $calendario->fecha_cierre_inscripcion_grupos?->format('Y-m-d') ?? ($defaultCierre ?? ''));
            @endphp

            <form action="{{ route('admin.calendario_academico.update-hitos', $calendario) }}" method="POST">
                @csrf
                <div class="modal-body p-4" style="background-color: #F8FAFC;">
                    @if ($errors->any())
                        <div class="p-2 mb-3" style="background-color: #FEE2E2; color: #991B1B; border-radius: 8px; font-size: 12px; font-weight: 600;">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Sección 1: Disponibilidad Docente --}}
                    <div class="border rounded-3 p-3 mb-3 bg-white shadow-sm" style="border-color: #E2E8F0 !important;">
                        <h6 class="fw-bold mb-3" style="font-size: 0.92rem; color: #1E293B;">
                            <i class="fas fa-user-clock me-2" style="color: #4A6FC1;"></i>Disponibilidad Docente
                        </h6>
                        <div class="row">
                            <div class="col-md-6 mb-2 mb-md-0">
                                <label for="hito_apertura_disponibilidad" class="form-label text-muted fw-semibold mb-1" style="font-size: 0.8rem;">
                                    Fecha de Apertura <span class="text-danger">*</span>
                                </label>
                                <input type="date"
                                       class="form-control hito-fecha-apertura"
                                       style="border-radius: 8px;"
                                       id="hito_apertura_disponibilidad"
                                       name="fecha_apertura_disponibilidad"
                                       data-cierre-target="hito_cierre_disponibilidad"
                                       value="{{ $valAperturaDisp }}"
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="hito_cierre_disponibilidad" class="form-label text-muted fw-semibold mb-1" style="font-size: 0.8rem;">
                                    Fecha de Cierre <span class="text-danger">*</span>
                                </label>
                                <input type="date"
                                       class="form-control"
                                       style="border-radius: 8px;"
                                       id="hito_cierre_disponibilidad"
                                       name="fecha_cierre_disponibilidad"
                                       min="{{ $valAperturaDisp }}"
                                       value="{{ $valCierreDisp }}"
                                       required>
                            </div>
                        </div>
                    </div>

                    {{-- Sección 2: Oferta Grupos Estables --}}
                    <div class="border rounded-3 p-3 mb-3 bg-white shadow-sm" style="border-color: #E2E8F0 !important;">
                        <h6 class="fw-bold mb-3" style="font-size: 0.92rem; color: #1E293B;">
                            <i class="fas fa-bullhorn me-2" style="color: #4A6FC1;"></i>Oferta Grupos Estables (Docente)
                        </h6>
                        <div class="row">
                            <div class="col-md-6 mb-2 mb-md-0">
                                <label for="hito_apertura_oferta_grupos" class="form-label text-muted fw-semibold mb-1" style="font-size: 0.8rem;">
                                    Fecha de Apertura <span class="text-danger">*</span>
                                </label>
                                <input type="date"
                                       class="form-control hito-fecha-apertura"
                                       style="border-radius: 8px;"
                                       id="hito_apertura_oferta_grupos"
                                       name="fecha_apertura_oferta_grupos"
                                       data-cierre-target="hito_cierre_oferta_grupos"
                                       value="{{ $valAperturaOferta }}"
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="hito_cierre_oferta_grupos" class="form-label text-muted fw-semibold mb-1" style="font-size: 0.8rem;">
                                    Fecha de Cierre <span class="text-danger">*</span>
                                </label>
                                <input type="date"
                                       class="form-control"
                                       style="border-radius: 8px;"
                                       id="hito_cierre_oferta_grupos"
                                       name="fecha_cierre_oferta_grupos"
                                       min="{{ $valAperturaOferta }}"
                                       value="{{ $valCierreOferta }}"
                                       required>
                            </div>
                        </div>
                    </div>

                    {{-- Sección 3: Inscripción Grupos Estables --}}
                    <div class="border rounded-3 p-3 bg-white shadow-sm" style="border-color: #E2E8F0 !important;">
                        <h6 class="fw-bold mb-3" style="font-size: 0.92rem; color: #1E293B;">
                            <i class="fas fa-user-graduate me-2" style="color: #4A6FC1;"></i>Inscripción Grupos Estables (Representante)
                        </h6>
                        <div class="row">
                            <div class="col-md-6 mb-2 mb-md-0">
                                <label for="hito_apertura_inscripcion_grupos" class="form-label text-muted fw-semibold mb-1" style="font-size: 0.8rem;">
                                    Fecha de Apertura <span class="text-danger">*</span>
                                </label>
                                <input type="date"
                                       class="form-control hito-fecha-apertura"
                                       style="border-radius: 8px;"
                                       id="hito_apertura_inscripcion_grupos"
                                       name="fecha_apertura_inscripcion_grupos"
                                       data-cierre-target="hito_cierre_inscripcion_grupos"
                                       value="{{ $valAperturaInsc }}"
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="hito_cierre_inscripcion_grupos" class="form-label text-muted fw-semibold mb-1" style="font-size: 0.8rem;">
                                    Fecha de Cierre <span class="text-danger">*</span>
                                </label>
                                <input type="date"
                                       class="form-control"
                                       style="border-radius: 8px;"
                                       id="hito_cierre_inscripcion_grupos"
                                       name="fecha_cierre_inscripcion_grupos"
                                       min="{{ $valAperturaInsc }}"
                                       value="{{ $valCierreInsc }}"
                                       required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top" style="border-top-color: #F1F5F9 !important;">
                    <button type="button" class="btn-cancel-modern" data-dismiss="modal" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-primary-modern">
                        <i class="fas fa-save me-1"></i>
                        <span>Guardar Hitos</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        function sumarDias(fechaStr, dias) {
            if (!fechaStr) return '';
            const partes = fechaStr.split('-');
            if (partes.length !== 3) return '';
            const fecha = new Date(Number(partes[0]), Number(partes[1]) - 1, Number(partes[2]));
            fecha.setDate(fecha.getDate() + dias);
            const y = fecha.getFullYear();
            const m = String(fecha.getMonth() + 1).padStart(2, '0');
            const d = String(fecha.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        document.querySelectorAll('#modalHitosSistema .hito-fecha-apertura').forEach(function (inputApertura) {
            inputApertura.addEventListener('change', function () {
                const targetId = this.dataset.cierreTarget;
                const inputCierre = document.getElementById(targetId);
                if (!inputCierre) return;

                inputCierre.min = this.value || '';
                if (this.value) {
                    inputCierre.value = sumarDias(this.value, 7);
                }
            });
        });
    })();
</script>
