<?php

namespace App\Http\Requests;

use App\Models\AnioEscolar;
use App\Enums\ReglaRedondeo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Validaciones de M3. Las usan store() y update() de ConfiguracionEvaluacionController.
class ConfiguracionEvaluacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El permiso ya lo revisa el middleware de la ruta.
        return true;
    }

        /**
     * El año escolar no lo elige el usuario:
     *  - al crear, siempre es el año activo (no se crean configuraciones para años anteriores);
     *  - al editar, se queda el año que ya tiene la configuración.
     */
    protected function prepareForValidation(): void
    {
        $actual = $this->route('configuracionEvaluacion');

        $this->merge([
            'anio_escolar_id' => $actual
                ? $actual->anio_escolar_id
                : AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id'),
            'porcentaje_alerta_reprobados' => $this->input(
                'porcentaje_alerta_reprobados',
                $actual?->porcentaje_alerta_reprobados ?? 30
            ),
            'porcentaje_max_inasistencias' => $this->input(
                'porcentaje_max_inasistencias',
                $actual?->porcentaje_max_inasistencias ?? 70
            ),
            'mes_momento_1' => $this->input('mes_momento_1', $actual?->mes_momento_1 ?? 11),
            'mes_momento_2' => $this->input('mes_momento_2', $actual?->mes_momento_2 ?? 1),
            'mes_momento_3' => $this->input('mes_momento_3', $actual?->mes_momento_3 ?? 2),
            'mes_momento_4' => $this->input('mes_momento_4', $actual?->mes_momento_4 ?? 7),
        ]);
    }

    public function rules(): array
    {
        // En update() la ruta trae la configuración; en store() es null.
        $actual = $this->route('configuracionEvaluacion');

        return [
            'anio_escolar_id' => [
                'required', 'exists:anio_escolars,id',
                Rule::unique('configuracion_evaluacions', 'anio_escolar_id')->ignore($actual?->id),
            ],
            'nota_minima' => ['required', 'integer', 'min:0', 'max:99'],
            'nota_maxima' => ['required', 'integer', 'max:100', 'gt:nota_minima'],
            'nota_aprobatoria' => ['required', 'integer', 'gt:nota_minima', 'lt:nota_maxima'],
            'regla_redondeo' => ['required', Rule::enum(ReglaRedondeo::class)],
            'porcentaje_alerta_reprobados' => ['required', 'numeric', 'min:0', 'max:100'],
            'porcentaje_max_inasistencias' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_lapsos' => ['required', 'integer', 'min:1', 'max:6'],
            'momentos_quedada' => ['required', 'integer', 'min:1', 'max:6'],
            'mes_momento_1' => ['required', 'integer', 'min:1', 'max:12'],
            'mes_momento_2' => ['required', 'integer', 'min:1', 'max:12'],
            'mes_momento_3' => ['required', 'integer', 'min:1', 'max:12'],
            'mes_momento_4' => ['required', 'integer', 'min:1', 'max:12'],
            'max_areas_pendientes' => ['required', 'integer', 'min:0', 'max:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'anio_escolar_id.required' => 'No hay un año escolar activo: la configuración solo se crea para el año activo.',
            'anio_escolar_id.exists' => 'El año escolar elegido no existe.',
            'anio_escolar_id.unique' => 'El año escolar activo ya tiene su configuración de evaluación: no se puede crear otra.',
            'nota_maxima.gt' => 'La nota máxima debe ser mayor que la nota mínima.',
            'nota_aprobatoria.gt' => 'La nota aprobatoria debe ser mayor que la nota mínima.',
            'nota_aprobatoria.lt' => 'La nota aprobatoria debe ser menor que la nota máxima.',
            'regla_redondeo.enum' => 'La regla de redondeo elegida no es válida.',
            'porcentaje_alerta_reprobados.numeric' => 'El porcentaje de alerta debe ser un número.',
            'porcentaje_alerta_reprobados.min' => 'El porcentaje de alerta no puede ser menor a 0%.',
            'porcentaje_alerta_reprobados.max' => 'El porcentaje de alerta no puede superar el 100%.',
            'porcentaje_max_inasistencias.numeric' => 'El porcentaje máximo de inasistencias debe ser un número.',
            'porcentaje_max_inasistencias.min' => 'El porcentaje máximo de inasistencias no puede ser menor a 0%.',
            'porcentaje_max_inasistencias.max' => 'El porcentaje máximo de inasistencias no puede superar el 100%.',
            'max_lapsos.min' => 'El año debe permitir al menos 1 lapso.',
            'max_lapsos.max' => 'No se pueden permitir más de 6 lapsos.',
            'max_areas_pendientes.max' => 'No pueden ser más de 5 áreas pendientes.',
            '*.required' => 'Este campo es obligatorio.',
            '*.integer' => 'Debe ser un número entero.',
            '*.min' => 'El valor es demasiado bajo.',
            '*.max' => 'El valor es demasiado alto.',
        ];
    }
}
