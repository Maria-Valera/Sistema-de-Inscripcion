<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResultadoAnualProcesarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('resultado_anual.gestionar');
    }

    public function rules(): array
    {
        return [
            'seccion_id' => ['required', 'integer', 'exists:seccions,id'],
        ];
    }
}
