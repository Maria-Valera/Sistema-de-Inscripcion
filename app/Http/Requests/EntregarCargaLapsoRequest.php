<?php

namespace App\Http\Requests;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\CargaAcademica;
use App\Models\Lapso;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EntregarCargaLapsoRequest extends FormRequest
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
            /** @var Lapso $lapso */
            $lapso = $this->route('lapso');
            /** @var CargaAcademica $carga */
            $carga = $this->route('cargaAcademica');

            $anioId = AnioEscolarSeleccionado::id();
            if ($anioId && (int) $lapso->anio_escolar_id !== $anioId) {
                $validator->errors()->add('lapso', 'El lapso no pertenece al año escolar seleccionado.');
                return;
            }

            if ($lapso->estado !== EstadoLapso::Abierto) {
                $validator->errors()->add('lapso', 'Solo se pueden entregar cargas cuando el lapso está abierto.');
                return;
            }

            if ($this->user()->esSoloDocente() && (int) $carga->docente_id !== (int) ($this->user()->docente?->id ?? -1)) {
                $validator->errors()->add('carga', 'Solo puedes entregar tus propias cargas académicas.');
                return;
            }

            $cortesPendientes = $lapso->cortes()->where('estado', '!=', EstadoCorte::Cerrado->value)->count();
            if ($cortesPendientes > 0) {
                $validator->errors()->add('lapso', 'Todos los cortes del lapso deben estar cerrados antes de entregar la carga.');
            }
        });
    }
}
