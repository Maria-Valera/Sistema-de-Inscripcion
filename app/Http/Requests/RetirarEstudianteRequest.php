<?php

namespace App\Http\Requests;

use App\Models\Inscripcion;
use Illuminate\Foundation\Http\FormRequest;

class RetirarEstudianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $inscripcionId = $this->route('inscripcion_id') ?? $this->route('inscripcion');
        $inscripcion = $inscripcionId ? Inscripcion::find($inscripcionId) : null;

        $fechaMinima = $inscripcion?->fecha_inscripcion?->toDateString()
            ?? $inscripcion?->created_at?->toDateString();

        $fechaRules = ['required', 'date'];
        if ($fechaMinima) {
            $fechaRules[] = 'after_or_equal:' . $fechaMinima;
        }

        return [
            'fecha_retiro' => $fechaRules,
            'motivo_retiro' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_retiro.required' => 'La fecha de retiro es obligatoria.',
            'fecha_retiro.date' => 'La fecha de retiro debe ser una fecha válida.',
            'fecha_retiro.after_or_equal' => 'La fecha de retiro no puede ser anterior a la fecha de inscripción.',
            'motivo_retiro.required' => 'El motivo de retiro es obligatorio.',
            'motivo_retiro.min' => 'El motivo de retiro debe tener al menos 3 caracteres.',
            'motivo_retiro.max' => 'El motivo de retiro no puede superar los 255 caracteres.',
        ];
    }
}
