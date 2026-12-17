<?php

namespace App\Http\Requests;

use App\Enums\EstadoLapso;
use App\Models\CargaAcademica;
use App\Models\CargaLapso;
use App\Models\EscalaLiteral;
use App\Models\Lapso;
use App\Services\Notas\CargaNotasService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Validaciones de TM3 (cualitativa): letra A-E por lapso desde escala_literals.
class CargaNotasLiteralRequest extends FormRequest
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
            $letra = trim((string) ($fila['literal'] ?? ''));
            if ($letra === '') {
                continue;
            }
            $fila['literal'] = strtoupper($letra);
            $filtradas[] = $fila;
        }

        $this->merge(['notas' => $filtradas]);
    }

    public function rules(): array
    {
        /** @var Lapso $lapso */
        $lapso = $this->route('lapso');
        $letrasPermitidas = EscalaLiteral::delAnio($lapso->anio_escolar_id)
            ->pluck('letra')
            ->map(fn ($l) => strtoupper($l))
            ->all();

        return [
            'clases_impartidas' => ['nullable', 'integer', 'min:1', 'max:300'],
            'notas' => ['required', 'array', 'min:1'],
            'notas.*.inscripcion_id' => ['required', 'integer', 'distinct', 'exists:inscripcions,id'],
            'notas.*.literal' => ['required', 'string', 'size:1', Rule::in($letrasPermitidas)],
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
            /** @var Lapso $lapso */
            $lapso = $this->route('lapso');

            $anioId = AnioEscolarSeleccionado::id();
            if ($anioId && (int) $lapso->anio_escolar_id !== $anioId) {
                $validator->errors()->add('notas', 'El lapso no pertenece al año escolar seleccionado.');
                return;
            }

            if ($lapso->estado !== EstadoLapso::Abierto) {
                $validator->errors()->add('notas', 'Solo se pueden cargar notas literales cuando el lapso está abierto.');
                return;
            }

            $service = app(CargaNotasService::class);
            if (! $service->puedeAcceder($carga, $this->user())) {
                $validator->errors()->add('notas', 'Solo puedes cargar notas en tus propias cargas académicas.');
                return;
            }

            if (! $service->esCargaCualitativa($carga)) {
                $validator->errors()->add('notas', 'Esta carga es numérica: carga sus notas por corte.');
                return;
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $clasesEnRequest = $this->input('clases_impartidas');
            $clasesGuardadas = CargaLapso::where('carga_academica_id', $carga->id)
                ->where('lapso_id', $lapso->id)
                ->value('clases_impartidas');
            $clasesEfectivas = ($clasesEnRequest !== null && $clasesEnRequest !== '')
                ? (int) $clasesEnRequest
                : ($clasesGuardadas ? (int) $clasesGuardadas : null);

            $elegiblesIds = $service->estudiantesElegibles($carga, $lapso->anio_escolar_id)->pluck('id')->flip();
            $algunaInasistencia = false;

            foreach ($this->input('notas', []) as $i => $fila) {
                if (! $elegiblesIds->has((int) ($fila['inscripcion_id'] ?? 0))) {
                    $validator->errors()->add("notas.{$i}.inscripcion_id", 'El estudiante no está activo en este grupo o sección.');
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
            'notas.required' => 'Debes seleccionar al menos una letra para guardar.',
            'notas.min' => 'Debes seleccionar al menos una letra para guardar.',
            'notas.*.literal.in' => 'La letra elegida no pertenece a la escala literal del año escolar.',
            'notas.*.inasistencias.integer' => 'Las inasistencias deben ser un número entero.',
            'notas.*.inasistencias.min' => 'Las inasistencias no pueden ser negativas.',
        ];
    }
}
