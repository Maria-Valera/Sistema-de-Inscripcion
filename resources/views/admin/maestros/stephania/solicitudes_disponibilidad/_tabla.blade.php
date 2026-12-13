<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Docente</th>
                <th class="text-center">Total Solicitudes</th>
                <th class="text-center" style="width: 190px;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($docentes as $docente)
                @php
                    $persona = $docente->persona;
                    $nombreDocente = $persona
                        ? trim(($persona->primer_apellido ?? '') . ' ' . ($persona->primer_nombre ?? ''))
                        : 'Docente #' . $docente->id;
                    $numDoc = trim((string) ($persona?->numero_documento ?? ''));
                    $tipoDoc = trim((string) ($persona?->tipoDocumento?->nombre ?? 'V'));
                    if ($numDoc !== '' && preg_match('/^[VEJPG]-/i', $numDoc)) {
                        $cedulaFormateada = $numDoc;
                    } elseif ($numDoc !== '') {
                        $cedulaFormateada = ($tipoDoc !== '' ? $tipoDoc . '-' : '') . $numDoc;
                    } else {
                        $cedulaFormateada = 'S/D';
                    }
                    $totalSolicitudes = $docente->noDisponibilidades->count();
                @endphp
                <tr>
                    <td>
                        <div class="fw-semibold text-dark">{{ $nombreDocente }}</div>
                        <small class="text-muted">{{ $cedulaFormateada }}</small>
                    </td>
                    <td class="text-center">
                        <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-1 fw-semibold">
                            {{ $totalSolicitudes }} solicitud(es)
                        </span>
                    </td>
                    <td class="text-center">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary fw-semibold px-3"
                                style="border-radius: 8px;"
                                data-bs-toggle="modal"
                                data-bs-target="#modalDocente{{ $docente->id }}">
                            <i class="fas fa-eye me-1"></i> Ver Solicitudes
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-2x mb-3 d-block"></i>
                        No hay docentes con solicitudes de disponibilidad para el filtro seleccionado.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($docentes->hasPages())
    <div class="p-3 border-top">
        {{ $docentes->links() }}
    </div>
@endif

{{-- Modales de Detalle por Docente --}}
@foreach ($docentes as $docente)
    @php
        $persona = $docente->persona;
        $nombreDocente = $persona
            ? trim(($persona->primer_apellido ?? '') . ' ' . ($persona->primer_nombre ?? ''))
            : 'Docente #' . $docente->id;
    @endphp
    <div class="modal fade" id="modalDocente{{ $docente->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content modal-modern shadow-lg" style="border: none !important; border-radius: 14px !important; overflow: hidden !important;">
                <div class="modal-header d-flex align-items-center justify-content-between p-3 px-4"
                     style="background: linear-gradient(135deg, #4A6FC1 0%, #3B5BA5 100%) !important; color: #FFFFFF !important; border-bottom: none !important;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-inline-flex align-items-center justify-content-center"
                             style="width: 40px; height: 40px; border-radius: 10px; background: rgba(255,255,255,0.2); color: #FFFFFF;">
                            <i class="fas fa-user-clock"></i>
                        </div>
                        <div>
                            <h5 class="modal-title m-0 fw-bold text-white" style="font-size: 1.08rem;">
                                Solicitudes de {{ $nombreDocente }}
                            </h5>
                            <p class="m-0 text-white-50" style="font-size: 0.8rem;">
                                {{ $docente->noDisponibilidades->count() }} bloque(s) en el filtro actual
                            </p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-0" style="background-color: #FFFFFF !important;">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">Día</th>
                                    <th class="text-center">Bloque</th>
                                    <th>Tipo</th>
                                    <th>Motivo</th>
                                    <th class="text-center">Estado</th>
                                    <th class="text-center" style="width: 120px;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($docente->noDisponibilidades as $solicitud)
                                    @php
                                        $diaLabel = $solicitud->dia instanceof \App\Enums\Dia
                                            ? $solicitud->dia->label()
                                            : (\App\Enums\Dia::tryFrom((int) $solicitud->dia)?->label() ?? "Día {$solicitud->dia}");
                                        $badgeEstado = match ($solicitud->estado) {
                                            'aprobada' => 'bg-success bg-opacity-10 text-success',
                                            'rechazada' => 'bg-danger bg-opacity-10 text-danger',
                                            default => 'bg-warning bg-opacity-10 text-warning',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="text-center fw-semibold">{{ $diaLabel }}</td>
                                        <td class="text-center">Bloque {{ $solicitud->bloque }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                {{ $solicitud->tipo === 'no_preferente' ? 'No preferente' : 'Prohibido' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-truncate d-inline-block text-muted align-middle"
                                                  style="max-width: 220px;"
                                                  title="{{ $solicitud->motivo }}">
                                                {{ $solicitud->motivo ?: 'Sin motivo' }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge rounded-pill {{ $badgeEstado }} px-3 py-1 fw-semibold">
                                                {{ ucfirst($solicitud->estado) }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex gap-1 justify-content-center">
                                                @if ($solicitud->estado !== 'aprobada')
                                                    <form method="POST"
                                                          action="{{ route('admin.solicitudes-disponibilidad.aprobar', $solicitud->id) }}"
                                                          class="form-accion-solicitud">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Aprobar" style="border-radius: 6px;">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                                @if ($solicitud->estado !== 'rechazada')
                                                    <form method="POST"
                                                          action="{{ route('admin.solicitudes-disponibilidad.rechazar', $solicitud->id) }}"
                                                          class="form-accion-solicitud">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Rechazar" style="border-radius: 6px;">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-end px-4 py-3" style="background-color: #F8FAFC !important; border-top: 1px solid #E2E8F0 !important;">
                    <button type="button" class="btn btn-light border px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px; color: #475569;">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endforeach
