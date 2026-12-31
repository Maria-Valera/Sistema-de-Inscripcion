<?php

namespace App\Http\Requests;

use App\Models\Grado;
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
            'grado_origen_id' => ['nullable', 'integer', 'exists:grados,id'],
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
            $inscripcion = Inscripcion::with(['grado', 'seccion'])->find($this->input('inscripcion_id'));
            if (! $inscripcion || ($anioId && (int) $inscripcion->anio_escolar_id !== $anioId)) {
                $validator->errors()->add('inscripcion_id', 'El estudiante no pertenece al año escolar seleccionado.');
                return;
            }

            if (! in_array((string) $inscripcion->status, ['Activo', '1'], true)) {
                $validator->errors()->add('inscripcion_id', 'El estudiante no está activo en este año escolar.');
                return;
            }

            $numGradoActual = (int) preg_replace('/\D+/', '', (string) ($inscripcion->grado?->numero_grado ?? '0'));
            if ($numGradoActual <= 1) {
                $validator->errors()->add(
                    'inscripcion_id',
                    'Un estudiante de 1er Año no puede cursar materias pendientes de años anteriores (solo aplica de 2do a 5to Año).'
                );
                return;
            }

            $gradoOrigenId = $this->input('grado_origen_id');
            if ($gradoOrigenId !== null && $gradoOrigenId !== '') {
                $gradoOrigen = Grado::find((int) $gradoOrigenId);
                $numGradoOrigen = (int) preg_replace('/\D+/', '', (string) ($gradoOrigen?->numero_grado ?? '0'));
                if ($numGradoOrigen >= $numGradoActual) {
                    $validator->errors()->add(
                        'grado_origen_id',
                        'El año de origen de la materia pendiente debe ser estrictamente anterior al año que cursa el estudiante.'
                    );
                    return;
                }
            }

            $momentos = collect($this->input('momentos', []))->filter(fn ($v) => $v !== null && trim((string) $v) !== '');
            if ($momentos->isEmpty()) {
                $validator->errors()->add('momentos', 'Debes cargar al menos la nota de un momento habilitado.');
                return;
            }

            $service = app(NotaMateriaPendienteService::class);
            $areasPermitidas = $service->areasPermitidasParaUsuario($this->user(), (int) $inscripcion->anio_escolar_id);
            $areaId = (int) $this->input('area_formacion_id');

            if ($areasPermitidas !== null && ! in_array($areaId, $areasPermitidas, true)) {
                $validator->errors()->add('area_formacion_id', 'Solo puedes cargar notas de materia pendiente en tus propias áreas de formación.');
                return;
            }

            $gradoOrigenInt = ($gradoOrigenId !== null && $gradoOrigenId !== '') ? (int) $gradoOrigenId : null;
            if ($errorPensum = $service->errorAreaFueraDePensum($inscripcion, $areaId, $gradoOrigenInt)) {
                $validator->errors()->add('area_formacion_id', $errorPensum);
                return;
            }

            $config = ConfiguracionEvaluacion::where('anio_escolar_id', $inscripcion->anio_escolar_id)->first();
            $maxAreas = (int) ($config?->max_areas_pendientes ?? 2);
            $notaAprobatoria = (int) ($config?->nota_aprobatoria ?? 10);

            $otrasAreas = NotaMateriaPendiente::where('inscripcion_id', $inscripcion->id)
                ->where('area_formacion_id', '!=', $areaId)
                ->distinct('area_formacion_id')
                ->count('area_formacion_id');

            if ($otrasAreas >= $maxAreas) {
                $validator->errors()->add(
                    'area_formacion_id',
                    "Este estudiante ya tiene el máximo permitido de {$maxAreas} áreas pendientes en el año escolar."
                );
                return;
            }

            // Validar ventana mensual y regla de aprobación anticipada (*)
            $existentes = NotaMateriaPendiente::where('inscripcion_id', $inscripcion->id)
                ->where('area_formacion_id', $areaId)
                ->orderBy('momento')
                ->get()
                ->keyBy('momento');

            $aprobadoPrevio = $existentes->first(fn ($r) => (int) $r->nota >= $notaAprobatoria)?->momento;
            $aprobadoEnEnvio = null;

            foreach ($momentos->sortKeys() as $numMomento => $valor) {
                $m = (int) $numMomento;
                $nota = (int) $valor;
                $previo = $existentes->get($m);
                $sinCambio = $previo && (int) $previo->nota === $nota;

                if (! $sinCambio && ! $service->momentoHabilitado($m, $config)) {
                    $mesNum = $config
                        ? $config->mesDeMomento($m)
                        : (ConfiguracionEvaluacion::MESES_POR_DEFECTO[$m] ?? 1);
                    $mesNombre = ConfiguracionEvaluacion::nombreMes($mesNum);

                    $validator->errors()->add(
                        "momentos.{$m}",
                        "El {$m}° momento solo se habilita en {$mesNombre} (del 1 al último día del mes)."
                    );
                }

                if ($aprobadoEnEnvio !== null && $m > $aprobadoEnEnvio) {
                    $validator->errors()->add(
                        "momentos.{$m}",
                        "Ya aprobó en el {$aprobadoEnEnvio}° momento: los momentos posteriores se marcan con *."
                    );
                } elseif ($aprobadoPrevio !== null && $m > $aprobadoPrevio && ! $momentos->has($aprobadoPrevio)) {
                    $validator->errors()->add(
                        "momentos.{$m}",
                        "Ya aprobó en el {$aprobadoPrevio}° momento: los momentos posteriores se marcan con *."
                    );
                }

                if ($nota >= $notaAprobatoria && $aprobadoEnEnvio === null) {
                    $aprobadoEnEnvio = $m;
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'inscripcion_id.required' => 'Debes seleccionar un estudiante.',
            'area_formacion_id.required' => 'Debes seleccionar el área de formación pendiente.',
            'grado_origen_id.exists' => 'El año de origen seleccionado no es válido.',
            'momentos.*.integer' => 'Cada momento debe ser un número entero (sin decimales).',
            'momentos.*.min' => 'La nota no puede ser menor que :min.',
            'momentos.*.max' => 'La nota no puede ser mayor que :max.',
        ];
    }
}
