<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExoneracionStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('exoneracions.gestionar');
    }

    public function rules(): array
    {
        return [
            'inscripcion_id' => ['required', 'integer', 'exists:inscripcions,id'],
            'lapso_id' => ['required', 'integer', 'exists:lapsos,id'],
            'area_formacion_id' => ['nullable', 'integer', 'exists:area_formacions,id'],
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
            'documento_soporte' => ['nullable', 'string', 'max:255'],
        ];
    }
}
