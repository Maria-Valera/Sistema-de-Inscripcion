@extends('adminlte::page')

@section('title', 'Configuración de Reportes PDF')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modal-styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maria-tablas.css') }}">
    <style>
        .cfg-layout { display: grid; grid-template-columns: 270px minmax(0, 1fr); gap: 1.25rem; align-items: start; }
        @media (max-width: 991px) { .cfg-layout { grid-template-columns: 1fr; } }
        .cfg-lista { display: flex; flex-direction: column; gap: 0.35rem; }
        .cfg-item { display: flex; align-items: center; gap: 0.6rem; padding: 0.65rem 0.85rem; border-radius: 10px; text-decoration: none; color: #334155; font-size: 0.86rem; font-weight: 600; border: 1px solid transparent; transition: all .15s; }
        .cfg-item:hover { background: #f1f5f9; color: #1e3a8a; }
        .cfg-item.activo { background: #eff6ff; color: #1e3a8a; border-color: #93c5fd; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.9rem; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.9rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
        @media (max-width: 767px) { .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; } }
        .sec-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem 1.15rem; margin-bottom: 1.15rem; }
        .sec-box h6 { font-weight: 700; color: #1e3a8a; margin-bottom: 0.8rem; font-size: 0.92rem; }
        .check-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 0.55rem; }
        .check-card { display: flex; align-items: center; gap: 0.5rem; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.7rem; font-size: 0.84rem; cursor: pointer; }
        .var-chip { display: inline-block; background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; border-radius: 6px; padding: 1px 6px; font-family: monospace; font-size: 0.76rem; margin: 2px; }
    </style>
@stop

@section('content_header')
    <div class="content-header-modern">
        <div class="header-content">
            <div class="header-title">
                <div class="icon-wrapper"><i class="fas fa-sliders-h"></i></div>
                <div>
                    <h1 class="title-main">Configuración de Reportes PDF</h1>
                    <p class="title-subtitle">
                        Personaliza tamaño de hoja, orientación, márgenes, colores, logo, redacción y campos visibles de cada reporte oficial
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.reportes_notas.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver a Reportes
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="main-container">
        @include('admin.lapsos._mensajes')

        @if ($errors->any())
            <div class="alert alert-danger alert-fluida">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="alert-cuerpo">
                    <strong>Revisa los campos:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="cfg-layout">
            {{-- Menú lateral de los 10 reportes configurables --}}
            <div class="card-modern">
                <div class="card-body-modern p-3">
                    <div class="small fw-bold text-muted text-uppercase mb-2 px-1">Reportes del sistema ({{ count($catalogo) }})</div>
                    <div class="cfg-lista">
                        @foreach ($catalogo as $clave => $meta)
                            <a href="{{ route('admin.reportes_notas.configuracion.index', ['reporte' => $clave]) }}"
                                class="cfg-item {{ $claveActiva === $clave ? 'activo' : '' }}">
                                <i class="fas fa-file-pdf"></i>
                                <span>{{ $meta['nombre'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Formulario completo del reporte seleccionado --}}
            <div class="card-modern">
                <div class="card-header-modern d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="header-left d-flex align-items-center gap-3">
                        <div class="header-icon"><i class="fas fa-paint-brush"></i></div>
                        <div>
                            <h3 class="mb-0">{{ $definicion['nombre'] }}</h3>
                            <p class="mb-0 text-muted">
                                {{ $config->exists ? 'Personalizado (guardado en BD)' : 'Usando diseño oficial por defecto' }}
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.reportes_notas.configuracion.restaurar', $claveActiva) }}"
                        onsubmit="return confirm('¿Restaurar este reporte a su diseño y textos oficiales por defecto?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="fas fa-undo me-1"></i> Restaurar por defecto
                        </button>
                    </form>
                </div>

                <div class="card-body-modern p-4">
                    <form method="POST" action="{{ route('admin.reportes_notas.configuracion.update', $claveActiva) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        {{-- 1. Hoja, orientación, márgenes y tipografía --}}
                        <div class="sec-box">
                            <h6><i class="fas fa-ruler-combined me-1"></i> 1. Tamaño de hoja, orientación y estilo</h6>
                            <div class="grid-3 mb-3">
                                <div>
                                    <label for="cfg_hoja" class="form-label-modern">Tamaño de hoja</label>
                                    <select id="cfg_hoja" name="tamano_hoja" class="form-control-modern">
                                        <option value="letter" @selected(old('tamano_hoja', $config->tamano_hoja) === 'letter')>Carta (Letter · 216 × 279 mm)</option>
                                        <option value="legal" @selected(old('tamano_hoja', $config->tamano_hoja) === 'legal')>Oficio (Legal · 216 × 356 mm)</option>
                                        <option value="a4" @selected(old('tamano_hoja', $config->tamano_hoja) === 'a4')>A4 (210 × 297 mm)</option>
                                        <option value="custom" @selected(old('tamano_hoja', $config->tamano_hoja) === 'custom')>Personalizado (en mm)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="cfg_orient" class="form-label-modern">Orientación</label>
                                    <select id="cfg_orient" name="orientacion" class="form-control-modern">
                                        <option value="portrait" @selected(old('orientacion', $config->orientacion) === 'portrait')>Vertical (Portrait)</option>
                                        <option value="landscape" @selected(old('orientacion', $config->orientacion) === 'landscape')>Horizontal (Landscape)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="cfg_fuente" class="form-label-modern">Tipografía</label>
                                    <select id="cfg_fuente" name="fuente" class="form-control-modern">
                                        <option value="DejaVu Sans" @selected(old('fuente', $config->fuente) === 'DejaVu Sans')>DejaVu Sans (Moderna)</option>
                                        <option value="Helvetica" @selected(old('fuente', $config->fuente) === 'Helvetica')>Helvetica (Limpia)</option>
                                        <option value="Times-Roman" @selected(old('fuente', $config->fuente) === 'Times-Roman')>Times Roman (Clásica oficial)</option>
                                    </select>
                                </div>
                            </div>

                            <div id="bloqueCustomMm" class="grid-2 mb-3 {{ old('tamano_hoja', $config->tamano_hoja) === 'custom' ? '' : 'd-none' }}">
                                <div>
                                    <label for="cfg_ancho" class="form-label-modern">Ancho personalizado (mm)</label>
                                    <input type="number" id="cfg_ancho" name="ancho_mm" class="form-control-modern" min="100" max="500"
                                        value="{{ old('ancho_mm', $config->ancho_mm ?? 216) }}">
                                </div>
                                <div>
                                    <label for="cfg_alto" class="form-label-modern">Alto personalizado (mm)</label>
                                    <input type="number" id="cfg_alto" name="alto_mm" class="form-control-modern" min="100" max="600"
                                        value="{{ old('alto_mm', $config->alto_mm ?? 279) }}">
                                </div>
                            </div>

                            <div class="grid-4 mb-3">
                                <div>
                                    <label class="form-label-modern small">Margen sup. (mm)</label>
                                    <input type="number" name="margen_superior" class="form-control-modern" min="2" max="40"
                                        value="{{ old('margen_superior', $config->margen_superior) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern small">Margen der. (mm)</label>
                                    <input type="number" name="margen_derecho" class="form-control-modern" min="2" max="40"
                                        value="{{ old('margen_derecho', $config->margen_derecho) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern small">Margen inf. (mm)</label>
                                    <input type="number" name="margen_inferior" class="form-control-modern" min="2" max="40"
                                        value="{{ old('margen_inferior', $config->margen_inferior) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern small">Margen izq. (mm)</label>
                                    <input type="number" name="margen_izquierdo" class="form-control-modern" min="2" max="40"
                                        value="{{ old('margen_izquierdo', $config->margen_izquierdo) }}">
                                </div>
                            </div>

                            <div class="grid-3">
                                <div>
                                    <label class="form-label-modern">Tamaño fuente base (pt)</label>
                                    <input type="number" step="0.5" min="6" max="16" name="tamano_fuente" class="form-control-modern"
                                        value="{{ old('tamano_fuente', $config->tamano_fuente) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern">Color principal (encabezados)</label>
                                    <input type="color" name="color_primario" class="form-control form-control-color w-100" style="height: 44px;"
                                        value="{{ old('color_primario', $config->color_primario) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern">Color de acento / líneas</label>
                                    <input type="color" name="color_acento" class="form-control form-control-color w-100" style="height: 44px;"
                                        value="{{ old('color_acento', $config->color_acento) }}">
                                </div>
                            </div>
                        </div>

                        {{-- 2. Logo institucional --}}
                        <div class="sec-box">
                            <h6><i class="fas fa-image me-1"></i> 2. Logo del reporte</h6>
                            <div class="grid-3 align-items-center">
                                <div>
                                    <label class="check-card mb-0">
                                        <input type="checkbox" name="mostrar_logo" value="1" @checked(old('mostrar_logo', $config->mostrar_logo))>
                                        <span>Mostrar logo en este reporte</span>
                                    </label>
                                </div>
                                <div>
                                    <label class="form-label-modern small">Tamaño del logo (px)</label>
                                    <input type="number" name="logo_tamano_px" class="form-control-modern" min="24" max="120"
                                        value="{{ old('logo_tamano_px', $config->logo_tamano_px) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern small">Subir logo propio (opcional)</label>
                                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                                </div>
                            </div>
                            @if ($config->logo_path)
                                <div class="d-flex align-items-center gap-3 mt-2 pt-2 border-top">
                                    <img src="{{ asset('storage/' . $config->logo_path) }}" alt="Logo personalizado" style="height: 42px; border-radius: 6px; border: 1px solid #cbd5e1;">
                                    <label class="small text-danger mb-0">
                                        <input type="checkbox" name="quitar_logo" value="1"> Quitar logo propio y volver al logo institucional por defecto
                                    </label>
                                </div>
                            @endif
                        </div>

                        {{-- 3. Encabezados, textos y redacción --}}
                        <div class="sec-box">
                            <h6><i class="fas fa-pen-fancy me-1"></i> 3. Escritura, membrete, redacción y firmas</h6>
                            <div class="mb-3">
                                <label class="form-label-modern">Membrete / Encabezado superior (puedes usar saltos de línea)</label>
                                <textarea name="encabezado_superior" rows="2" class="form-control-modern">{{ old('encabezado_superior', $config->encabezado_superior) }}</textarea>
                            </div>
                            <div class="grid-2 mb-3">
                                <div>
                                    <label class="form-label-modern">Título principal del reporte</label>
                                    <input type="text" name="titulo" class="form-control-modern" value="{{ old('titulo', $config->titulo) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern">Subtítulo (opcional)</label>
                                    <input type="text" name="subtitulo" class="form-control-modern" value="{{ old('subtitulo', $config->subtitulo) }}">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label-modern">Cuerpo / texto introductorio o redacción personalizada (opcional)</label>
                                <textarea name="cuerpo_texto" rows="3" class="form-control-modern">{{ old('cuerpo_texto', $config->cuerpo_texto) }}</textarea>
                                <div class="mt-1 small text-muted">
                                    Variables disponibles (en Constancia y textos):
                                    @foreach (['{estudiante}', '{cedula}', '{grado}', '{seccion}', '{anio_escolar}', '{director}', '{cedula_director}', '{plantel}', '{ubicacion}', '{fecha}'] as $v)
                                        <span class="var-chip">{{ $v }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label-modern">Pie de página / nota legal</label>
                                <textarea name="pie_pagina" rows="2" class="form-control-modern">{{ old('pie_pagina', $config->pie_pagina) }}</textarea>
                            </div>
                            <div class="grid-3">
                                <div>
                                    <label class="form-label-modern small">Rótulo Firma 1</label>
                                    <input type="text" name="firma_1" class="form-control-modern" value="{{ old('firma_1', $config->firma_1) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern small">Rótulo Firma 2</label>
                                    <input type="text" name="firma_2" class="form-control-modern" value="{{ old('firma_2', $config->firma_2) }}">
                                </div>
                                <div>
                                    <label class="form-label-modern small">Rótulo Firma 3</label>
                                    <input type="text" name="firma_3" class="form-control-modern" value="{{ old('firma_3', $config->firma_3) }}">
                                </div>
                            </div>
                        </div>

                        {{-- 4. Campos y columnas activables --}}
                        <div class="sec-box">
                            <h6><i class="fas fa-check-square me-1"></i> 4. Campos y bloques visibles en este reporte</h6>
                            <div class="check-grid mb-3">
                                @foreach ($definicion['campos_disponibles'] ?? [] as $claveCampo => $etiquetaCampo)
                                    <label class="check-card mb-0">
                                        <input type="checkbox" name="campos_visibles[{{ $claveCampo }}]" value="1"
                                            @checked($config->campoActivo($claveCampo))>
                                        <span>{{ $etiquetaCampo }}</span>
                                    </label>
                                @endforeach
                            </div>

                            {{-- Campos adicionales personalizados (para cambios futuros de formato sin tocar código) --}}
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-muted">Campos / notas adicionales personalizados (se muestran en el reporte):</span>
                                <button type="button" id="btnAgregarExtra" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-plus me-1"></i> Agregar campo
                                </button>
                            </div>
                            <div id="contenedorExtras" class="d-flex flex-column gap-2">
                                @foreach ($config->campos_extra ?? [] as $ex)
                                    <div class="d-flex gap-2 align-items-center fila-extra">
                                        <input type="text" name="extra_etiqueta[]" class="form-control form-control-sm" placeholder="Etiqueta (ej. Código Circuito)" value="{{ $ex['etiqueta'] ?? '' }}">
                                        <input type="text" name="extra_valor[]" class="form-control form-control-sm" placeholder="Valor (ej. CIR-04-ARAURE)" value="{{ $ex['valor'] ?? '' }}">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-extra"><i class="fas fa-times"></i></button>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" class="btn-primary-modern">
                                <i class="fas fa-save me-1"></i> Guardar configuración del reporte
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const selHoja = document.getElementById('cfg_hoja');
            const customBox = document.getElementById('bloqueCustomMm');
            selHoja?.addEventListener('change', () => {
                customBox?.classList.toggle('d-none', selHoja.value !== 'custom');
            });

            const cont = document.getElementById('contenedorExtras');
            document.getElementById('btnAgregarExtra')?.addEventListener('click', () => {
                const div = document.createElement('div');
                div.className = 'd-flex gap-2 align-items-center fila-extra';
                div.innerHTML = `
                    <input type="text" name="extra_etiqueta[]" class="form-control form-control-sm" placeholder="Etiqueta (ej. Código Circuito)">
                    <input type="text" name="extra_valor[]" class="form-control form-control-sm" placeholder="Valor (ej. CIR-04-ARAURE)">
                    <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-extra"><i class="fas fa-times"></i></button>
                `;
                cont.appendChild(div);
            });

            cont?.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-quitar-extra');
                if (btn) btn.closest('.fila-extra')?.remove();
            });
        });
    </script>
@stop
