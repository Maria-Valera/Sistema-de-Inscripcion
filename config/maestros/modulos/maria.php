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

    'calificaciones' => [
        'nombre' => 'Carga de Notas',
        'icono' => 'fas fa-clipboard-list',
        'ruta' => 'admin.calificaciones.index',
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
        ],
    ],

    'materia_pendiente' => [
        'nombre' => 'Materia Pendiente (4 Momentos)',
        'icono' => 'fas fa-book-medical',
        'ruta' => 'admin.materia_pendiente.index',
        'grupo' => 'notas',
        'permisos' => [
            'materia_pendiente.ver',
            'materia_pendiente.gestionar',
        ],
    ],
        'reparaciones' => [
        'nombre' => 'Reparaciones y Áreas Pendientes',
        'icono' => 'fas fa-redo-alt',
        'ruta' => 'admin.reparaciones.index',
        'grupo' => 'notas',
        'permisos' => [
            'reparaciones.ver',
            'reparaciones.gestionar',
        ],
    ],

    'promocion_anual' => [
        'nombre' => 'Promoción Anual',
        'icono' => 'fas fa-graduation-cap',
        'ruta' => 'admin.promocion_anual.index',
        'grupo' => 'notas',
        'permisos' => [
            'promocion_anual.ver',
            'promocion_anual.gestionar',
        ],
    ],

    'control_docentes' => [
        'nombre' => 'Control de Docentes (Notas Pendientes)',
        'icono' => 'fas fa-user-clock',
        'ruta' => 'admin.control_docentes.index',
        'grupo' => 'notas',
        'permisos' => [
            'control_docentes.ver',
        ],
    ],

    'reportes_notas' => [
        'nombre' => 'Boletines y Sábana de Notas',
        'icono' => 'fas fa-file-pdf',
        'ruta' => 'admin.reportes_notas.index',
        'grupo' => 'notas',
        'permisos' => [
            'reportes_notas.ver',
        ],
    ],
];
