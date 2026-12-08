<div class="modal fade" id="historialNota{{ $inscripcion->id }}" tabindex="-1"
    aria-labelledby="historialNotaLabel{{ $inscripcion->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern">
            <div class="modal-header-create">
                <div class="modal-icon-create"><i class="fas fa-history"></i></div>
                <h5 class="modal-title-create" id="historialNotaLabel{{ $inscripcion->id }}">
                    Historial de cambios · {{ $nombreCompleto }}
                </h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-create" style="overflow-y: auto;">
                @if ($calificacion && $calificacion->historiales->isNotEmpty())
                    <div class="table-wrapper">
                        <table class="table-modern">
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
                                @foreach ($calificacion->historiales as $h)
                                    <tr>
                                        <td>{{ $h->created_at?->format('d/m/Y H:i') }}</td>
                                        <td>{{ $h->accion->label() }}</td>
                                        <td style="text-align: center">
                                            {{ $h->nota_anterior !== null ? rtrim(rtrim(number_format((float) $h->nota_anterior, 2, '.', ''), '0'), '.') : '—' }}
                                        </td>
                                        <td style="text-align: center">
                                            <strong>{{ $h->nota_nueva !== null ? rtrim(rtrim(number_format((float) $h->nota_nueva, 2, '.', ''), '0'), '.') : '—' }}</strong>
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
