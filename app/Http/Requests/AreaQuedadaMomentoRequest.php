<?php

namespace App\Http\Requests;

use App\Models\ProsecucionArea;
use Illuminate\Foundation\Http\FormRequest;

class AreaQuedadaMomentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('resultado_anual.gestionar');
    }

    public function rules(): array
    {
        return [
            'prosecucion_area_id' => ['required', 'integer', 'exists:prosecucion_areas,id'],
            'momento' => ['required', 'in:' . implode(',', ProsecucionArea::MOMENTOS_VALIDOS)],
            'nota_resultado' => ['required', 'integer', 'min:1', 'max:20'],
            'carga_academica_id' => ['nullable', 'integer', 'exists:cargas_academicas,id'],
        ];
    }
}
