<?php

namespace App\Services;

use App\Enums\Dia;
use App\Models\AnioEscolar;
use App\Models\ConfiguracionHorario;
use App\Models\HorarioLaboral;
use App\Models\Personal;
use Illuminate\Support\Facades\DB;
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
     * Devuelve la cuadrícula efectiva de una persona en el año indicado.
     * Si tiene filas con personal_id → 'personalizado'; si no, usa el default de su tipo → 'default'; si no → 'sin_horario'.
     */
    public function matrizEfectiva(int $personalId, int $anioId): array
    {
        $personal = Personal::findOrFail($personalId);

        $configService = app(ConfiguracionHorarioService::class);
        $config = $configService->actual();
        $bloques = $config ? $configService->bloques($config) : collect();

        $dias = collect(Dia::cases())
            ->filter(fn ($d) => $d->value >= 1 && $d->value <= 5)
            ->values();

        $asignaciones = HorarioLaboral::override()
            ->where('anio_escolar_id', $anioId)
            ->where('personal_id', $personal->id)
            ->orderBy('dia')
            ->orderBy('bloque')
            ->get();

        if ($asignaciones->isNotEmpty()) {
            $origen = 'personalizado';
        } else {
            $asignaciones = HorarioLaboral::default()
                ->delTipo($personal->tipo)
                ->where('anio_escolar_id', $anioId)
                ->orderBy('dia')
                ->orderBy('bloque')
                ->get();

            if ($asignaciones->isNotEmpty() && $personal->tipo_jornada === Personal::JORNADA_PARCIAL) {
                $maxBloques = $bloques->isNotEmpty() ? (int) $bloques->keys()->max() : (int) (ConfiguracionHorario::first()?->numero_bloques ?? 8);
                $rango = $personal->rangoParcial($maxBloques);
                $asignaciones = $asignaciones
                    ->filter(fn ($asig) => (int) $asig->bloque >= $rango['inicio'] && (int) $asig->bloque <= $rango['fin'])
                    ->values();
            }

            $origen = $asignaciones->isNotEmpty() ? 'default' : 'sin_horario';
        }

        $matriz = [];
        foreach ($asignaciones as $asig) {
            $matriz[$asig->dia][$asig->bloque] = $asig;
        }

        return [
            'origen'       => $origen,
            'bloques'      => $bloques,
            'dias'         => $dias,
            'matriz'       => $matriz,
            'asignaciones' => $asignaciones,
        ];
    }

    /**
     * Reemplaza el horario por defecto de un tipo de personal (administrativo | obrero) en el año.
     *
     * @param array<int, array{dia: int, bloque: int, turno?: ?string}> $bloques
     */
    public function guardarDefault(string $tipo, int $anioId, array $bloques): int
    {
        if (!in_array($tipo, [Personal::TIPO_ADMINISTRATIVO, Personal::TIPO_OBRERO], true)) {
            throw ValidationException::withMessages([
                'tipo' => ['El tipo de personal debe ser administrativo u obrero.'],
            ]);
        }

        if (!AnioEscolar::whereKey($anioId)->exists()) {
            throw ValidationException::withMessages([
                'anio_escolar_id' => ['El año escolar especificado no existe.'],
            ]);
        }

        $config = ConfiguracionHorario::first();
        $maxBloques = $config ? (int) $config->numero_bloques : 8;

        $normalizados = [];
        foreach ($bloques as $item) {
            $dia = (int) ($item['dia'] ?? 0);
            $bloque = (int) ($item['bloque'] ?? 0);
            $turno = $item['turno'] ?? null;

            if ($dia < 1 || $dia > 5) {
                throw ValidationException::withMessages([
                    'dia' => ['El día debe estar entre 1 (Lunes) y 5 (Viernes).'],
                ]);
            }

            if ($bloque < 1 || $bloque > $maxBloques) {
                throw ValidationException::withMessages([
                    'bloque' => ["El bloque {$bloque} está fuera del rango configurado (1 a {$maxBloques})."],
                ]);
            }

            if ($turno !== null && $turno !== '' && !in_array($turno, ['mañana', 'tarde', 'noche'], true)) {
                throw ValidationException::withMessages([
                    'turno' => ['El turno debe ser mañana, tarde o noche.'],
                ]);
            }

            $normalizados["{$dia}_{$bloque}"] = [
                'dia'    => $dia,
                'bloque' => $bloque,
                'turno'  => ($turno !== null && $turno !== '') ? $turno : null,
            ];
        }

        return DB::transaction(function () use ($tipo, $anioId, $normalizados) {
            HorarioLaboral::default()
                ->delTipo($tipo)
                ->where('anio_escolar_id', $anioId)
                ->delete();

            $creados = 0;
            foreach ($normalizados as $item) {
                HorarioLaboral::create([
                    'anio_escolar_id' => $anioId,
                    'personal_id'     => null,
                    'tipo_personal'   => $tipo,
                    'dia'             => $item['dia'],
                    'bloque'          => $item['bloque'],
                    'turno'           => $item['turno'],
                ]);
                $creados++;
            }

            return $creados;
        });
    }

    /**
     * Elimina las filas personalizadas de una persona en el año para que herede el horario por defecto.
     */
    public function limpiarOverride(int $personalId, int $anioId): int
    {
        return HorarioLaboral::override()
            ->where('anio_escolar_id', $anioId)
            ->where('personal_id', $personalId)
            ->delete();
    }

    /**
     * Genera horarios individuales para todo el personal activo a partir de la plantilla por tipo.
     * Si no existe plantilla para un tipo en el año, la auto-crea con todos los bloques B1..BN x L-V.
     *
     * @return array{generadas: int, omitidas_por_edicion: int, parciales_ajustadas: int, omitidas_rotativa: int}
     */
    public function generarTodos(int $anioId, string $modo = 'faltantes'): array
    {
        if (!in_array($modo, ['faltantes', 'sobrescribir'], true)) {
            throw ValidationException::withMessages([
                'modo' => ['El modo de generación debe ser faltantes o sobrescribir.'],
            ]);
        }

        if (!AnioEscolar::whereKey($anioId)->exists()) {
            throw ValidationException::withMessages([
                'anio_escolar_id' => ['El año escolar especificado no existe.'],
            ]);
        }

        $config = ConfiguracionHorario::first();
        $maxBloques = $config ? (int) $config->numero_bloques : 8;

        $generadas = 0;
        $omitidasPorEdicion = 0;
        $parcialesAjustadas = 0;
        $parcialesRecortados = 0;
        $omitidasRotativa = 0;

        DB::transaction(function () use (
            $anioId,
            $modo,
            $maxBloques,
            &$generadas,
            &$omitidasPorEdicion,
            &$parcialesAjustadas,
            &$parcialesRecortados,
            &$omitidasRotativa
        ) {
            foreach ([Personal::TIPO_ADMINISTRATIVO, Personal::TIPO_OBRERO] as $tipo) {
                $plantilla = $this->obtenerOAsegurarPlantilla($tipo, $anioId, $maxBloques);

                $personales = Personal::where('status', true)
                    ->where('tipo', $tipo)
                    ->orderBy('id')
                    ->get();

                foreach ($personales as $personal) {
                    $jornada = $personal->tipo_jornada ?: Personal::JORNADA_COMPLETA;

                    if ($jornada === Personal::JORNADA_ROTATIVA) {
                        $omitidasRotativa++;
                        continue;
                    }

                    $tienePropias = HorarioLaboral::override()
                        ->where('anio_escolar_id', $anioId)
                        ->where('personal_id', $personal->id)
                        ->exists();

                    if ($modo === 'faltantes' && $tienePropias) {
                        $omitidasPorEdicion++;
                        continue;
                    }

                    if ($modo === 'sobrescribir' && $tienePropias) {
                        HorarioLaboral::override()
                            ->where('anio_escolar_id', $anioId)
                            ->where('personal_id', $personal->id)
                            ->delete();
                    }

                    if ($jornada === Personal::JORNADA_PARCIAL) {
                        $rango = $personal->rangoParcial($maxBloques);
                        $bloqueInicio = $rango['inicio'];
                        $bloqueFin = $rango['fin'];
                        $parcialesAjustadas++;
                        if ($rango['recortado']) {
                            $parcialesRecortados++;
                        }
                    } else {
                        $bloqueInicio = 1;
                        $bloqueFin = $maxBloques;
                    }

                    foreach ($plantilla as $item) {
                        $numBloque = (int) $item->bloque;
                        if ($numBloque < $bloqueInicio || $numBloque > $bloqueFin) {
                            continue;
                        }

                        HorarioLaboral::create([
                            'anio_escolar_id' => $anioId,
                            'personal_id'     => $personal->id,
                            'tipo_personal'   => null,
                            'dia'             => (int) $item->dia,
                            'bloque'          => $numBloque,
                            'turno'           => $item->turno,
                        ]);
                    }

                    $generadas++;
                }
            }
        });

        return [
            'generadas'            => $generadas,
            'omitidas_por_edicion' => $omitidasPorEdicion,
            'parciales_ajustadas'  => $parcialesAjustadas,
            'parciales_recortados' => $parcialesRecortados,
            'omitidas_rotativa'    => $omitidasRotativa,
        ];
    }

    /**
     * Borra las filas propias de una persona y copia la plantilla de su tipo en el año.
     */
    public function restablecerDesdePlantilla(int $personalId, int $anioId): int
    {
        $personal = Personal::findOrFail($personalId);
        $config = ConfiguracionHorario::first();
        $maxBloques = $config ? (int) $config->numero_bloques : 8;

        return DB::transaction(function () use ($personal, $anioId, $maxBloques) {
            $plantilla = $this->obtenerOAsegurarPlantilla($personal->tipo, $anioId, $maxBloques);

            HorarioLaboral::override()
                ->where('anio_escolar_id', $anioId)
                ->where('personal_id', $personal->id)
                ->delete();

            $jornada = $personal->tipo_jornada ?: Personal::JORNADA_COMPLETA;
            if ($jornada === Personal::JORNADA_PARCIAL) {
                $rango = $personal->rangoParcial($maxBloques);
                $bloqueInicio = $rango['inicio'];
                $bloqueFin = $rango['fin'];
            } else {
                $bloqueInicio = 1;
                $bloqueFin = $maxBloques;
            }

            $creados = 0;
            foreach ($plantilla as $item) {
                $numBloque = (int) $item->bloque;
                if ($numBloque < $bloqueInicio || $numBloque > $bloqueFin) {
                    continue;
                }

                HorarioLaboral::create([
                    'anio_escolar_id' => $anioId,
                    'personal_id'     => $personal->id,
                    'tipo_personal'   => null,
                    'dia'             => (int) $item->dia,
                    'bloque'          => (int) $item->bloque,
                    'turno'           => $item->turno,
                ]);
                $creados++;
            }

            return $creados;
        });
    }

    private function obtenerOAsegurarPlantilla(string $tipo, int $anioId, int $maxBloques)
    {
        $plantilla = HorarioLaboral::default()
            ->delTipo($tipo)
            ->where('anio_escolar_id', $anioId)
            ->orderBy('dia')
            ->orderBy('bloque')
            ->get();

        if ($plantilla->isEmpty()) {
            $todosBloques = [];
            for ($dia = 1; $dia <= 5; $dia++) {
                for ($bloque = 1; $bloque <= $maxBloques; $bloque++) {
                    $todosBloques[] = [
                        'dia'    => $dia,
                        'bloque' => $bloque,
                        'turno'  => 'mañana',
                    ];
                }
            }

            $this->guardarDefault($tipo, $anioId, $todosBloques);

            $plantilla = HorarioLaboral::default()
                ->delTipo($tipo)
                ->where('anio_escolar_id', $anioId)
                ->orderBy('dia')
                ->orderBy('bloque')
                ->get();
        }

        return $plantilla;
    }

    /**
     * Construye la cuadrícula semanal de horario laboral (bloques, días y matriz [dia][bloque]).
     *
     * @param array $filtros ['anio_escolar_id' => ?int, 'personal_id' => ?int, 'tipo' => ?string]
     */
    public function construirMatriz(array $filtros = []): array
    {
        $anioEscolarId = $filtros['anio_escolar_id']
            ?? AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->value('id');

        $configService = app(ConfiguracionHorarioService::class);
        $config = $configService->actual();
        $bloques = $config ? $configService->bloques($config) : collect();

        $dias = collect(Dia::cases())
            ->filter(fn ($d) => $d->value >= 1 && $d->value <= 5)
            ->values();

        $asignaciones = $anioEscolarId
            ? HorarioLaboral::with('personal')
                ->where('anio_escolar_id', $anioEscolarId)
                ->when(!empty($filtros['personal_id']), fn ($q) => $q->where('personal_id', $filtros['personal_id']))
                ->when(!empty($filtros['tipo']), fn ($q) => $q->whereHas('personal', fn ($sub) => $sub->where('tipo', $filtros['tipo'])))
                ->orderBy('dia')
                ->orderBy('bloque')
                ->get()
            : collect();

        $matriz = [];
        foreach ($asignaciones as $asig) {
            $matriz[$asig->dia][$asig->bloque] = $asig;
        }

        return [
            'bloques'      => $bloques,
            'dias'         => $dias,
            'matriz'       => $matriz,
            'asignaciones' => $asignaciones,
        ];
    }
}
