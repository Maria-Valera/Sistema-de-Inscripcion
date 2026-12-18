<?php

namespace App\Http\Requests;

use App\Models\ConfiguracionEvaluacion;
use App\Models\Reparacion;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReparacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $anioId = AnioEscolarSeleccionado::id();
        $config = $anioId ? ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->first() : null;
        $min = (int) ($config?->nota_minima ?? 1);
        $max = (int) ($config?->nota_maxima ?? 20);

        return [
            'inscripcion_id' => ['required', 'integer', 'exists:inscripcions,id'],
            'area_formacion_id' => ['required', 'integer', 'exists:area_formacions,id'],
            'no_presento' => ['nullable', 'boolean'],
            'nota_reparacion' => ['nullable', 'integer', "min:{$min}", "max:{$max}"],
            'literal_reparacion' => ['nullable', 'string', 'max:5', Rule::in(['A', 'B', 'C', 'D', 'E', 'a', 'b', 'c', 'd', 'e'])],
            'fecha_evaluacion' => ['nullable', 'date'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'inscripcion_id.required' => 'Debes seleccionar un estudiante.',
            'area_formacion_id.required' => 'Debes seleccionar el área de formación.',
            'nota_reparacion.integer' => 'La nota de reparación debe ser un número entero.',
            'nota_reparacion.min' => 'La nota de reparación no puede ser menor que :min.',
            'nota_reparacion.max' => 'La nota de reparación no puede ser mayor que :max.',
            'literal_reparacion.in' => 'La calificación literal debe ser una letra válida (A, B, C, D o E).',
        ];
    }
}
