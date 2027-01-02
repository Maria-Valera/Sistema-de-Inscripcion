<?php

// Maestros de María Valera. Solo María edita este archivo.
// Se carga dentro del grupo admin de routes/web.php: prefijo /admin, nombre admin.*,
// auth, verified y forzar.cambio.password.

use App\Http\Middleware\BloquearDuranteCierreLapso;
use App\Http\Controllers\PromocionAnualController;
use App\Http\Controllers\ReparacionController;
use App\Http\Controllers\AlertaRendimientoController;
use App\Http\Controllers\AsistenteAnioEscolarController;
use App\Http\Controllers\CalendarioAcademicoController;
use App\Http\Controllers\CalificacionController;
use App\Http\Controllers\CierreLapsoController;
use App\Http\Controllers\ConfiguracionEvaluacionController;
use App\Http\Controllers\ConfiguracionReporteController;
use App\Http\Controllers\CorteController;
use App\Http\Controllers\LapsoController;
use App\Http\Controllers\NotaMateriaPendienteController;
use App\Http\Controllers\ReporteNotasController;
use App\Http\Controllers\TituloSerialController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventoAnualController;
use App\Http\Controllers\ControlDocentesController;
use App\Http\Controllers\ReporteAplazadosController;
use App\Http\Controllers\ReporteInstitucionalController;

// ===== M1 y M2: Calendario académico y sus eventos =====
// Sin verificar.anio.escolar: se puede cargar el calendario de un año que todavía no esté activo.
Route::middleware(['permission:calendario_academico.ver'])->group(function () {
    Route::get('calendario_academico', [CalendarioAcademicoController::class, 'index'])->name('calendario_academico.index');
    Route::get('calendario_academico/eventos-anuales', [EventoAnualController::class, 'index'])->name('calendario_academico.eventos_anuales.index');
});

Route::middleware(['permission:calendario_academico.gestionar'])->group(function () {
    Route::post('calendario_academico/eventos-anuales', [EventoAnualController::class, 'store'])->name('calendario_academico.eventos_anuales.store');
    Route::put('calendario_academico/eventos-anuales/{eventoAnual}', [EventoAnualController::class, 'update'])->name('calendario_academico.eventos_anuales.update');
    Route::delete('calendario_academico/eventos-anuales/{eventoAnual}', [EventoAnualController::class, 'destroy'])->name('calendario_academico.eventos_anuales.destroy');
    Route::post('calendario_academico/eventos-anuales/restaurar', [EventoAnualController::class, 'restaurar'])->name('calendario_academico.eventos_anuales.restaurar');

    Route::get('calendario_academico/nuevo/manual', [CalendarioAcademicoController::class, 'createManual'])->name('calendario_academico.create_manual');
    Route::post('calendario_academico/manual', [CalendarioAcademicoController::class, 'storeManual'])->name('calendario_academico.store_manual');
    Route::put('calendario_academico/{calendarioAcademico}', [CalendarioAcademicoController::class, 'update'])->name('calendario_academico.update');
    Route::delete('calendario_academico/{calendarioAcademico}', [CalendarioAcademicoController::class, 'destroy'])->name('calendario_academico.destroy');

    Route::post('calendario_academico/{calendarioAcademico}/eventos', [CalendarioAcademicoController::class, 'eventoStore'])->name('calendario_academico.eventos.store');
    Route::put('calendario_academico/{calendarioAcademico}/eventos/{calendarioDia}', [CalendarioAcademicoController::class, 'eventoUpdate'])->name('calendario_academico.eventos.update');
    Route::delete('calendario_academico/{calendarioAcademico}/eventos/{calendarioDia}', [CalendarioAcademicoController::class, 'eventoDestroy'])->name('calendario_academico.eventos.destroy');
});

// Va al final: si fuera primero, 'calendario_academico/{calendarioAcademico}' atraparia 'nuevo/manual'.
Route::middleware(['permission:calendario_academico.ver'])->group(function () {
    Route::get('calendario_academico/{calendarioAcademico}', [CalendarioAcademicoController::class, 'show'])
        ->name('calendario_academico.show');
    Route::get('calendario_academico/{calendarioAcademico}/pdf', [CalendarioAcademicoController::class, 'reporteCalendarioPdf'])
        ->name('calendario_academico.pdf');
    Route::get('calendario_academico/{calendarioAcademico}/cronograma/{lapso}', [CalendarioAcademicoController::class, 'reporteCronogramaPdf'])
        ->name('calendario_academico.cronograma_pdf');
});

// ===== M3: Configuración de evaluación =====
Route::get('configuracion_evaluacion', [ConfiguracionEvaluacionController::class, 'index'])
    ->middleware('permission:configuracion_evaluacion.ver')->name('configuracion_evaluacion.index');

Route::middleware(['permission:configuracion_evaluacion.gestionar'])->group(function () {
    Route::post('configuracion_evaluacion', [ConfiguracionEvaluacionController::class, 'store'])->name('configuracion_evaluacion.store');
    Route::put('configuracion_evaluacion/{configuracionEvaluacion}', [ConfiguracionEvaluacionController::class, 'update'])->name('configuracion_evaluacion.update');
        Route::delete('configuracion_evaluacion/{configuracionEvaluacion}', [ConfiguracionEvaluacionController::class, 'destroy'])->name('configuracion_evaluacion.destroy');
});

// ===== M4: Lapsos del año escolar seleccionado =====

Route::get('lapsos', [LapsoController::class, 'index'])
    ->middleware('permission:lapsos.ver')->name('lapsos.index');

Route::middleware(['permission:lapsos.gestionar'])->group(function () {
    Route::post('lapsos', [LapsoController::class, 'store'])->name('lapsos.store');
    Route::put('lapsos/{lapso}', [LapsoController::class, 'update'])->name('lapsos.update');
    Route::post('lapsos/{lapso}/abrir', [LapsoController::class, 'abrir'])->name('lapsos.abrir');
    Route::post('lapsos/{lapso}/extender', [LapsoController::class, 'extender'])->name('lapsos.extender');
    Route::delete('lapsos/{lapso}', [LapsoController::class, 'destroy'])->name('lapsos.destroy');
});

// ===== M5: Cortes de cada lapso =====
// scopeBindings: el corte de la URL tiene que pertenecer al lapso de la URL.
Route::get('lapsos/{lapso}/cortes', [CorteController::class, 'index'])
    ->middleware('permission:cortes.ver')->name('cortes.index');

Route::middleware(['permission:cortes.gestionar',BloquearDuranteCierreLapso::class])->scopeBindings()->group(function () {
    Route::post('lapsos/{lapso}/cortes', [CorteController::class, 'store'])->name('cortes.store');
    Route::put('lapsos/{lapso}/cortes/{corte}', [CorteController::class, 'update'])->name('cortes.update');
    Route::post('lapsos/{lapso}/cortes/{corte}/abrir', [CorteController::class, 'abrir'])->name('cortes.abrir');
    Route::post('lapsos/{lapso}/cortes/{corte}/cerrar', [CorteController::class, 'cerrar'])->name('cortes.cerrar');
    Route::delete('lapsos/{lapso}/cortes/{corte}', [CorteController::class, 'destroy'])->name('cortes.destroy');
});


// ===== M6: Seriales de título que entrega la Zona Educativa =====
Route::get('titulo_seriales', [TituloSerialController::class, 'index'])
    ->middleware('permission:titulo_seriales.ver')->name('titulo_seriales.index');

Route::middleware(['permission:titulo_seriales.gestionar'])->group(function () {
    Route::post('titulo_seriales', [TituloSerialController::class, 'store'])->name('titulo_seriales.store');
    Route::put('titulo_seriales/{tituloSerial}', [TituloSerialController::class, 'update'])->name('titulo_seriales.update');
    Route::delete('titulo_seriales/{tituloSerial}', [TituloSerialController::class, 'destroy'])->name('titulo_seriales.destroy');
});


// ===== Asistente de año escolar nuevo: año escolar → lapso 1 → calendario académico =====
// Los pasos 1 y 2 solo guardan un borrador en la sesión; todo se crea junto al guardar el paso 3.
Route::middleware(['permission:anio_escolar.gestionar', 'permission:lapsos.gestionar', 'permission:calendario_academico.gestionar',BloquearDuranteCierreLapso::class])->group(function () {
    Route::get('asistente/anio', [AsistenteAnioEscolarController::class, 'anio'])->name('asistente.anio');
    Route::post('asistente/anio', [AsistenteAnioEscolarController::class, 'guardarAnio'])->name('asistente.anio.store');
    Route::get('asistente/lapso', [AsistenteAnioEscolarController::class, 'lapso'])->name('asistente.lapso');
    Route::post('asistente/lapso', [AsistenteAnioEscolarController::class, 'guardarLapso'])->name('asistente.lapso.store');
    Route::get('asistente/calendario', [AsistenteAnioEscolarController::class, 'calendario'])->name('asistente.calendario');
    Route::post('asistente/guardar', [AsistenteAnioEscolarController::class, 'guardar'])->name('asistente.guardar');
});


// ===== TM3: Carga directa de notas por corte (numéricas) o letra por lapso (cualitativas) =====
Route::get('calificaciones', [CalificacionController::class, 'index'])
    ->middleware('permission:calificaciones.ver')->name('calificaciones.index');


Route::middleware(['permission:calificaciones.gestionar', BloquearDuranteCierreLapso::class])->group(function () {
    Route::post('calificaciones/{cargaAcademica}/corte/{corte}', [CalificacionController::class, 'guardarCorte'])
        ->name('calificaciones.guardar_corte');
    Route::post('calificaciones/{cargaAcademica}/lapso/{lapso}/literal', [CalificacionController::class, 'guardarLiteral'])
        ->name('calificaciones.guardar_literal');
    Route::get('calificaciones/{cargaAcademica}/plantilla-excel', [CalificacionController::class, 'descargarPlantillaExcel'])
        ->name('calificaciones.plantilla_excel');
    Route::post('calificaciones/{cargaAcademica}/corte/{corte}/importar-excel', [CalificacionController::class, 'importarExcelCorte'])
        ->name('calificaciones.importar_corte');
    Route::post('calificaciones/{cargaAcademica}/lapso/{lapso}/importar-excel', [CalificacionController::class, 'importarExcelLiteral'])
        ->name('calificaciones.importar_literal');
});

// ===== TM4: Cierre completo de lapso en servidor (segundo plano) y notas oficiales =====
Route::get('lapsos/{lapso}/cierre', [CierreLapsoController::class, 'index'])
    ->middleware('permission:cierre_lapso.ver')->name('cierre_lapso.index');

Route::get('lapsos/{lapso}/cierre/estado', [CierreLapsoController::class, 'estadoProceso'])
    ->middleware('permission:cierre_lapso.ver')->name('cierre_lapso.estado');

Route::post('lapsos/{lapso}/cerrar', [CierreLapsoController::class, 'cerrar'])
    ->middleware('permission:cierre_lapso.gestionar')->name('cierre_lapso.cerrar');

Route::post('lapsos/{lapso}/cierre/cancelar', [CierreLapsoController::class, 'cancelarProceso'])
    ->middleware('permission:cierre_lapso.gestionar')->name('cierre_lapso.cancelar');


// ===== TM5: Alertas de rendimiento (solo consulta) =====
Route::get('alertas_rendimiento', [AlertaRendimientoController::class, 'index'])
    ->middleware('permission:alertas_rendimiento.ver')->name('alertas_rendimiento.index');


// ===== Materia pendiente: carga de notas de los 4 momentos =====
Route::get('materia_pendiente', [NotaMateriaPendienteController::class, 'index'])
    ->middleware('permission:materia_pendiente.ver')->name('materia_pendiente.index');

Route::middleware(['permission:materia_pendiente.gestionar',BloquearDuranteCierreLapso::class])->group(function () {
    Route::post('materia_pendiente', [NotaMateriaPendienteController::class, 'guardar'])->name('materia_pendiente.guardar');
    Route::delete('materia_pendiente/{notaMateriaPendiente}', [NotaMateriaPendienteController::class, 'destroy'])->name('materia_pendiente.destroy');
});


// ===== Control en tiempo real de docentes con notas pendientes o fuera de plazo =====
Route::get('control_docentes', [ControlDocentesController::class, 'index'])
    ->middleware('permission:control_docentes.ver')->name('control_docentes.index');


// ===== Reportes PDF: Boletín, Sábana, Planilla del Docente, Estadística y Aplazados =====
Route::middleware(['permission:reportes_notas.ver'])->prefix('reportes_notas')->name('reportes_notas.')->group(function () {
    Route::get('/', [ReporteNotasController::class, 'index'])->name('index');
    Route::get('boletin/{inscripcion}', [ReporteNotasController::class, 'boletinIndividual'])->name('boletin_individual');
    Route::get('boletin-seccion/{seccion}', [ReporteNotasController::class, 'boletinSeccion'])->name('boletin_seccion');
    Route::get('sabana/{seccion}', [ReporteNotasController::class, 'sabana'])->name('sabana');
    Route::get('planilla-docente/{cargaAcademica}/{lapso}', [ReporteNotasController::class, 'planillaDocente'])->name('planilla_docente');
    Route::get('estadistica', [ReporteNotasController::class, 'estadistica'])->name('estadistica');
    Route::get('estadistica/pdf', [ReporteNotasController::class, 'estadisticaPdf'])->name('estadistica_pdf');
    Route::get('aplazados', [ReporteAplazadosController::class, 'index'])->name('aplazados');
    Route::get('aplazados/pdf', [ReporteAplazadosController::class, 'pdf'])->name('aplazados_pdf');
    Route::get('demografica', [ReporteInstitucionalController::class, 'demografica'])->name('demografica');
    Route::get('demografica/pdf', [ReporteInstitucionalController::class, 'demograficaPdf'])->name('demografica_pdf');

    // Configuración personalizable de diseño, hoja, logo, textos y campos de todos los reportes PDF
    Route::get('configuracion', [ConfiguracionReporteController::class, 'index'])->name('configuracion.index');
    Route::put('configuracion/{clave}', [ConfiguracionReporteController::class, 'update'])->name('configuracion.update');
    Route::post('configuracion/{clave}/restaurar', [ConfiguracionReporteController::class, 'restaurar'])->name('configuracion.restaurar');
});

// Constancia de Estudios: accesible para Admin, Subdirectora y Representante (solo sus representados); bloqueada para Docente.
Route::prefix('reportes_notas')->name('reportes_notas.')->group(function () {
    Route::get('mis-constancias', [ReporteInstitucionalController::class, 'misConstancias'])->name('mis_constancias');
    Route::get('constancia-estudio/{inscripcion}', [ReporteInstitucionalController::class, 'constanciaEstudio'])->name('constancia_estudio');
});

// ===== Reparaciones y Listado Oficial de Reparación y Áreas Pendientes =====
Route::middleware(['permission:reparaciones.ver'])->prefix('reparaciones')->name('reparaciones.')->group(function () {
    Route::get('/', [ReparacionController::class, 'index'])->name('index');
    Route::get('listado', [ReparacionController::class, 'listado'])->name('listado');
    Route::get('listado-pdf', [ReparacionController::class, 'listadoPdf'])->name('listado_pdf');
});

Route::middleware(['permission:reparaciones.gestionar',BloquearDuranteCierreLapso::class])->prefix('reparaciones')->name('reparaciones.')->group(function () {
    Route::post('convocar', [ReparacionController::class, 'convocar'])->name('convocar');
    Route::post('guardar', [ReparacionController::class, 'guardar'])->name('guardar');
    Route::delete('{reparacion}', [ReparacionController::class, 'destroy'])->name('destroy');
});

// ===== Promoción Anual automática (por tanda y año completo) + paso al nuevo año escolar =====
Route::get('promocion_anual', [PromocionAnualController::class, 'index'])
    ->middleware('permission:promocion_anual.ver')->name('promocion_anual.index');

Route::middleware(['permission:promocion_anual.gestionar',BloquearDuranteCierreLapso::class])->group(function () {
    Route::post('promocion_anual/procesar', [PromocionAnualController::class, 'procesar'])
        ->name('promocion_anual.procesar');
    Route::post('promocion_anual/procesar-todo', [PromocionAnualController::class, 'procesarTodo'])
        ->name('promocion_anual.procesar_todo');
    Route::post('promocion_anual/promover-siguiente-anio', [PromocionAnualController::class, 'promoverSiguienteAnio'])
        ->name('promocion_anual.promover_siguiente_anio');
});
