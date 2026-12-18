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
                            <span class="badge bg-primary-subtle text-primary"
                                  style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #DBEAFE; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px; letter-spacing: 0.5px;">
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
                                      style="background-color: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-check-circle me-1"></i> Vigente (Desde {{ $pensum->anio_inicio }})
                                </span>
                            @elseif(!empty($pensum->anio_fin))
                                <span class="badge bg-secondary-subtle text-secondary"
                                      style="background-color: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-history me-1"></i> {{ $pensum->anio_inicio }} - {{ $pensum->anio_fin }}
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary"
                                      style="background-color: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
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
                                      style="background-color: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-circle me-1" style="font-size: 0.55rem; vertical-align: middle;"></i> Activo
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger"
                                      style="background-color: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-circle me-1" style="font-size: 0.55rem; vertical-align: middle;"></i> Inactivo
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-layer-group mr-2 me-2 text-primary"></i> Asignaturas en Malla:</span>
                        <a href="{{ route('admin.pensums.malla', $pensum) }}"
                           class="btn btn-sm btn-outline-primary"
                           style="border-radius: 6px; font-weight: 600;"
                           title="Ir al maestro de Malla Curricular">
                            <i class="fas fa-external-link-alt mr-1 me-1"></i> Ver Malla ({{ $pensum->mallas_count ?? $pensum->mallas()->count() }})
                        </a>
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-clock mr-2 me-2 text-primary"></i> Ventana de Edición (5 días hábiles):</span>
                        @if($pensum->puedeEditarse())
                            <span class="badge bg-info-subtle text-primary" style="background-color: #EFF6FF; color: #1E40AF; border: 1px solid #BFDBFE; font-size: 12px; padding: 4px 10px; border-radius: 50px;">
                                <i class="fas fa-edit me-1"></i> Editable hasta {{ $pensum->fechaLimiteEdicion()?->format('d/m/Y H:i') }}
                            </span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary" style="background-color: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 12px; padding: 4px 10px; border-radius: 50px;">
                                <i class="fas fa-lock me-1"></i> Solo lectura (Plazo vencido)
                            </span>
                        @endif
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

            <div class="modal-footer-show py-3 px-4 d-flex justify-content-between align-items-center border-top" style="background: #f8fafc;">
                <a href="{{ route('admin.pensums.malla', $pensum) }}" class="btn btn-primary btn-sm px-3" style="border-radius: 8px; font-weight: 600;">
                    <i class="fas fa-layer-group mr-1 me-1"></i> Ir a la Malla Curricular
                </a>
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 600;">
                    Cerrar
                </button>
            </div>

        </div>
    </div>
</div>
