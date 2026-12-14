<?php

namespace App\Services;

use App\Models\AnioEscolar;
use App\Models\ConfiguracionHorario;
use App\Models\HorarioLaboral;
use App\Models\Personal;
use Illuminate\Validation\ValidationException;

class HorarioLaboralService
{
    /**
     * Asigna un bloque de horario laboral a personal administrativo u obrero.
     *
     * @param array $datos [
     *     'anio_escolar_id' => ?int,
     *     'personal_id'     => ?int,
     *     'persona_id'      => ?int,
     *     'tipo'            => ?string ('administrativo'|'obrero'),
     *     'dia'             => int (1-5),
     *     'bloque'          => int (>=1),
     *     'turno'           => ?string ('mañana'|'tarde'|'noche'),
     *     'responsabilidad' => ?string,
     * ]
     * @throws ValidationException
     */
    public function asignar(array $datos): HorarioLaboral
    {
        $anioEscolarId = $datos['anio_escolar_id']
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');

        if (!$anioEscolarId) {
            throw ValidationException::withMessages([
                'anio_escolar_id' => ['No existe un año escolar activo para asignar el horario laboral.'],
            ]);
        }

        $tipo = $datos['tipo'] ?? null;
        if ($tipo !== null && !in_array($tipo, [Personal::TIPO_ADMINISTRATIVO, Personal::TIPO_OBRERO], true)) {
            throw ValidationException::withMessages([
                'tipo' => ['El tipo de personal debe ser administrativo u obrero.'],
            ]);
        }

        $personal = null;
        if (!empty($datos['personal_id'])) {
            $personal = Personal::where('id', $datos['personal_id'])
                ->where('status', true)
                ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
                ->first();
        } elseif (!empty($datos['persona_id'])) {
            $personal = Personal::where('persona_id', $datos['persona_id'])
                ->where('status', true)
                ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
                ->first();
        }

        if (!$personal) {
            throw ValidationException::withMessages([
                'personal_id' => ['La persona indicada no tiene un registro activo en personal para el tipo especificado.'],
            ]);
        }

        $dia = (int) ($datos['dia'] ?? 0);
        if ($dia < 1 || $dia > 5) {
            throw ValidationException::withMessages([
                'dia' => ['El día debe estar entre 1 (Lunes) y 5 (Viernes).'],
            ]);
        }

        $config = ConfiguracionHorario::first();
        $maxBloques = $config ? (int) $config->numero_bloques : 8;
        $bloque = (int) ($datos['bloque'] ?? 0);

        if ($bloque < 1 || $bloque > $maxBloques) {
            throw ValidationException::withMessages([
                'bloque' => ["El bloque {$bloque} está fuera del rango configurado (1 a {$maxBloques})."],
            ]);
        }

        $turno = $datos['turno'] ?? null;
        if ($turno !== null && $turno !== '' && !in_array($turno, ['mañana', 'tarde', 'noche'], true)) {
            throw ValidationException::withMessages([
                'turno' => ['El turno debe ser mañana, tarde o noche.'],
            ]);
        }

        // Validación de solapamiento por persona (cubre incluso si tiene dos registros en personal)
        $solapado = HorarioLaboral::where('anio_escolar_id', $anioEscolarId)
            ->where('dia', $dia)
            ->where('bloque', $bloque)
            ->whereHas('personal', fn ($q) => $q->where('persona_id', $personal->persona_id))
            ->exists();

        if ($solapado) {
            throw ValidationException::withMessages([
                'bloque' => ['La persona ya tiene un bloque laboral asignado en ese mismo día y bloque.'],
            ]);
        }

        return HorarioLaboral::create([
            'anio_escolar_id' => $anioEscolarId,
            'personal_id'     => $personal->id,
            'dia'             => $dia,
            'bloque'          => $bloque,
            'turno'           => $turno ?: null,
            'responsabilidad' => $datos['responsabilidad'] ?? null,
        ]);
    }

    public function liberar(int $id): void
    {
        $registro = HorarioLaboral::findOrFail($id);
        $registro->delete();
    }

    /**
     * Asigna horario completo (Lunes a Viernes) respetando tipo_jornada de cada persona.
     * - completa: B1..BN
     * - parcial:  B1..B{k} (k = bloques_por_dia ?? floor(N / 2))
     * - rotativa: se omite en asignación masiva (solo asignación manual en show)
     *
     * @return array{personas_procesadas: int, bloques_creados: int, bloques_omitidos: int, personas_omitidas_rotativa: int}
     */
    public function asignarCompleto(array $datos): array
    {
        $anioEscolarId = $datos['anio_escolar_id']
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');

        if (!$anioEscolarId) {
            throw ValidationException::withMessages([
                'anio_escolar_id' => ['No existe un año escolar activo para asignar el horario laboral.'],
            ]);
        }

        $tipo = $datos['tipo'] ?? null;
        if ($tipo !== null && $tipo !== '' && !in_array($tipo, [Personal::TIPO_ADMINISTRATIVO, Personal::TIPO_OBRERO], true)) {
            throw ValidationException::withMessages([
                'tipo' => ['El tipo de personal debe ser administrativo u obrero.'],
            ]);
        }

        $tipoJornadaFiltro = $datos['tipo_jornada'] ?? null;
        if ($tipoJornadaFiltro !== null && $tipoJornadaFiltro !== '' && !in_array($tipoJornadaFiltro, [Personal::JORNADA_COMPLETA, Personal::JORNADA_PARCIAL, Personal::JORNADA_ROTATIVA], true)) {
            throw ValidationException::withMessages([
                'tipo_jornada' => ['El tipo de jornada debe ser completa, parcial o rotativa.'],
            ]);
        }

        $turno = $datos['turno'] ?? null;
        if ($turno !== null && $turno !== '' && !in_array($turno, ['mañana', 'tarde', 'noche'], true)) {
            throw ValidationException::withMessages([
                'turno' => ['El turno debe ser mañana, tarde o noche.'],
            ]);
        }

        $config = ConfiguracionHorario::first();
        $maxBloques = $config ? (int) $config->numero_bloques : 8;

        if (!empty($datos['personal_id'])) {
            $personales = Personal::where('id', $datos['personal_id'])
                ->where('status', true)
                ->get();
        } else {
            $personales = Personal::where('status', true)
                ->when(!empty($tipo), fn ($q) => $q->where('tipo', $tipo))
                ->when(!empty($tipoJornadaFiltro), fn ($q) => $q->where('tipo_jornada', $tipoJornadaFiltro))
                ->get();
        }

        $personasProcesadas = 0;
        $bloquesCreados = 0;
        $bloquesOmitidos = 0;
        $personasOmitidasRotativa = 0;

        foreach ($personales as $personal) {
            $jornada = $personal->tipo_jornada ?: Personal::JORNADA_COMPLETA;

            if ($jornada === Personal::JORNADA_ROTATIVA) {
                $personasOmitidasRotativa++;
                continue;
            }

            $personasProcesadas++;

            if ($jornada === Personal::JORNADA_PARCIAL) {
                $bloquesObjetivo = $personal->bloques_por_dia
                    ? min((int) $personal->bloques_por_dia, $maxBloques)
                    : max(1, intdiv($maxBloques, 2));
            } else {
                $bloquesObjetivo = $maxBloques;
            }

            for ($dia = 1; $dia <= 5; $dia++) {
                for ($bloque = 1; $bloque <= $bloquesObjetivo; $bloque++) {
                    $existe = HorarioLaboral::where('anio_escolar_id', $anioEscolarId)
                        ->where('dia', $dia)
                        ->where('bloque', $bloque)
                        ->whereHas('personal', fn ($q) => $q->where('persona_id', $personal->persona_id))
                        ->exists();

                    if ($existe) {
                        $bloquesOmitidos++;
                        continue;
                    }

                    HorarioLaboral::create([
                        'anio_escolar_id' => $anioEscolarId,
                        'personal_id'     => $personal->id,
                        'dia'             => $dia,
                        'bloque'          => $bloque,
                        'turno'           => $turno ?: null,
                    ]);

                    $bloquesCreados++;
                }
            }
        }

        return [
            'personas_procesadas'        => $personasProcesadas,
            'bloques_creados'            => $bloquesCreados,
            'bloques_omitidos'           => $bloquesOmitidos,
            'personas_omitidas_rotativa' => $personasOmitidasRotativa,
        ];
    }
}
