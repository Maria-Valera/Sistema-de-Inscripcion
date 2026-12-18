
<div class="modal fade" id="viewModal{{ $datos->id }}" tabindex="-1" aria-labelledby="viewModalLabel{{ $datos->id }}"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern shadow-lg" style="border: 1px solid #E2E8F0 !important; border-radius: 14px !important; overflow: hidden !important;">
            <div class="modal-header d-flex align-items-center justify-content-between p-3 px-4 border-bottom" style="background-color: #FFFFFF !important; border-bottom: 1px solid #E2E8F0 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center" style="width: 42px; height: 42px; min-width: 42px; border-radius: 10px; background-color: #EFF6FF !important; color: #4A6FC1 !important; font-size: 1.15rem; flex-shrink: 0;">
                        <i class="fas fa-eye" style="color: #4A6FC1 !important;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title m-0 fw-bold" id="viewModalLabel{{ $datos->id }}" style="color: #1E293B !important; font-size: 1.15rem;">
                            Detalles del Calendario Escolar
                        </h5>
                        <p class="m-0 text-muted" style="font-size: 0.82rem;">Información general y vigencia del periodo lectivo</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.85rem; box-shadow: none;"></button>
            </div>

            
            <div class="modal-body p-4" style="background-color: #F8FAFC;">
                <div class="details-card bg-white p-3 rounded border" style="border-color: #E2E8F0 !important; border-radius: 12px !important;">

                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-id-badge"></i>
                            Número de Listado
                        </span>
                        <span class="detail-value">{{ $index + 1 }}</span>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-calendar-alt"></i>
                            Fecha de Inicio
                        </span>
                        <span class="detail-value">
                            {{ \Carbon\Carbon::parse($datos->inicio_anio_escolar)->format('d/m/Y') }}
                        </span>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-calendar-check"></i>
                            Fecha de Cierre
                        </span>
                        <span class="detail-value">
                            {{ \Carbon\Carbon::parse($datos->cierre_anio_escolar)->format('d/m/Y') }}
                        </span>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-clock"></i>
                            Duración
                        </span>
                        <span class="detail-value">
                            @php
                                $inicio = \Carbon\Carbon::parse($datos->inicio_anio_escolar);
                                $cierre = \Carbon\Carbon::parse($datos->cierre_anio_escolar);
                                $dias = $inicio->diffInDays($cierre);
                                $meses = floor($dias / 30);
                            @endphp
                            {{ $meses }} meses ({{ $dias }} días)
                        </span>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-toggle-on"></i>
                            Estado del Calendario Escolar
                        </span>
                        <span class="detail-value">
                            @if ($datos->status == 'Activo')
                                <span class="badge-sm badge-status badge-active">Activo</span>
                            @elseif ($datos->status == 'Extendido')
                                <span class="badge-sm badge-status badge-extended">Extendido</span>
                            @else
                                <span class="badge-sm badge-status badge-inactive">Inactivo</span>
                            @endif
                        </span>
                    </div>

                    <div style="border-top: 2px dashed var(--gray-200); margin: 1rem 0;"></div>

                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-calendar-plus"></i>
                            Fecha de Creación
                        </span>
                        <span class="detail-value">
                            {{ \Carbon\Carbon::parse($datos->created_at)->format('d/m/Y H:i:s') }}
                        </span>
                    </div>

                    @if ($datos->updated_at != $datos->created_at)
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="fas fa-calendar-edit"></i>
                                Última Actualización
                            </span>
                            <span class="detail-value">
                                {{ \Carbon\Carbon::parse($datos->updated_at)->format('d/m/Y H:i:s') }}
                                <small
                                    style="display: block; color: var(--gray-700); font-size: 0.8rem; margin-top: 0.25rem;">
                                    ({{ \Carbon\Carbon::parse($datos->updated_at)->diffForHumans() }})
                                </small>
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="modal-footer d-flex justify-content-end gap-2 p-3 px-4 border-top" style="background-color: #FFFFFF !important; border-top: 1px solid #E2E8F0 !important;">
                <button type="button" class="btn-secondary-modern" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
