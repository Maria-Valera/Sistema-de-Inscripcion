<?php

namespace App\Http\Requests;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Lapso;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CerrarLapsoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanda' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Lapso $lapso */
            $lapso = $this->route('lapso');

            $anioId = AnioEscolarSeleccionado::id();
            if ($anioId && (int) $lapso->anio_escolar_id !== $anioId) {
                $validator->errors()->add('lapso', 'El lapso no pertenece al año escolar seleccionado.');
                return;
            }

            if ($lapso->estado !== EstadoLapso::Abierto) {
                $validator->errors()->add('lapso', 'Solo se puede cerrar un lapso que esté en estado Abierto.');
                return;
            }

            if (! ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->exists()) {
                $validator->errors()->add('lapso', 'El año escolar no tiene configuración de evaluación.');
                return;
            }

            $totalCortes = $lapso->cortes()->count();
            if ($totalCortes === 0) {
                $validator->errors()->add('lapso', 'El lapso no tiene cortes registrados.');
                return;
            }

            $cortesPendientes = $lapso->cortes()->where('estado', '!=', EstadoCorte::Cerrado->value)->count();
            if ($cortesPendientes > 0) {
                $validator->errors()->add('lapso', 'No se puede cerrar el lapso mientras existan cortes abiertos o planificados.');
            }
        });
    }
}
