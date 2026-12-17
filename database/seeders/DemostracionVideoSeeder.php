<?php

namespace Database\Seeders;

use App\Enums\TipoAsignacionNota;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\AsignacionNotaMiembro;
use App\Models\Aula;
use App\Models\CalendarioAcademico;
use App\Models\CargaAcademica;
use App\Models\Docente;
use App\Models\DocenteGuia;
use App\Models\DocenteIndisponibilidad;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\GradoSeccion;
use App\Models\GrupoEstable;
use App\Models\Inscripcion;
use App\Models\Representante;
use App\Models\Seccion;
use App\Models\User;
use App\Models\seccion_aula;
use Illuminate\Database\Seeder;

class DemostracionVideoSeeder extends Seeder
{
    /**
     * Prepara un escenario completo de demostración para TS0, TS1, TS2, TS3 y TS4.
     */
    public function run(): void
    {
        $this->command?->info('Iniciando DemostracionVideoSeeder...');

        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])->first();
        if (! $anioActivo) {
            $this->command?->warn('No se encontró año escolar activo para DemostracionVideoSeeder.');
            return;
        }

        // 1. Fechas del Calendario (Hitos)
        $calendario = CalendarioAcademico::firstOrCreate(
            ['anio_escolar_id' => $anioActivo->id],
            ['estado' => 'confirmado', 'fecha_confirmacion' => now()]
        );

        $calendario->update([
            'fecha_apertura_disponibilidad' => now()->toDateString(),
            'fecha_cierre_disponibilidad' => now()->addDays(7)->toDateString(),
            'fecha_apertura_oferta_grupos' => now()->subDays(2)->toDateString(),
            'fecha_cierre_oferta_grupos' => now()->addDays(5)->toDateString(),
            'fecha_apertura_inscripcion_grupos' => now()->subDay()->toDateString(),
            'fecha_cierre_inscripcion_grupos' => now()->addDays(5)->toDateString(),
        ]);

        // Docente de prueba
        $userDocente = User::where('email', 'docente@example.com')->with('persona.docente')->first()
            ?? User::role('Docente')->whereHas('persona.docente', fn ($q) => $q->where('status', true))->with('persona.docente')->first();

        $docentePrueba = $userDocente?->persona?->docente
            ?? Docente::where('status', true)->first();

        $representante1 = Representante::find(1);
        $madre2 = Representante::find(2);
        $grado1 = Grado::where('numero_grado', '1')->first() ?? Grado::where('status', true)->first();

        // 2. Secciones (TS3) y Aulas Regulares para TODAS las secciones activas (incluyendo Percentil)
        $todasSecciones = Seccion::where('status', true)->orderBy('id')->get();
        $aulasRegulares = Aula::where('status', true)->where('tipo_aula', 'Aula Regular')->orderBy('id_aula')->get();
        if ($aulasRegulares->isEmpty()) {
            $aulasRegulares = Aula::where('status', true)->orderBy('id_aula')->get();
        }

        foreach ($todasSecciones as $idx => $sec) {
            if ($aulasRegulares->isEmpty()) {
                break;
            }
            $tieneAula = seccion_aula::where('id_seccion', $sec->id)->where('status', true)->exists();
            if (! $tieneAula) {
                $aula = $aulasRegulares->get($idx % $aulasRegulares->count());
                seccion_aula::updateOrCreate(
                    ['id_seccion' => $sec->id],
                    ['id_aula' => $aula->id_aula, 'status' => true]
                );
            }
        }

        $secciones = $todasSecciones->take(2);

        $seccionA = $secciones->get(0);
        $seccionB = $secciones->get(1);

        // Asegurar inscripciones activas en 2026-2027 para Carlos Pérez, Luis Martínez y 2 más en Sección B
        $alumnos = Alumno::with('persona')->orderBy('id')->take(4)->get();
        if ($grado1 && $seccionA && $alumnos->isNotEmpty()) {
            $asignacionesDemo = [
                ['alumno' => $alumnos->get(0), 'seccion' => $seccionA, 'numero_lista' => 1],
                ['alumno' => $alumnos->get(2) ?? $alumnos->get(1), 'seccion' => $seccionA, 'numero_lista' => 2],
                ['alumno' => $alumnos->get(1), 'seccion' => $seccionB ?? $seccionA, 'numero_lista' => 1],
                ['alumno' => $alumnos->get(3), 'seccion' => $seccionB ?? $seccionA, 'numero_lista' => 2],
            ];

            foreach ($asignacionesDemo as $item) {
                if (! $item['alumno'] || ! $item['seccion']) {
                    continue;
                }

                $insc = Inscripcion::firstOrCreate(
                    [
                        'anio_escolar_id' => $anioActivo->id,
                        'alumno_id' => $item['alumno']->id,
                    ],
                    [
                        'grado_id' => $grado1->id,
                        'seccion_id' => $item['seccion']->id,
                        'padre_id' => $representante1?->id,
                        'madre_id' => $madre2?->id,
                        'representante_legal_id' => $representante1?->id,
                        'tipo_inscripcion' => 'nuevo_ingreso',
                        'estado_documentos' => 'Completo',
                        'acepta_normas_contrato' => true,
                        'status' => 'Activo',
                    ]
                );

                // Garantizar que esté activo, en la sección indicada y con numero_lista único en esa sección
                $numeroLista = $item['numero_lista'];
                $ocupado = Inscripcion::where('seccion_id', $item['seccion']->id)
                    ->where('numero_lista', $numeroLista)
                    ->where('id', '!=', $insc->id)
                    ->exists();

                if ($ocupado) {
                    $maxSeccion = (int) Inscripcion::where('seccion_id', $item['seccion']->id)->max('numero_lista');
                    $numeroLista = $maxSeccion + 1;
                }

                $insc->update([
                    'seccion_id' => $item['seccion']->id,
                    'padre_id' => $insc->padre_id ?? $representante1?->id,
                    'madre_id' => $insc->madre_id ?? $madre2?->id,
                    'representante_legal_id' => $insc->representante_legal_id ?? $representante1?->id,
                    'fecha_retiro' => null,
                    'motivo_retiro' => null,
                    'status' => 'Activo',
                    'numero_lista' => $numeroLista,
                ]);
            }
        }

        // 3. Disponibilidad Docente (TS4)
        if ($docentePrueba) {
            DocenteIndisponibilidad::where('docente_id', $docentePrueba->id)
                ->where('anio_escolar_id', $anioActivo->id)
                ->delete();

            $solicitudes = [
                ['dia' => 1, 'bloque' => 1, 'tipo' => 'prohibido', 'estado' => 'pendiente', 'motivo' => 'Cita médica'],
                ['dia' => 2, 'bloque' => 2, 'tipo' => 'prohibido', 'estado' => 'pendiente', 'motivo' => 'Trámite personal'],
                ['dia' => 4, 'bloque' => 5, 'tipo' => 'prohibido', 'estado' => 'aprobada', 'motivo' => 'Reunión de coordinación'],
            ];

            foreach ($solicitudes as $sol) {
                DocenteIndisponibilidad::create([
                    'docente_id' => $docentePrueba->id,
                    'anio_escolar_id' => $anioActivo->id,
                    'calendario_academico_id' => $calendario->id,
                    'dia' => $sol['dia'],
                    'bloque' => $sol['bloque'],
                    'tipo' => $sol['tipo'],
                    'estado' => $sol['estado'],
                    'motivo' => $sol['motivo'],
                ]);
            }
        }

        // 4. Grupos Estables (TS1)
        if ($docentePrueba) {
            $grupoAjedrez = GrupoEstable::where('nombre_grupo_estable', 'like', '%Ajedrez%')->first()
                ?? GrupoEstable::firstOrCreate(
                    ['nombre_grupo_estable' => 'Club de Ajedrez'],
                    ['codigo' => 'GE-AJ', 'status' => true]
                );

            $cargaGrupo = CargaAcademica::where('calendario_academico_id', $calendario->id)
                ->where('docente_id', $docentePrueba->id)
                ->where('tipo', TipoAsignacionNota::GrupoEstable)
                ->where('activa', true)
                ->first();

            if (! $cargaGrupo) {
                $cargaGrupo = CargaAcademica::create([
                    'calendario_academico_id' => $calendario->id,
                    'docente_id' => $docentePrueba->id,
                    'tipo' => TipoAsignacionNota::GrupoEstable,
                    'grupo_estable_id' => $grupoAjedrez->id,
                    'docente_area_grado_id' => null,
                    'activa' => true,
                ]);
            }

            $inscCarlos = Inscripcion::activos()
                ->where('anio_escolar_id', $anioActivo->id)
                ->whereHas('alumno.persona', fn ($q) => $q->where('primer_nombre', 'Carlos')->where('primer_apellido', 'Pérez'))
                ->first();

            if ($inscCarlos) {
                AsignacionNotaMiembro::firstOrCreate(
                    [
                        'inscripcion_id' => $inscCarlos->id,
                        'calendario_academico_id' => $calendario->id,
                    ],
                    [
                        'carga_academica_id' => $cargaGrupo->id,
                    ]
                );
            }

            // Dejar a Luis Martínez sin grupo estable para demostrar "Inscribir Grupo"
            $inscLuis = Inscripcion::activos()
                ->where('anio_escolar_id', $anioActivo->id)
                ->whereHas('alumno.persona', fn ($q) => $q->where('primer_nombre', 'Luis')->where('primer_apellido', 'Martínez'))
                ->first();

            if ($inscLuis) {
                AsignacionNotaMiembro::where('inscripcion_id', $inscLuis->id)
                    ->where('calendario_academico_id', $calendario->id)
                    ->delete();
            }
        }

        // 5. Docente Guía (TS2) en Sección A
        if ($docentePrueba && $seccionA) {
            DocenteGuia::updateOrCreate(
                [
                    'calendario_academico_id' => $calendario->id,
                    'seccion_id' => $seccionA->id,
                ],
                [
                    'docente_id' => $docentePrueba->id,
                ]
            );
        }

        // 6. Completar Carga Académica faltante (ej. secciones creadas por Percentil / TS3) para habilitar el Generador de Horarios
        $docentesActivos = Docente::where('status', true)->orderBy('id')->get();
        if ($docentesActivos->isNotEmpty()) {
            $bloquesPorDocente = [];
            foreach ($docentesActivos as $d) {
                $bloquesPorDocente[$d->id] = 0;
            }

            $cargasActuales = CargaAcademica::where('calendario_academico_id', $calendario->id)
                ->where('tipo', TipoAsignacionNota::Area)
                ->where('activa', true)
                ->with('areaFormacion')
                ->get();

            foreach ($cargasActuales as $ca) {
                if (isset($bloquesPorDocente[$ca->docente_id])) {
                    $bloquesPorDocente[$ca->docente_id] += (int) ($ca->areaFormacion?->bloques_semanales ?? 0);
                }
            }

            foreach ($todasSecciones as $sec) {
                $gradoSeccion = GradoSeccion::firstOrCreate(
                    [
                        'grado_id' => $sec->grado_id,
                        'seccion_id' => $sec->id,
                    ],
                    [
                        'status' => true,
                    ]
                );

                // Si esta sección ya tiene cargas académicas sembradas (ej. por CargaAcademicaTS0Seeder), no duplicar
                $tieneCargas = CargaAcademica::where('calendario_academico_id', $calendario->id)
                    ->where('grado_seccion_id', $gradoSeccion->id)
                    ->where('tipo', TipoAsignacionNota::Area)
                    ->where('activa', true)
                    ->exists();

                if ($tieneCargas) {
                    continue;
                }

                // Tomar las áreas oficiales desde una sección de referencia del mismo grado que ya tenga carga académica
                $areaIds = CargaAcademica::where('calendario_academico_id', $calendario->id)
                    ->where('tipo', TipoAsignacionNota::Area)
                    ->where('activa', true)
                    ->whereHas('gradoSeccion', fn ($q) => $q->where('grado_id', $sec->grado_id))
                    ->pluck('area_formacion_id')
                    ->unique()
                    ->values();

                if ($areaIds->isEmpty()) {
                    $areaIds = GradoAreaFormacion::where('grado_id', $sec->grado_id)
                        ->where('status', true)
                        ->pluck('area_formacion_id')
                        ->unique()
                        ->values();
                }

                $areas = AreaFormacion::whereIn('id', $areaIds)->where('status', true)->get();

                foreach ($areas as $area) {
                    $existe = CargaAcademica::where('calendario_academico_id', $calendario->id)
                        ->where('grado_seccion_id', $gradoSeccion->id)
                        ->where('area_formacion_id', $area->id)
                        ->where('tipo', TipoAsignacionNota::Area)
                        ->where('activa', true)
                        ->exists();

                    if ($existe) {
                        continue;
                    }

                    // Elegir el docente con menor carga actual
                    asort($bloquesPorDocente);
                    $docenteElegidoId = array_key_first($bloquesPorDocente);

                    CargaAcademica::create([
                        'calendario_academico_id' => $calendario->id,
                        'docente_id' => $docenteElegidoId,
                        'tipo' => TipoAsignacionNota::Area,
                        'area_formacion_id' => $area->id,
                        'grado_seccion_id' => $gradoSeccion->id,
                        'activa' => true,
                        'sincronizada_at' => now(),
                    ]);

                    $bloquesPorDocente[$docenteElegidoId] += (int) ($area->bloques_semanales ?? 0);
                }
            }
        }

        $this->command?->info('✓ DemostracionVideoSeeder ejecutado correctamente.');
    }
}
