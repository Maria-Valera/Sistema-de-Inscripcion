<?php

// Módulos y permisos de José (misma estructura que config/modulos.php). Solo José edita este archivo.

return [
    'pensums' => [
        'nombre' => 'Planes de Estudio (Pensums)',
        'icono' => 'fas fa-graduation-cap',
        'ruta' => 'admin.pensums.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'pensums.ver',
            'pensums.gestionar',
        ],
    ],
    'malla_curricular' => [
        'nombre' => 'Malla Curricular',
        'icono' => 'fas fa-layer-group',
        'ruta' => 'admin.malla-curricular.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'malla_curricular.ver',
            'malla_curricular.gestionar',
        ],
    ],
    'conversion_reglas' => [
        'nombre' => 'Reglas de Conversión',
        'icono' => 'fas fa-exchange-alt',
        'ruta' => 'admin.conversion-reglas.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'conversion_reglas.ver',
            'conversion_reglas.gestionar',
        ],
    ],
    'menciones' => [
        'nombre' => 'Menciones y Ciclos',
        'icono' => 'fas fa-certificate',
        'ruta' => 'admin.menciones.index',
        'grupo' => 'configuracion',
        'permisos' => [
            'menciones.ver',
            'menciones.gestionar',
        ],
    ],
    // Transacciones TJ1 - TJ4
    'solicitud_correccions' => [
        'nombre' => 'Solicitudes de Corrección',
        'icono' => 'fas fa-edit',
        'ruta' => 'admin.solicitud-correcciones.index',
        'grupo' => 'notas',
        'permisos' => [
            'solicitud_correccions.ver',
            'solicitud_correccions.solicitar',
            'solicitud_correccions.resolver',
        ],
    ],
    'exoneracions' => [
        'nombre' => 'Exoneraciones (RF-10)',
        'icono' => 'fas fa-user-shield',
        'ruta' => 'admin.exoneraciones.index',
        'grupo' => 'notas',
        'permisos' => [
            'exoneracions.ver',
            'exoneracions.gestionar',
        ],
    ],
    'resultado_anual' => [
        'nombre' => 'Resultado Anual y Áreas Quedadas',
        'icono' => 'fas fa-clipboard-check',
        'ruta' => 'admin.resultado-anual.index',
        'grupo' => 'notas',
        'permisos' => [
            'resultado_anual.ver',
            'resultado_anual.gestionar',
        ],
    ],
    'nota_certificadas' => [
        'nombre' => 'Notas Certificadas y Conversión',
        'icono' => 'fas fa-file-signature',
        'ruta' => 'admin.nota-certificadas.index',
        'grupo' => 'notas',
        'permisos' => [
            'nota_certificadas.ver',
            'nota_certificadas.gestionar',
        ],
    ],
];
