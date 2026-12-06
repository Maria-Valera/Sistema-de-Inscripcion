<?php

namespace App\Http\Requests;
use App\Models\Corte;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\ConfiguracionEvaluacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Validaciones de M5. Las usan store() y update() de CorteController.
class CorteRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El permiso ya lo revisa el middleware de la ruta.
        return true;
    }

    public function rules(): array
    {
        $lapso = $this->route('lapso');
        $corte = $this->route('corte');
        $config = ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->first();
        $maxCortes = Corte::MAXIMO_POR_LAPSO;
        // Cada corte se califica en la escala de notas: vale como máximo la nota máxima (20).
        $maxPuntos = $config?->nota_maxima ?? Corte::PUNTOS_POR_DEFECTO;
        $inicioLapso = $lapso->fecha_inicio->toDateString();
        $finLapso = $lapso->fecha_fin->toDateString();

        return [
            'numero' => [
                'required', 'integer', 'min:1', "max:{$maxCortes}",
                Rule::unique('cortes', 'numero')->where('lapso_id', $lapso->id)->ignore($corte?->id),
            ],
            'nombre' => ['required', 'string', 'max:50'],
            'peso_lapso' => ['required', 'numeric', 'gt:0', "max:{$maxPuntos}"],
            'nota_minima_corte' => ['nullable', 'numeric', 'min:0', 'lte:peso_lapso'],
            'fecha_inicio' => ['nullable', 'date', "after_or_equal:{$inicioLapso}", "before_or_equal:{$finLapso}"],
            'fecha_fin' => ['nullable', 'date', "after_or_equal:{$inicioLapso}", "before_or_equal:{$finLapso}"],
            'fecha_limite_carga' => ['required', 'date'],
            'estado' => ['required', Rule::enum(EstadoCorte::class)],
        ];
    }

    /** “Reglas que miran otros registros: lapso abierto o cerrado y orden de fechas.”*/
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $lapso = $this->route('lapso');
            $corte = $this->route('corte');

            if ($lapso->estado === EstadoLapso::Cerrado) {
                $validator->errors()->add('estado', 'El lapso está cerrado: sus cortes ya no se pueden modificar.');
                return;
            }

            // Regla TM1: un corte cerrado no se edita.
            if ($corte && $corte->estado === EstadoCorte::Cerrado) {
                $validator->errors()->add('estado', 'Este corte ya está cerrado y no se puede editar.');
                return;
            }

            // Con el lapso abierto ya no se agregan cortes: la nota del lapso se divide entre los que tiene.
            if (! $corte && $lapso->estado !== EstadoLapso::Planificado) {
                $validator->errors()->add('numero', 'El lapso ya está abierto: no se le pueden agregar cortes.');
                return;
            }

            // Regla TM1: solo se abre un corte si su lapso está abierto.
            if ($this->input('estado') === EstadoCorte::Abierto->value && $lapso->estado !== EstadoLapso::Abierto) {
                $validator->errors()->add('estado', 'Solo se puede abrir un corte cuando su lapso está abierto.');
            }

            // Regla TM1: el cierre siempre pasa por el botón/servicio "Cerrar corte" para calcular corte_notas.
            if ($this->input('estado') === EstadoCorte::Cerrado->value) {
                $validator->errors()->add('estado', 'Para cerrar un corte usa el botón "Cerrar corte", así se calculan y congelan las notas.');
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $inicio = $this->input('fecha_inicio');
            $fin = $this->input('fecha_fin');
            if ($inicio && $fin && $fin < $inicio) {
                $validator->errors()->add('fecha_fin', 'La fecha de fin no puede ser anterior a la fecha de inicio.');
            }
            if ($fin && $this->input('fecha_limite_carga') < $fin) {
                $validator->errors()->add('fecha_limite_carga', 'La fecha límite de carga no puede ser anterior al fin del corte.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'numero.required' => 'Debes indicar el número del corte.',
            'numero.min' => 'El número del corte debe ser como mínimo 1.',
            'numero.max' => 'Un lapso tiene como máximo :max cortes.',
            'numero.unique' => 'Ya existe un corte con ese número en este lapso.',
            'nombre.required' => 'Debes indicar el nombre del corte.',
            'nombre.max' => 'El nombre no puede pasar de 50 caracteres.',
            'peso_lapso.required' => 'Debes indicar cuántos puntos vale el corte.',
            'peso_lapso.numeric' => 'Los puntos deben ser un número.',
            'peso_lapso.gt' => 'El corte debe valer más de 0 puntos.',
            'peso_lapso.max' => 'Un corte no puede valer más de :max puntos.',
            'nota_minima_corte.numeric' => 'La nota mínima del corte debe ser un número.',
            'nota_minima_corte.min' => 'La nota mínima del corte no puede ser negativa.',
            'nota_minima_corte.lte' => 'La nota mínima del corte no puede superar los puntos que vale el corte.',
            'fecha_inicio.after_or_equal' => 'El corte no puede empezar antes que el lapso.',
            'fecha_inicio.before_or_equal' => 'El corte no puede empezar después de que termine el lapso.',
            'fecha_fin.after_or_equal' => 'El corte no puede terminar antes de que empiece el lapso.',
            'fecha_fin.before_or_equal' => 'El corte no puede terminar después del lapso.',
            'fecha_limite_carga.required' => 'Debes indicar la fecha límite de carga de notas.',
            'estado.enum' => 'El estado elegido no es válido.',
            '*.integer' => 'Debe ser un número entero.',
            '*.date' => 'Debe ser una fecha válida.',
        ];
    }
}
