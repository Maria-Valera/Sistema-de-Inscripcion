<?php

// Breadcrumbs de los maestros y transacciones de María. Solo María edita este archivo.

use App\Models\Lapso;
use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as Trail;

Breadcrumbs::for('admin.lapsos.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Lapsos y Cortes', route('admin.lapsos.index'));
});

Breadcrumbs::for('admin.cortes.index', function (Trail $trail, Lapso $lapso) {
    $trail->parent('admin.lapsos.index');
    $trail->push("Cortes de {$lapso->nombre}", route('admin.cortes.index', $lapso));
});

Breadcrumbs::for('admin.calificaciones.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Carga de Notas', route('admin.calificaciones.index'));
});

Breadcrumbs::for('admin.cierre_lapso.index', function (Trail $trail, Lapso $lapso) {
    $trail->parent('admin.lapsos.index');
    $trail->push("Cierre · {$lapso->nombre}", route('admin.cierre_lapso.index', $lapso));
});

Breadcrumbs::for('admin.alertas_rendimiento.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Alertas de Rendimiento', route('admin.alertas_rendimiento.index'));
});


Breadcrumbs::for('admin.materia_pendiente.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Materia Pendiente (4 Momentos)', route('admin.materia_pendiente.index'));
});


Breadcrumbs::for('admin.reportes_notas.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Boletines y Sábana de Notas', route('admin.reportes_notas.index'));
});


Breadcrumbs::for('admin.control_docentes.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Control de Docentes', route('admin.control_docentes.index'));
});

Breadcrumbs::for('admin.reportes_notas.estadistica', function (Trail $trail) {
    $trail->parent('admin.reportes_notas.index');
    $trail->push('Estadística de Promedios', route('admin.reportes_notas.estadistica'));
});

Breadcrumbs::for('admin.reportes_notas.aplazados', function (Trail $trail) {
    $trail->parent('admin.reportes_notas.index');
    $trail->push('Reporte de Estudiantes Aplazados', route('admin.reportes_notas.aplazados'));
});

Breadcrumbs::for('admin.reportes_notas.demografica', function (Trail $trail) {
    $trail->parent('admin.reportes_notas.index');
    $trail->push('Estadística Demográfica', route('admin.reportes_notas.demografica'));
});

Breadcrumbs::for('admin.reparaciones.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Reparaciones y Áreas Pendientes', route('admin.reparaciones.index'));
});

Breadcrumbs::for('admin.promocion_anual.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Promoción Anual', route('admin.promocion_anual.index'));
});
