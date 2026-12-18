<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExoneracionValidarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('exoneracions.gestionar');
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:validada,rechazada'],
            'observacion_validacion' => ['nullable', 'string', 'max:500'],
        ];
    }
}
