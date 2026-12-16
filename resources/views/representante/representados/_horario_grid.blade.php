@php
    $bloques = $rep['horario_bloques'] ?? [];
    $dias = $rep['horario_dias'] ?? [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes'];
    $matriz = $rep['horario_matriz'] ?? [];
    $recesos = $rep['horario_recesos'] ?? [];
    $reservados = $rep['horario_reservados'] ?? [];
    $celdasOmitidas = [];
    $paletaPastel = ['blue', 'purple', 'green', 'orange', 'pink', 'teal'];
@endphp

@if(empty($bloques))
    <div class="text-center py-4" style="background: #F8FAFC; border-radius: 10px; border: 1px dashed #CBD5E1;">
        <p class="small mb-0" style="color: #64748B;">No hay configuración de bloques horarios disponible para el año escolar.</p>
    </div>
@else
    <div class="table-responsive rep-horario-wrapper">
        <table class="table rep-horario-matrix mb-0">
            <thead>
                <tr>
                    <th class="time-header">Hora / Bloque</th>
                    @foreach($dias as $numDia => $nombreDia)
                        <th>{{ $nombreDia }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($bloques as $bInfo)
                    @php
                        $numBloque = (int) $bInfo['numero'];
                    @endphp
                    <tr>
                        <td class="time-cell">
                            <strong>Bloque {{ $numBloque }}</strong>
                            <small>{{ $bInfo['inicio'] }} - {{ $bInfo['fin'] }}</small>
                        </td>
                        @foreach($dias as $numDia => $nombreDia)
                            @if(!empty($celdasOmitidas[$numBloque][$numDia]))
                                @continue
                            @endif

                            @php
                                $celda = $matriz[$numBloque][$numDia] ?? null;
                                $reserva = $reservados[$numBloque][$numDia] ?? null;
                                $rowspan = 1;

                                if ($celda && !isset($recesos[$numBloque])) {
                                    $sig = $matriz[$numBloque + 1][$numDia] ?? null;
                                    if ($sig && ($sig['materia'] ?? '') === ($celda['materia'] ?? '') && ($sig['docente'] ?? '') === ($celda['docente'] ?? '')) {
                                        $rowspan = 2;
                                        $celdasOmitidas[$numBloque + 1][$numDia] = true;
                                    }
                                }

                                $pastel = 'blue';
                                if ($celda) {
                                    $hash = crc32((string) ($celda['materia'] ?? ''));
                                    $pastel = $paletaPastel[abs($hash) % count($paletaPastel)];
                                }
                            @endphp

                            @if($celda)
                                <td class="drop-zone {{ $rowspan > 1 ? 'celda-doble-span' : '' }}" @if($rowspan > 1) rowspan="{{ $rowspan }}" @endif>
                                    <div class="rep-event-card card-pastel-{{ $pastel }} {{ $rowspan > 1 ? 'is-doble' : '' }}">
                                        <div>
                                            <div class="rep-event-materia">{{ $celda['materia'] }}</div>
                                            <div class="rep-event-meta">
                                                <i class="fas fa-user-tie mr-1"></i>{{ $celda['docente'] }}
                                            </div>
                                        </div>
                                        @if(!empty($celda['aula']))
                                            <div class="rep-event-meta mt-1">
                                                <i class="fas fa-door-open mr-1"></i>{{ $celda['aula'] }}
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            @elseif($reserva)
                                <td class="drop-zone">
                                    <div class="rep-event-card card-reservado text-center">
                                        <span class="small font-weight-bold" style="color: #475569;">
                                            {{ $reserva === 'Reservado' ? 'Reservado' : 'Reservado · ' . $reserva }}
                                        </span>
                                    </div>
                                </td>
                            @else
                                <td class="drop-zone"></td>
                            @endif
                        @endforeach
                    </tr>

                    @if(isset($recesos[$numBloque]))
                        <tr class="rep-horario-receso-row">
                            <td colspan="{{ count($dias) + 1 }}" class="text-center py-2">
                                <i class="fas fa-coffee mr-1"></i>
                                RECESO ({{ $recesos[$numBloque] }} MIN)
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
@endif
