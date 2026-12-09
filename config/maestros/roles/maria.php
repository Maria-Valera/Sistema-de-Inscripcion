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
        'evaluaciones' => '*',
        'calificaciones' => '*',
        'cierre_lapso' => '*',
        'alertas_rendimiento' => '*',
    ],
    'Subdirectora' => [
        'calendario_academico' => '*',
        'configuracion_evaluacion' => '*',
        'lapsos' => '*',
        'cortes' => '*',
        'titulo_seriales' => '*',
        'evaluaciones' => '*',
        'calificaciones' => '*',
        'cierre_lapso' => '*',
        'alertas_rendimiento' => '*',
    ],
    'Docente' => [
        'evaluaciones' => '*',
        'calificaciones' => '*',
        'cierre_lapso' => ['ver'],
    ],
];
