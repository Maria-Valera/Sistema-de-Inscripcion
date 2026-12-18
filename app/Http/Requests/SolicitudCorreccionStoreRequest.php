<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SolicitudCorreccionStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('solicitud_correccions.solicitar')
            || $this->user()?->can('solicitud_correccions.resolver');
    }

    public function rules(): array
    {
        return [
            'calificacion_id' => ['nullable', 'integer', 'exists:calificacions,id'],
            'corte_nota_id' => ['nullable', 'integer', 'exists:corte_notas,id'],
            'nota_nueva' => ['nullable', 'integer', 'min:1', 'max:20'],
            'literal_nueva' => ['nullable', 'string', 'in:A,B,C,D,E,a,b,c,d,e'],
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $hasCal = filled($this->input('calificacion_id'));
            $hasCorte = filled($this->input('corte_nota_id'));

            if ($hasCal === $hasCorte) {
                $v->errors()->add('corte_nota_id', 'Debe seleccionar exactamente una nota de corte o una calificación de lapso.');
            }

            if (! filled($this->input('nota_nueva')) && ! filled($this->input('literal_nueva'))) {
                $v->errors()->add('nota_nueva', 'Debe indicar la nueva nota numérica o el nuevo literal.');
            }
        });
    }
}
