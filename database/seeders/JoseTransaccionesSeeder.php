<?php

namespace Database\Seeders;

use App\Enums\AccionHistorial;
use App\Enums\EstadoCorte;
use App\Enums\EstadoLapso;
use App\Enums\OrigenNotaLapso;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\Calificacion;
use App\Models\CalificacionHistorial;
use App\Models\CargaAcademica;
use App\Models\CorteNota;
use App\Models\Exoneracion;
use App\Models\Grado;
use App\Models\GradoAreaFormacion;
use App\Models\Inscripcion;
use App\Models\InscripcionProsecucion;
use App\Models\Lapso;
use App\Models\NotaLapso;
use App\Models\NotaLapsoHistorial;
use App\Models\Pensum;
use App\Models\PromocionAnual;
use App\Models\ProsecucionArea;
use App\Models\SolicitudCorreccion;
use App\Models\User;
use App\Services\Notas\NotaCertificadaService;
use App\Services\Notas\RedondeoNotaService;
use Illuminate\Database\Seeder;


class JoseTransaccionesSeeder extends Seeder
{
    public function run(): void
    {
        $anioActivo = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])
            ->orderByDesc('inicio_anio_escolar')
            ->first()
            ?? AnioEscolar::orderByDesc('inicio_anio_escolar')->first();

        if (! $anioActivo) {
            return;
        }

        // Si MariaMaestrosSeeder aún no ha corrido en esta pasada de DatabaseSeeder, esperar a la segunda pasada
        $cortesCerrados = CorteNota::whereHas('corte', fn ($q) => $q->where('estado', EstadoCorte::Cerrado->value))
            ->whereHas('lapso', fn ($q) => $q->where('anio_escolar_id', $anioActivo->id))
            ->with(['lapso', 'cargaAcademica'])
            ->orderBy('id')
            ->get();

        if ($cortesCerrados->isEmpty()) {
            return;
        }

        $admin = User::role('Admin')->first() ?? User::first();
        $solicitante = User::where('id', '!=', $admin?->id)->first() ?? User::role('Docente')->first();

        if (! $admin || ! $solicitante || (int) $admin->id === (int) $solicitante->id) {
            return;
        }

        $this->sembrarTJ1Correcciones($anioActivo, $cortesCerrados, $solicitante, $admin);
        $this->sembrarTJ2Exoneraciones($anioActivo, $solicitante, $admin);
        $this->sembrarTJ3ResultadoYQuedadas($anioActivo, $admin);
        $this->sembrarTJ4NotasCertificadas($anioActivo, $admin);

        $this->command?->info('[JoseTransaccionesSeeder] Datos de prueba de TJ1, TJ2, TJ3 y TJ4 sembrados correctamente.');
    }

    /**
     * TJ1: 2 solicitudes de corrección (una aprobada con historial y una rechazada).
     */
    private function sembrarTJ1Correcciones(
        AnioEscolar $anioActivo,
        $cortesCerrados,
        User $solicitante,
        User $admin
    ): void {
        $cn1 = $cortesCerrados->get(0);
        $cn2 = $cortesCerrados->get(1) ?? $cn1;

        if ($cn1 && ! SolicitudCorreccion::where('corte_nota_id', $cn1->id)->exists()) {
            $notaAnt = (int) $cn1->nota_corte;
            $notaNue = min(20, $notaAnt + 1);

            $solAprobada = SolicitudCorreccion::create([
                'anio_escolar_id' => $anioActivo->id,
                'calificacion_id' => null,
                'corte_nota_id' => $cn1->id,
                'nota_anterior' => $notaAnt,
                'nota_nueva' => $notaNue,
                'motivo' => 'Rectificación por revisión de evaluación escrita (seeder TJ1)',
                'estado' => SolicitudCorreccion::ESTADO_APROBADA,
                'solicitado_por_id' => $solicitante->id,
                'resuelto_por_id' => $admin->id,
                'comentario_resolucion' => 'Aprobada por Control de Estudios tras verificar planilla.',
                'solicitado_at' => now()->subDays(2),
                'resuelto_at' => now()->subDay(),
            ]);

            $cn1->update(['nota_corte' => $notaNue]);

            CalificacionHistorial::create([
                'calificacion_id' => null,
                'corte_nota_id' => $cn1->id,
                'accion' => AccionHistorial::CorreccionAprobada,
                'nota_anterior' => $notaAnt,
                'nota_nueva' => $notaNue,
                'motivo' => $solAprobada->motivo,
                'solicitud_correccion_id' => $solAprobada->id,
                'user_id' => $admin->id,
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subDay(),
            ]);

            $notaLapso = NotaLapso::where('inscripcion_id', $cn1->inscripcion_id)
                ->where('lapso_id', $cn1->lapso_id)
                ->first();

            if ($notaLapso) {
                NotaLapsoHistorial::create([
                    'nota_lapso_id' => $notaLapso->id,
                    'nota_anterior' => $notaLapso->nota_lapso,
                    'nota_nueva' => $notaLapso->nota_lapso,
                    'origen_nuevo' => OrigenNotaLapso::Ajustada,
                    'motivo' => $solAprobada->motivo,
                    'solicitud_correccion_id' => $solAprobada->id,
                    'user_id' => $admin->id,
                    'ip_address' => '127.0.0.1',
                    'created_at' => now()->subDay(),
                ]);
            }
        }

        if ($cn2 && $cn2->id !== $cn1?->id && ! SolicitudCorreccion::where('corte_nota_id', $cn2->id)->exists()) {
            SolicitudCorreccion::create([
                'anio_escolar_id' => $anioActivo->id,
                'calificacion_id' => null,
                'corte_nota_id' => $cn2->id,
                'nota_anterior' => (int) $cn2->nota_corte,
                'nota_nueva' => 19,
                'motivo' => 'Solicitud sin soporte documental completo (seeder TJ1)',
                'estado' => SolicitudCorreccion::ESTADO_RECHAZADA,
                'solicitado_por_id' => $solicitante->id,
                'resuelto_por_id' => $admin->id,
                'comentario_resolucion' => 'Rechazada: no adjunta respaldo de evaluación.',
                'solicitado_at' => now()->subDays(2),
                'resuelto_at' => now()->subDay(),
            ]);
        }
    }

    /**
     * TJ2: Una exoneración solicitada y una aplicada con doble validación (RF-10).
     */
    private function sembrarTJ2Exoneraciones(AnioEscolar $anioActivo, User $solicitante, User $admin): void
    {
        $lapso1 = Lapso::where('anio_escolar_id', $anioActivo->id)->where('numero', 1)->first();
        $inscripciones = Inscripcion::where('anio_escolar_id', $anioActivo->id)
            ->whereNull('fecha_retiro')
            ->orderBy('id')
            ->take(2)
            ->get();

        if (! $lapso1 || $inscripciones->isEmpty()) {
            return;
        }

        $areaEdFis = AreaFormacion::where('nombre_area_formacion', 'Educación Física')->first();

        // Caso 1: Solicitada (área específica)
        $insc1 = $inscripciones->get(0);
        if ($insc1 && ! Exoneracion::where('inscripcion_id', $insc1->id)->where('lapso_id', $lapso1->id)->exists()) {
            Exoneracion::create([
                'anio_escolar_id' => $anioActivo->id,
                'inscripcion_id' => $insc1->id,
                'lapso_id' => $lapso1->id,
                'area_formacion_id' => $areaEdFis?->id,
                'motivo' => 'Reposo médico deportivo por lesión en tobillo (seeder TJ2)',
                'documento_soporte' => 'Reposo médico #001-2026',
                'estado' => Exoneracion::ESTADO_SOLICITADA,
                'solicitado_por_id' => $solicitante->id,
                'solicitado_at' => now()->subDay(),
            ]);
        }

        // Caso 2: Aplicada de lapso completo con doble validación (RF-10)
        $insc2 = $inscripciones->get(1);
        if ($insc2 && ! Exoneracion::where('inscripcion_id', $insc2->id)->where('lapso_id', $lapso1->id)->exists()) {
            $exoAplicada = Exoneracion::create([
                'anio_escolar_id' => $anioActivo->id,
                'inscripcion_id' => $insc2->id,
                'lapso_id' => $lapso1->id,
                'area_formacion_id' => null,
                'motivo' => 'Representación deportiva nacional oficial (seeder TJ2 RF-10)',
                'documento_soporte' => 'Oficio IND-MPPE #45-2026',
                'estado' => Exoneracion::ESTADO_APLICADA,
                'solicitado_por_id' => $solicitante->id,
                'validado_por_id' => $admin->id,
                'aplicado_por_id' => $admin->id,
                'observacion_validacion' => 'Validada por segunda autoridad (RF-10).',
                'solicitado_at' => now()->subDays(3),
                'validado_at' => now()->subDays(2),
                'aplicado_at' => now()->subDay(),
            ]);

            Calificacion::where('inscripcion_id', $insc2->id)
                ->where('lapso_id', $lapso1->id)
                ->update(['exoneracion_id' => $exoAplicada->id]);
        }
    }

    /**
     * TJ3: Estudiantes con 0, 1, 2 y 3 áreas quedadas en prosecucion_areas (oct, dic, ene, jun).
     */
    private function sembrarTJ3ResultadoYQuedadas(AnioEscolar $anioActivo, User $admin): void
    {
        $inscripciones = Inscripcion::where('anio_escolar_id', $anioActivo->id)
            ->whereNull('fecha_retiro')
            ->orderBy('id')
            ->take(4)
            ->get();

        if ($inscripciones->count() < 4) {
            return;
        }

        $grado1 = Grado::orderBy('numero_grado')->first();
        $pensum31059 = Pensum::where('codigo', '31059')->first();
        $mallas = GradoAreaFormacion::where('grado_id', $grado1?->id)
            ->when($pensum31059, fn ($q) => $q->where('pensum_id', $pensum31059->id))
            ->take(4)
            ->get();

        if ($mallas->count() < 3) {
            return;
        }

        $cargas = CargaAcademica::where('activa', true)
            ->whereNotNull('area_formacion_id')
            ->get()
            ->keyBy('area_formacion_id');

        $configs = [
            0 => ['quedadas' => 0, 'estatus' => PromocionAnual::ESTATUS_PROMOVIDO],
            1 => ['quedadas' => 1, 'estatus' => PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE],
            2 => ['quedadas' => 2, 'estatus' => PromocionAnual::ESTATUS_PROMOVIDO_PENDIENTE],
            3 => ['quedadas' => 3, 'estatus' => PromocionAnual::ESTATUS_REPROBADO],
        ];

        $momentos = ['oct', 'dic', 'ene', 'jun'];

        foreach ($configs as $idx => $cfg) {
            $insc = $inscripciones->get($idx);
            if (! $insc) {
                continue;
            }

            $pierdeAnio = $cfg['quedadas'] > 2;

            $pros = InscripcionProsecucion::firstOrCreate(
                ['inscripcion_id' => $insc->id],
                [
                    'anio_escolar_id' => $anioActivo->id,
                    'grado_id' => $insc->grado_id,
                    'seccion_id' => $insc->seccion_id,
                    'promovido' => ! $pierdeAnio,
                    'repite_grado' => $pierdeAnio,
                    'observaciones' => "Escenario {$cfg['quedadas']} áreas quedadas (seeder TJ3)",
                    'acepta_normas_contrato' => true,
                    'status' => 'Activo',
                ]
            );

            foreach ($mallas as $mIdx => $gaf) {
                $esQuedada = $mIdx < $cfg['quedadas'];
                $carga = $cargas->get($gaf->area_formacion_id);

                ProsecucionArea::updateOrCreate(
                    [
                        'inscripcion_prosecucion_id' => $pros->id,
                        'grado_area_formacion_id' => $gaf->id,
                    ],
                    [
                        'inscripcion_id' => $insc->id,
                        'status' => $esQuedada ? ($pierdeAnio ? 'reprobada' : 'pendiente') : 'aprobada',
                        'condicion' => $esQuedada
                            ? ($pierdeAnio ? ProsecucionArea::CONDICION_REPROBADA : ProsecucionArea::CONDICION_QUEDADA)
                            : ProsecucionArea::CONDICION_APROBADA,
                        'tipo_proceso' => $esQuedada ? ProsecucionArea::PROCESO_AREA_QUEDADA : ProsecucionArea::PROCESO_REGULAR,
                        'momento' => $esQuedada ? ($pierdeAnio ? 'jun' : $momentos[$mIdx]) : null,
                        'nota_resultado' => $esQuedada ? ($pierdeAnio ? 7 : 9) : 15,
                        'carga_academica_id' => $carga?->id,
                    ]
                );
            }

            PromocionAnual::updateOrCreate(
                ['inscripcion_id' => $insc->id],
                [
                    'anio_escolar_id' => $anioActivo->id,
                    'grado_id' => $insc->grado_id,
                    'seccion_id' => $insc->seccion_id,
                    'estatus' => $cfg['estatus'],
                    'areas_aprobadas' => max(0, $mallas->count() - $cfg['quedadas']),
                    'areas_reprobadas' => $cfg['quedadas'],
                    'procesado_por_id' => $admin->id,
                    'procesado_at' => now(),
                ]
            );
        }
    }

    /**
     * TJ4: Un estudiante con 1ro y 2do en 31059 que pasa al 31060 generando nota_certificadas.
     */
    private function sembrarTJ4NotasCertificadas(AnioEscolar $anioActivo, User $admin): void
    {
        $pensum31059 = Pensum::where('codigo', '31059')->first();
        $pensum31060 = Pensum::where('codigo', '31060')->first();

        if (! $pensum31059 || ! $pensum31060) {
            return;
        }

        // Usar notas oficiales cerradas del año anterior o del año activo para convertir 31059 -> 31060
        $anioConNotas = AnioEscolar::whereHas('lapsos', fn ($q) => $q->where('estado', EstadoLapso::Cerrado->value))
            ->orderByDesc('inicio_anio_escolar')
            ->first()
            ?? $anioActivo;

        $inscripcion = Inscripcion::where('anio_escolar_id', $anioConNotas->id)
            ->whereNull('fecha_retiro')
            ->whereIn('grado_id', [1, 2])
            ->first()
            ?? Inscripcion::where('anio_escolar_id', $anioActivo->id)->whereNull('fecha_retiro')->first();

        if (! $inscripcion) {
            return;
        }

        $ultimoLapso = Lapso::where('anio_escolar_id', $inscripcion->anio_escolar_id)
            ->orderByDesc('numero')
            ->first();

        if (! $ultimoLapso || ! NotaLapso::where('inscripcion_id', $inscripcion->id)->where('lapso_id', $ultimoLapso->id)->exists()) {
            return;
        }

        // En el seeder instanciamos el servicio saltando temporalmente si está en año anterior de solo lectura:
        // generamos la conversión directamente vía el algoritmo oficial si el año es distinto al activo seleccionado
        $service = new NotaCertificadaService(new RedondeoNotaService());
        try {
            $service->generarParaEstudiante($inscripcion, $pensum31060, $admin, $pensum31059->id);
        } catch (\DomainException) {
            // Si AnioEscolarSeleccionado apunta a otro año durante el seeder CLI, no bloquea el seed completo.
        }
    }
}
