<?php

// Módulos y permisos de Stephania (misma estructura que config/modulos.php). Solo Stephania edita este archivo.

return [
    'anio_escolar' => [
        'nombre' => 'Años Escolares',
        'icono' => 'fas fa-calendar-alt',
        'ruta' => 'admin.anio-escolar.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'anio_escolar.ver',
            'anio_escolar.cambiar',
            'anio_escolar.gestionar',
        ],
    ],
    'institucion' => [
        'nombre' => 'Datos del Plantel',
        'icono' => 'fas fa-school',
        'ruta' => 'admin.institucion.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'institucion.ver',
            'institucion.gestionar',
        ],
    ],
    'escala_literal' => [
        'nombre' => 'Escala Literal',
        'icono' => 'fas fa-sort-alpha-down',
        'ruta' => 'admin.escala-literal.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'escala_literal.ver',
            'escala_literal.gestionar',
        ],
    ],
    'autoridad_firmante' => [
        'nombre' => 'Autoridades Firmantes',
        'icono' => 'fas fa-signature',
        'ruta' => 'admin.autoridad-firmante.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'autoridad_firmante.ver',
            'autoridad_firmante.gestionar',
        ],
    ],
    'inscripciones_listas' => [
        'nombre' => 'Listas y Retiros',
        'icono' => 'fas fa-list-ol',
        'ruta' => 'admin.inscripciones.listas',
        'grupo' => 'notas',
        'permisos' => [
            'inscripciones_listas.ver',
            'inscripciones_listas.gestionar',
        ],
    ],
    'secciones' => [
        'nombre' => 'Gestión de Secciones',
        'icono' => 'fas fa-chalkboard-teacher',
        'ruta' => 'admin.secciones.index',
        'grupo' => 'notas',
        'permisos' => [
            'secciones.ver',
            'secciones.gestionar',
        ],
    ],
    'mis_grupos' => [
        'nombre' => 'Mis Grupos Estables',
        'icono' => 'fas fa-futbol',
        'ruta' => 'admin.mis-grupos.index',
        'grupo' => 'notas',
        'permisos' => [
            'mis_grupos.ver',
        ],
    ],
    'mi_disponibilidad' => [
        'nombre' => 'Mi Disponibilidad',
        'icono' => 'fas fa-calendar-times',
        'ruta' => 'admin.mi-disponibilidad.index',
        'grupo' => 'calendario',
        'permisos' => [
            'mi_disponibilidad.ver',
        ],
    ],
    'solicitudes_disponibilidad' => [
        'nombre' => 'Solicitudes de Disponibilidad',
        'icono' => 'fas fa-user-clock',
        'ruta' => 'admin.solicitudes-disponibilidad.index',
        'grupo' => 'calendario',
        'permisos' => [
            'solicitudes_disponibilidad.ver',
            'solicitudes_disponibilidad.gestionar',
        ],
    ],
    'horario_laboral' => [
        'nombre' => 'Horario Laboral',
        'icono' => 'fas fa-user-clock',
        'ruta' => 'admin.horario-laboral.index',
        'grupo' => 'calendario',
        'permisos' => [
            'horario_laboral.ver',
            'horario_laboral.gestionar',
        ],
    ],
];
