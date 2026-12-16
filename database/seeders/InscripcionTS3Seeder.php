<?php

namespace Database\Seeders;

use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\ExpresionLiteraria;
use App\Models\Grado;
use App\Models\Inscripcion;
use App\Models\InscripcionNuevoIngreso;
use App\Models\InstitucionProcedencia;
use App\Services\SectionDistributorService;
use Illuminate\Database\Seeder;

class InscripcionTS3Seeder extends Seeder
{
    /**
     * Ejecuta la distribución de secciones y asignación de número de lista (TS3)
     * usando SectionDistributorService, dejando 1 estudiante retirado como prueba.
     */
    public function run(): void
    {
        $this->command?->info('Iniciando InscripcionTS3Seeder...');

        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        $grado = Grado::where('numero_grado', 1)->first();

        if (!$anioActivo || !$grado) {
            $this->command?->warn('No se encontró año escolar activo o 1er Año para ejecutar InscripcionTS3Seeder.');
            return;
        }

        // Si el año activo aún no tiene inscripciones de 1er Año, sembramos 3 de prueba con alumnos existentes
        $existenEnAnioActivo = Inscripcion::where('anio_escolar_id', $anioActivo->id)
            ->where('grado_id', $grado->id)
            ->whereIn('status', ['Activo', 'Pendiente'])
            ->exists();

        if (!$existenEnAnioActivo) {
            $institucionId = InstitucionProcedencia::value('id');
            $expresionId = ExpresionLiteraria::value('id');
            $alumnos = Alumno::take(3)->get();

            if ($institucionId && $expresionId) {
                $padreId = \App\Models\Representante::find(1)?->id;
                $madreId = \App\Models\Representante::find(2)?->id;

                foreach ($alumnos as $alumno) {
                    $inscripcion = Inscripcion::firstOrCreate(
                        [
                            'anio_escolar_id' => $anioActivo->id,
                            'alumno_id' => $alumno->id,
                        ],
                        [
                            'grado_id' => $grado->id,
                            'padre_id' => $padreId,
                            'madre_id' => $madreId,
                            'representante_legal_id' => $padreId,
                            'tipo_inscripcion' => 'nuevo_ingreso',
                            'estado_documentos' => 'Completo',
                            'acepta_normas_contrato' => true,
                            'status' => 'Activo',
                        ]
                    );

                    InscripcionNuevoIngreso::firstOrCreate(
                        ['inscripcion_id' => $inscripcion->id],
                        [
                            'institucion_procedencia_id' => $institucionId,
                            'expresion_literaria_id' => $expresionId,
                            'anio_egreso' => '2026-07-15',
                        ]
                    );
                }
            }
        }

        // Numerar también inscripciones previas que ya tengan sección asignada sin numero_lista
        $seccionesPrevias = Inscripcion::whereNotNull('seccion_id')
            ->whereNull('numero_lista')
            ->with('alumno.persona')
            ->get()
            ->groupBy('seccion_id');

        foreach ($seccionesPrevias as $seccionId => $grupo) {
            $maxActual = (int) Inscripcion::where('seccion_id', $seccionId)->max('numero_lista');
            $ordenadas = $grupo->sortBy(function (Inscripcion $ins) {
                $p = $ins->alumno?->persona;
                return mb_strtolower(trim($p->primer_apellido ?? '') . '|' . trim($p->segundo_apellido ?? '') . '|' . trim($p->primer_nombre ?? ''));
            })->values();

            foreach ($ordenadas as $idx => $ins) {
                $ins->update(['numero_lista' => $maxActual + $idx + 1]);
            }
        }

        try {
            $resultado = app(SectionDistributorService::class)->procesarGrado($grado);
            $this->command?->info("✓ Secciones procesadas: {$resultado['total_secciones']}, estudiantes numerados: {$resultado['estudiantes_procesados']}.");

            $secciones = \App\Models\Seccion::where('ejecucion_percentil_id', $resultado['ejecucion_id'])
                ->where('estado', 'abierta')
                ->get();

            foreach ($secciones as $seccion) {
                $seccion->cerrarSeccion();
            }
        } catch (\Throwable $e) {
            $this->command?->warn("No se pudo ejecutar SectionDistributorService en seeder: {$e->getMessage()}");
            return;
        }

        // Dejar 1 estudiante retirado como prueba (sin renumerar los demás)
        $inscripcionARetirar = Inscripcion::activos()
            ->where('anio_escolar_id', $anioActivo->id)
            ->where('grado_id', $grado->id)
            ->whereNotNull('seccion_id')
            ->whereNotNull('numero_lista')
            ->orderBy('numero_lista', 'desc')
            ->first();

        if ($inscripcionARetirar) {
            $inscripcionARetirar->retirar(
                'Retiro de prueba sembrado para TS3 (cambio de domicilio)',
                now()->toDateString()
            );
            $this->command?->info("✓ Estudiante inscripción #{$inscripcionARetirar->id} (N° lista {$inscripcionARetirar->numero_lista}) marcado como Retirado.");
        }
    }
}
