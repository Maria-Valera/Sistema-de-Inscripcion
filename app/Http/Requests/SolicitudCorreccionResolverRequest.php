<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SolicitudCorreccionResolverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('solicitud_correccions.resolver');
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:aprobada,rechazada'],
            'comentario_resolucion' => ['nullable', 'string', 'max:500'],
        ];
    }
}
