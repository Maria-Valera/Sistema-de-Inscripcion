<?php

namespace App\Services\Notas;

use App\Models\ConfiguracionReporte;
use App\Models\User;
use Barryvdh\DomPDF\PDF;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Administra la configuración visual, de hoja, logo, textos y campos visibles
 * de todos los reportes PDF institucionales y académicos.
 */
class ConfiguracionReporteService
{
    /**
     * Catálogo completo de los 10 reportes PDF configurables con sus valores por defecto y campos activables.
     *
     * @return array<string, array<string, mixed>>
     */
    public function catalogo(): array
    {
        return [
            'boletin' => [
                'nombre' => 'Boletín de Calificaciones',
                'tamano_hoja' => 'letter',
                'orientacion' => 'landscape',
                'margen_superior' => 8,
                'margen_derecho' => 10,
                'margen_inferior' => 8,
                'margen_izquierdo' => 10,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 8.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#991b1b',
                'mostrar_logo' => true,
                'logo_tamano_px' => 54,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'BOLETÍN DE CALIFICACIONES',
                'subtitulo' => 'Educación Media General',
                'cuerpo_texto' => '',
                'pie_pagina' => 'Documento oficial emitido por el Departamento de Control de Estudios y Evaluación.',
                'firma_1' => 'Director(a)',
                'firma_2' => 'Coordinador(a) de Evaluación',
                'firma_3' => 'Representante',
                'campos_disponibles' => [
                    'codigo_estudiante' => 'Código por iniciales del estudiante',
                    'inasistencias' => 'Columnas de % Inasistencias (Ina. 1 / 2 / 3)',
                    'promedio_seccion' => 'Columna Promedio de la Sección (Secc.)',
                    'posicion_seccion' => 'Posición y Promedio General en la Sección',
                    'grupos_interes' => 'Bloque de Grupos de Interés / Estables',
                    'materia_pendiente' => 'Bloque de Materia Pendiente (4 Momentos)',
                    'observaciones' => 'Cuadro de Observaciones y Firmas',
                ],
            ],
            'sabana' => [
                'nombre' => 'Sábana de Notas',
                'tamano_hoja' => 'legal',
                'orientacion' => 'landscape',
                'margen_superior' => 8,
                'margen_derecho' => 8,
                'margen_inferior' => 8,
                'margen_izquierdo' => 8,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 7.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#991b1b',
                'mostrar_logo' => true,
                'logo_tamano_px' => 44,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'SÁBANA DE CALIFICACIONES',
                'subtitulo' => 'Resumen anual por sección (Lapsos 1, 2, 3 y Definitiva)',
                'cuerpo_texto' => '',
                'pie_pagina' => 'Resumen de calificaciones definitivas por año y sección.',
                'firma_1' => 'Director(a)',
                'firma_2' => 'Control de Estudios',
                'firma_3' => 'Docente Guía',
                'campos_disponibles' => [
                    'cedula' => 'Columna Cédula de Identidad',
                    'promedio' => 'Columna Promedio General',
                    'leyenda' => 'Leyenda de abreviaturas de áreas',
                    'firmas' => 'Bloque de Firmas',
                ],
            ],
            'planilla_docente' => [
                'nombre' => 'Planilla del Docente (Registro Informativo)',
                'tamano_hoja' => 'legal',
                'orientacion' => 'landscape',
                'margen_superior' => 7,
                'margen_derecho' => 7,
                'margen_inferior' => 7,
                'margen_izquierdo' => 7,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 7.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#991b1b',
                'mostrar_logo' => true,
                'logo_tamano_px' => 44,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'REGISTRO INFORMATIVO DE LOS PROCESOS DE APRENDIZAJE',
                'subtitulo' => 'Evaluación por Cortes y Definitiva de Lapso',
                'cuerpo_texto' => '',
                'pie_pagina' => 'Planilla emitida al concluir el cierre de los 4 cortes del lapso.',
                'firma_1' => 'Docente de la Asignatura',
                'firma_2' => 'Coordinador(a) de Evaluación',
                'firma_3' => 'Subdirector(a) Académico(a)',
                'campos_disponibles' => [
                    'art_112' => 'Subcolumna Art. 112 en cada corte',
                    'conversatorio' => 'Bloque de Conversatorio (llenado manual)',
                    'inasistencias' => 'Columnas de Inasistencias / Art. 109',
                    'escala' => 'Cuadro de Escala Cuantitativa / Cualitativa',
                ],
            ],
            'estadistica_promedios' => [
                'nombre' => 'Estadística de Promedios Académicos',
                'tamano_hoja' => 'letter',
                'orientacion' => 'portrait',
                'margen_superior' => 10,
                'margen_derecho' => 10,
                'margen_inferior' => 10,
                'margen_izquierdo' => 10,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 8.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#059669',
                'mostrar_logo' => true,
                'logo_tamano_px' => 48,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'REPORTE ESTADÍSTICO DE PROMEDIOS ACADÉMICOS',
                'subtitulo' => 'Rendimiento consolidado por sección y área de formación',
                'cuerpo_texto' => '',
                'pie_pagina' => 'Indicador estadístico para análisis pedagógico.',
                'firma_1' => 'Director(a)',
                'firma_2' => 'Subdirector(a) Académico(a)',
                'firma_3' => '',
                'campos_disponibles' => [
                    'resumen_kpi' => 'Resumen de indicadores globales',
                    'tabla_secciones' => 'Tabla por Sección',
                    'tabla_areas' => 'Tabla por Área de Formación',
                ],
            ],
            'aplazados' => [
                'nombre' => 'Reporte de Estudiantes Aplazados',
                'tamano_hoja' => 'letter',
                'orientacion' => 'landscape',
                'margen_superior' => 10,
                'margen_derecho' => 10,
                'margen_inferior' => 10,
                'margen_izquierdo' => 10,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 8.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#991b1b',
                'mostrar_logo' => true,
                'logo_tamano_px' => 48,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'REPORTE ANALÍTICO DE ESTUDIANTES APLAZADOS',
                'subtitulo' => 'Cantidad, porcentaje y relación nominal por sección, área y corte',
                'cuerpo_texto' => '',
                'pie_pagina' => 'Indicador de rendimiento estudiantil por corte evaluativo.',
                'firma_1' => 'Coordinador(a) de Evaluación',
                'firma_2' => 'Subdirector(a) Académico(a)',
                'firma_3' => '',
                'campos_disponibles' => [
                    'resumen_cortes' => 'Tabla resumen (% aplazados por sección/área/corte)',
                    'relacion_nominal' => 'Relación nominal detallada de estudiantes aplazados',
                    'art_112' => 'Columna de nota Art. 112',
                ],
            ],
            'constancia_estudio' => [
                'nombre' => 'Constancia de Estudios',
                'tamano_hoja' => 'letter',
                'orientacion' => 'portrait',
                'margen_superior' => 18,
                'margen_derecho' => 20,
                'margen_inferior' => 18,
                'margen_izquierdo' => 20,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 10.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#991b1b',
                'mostrar_logo' => true,
                'logo_tamano_px' => 62,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'CONSTANCIA DE ESTUDIO',
                'subtitulo' => '',
                'cuerpo_texto' => 'Quien suscribe, {director}, titular de la Cédula de Identidad N° {cedula_director}, en su carácter de Director(a) del {plantel}, hace constar por medio de la presente que el(la) estudiante {estudiante}, titular de la Cédula de Identidad N° {cedula}, cursa estudios regulares en esta institución en el {grado}, Sección "{seccion}", durante el Año Escolar {anio_escolar}.',
                'pie_pagina' => 'Constancia que se expide a petición de la parte interesada en {ubicacion}, a la fecha {fecha}.',
                'firma_1' => 'Director(a) del Plantel',
                'firma_2' => 'Sello Húmedo de la Institución',
                'firma_3' => '',
                'campos_disponibles' => [
                    'membrete_oficial' => 'Encabezado República / Ministerio',
                    'codigo_dea' => 'Mostrar Código DEA / Teléfono en pie',
                    'sello' => 'Espacio para sello institucional',
                ],
            ],
            'demografica' => [
                'nombre' => 'Estadística Demográfica (Edad, Sexo y Nacionalidad)',
                'tamano_hoja' => 'legal',
                'orientacion' => 'landscape',
                'margen_superior' => 8,
                'margen_derecho' => 8,
                'margen_inferior' => 8,
                'margen_izquierdo' => 8,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 7.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#0f766e',
                'mostrar_logo' => true,
                'logo_tamano_px' => 44,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'ESTADÍSTICA DEMOGRÁFICA DE MATRÍCULA ESTUDIANTIL',
                'subtitulo' => 'Distribución por Grado/Año, Nacionalidad, Sexo y Rango de Edad',
                'cuerpo_texto' => '',
                'pie_pagina' => 'Consolidado de matrícula activa institucional.',
                'firma_1' => 'Director(a)',
                'firma_2' => 'Control de Estudios',
                'firma_3' => '',
                'campos_disponibles' => [
                    'nacionalidad' => 'Columnas de Nacionalidad (Ven./Ext.)',
                    'edades' => 'Desglose por edades (<12 a >20)',
                    'totales' => 'Fila de Totales Generales',
                ],
            ],
            'reparaciones_listado' => [
                'nombre' => 'Listado de Reparación y Áreas Pendientes',
                'tamano_hoja' => 'letter',
                'orientacion' => 'landscape',
                'margen_superior' => 10,
                'margen_derecho' => 10,
                'margen_inferior' => 10,
                'margen_izquierdo' => 10,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 8.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#991b1b',
                'mostrar_logo' => true,
                'logo_tamano_px' => 48,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'LISTADO DE ESTUDIANTES EN REPARACIÓN Y ÁREAS DE FORMACIÓN PENDIENTES',
                'subtitulo' => 'Convocados a recuperación y arrastres de años anteriores',
                'cuerpo_texto' => '',
                'pie_pagina' => 'En áreas pendientes, el asterisco (*) indica aprobación en una oportunidad anterior.',
                'firma_1' => 'Coordinador(a) de Evaluación',
                'firma_2' => 'Director(a)',
                'firma_3' => '',
                'campos_disponibles' => [
                    'tabla_reparaciones' => 'Tabla 1: Convocados / Evaluados en Reparación',
                    'tabla_pendientes' => 'Tabla 2: Áreas de Formación Pendientes (4 Momentos)',
                ],
            ],
            'calendario_escolar' => [
                'nombre' => 'Calendario Escolar con Actividades',
                'tamano_hoja' => 'letter',
                'orientacion' => 'portrait',
                'margen_superior' => 10,
                'margen_derecho' => 10,
                'margen_inferior' => 10,
                'margen_izquierdo' => 10,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 8.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#b45309',
                'mostrar_logo' => true,
                'logo_tamano_px' => 48,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'CALENDARIO ESCOLAR Y ACTIVIDADES ACADÉMICAS',
                'subtitulo' => 'Feriados nacionales, efemérides y actividades institucionales',
                'cuerpo_texto' => '',
                'pie_pagina' => 'Calendario oficial del año escolar.',
                'firma_1' => 'Director(a)',
                'firma_2' => 'Subdirector(a)',
                'firma_3' => '',
                'campos_disponibles' => [
                    'feriados' => 'Incluir feriados nacionales',
                    'efemerides' => 'Incluir efemérides',
                    'lapsos' => 'Mostrar rangos de lapsos y cortes',
                ],
            ],
            'cronograma_actividades' => [
                'nombre' => 'Cronograma de Actividades Semanal',
                'tamano_hoja' => 'letter',
                'orientacion' => 'portrait',
                'margen_superior' => 10,
                'margen_derecho' => 10,
                'margen_inferior' => 10,
                'margen_izquierdo' => 10,
                'fuente' => 'DejaVu Sans',
                'tamano_fuente' => 8.5,
                'color_primario' => '#1e3a8a',
                'color_acento' => '#0f766e',
                'mostrar_logo' => true,
                'logo_tamano_px' => 48,
                'encabezado_superior' => "REPÚBLICA BOLIVARIANA DE VENEZUELA\nMINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN",
                'titulo' => 'CRONOGRAMA DE ACTIVIDADES SEMANAL',
                'subtitulo' => 'Programación pedagógica y administrativa por semana',
                'cuerpo_texto' => '',
                'pie_pagina' => 'Programación sujeta a lineamientos de la Subdirección Académica.',
                'firma_1' => 'Subdirector(a) Académico(a)',
                'firma_2' => 'Director(a)',
                'firma_3' => '',
                'campos_disponibles' => [
                    'eventos' => 'Columna de Eventos / Fechas',
                    'programacion' => 'Columna de Programación / Responsables',
                ],
            ],
        ];
    }

    /** Devuelve la configuración persistida en BD o la instancia con valores por defecto. */
    public function obtener(string $clave): ConfiguracionReporte
    {
        $cat = $this->catalogo();
        $def = $cat[$clave] ?? $cat['boletin'];

        $camposDefault = [];
        foreach (array_keys($def['campos_disponibles'] ?? []) as $k) {
            $camposDefault[$k] = true;
        }

        $modelo = ConfiguracionReporte::where('clave', $clave)->first();
        if (! $modelo) {
            $modelo = new ConfiguracionReporte(array_merge(
                collect($def)->except('campos_disponibles')->all(),
                [
                    'clave' => $clave,
                    'campos_visibles' => $camposDefault,
                    'campos_extra' => [],
                ]
            ));
        } else {
            // Combinar nuevos campos del catálogo si se añadieron después
            $modelo->campos_visibles = array_merge($camposDefault, $modelo->campos_visibles ?? []);
        }

        return $modelo;
    }

    /** Guarda o actualiza la configuración de un reporte (incluyendo subida o eliminación de logo). */
    public function guardar(string $clave, array $datos, ?UploadedFile $logo, bool $quitarLogo, User $usuario): ConfiguracionReporte
    {
        $cat = $this->catalogo();
        $def = $cat[$clave] ?? abort(404, 'Reporte no reconocido.');

        $actual = ConfiguracionReporte::where('clave', $clave)->first();
        $logoPath = $actual?->logo_path;

        if ($quitarLogo && $logoPath) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }

        if ($logo) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $logo->store('reportes_logos', 'public');
        }

        $camposVisibles = [];
        $seleccionados = $datos['campos_visibles'] ?? [];
        foreach (array_keys($def['campos_disponibles'] ?? []) as $campo) {
            $camposVisibles[$campo] = ! empty($seleccionados[$campo]);
        }

        // Parsear campos extra personalizados (pares etiqueta/valor)
        $camposExtra = [];
        $etiquetas = $datos['extra_etiqueta'] ?? [];
        $valores = $datos['extra_valor'] ?? [];
        foreach ($etiquetas as $idx => $etiq) {
            $e = trim((string) $etiq);
            $v = trim((string) ($valores[$idx] ?? ''));
            if ($e !== '' || $v !== '') {
                $camposExtra[] = ['etiqueta' => $e, 'valor' => $v];
            }
        }

        return ConfiguracionReporte::updateOrCreate(
            ['clave' => $clave],
            [
                'nombre' => $def['nombre'],
                'tamano_hoja' => $datos['tamano_hoja'] ?? $def['tamano_hoja'],
                'ancho_mm' => ($datos['tamano_hoja'] ?? '') === 'custom' ? ($datos['ancho_mm'] ?? null) : null,
                'alto_mm' => ($datos['tamano_hoja'] ?? '') === 'custom' ? ($datos['alto_mm'] ?? null) : null,
                'orientacion' => $datos['orientacion'] ?? $def['orientacion'],
                'margen_superior' => (int) ($datos['margen_superior'] ?? $def['margen_superior']),
                'margen_derecho' => (int) ($datos['margen_derecho'] ?? $def['margen_derecho']),
                'margen_inferior' => (int) ($datos['margen_inferior'] ?? $def['margen_inferior']),
                'margen_izquierdo' => (int) ($datos['margen_izquierdo'] ?? $def['margen_izquierdo']),
                'fuente' => $datos['fuente'] ?? $def['fuente'],
                'tamano_fuente' => (float) ($datos['tamano_fuente'] ?? $def['tamano_fuente']),
                'color_primario' => $datos['color_primario'] ?? $def['color_primario'],
                'color_acento' => $datos['color_acento'] ?? $def['color_acento'],
                'mostrar_logo' => ! empty($datos['mostrar_logo']),
                'logo_path' => $logoPath,
                'logo_tamano_px' => (int) ($datos['logo_tamano_px'] ?? $def['logo_tamano_px']),
                'encabezado_superior' => $datos['encabezado_superior'] ?? null,
                'titulo' => $datos['titulo'] ?? null,
                'subtitulo' => $datos['subtitulo'] ?? null,
                'cuerpo_texto' => $datos['cuerpo_texto'] ?? null,
                'pie_pagina' => $datos['pie_pagina'] ?? null,
                'firma_1' => $datos['firma_1'] ?? null,
                'firma_2' => $datos['firma_2'] ?? null,
                'firma_3' => $datos['firma_3'] ?? null,
                'campos_visibles' => $camposVisibles,
                'campos_extra' => $camposExtra,
                'actualizado_por_id' => $usuario->id,
            ]
        );
    }

    /** Restaura un reporte a sus valores oficiales por defecto eliminando su registro personalizado. */
    public function restaurar(string $clave): void
    {
        $actual = ConfiguracionReporte::where('clave', $clave)->first();
        if ($actual) {
            if ($actual->logo_path) {
                Storage::disk('public')->delete($actual->logo_path);
            }
            $actual->delete();
        }
    }

    /** Reemplaza variables dinámicas tipo {estudiante}, {cedula}, {grado}, etc. en un texto configurado. */
    public function interpolar(?string $plantilla, array $variables): string
    {
        if (! $plantilla) {
            return '';
        }

        $reemplazos = [];
        foreach ($variables as $k => $v) {
            $reemplazos['{' . $k . '}'] = (string) $v;
        }

        return strtr($plantilla, $reemplazos);
    }

    /** Aplica el tamaño de hoja y orientación configurados sobre la instancia de DomPDF. */
    public function aplicarPapel(PDF $pdf, ConfiguracionReporte $cfg): PDF
    {
        [$papel, $orientacion] = $cfg->papelDompdf();

        return $pdf->setPaper($papel, $orientacion);
    }

    /** Inyecta `cfgReporte` y resuelve el `logo_path` final (personalizado o por defecto) en los datos de cualquier PDF. */
    public function enriquecerDatos(string $clave, array $datos): array
    {
        $cfg = $this->obtener($clave);
        $datos['cfgReporte'] = $cfg;

        if (! $cfg->mostrar_logo) {
            $datos['logo_path'] = null;
        } elseif ($rutaCustom = $cfg->rutaLogoAbsoluta()) {
            $datos['logo_path'] = $rutaCustom;
        }

        return $datos;
    }
}
