{{-- Indicador de pasos del asistente limpio y moderno. Recibe $pasoActual (1 = año escolar, 2 = lapso 1, 3 = calendario). --}}
@php
    $pasos = [
        1 => 'Año escolar',
        2 => 'Lapso 1',
        3 => 'Calendario académico'
    ];
@endphp

<div class="stepper-clean-wrapper">
    <div class="stepper-clean">
        @foreach ($pasos as $numero => $texto)
            @php
                $esCompletado = $numero < $pasoActual;
                $esActual = $numero === $pasoActual;
                $esPendiente = $numero > $pasoActual;
            @endphp

            <div class="stepper-item {{ $esCompletado ? 'completed' : ($esActual ? 'active' : 'pending') }}">
                <div class="stepper-circle">
                    @if ($esCompletado)
                        <i class="fas fa-check"></i>
                    @else
                        {{ $numero }}
                    @endif
                </div>
                <div class="stepper-label">
                    <span class="stepper-step-num">Paso {{ $numero }}</span>
                    <span class="stepper-step-title">{{ $texto }}</span>
                </div>
            </div>

            @if (!$loop->last)
                <div class="stepper-divider {{ $esCompletado ? 'completed' : '' }}"></div>
            @endif
        @endforeach
    </div>
</div>
