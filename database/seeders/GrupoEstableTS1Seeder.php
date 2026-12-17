<?php

namespace Database\Seeders;

use App\Enums\TipoAsignacionNota;
use App\Models\AnioEscolar;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\DetalleDocenteEstudio;
use App\Models\Docente;
use App\Models\DocenteAreaGrado;
use App\Models\Grado;
use App\Models\GrupoEstable;
use App\Models\User;
use Illuminate\Database\Seeder;

class GrupoEstableTS1Seeder extends Seeder
{
    /**
     * Siembra una oferta de Grupo Estable (CargaAcademica tipo = grupo_estable)
     * asignada al docente de prueba para el panel "Mis Grupos Estables" (TS1).
     */
    public function run(): void
    {
        $this->command?->info('Iniciando GrupoEstableTS1Seeder...');

        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        if (!$anioActivo) {
            $this->command?->warn('No se encontró año escolar activo para GrupoEstableTS1Seeder.');
            return;
        }

        $calendario = CalendarioAcademico::firstOrCreate(
            ['anio_escolar_id' => $anioActivo->id],
            ['estado' => 'confirmado', 'fecha_confirmacion' => now()]
        );

        $userDocente = User::role('Docente')
            ->whereHas('persona.docente', fn($q) => $q->where('status', true))
            ->with('persona.docente')
            ->first();

        $docente = $userDocente?->persona?->docente
            ?? Docente::where('status', true)->first();

        $grupo = GrupoEstable::where('nombre_grupo_estable', 'like', '%Ajedrez%')->first()
            ?? GrupoEstable::where('status', true)->first();

        $grado = Grado::where('numero_grado', '1')->first()
            ?? Grado::where('status', true)->first();

        if (!$docente || !$grupo || !$grado) {
            $this->command?->warn('Faltan datos base (docente, grupo estable o grado) para GrupoEstableTS1Seeder.');
            return;
        }

        $detalleEstudio = DetalleDocenteEstudio::where('docente_id', $docente->id)
            ->where('status', true)
            ->first();

        $docenteAreaGrado = null;
        if ($detalleEstudio) {
            $docenteAreaGrado = DocenteAreaGrado::firstOrCreate(
                [
                    'docente_estudio_realizado_id' => $detalleEstudio->id,
                    'grupo_estable_id' => $grupo->id,
                    'tipo_asignacion' => 'grupo_estable',
                ],
                [
                    'grado_grupo_estable_id' => $grado->id,
                    'status' => true,
                ]
            );
        }

        CargaAcademica::updateOrCreate(
            [
                'calendario_academico_id' => $calendario->id,
                'grupo_estable_id' => $grupo->id,
                'tipo' => TipoAsignacionNota::GrupoEstable,
            ],
            [
                'docente_id' => $docente->id,
                'area_formacion_id' => null,
                'grado_seccion_id' => null,
                'docente_area_grado_id' => $docenteAreaGrado?->id,
                'activa' => true,
                'sincronizada_at' => now(),
            ]
        );

        $this->command?->info("✓ Grupo Estable '{$grupo->nombre_grupo_estable}' sembrado para docente ID {$docente->id}.");
    }
}
