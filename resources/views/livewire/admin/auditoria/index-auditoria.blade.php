<div>
    <style>
        .cursor-pointer {
            cursor: pointer;
        }
        .text-xs {
            font-size: 0.75rem;
        }
        details summary::-webkit-details-marker {
            display: none;
        }
        .search-pill-saas {
            position: relative;
            display: flex;
            align-items: center;
            min-width: 240px;
        }
        .search-pill-saas .search-pill-icon {
            position: absolute;
            left: 12px;
            color: #94a3b8;
            display: flex;
            align-items: center;
            pointer-events: none;
        }
        .search-pill-saas .search-pill-input {
            padding-left: 36px;
            padding-right: 30px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            height: 38px;
            font-size: 0.875rem;
            background-color: #ffffff;
        }
        .search-pill-saas .search-pill-clear {
            position: absolute;
            right: 8px;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 1.1rem;
            line-height: 1;
            cursor: pointer;
            padding: 0 4px;
        }
        #auditoriaFiltros {
            z-index: 1060 !important;
        }
        .offcanvas-backdrop {
            z-index: 1050 !important;
        }
    </style>

    {{-- Tarjeta Principal: Historial de Movimientos --}}
    <div class="card-modern">
        <div class="card-header-modern d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="header-left d-flex align-items-center gap-3">
                <div class="header-icon header-icon-pastel-blue">
                    <i class="fas fa-history"></i>
                </div>
                <div>
                    <h3 class="m-0 fw-bold text-dark" style="font-size: 1.15rem;">Historial de Movimientos</h3>
                    <p class="m-0 text-muted small">{{ $auditorias->total() }} registros encontrados</p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                @can('auditoria.ver')
                    @php
                        $exportParams = array_filter([
                            'searchUsuario' => $searchUsuario,
                            'filtroAccion'  => $filtroAccion,
                            'filtroModelo'  => $filtroModelo,
                            'fechaDesde'    => $fechaDesde,
                            'fechaHasta'    => $fechaHasta,
                        ], fn ($v) => $v !== null && $v !== '');
                    @endphp
                    <a href="{{ route('admin.auditoria.export.pdf', $exportParams) }}"
                       target="_blank"
                       class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                       style="border-radius: 8px; font-weight: 600; padding: 0.48rem 0.75rem;">
                        <i class="fas fa-file-pdf"></i>
                        <span>Exportar PDF</span>
                    </a>
                    <a href="{{ route('admin.auditoria.export.csv', $exportParams) }}"
                       target="_blank"
                       class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1"
                       style="border-radius: 8px; font-weight: 600; padding: 0.48rem 0.75rem;">
                        <i class="fas fa-file-csv"></i>
                        <span>Exportar CSV</span>
                    </a>
                @endcan

                {{-- Buscador en tiempo real junto al botón Filtrar --}}
                <div class="search-pill-saas">
                    <span class="search-pill-icon" aria-hidden="true">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text"
                           id="searchUsuario"
                           wire:model.live.debounce.300ms="searchUsuario"
                           class="form-control search-pill-input"
                           placeholder="Buscar por email o nombre..."
                           autocomplete="off">
                    @if($searchUsuario !== '')
                        <button type="button"
                                class="search-pill-clear"
                                wire:click="$set('searchUsuario', '')"
                                aria-label="Limpiar búsqueda">
                            &times;
                        </button>
                    @endif
                </div>

                {{-- Botón Global de Filtros (Offcanvas) --}}
                <button class="btn btn-filter-global" type="button" data-bs-toggle="offcanvas" data-bs-target="#auditoriaFiltros" aria-controls="auditoriaFiltros">
                    <i class="fas fa-sliders-h"></i>
                    <span>Filtrar</span>
                    @php
                        $filtrosActivosCount = ($filtroAccion ? 1 : 0) + ($filtroModelo ? 1 : 0) + ($fechaDesde ? 1 : 0) + ($fechaHasta ? 1 : 0);
                    @endphp
                    @if ($filtrosActivosCount > 0)
                        <span class="badge rounded-pill bg-primary ms-1" style="font-size: 0.68rem; padding: 0.2em 0.55em;">
                            {{ $filtrosActivosCount }}
                        </span>
                    @endif
                </button>

                {{-- Selector de Registros por Página alineado a la derecha --}}
                <select wire:model.live="perPage" class="form-select form-select-sm" style="width: auto; border-radius: 8px; font-weight: 500; font-size: 0.85rem; padding-top: 0.5rem; padding-bottom: 0.5rem; border-color: #cbd5e1;">
                    <option value="15">15 por página</option>
                    <option value="25">25 por página</option>
                    <option value="50">50 por página</option>
                    <option value="100">100 por página</option>
                </select>
            </div>
        </div>

        <div class="card-body-modern">
            <div class="table-wrapper">
                <table class="table-modern w-100 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 14%;" class="ps-3 text-nowrap">Fecha y Hora</th>
                            <th style="width: 20%;" class="text-nowrap">Usuario</th>
                            <th style="width: 15%;" class="text-center text-nowrap">Acción</th>
                            <th style="width: 12%;" class="text-center text-nowrap">Entidad</th>
                            <th style="width: 39%;">Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($auditorias as $auditoria)
                            @php
                                // Datos del usuario
                                $emailDisplay = $auditoria->usuario?->email ?? $auditoria->usuario_email ?? 'Sistema / Invitado';
                                $rolDisplay = $auditoria->usuario?->roles?->pluck('name')->implode(', ') ?: ($auditoria->usuario ? 'Usuario' : 'Sistema');
                                $ipDisplay = $auditoria->ip ?: '127.0.0.1';

                                // Configuración de colores de contraste medio-oscuro para las acciones
                                $accionRaw = strtolower(trim($auditoria->accion ?? ''));
                                [$badgeBg, $badgeColor, $badgeBorder] = match($accionRaw) {
                                    'crear', 'modulo_asignado' => ['#16a34a', '#ffffff', '#15803d'],
                                    'actualizar', 'correo_corregido' => ['#4A6FC1', '#ffffff', '#3b5998'],
                                    'login', 'logout' => ['#7c3aed', '#ffffff', '#6d28d9'],
                                    'eliminar', 'acceso_denegado', 'fallo' => ['#dc2626', '#ffffff', '#b91c1c'],
                                    'modulo_retirado' => ['#d97706', '#ffffff', '#b45309'],
                                    default => ['#475569', '#ffffff', '#334155'],
                                };

                                $textoAccion = match($accionRaw) {
                                    'crear' => 'Creación',
                                    'actualizar' => 'Actualización',
                                    'eliminar' => 'Eliminación',
                                    'acceso_denegado' => 'Acceso denegado',
                                    'login' => 'Inicio de sesión',
                                    'logout' => 'Cierre de sesión',
                                    'modulo_asignado' => 'Módulo asignado',
                                    'modulo_retirado' => 'Módulo retirado',
                                    'correo_corregido' => 'Correo corregido',
                                    default => ucfirst(str_replace('_', ' ', $accionRaw))
                                };

                                $desc = $this->formatearDescripcion($auditoria, $usuariosAfectados);
                            @endphp
                            <tr>
                                {{-- 1. Fecha y Hora --}}
                                <td class="align-middle ps-3" style="width: 14%;">
                                    <div class="fw-bold text-dark" style="font-size: 0.88rem;">
                                        <i class="far fa-calendar-alt text-muted me-1"></i> {{ \Carbon\Carbon::parse($auditoria->created_at)->format('d/m/Y') }}
                                    </div>
                                    <div class="text-muted small" style="font-size: 0.75rem;">
                                        <i class="far fa-clock me-1"></i> {{ \Carbon\Carbon::parse($auditoria->created_at)->format('H:i:s') }}
                                    </div>
                                </td>

                                {{-- 2. Usuario --}}
                                <td class="align-middle" style="width: 20%;">
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 220px; font-size: 0.88rem;" title="{{ $emailDisplay }}">
                                        {{ $emailDisplay }}
                                    </div>
                                    <div class="text-muted small text-truncate" style="font-size: 0.75rem;">
                                        {{ $rolDisplay }} • <span class="font-monospace">IP: {{ $ipDisplay }}</span>
                                    </div>
                                </td>

                                {{-- 3. Acción (Píldora Pastel) --}}
                                <td class="align-middle text-center text-nowrap" style="width: 15%;">
                                    <span class="badge px-3 py-1.5 fw-semibold" style="background-color: {{ $badgeBg }}; color: {{ $badgeColor }}; border: 1px solid {{ $badgeBorder }}; border-radius: 9999px; font-size: 0.76rem;">
                                        {{ $textoAccion }}
                                    </span>
                                </td>

                                {{-- 4. Entidad (Píldora Gris Más Clara) --}}
                                <td class="align-middle text-center text-nowrap" style="width: 12%;">
                                    @if($auditoria->auditable_type)
                                        <span class="badge px-2.5 py-1 fw-semibold text-nowrap" style="background-color: #64748b; color: #ffffff; border: 1px solid #475569; border-radius: 6px; font-size: 0.74rem;">
                                            {{ $this->etiquetaEntidad($auditoria->auditable_type) }} #{{ $auditoria->auditable_id ?? 'N/A' }}
                                        </span>
                                    @else
                                        <span class="text-dark small">-</span>
                                    @endif
                                </td>

                                {{-- 5. Descripción --}}
                                <td class="align-middle" style="width: 39%;">
                                    <div style="color: #000000; line-height: 1.45; font-size: 0.86rem;">
                                        {{ $desc }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-search fa-2x mb-2 d-block text-secondary"></i>
                                    No se encontraron registros de auditoría con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination-wrapper mt-3 px-3 pb-3">
                {{ $auditorias->links() }}
            </div>
        </div>
    </div>

    {{-- Panel Lateral Offcanvas de Filtros --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="auditoriaFiltros" aria-labelledby="auditoriaFiltrosLabel" wire:ignore.self style="width: 380px; max-width: 90vw;">
        <div class="offcanvas-header border-bottom bg-white p-3 px-4 d-flex justify-content-between align-items-center">
            <h5 class="offcanvas-title fw-bold text-dark mb-0 d-flex align-items-center gap-2" id="auditoriaFiltrosLabel" style="font-size: 1.1rem;">
                <i class="fas fa-sliders-h" style="color: #4A6FC1;"></i> Filtros de Auditoría
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body p-4 bg-light">
            {{-- Filtro Acción (Select) --}}
            <div class="mb-3" wire:key="filtro-accion-wrapper">
                <label for="filtroAccion" class="form-label fw-semibold text-dark small mb-1">
                    <i class="fas fa-bolt me-1" style="color: #4A6FC1;"></i> Acción
                </label>
                <select id="filtroAccion" wire:model.live="filtroAccion" class="form-select select-modern w-100" style="border-radius: 8px; border-color: #cbd5e1;">
                    <option value="">Todas las acciones</option>
                    @foreach($accionesDisponibles as $accion)
                        @php
                            $nombreAccionOpcion = match(strtolower($accion)) {
                                'crear' => 'Creación',
                                'actualizar' => 'Actualización',
                                'eliminar' => 'Eliminación',
                                'acceso_denegado' => 'Acceso denegado',
                                'login' => 'Inicio de sesión',
                                'logout' => 'Cierre de sesión',
                                'modulo_asignado' => 'Módulo asignado',
                                'modulo_retirado' => 'Módulo retirado',
                                'correo_corregido' => 'Correo corregido',
                                default => ucfirst(str_replace('_', ' ', $accion))
                            };
                        @endphp
                        <option value="{{ $accion }}">{{ $nombreAccionOpcion }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filtro Fecha Desde (Input Date) --}}
            <div class="mb-3">
                <label for="fechaDesde" class="form-label fw-semibold text-dark small mb-1">
                    <i class="far fa-calendar-alt me-1" style="color: #4A6FC1;"></i> Fecha Desde
                </label>
                <input type="date" id="fechaDesde" wire:model.live="fechaDesde" class="form-control" style="border-radius: 8px; border-color: #cbd5e1;">
            </div>

            {{-- Filtro Fecha Hasta (Input Date) --}}
            <div class="mb-3">
                <label for="fechaHasta" class="form-label fw-semibold text-dark small mb-1">
                    <i class="far fa-calendar-alt me-1" style="color: #4A6FC1;"></i> Fecha Hasta
                </label>
                <input type="date" id="fechaHasta" wire:model.live="fechaHasta" class="form-control" style="border-radius: 8px; border-color: #cbd5e1;">
            </div>

            {{-- Filtro Entidad / Modelo (Select) --}}
            <div class="mb-3" wire:key="filtro-modelo-wrapper">
                <label for="filtroModelo" class="form-label fw-semibold text-dark small mb-1">
                    <i class="fas fa-cube me-1" style="color: #4A6FC1;"></i> Entidad
                </label>
                <select id="filtroModelo" wire:model.live="filtroModelo" class="form-select select-modern w-100" style="border-radius: 8px; border-color: #cbd5e1;">
                    <option value="">Todas las entidades</option>
                    @foreach($modelosDisponibles as $modelo)
                        <option value="{{ $modelo }}">{{ $this->etiquetaEntidad($modelo) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="d-flex align-items-center mt-4 pt-3 border-top text-muted small" style="font-size: 0.78rem;">
                <i class="fas fa-shield-alt text-secondary me-2"></i>
                <span>Registros inmutables de solo lectura protegidos por el sistema.</span>
            </div>
        </div>

        {{-- Footer con Botones Limpiar y Aplicar --}}
        <div class="offcanvas-footer p-3 px-4 border-top bg-white d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-secondary-modern" wire:click="limpiarFiltros">
                <i class="fas fa-undo-alt me-1"></i> Limpiar
            </button>
            <button type="button" class="btn btn-primary-modern" data-bs-dismiss="offcanvas">
                <i class="fas fa-check me-1"></i> Aplicar
            </button>
        </div>
    </div>

    {{-- Script de inicialización de tooltips y control de Offcanvas --}}
    <script>
        function initAuditoriaTooltips() {
            if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                document.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"]').forEach(function (el) {
                    new bootstrap.Tooltip(el);
                });
            } else if (window.$ && typeof $.fn.tooltip === 'function') {
                $('[data-toggle="tooltip"], [data-bs-toggle="tooltip"]').tooltip();
            }
        }

        // Manejador reactivo para Offcanvas (compatible con Bootstrap 5 y fallback vanilla)
        document.addEventListener('click', function (e) {
            const trigger = e.target.closest('[data-bs-toggle="offcanvas"], [data-toggle="offcanvas"]');
            if (trigger) {
                e.preventDefault();
                const selector = trigger.getAttribute('data-bs-target') || trigger.getAttribute('data-target') || trigger.getAttribute('href');
                if (selector) {
                    const panel = document.querySelector(selector);
                    if (panel) {
                        if (window.bootstrap && window.bootstrap.Offcanvas) {
                            window.bootstrap.Offcanvas.getOrCreateInstance(panel).show();
                        } else {
                            panel.style.visibility = 'visible';
                            panel.classList.add('show');
                            let backdrop = document.querySelector('.offcanvas-backdrop');
                            if (!backdrop) {
                                backdrop = document.createElement('div');
                                backdrop.className = 'offcanvas-backdrop fade show';
                                document.body.appendChild(backdrop);
                                backdrop.addEventListener('click', function () {
                                    panel.classList.remove('show');
                                    setTimeout(() => { if (!panel.classList.contains('show')) panel.style.visibility = 'hidden'; }, 300);
                                    backdrop.remove();
                                    document.body.style.overflow = '';
                                });
                            }
                            document.body.style.overflow = 'hidden';
                        }
                    }
                }
                return;
            }

            const dismiss = e.target.closest('[data-bs-dismiss="offcanvas"], [data-dismiss="offcanvas"]');
            if (dismiss) {
                const panel = dismiss.closest('.offcanvas');
                if (panel) {
                    if (window.bootstrap && window.bootstrap.Offcanvas) {
                        window.bootstrap.Offcanvas.getOrCreateInstance(panel).hide();
                    } else {
                        panel.classList.remove('show');
                        setTimeout(() => { if (!panel.classList.contains('show')) panel.style.visibility = 'hidden'; }, 300);
                        document.querySelectorAll('.offcanvas-backdrop').forEach(b => b.remove());
                        document.body.style.overflow = '';
                    }
                }
            }
        });

        document.addEventListener('DOMContentLoaded', initAuditoriaTooltips);
        document.addEventListener('livewire:initialized', function () {
            if (window.Livewire && Livewire.hook) {
                Livewire.hook('morph.updated', () => {
                    initAuditoriaTooltips();
                });
            }
        });
    </script>
</div>
