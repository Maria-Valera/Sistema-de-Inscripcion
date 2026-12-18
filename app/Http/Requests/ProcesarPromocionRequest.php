<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcesarPromocionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'seccion_id' => ['required', 'integer', 'exists:seccions,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'seccion_id.required' => 'Debes seleccionar una sección para procesar la promoción anual.',
            'seccion_id.exists' => 'La sección seleccionada no existe.',
        ];
    }
}
