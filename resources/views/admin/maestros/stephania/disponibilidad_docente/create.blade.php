@extends('adminlte::page')

@section('title', 'Nueva Solicitud de Disponibilidad')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <style>
        .celda-seleccionable {
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            height: 46px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.18s ease;
            color: #94A3B8;
            font-size: 0.8rem;
        }
        .celda-seleccionable:hover {
            background-color: rgba(74, 111, 193, 0.08);
            border-color: rgba(74, 111, 193, 0.45);
            color: #4A6FC1;
            transform: translateY(-1px);
        }
        .celda-seleccionable.seleccionada {
            background-color: rgba(74, 111, 193, 0.14);
            border: 2px solid #4A6FC1;
            color: #1E40AF;
            font-weight: 700;
        }
        .celda-bloqueada {
            border-radius: 8px;
            height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
            opacity: 0.75;
            cursor: not-allowed;
        }
        @keyframes fadeSlideIn {
            from {
                opacity: 0;
                transform: translateY(-6px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .bloque-card {
            animation: fadeSlideIn 0.2s ease-out;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .bloque-card:hover {
            border-color: #BFDBFE !important;
        }
        .btn-quitar-bloque {
            width: 26px;
            height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            border: none;
            background: transparent;
            border-radius: 50%;
            transition: background-color 0.15s ease;
        }
        .btn-quitar-bloque:hover {
            background-color: rgba(220, 38, 38, 0.12);
        }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-calendar-plus"></i>
                </div>
                <div>
                    <h1 class="title-main">Nueva Solicitud de Disponibilidad</h1>
                    <p class="title-subtitle mb-0">
                        Selecciona uno o varios bloques en la cuadrícula y especifica el motivo para cada uno.
                    </p>
                </div>
            </div>

            <a href="{{ route('admin.mi-disponibilidad.index') }}" class="btn-hero-white text-decoration-none">
                <i class="fas fa-arrow-left"></i>
                <span>Volver</span>
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @if (session('error') || $errors->any())
            <div class="alerts-container">
                @if (session('error'))
                    <div class="alert-modern alert-error alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                        <div class="alert-content">
                            <h4>Error</h4>
                            <p>{{ session('error') }}</p>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert-modern alert-error alert alert-dismissible fade show" role="alert">
                        <div class="alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="alert-content">
                            <h4>Validación</h4>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="alert-close btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        <div class="row g-4">
            {{-- Columna Izquierda: Formulario Dinámico --}}
            <div class="col-12 col-md-5 col-lg-4">
                <form method="POST" action="{{ route('admin.mi-disponibilidad.store') }}" id="form-solicitudes-multiples">
                    @csrf
                    <div class="card-modern shadow-sm">
                        <div class="card-header-modern d-flex align-items-center justify-content-between gap-2"
                             style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 1.25rem 1.35rem;">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-wrapper" style="background: white; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px; color: #4A6FC1;">
                                    <i class="fas fa-check-double text-primary"></i>
                                </div>
                                <div>
                                    <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">Bloques Seleccionados</h3>
                                    <p class="text-muted mb-0" style="font-size: 0.8rem;" id="contador-seleccionados">0 seleccionado(s)</p>
                                </div>
                            </div>
                        </div>

                        <div class="p-3" style="max-height: 520px; overflow-y: auto;">
                            <div id="mensaje-vacio" class="text-center text-muted py-5 px-3">
                                <i class="fas fa-hand-pointer fa-2x mb-3 d-block opacity-50"></i>
                                <p class="mb-0 small">Haz clic en los bloques de la derecha para agregarlos aquí.</p>
                            </div>

                            <div id="contenedor-bloques-seleccionados"></div>
                        </div>

                        <div class="p-3 border-top bg-light">
                            <button type="submit"
                                    class="btn btn-primary w-100 py-2 fw-semibold"
                                    id="btn-enviar-solicitudes"
                                    disabled
                                    style="border-radius: 8px; background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-paper-plane me-2"></i> Enviar Solicitudes
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Columna Derecha: Cuadrícula Interactiva --}}
            <div class="col-12 col-md-7 col-lg-8">
                <div class="card-modern shadow-sm h-100">
                    <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-3"
                         style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 1.25rem 1.5rem;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="icon-wrapper" style="background: white; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px; color: #4A6FC1;">
                                <i class="fas fa-th"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">Cuadrícula Semanal</h3>
                                <p class="text-muted mb-0" style="font-size: 0.82rem;">Haz clic en los bloques que deseas agregar o quitar de tu solicitud</p>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive p-3">
                        <table class="table align-middle text-center mb-0" style="font-size: 0.84rem; border-collapse: separate; border-spacing: 6px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center fw-bold py-2 text-muted" style="width: 115px;">Bloque</th>
                                    @foreach ($dias as $d)
                                        <th class="text-center fw-bold py-2 text-dark">{{ $d->nombre }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bloques as $b)
                                    <tr>
                                        <td class="fw-bold bg-light rounded-2 py-2">
                                            B{{ $b->numero }}
                                            @if ($b->inicio)
                                                <div class="text-muted fw-normal" style="font-size: 0.72rem;">{{ $b->inicio }} - {{ $b->fin }}</div>
                                            @endif
                                        </td>
                                        @foreach ($dias as $d)
                                            @php
                                                $celda = $solicitudesPorCelda->get($d->valor . '_' . $b->numero);
                                                $bloqueado = $celda && in_array($celda->estado, ['pendiente', 'aprobada'], true);
                                            @endphp
                                            <td class="p-0" style="min-width: 95px;">
                                                @if ($bloqueado)
                                                    @php
                                                        $cls = $celda->estado === 'aprobada'
                                                            ? 'bg-success bg-opacity-25 text-success-emphasis border border-success border-opacity-25'
                                                            : 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning border-opacity-25';
                                                    @endphp
                                                    <div class="celda-bloqueada {{ $cls }}" title="{{ $celda->motivo }}">
                                                        {{ ucfirst($celda->estado) }}
                                                    </div>
                                                @else
                                                    <button type="button"
                                                            class="celda-seleccionable btn-celda-bloque"
                                                            data-key="{{ $d->valor }}_{{ $b->numero }}"
                                                            data-dia="{{ $d->valor }}"
                                                            data-dia-nombre="{{ $d->nombre }}"
                                                            data-bloque="{{ $b->numero }}"
                                                            data-horario="{{ $b->inicio ? $b->inicio . ' - ' . $b->fin : '' }}"
                                                            title="Seleccionar {{ $d->nombre }} - Bloque {{ $b->numero }}">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        (function () {
            const seleccionados = new Map();
            const contenedor = document.getElementById('contenedor-bloques-seleccionados');
            const mensajeVacio = document.getElementById('mensaje-vacio');
            const contador = document.getElementById('contador-seleccionados');
            const btnEnviar = document.getElementById('btn-enviar-solicitudes');

            function renderFormulario() {
                contenedor.innerHTML = '';

                if (seleccionados.size === 0) {
                    mensajeVacio.style.display = '';
                    btnEnviar.disabled = true;
                    contador.textContent = '0 seleccionado(s)';
                    return;
                }

                mensajeVacio.style.display = 'none';
                btnEnviar.disabled = false;
                contador.textContent = seleccionados.size + ' seleccionado(s)';

                let idx = 0;
                seleccionados.forEach((item, key) => {
                    const card = document.createElement('fieldset');
                    card.className = 'bloque-card border rounded-3 shadow-sm mb-3 bg-white p-3';
                    card.dataset.rowKey = key;

                    const horarioTexto = item.horario ? ` (${item.horario})` : '';

                    card.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.78rem;">
                                ${item.diaNombre} - Bloque ${item.bloque}${horarioTexto}
                            </span>
                            <button type="button" class="btn btn-sm text-danger border-0 btn-quitar-bloque" data-key="${key}" title="Quitar bloque">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>

                        <input type="hidden" name="solicitudes[${idx}][dia]" value="${item.dia}">
                        <input type="hidden" name="solicitudes[${idx}][bloque]" value="${item.bloque}">

                        <div class="d-flex flex-column gap-2">
                            <select name="solicitudes[${idx}][tipo]" class="form-select form-select-sm tipo-select" data-key="${key}">
                                <option value="prohibido" ${item.tipo === 'prohibido' ? 'selected' : ''}>Prohibido (No puedo asistir)</option>
                                <option value="no_preferente" ${item.tipo === 'no_preferente' ? 'selected' : ''}>No preferente</option>
                            </select>

                            <input type="text"
                                   name="solicitudes[${idx}][motivo]"
                                   class="form-control form-control-sm motivo-input"
                                   data-key="${key}"
                                   value="${item.motivo.replace(/"/g, '&quot;')}"
                                   maxlength="255"
                                   required
                                   placeholder="Motivo...">
                        </div>
                    `;

                    contenedor.appendChild(card);
                    idx++;
                });
            }

            function toggleBloque(btn) {
                const key = btn.dataset.key;
                if (seleccionados.has(key)) {
                    seleccionados.delete(key);
                    btn.classList.remove('seleccionada');
                    btn.innerHTML = '<i class="fas fa-plus"></i>';
                } else {
                    seleccionados.set(key, {
                        dia: btn.dataset.dia,
                        diaNombre: btn.dataset.diaNombre,
                        bloque: btn.dataset.bloque,
                        horario: btn.dataset.horario,
                        tipo: 'prohibido',
                        motivo: '',
                    });
                    btn.classList.add('seleccionada');
                    btn.innerHTML = '<i class="fas fa-check"></i>';
                }
                renderFormulario();
            }

            document.querySelectorAll('.btn-celda-bloque').forEach(btn => {
                btn.addEventListener('click', () => toggleBloque(btn));
            });

            contenedor.addEventListener('input', function (e) {
                if (e.target.classList.contains('motivo-input')) {
                    const item = seleccionados.get(e.target.dataset.key);
                    if (item) item.motivo = e.target.value;
                }
            });

            contenedor.addEventListener('change', function (e) {
                if (e.target.classList.contains('tipo-select')) {
                    const item = seleccionados.get(e.target.dataset.key);
                    if (item) item.tipo = e.target.value;
                }
            });

            contenedor.addEventListener('click', function (e) {
                const btnQuitar = e.target.closest('.btn-quitar-bloque');
                if (!btnQuitar) return;

                const key = btnQuitar.dataset.key;
                seleccionados.delete(key);

                const celdaBtn = document.querySelector(`.btn-celda-bloque[data-key="${key}"]`);
                if (celdaBtn) {
                    celdaBtn.classList.remove('seleccionada');
                    celdaBtn.innerHTML = '<i class="fas fa-plus"></i>';
                }
                renderFormulario();
            });
        })();
    </script>
@stop
