<?php

// Breadcrumbs de los maestros de Stephania. Solo Stephania edita este archivo.

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as Trail;

Breadcrumbs::for('admin.institucion.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Datos del Plantel', route('admin.institucion.index'));
});

Breadcrumbs::for('admin.escala-literal.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Escala Literal', route('admin.escala-literal.index'));
});

Breadcrumbs::for('admin.autoridad-firmante.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Autoridades Firmantes', route('admin.autoridad-firmante.index'));
});

Breadcrumbs::for('admin.anio-escolar.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Años Escolares', route('admin.anio-escolar.index'));
});

Breadcrumbs::for('admin.anio-escolar.create', function (Trail $trail) {
    $trail->parent('admin.anio-escolar.index');
    $trail->push('Nuevo Año Escolar', route('admin.anio-escolar.create'));
});

Breadcrumbs::for('admin.inscripciones.listas', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Listas por Sección y Retiros', route('admin.inscripciones.listas'));
});

Breadcrumbs::for('admin.secciones.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Gestión de Secciones', route('admin.secciones.index'));
});

Breadcrumbs::for('admin.secciones.show', function (Trail $trail, $seccion) {
    $seccionModel = $seccion instanceof \App\Models\Seccion
        ? $seccion
        : \App\Models\Seccion::with('grado')->find($seccion);

    $trail->parent('admin.secciones.index');
    if ($seccionModel) {
        $trail->push(($seccionModel->grado?->nombre_grado ?? 'Sección') . ' - Sección ' . $seccionModel->nombre, route('admin.secciones.show', $seccionModel->id));
    } else {
        $trail->push('Detalle de Sección');
    }
});

Breadcrumbs::for('admin.mis-grupos.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Mis Grupos Estables', route('admin.mis-grupos.index'));
});

Breadcrumbs::for('admin.mis-grupos.create', function (Trail $trail) {
    $trail->parent('admin.mis-grupos.index');
    $trail->push('Ofertar Nuevo Grupo Estable', route('admin.mis-grupos.create'));
});

Breadcrumbs::for('admin.mis-grupos.show', function (Trail $trail, $carga) {
    $cargaModel = $carga instanceof \App\Models\CargaAcademica
        ? $carga->loadMissing('grupoEstable')
        : \App\Models\CargaAcademica::with('grupoEstable')->find($carga);

    $trail->parent('admin.mis-grupos.index');
    if ($cargaModel) {
        $trail->push($cargaModel->grupoEstable?->nombre_grupo_estable ?? 'Detalle de Grupo', route('admin.mis-grupos.show', $cargaModel->id));
    } else {
        $trail->push('Detalle de Grupo');
    }
});

Breadcrumbs::for('admin.mis-grupos.edit', function (Trail $trail, $carga) {
    $trail->parent('admin.mis-grupos.index');
    $trail->push('Modificar Mi Grupo Estable');
});

Breadcrumbs::for('admin.inscripciones.grupo-estable.create', function (Trail $trail, $inscripcion) {
    $trail->parent('home');
    $trail->push('Inscribir a Grupo Estable');
});

// TS6: Horario del Personal
Breadcrumbs::for('admin.horario-laboral.index', function (Trail $trail) {
    $trail->parent('home');
    $trail->push('Horario del Personal', route('admin.horario-laboral.index'));
});

Breadcrumbs::for('admin.horario-laboral.show', function (Trail $trail, $personal_id) {
    $trail->parent('admin.horario-laboral.index');
    $trail->push('Detalle de Horario', route('admin.horario-laboral.show', $personal_id));
});
