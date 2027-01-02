@php
    $procesoCierreActivo = \App\Models\ProcesoCierreLapso::activoActual(\App\Support\AnioEscolarSeleccionado::id());
@endphp
@if ($procesoCierreActivo)
    <div class="alert alert-danger alert-fluida mb-3" role="alert" style="border-left: 5px solid #dc2626;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100">
            <div>
                <i class="fas fa-sync fa-spin me-2"></i>
                <strong>MODO SOLO CONSULTA ACTIVO:</strong>
                El servidor está ejecutando el cierre de <strong>{{ $procesoCierreActivo->lapso?->nombre ?? 'un lapso' }}</strong>
                (<strong>{{ number_format((float) $procesoCierreActivo->porcentaje, 0) }}%</strong> · {{ $procesoCierreActivo->mensaje_actual }}).
                <div class="small mt-1">
                    Durante este proceso el sistema permanece en modo solo consulta para todos los usuarios. Los módulos de carga y edición de notas se rehabilitarán automáticamente al finalizar.
                </div>
            </div>
            @if ($procesoCierreActivo->lapso_id && auth()->user()?->can('cierre_lapso.ver'))
                <a href="{{ route('admin.cierre_lapso.index', $procesoCierreActivo->lapso_id) }}" class="btn btn-sm btn-danger text-white fw-bold">
                    <i class="fas fa-chart-line me-1"></i> Ver progreso
                </a>
            @endif
        </div>
    </div>
@endif
