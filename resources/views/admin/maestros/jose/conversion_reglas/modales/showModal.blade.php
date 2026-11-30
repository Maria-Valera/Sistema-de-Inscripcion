<div class="modal fade" id="modalVerRegla{{ $regla->id }}" tabindex="-1" aria-labelledby="modalVerReglaLabel{{ $regla->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 640px;">
        <div class="modal-content modal-modern shadow-lg"
            style="border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #FFFFFF;">

            <!-- Header Limpio (Fondo Blanco) -->
            <div class="modal-header d-flex align-items-center justify-content-between px-4 py-3 bg-white border-bottom"
                style="border-bottom-color: #F1F5F9 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 40px; height: 40px; border-radius: 10px; background-color: #EFF6FF; color: #4A6FC1;">
                        <i class="fas fa-eye" style="font-size: 1.1rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="modalVerReglaLabel{{ $regla->id }}"
                            style="color: #1E293B; font-size: 1.05rem;">
                            Detalle de la Regla
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.8rem;">
                            Equivalencia oficial entre planes curriculares
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Cuerpo del modal: Ficha de Lectura con Grid (2 Columnas) -->
            <div class="modal-body p-4" style="background-color: #FFFFFF;">
                <div class="row g-3">
                    <!-- Fila 1: Transición y Asignatura Destino -->
                    <div class="col-md-6">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">TRANSICIÓN DE PLANES</label>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge" style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #BFDBFE; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                Plan {{ $regla->pensumOrigen->codigo ?? '31059' }} &rarr; Plan {{ $regla->pensumDestino->codigo ?? '31060' }}
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">ASIGNATURA DESTINO</label>
                        <div style="font-size: 14px; font-weight: 600; color: #1E293B;">
                            {{ $regla->areaDestino->nombre_area_formacion ?? 'Sin área destino (No cuenta)' }}
                            @if($regla->gradoDestino)
                                <span class="badge ms-1" style="background-color: #F1F5F9; color: #334155; border: 1px solid #CBD5E1; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 50px;">
                                    {{ $regla->gradoDestino->nombre_grado ?? ($regla->gradoDestino->numero_grado . '° Año') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Fila 2: Tipo de Conversión y Estado -->
                    <div class="col-md-6 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">TIPO DE CONVERSIÓN</label>
                        <div>
                            @if($regla->tipo_regla === 'directa')
                                <span class="badge" style="background-color: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-check-circle me-1" style="font-size: 0.72rem; color: #16A34A;"></i> Homologación Directa
                                </span>
                            @elseif($regla->tipo_regla === 'promedio')
                                <span class="badge" style="background-color: #F3E8FF; color: #6B21A8; border: 1px solid #E9D5FF; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-calculator me-1" style="font-size: 0.72rem; color: #7C3AED;"></i> Promedio de Materias
                                </span>
                            @elseif($regla->tipo_regla === 'exonerada')
                                <span class="badge" style="background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-ban me-1" style="font-size: 0.72rem; color: #D97706;"></i> Exonerada (EX)
                                </span>
                            @else
                                <span class="badge" style="background-color: #F1F5F9; color: #334155; border: 1px solid #E2E8F0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-minus-circle me-1" style="font-size: 0.72rem; color: #64748B;"></i> No se toma en cuenta
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">ESTADO</label>
                        <div>
                            @if($regla->status)
                                <span class="badge" style="background-color: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-circle me-1" style="font-size: 0.5rem; vertical-align: middle; color: #10B981;"></i> Activa
                                </span>
                            @else
                                <span class="badge" style="background-color: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-circle me-1" style="font-size: 0.5rem; vertical-align: middle; color: #EF4444;"></i> Inactiva
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Fila 3: Asignaturas de Origen (Ancho completo con pastillas verticales) -->
                    <div class="col-12 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 6px;">ASIGNATURAS DE ORIGEN (APORTAN)</label>
                        @if($regla->origenes->isEmpty())
                            <div class="text-muted font-italic" style="font-size: 13px;">
                                No requiere asignaturas de origen (asignatura exonerada o no contemplada).
                            </div>
                        @else
                            <div class="d-flex flex-column gap-2">
                                @foreach($regla->origenes as $idx => $origen)
                                    <div class="d-inline-flex align-items-center gap-2 px-3 py-2" style="background-color: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 50px; font-size: 12px; color: #1E293B; width: fit-content; max-width: 100%;">
                                        <span class="badge" style="background-color: #E2E8F0; color: #334155; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 50px;">#{{ $idx + 1 }}</span>
                                        <span class="fw-semibold">{{ $origen->areaOrigen->nombre_area_formacion ?? 'N/A' }}</span>
                                        <span class="badge" style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #BFDBFE; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 50px;">
                                            {{ $origen->gradoOrigen->nombre_grado ?? '' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Fila 4: Cita Oficial en Certificación (Ancho completo como texto normal) -->
                    <div class="col-12 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">CITA OFICIAL EN CERTIFICACIÓN</label>
                        <div style="font-size: 14px; font-weight: 500; color: #1E293B; line-height: 1.4;">
                            {{ $regla->observacion ?: 'Sin observación adicional registrada.' }}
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
