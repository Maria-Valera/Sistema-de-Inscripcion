<?php

namespace App\Services\Notas;

use App\Models\AnioEscolar;
use App\Models\AutoridadFirmante;
use App\Models\Inscripcion;
use App\Models\Institucion;
use App\Models\Persona;
use Illuminate\Support\Facades\Schema;

/**
 * Construye los datos para:
 * - Constancia de Estudios oficial (PDF).
 * - Estadística Demográfica por Edad, Sexo y Nacionalidad (Web + PDF).
 */
class ReporteInstitucionalService
{
    private const MESES_ES = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    /** Columnas exactas del cuadro demográfico oficial del liceo. */
    public const CLAVES_EDAD = [
        'm_lt12', 'f_lt12',
        'm_12', 'f_12', 'm_13', 'f_13', 'm_14', 'f_14',
        'm_15', 'f_15', 'm_16', 'f_16', 'm_17', 'f_17',
        'm_18', 'f_18', 'm_19', 'f_19', 'm_20', 'f_20',
        'm_gt20', 'f_gt20',
    ];

    /**
     * Datos completos para la Constancia de Estudios PDF de una inscripción.
     */
    public function datosConstanciaEstudio(Inscripcion $inscripcion): array
    {
        $inscripcion->loadMissing([
            'anioEscolar',
            'grado',
            'seccion',
            'alumno.persona.tipoDocumento',
        ]);

        $anio = $inscripcion->anioEscolar;
        $institucion = Institucion::plantelActivo();
        $institucion?->loadMissing(['director.tipoDocumento', 'localidad.municipio.estado']);

        // Prioridad: AutoridadFirmante (cargo = 'director') del año escolar; fallback: director de Institucion
        $autoridadDirector = $anio
            ? AutoridadFirmante::with('persona.tipoDocumento')
                ->where('anio_escolar_id', $anio->id)
                ->where('cargo', 'director')
                ->first()
            : null;

        $personaDirector = $autoridadDirector?->persona ?? $institucion?->director;
        $directorEncargado = (bool) ($autoridadDirector?->encargado ?? $institucion?->director_encargado ?? false);

        $directorNombre = $this->formatearApellidoNombre($personaDirector) ?: 'Director(a) del Plantel';
        $directorPrefijoDoc = strtoupper($personaDirector?->tipoDocumento?->nombre ?? 'V');
        $directorCedula = $this->formatearCedula($personaDirector?->numero_documento);
        $directorCargo = $directorEncargado ? 'Director (E)' : 'Director';

        $personaEst = $inscripcion->alumno?->persona;
        $estNombre = mb_strtoupper($this->formatearApellidoNombre($personaEst));
        $estPrefijoDoc = strtoupper($personaEst?->tipoDocumento?->nombre ?? 'V');
        $estCedula = $this->formatearCedula($personaEst?->numero_documento);

        $municipio = $institucion?->localidad?->municipio?->nombre_municipio ?? 'Araure';
        $estado = $institucion?->localidad?->municipio?->estado?->nombre_estado ?? 'Portuguesa';
        $ciudad = $municipio;

        $hoy = now('America/Caracas');

        return [
            'inscripcion' => $inscripcion,
            'anio' => $anio,
            'institucion' => $institucion,
            'logo_path' => $this->resolverLogoPath($institucion),
            'director_nombre' => $directorNombre,
            'director_prefijo' => $directorPrefijoDoc,
            'director_cedula' => $directorCedula,
            'director_cargo' => $directorCargo,
            'estudiante_nombre' => $estNombre,
            'estudiante_prefijo' => $estPrefijoDoc,
            'estudiante_cedula' => $estCedula,
            'grado_nombre' => $inscripcion->grado?->nombre_grado ?? '—',
            'seccion_nombre' => $inscripcion->seccion?->nombre ?? '—',
            'periodo_escolar' => $anio
                ? $anio->inicio_anio_escolar->format('Y') . '-' . $anio->cierre_anio_escolar->format('Y')
                : '—',
            'municipio' => $municipio,
            'estado' => $estado,
            'ciudad' => $ciudad,
            'dia_expedicion' => str_pad((string) $hoy->day, 2, '0', STR_PAD_LEFT),
            'mes_expedicion' => self::MESES_ES[(int) $hoy->month] ?? $hoy->format('F'),
            'anio_expedicion' => $hoy->format('Y'),
        ];
    }

    /**
     * Estadística Demográfica consolidada por Grado/Mención/Plan de Estudio:
     * cruce de Nacionalidad (Ven/Ext) x Sexo (Mas/Fem) x Rango de Edad (<12, 12..20, >20).
     */
    public function datosEstadisticaDemografica(AnioEscolar $anio, ?int $soloGradoId = null): array
    {
        $institucion = Institucion::plantelActivo();

        $query = Inscripcion::with([
            'grado',
            'seccion.mencion',
            'seccion.pensum',
            'alumno.persona.genero',
            'alumno.persona.tipoDocumento',
        ])
            ->where('anio_escolar_id', $anio->id)
            ->whereIn('status', ['Activo', '1', 1]);

        if (Schema::hasColumn('inscripcions', 'fecha_retiro')) {
            $query->whereNull('fecha_retiro');
        }

        if ($soloGradoId) {
            $query->where('grado_id', $soloGradoId);
        }

        $inscripciones = $query->get();

        $grupos = [];

        foreach ($inscripciones as $insc) {
            $grado = $insc->grado;
            $seccion = $insc->seccion;
            $persona = $insc->alumno?->persona;

            $gradoId = (int) ($grado?->id ?? 0);
            $numGrado = (int) preg_replace('/\D+/', '', (string) ($grado?->numero_grado ?? '99'));
            $gradoEtiqueta = $grado?->nombre_grado ?? 'Sin Grado';
            $gradoCorto = $numGrado > 0 && $numGrado < 99 ? "{$numGrado}B" : $gradoEtiqueta;
            $mencion = $seccion?->nombre_mencion_boletin ?? '*****';
            $planCodigo = $seccion?->pensum?->codigo ?? '—';

            $claveGrupo = "{$numGrado}_{$gradoId}_{$mencion}_{$planCodigo}";

            if (! isset($grupos[$claveGrupo])) {
                $grupos[$claveGrupo] = [
                    'orden' => sprintf('%02d_%s_%s', $numGrado, $planCodigo, $mencion),
                    'grado_nombre' => $gradoEtiqueta,
                    'grado_corto' => $gradoCorto,
                    'mencion' => $mencion,
                    'cod_plan' => $planCodigo,
                    'secciones_ids' => [],
                    'total' => 0,
                    'ven_mas' => 0,
                    'ext_mas' => 0,
                    'ven_fem' => 0,
                    'ext_fem' => 0,
                    'edades' => array_fill_keys(self::CLAVES_EDAD, 0),
                ];
            }

            if ($seccion?->id) {
                $grupos[$claveGrupo]['secciones_ids'][$seccion->id] = true;
            }

            $grupos[$claveGrupo]['total']++;

            $esFemenino = $this->esFemenino($persona?->genero?->genero);
            $esExtranjero = $this->esExtranjero($persona?->tipoDocumento?->nombre);

            if ($esFemenino) {
                $esExtranjero
                    ? $grupos[$claveGrupo]['ext_fem']++
                    : $grupos[$claveGrupo]['ven_fem']++;
            } else {
                $esExtranjero
                    ? $grupos[$claveGrupo]['ext_mas']++
                    : $grupos[$claveGrupo]['ven_mas']++;
            }

            $edad = $persona?->fecha_nacimiento ? (int) $persona->fecha_nacimiento->age : null;
            if ($edad !== null) {
                $pref = $esFemenino ? 'f' : 'm';
                $colEdad = match (true) {
                    $edad < 12 => "{$pref}_lt12",
                    $edad > 20 => "{$pref}_gt20",
                    default => "{$pref}_{$edad}",
                };
                if (isset($grupos[$claveGrupo]['edades'][$colEdad])) {
                    $grupos[$claveGrupo]['edades'][$colEdad]++;
                }
            }
        }

        $filas = collect($grupos)
            ->sortBy('orden')
            ->map(function (array $g) {
                $g['num_secciones'] = count($g['secciones_ids']);
                unset($g['secciones_ids']);

                return $g;
            })
            ->values();

        $totales = [
            'num_secciones' => $filas->sum('num_secciones'),
            'total' => $filas->sum('total'),
            'ven_mas' => $filas->sum('ven_mas'),
            'ext_mas' => $filas->sum('ext_mas'),
            'ven_fem' => $filas->sum('ven_fem'),
            'ext_fem' => $filas->sum('ext_fem'),
            'edades' => [],
        ];

        foreach (self::CLAVES_EDAD as $cl) {
            $totales['edades'][$cl] = $filas->sum(fn (array $f) => $f['edades'][$cl] ?? 0);
        }

        return [
            'anio' => $anio,
            'institucion' => $institucion,
            'logo_path' => $this->resolverLogoPath($institucion),
            'filas' => $filas,
            'totales' => $totales,
            'fecha_emision' => now('America/Caracas')->format('d/m/Y'),
            'hora_emision' => now('America/Caracas')->format('H:i:s'),
        ];
    }

    private function esFemenino(?string $genero): bool
    {
        $g = mb_strtolower(trim((string) $genero));

        return str_starts_with($g, 'f') || str_contains($g, 'fem') || str_contains($g, 'muj');
    }

    private function esExtranjero(?string $tipoDoc): bool
    {
        $t = mb_strtolower(trim((string) $tipoDoc));

        return $t === 'e' || str_starts_with($t, 'ext') || str_contains($t, 'pasap');
    }

    private function formatearApellidoNombre(?Persona $p): string
    {
        if (! $p) {
            return '';
        }

        $apellidos = trim(implode(' ', array_filter([$p->primer_apellido, $p->segundo_apellido])));
        $nombres = trim(implode(' ', array_filter([$p->primer_nombre, $p->segundo_nombre])));

        if ($apellidos !== '' && $nombres !== '') {
            return "{$apellidos}, {$nombres}";
        }

        return trim("{$apellidos} {$nombres}");
    }

    private function formatearCedula(?string $raw): string
    {
        $limpia = preg_replace('/\D+/', '', (string) $raw);
        if ($limpia === '') {
            return (string) ($raw ?: '—');
        }

        return number_format((int) $limpia, 0, ',', '.');
    }

    private function resolverLogoPath(?Institucion $institucion): ?string
    {
        $candidatos = array_filter([
            $institucion?->logo_ruta ? public_path($institucion->logo_ruta) : null,
            public_path('images/logo-liceo.png'),
            public_path('img/Liceo_logo.png'),
        ]);

        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        return null;
    }
}
