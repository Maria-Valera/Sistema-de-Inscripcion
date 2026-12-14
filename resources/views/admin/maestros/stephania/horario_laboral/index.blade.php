@extends('adminlte::page')

@section('title', 'Horario Laboral')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}?v={{ @filemtime(public_path('css/design-system.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/horario-pilot.css') }}?v={{ @filemtime(public_path('css/horario-pilot.css')) }}">
@stop

@section('content_header')
    <div class="content-header-modern hero-header-horario">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div>
                    <h1 class="title-main">Horario Laboral</h1>
                    <p class="title-subtitle">
                        Gestión de bloques y responsabilidades para personal administrativo y obrero
                        @if($anio)
                            &bull; Año {{ $anio->inicio_anio_escolar->format('Y') }} - {{ $anio->cierre_anio_escolar->format('Y') }}
                        @endif
                    </p>
                </div>
            </div>
            @can('horario_laboral.gestionar')
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#modalRegistrarPersonal" onclick="if(window.jQuery && !window.bootstrap) jQuery('#modalRegistrarPersonal').modal('show');">
                        <i class="fas fa-user-plus"></i>
                        <span>Registrar Personal</span>
                    </button>
                    <button type="button" class="btn-hero-white" data-bs-toggle="modal" data-bs-target="#modalHorarioCompletoMasivo" onclick="if(window.jQuery && !window.bootstrap) jQuery('#modalHorarioCompletoMasivo').modal('show');">
                        <i class="fas fa-calendar-check"></i>
                        <span>Asignar Horario Completo</span>
                    </button>
                </div>
            @endcan
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('partials.alerta-modo-consulta')

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px;">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px;">
                <i class="fas fa-exclamation-circle me-2"></i>{{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        {{-- Filtros --}}
        <div class="card-modern shadow-sm mb-4">
            <div class="p-3 p-md-4">
                <form method="GET" action="{{ route('admin.horario-laboral.index') }}" class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold small text-muted" for="buscar">Buscar personal</label>
                        <input type="text" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Nombre, apellido o cédula...">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold small text-muted" for="tipo">Tipo de personal</label>
                        <select id="tipo" name="tipo" class="form-select select-modern w-100">
                            <option value="">Todos los tipos</option>
                            <option value="administrativo" {{ $tipo === 'administrativo' ? 'selected' : '' }}>Administrativo</option>
                            <option value="obrero" {{ $tipo === 'obrero' ? 'selected' : '' }}>Obrero</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="solo_asignados" name="solo_asignados" value="1" {{ $soloAsignados ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold text-secondary" for="solo_asignados">
                                Solo con bloques asignados
                            </label>
                        </div>
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100" style="background-color: #4A6FC1; border-color: #4A6FC1; border-radius: 8px; font-weight: 600;">
                            <i class="fas fa-search me-1"></i> Filtrar
                        </button>
                        @if($buscar !== '' || $tipo !== '' || $soloAsignados)
                            <a href="{{ route('admin.horario-laboral.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px;" title="Limpiar filtros">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabla de Personal --}}
        <div class="card-modern shadow-sm">
            <div class="card-header-modern d-flex align-items-center justify-content-between" style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 1.15rem 1.5rem;">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-wrapper" style="background: white; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px; color: #4A6FC1;">
                        <i class="fas fa-list"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0" style="font-size: 1.05rem; color: #1E293B;">Listado de Personal</h3>
                        <p class="text-muted mb-0" style="font-size: 0.85rem;">{{ $personales->total() }} registros encontrados</p>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0;">
                        <tr>
                            <th class="text-center py-3 text-muted fw-semibold" style="width: 60px;">#</th>
                            <th class="py-3 text-muted fw-semibold">Personal</th>
                            <th class="py-3 text-center text-muted fw-semibold">Tipo</th>
                            <th class="py-3 text-center text-muted fw-semibold">Jornada</th>
                            <th class="py-3 text-center text-muted fw-semibold">Bloques Asignados</th>
                            <th class="py-3 text-center text-muted fw-semibold" style="width: 190px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($personales as $idx => $item)
                            @php
                                $persona = $item->persona;
                                $nombre = trim(($persona?->primer_nombre ?? '') . ' ' . ($persona?->primer_apellido ?? ''));
                                $cedula = $persona?->cedula_formateada ?? 'S/D';
                                $esAdmin = $item->tipo === 'administrativo';
                                $jornada = $item->tipo_jornada ?: 'completa';
                                $jornadaBadge = match ($jornada) {
                                    'parcial'  => ['bg' => '#FEF3C7', 'color' => '#92400E', 'border' => '#FDE68A', 'label' => 'Parcial' . ($item->bloques_por_dia ? " ({$item->bloques_por_dia}/día)" : '')],
                                    'rotativa' => ['bg' => '#DBEAFE', 'color' => '#1E40AF', 'border' => '#BFDBFE', 'label' => 'Rotativa'],
                                    default    => ['bg' => '#DCFCE7', 'color' => '#166534', 'border' => '#BBF7D0', 'label' => 'Completa'],
                                };
                            @endphp
                            <tr>
                                <td class="text-center text-muted fw-semibold">
                                    {{ $personales->firstItem() + $idx }}
                                </td>
                                <td>
                                    <div class="fw-bold" style="color: #1E293B;">{{ $nombre !== '' ? $nombre : 'Sin nombre' }}</div>
                                    <div class="small text-muted">
                                        {{ $cedula }}
                                        @if(!empty($item->cargo))
                                            &bull; <span class="fw-semibold text-secondary">{{ $item->cargo }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-3 py-2" style="background-color: {{ $esAdmin ? '#EFF6FF' : '#F1F5F9' }}; color: {{ $esAdmin ? '#1E3A8A' : '#334155' }}; border: 1px solid {{ $esAdmin ? '#BFDBFE' : '#CBD5E1' }}; font-weight: 600;">
                                        {{ ucfirst($item->tipo) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-3 py-2" style="background-color: {{ $jornadaBadge['bg'] }}; color: {{ $jornadaBadge['color'] }}; border: 1px solid {{ $jornadaBadge['border'] }}; font-weight: 600;">
                                        {{ $jornadaBadge['label'] }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-3 py-2 {{ $item->bloques_count > 0 ? 'bg-success bg-opacity-10 text-success border border-success' : 'bg-secondary bg-opacity-10 text-secondary border border-secondary' }}">
                                        {{ $item->bloques_count }} {{ $item->bloques_count === 1 ? 'bloque' : 'bloques' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.horario-laboral.show', $item->id) }}" class="btn btn-sm btn-outline-primary" style="border-radius: 8px; font-weight: 600;">
                                        <i class="fas fa-calendar-alt me-1"></i> Ver / Asignar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-user-clock fa-2x mb-2 opacity-50"></i>
                                    <p class="mb-0">No se encontró personal activo con los filtros seleccionados.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($personales->hasPages())
                <div class="p-3 border-top bg-white">
                    {{ $personales->links() }}
                </div>
            @endif
        </div>
    </div>

    @can('horario_laboral.gestionar')
        {{-- Modal Registrar Personal --}}
        <div class="modal fade" id="modalRegistrarPersonal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold" style="color: #1E293B;">
                            <i class="fas fa-user-plus text-primary me-2"></i>Registrar Personal
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.horario-laboral.personal.store') }}">
                        @csrf
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-4">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_tipo_doc">Doc.</label>
                                    <select name="tipo_documento_id" id="reg_tipo_doc" class="form-select" required>
                                        @foreach($tiposDocumento as $td)
                                            <option value="{{ $td->id }}">{{ $td->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-8">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_cedula">Cédula</label>
                                    <div class="input-group">
                                        <input type="text" name="numero_documento" id="reg_cedula" class="form-control" placeholder="Ej. 21000048" required>
                                        <button type="button" id="btnBuscarCedulaPersonal" class="btn btn-outline-primary" title="Buscar persona existente">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                    <small id="reg_persona_estado" class="text-muted d-block mt-1"></small>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_nombre">Nombre</label>
                                    <input type="text" name="primer_nombre" id="reg_nombre" class="form-control" maxlength="50">
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_apellido">Apellido</label>
                                    <input type="text" name="primer_apellido" id="reg_apellido" class="form-control" maxlength="50">
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_telefono">Teléfono (opcional)</label>
                                    <input type="text" name="telefono" id="reg_telefono" class="form-control" maxlength="20">
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_tipo">Tipo</label>
                                    <select name="tipo" id="reg_tipo" class="form-select" required>
                                        <option value="administrativo">Administrativo</option>
                                        <option value="obrero">Obrero</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_cargo">Cargo (opcional)</label>
                                    <select name="cargo" id="reg_cargo" class="form-select">
                                        <option value="">Sin cargo específico</option>
                                        @foreach(\App\Models\Personal::CARGOS as $cargoOpt)
                                            <option value="{{ $cargoOpt }}">{{ $cargoOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_jornada">Tipo de jornada</label>
                                    <select name="tipo_jornada" id="reg_jornada" class="form-select" required>
                                        <option value="completa">Completa</option>
                                        <option value="parcial">Parcial</option>
                                        <option value="rotativa">Rotativa</option>
                                    </select>
                                </div>
                                <div class="col-6 d-none" id="grupo_bloques_por_dia">
                                    <label class="form-label fw-semibold small text-secondary" for="reg_bloques_dia">Bloques por día</label>
                                    <input type="number" name="bloques_por_dia" id="reg_bloques_dia" class="form-control" min="1" max="20" placeholder="Ej. 4">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" style="background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-save me-1"></i> Guardar Personal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal Asignar Horario Completo (Masivo) --}}
        <div class="modal fade" id="modalHorarioCompletoMasivo" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold" style="color: #1E293B;">
                            <i class="fas fa-calendar-check text-primary me-2"></i>Asignar Horario Completo
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.horario-laboral.asignar-completo') }}">
                        @csrf
                        <div class="modal-body p-4">
                            <div class="alert alert-light border small mb-3">
                                Se asignarán todos los bloques configurados de <strong>Lunes a Viernes</strong>. Los bloques que ya existan serán omitidos sin sobrescribir.
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary" for="masivo_tipo">Aplicar a</label>
                                <select name="tipo" id="masivo_tipo" class="form-select">
                                    <option value="">Todo el personal activo (Administrativo y Obrero)</option>
                                    <option value="administrativo">Solo personal Administrativo</option>
                                    <option value="obrero">Solo personal Obrero</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary" for="masivo_jornada">Filtrar por jornada (opcional)</label>
                                <select name="tipo_jornada" id="masivo_jornada" class="form-select">
                                    <option value="">Todas (excepto rotativa)</option>
                                    <option value="completa">Solo jornada Completa</option>
                                    <option value="parcial">Solo jornada Parcial</option>
                                </select>
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold small text-secondary" for="masivo_turno">Turno (opcional)</label>
                                <select name="turno" id="masivo_turno" class="form-select">
                                    <option value="">Sin turno específico</option>
                                    <option value="mañana">Mañana</option>
                                    <option value="tarde">Tarde</option>
                                    <option value="noche">Noche</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" style="background-color: #4A6FC1; border-color: #4A6FC1;">
                                <i class="fas fa-check-double me-1"></i> Confirmar Asignación
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@stop

@section('js')
    <script>
        (function () {
            const btnBuscar = document.getElementById('btnBuscarCedulaPersonal');
            const inputCedula = document.getElementById('reg_cedula');
            const selectTipoDoc = document.getElementById('reg_tipo_doc');
            const inputNombre = document.getElementById('reg_nombre');
            const inputApellido = document.getElementById('reg_apellido');
            const inputTel = document.getElementById('reg_telefono');
            const estadoEl = document.getElementById('reg_persona_estado');

            function consultarPersona() {
                if (!inputCedula || !inputCedula.value.trim()) return;
                const params = new URLSearchParams({
                    numero_documento: inputCedula.value.trim(),
                    tipo_documento_id: selectTipoDoc ? selectTipoDoc.value : ''
                });
                fetch(`{{ route('admin.horario-laboral.buscar-persona') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.encontrada && data.persona) {
                        inputNombre.value = data.persona.primer_nombre || '';
                        inputApellido.value = data.persona.primer_apellido || '';
                        inputTel.value = data.persona.telefono || '';
                        estadoEl.textContent = 'Persona encontrada y autocompletada.';
                        estadoEl.className = 'text-success d-block mt-1';
                    } else {
                        estadoEl.textContent = 'Persona nueva: completa nombre y apellido.';
                        estadoEl.className = 'text-muted d-block mt-1';
                    }
                })
                .catch(() => {});
            }

            if (btnBuscar) btnBuscar.addEventListener('click', consultarPersona);
            if (inputCedula) inputCedula.addEventListener('blur', consultarPersona);

            const selectJornada = document.getElementById('reg_jornada');
            const grupoBloques = document.getElementById('grupo_bloques_por_dia');
            const inputBloquesDia = document.getElementById('reg_bloques_dia');

            function toggleBloquesPorDia() {
                if (!selectJornada || !grupoBloques || !inputBloquesDia) return;
                const esParcial = selectJornada.value === 'parcial';
                grupoBloques.classList.toggle('d-none', !esParcial);
                inputBloquesDia.required = esParcial;
                if (!esParcial) inputBloquesDia.value = '';
            }

            if (selectJornada) {
                selectJornada.addEventListener('change', toggleBloquesPorDia);
                toggleBloquesPorDia();
            }
        })();
    </script>
@stop
