@php
    $usarOld = old('_modal') === $idModal;
    $valor = fn ($campo, $actual) => $usarOld ? old($campo, $actual) : $actual;
    $error = fn ($campo) => $usarOld ? $errors->first($campo) : null;
    $fechaDefecto = $evaluacion?->fecha_evaluacion?->format('Y-m-d')
        ?? $corteSeleccionado?->fecha_inicio?->format('Y-m-d')
        ?? $corteSeleccionado?->lapso?->fecha_inicio?->format('Y-m-d');
    $ponderacionDefecto = $evaluacion
        ? rtrim(rtrim(number_format((float) $evaluacion->ponderacion, 2, '.', ''), '0'), '.')
        : ($restante > 0 ? rtrim(rtrim(number_format($restante, 2, '.', ''), '0'), '.') : '');
@endphp

<input type="hidden" name="_modal" value="{{ $idModal }}">
<input type="hidden" name="carga_academica_id" value="{{ $cargaSeleccionada->id }}">
<input type="hidden" name="corte_id" value="{{ $corteSeleccionado->id }}">

<div class="row">
    <div class="col-md-8 form-group-modern">
        <label for="{{ $idModal }}_nombre" class="form-label-modern">Nombre de la evaluación</label>
        <input type="text" class="form-control-modern" id="{{ $idModal }}_nombre" name="nombre" maxlength="120"
            placeholder="Ej.: Examen parcial 1, Taller práctico..."
            value="{{ $valor('nombre', $evaluacion?->nombre ?? '') }}" required>
        @if ($error('nombre')) <small class="mensaje-error">{{ $error('nombre') }}</small> @endif
    </div>
    <div class="col-md-4 form-group-modern">
        <label for="{{ $idModal }}_ponderacion" class="form-label-modern">Ponderación (pts)</label>
        <input type="number" class="form-control-modern" id="{{ $idModal }}_ponderacion" name="ponderacion"
            min="0.01" max="20" step="0.01"
            value="{{ $valor('ponderacion', $ponderacionDefecto) }}" required>
        @if ($error('ponderacion')) <small class="mensaje-error">{{ $error('ponderacion') }}</small> @endif
    </div>
</div>

<div class="form-group-modern">
    <label for="{{ $idModal }}_fecha_evaluacion" class="form-label-modern">Fecha de la evaluación</label>
    <input type="date" class="form-control-modern" id="{{ $idModal }}_fecha_evaluacion" name="fecha_evaluacion"
        value="{{ $valor('fecha_evaluacion', $fechaDefecto) }}" required>
    @if ($error('fecha_evaluacion')) <small class="mensaje-error">{{ $error('fecha_evaluacion') }}</small> @endif
</div>

<div class="form-group-modern">
    <label for="{{ $idModal }}_descripcion" class="form-label-modern">Descripción <span class="text-muted">(opcional)</span></label>
    <textarea class="form-control-modern" id="{{ $idModal }}_descripcion" name="descripcion" rows="2" maxlength="1000"
        placeholder="Contenidos o criterios a evaluar...">{{ $valor('descripcion', $evaluacion?->descripcion ?? '') }}</textarea>
    @if ($error('descripcion')) <small class="mensaje-error">{{ $error('descripcion') }}</small> @endif
</div>
