<?php

// Opciones del menú de María. Solo María edita este archivo.
// 'calendario' = Calendario y Evaluación, 'notas' = Notas, 'institucion' = Institución.

return [
    'calendario' => [
        [
            'text' => 'Calendario Académico',
            'url' => 'admin/calendario_academico',
            'icon' => 'fas fa-fw fa-calendar-alt',
            'active' => ['admin/calendario_academico', 'admin/calendario_academico/nuevo*', 'regex:@^admin/calendario_academico/\d+@'],
            'can' => 'calendario_academico.ver',
        ],
        [
            'text' => 'Eventos Anuales y Feriados',
            'url' => 'admin/calendario_academico/eventos-anuales',
            'icon' => 'fas fa-fw fa-sync-alt',
            'active' => ['admin/calendario_academico/eventos-anuales*'],
            'can' => 'calendario_academico.ver',
        ],
        [
            'text' => 'Configuración de Evaluación',
            'url' => 'admin/configuracion_evaluacion',
            'icon' => 'fas fa-fw fa-sliders-h',
            'active' => ['admin/configuracion_evaluacion*'],
            'can' => 'configuracion_evaluacion.ver',
        ],
        [
            'text' => 'Lapsos y Cortes',
            'url' => 'admin/lapsos',
            'icon' => 'fas fa-fw fa-layer-group',
            'active' => ['admin/lapsos*'],
            'can' => 'lapsos.ver',
        ],
    ],
    'notas' => [
        [
            'text' => 'Carga de Notas',
            'url' => 'admin/calificaciones',
            'icon' => 'fas fa-fw fa-clipboard-check',
            'active' => ['admin/calificaciones*'],
            'can' => 'calificaciones.ver',
        ],
        [
            'text' => 'Materia Pendiente',
            'url' => 'admin/materia_pendiente',
            'icon' => 'fas fa-fw fa-book-medical',
            'active' => ['admin/materia_pendiente*'],
            'can' => 'materia_pendiente.ver',
        ],
        [
            'text' => 'Reparaciones',
            'url' => 'admin/reparaciones',
            'icon' => 'fas fa-fw fa-redo-alt',
            'active' => ['admin/reparaciones'],
            'can' => 'reparaciones.ver',
        ],
        [
            'text' => 'Promoción Anual',
            'url' => 'admin/promocion_anual',
            'icon' => 'fas fa-fw fa-graduation-cap',
            'active' => ['admin/promocion_anual*'],
            'can' => 'promocion_anual.ver',
        ],
        [
            'text' => 'Alertas de Rendimiento',
            'url' => 'admin/alertas_rendimiento',
            'icon' => 'fas fa-fw fa-exclamation-triangle',
            'active' => ['admin/alertas_rendimiento*'],
            'can' => 'alertas_rendimiento.ver',
        ],
        [
            'text' => 'Control de Docentes',
            'url' => 'admin/control_docentes',
            'icon' => 'fas fa-fw fa-user-clock',
            'active' => ['admin/control_docentes*'],
            'can' => 'control_docentes.ver',
        ],
        [
            'text' => 'Reportes',
            'icon' => 'fas fa-fw fa-file-pdf',
            'can' => 'reportes_notas.ver',
            'submenu' => [
                [
                    'text' => 'Boletines y Sábana',
                    'url' => 'admin/reportes_notas',
                    'icon' => 'fas fa-fw fa-file-alt',
                    'active' => ['admin/reportes_notas'],
                    'can' => 'reportes_notas.ver',
                ],
                [
                    'text' => 'Estadística de Promedios',
                    'url' => 'admin/reportes_notas/estadistica',
                    'icon' => 'fas fa-fw fa-chart-bar',
                    'active' => ['admin/reportes_notas/estadistica*'],
                    'can' => 'control_docentes.ver',
                ],
                [
                    'text' => 'Reporte de Aplazados',
                    'url' => 'admin/reportes_notas/aplazados',
                    'icon' => 'fas fa-fw fa-user-times',
                    'active' => ['admin/reportes_notas/aplazados*'],
                    'can' => 'control_docentes.ver',
                ],
                [
                    'text' => 'Estadística Demográfica',
                    'url' => 'admin/reportes_notas/demografica',
                    'icon' => 'fas fa-fw fa-users',
                    'active' => ['admin/reportes_notas/demografica*'],
                    'can' => 'control_docentes.ver',
                ],
                [
                    'text' => 'Listado Reparación y Pend.',
                    'url' => 'admin/reparaciones/listado',
                    'icon' => 'fas fa-fw fa-list-alt',
                    'active' => ['admin/reparaciones/listado*'],
                    'can' => 'reparaciones.ver',
                ],
                [
                    'text' => 'Configurar Reportes PDF',
                    'url' => 'admin/reportes_notas/configuracion',
                    'icon' => 'fas fa-fw fa-sliders-h',
                    'active' => ['admin/reportes_notas/configuracion*'],
                    'can' => 'control_docentes.ver',
                ],
                [
                    'text' => 'Datos del Plantel',
                    'url' => 'admin/institucion',
                    'icon' => 'fas fa-fw fa-school',
                    'active' => ['admin/institucion*'],
                    'can' => 'institucion.ver',
                ],
            ],
        ],
        [
            'text' => 'Seriales de Título',
            'url' => 'admin/titulo_seriales',
            'icon' => 'fas fa-fw fa-barcode',
            'active' => ['admin/titulo_seriales*'],
            'can' => 'titulo_seriales.ver',
        ],
    ],
    'institucion' => [],
];
