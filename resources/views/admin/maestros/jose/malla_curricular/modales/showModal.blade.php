<div class="modal fade" id="modalVerMalla{{ $malla->id }}" tabindex="-1" aria-labelledby="modalVerMallaLabel{{ $malla->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 620px;">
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
                        <h5 class="modal-title m-0 fw-bold" id="modalVerMallaLabel{{ $malla->id }}"
                            style="color: #1E293B; font-size: 1.05rem;">
                            Detalle Curricular
                        </h5>
                        <p class="text-muted m-0" style="font-size: 0.8rem;">Código oficial: {{ $malla->codigo }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Cuerpo del modal: Ficha Técnica Compacta -->
            <div class="modal-body p-4" style="background-color: #FFFFFF;">
                <div class="row g-3">
                    <!-- Fila 1: Plan de Estudio y Nivel Académico -->
                    <div class="col-md-6">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">PLAN DE ESTUDIO</label>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge" style="background-color: #EFF6FF; color: #1E3A8A; border: 1px solid #DBEAFE; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                # {{ $malla->pensum->codigo ?? '31059' }}
                            </span>
                            <span style="font-size: 14px; font-weight: 600; color: #1E293B;">
                                {{ $malla->pensum->nombre ?? 'Plan Oficial' }}
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">NIVEL ACADÉMICO</label>
                        <div style="font-size: 14px; font-weight: 600; color: #1E293B; padding-top: 2px;">
                            {{ $malla->grado ? ($malla->grado->nombre_grado ?? ($malla->grado->numero_grado . '° Año')) : 'No definido' }}
                        </div>
                    </div>

                    <!-- Fila 2: Asignatura (Ancho completo) -->
                    <div class="col-md-12 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">ASIGNATURA (ÁREA DE FORMACIÓN)</label>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span style="font-size: 16px; font-weight: 700; color: #1E293B;">
                                {{ $malla->area_formacion->nombre_area_formacion ?? 'N/A' }}
                            </span>
                            @if(!empty($malla->area_formacion->siglas))
                                <span class="badge" style="background-color: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    {{ $malla->area_formacion->siglas }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Fila 3: Carga Horaria y Escala de Evaluación -->
                    <div class="col-md-6 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">CARGA HORARIA</label>
                        <div style="font-size: 14px; font-weight: 600; color: #1E293B;">
                            <i class="fas fa-clock me-1" style="color: #4A6FC1;"></i>
                            {{ $malla->horas ? $malla->horas . ' horas / semana' : 'No definida' }}
                        </div>
                    </div>
                    <div class="col-md-6 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">ESCALA DE EVALUACIÓN</label>
                        <div>
                            @if($malla->escala === 'literal')
                                <span class="badge" style="background-color: #FDF2F8; color: #BE185D; border: 1px solid #FBCFE8; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-font me-1"></i> Literal (A a E)
                                </span>
                            @else
                                <span class="badge" style="background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px;">
                                    <i class="fas fa-hashtag me-1"></i> Numérica (1 a 20 pts)
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Fila 4: Nota Aprobatoria, Orden y Componente Curricular -->
                    <div class="col-md-4 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">NOTA APROBATORIA</label>
                        <div style="font-size: 14px; font-weight: 700; color: #059669;">
                            @if($malla->escala === 'literal')
                                C (Literal)
                            @else
                                {{ number_format($malla->nota_aprobatoria, 2) }} pts
                            @endif
                        </div>
                    </div>
                    <div class="col-md-3 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">ORDEN BOLETÍN</label>
                        <div style="font-size: 14px; font-weight: 600; color: #1E293B;">
                            N° {{ $malla->orden }}
                        </div>
                    </div>
                    <div class="col-md-5 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">COMPONENTE CURRICULAR</label>
                        <div style="font-size: 14px; font-weight: 600; color: #1E293B;">
                            {{ $malla->componente ?: 'Formación General' }}
                        </div>
                    </div>

                    <!-- Fila 5: Estado y Ventana de Edición -->
                    <div class="col-md-6 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">ESTADO</label>
                        <div>
                            @if($malla->status)
                                <span class="badge" style="background-color: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; gap: 6px;">
                                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background-color: #10B981;"></span> Activa en la Malla
                                </span>
                            @else
                                <span class="badge" style="background-color: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; gap: 6px;">
                                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background-color: #EF4444;"></span> Inactiva
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6 pt-2" style="border-top: 1px solid #F1F5F9;">
                        <label class="d-block text-uppercase" style="font-size: 11px; font-weight: 600; color: #64748B; letter-spacing: 0.5px; margin-bottom: 4px;">EDICIÓN (5 DÍAS HÁBILES)</label>
                        <div>
                            @if($malla->puedeEditarse())
                                <span class="badge" style="background-color: #EFF6FF; color: #1E40AF; border: 1px solid #BFDBFE; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 50px;">
                                    <i class="fas fa-edit me-1"></i> Editable hasta {{ $malla->fechaLimiteEdicion()?->format('d/m/Y H:i') }}
                                </span>
                            @else
                                <span class="badge" style="background-color: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 50px;">
                                    <i class="fas fa-lock me-1"></i> Solo lectura (Plazo vencido)
                                </span>
                            @endif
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
