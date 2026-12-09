<?php

namespace App\Http\Requests;

use App\Models\AlertaRendimiento;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AtenderAlertaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var AlertaRendimiento $alerta */
            $alerta = $this->route('alertaRendimiento');
            $alerta->loadMissing('evaluacion.corte.lapso');

            $anioId = AnioEscolarSeleccionado::id();
            if ($anioId && (int) $alerta->evaluacion?->corte?->lapso?->anio_escolar_id !== $anioId) {
                $validator->errors()->add('alerta', 'Esta alerta no corresponde al año escolar seleccionado.');
                return;
            }

            if ($alerta->atendida) {
                $validator->errors()->add('alerta', 'Esta alerta ya fue atendida.');
            }
        });
    }
}
