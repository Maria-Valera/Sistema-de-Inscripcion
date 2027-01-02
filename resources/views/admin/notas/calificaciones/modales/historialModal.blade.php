<div class="modal fade" id="historialNota{{ $inscripcion->id }}" tabindex="-1"
    aria-labelledby="historialNotaLabel{{ $inscripcion->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern">
            <div class="modal-header-create">
                <div class="modal-icon-create"><i class="fas fa-history"></i></div>
                <h5 class="modal-title-create" id="historialNotaLabel{{ $inscripcion->id }}">
                    Historial de cambios
                </h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-create" style="overflow-y: auto;">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3 rounded"
                    style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div>
                        <span class="text-muted small d-block">Estudiante</span>
                        <strong style="color: #1e293b;">{{ $nombreCompleto }}</strong>
                    </div>
                    <span class="badge bg-light text-dark border">C.I. {{ $cedula }}</span>
                </div>

                @if ($registro && $registro->historiales->isNotEmpty())
                    <div class="table-wrapper">
                        <table class="table-modern table-ajustada">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Acción</th>
                                    <th style="text-align: center">Anterior</th>
                                    <th style="text-align: center">Nueva</th>
                                    <th>Usuario</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($registro->historiales as $h)
                                    <tr>
                                        <td>{{ $h->created_at?->copy()->timezone('America/Caracas')->format('d/m/Y H:i') }}</td>
                                        <td>{{ $h->accion->label() }}</td>
                                        <td style="text-align: center">
                                            @if ($esCualitativa)
                                                {{ $h->literal_anterior ?: '—' }}
                                            @else
                                                {{ $h->nota_anterior !== null ? (int) $h->nota_anterior : '—' }}
                                            @endif
                                        </td>
                                        <td style="text-align: center">
                                            <strong>
                                                @if ($esCualitativa)
                                                    {{ $h->literal_nueva ?: '—' }}
                                                @else
                                                    {{ $h->nota_nueva !== null ? (int) $h->nota_nueva : '—' }}
                                                @endif
                                            </strong>
                                        </td>
                                        <td>{{ $h->user?->name ?? 'Sistema' }}</td>
                                        <td>{{ $h->motivo ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted mb-0">Sin cambios registrados todavía.</p>
                @endif
            </div>
            <div class="modal-footer-create">
                <div class="footer-buttons">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
