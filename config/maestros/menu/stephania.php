<?php

// Opciones del menú de Stephania. Solo Stephania edita este archivo.
// 'calendario' = Calendario y Evaluación, 'notas' = Notas, 'institucion' = Institución.

return [
    'calendario'  => [],
    'notas'       => [
        // Ocultado temporalmente del menú a solicitud
        // [
        //     'text' => 'Cargas Académicas',
        //     'url'  => 'admin/cargas-academicas',
        //     'icon' => 'fas fa-chalkboard-teacher',
        //     'can'  => 'carga_academica.ver',
        // ],
        [
            'text' => 'Escala Literal',
            'url'  => 'admin/escala-literal',
            'icon' => 'fas fa-sort-alpha-down',
            'can'  => 'escala_literal.ver',
        ],
        [
            'text' => 'Mis Grupos Estables',
            'url'  => 'admin/mis-grupos',
            'icon' => 'fas fa-futbol',
            'can'  => 'mis_grupos.ver',
        ],
        [
            'text' => 'Mi Disponibilidad',
            'url'  => 'admin/mi-disponibilidad',
            'icon' => 'fas fa-calendar-times',
            'can'  => 'mi_disponibilidad.ver',
        ],
        [
            'text' => 'Solicitudes de Disponibilidad',
            'url'  => 'admin/solicitudes-disponibilidad',
            'icon' => 'fas fa-user-clock',
            'can'  => 'solicitudes_disponibilidad.ver',
        ],
        [
            'text' => 'Horario Laboral',
            'url'  => 'admin/horario-laboral',
            'icon' => 'fas fa-user-clock',
            'can'  => 'horario_laboral.ver',
        ],
    ],
    'institucion' => [
        [
            'text' => 'Datos del Plantel',
            'url'  => 'admin/institucion',
            'icon' => 'fas fa-school',
            'can'  => 'institucion.ver',
        ],
        [
            'text' => 'Autoridades Firmantes',
            'url'  => 'admin/autoridad-firmante',
            'icon' => 'fas fa-signature',
            'can'  => 'autoridad_firmante.ver',
        ],
        [
            'text' => 'Años Escolares',
            'url'  => 'admin/anio-escolar',
            'icon' => 'fas fa-calendar-alt',
            'can'  => 'anio_escolar.gestionar',
        ],
    ],
];
