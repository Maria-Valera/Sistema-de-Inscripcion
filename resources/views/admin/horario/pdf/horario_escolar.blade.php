<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $encabezado['titulo'] ?? 'Horario Escolar' }}</title>
    <style>
        .celda-area {
            font-weight: bold;
            color: #1E3A8A;
            display: block;
            margin-bottom: 2px;
            font-size: 8.2pt;
        }
        .celda-meta {
            display: block;
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.25;
        }
        .celda-vacia {
            color: #94A3B8;
            font-size: 8pt;
        }
    </style>
</head>
<body>
    @include('admin.horario.pdf._header', [
        'institucion' => $encabezado['institucion'] ?? null,
        'anio'        => $encabezado['anio'] ?? null,
        'titulo'      => $encabezado['titulo'] ?? 'Horario Escolar',
        'subtitulo'   => $encabezado['subtitulo'] ?? null,
    ])

    <table class="pdf-grid">
        <thead>
            <tr>
                <th style="width: 14%;">Horario</th>
                @foreach($dias as $dia)
                    <th>{{ $dia->label() }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @php
                $recesosPdf = app(\App\Services\ConfiguracionHorarioService::class)->actual()->recesos->pluck('duracion_min', 'despues_de_bloque')->all();
            @endphp
            @forelse($bloques as $numBloque => $infoBloque)
                <tr>
                    <td class="bloque-col">
                        {{ $infoBloque['inicio'] }} – {{ $infoBloque['fin'] }}
                        <span class="bloque-hora" style="font-size: 6.8pt; color: #64748B;">Bloque {{ $numBloque }}</span>
                    </td>
                    @foreach($dias as $dia)
                        @php
                            $asignacionesCelda = $matriz[$dia->value][$numBloque] ?? collect();
                            if ($asignacionesCelda instanceof \App\Models\HorarioAsignacion) {
                                $asignacionesCelda = collect([$asignacionesCelda]);
                            }
                        @endphp
                        <td>
                            @if($asignacionesCelda->isEmpty())
                                <span class="celda-vacia">&mdash;</span>
                            @else
                                @foreach($asignacionesCelda as $asig)
                                    @php
                                        $carga = $asig->cargaAcademica;
                                        $area = $carga?->areaFormacion?->nombre_area_formacion
                                            ?? $carga?->grupoEstable?->nombre_grupo
                                            ?? 'Área';
                                        $docentePersona = $carga?->docente?->persona;
                                        $docenteNombre = $docentePersona
                                            ? trim(($docentePersona->primer_nombre ?? '') . ' ' . ($docentePersona->primer_apellido ?? ''))
                                            : 'Sin docente';
                                        $gradoNum = $carga?->gradoSeccion?->grado?->numero_grado;
                                        $seccionNom = $carga?->gradoSeccion?->seccion?->nombre;
                                        $gradoSeccionTexto = ($gradoNum || $seccionNom)
                                            ? trim(($gradoNum ? "{$gradoNum}°" : '') . ' ' . ($seccionNom ? "Sec. {$seccionNom}" : ''))
                                            : null;
                                        $aulaNombre = $asig->aula?->nombre_aula;
                                    @endphp
                                    <div @if(!$loop->last) style="border-bottom: 1px dashed #CBD5E1; padding-bottom: 2px; margin-bottom: 2px;" @endif>
                                        <span class="celda-area">{{ $area }}</span>
                                        @if(($modo ?? 'seccion') === 'docente')
                                            @if($gradoSeccionTexto)
                                                <span class="celda-meta">{{ $gradoSeccionTexto }}</span>
                                            @endif
                                            @if($aulaNombre)
                                                <span class="celda-meta">Aula: {{ $aulaNombre }}</span>
                                            @endif
                                        @elseif(($modo ?? 'seccion') === 'aula')
                                            <span class="celda-meta">{{ $docenteNombre }}</span>
                                            @if($gradoSeccionTexto)
                                                <span class="celda-meta">{{ $gradoSeccionTexto }}</span>
                                            @endif
                                        @else
                                            <span class="celda-meta">{{ $docenteNombre }}</span>
                                            @if($aulaNombre)
                                                <span class="celda-meta">Aula: {{ $aulaNombre }}</span>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </td>
                    @endforeach
                </tr>
                @if(isset($recesosPdf[$numBloque]))
                    <tr>
                        <td colspan="{{ count($dias) + 1 }}" style="background-color: #FFFBEB; color: #92400E; font-weight: bold; font-size: 7.5pt; text-align: center; padding: 3px 6px;">
                            RECESO ({{ $recesosPdf[$numBloque] }} min)
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="{{ count($dias) + 1 }}" style="padding: 14px; color: #64748B;">
                        No hay bloques horarios configurados para el año escolar activo.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="pdf-footer">
        Documento generado automáticamente por el Sistema de Inscripción.
    </div>
</body>
</html>
