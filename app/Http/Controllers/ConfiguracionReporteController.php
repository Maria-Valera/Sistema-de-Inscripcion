<?php

namespace App\Http\Controllers;

use App\Services\Notas\ConfiguracionReporteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Panel de configuración visual y de contenido para los 10 reportes PDF del sistema (solo Admin / Subdirectora).
class ConfiguracionReporteController extends Controller
{
    public function index(Request $request, ConfiguracionReporteService $service): View
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Solo Administración o Subdirección puede configurar los reportes.');

        $catalogo = $service->catalogo();
        $claveActiva = (string) $request->query('reporte', 'boletin');
        if (! array_key_exists($claveActiva, $catalogo)) {
            $claveActiva = 'boletin';
        }

        $definicion = $catalogo[$claveActiva];
        $config = $service->obtener($claveActiva);

        return view('admin.notas.reportes.configuracion', compact(
            'catalogo',
            'claveActiva',
            'definicion',
            'config'
        ));
    }

    public function update(Request $request, string $clave, ConfiguracionReporteService $service): RedirectResponse
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Solo Administración o Subdirección puede configurar los reportes.');

        $catalogo = $service->catalogo();
        abort_unless(array_key_exists($clave, $catalogo), 404, 'Reporte no reconocido.');

        $datos = $request->validate([
            'tamano_hoja' => ['required', Rule::in(['letter', 'legal', 'a4', 'custom'])],
            'ancho_mm' => ['nullable', 'required_if:tamano_hoja,custom', 'integer', 'min:100', 'max:500'],
            'alto_mm' => ['nullable', 'required_if:tamano_hoja,custom', 'integer', 'min:100', 'max:600'],
            'orientacion' => ['required', Rule::in(['portrait', 'landscape'])],
            'margen_superior' => ['required', 'integer', 'min:2', 'max:40'],
            'margen_derecho' => ['required', 'integer', 'min:2', 'max:40'],
            'margen_inferior' => ['required', 'integer', 'min:2', 'max:40'],
            'margen_izquierdo' => ['required', 'integer', 'min:2', 'max:40'],
            'fuente' => ['required', Rule::in(['DejaVu Sans', 'Helvetica', 'Times-Roman'])],
            'tamano_fuente' => ['required', 'numeric', 'min:6', 'max:16'],
            'color_primario' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_acento' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'mostrar_logo' => ['nullable', 'boolean'],
            'quitar_logo' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'logo_tamano_px' => ['required', 'integer', 'min:24', 'max:120'],
            'encabezado_superior' => ['nullable', 'string', 'max:500'],
            'titulo' => ['nullable', 'string', 'max:180'],
            'subtitulo' => ['nullable', 'string', 'max:220'],
            'cuerpo_texto' => ['nullable', 'string', 'max:3000'],
            'pie_pagina' => ['nullable', 'string', 'max:500'],
            'firma_1' => ['nullable', 'string', 'max:120'],
            'firma_2' => ['nullable', 'string', 'max:120'],
            'firma_3' => ['nullable', 'string', 'max:120'],
            'campos_visibles' => ['nullable', 'array'],
            'extra_etiqueta' => ['nullable', 'array'],
            'extra_etiqueta.*' => ['nullable', 'string', 'max:120'],
            'extra_valor' => ['nullable', 'array'],
            'extra_valor.*' => ['nullable', 'string', 'max:255'],
        ], [
            'ancho_mm.required_if' => 'Indica el ancho en milímetros para hoja personalizada.',
            'alto_mm.required_if' => 'Indica el alto en milímetros para hoja personalizada.',
            'logo.image' => 'El logo debe ser una imagen válida (PNG, JPG o WEBP).',
        ]);

        $service->guardar(
            $clave,
            $datos,
            $request->file('logo'),
            (bool) $request->boolean('quitar_logo'),
            auth()->user()
        );

        return redirect()
            ->route('admin.reportes_notas.configuracion.index', ['reporte' => $clave])
            ->with('success', "Configuración del reporte «{$catalogo[$clave]['nombre']}» guardada correctamente.");
    }

    public function restaurar(string $clave, ConfiguracionReporteService $service): RedirectResponse
    {
        abort_if(auth()->user()->esSoloDocente(), 403, 'Solo Administración o Subdirección puede restaurar reportes.');

        $catalogo = $service->catalogo();
        abort_unless(array_key_exists($clave, $catalogo), 404, 'Reporte no reconocido.');

        $service->restaurar($clave);

        return redirect()
            ->route('admin.reportes_notas.configuracion.index', ['reporte' => $clave])
            ->with('success', "El reporte «{$catalogo[$clave]['nombre']}» fue restaurado a su diseño oficial por defecto.");
    }
}
