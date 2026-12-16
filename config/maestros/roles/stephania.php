<?php

// Qué roles reciben los módulos de Stephania (misma estructura que config/roles_modulos.php).

return [
    'Admin' => [
        'anio_escolar' => '*',
        'institucion' => '*',
        'escala_literal' => '*',
        'autoridad_firmante' => '*',
        'carga_academica' => '*',
        'inscripciones_listas' => '*',
        'secciones' => '*',
        'solicitudes_disponibilidad' => '*',
        'horario_laboral' => '*',
    ],
    'Subdirectora' => [
        'anio_escolar' => '*',
        'escala_literal' => '*',
        'carga_academica' => '*',
        'inscripciones_listas' => '*',
        'secciones' => '*',
        'solicitudes_disponibilidad' => '*',
        'horario_laboral' => '*',
    ],
    'Docente' => [
        'carga_academica' => ['ver'],
        'inscripciones_listas' => ['ver'],
        'secciones' => ['ver'],
        'mis_grupos' => ['ver'],
        'mi_disponibilidad' => ['ver'],
    ],
];
