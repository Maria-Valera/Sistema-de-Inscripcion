<?php

namespace App\Http\Requests;

use App\Models\ConfiguracionEvaluacion;
use App\Models\Inscripcion;
use App\Models\NotaMateriaPendiente;
use App\Services\Notas\NotaMateriaPendienteService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class NotaMateriaPendienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $anioId = AnioEscolarSeleccionado::id();
        $config = $anioId ? ConfiguracionEvaluacion::where('anio_escolar_id', $anioId)->first() : null;
        $min = (int) ($config?->nota_minima ?? 1);
        $max = (int) ($config?->nota_maxima ?? 20);
        $maxMomentos = (int) ($config?->momentos_quedada ?? 4);

        $reglas = [
            'inscripcion_id' => ['required', 'integer', 'exists:inscripcions,id'],
            'area_formacion_id' => ['required', 'integer', 'exists:area_formacions,id'],
            'momentos' => ['required', 'array'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ];

        for ($m = 1; $m <= $maxMomentos; $m++) {
            $reglas["momentos.{$m}"] = ['nullable', 'integer', "min:{$min}", "max:{$max}"];
        }

        return $reglas;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $anioId = AnioEscolarSeleccionado::id();
            $inscripcion = Inscripcion::find($this->input('inscripcion_id'));
            if (! $inscripcion || ($anioId && (int) $inscripcion->anio_escolar_id !== $anioId)) {
                $validator->errors()->add('inscripcion_id', 'El estudiante no pertenece al año escolar seleccionado.');
                return;
            }

            if (! in_array((string) $inscripcion->status, ['Activo', '1'], true)) {
                $validator->errors()->add('inscripcion_id', 'El estudiante no está activo en este año escolar.');
                return;
            }

            // Al menos un momento debe tener nota
            $momentos = collect($this->input('momentos', []))->filter(fn ($v) => $v !== null && trim((string) $v) !== '');
            if ($momentos->isEmpty()) {
                $validator->errors()->add('momentos', 'Debes cargar al menos la nota de uno de los momentos.');
                return;
            }

            // Aislamiento de docente
            $service = app(NotaMateriaPendienteService::class);
            $areasPermitidas = $service->areasPermitidasParaUsuario($this->user(), (int) $inscripcion->anio_escolar_id);
            $areaId = (int) $this->input('area_formacion_id');

            if ($areasPermitidas !== null && ! in_array($areaId, $areasPermitidas, true)) {
                $validator->errors()->add('area_formacion_id', 'Solo puedes cargar notas de materia pendiente en tus propias áreas de formación.');
                return;
            }

            // Máximo de áreas pendientes (por defecto 2)
            $config = ConfiguracionEvaluacion::where('anio_escolar_id', $inscripcion->anio_escolar_id)->first();
            $maxAreas = (int) ($config?->max_areas_pendientes ?? 2);

            $otrasAreas = NotaMateriaPendiente::where('inscripcion_id', $inscripcion->id)
                ->where('area_formacion_id', '!=', $areaId)
                ->distinct('area_formacion_id')
                ->count('area_formacion_id');

            if ($otrasAreas >= $maxAreas) {
                $validator->errors()->add(
                    'area_formacion_id',
                    "Este estudiante ya tiene el máximo permitido de {$maxAreas} áreas pendientes en el año escolar."
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'inscripcion_id.required' => 'Debes seleccionar un estudiante.',
            'area_formacion_id.required' => 'Debes seleccionar el área de formación pendiente.',
            'momentos.*.integer' => 'Cada momento debe ser un número entero (sin decimales).',
            'momentos.*.min' => 'La nota no puede ser menor que :min.',
            'momentos.*.max' => 'La nota no puede ser mayor que :max.',
        ];
    }
}
