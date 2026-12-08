<?php

namespace App\Http\Requests;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Evaluacion;
use App\Services\Notas\CargaNotasService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Validaciones de TM3: carga individual o por sección completa de notas de una evaluación.
class CargaNotasEvaluacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * En la planilla de sección completa, el docente puede dejar filas en blanco para cargar después.
     * Filtramos las filas cuya nota venga vacía ('') antes de validar; si envió '0' o '-5', sí se valida y rechaza.
     */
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
            $valorNota = $fila['nota'] ?? null;
            if ($valorNota === null || trim((string) $valorNota) === '') {
                continue;
            }
            $filtradas[] = $fila;
        }

        $this->merge(['notas' => $filtradas]);
    }

    public function rules(): array
    {
        /** @var Evaluacion $evaluacion */
        $evaluacion = $this->route('evaluacion');
        $anioId = $evaluacion->corte?->lapso?->anio_escolar_id ?? AnioEscolarSeleccionado::id();
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->first();

        $min = $config?->nota_minima ?? 1;
        $max = $config?->nota_maxima ?? 20;

        return [
            'notas' => ['required', 'array', 'min:1'],
            'notas.*.inscripcion_id' => ['required', 'integer', 'distinct', 'exists:inscripcions,id'],
            'notas.*.nota' => ['required', 'numeric', "min:{$min}", "max:{$max}"],
            'notas.*.observacion' => ['nullable', 'string', 'max:500'],
            'notas.*.motivo' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Evaluacion $evaluacion */
            $evaluacion = $this->route('evaluacion');
            $evaluacion->loadMissing(['corte.lapso', 'cargaAcademica']);

            $anioSeleccionado = AnioEscolarSeleccionado::id();
            if ($anioSeleccionado && (int) $evaluacion->corte->lapso->anio_escolar_id !== $anioSeleccionado) {
                $validator->errors()->add('notas', 'Esta evaluación no pertenece al año escolar seleccionado.');
                return;
            }

            if ($evaluacion->corte->lapso->estado !== EstadoLapso::Abierto || $evaluacion->corte->estado !== EstadoCorte::Abierto) {
                $validator->errors()->add('notas', 'El corte no está abierto: no se pueden cargar ni modificar notas.');
                return;
            }

            $service = app(CargaNotasService::class);
            if (! $service->puedeAcceder($evaluacion, $this->user())) {
                $validator->errors()->add('notas', 'Solo puedes cargar notas en tus propias cargas académicas.');
                return;
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // Regla TM3: solo inscritos activos de la sección (o miembros activos del grupo)
            $elegiblesIds = $service->estudiantesElegibles($evaluacion)->pluck('id')->flip();

            foreach ($this->input('notas', []) as $indice => $fila) {
                $inscId = (int) ($fila['inscripcion_id'] ?? 0);
                if (! $elegiblesIds->has($inscId)) {
                    $validator->errors()->add(
                        "notas.{$indice}.inscripcion_id",
                        'El estudiante no está inscrito activo en esta sección o grupo.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'notas.required' => 'Debes ingresar al menos una nota para guardar.',
            'notas.min' => 'Debes ingresar al menos una nota para guardar.',
            'notas.*.nota.required' => 'La nota es obligatoria.',
            'notas.*.nota.numeric' => 'La nota debe ser un número.',
            'notas.*.nota.min' => 'La nota no puede ser menor que :min.',
            'notas.*.nota.max' => 'La nota no puede ser mayor que :max.',
            'notas.*.observacion.max' => 'La observación no puede superar los 500 caracteres.',
        ];
    }
}
