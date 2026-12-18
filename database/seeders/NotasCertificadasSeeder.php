<?php

namespace Database\Seeders;

use App\Enums\EstadoNotaLapso;
use App\Enums\OrigenNotaLapso;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AreaFormacion;
use App\Models\Grado;
use App\Models\Inscripcion;
use App\Models\Lapso;
use App\Models\Mencion;
use App\Models\NotaLapso;
use App\Models\Pensum;
use App\Models\Persona;
use App\Models\Reparacion;
use App\Models\Seccion;
use App\Models\User;
use App\Services\Notas\NotaCertificadaService;
use App\Services\Notas\RedondeoNotaService;
use DomainException;
use Illuminate\Database\Seeder;

/**
 * Estudiantes de 1.er y 2.do año en el plan 31059 con notas definitivas del último lapso,
 * y las notas certificadas ya emitidas hacia el plan 31060 (Circular 01).
 */
class NotasCertificadasSeeder extends Seeder
{
    /**
     * Áreas del plan 31059 que alimentan las reglas de conversión (ids de MallaCurricularSeeder).
     */
    private const AREAS_ORIGEN = [1, 2, 3, 5, 6, 7, 8, 13, 14];

    public function run(): void
    {
        $anio = AnioEscolar::whereIn('status', ['Activo', 'Extendido'])
            ->orderByDesc('inicio_anio_escolar')
            ->first();

        $pensumOrigen = Pensum::where('codigo', '31059')->first();
        $pensumDestino = Pensum::where('codigo', '31060')->first();
        $usuario = User::role('Admin')->first() ?? User::query()->orderBy('id')->first();
        $lapso = $anio
            ? Lapso::where('anio_escolar_id', $anio->id)->orderByDesc('numero')->first()
            : null;

        if (! $anio || ! $pensumOrigen || ! $pensumDestino || ! $usuario || ! $lapso) {
            $this->command?->warn('[NotasCertificadasSeeder] Faltan año activo, pensums 31059/31060, usuario o lapsos. Ejecute los seeders base primero.');

            return;
        }

        $areasFaltantes = collect(self::AREAS_ORIGEN)
            ->reject(fn (int $id) => AreaFormacion::whereKey($id)->exists());

        if ($areasFaltantes->isNotEmpty()) {
            $this->command?->warn('[NotasCertificadasSeeder] Faltan áreas de la malla ('. $areasFaltantes->implode(', ') .'). Ejecute MallaCurricularSeeder.');

            return;
        }

        $tipoDocumentoId = (int) (Persona::query()->value('tipo_documento_id') ?: 1);
        $generoF = (int) (Persona::query()->where('genero_id', 2)->value('genero_id') ?: 2);
        $generoM = (int) (Persona::query()->where('genero_id', 1)->value('genero_id') ?: 1);
        $mencionId = Mencion::where('codigo', '01')->value('id');

        $estudiantes = [
            [
                'cedula' => '30111222',
                'primer_nombre' => 'Sofía',
                'segundo_nombre' => 'Valentina',
                'primer_apellido' => 'Mendoza',
                'segundo_apellido' => 'Pérez',
                'genero_id' => $generoF,
                'nacimiento' => '2011-03-14',
                'grado' => '1',
                'notas' => [1 => 18, 7 => 17, 5 => 16, 6 => 19, 2 => 15, 3 => 16, 8 => 12, 13 => 18, 14 => 20],
                'reparacion' => ['area_id' => 8, 'previa' => 8, 'nota' => 16, 'fecha' => '2026-11-15'],
            ],
            [
                'cedula' => '30222333',
                'primer_nombre' => 'Mateo',
                'segundo_nombre' => 'Alejandro',
                'primer_apellido' => 'Rojas',
                'segundo_apellido' => 'Silva',
                'genero_id' => $generoM,
                'nacimiento' => '2011-07-02',
                'grado' => '1',
                'notas' => [1 => 12, 7 => 11, 5 => 9, 6 => 14, 2 => 13, 3 => 10, 8 => 15, 13 => 16, 14 => 14],
            ],
            [
                'cedula' => '30333444',
                'primer_nombre' => 'Valeria',
                'segundo_nombre' => 'Sofía',
                'primer_apellido' => 'Torres',
                'segundo_apellido' => 'Quintero',
                'genero_id' => $generoF,
                'nacimiento' => '2011-01-21',
                'grado' => '1',
                // Sin Inglés (7) ni Orientación (13): esas homologaciones directas no se emiten.
                'notas' => [1 => 17, 5 => 15, 6 => 18, 2 => 16, 3 => 14, 8 => 13, 14 => 19],
            ],
            [
                'cedula' => '30444555',
                'primer_nombre' => 'Diego',
                'segundo_nombre' => 'Armando',
                'primer_apellido' => 'Herrera',
                'segundo_apellido' => 'Castillo',
                'genero_id' => $generoM,
                'nacimiento' => '2010-09-09',
                'grado' => '2',
                'notas' => [1 => 14, 7 => 13, 5 => 12, 6 => 16, 2 => 11, 3 => 15, 8 => 14, 13 => 17, 14 => 15],
            ],
            [
                'cedula' => '30555666',
                'primer_nombre' => 'Camila',
                'segundo_nombre' => 'Andrea',
                'primer_apellido' => 'Navarro',
                'segundo_apellido' => 'Díaz',
                'genero_id' => $generoF,
                'nacimiento' => '2010-04-28',
                'grado' => '2',
                'notas' => [1 => 19, 7 => 18, 5 => 20, 6 => 17, 2 => 18, 3 => 19, 8 => 16, 13 => 20, 14 => 18],
            ],
            [
                'cedula' => '30666777',
                'primer_nombre' => 'Andrés',
                'segundo_nombre' => 'Gabriel',
                'primer_apellido' => 'Pacheco',
                'segundo_apellido' => 'Ruiz',
                'genero_id' => $generoM,
                'nacimiento' => '2010-12-05',
                'grado' => '2',
                'notas' => [1 => 10, 7 => 10, 5 => 11, 6 => 13, 2 => 12, 3 => 10, 8 => 8, 13 => 14, 14 => 12],
            ],
        ];

        $servicio = new NotaCertificadaService(new RedondeoNotaService());
        $emitidas = 0;
        $conNotas = 0;

        foreach ($estudiantes as $est) {
            $grado = Grado::where('numero_grado', $est['grado'])->first();
            if (! $grado) {
                $this->command?->warn("[NotasCertificadasSeeder] No existe el grado {$est['grado']}.");
                continue;
            }

            $persona = Persona::updateOrCreate(
                ['numero_documento' => $est['cedula']],
                [
                    'primer_nombre' => $est['primer_nombre'],
                    'segundo_nombre' => $est['segundo_nombre'],
                    'primer_apellido' => $est['primer_apellido'],
                    'segundo_apellido' => $est['segundo_apellido'],
                    'fecha_nacimiento' => $est['nacimiento'],
                    'direccion' => 'Sector de prueba, notas certificadas',
                    'email' => 'nc.'.$est['cedula'].'@example.com',
                    'status' => true,
                    'genero_id' => $est['genero_id'],
                    'tipo_documento_id' => $tipoDocumentoId,
                ]
            );

            $alumno = Alumno::updateOrCreate(
                ['persona_id' => $persona->id],
                [
                    'talla_zapato' => '38',
                    'peso' => 52,
                    'estatura' => 1.60,
                    'status' => 'Activo',
                ]
            );

            $seccion = Seccion::firstOrCreate(
                ['nombre' => 'NC', 'grado_id' => $grado->id],
                [
                    'cantidad_actual' => 0,
                    'pensum_id' => $pensumOrigen->id,
                    'mencion_id' => $mencionId,
                    'status' => true,
                    'estado' => 'abierta',
                ]
            );

            if ((int) $seccion->pensum_id !== (int) $pensumOrigen->id || $seccion->estado !== 'abierta') {
                $seccion->update([
                    'pensum_id' => $pensumOrigen->id,
                    'mencion_id' => $mencionId ?? $seccion->mencion_id,
                    'estado' => 'abierta',
                    'status' => true,
                ]);
            }

            $inscripcion = Inscripcion::withTrashed()
                ->where('alumno_id', $alumno->id)
                ->where('anio_escolar_id', $anio->id)
                ->first();

            if ($inscripcion?->trashed()) {
                $inscripcion->restore();
            }

            if (! $inscripcion) {
                $inscripcion = Inscripcion::create([
                    'anio_escolar_id' => $anio->id,
                    'alumno_id' => $alumno->id,
                    'grado_id' => $grado->id,
                    'pensum_id' => $pensumOrigen->id,
                    'seccion_id' => $seccion->id,
                    'tipo_inscripcion' => 'prosecucion',
                    'estado_documentos' => 'Pendiente',
                    'acepta_normas_contrato' => true,
                    'status' => 'Activo',
                ]);
            } else {
                $inscripcion->update([
                    'grado_id' => $grado->id,
                    'pensum_id' => $pensumOrigen->id,
                    'seccion_id' => $seccion->id,
                    'status' => 'Activo',
                    'fecha_retiro' => null,
                    'motivo_retiro' => null,
                ]);
            }

            foreach ($est['notas'] as $areaId => $nota) {
                NotaLapso::updateOrCreate(
                    [
                        'inscripcion_id' => $inscripcion->id,
                        'area_formacion_id' => $areaId,
                        'lapso_id' => $lapso->id,
                    ],
                    [
                        'inasistencias' => 0,
                        'nota_lapso' => $nota,
                        'nota_definitiva' => $nota,
                        'aprobada' => $nota >= 10,
                        'origen' => OrigenNotaLapso::Docente,
                        'estado' => EstadoNotaLapso::Definitiva,
                        'cargado_por_id' => $usuario->id,
                        'registrada_at' => now(),
                    ]
                );
            }

            if (! empty($est['reparacion'])) {
                Reparacion::updateOrCreate(
                    [
                        'inscripcion_id' => $inscripcion->id,
                        'area_formacion_id' => $est['reparacion']['area_id'],
                    ],
                    [
                        'anio_escolar_id' => $anio->id,
                        'nota_definitiva_previa' => $est['reparacion']['previa'],
                        'nota_reparacion' => $est['reparacion']['nota'],
                        'es_cualitativa' => false,
                        'estado' => Reparacion::ESTADO_APROBADA,
                        'fecha_evaluacion' => $est['reparacion']['fecha'],
                        'observacion' => 'Reparación de prueba para nota certificada',
                        'registrado_por_id' => $usuario->id,
                        'registrado_at' => $est['reparacion']['fecha'],
                    ]
                );
            }

            $conNotas++;

            try {
                $generadas = $servicio->generarParaEstudiante(
                    $inscripcion->fresh(),
                    $pensumDestino,
                    $usuario,
                    $pensumOrigen->id
                );
                $emitidas += $generadas->count();
            } catch (DomainException $e) {
                $this->command?->warn("[NotasCertificadasSeeder] {$est['primer_nombre']} {$est['primer_apellido']}: {$e->getMessage()}");
            }
        }

        $this->command?->info("[NotasCertificadasSeeder] {$conNotas} estudiantes con notas en el lapso {$lapso->numero} y {$emitidas} notas certificadas hacia el plan 31060.");
    }
}
