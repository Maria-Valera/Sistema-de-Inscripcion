<?php

namespace App\Http\Requests;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\CargaAcademica;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Corte;
use App\Services\Notas\CargaNotasService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Validaciones de TM3 (numérica): notas enteras 1..20 por corte.
class CargaNotasCorteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $notas = $this->input('notas', []);
        if (! is_array($notas)) {
            return;
        }

        $filtradas = [];
        foreach ($notas as $fila) {
            if (! is_array($fila)) {
                continue;
            }
            $val = $fila['nota'] ?? null;
            if ($val === null || trim((string) $val) === '') {
                continue;
            }
            $filtradas[] = $fila;
        }

        $this->merge(['notas' => $filtradas]);
    }

    public function rules(): array
    {
        /** @var Corte $corte */
        $corte = $this->route('corte');
        $anioId = $corte->lapso?->anio_escolar_id ?? AnioEscolarSeleccionado::id();
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->first();

        $min = (int) ($config?->nota_minima ?? 1);
        $max = (int) ($config?->nota_maxima ?? 20);

        return [
            'notas' => ['required', 'array', 'min:1'],
            'notas.*.inscripcion_id' => ['required', 'integer', 'distinct', 'exists:inscripcions,id'],
            'notas.*.nota' => ['required', 'integer', "min:{$min}", "max:{$max}"],
            'notas.*.observacion' => ['nullable', 'string', 'max:500'],
            'notas.*.motivo' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var CargaAcademica $carga */
            $carga = $this->route('cargaAcademica');
            /** @var Corte $corte */
            $corte = $this->route('corte');
            $corte->loadMissing('lapso');

            $anioId = AnioEscolarSeleccionado::id();
            if ($anioId && (int) $corte->lapso->anio_escolar_id !== $anioId) {
                $validator->errors()->add('notas', 'El corte no pertenece al año escolar seleccionado.');
                return;
            }

            if ($corte->lapso->estado !== EstadoLapso::Abierto || $corte->estado !== EstadoCorte::Abierto) {
                $validator->errors()->add('notas', 'Solo se pueden cargar notas cuando el lapso y el corte están abiertos.');
                return;
            }

            $service = app(CargaNotasService::class);
            if (! $service->puedeAcceder($carga, $this->user())) {
                $validator->errors()->add('notas', 'Solo puedes cargar notas en tus propias cargas académicas.');
                return;
            }

            if ($service->esCargaCualitativa($carga)) {
                $validator->errors()->add('notas', 'Esta carga es cualitativa: carga su letra directamente por lapso.');
                return;
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $elegiblesIds = $service->estudiantesElegibles($carga, $corte->lapso->anio_escolar_id)->pluck('id')->flip();
            foreach ($this->input('notas', []) as $i => $fila) {
                if (! $elegiblesIds->has((int) ($fila['inscripcion_id'] ?? 0))) {
                    $validator->errors()->add("notas.{$i}.inscripcion_id", 'El estudiante no está inscrito activo en esta sección.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'notas.required' => 'Debes ingresar al menos una nota para guardar.',
            'notas.min' => 'Debes ingresar al menos una nota para guardar.',
            'notas.*.nota.integer' => 'La nota de corte debe ser un número entero (sin decimales).',
            'notas.*.nota.min' => 'La nota no puede ser menor que :min.',
            'notas.*.nota.max' => 'La nota no puede ser mayor que :max.',
        ];
    }
}
