@php
    $pVer = $fila['inscripcion']?->alumno?->persona;
    $nomVer = trim(($pVer?->primer_apellido ?? '') . ' ' . ($pVer?->primer_nombre ?? ''));
    $cedVer = $pVer?->numero_documento ?? '—';
    $cursaVer = trim(($fila['inscripcion']?->grado?->nombre_grado ?? '') . ' ' . ($fila['inscripcion']?->seccion?->nombre ?? ''));
    $origenVer = $fila['grado_origen']?->nombre_grado ?? 'Año anterior';
    $momAprobVer = $fila['momento_aprobacion'] ?? null;
    $esAprobVer = $fila['estado'] === \App\Models\NotaMateriaPendiente::ESTADO_APROBADA;
@endphp

<div class="modal fade" id="verPendiente{{ $idx }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-modern">
            <div class="modal-header-view">
                <div class="modal-icon-view"><i class="fas fa-book-medical"></i></div>
                <h5 class="modal-title-view">Detalle de Materia Pendiente (Solo consulta)</h5>
                <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-view">
                <div class="p-3 mb-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="row g-2">
                        <div class="col-md-5">
                            <span class="small text-muted d-block">Estudiante</span>
                            <strong>{{ $nomVer }}</strong>
                            <span class="small text-muted d-block">C.I.: {{ $cedVer }} · Cursa {{ $cursaVer ?: '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="small text-muted d-block">Área pendiente</span>
                            <strong>{{ $fila['area']?->nombre_area_formacion ?? '—' }}</strong>
                            <span class="small text-muted d-block">Origen: {{ $origenVer }}</span>
                        </div>
                        <div class="col-md-3 text-md-end">
                            <span class="small text-muted d-block">Situación final</span>
                            @if ($esAprobVer)
                                <span class="badge bg-success">Promovida</span>
                            @else
                                <span class="badge bg-danger">Reprobada (Repite año)</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    @for ($m = 1; $m <= $maxMomentos; $m++)
                        @php
                            $regVer = $fila['momentos'][$m] ?? null;
                            $esAstVer = $momAprobVer !== null && $m > $momAprobVer;
                        @endphp
                        <div class="col-md-3 col-6">
                            <div class="p-2 text-center rounded" style="border: 1px solid #e2e8f0;">
                                <div class="small text-muted">{{ $m }}° Momento ({{ $calendarioMomentos[$m]['abreviado'] }})</div>
                                <div class="mt-1">
                                    @if ($esAstVer)
                                        <span class="nota-pill nota-asterisco">*</span>
                                    @elseif ($regVer)
                                        <span class="nota-pill {{ $regVer->nota >= $notaAprobatoria ? 'nota-ok' : 'nota-baja' }}">
                                            {{ str_pad((string) $regVer->nota, 2, '0', STR_PAD_LEFT) }}
                                        </span>
                                    @else
                                        <span class="nota-vacia">—</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endfor
                </div>

                @if (! empty($fila['observacion']))
                    <div class="p-2 px-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <span class="small fw-bold text-muted d-block">Observación registrada</span>
                        <span>{{ $fila['observacion'] }}</span>
                    </div>
                @endif
            </div>
            <div class="modal-footer-view">
                <div class="footer-buttons">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
