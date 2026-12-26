<?php

namespace App\Http\Requests;

use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Models\ConfiguracionEvaluacion;
use App\Models\Lapso;
use App\Models\ProcesoCierreLapso;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CerrarLapsoRequest extends FormRequest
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

            if (ProcesoCierreLapso::hayCierreEnProceso()) {
                $validator->errors()->add('lapso', 'Ya existe un cierre de lapso en ejecución en el servidor. Espera a que finalice.');
                return;
            }

            $anioId = AnioEscolarSeleccionado::id();
            if ($anioId && (int) $lapso->anio_escolar_id !== $anioId) {
                $validator->errors()->add('lapso', 'El lapso no pertenece al año escolar seleccionado.');
                return;
            }

            if ($lapso->estado !== EstadoLapso::Abierto) {
                $validator->errors()->add('lapso', 'Solo se puede cerrar un lapso que esté en estado Abierto.');
                return;
            }

            if (! ConfiguracionEvaluacion::where('anio_escolar_id', $lapso->anio_escolar_id)->exists()) {
                $validator->errors()->add('lapso', 'El año escolar no tiene configuración de evaluación.');
                return;
            }

            // Validación en 2 pasos: Paso 1 es la ventana de carga de notas; Paso 2 (cierre) se habilita después de fecha_limite_carga
            $ahoraVe = now('America/Caracas')->format('Y-m-d H:i:s');
            if ($lapso->fecha_limite_carga && $ahoraVe <= $lapso->fecha_limite_carga->format('Y-m-d H:i:s')) {
                $validator->errors()->add(
                    'lapso',
                    'Paso 1 en curso (carga de notas): aún está vigente el plazo de carga hasta el '
                    . $lapso->fecha_limite_carga->format('d/m/Y H:i')
                    . '. El cierre del lapso se habilita al concluir esa fecha.'
                );
                return;
            }

            $totalCortes = $lapso->cortes()->count();
            if ($totalCortes === 0) {
                $validator->errors()->add('lapso', 'El lapso no tiene cortes registrados.');
                return;
            }

            $cortesPendientes = $lapso->cortes()->where('estado', '!=', EstadoCorte::Cerrado->value)->count();
            if ($cortesPendientes > 0) {
                $validator->errors()->add('lapso', 'No se puede cerrar el lapso mientras existan cortes abiertos o planificados.');
            }
        });
    }
}
