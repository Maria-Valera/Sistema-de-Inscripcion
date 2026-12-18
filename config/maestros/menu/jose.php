<?php

// Opciones del menú de José. Solo José edita este archivo.
// 'calendario' = Calendario y Evaluación, 'notas' = Notas, 'institucion' = Institución.

return [
    'calendario'  => [],
    'notas'       => [
        [
            'text' => 'Planes de Estudio (Pensums)',
            'url'  => 'admin/pensums',
            'icon' => 'fas fa-graduation-cap',
            'can'  => 'pensums.ver',
        ],
        [
            'text' => 'Reglas de Conversión',
            'url'  => 'admin/conversion-reglas',
            'icon' => 'fas fa-exchange-alt',
            'can'  => 'conversion_reglas.ver',
        ],
        [
            'text' => 'Menciones y Ciclos',
            'url'  => 'admin/menciones',
            'icon' => 'fas fa-certificate',
            'can'  => 'menciones.ver',
        ],
        [
            'text' => 'Solicitudes de Corrección',
            'url'  => 'admin/solicitud-correcciones',
            'icon' => 'fas fa-edit',
            'can'  => 'solicitud_correccions.ver',
        ],
        [
            'text' => 'Exoneraciones',
            'url'  => 'admin/exoneraciones',
            'icon' => 'fas fa-user-shield',
            'can'  => 'exoneracions.ver',
        ],
        [
            'text' => 'Resultado Anual y Quedadas',
            'url'  => 'admin/resultado-anual',
            'icon' => 'fas fa-clipboard-check',
            'can'  => 'resultado_anual.ver',
        ],
        [
            'text' => 'Notas Certificadas',
            'url'  => 'admin/nota-certificadas',
            'icon' => 'fas fa-file-signature',
            'can'  => 'nota_certificadas.ver',
        ],
    ],
    'institucion' => [],
];
