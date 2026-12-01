<div class="modal fade" id="modalVerMalla{{ $malla->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content modal-modern shadow-lg border-0" style="border-radius: 16px; overflow: hidden; max-height: 90vh;">

            {{-- Cabecera --}}
            <div class="modal-header-show py-3 px-4 d-flex align-items-center" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); border-bottom: none; flex-shrink: 0;">
                <div class="modal-icon-show" style="width: 40px; height: 40px; min-width: 40px; border-radius: 10px; background: rgba(255, 255, 255, 0.2); color: #ffffff; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; margin: 0;">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="ml-3 me-auto">
                    <h5 class="modal-title-show mb-0" style="font-size: 1.15rem; font-weight: 700; color: #ffffff;">Detalle Curricular</h5>
                    <small class="text-white-50" style="font-size: 0.8rem;">Código: {{ $malla->codigo }}</small>
                </div>
                <button type="button" class="btn-close-modal text-white ml-auto" data-bs-dismiss="modal" aria-label="Cerrar" style="background: transparent; border: none; font-size: 1.1rem; opacity: 0.8;">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body-show p-4" style="max-height: calc(85vh - 140px); overflow-y: auto;">
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-graduation-cap mr-2 me-2 text-primary"></i> Plan de Estudio:</span>
                        <span class="font-weight-bold fw-bold badge badge-primary px-3 py-1">
                            {{ $malla->pensum->codigo ?? '31059' }} - {{ $malla->pensum->nombre ?? 'Plan General' }}
                        </span>
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-user-graduate mr-2 me-2 text-primary"></i> Grado / Año:</span>
                        <span class="font-weight-bold fw-bold text-dark">{{ $malla->grado ? ($malla->grado->nombre_grado ?? ($malla->grado->numero_grado . '° Año')) : 'No definido' }}</span>
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-book mr-2 me-2 text-primary"></i> Asignatura:</span>
                        <div class="text-end text-right">
                            <span class="font-weight-bold fw-bold text-dark d-block">{{ $malla->area_formacion->nombre_area_formacion ?? '' }}</span>
                            <small class="text-muted">Siglas: {{ $malla->area_formacion->siglas ?? 'N/A' }}</small>
                        </div>
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-clock mr-2 me-2 text-primary"></i> Carga Horaria:</span>
                        <span class="font-weight-bold fw-bold text-dark">{{ $malla->horas ? $malla->horas . ' horas/semana' : 'No definida' }}</span>
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-sort-numeric-up mr-2 me-2 text-primary"></i> Escala de Evaluación:</span>
                        @if($malla->escala === 'literal')
                            <span class="badge badge-info px-2 py-1"><i class="fas fa-font mr-1"></i> Literal (A - E)</span>
                        @else
                            <span class="badge badge-secondary px-2 py-1"><i class="fas fa-hashtag mr-1"></i> Numérica (1 - 20)</span>
                        @endif
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-check-circle mr-2 me-2 text-primary"></i> Nota Aprobatoria:</span>
                        @if($malla->escala === 'literal')
                            <span class="font-weight-bold fw-bold text-success">C (Literal)</span>
                        @else
                            <span class="font-weight-bold fw-bold text-success">{{ number_format($malla->nota_aprobatoria, 2) }} pts</span>
                        @endif
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-tag mr-2 me-2 text-primary"></i> Componente:</span>
                        <span class="text-dark">{{ $malla->componente ?: 'Formación General' }}</span>
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-sort-amount-down mr-2 me-2 text-primary"></i> Posición en Boletín:</span>
                        <span class="badge badge-dark px-2 py-1">N° {{ $malla->orden }}</span>
                    </div>

                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                        <span class="text-muted"><i class="fas fa-toggle-on mr-2 me-2 text-primary"></i> Estado:</span>
                        @if($malla->status)
                            <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Activa</span>
                        @else
                            <span class="badge badge-danger"><i class="fas fa-times mr-1"></i> Inactiva</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="modal-footer-show py-3 px-4 d-flex justify-content-end align-items-center border-top" style="background: #f8fafc; flex-shrink: 0;">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 600;">
                    Cerrar
                </button>
            </div>

        </div>
    </div>
</div>

