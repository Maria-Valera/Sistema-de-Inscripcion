<?php

namespace App\Http\Requests;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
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

        $rellenarCero = $this->boolean('rellenar_vacios_cero');
        $filtradas = [];

        foreach ($notas as $fila) {
            if (! is_array($fila)) {
                continue;
            }
            $val = $fila['nota'] ?? null;
            $estaVacia = $val === null || trim((string) $val) === '';

            if ($estaVacia) {
                if (! $rellenarCero) {
                    continue;
                }
                $fila['nota'] = 0;
                if (empty(trim((string) ($fila['observacion'] ?? '')))) {
                    $fila['observacion'] = 'Sin nota (0 automático)';
                }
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

        $minConfig = (int) ($config?->nota_minima ?? 1);
        $minNota = $this->boolean('rellenar_vacios_cero') ? 0 : $minConfig;
        $max = (int) ($config?->nota_maxima ?? 20);

        return [
            'rellenar_vacios_cero' => ['nullable', 'boolean'],
            'clases_impartidas' => ['nullable', 'integer', 'min:1', 'max:300'],
            'notas' => ['required', 'array', 'min:1'],
            'notas.*.inscripcion_id' => ['required', 'integer', 'distinct', 'exists:inscripcions,id'],
            'notas.*.nota' => ['required', 'integer', "min:{$minNota}", "max:{$max}"],
            'notas.*.nota_art_112' => ['nullable', 'integer', "min:{$minConfig}", "max:{$max}"],
            'notas.*.inasistencias' => ['nullable', 'integer', 'min:0', 'max:255'],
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

            $clasesEnRequest = $this->input('clases_impartidas');
            $clasesGuardadas = CargaLapso::where('carga_academica_id', $carga->id)
                ->where('lapso_id', $corte->lapso_id)
                ->value('clases_impartidas');
            $clasesEfectivas = ($clasesEnRequest !== null && $clasesEnRequest !== '')
                ? (int) $clasesEnRequest
                : ($clasesGuardadas ? (int) $clasesGuardadas : null);

            $elegiblesIds = $service->estudiantesElegibles($carga, $corte->lapso->anio_escolar_id)->pluck('id')->flip();
            $algunaInasistencia = false;

            foreach ($this->input('notas', []) as $i => $fila) {
                if (! $elegiblesIds->has((int) ($fila['inscripcion_id'] ?? 0))) {
                    $validator->errors()->add("notas.{$i}.inscripcion_id", 'El estudiante no está inscrito activo en esta sección.');
                }

                $inas = isset($fila['inasistencias']) && $fila['inasistencias'] !== '' ? (int) $fila['inasistencias'] : 0;
                if ($inas > 0) {
                    $algunaInasistencia = true;
                    if ($clasesEfectivas !== null && $inas > $clasesEfectivas) {
                        $validator->errors()->add(
                            "notas.{$i}.inasistencias",
                            "Las inasistencias ({$inas}) no pueden superar las clases impartidas ({$clasesEfectivas})."
                        );
                    }
                }
            }

            if ($algunaInasistencia && $clasesEfectivas === null) {
                $validator->errors()->add(
                    'clases_impartidas',
                    'Indica la cantidad de clases impartidas en el lapso para poder calcular el porcentaje de inasistencias.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'clases_impartidas.integer' => 'Las clases impartidas deben ser un número entero.',
            'clases_impartidas.min' => 'Las clases impartidas deben ser al menos 1.',
            'notas.required' => 'Debes ingresar al menos una nota para guardar.',
            'notas.min' => 'Debes ingresar al menos una nota para guardar.',
            'notas.*.nota.integer' => 'La nota de corte debe ser un número entero (sin decimales).',
            'notas.*.nota.min' => 'La nota no puede ser menor que :min.',
            'notas.*.nota.max' => 'La nota no puede ser mayor que :max.',
            'notas.*.nota_art_112.integer' => 'La nota de Art. 112 debe ser un número entero (sin decimales).',
            'notas.*.nota_art_112.min' => 'La nota de Art. 112 no puede ser menor que :min.',
            'notas.*.nota_art_112.max' => 'La nota de Art. 112 no puede ser mayor que :max.',
            'notas.*.inasistencias.integer' => 'Las inasistencias deben ser un número entero.',
            'notas.*.inasistencias.min' => 'Las inasistencias no pueden ser negativas.',
        ];
    }
}
