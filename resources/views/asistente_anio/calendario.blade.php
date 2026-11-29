@extends('adminlte::page')

@section('title', 'Nuevo año escolar · Calendario académico')

@section('classes_body', 'sidebar-collapse layout-auth-fullscreen')

@section('css')
    @include('asistente_anio._estilos')
@stop

@section('content')
    @php
        $fecha = fn ($f) => \Carbon\Carbon::parse($f)->format('d/m/Y');
        $rango = substr($anio['inicio_anio_escolar'], 0, 4) . ' - ' . substr($anio['cierre_anio_escolar'], 0, 4);
    @endphp
    <div class="bg-asistente">
        <div class="asistente-content asistente">
            @include('asistente_anio._pasos', ['pasoActual' => 3])

            @if (session('error'))
                <div class="alert alert-danger py-2 px-3 small border-0 mb-3" style="border-radius: 8px;">
                    <i class="fas fa-exclamation-circle me-1 mr-1"></i> {{ session('error') }}
                </div>
            @endif

            <div class="asistente-tarjeta">
                {{-- Hero Header Blanco --}}
                <div class="asistente-cabecera">
                    <div class="asistente-cabecera-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="asistente-cabecera-text">
                        <h5>Calendario académico {{ $rango }}</h5>
                        <p>Último paso: revisa el resumen y confirma. En este momento se creará el año escolar con su lapso y calendario.</p>
                    </div>
                </div>

                <div class="asistente-cuerpo">
                    @php
                        $todosLapsos = array_merge([$lapso], $lapsosAdicionales ?? []);
                    @endphp

                    {{-- Tarjetas Modernas de Resumen (Con distribución balanceada si hay más de 1 lapso) --}}
                    <div class="resumen {{ count($todosLapsos) > 1 ? 'resumen-multi-lapsos' : '' }}">
                        {{-- Tarjeta 1: Año Escolar (Arriba a la izquierda) --}}
                        <div class="resumen-card resumen-card-anio">
                            <div class="resumen-card-header">
                                <i class="fas fa-calendar-alt text-primary"></i>
                                <h6>Año escolar {{ $rango }}</h6>
                            </div>
                            <div class="resumen-card-body">
                                <p>Vigencia: Del {{ $fecha($anio['inicio_anio_escolar']) }} al {{ $fecha($anio['cierre_anio_escolar']) }}</p>
                                @if (! empty($anio['extencion_anio_escolar']))
                                    <p>Extensión: Hasta el {{ $fecha($anio['extencion_anio_escolar']) }}</p>
                                @endif
                                <p>Condición: Quedará activo al confirmar</p>
                            </div>
                        </div>

                        {{-- Tarjeta 2: Lapsos configurados --}}
                        <div class="resumen-card resumen-card-lapsos">
                            <div class="resumen-card-header">
                                <i class="fas fa-layer-group" style="color: #8B5CF6;"></i>
                                <h6>{{ count($todosLapsos) > 1 ? 'Lapsos configurados (' . count($todosLapsos) . ')' : $lapso['nombre'] }}</h6>
                            </div>
                            <div class="resumen-card-body">
                                @foreach ($todosLapsos as $idx => $l)
                                    <div class="{{ $idx > 0 ? 'mt-2 pt-2 border-top' : '' }}">
                                        @if (count($todosLapsos) > 1)
                                            <strong class="text-dark">{{ $l['nombre'] }}</strong>
                                        @endif
                                        <p class="mb-0">Período: Del @fecha($l['fecha_inicio']) al @fecha($l['fecha_fin'])</p>
                                        <p class="mb-0">Carga: Hasta el @fecha($l['fecha_limite_carga'])</p>
                                        <p class="mb-0">Estructura: {{ $cortes }} cortes de {{ $puntos }} pts</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Tarjeta 3: Calendario Académico (Abajo a la izquierda, debajo de Año escolar) --}}
                        <div class="resumen-card resumen-card-cal">
                            <div class="resumen-card-header">
                                <i class="fas fa-calendar-check" style="color: #10B981;"></i>
                                <h6>Calendario académico</h6>
                            </div>
                            <div class="resumen-card-body">
                                <p class="mb-0">Generación automática para el período {{ $rango }}</p>
                                <p class="mb-0">
                                    @if (count($todosLapsos) > 1)
                                        Los {{ count($todosLapsos) }} lapsos quedarán programados e integrados
                                    @else
                                        El lapso 1 quedará programado e integrado
                                    @endif
                                </p>
                                <p class="mb-0">Días no laborables y feriados configurables luego</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.asistente.guardar') }}" method="POST">
                        @csrf
                        <div class="acciones">
                            <a href="{{ route('admin.asistente.lapso') }}" class="btn-secondary-modern">
                                <i class="fas fa-arrow-left"></i> Atrás
                            </a>
                            <button type="submit" class="btn-primary-modern">
                                <i class="fas fa-check"></i> <span>Guardar todo y entrar al sistema</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop
