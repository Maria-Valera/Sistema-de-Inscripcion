<div class="modal fade" id="modalVerPensum{{ $pensum->id }}" tabindex="-1" aria-labelledby="modalVerPensumLabel{{ $pensum->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <!-- Header Limpio (Fondo Blanco) -->
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 42px; height: 42px; border-radius: 12px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-eye" style="font-size: 1.15rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalVerPensumLabel{{ $pensum->id }}"
                            style="color: #1E293B; font-size: 1.1rem;">
                            Plan {{ $pensum->codigo }}
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.82rem;">Ficha técnica del plan curricular oficial</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Cuerpo del modal: Ficha de Lectura con Grid de 2 Columnas -->
            <div class="modal-body p-4" style="background-color: #FFFFFF;">
                <div class="row g-4">
                    <!-- Fila 1: Código y Nombre -->
                    <div class="col-md-4">
                        <label class="text-muted fw-bold" style="font-size: 12px; letter-spacing: 0.4px;">CÓDIGO MPPE</label>
                        <div class="d-block mt-1">
                            <span class="badge bg-primary-subtle text-primary fs-6"
                                  style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #DBEAFE; font-size: 0.95rem; font-weight: 600; padding: 0.35rem 0.65rem; border-radius: 6px; letter-spacing: 0.5px;">
                                # {{ $pensum->codigo }}
                            </span>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <label class="text-muted fw-bold" style="font-size: 12px; letter-spacing: 0.4px;">NOMBRE DEL PLAN</label>
                        <div class="d-block mt-1 fw-bold text-dark fs-5" style="color: #1E293B !important; font-weight: 700;">
                            {{ $pensum->nombre }}
                        </div>
                    </div>

                    <!-- Fila 2: Vigencia y Estado -->
                    <div class="col-md-6">
                        <label class="text-muted fw-bold" style="font-size: 12px; letter-spacing: 0.4px;">VIGENCIA</label>
                        <div class="d-block mt-1">
                            @if($pensum->es_vigente)
                                <span class="badge bg-success-subtle text-success"
                                      style="background-color: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; font-size: 0.82rem; font-weight: 600; padding: 0.35rem 0.65rem; border-radius: 6px;">
                                    <i class="fas fa-check-circle me-1"></i> Vigente (Desde {{ $pensum->anio_inicio }})
                                </span>
                            @elseif(!empty($pensum->anio_fin))
                                <span class="badge bg-secondary-subtle text-secondary"
                                      style="background-color: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 0.82rem; font-weight: 500; padding: 0.35rem 0.65rem; border-radius: 6px;">
                                    <i class="fas fa-history me-1"></i> {{ $pensum->anio_inicio }} - {{ $pensum->anio_fin }}
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary"
                                      style="background-color: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 0.82rem; font-weight: 500; padding: 0.35rem 0.65rem; border-radius: 6px;">
                                    <i class="fas fa-clock me-1"></i> Inactivo
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted fw-bold" style="font-size: 12px; letter-spacing: 0.4px;">ESTADO</label>
                        <div class="d-block mt-1">
                            @if($pensum->status)
                                <span class="badge bg-success-subtle text-success"
                                      style="background-color: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; font-size: 0.82rem; font-weight: 600; padding: 0.35rem 0.65rem; border-radius: 6px;">
                                    <i class="fas fa-circle me-1" style="font-size: 0.55rem; vertical-align: middle;"></i> Activo
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger"
                                      style="background-color: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; font-size: 0.82rem; font-weight: 600; padding: 0.35rem 0.65rem; border-radius: 6px;">
                                    <i class="fas fa-circle me-1" style="font-size: 0.55rem; vertical-align: middle;"></i> Inactivo
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Fila 3: Malla y Secciones -->
                    <div class="col-md-6">
                        <label class="text-muted fw-bold" style="font-size: 12px; letter-spacing: 0.4px;">ASIGNATURAS EN MALLA</label>
                        <div class="d-block mt-1">
                            <a href="{{ route('admin.malla-curricular.index', ['pensum_id' => $pensum->id]) }}"
                               class="btn btn-sm btn-outline-primary d-inline-flex align-items-center"
                               style="background-color: #FFFFFF; border: 1px solid #CBD5E1; color: #2563EB; border-radius: 8px; font-weight: 600; padding: 0.35rem 0.75rem; text-decoration: none;"
                               title="Ver Malla Curricular">
                                <i class="fas fa-layer-group me-1"></i> Ver Malla ({{ $pensum->mallas_count ?? $pensum->mallas()->count() }})
                            </a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted fw-bold" style="font-size: 12px; letter-spacing: 0.4px;">SECCIONES ASOCIADAS</label>
                        <div class="d-block mt-1">
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center"
                                    style="background-color: #FFFFFF; border: 1px solid #CBD5E1; color: #475569; border-radius: 8px; font-weight: 600; padding: 0.35rem 0.75rem; cursor: default;"
                                    title="{{ $pensum->secciones_count ?? $pensum->secciones()->count() }} secciones asociadas">
                                <i class="fas fa-folder me-1"></i> {{ $pensum->secciones_count ?? $pensum->secciones()->count() }} {{ Str::plural('sección', $pensum->secciones_count ?? $pensum->secciones()->count()) }}
                            </button>
                        </div>
                    </div>

                    <!-- Fila 4: Descripción (Ancho completo) -->
                    <div class="col-md-12 mt-4 pt-3 border-top" style="border-top-color: #F1F5F9 !important;">
                        <label class="text-muted fw-bold" style="font-size: 12px; letter-spacing: 0.4px;">DESCRIPCIÓN O BASE LEGAL</label>
                        <div class="d-block mt-2 text-dark" style="color: #334155; font-size: 14px; line-height: 1.6;">
                            {{ $pensum->descripcion ?: 'Sin descripción o referencia legal registrada.' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer con acción Cerrar alineada a la derecha -->
            <div class="modal-footer d-flex justify-content-end align-items-center gap-2 px-4 py-3 bg-white border-top"
                style="border-top-color: #F1F5F9 !important;">
                <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>
                    <span>Cerrar</span>
                </button>
            </div>

        </div>
    </div>
</div>
