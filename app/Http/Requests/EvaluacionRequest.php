<?php

namespace App\Http\Requests;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\CargaAcademica;
use App\Models\Corte;
use App\Models\Evaluacion;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Validaciones de TM2: planificación de evaluaciones por carga académica y corte.
class EvaluacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'carga_academica_id' => ['required', 'integer', 'exists:cargas_academicas,id'],
            'corte_id' => ['required', 'integer', 'exists:cortes,id'],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'fecha_evaluacion' => ['required', 'date'],
            'ponderacion' => ['required', 'numeric', 'gt:0', 'max:20'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $evaluacion = $this->route('evaluacion');
            $anioId = AnioEscolarSeleccionado::id();

            $corte = Corte::with('lapso')->find($this->input('corte_id'));
            $carga = CargaAcademica::with('calendarioAcademico')->find($this->input('carga_academica_id'));

            if (! $corte || ! $carga) {
                return;
            }

            // 1. Ambos deben pertenecer al año escolar seleccionado
            if ($anioId && ((int) $corte->lapso?->anio_escolar_id !== $anioId || (int) $carga->calendarioAcademico?->anio_escolar_id !== $anioId)) {
                $validator->errors()->add('corte_id', 'La carga académica y el corte deben pertenecer al año escolar seleccionado.');
                return;
            }

            // 2. La carga debe estar activa
            if (! $carga->activa) {
                $validator->errors()->add('carga_academica_id', 'Esta carga académica no está activa.');
                return;
            }

            // 3. Regla TM2: solo en cortes abiertos (y lapso abierto)
            if ($corte->lapso?->estado !== EstadoLapso::Abierto || $corte->estado !== EstadoCorte::Abierto) {
                $validator->errors()->add('corte_id', 'Solo se pueden planificar evaluaciones en cortes abiertos de un lapso abierto.');
                return;
            }

            // 4. Regla TM2: un docente solo planifica en sus propias cargas
            $user = $this->user();
            if ($user && $user->esSoloDocente()) {
                $docenteId = $user->docente?->id;
                if (! $docenteId || (int) $carga->docente_id !== (int) $docenteId) {
                    $validator->errors()->add('carga_academica_id', 'Solo puedes planificar evaluaciones en tus propias cargas académicas.');
                    return;
                }
            }

            // 5. En edición no se cambia de carga ni de corte
            if ($evaluacion && ((int) $evaluacion->carga_academica_id !== (int) $carga->id || (int) $evaluacion->corte_id !== (int) $corte->id)) {
                $validator->errors()->add('corte_id', 'No se puede mover una evaluación a otra carga o corte.');
                return;
            }

            // 6. Fecha dentro del corte (si tiene fechas) o del lapso
            $fecha = $this->input('fecha_evaluacion');
            $inicio = ($corte->fecha_inicio ?? $corte->lapso->fecha_inicio)?->toDateString();
            $fin = ($corte->fecha_fin ?? $corte->lapso->fecha_fin)?->toDateString();
            if ($inicio && $fecha < $inicio) {
                $validator->errors()->add('fecha_evaluacion', 'La fecha de la evaluación no puede ser anterior al inicio del corte.');
            }
            if ($fin && $fecha > $fin) {
                $validator->errors()->add('fecha_evaluacion', 'La fecha de la evaluación no puede ser posterior al fin del corte.');
            }

            // 7. Regla TM2: la suma de ponderaciones activas no puede exceder 20
            $sumaOtras = (float) Evaluacion::where('carga_academica_id', $carga->id)
                ->where('corte_id', $corte->id)
                ->where('activa', true)
                ->when($evaluacion, fn ($q) => $q->where('id', '!=', $evaluacion->id))
                ->sum('ponderacion');

            $nuevaSuma = round($sumaOtras + (float) $this->input('ponderacion'), 2);
            if ($nuevaSuma > 20.001) {
                $disponible = max(0, round(20 - $sumaOtras, 2));
                $validator->errors()->add(
                    'ponderacion',
                    "La suma de ponderaciones no puede pasar de 20 puntos (disponibles: {$disponible} pts)."
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Debes indicar el nombre de la evaluación.',
            'nombre.max' => 'El nombre no puede superar los 120 caracteres.',
            'fecha_evaluacion.required' => 'Debes indicar la fecha de la evaluación.',
            'fecha_evaluacion.date' => 'Debe ser una fecha válida.',
            'ponderacion.required' => 'Debes indicar la ponderación.',
            'ponderacion.numeric' => 'La ponderación debe ser un número.',
            'ponderacion.gt' => 'La ponderación debe ser mayor que 0.',
            'ponderacion.max' => 'Una evaluación no puede valer más de 20 puntos.',
        ];
    }
}
