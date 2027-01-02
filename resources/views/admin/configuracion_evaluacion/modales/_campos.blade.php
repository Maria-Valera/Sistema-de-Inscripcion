{{--
    Campos del formulario de M3. Lo usan el modal de crear y el de editar.
    Recibe: $config (ConfiguracionEvaluacion o null) y $prefijo (para que los id no se repitan).
--}}
@php
    $valor = fn ($campo, $porDefecto) => old($campo, $config?->{$campo} ?? $porDefecto);
    $reglaActual = old('regla_redondeo', $config?->regla_redondeo?->value ?? 'half_up');
@endphp

<div class="row">
    <div class="col-md-4 form-group-modern">
        <label for="{{ $prefijo }}_nota_minima" class="form-label-modern">Nota mínima</label>
        <input type="number" class="form-control-modern" id="{{ $prefijo }}_nota_minima" name="nota_minima"
            min="0" max="99" value="{{ $valor('nota_minima', 1) }}" required>
    </div>
    <div class="col-md-4 form-group-modern">
        <label for="{{ $prefijo }}_nota_maxima" class="form-label-modern">Nota máxima</label>
        <input type="number" class="form-control-modern" id="{{ $prefijo }}_nota_maxima" name="nota_maxima"
            min="1" max="100" value="{{ $valor('nota_maxima', 20) }}" required>
    </div>
    <div class="col-md-4 form-group-modern">
        <label for="{{ $prefijo }}_nota_aprobatoria" class="form-label-modern">Aprueba con</label>
        <input type="number" class="form-control-modern" id="{{ $prefijo }}_nota_aprobatoria" name="nota_aprobatoria"
            min="1" max="99" value="{{ $valor('nota_aprobatoria', 10) }}" required>
    </div>
</div>

<div class="row">
    <div class="col-md-12 form-group-modern">
        <label for="{{ $prefijo }}_regla_redondeo" class="form-label-modern">Redondeo de la nota definitiva</label>
        <select class="form-control-modern" id="{{ $prefijo }}_regla_redondeo" name="regla_redondeo" required>
            @foreach (\App\Enums\ReglaRedondeo::cases() as $regla)
                <option value="{{ $regla->value }}" @selected($reglaActual === $regla->value)>
                    {{ $regla->label() }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-6 form-group-modern">
        <label for="{{ $prefijo }}_porcentaje_alerta_reprobados" class="form-label-modern">Alerta de reprobados (%)</label>
        <input type="number" class="form-control-modern" id="{{ $prefijo }}_porcentaje_alerta_reprobados"
            name="porcentaje_alerta_reprobados" min="0" max="100" step="0.01"
            value="{{ $valor('porcentaje_alerta_reprobados', 30) }}" required>
        <small class="text-muted">Umbral para generar alerta de rendimiento.</small>
    </div>
    <div class="col-md-6 form-group-modern">
        <label for="{{ $prefijo }}_porcentaje_max_inasistencias" class="form-label-modern">Aplazado por inasistencias (%)</label>
        <input type="number" class="form-control-modern" id="{{ $prefijo }}_porcentaje_max_inasistencias"
            name="porcentaje_max_inasistencias" min="0" max="100" step="0.01"
            value="{{ $valor('porcentaje_max_inasistencias', 70) }}" required>
        <small class="text-muted">Si el estudiante alcanza este % de inasistencias en un lapso, queda Aplazado.</small>
    </div>
</div>

<div class="form-group-modern">
    <label for="{{ $prefijo }}_max_lapsos" class="form-label-modern">Máximo de lapsos del año</label>
    <input type="number" class="form-control-modern" id="{{ $prefijo }}_max_lapsos" name="max_lapsos"
        min="1" max="6" value="{{ $valor('max_lapsos', 3) }}" required>
    <small class="text-muted">Es el límite: los lapsos y sus fechas se crean en el maestro de Lapsos.</small>
</div>

<div class="row">
    <div class="col-md-6 form-group-modern">
        <label for="{{ $prefijo }}_momentos_quedada" class="form-label-modern">Momentos para áreas quedadas</label>
        <input type="number" class="form-control-modern" id="{{ $prefijo }}_momentos_quedada" name="momentos_quedada"
            min="1" max="6" value="{{ $valor('momentos_quedada', 4) }}" required>
    </div>
    <div class="col-md-6 form-group-modern">
        <label for="{{ $prefijo }}_max_areas_pendientes" class="form-label-modern">Máximo de áreas pendientes</label>
        <input type="number" class="form-control-modern" id="{{ $prefijo }}_max_areas_pendientes" name="max_areas_pendientes"
            min="0" max="5" value="{{ $valor('max_areas_pendientes', 2) }}" required>
    </div>
</div>


<hr class="my-3">
<div class="mb-2">
    <strong class="d-block" style="font-size: 0.9rem; color: #1E293B;">
        <i class="far fa-calendar-alt me-1 text-primary"></i> Mes de habilitación de los Momentos Pedagógicos (Materia Pendiente)
    </strong>
    <small class="text-muted">Cada momento se habilita automáticamente del día 1 al último día del mes seleccionado.</small>
</div>

<div class="row">
    @foreach ([1 => ['1° Momento', 11], 2 => ['2° Momento', 1], 3 => ['3° Momento', 2], 4 => ['4° Momento', 7]] as $num => [$etiqueta, $mesDefecto])
        @php
            $campoMes = "mes_momento_{$num}";
            $mesSeleccionado = (int) $valor($campoMes, $mesDefecto);
        @endphp
        <div class="col-md-3 col-6 form-group-modern">
            <label for="{{ $prefijo }}_{{ $campoMes }}" class="form-label-modern">{{ $etiqueta }}</label>
            <select class="form-control-modern" id="{{ $prefijo }}_{{ $campoMes }}" name="{{ $campoMes }}" required>
                @foreach (\App\Models\ConfiguracionEvaluacion::MESES as $numMes => $nombreMes)
                    <option value="{{ $numMes }}" @selected($mesSeleccionado === $numMes)>
                        {{ $nombreMes }}
                    </option>
                @endforeach
            </select>
        </div>
    @endforeach
</div>
