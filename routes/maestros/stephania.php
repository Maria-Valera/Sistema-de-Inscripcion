<?php

// Maestros de Stephania Linarez: Calendario académico, Eventos, Configuración de evaluación, Lapsos, Cortes.
// Solo Stephania edita este archivo. Se carga dentro del grupo admin de routes/web.php.

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Horario\SeleccionarAnioEscolarController;
use App\Http\Controllers\Horario\AnioEscolarController;
use App\Http\Controllers\InstitucionController;
use App\Http\Controllers\EscalaLiteralController;
use App\Http\Controllers\AutoridadFirmanteController;
use App\Http\Controllers\InscripcionController;
use App\Http\Controllers\InscripcionGrupoEstableController;
use App\Http\Controllers\MisGruposEstablesController;
use App\Http\Controllers\SeccionController;
use App\Http\Controllers\DocenteDisponibilidadController;
use App\Http\Controllers\SolicitudDisponibilidadController;
use App\Http\Controllers\CalendarioAcademicoController;
use App\Http\Controllers\HorarioLaboralController;

Route::middleware(['permission:anio_escolar.cambiar'])->group(function () {
    Route::get('seleccionar-anio', [SeleccionarAnioEscolarController::class, 'index'])
        ->name('anio-escolar.seleccionar');

    Route::post('seleccionar-anio', [SeleccionarAnioEscolarController::class, 'guardar'])
        ->name('anio-escolar.guardar');
});

// Maestro S1: Datos del Plantel (Instituciones)
Route::middleware(['permission:institucion.ver|institucion.gestionar'])->group(function () {
    Route::resource('institucion', InstitucionController::class);
});

// Maestro S2: Escala Literal
Route::middleware('permission:escala_literal.ver')->group(function () {
    Route::get('escala-literal', [EscalaLiteralController::class, 'index'])->name('escala-literal.index');
});
Route::middleware('permission:escala_literal.gestionar')->group(function () {
    Route::resource('escala-literal', EscalaLiteralController::class)->except(['index', 'show']);
});

// Maestro S4: Autoridades Firmantes
Route::middleware('permission:autoridad_firmante.ver')->group(function () {
    Route::get('autoridad-firmante/personas-por-cargo', [AutoridadFirmanteController::class, 'personasPorCargo'])->name('autoridad-firmante.personas-por-cargo');
    Route::get('autoridad-firmante', [AutoridadFirmanteController::class, 'index'])->name('autoridad-firmante.index');
});
Route::middleware('permission:autoridad_firmante.gestionar')->group(function () {
    Route::resource('autoridad-firmante', AutoridadFirmanteController::class)->except(['index', 'show']);
});

// Maestro S0: Gestión de Años Escolares
Route::middleware(['permission:anio_escolar.gestionar'])->group(function () {
    Route::get('anio-escolar/crear', [AnioEscolarController::class, 'create'])->name('anio-escolar.create');
    Route::resource('anio-escolar', AnioEscolarController::class)->except(['create']);
});

// TS1: Inscripción de Estudiantes a Grupos Estables
Route::middleware('permission:inscripciones.gestionar|inscripciones_listas.gestionar|prosecucion.gestionar')->group(function () {
    Route::get('inscripciones/{inscripcion}/grupo-estable', [InscripcionGrupoEstableController::class, 'create'])
        ->name('inscripciones.grupo-estable.create');
    Route::post('inscripciones/{inscripcion}/grupo-estable', [InscripcionGrupoEstableController::class, 'store'])
        ->name('inscripciones.grupo-estable.store');
});

// TS1: Mis Grupos Estables (Docente)
Route::middleware('permission:mis_grupos.ver')->group(function () {
    Route::get('mis-grupos', [MisGruposEstablesController::class, 'index'])->name('mis-grupos.index');
    Route::get('mis-grupos/create', [MisGruposEstablesController::class, 'create'])->name('mis-grupos.create');
    Route::post('mis-grupos', [MisGruposEstablesController::class, 'store'])->name('mis-grupos.store');
    Route::get('mis-grupos/{id}/edit', [MisGruposEstablesController::class, 'edit'])->name('mis-grupos.edit');
    Route::put('mis-grupos/{id}', [MisGruposEstablesController::class, 'update'])->name('mis-grupos.update');
    Route::get('mis-grupos/{id}', [MisGruposEstablesController::class, 'show'])->name('mis-grupos.show');
});

// Gestión de Secciones (Dashboard de Sección)
Route::middleware('permission:secciones.ver|inscripciones_listas.ver')->group(function () {
    Route::get('secciones', [SeccionController::class, 'index'])->name('secciones.index');
    Route::get('secciones/{id}', [SeccionController::class, 'show'])->name('secciones.show');
});

// TS3: Listas por Sección y Retiro de Estudiantes
Route::middleware('permission:inscripciones_listas.ver')->group(function () {
    Route::get('inscripciones/listas', [InscripcionController::class, 'indexListas'])->name('inscripciones.listas');
});
Route::middleware('permission:inscripciones_listas.gestionar')->group(function () {
    Route::post('inscripciones/{inscripcion_id}/retirar', [InscripcionController::class, 'retirarEstudiante'])->name('inscripciones.retirar');
    Route::post('inscripciones/secciones/{seccion_id}/cerrar', [InscripcionController::class, 'cerrarSeccion'])->name('inscripciones.cerrar-seccion');
});

// TS4: Mi Disponibilidad (Docente)
Route::middleware('permission:mi_disponibilidad.ver')->group(function () {
    Route::get('mi-disponibilidad', [DocenteDisponibilidadController::class, 'index'])->name('mi-disponibilidad.index');
    Route::get('mi-disponibilidad/create', [DocenteDisponibilidadController::class, 'create'])->name('mi-disponibilidad.create');
    Route::post('mi-disponibilidad', [DocenteDisponibilidadController::class, 'store'])->name('mi-disponibilidad.store');
    Route::delete('mi-disponibilidad/{id}', [DocenteDisponibilidadController::class, 'destroy'])->name('mi-disponibilidad.destroy');
});

// TS4: Solicitudes de Disponibilidad (Subdirectora / Admin)
Route::middleware('permission:solicitudes_disponibilidad.ver')->group(function () {
    Route::get('solicitudes-disponibilidad', [SolicitudDisponibilidadController::class, 'index'])->name('solicitudes-disponibilidad.index');
});
Route::middleware('permission:solicitudes_disponibilidad.gestionar')->group(function () {
    Route::post('solicitudes-disponibilidad/{id}/aprobar', [SolicitudDisponibilidadController::class, 'aprobar'])->name('solicitudes-disponibilidad.aprobar');
    Route::post('solicitudes-disponibilidad/{id}/rechazar', [SolicitudDisponibilidadController::class, 'rechazar'])->name('solicitudes-disponibilidad.rechazar');
});

// Hitos del Sistema en Calendario Académico
Route::middleware('permission:calendario_academico.gestionar')->group(function () {
    Route::post('calendario_academico/{calendarioAcademico}/hitos', [CalendarioAcademicoController::class, 'updateHitos'])
        ->name('calendario_academico.update-hitos');
});

// TS6: Horario Laboral (Administrativo y Obrero)
Route::middleware('permission:horario_laboral.gestionar')->group(function () {
    Route::get('horario-laboral/buscar-persona', [HorarioLaboralController::class, 'buscarPersona'])
        ->name('horario-laboral.buscar-persona');
    Route::get('horario-laboral/personal/crear', [HorarioLaboralController::class, 'createPersonal'])
        ->name('horario-laboral.personal.create');
    Route::post('horario-laboral/personal', [HorarioLaboralController::class, 'storePersonal'])
        ->name('horario-laboral.personal.store');
    Route::post('horario-laboral/generar', [HorarioLaboralController::class, 'generar'])
        ->name('horario-laboral.generar');
    Route::post('horario-laboral/enviar-correos-masivo', [HorarioLaboralController::class, 'enviarCorreosMasivo'])
        ->name('horario-laboral.enviar-correos-masivo');
    Route::post('horario-laboral/default/{tipo}', [HorarioLaboralController::class, 'guardarDefault'])
        ->name('horario-laboral.default.guardar');
    Route::post('horario-laboral/{personal_id}/enviar-correo', [HorarioLaboralController::class, 'enviarCorreo'])
        ->name('horario-laboral.enviar-correo');
    Route::post('horario-laboral/{personal_id}/restablecer', [HorarioLaboralController::class, 'restablecerPersonal'])
        ->name('horario-laboral.restablecer');
    Route::post('horario-laboral/{personal_id}/limpiar-override', [HorarioLaboralController::class, 'limpiarOverride'])
        ->name('horario-laboral.limpiar-override');
    Route::post('horario-laboral/{personal_id}/asignar', [HorarioLaboralController::class, 'asignarBloque'])
        ->name('horario-laboral.asignar');
    Route::delete('horario-laboral/{id}', [HorarioLaboralController::class, 'liberarBloque'])
        ->name('horario-laboral.liberar');
});
Route::middleware('permission:horario_laboral.ver')->group(function () {
    Route::get('horario-laboral', [HorarioLaboralController::class, 'index'])
        ->name('horario-laboral.index');
    Route::get('horario-laboral/pdf/consolidado', [HorarioLaboralController::class, 'pdfConsolidado'])
        ->name('horario-laboral.pdf.consolidado');
    Route::get('horario-laboral/{personal_id}/pdf', [HorarioLaboralController::class, 'pdfIndividual'])
        ->name('horario-laboral.pdf.individual');
    Route::get('horario-laboral/{personal_id}', [HorarioLaboralController::class, 'show'])
        ->name('horario-laboral.show');
});
