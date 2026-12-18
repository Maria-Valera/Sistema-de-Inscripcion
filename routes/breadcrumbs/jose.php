<?php

// Breadcrumbs de los maestros de José. Solo José edita este archivo.

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as Trail;

Breadcrumbs::for('admin.pensums.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Planes de Estudio (Pensums)', route('admin.pensums.index'));
});

Breadcrumbs::for('admin.malla-curricular.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Malla Curricular', route('admin.malla-curricular.index'));
});

Breadcrumbs::for('admin.pensums.malla', function (Trail $trail, $pensum) {
    $trail->parent('admin.pensums.index');
    $trail->push('Malla: ' . $pensum->codigo . ' — ' . $pensum->nombre, route('admin.pensums.malla', $pensum));
});

Breadcrumbs::for('admin.conversion-reglas.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Reglas de Conversión', route('admin.conversion-reglas.index'));
});

Breadcrumbs::for('admin.menciones.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Menciones y Ciclos', route('admin.menciones.index'));
});

// Transacciones de José (TJ1 - TJ4)
Breadcrumbs::for('admin.solicitud-correcciones.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Solicitudes de Corrección', route('admin.solicitud-correcciones.index'));
});

Breadcrumbs::for('admin.exoneraciones.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Exoneraciones (RF-10)', route('admin.exoneraciones.index'));
});

Breadcrumbs::for('admin.resultado-anual.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Resultado Anual y Áreas Quedadas', route('admin.resultado-anual.index'));
});

Breadcrumbs::for('admin.nota-certificadas.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Notas Certificadas y Conversión', route('admin.nota-certificadas.index'));
});
