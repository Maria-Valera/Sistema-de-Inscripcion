<?php

// Modulos y permisos de Maria (misma estructura que config/modulos.php). Solo Maria edita este archivo.

return [
    'calendario_academico' => [
        'nombre' => 'Calendario Académico',
        'icono' => 'fas fa-calendar-alt',
        'ruta' => 'admin.calendario_academico.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'calendario_academico.ver',
            'calendario_academico.gestionar',
        ],
    ],

    'configuracion_evaluacion' => [
        'nombre' => 'Configuración de Evaluación',
        'icono' => 'fas fa-sliders-h',
        'ruta' => 'admin.configuracion_evaluacion.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'configuracion_evaluacion.ver',
            'configuracion_evaluacion.gestionar',
        ],
    ],


    'lapsos' => [
        'nombre' => 'Lapsos',
        'icono' => 'fas fa-layer-group',
        'ruta' => 'admin.lapsos.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'lapsos.ver',
            'lapsos.gestionar',
        ],
    ],

    'cortes' => [
        'nombre' => 'Cortes',
        'icono' => 'fas fa-cut',
        'ruta' => 'admin.lapsos.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'cortes.ver',
            'cortes.gestionar',
        ],
    ],

    'titulo_seriales' => [
        'nombre' => 'Seriales de Título',
        'icono' => 'fas fa-barcode',
        'ruta' => 'admin.titulo_seriales.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'titulo_seriales.ver',
            'titulo_seriales.gestionar',
        ],
    ],

    'evaluaciones' => [
        'nombre' => 'Planificación de Evaluaciones',
        'icono' => 'fas fa-tasks',
        'ruta' => 'admin.evaluaciones.index',
        'grupo' => 'notas',
        'permisos' => [
            'evaluaciones.ver',
            'evaluaciones.gestionar',
        ],
    ],

    'calificaciones' => [
        'nombre' => 'Carga de Notas',
        'icono' => 'fas fa-clipboard-list',
        'ruta' => 'admin.evaluaciones.index',
        'grupo' => 'notas',
        'permisos' => [
            'calificaciones.ver',
            'calificaciones.gestionar',
        ],
    ],

    'cierre_lapso' => [
        'nombre' => 'Cierre de Lapso y Notas Oficiales',
        'icono' => 'fas fa-flag-checkered',
        'ruta' => 'admin.lapsos.index',
        'grupo' => 'notas',
        'permisos' => [
            'cierre_lapso.ver',
            'cierre_lapso.gestionar',
        ],
    ],

    'alertas_rendimiento' => [
        'nombre' => 'Alertas de Rendimiento',
        'icono' => 'fas fa-exclamation-triangle',
        'ruta' => 'admin.alertas_rendimiento.index',
        'grupo' => 'notas',
        'permisos' => [
            'alertas_rendimiento.ver',
            'alertas_rendimiento.gestionar',
        ],
    ],
];
