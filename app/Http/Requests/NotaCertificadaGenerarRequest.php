<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NotaCertificadaGenerarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('nota_certificadas.gestionar');
    }

    public function rules(): array
    {
        return [
            'inscripcion_id' => ['required', 'integer', 'exists:inscripcions,id'],
            'pensum_destino_id' => ['required', 'integer', 'exists:pensums,id'],
            'pensum_origen_id' => ['nullable', 'integer', 'exists:pensums,id'],
        ];
    }
}
