<?php

// Qué roles reciben los módulos de José (misma estructura que config/roles_modulos.php).

return [
    'Admin' => [
        'pensums'               => '*',
        'malla_curricular'      => '*',
        'conversion_reglas'     => '*',
        'menciones'             => '*',
        'solicitud_correccions' => '*',
        'exoneracions'          => '*',
        'resultado_anual'       => '*',
        'nota_certificadas'     => '*',
    ],
    'Subdirectora' => [
        'pensums'               => '*',
        'malla_curricular'      => '*',
        'conversion_reglas'     => '*',
        'menciones'             => '*',
        'solicitud_correccions' => '*',
        'exoneracions'          => '*',
        'resultado_anual'       => '*',
        'nota_certificadas'     => '*',
    ],
    'Docente' => [
        'solicitud_correccions' => ['ver', 'solicitar'],
        'resultado_anual'       => ['ver'],
    ],
];
