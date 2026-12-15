<?php

// Qué roles reciben los módulos de María (misma estructura que config/roles_modulos.php).
// '*' = todos los permisos del modulo.

return [
    'Admin' => [
        'calendario_academico' => '*',
        'configuracion_evaluacion' => '*',
        'lapsos' => '*',
        'cortes' => '*',
        'titulo_seriales' => '*',
        'calificaciones' => '*',
        'cierre_lapso' => '*',
        'alertas_rendimiento' => '*',
        'materia_pendiente' => '*',
        'control_docentes' => '*',
        'reportes_notas' => '*',
    ],
    'Subdirectora' => [
        'calendario_academico' => '*',
        'configuracion_evaluacion' => '*',
        'lapsos' => '*',
        'cortes' => '*',
        'titulo_seriales' => '*',
        'calificaciones' => '*',
        'cierre_lapso' => '*',
        'alertas_rendimiento' => '*',
        'materia_pendiente' => '*',
        'control_docentes' => '*',
        'reportes_notas' => '*',
    ],
    'Docente' => [
        'calificaciones' => '*',
        'cierre_lapso' => ['ver'],
        'materia_pendiente' => '*',
        'reportes_notas' => '*',
    ],
];
