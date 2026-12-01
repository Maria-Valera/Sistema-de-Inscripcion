<?php
// ============================================================
// DIAGNÓSTICO DE CUELLO DE BOTELLA - HORARIO
// Ejecutar: php artisan tinker --execute="require 'database/scripts/diagnostico_horario.php';"
// ============================================================

use App\Models\HorarioAsignacion;
use App\Models\CargaAcademica;
use App\Models\Docente;
use App\Models\Aula;
use App\Models\AreaFormacion;
use App\Models\BloqueReservado;
use App\Models\ConfiguracionHorario;
use App\Models\AnioEscolar;
use App\Support\AnioEscolarSeleccionado;
use App\Enums\Dia;
use Illuminate\Support\Facades\DB;

$anio = AnioEscolarSeleccionado::modelo() ?? AnioEscolar::where('status', 'Activo')->first();
if (!$anio) { echo "❌ No hay año escolar activo.\n"; return; }

$config = ConfiguracionHorario::first();
if (!$config) { echo "❌ No hay configuración de horario.\n"; return; }

$numeroBloques = (int) $config->numero_bloques;
$bloquesSemana = $numeroBloques * 5;

echo "\n══════════════════════════════════════════════════════\n";
echo " DIAGNÓSTICO DE HORARIO — Año: " . ($anio->nombre_periodo ?? $anio->id) . "\n";
echo " Bloques/día: {$numeroBloques} | Bloques/semana: {$bloquesSemana}\n";
echo "══════════════════════════════════════════════════════\n\n";

// 1) DOCENTES: esperados vs asignados
echo "── 1) DOCENTES (esperado vs asignado) ──\n";
$asignadosPorDocente = HorarioAsignacion::where('anio_escolar_id', $anio->id)
    ->selectRaw('carga_academica_id, COUNT(*) as total')
    ->groupBy('carga_academica_id')
    ->with('cargaAcademica:id,docente_id')
    ->get()
    ->groupBy(fn($a) => $a->cargaAcademica?->docente_id)
    ->map(fn($rows) => $rows->sum('total'));

$esperadosPorDocente = CargaAcademica::whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anio->id))
    ->where('activa', true)
    ->with(['areaFormacion:id,bloques_semanales', 'docente.persona'])
    ->get()
    ->groupBy('docente_id')
    ->map(fn($cargas) => $cargas->sum(fn($c) => (int) ($c->areaFormacion?->bloques_semanales ?? 0)));

$docentes = Docente::with('persona')
    ->whereIn('id', $esperadosPorDocente->keys()->merge($asignadosPorDocente->keys())->unique())
    ->get()->keyBy('id');

$subutilizados = []; $sobrecargados = [];
foreach ($esperadosPorDocente as $docId => $esperado) {
    $asignado = (int) ($asignadosPorDocente[$docId] ?? 0);
    $doc = $docentes[$docId] ?? null;
    $nombre = $doc?->persona ? trim($doc->persona->primer_nombre . ' ' . $doc->persona->primer_apellido) : "Docente #{$docId}";
    $pct = $esperado > 0 ? round(($asignado / $esperado) * 100, 1) : 0;
    if ($pct < 80) $subutilizados[] = compact('docId', 'nombre', 'esperado', 'asignado', 'pct');
    if ($asignado > $bloquesSemana * 0.9) $sobrecargados[] = compact('docId', 'nombre', 'esperado', 'asignado', 'pct');
}
if (empty($subutilizados) && empty($sobrecargados)) echo "  ✅ Sin anomalías de carga docente.\n";
else {
    if ($subutilizados) {
        echo "\n  ⚠️  DOCENTES SUBUTILIZADOS (< 80%):\n";
        foreach ($subutilizados as $d) printf("     • %-30s esperado=%2d asignado=%2d (%5.1f%%)\n", $d['nombre'], $d['esperado'], $d['asignado'], $d['pct']);
    }
    if ($sobrecargados) {
        echo "\n  🔴 DOCENTES SOBRECARGADOS (> 90%):\n";
        foreach ($sobrecargados as $d) printf("     • %-30s asignado=%2d / %2d (%5.1f%%)\n", $d['nombre'], $d['asignado'], $bloquesSemana, $d['pct']);
    }
}

// 2) AULAS: demanda vs oferta
echo "\n── 2) AULAS (demanda vs oferta) ──\n";
$alertasAula = [];
foreach (Aula::where('status', true)->get() as $aula) {
    $seccionesFijas = DB::table('seccion_aula')->where('id_aula', $aula->id_aula)->where('status', true)->count();
    $areasEsp = AreaFormacion::where('aula_id', $aula->id_aula)->where('status', true)->get();
    $demanda = ($seccionesFijas * $numeroBloques) + $areasEsp->sum('bloques_semanales');
    $pct = $bloquesSemana > 0 ? round(($demanda / $bloquesSemana) * 100, 1) : 0;
    if ($pct > 90) $alertasAula[] = ['nombre' => $aula->nombre_aula, 'secciones' => $seccionesFijas, 'demanda' => $demanda, 'oferta' => $bloquesSemana, 'pct' => $pct];
}
if (empty($alertasAula)) echo "  ✅ Ninguna aula supera el 90% de ocupación teórica.\n";
else {
    echo "\n  🟠 AULAS SATURADAS (> 90%):\n";
    foreach ($alertasAula as $a) printf("     • %-30s secciones=%d demanda=%2d / oferta=%2d (%5.1f%%)\n", $a['nombre'], $a['secciones'], $a['demanda'], $a['oferta'], $a['pct']);
}

// 3) CARGAS SIN HORARIO
echo "\n── 3) CARGAS SIN HORARIO ASIGNADO ──\n";
$sinHorario = CargaAcademica::whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anio->id))
    ->where('activa', true)
    ->where('tipo', 'area')
    ->whereDoesntHave('horarioAsignaciones')
    ->with(['docente.persona', 'areaFormacion', 'gradoSeccion.grado', 'gradoSeccion.seccion'])->get();
if ($sinHorario->isEmpty()) echo "  ✅ Todas las cargas activas tienen al menos una asignación.\n";
else {
    echo "  🔴 CARGAS SIN HORARIO (" . $sinHorario->count() . "):\n";
    foreach ($sinHorario as $c) {
        $doc = $c->docente?->persona ? trim($c->docente->persona->primer_nombre . ' ' . $c->docente->persona->primer_apellido) : '—';
        $area = $c->areaFormacion?->nombre_area_formacion ?? '—';
        $sec = ($c->gradoSeccion?->grado?->numero_grado ?? '?') . '° ' . ($c->gradoSeccion?->seccion?->nombre ?? '?');
        printf("     • %-25s | %-25s | %s\n", $doc, $area, $sec);
    }
}

// 4) CONFLICTOS MANUALES
echo "\n── 4) CONFLICTOS MANUALES ──\n";
$conflictos = HorarioAsignacion::where('anio_escolar_id', $anio->id)->where('conflicto_manual', true)
    ->with(['cargaAcademica.docente.persona', 'cargaAcademica.areaFormacion', 'aula'])->get();
if ($conflictos->isEmpty()) echo "  ✅ Sin conflictos manuales.\n";
else {
    echo "  ⚠️  " . $conflictos->count() . " fila(s) con conflicto_manual=true:\n";
    foreach ($conflictos as $c) {
        $doc = $c->cargaAcademica?->docente?->persona ? trim($c->cargaAcademica->docente->persona->primer_nombre . ' ' . $c->cargaAcademica->docente->persona->primer_apellido) : '—';
        $dia = $c->dia instanceof Dia ? $c->dia->label() : $c->dia;
        printf("     • %s bloque %d | %s | %s | aula: %s\n", $dia, $c->bloque, $doc, $c->cargaAcademica?->areaFormacion?->nombre_area_formacion ?? '—', $c->aula?->nombre_aula ?? '—');
    }
}

// 5) BLOQUES RESERVADOS
echo "\n── 5) BLOQUES RESERVADOS ──\n";
$reservados = BloqueReservado::where('anio_escolar_id', $anio->id)->get();
$pctReservado = $bloquesSemana > 0 ? round(($reservados->count() / $bloquesSemana) * 100, 1) : 0;
echo "  Total reservados: {$reservados->count()} ({$pctReservado}% de la semana)\n";
if ($pctReservado > 20) echo "  ⚠️  Alto porcentaje de bloques reservados.\n";
foreach ($reservados as $r) {
    $dia = $r->dia instanceof Dia ? $r->dia->label() : $r->dia;
    printf("     • %s bloque %d\n", $dia, $r->bloque);
}

// 6) CHOQUES REALES
echo "\n── 6) CHOQUES REALES EN HORARIO ──\n";
$chDoc = DB::table('horario_asignaciones as ha')
    ->join('cargas_academicas as ca', 'ha.carga_academica_id', '=', 'ca.id')
    ->where('ha.anio_escolar_id', $anio->id)->where('ha.conflicto_manual', false)
    ->selectRaw('ca.docente_id, ha.dia, ha.bloque, COUNT(*) as total')
    ->groupBy('ca.docente_id', 'ha.dia', 'ha.bloque')->havingRaw('COUNT(*) > 1')->get();
$chAula = DB::table('horario_asignaciones')
    ->where('anio_escolar_id', $anio->id)->where('conflicto_manual', false)->whereNotNull('aula_id')
    ->selectRaw('aula_id, dia, bloque, COUNT(*) as total')
    ->groupBy('aula_id', 'dia', 'bloque')->havingRaw('COUNT(*) > 1')->get();
$chSec = DB::table('horario_asignaciones as ha')
    ->join('cargas_academicas as ca', 'ha.carga_academica_id', '=', 'ca.id')
    ->where('ha.anio_escolar_id', $anio->id)->where('ha.conflicto_manual', false)->whereNotNull('ca.grado_seccion_id')
    ->selectRaw('ca.grado_seccion_id, ha.dia, ha.bloque, COUNT(*) as total')
    ->groupBy('ca.grado_seccion_id', 'ha.dia', 'ha.bloque')->havingRaw('COUNT(*) > 1')->get();
if ($chDoc->isEmpty() && $chAula->isEmpty() && $chSec->isEmpty()) echo "  ✅ Sin choques de docente, aula ni sección.\n";
else {
    if ($chDoc->isNotEmpty()) { echo "  🔴 Choques DOCENTE:\n"; foreach ($chDoc as $c) printf("     • docente_id=%d día=%d bloque=%d → %d\n", $c->docente_id, $c->dia, $c->bloque, $c->total); }
    if ($chAula->isNotEmpty()) { echo "  🔴 Choques AULA:\n"; foreach ($chAula as $c) printf("     • aula_id=%d día=%d bloque=%d → %d\n", $c->aula_id, $c->dia, $c->bloque, $c->total); }
    if ($chSec->isNotEmpty()) { echo "  🔴 Choques SECCIÓN:\n"; foreach ($chSec as $c) printf("     • grado_seccion_id=%d día=%d bloque=%d → %d\n", $c->grado_seccion_id, $c->dia, $c->bloque, $c->total); }
}

echo "\n  ── 6b) Conflictos de aula reportados por el generador ──\n";
if (isset($resultadoGenerador['conflictos_aula'])) {
    if (empty($resultadoGenerador['conflictos_aula'])) {
        echo "  ✅ El generador reportó 0 conflictos de aula ('conflictos_aula' vacío).\n";
    } else {
        echo "  🔴 " . count($resultadoGenerador['conflictos_aula']) . " conflicto(s) de aula reportados:\n";
        foreach ($resultadoGenerador['conflictos_aula'] as $ca) {
            $motivo = $ca['motivo'] ?? ($ca['tipo_conflicto'] ?? 'desconocido');
            $sec = $ca['seccion_nombre'] ?? ("Sección #{$ca['seccion_id']}");
            printf("     • Sección: %s | Motivo: %s\n", $sec, $motivo);
        }
    }
} else {
    if ($chAula->isEmpty()) {
        echo "  ✅ El generador no dejó conflictos de aula en el horario actual (0 choques registrados).\n";
    } else {
        echo "  🔴 Se detectaron choques de aula en el horario actual (ver sección 6).\n";
    }
}

// 7) MATERIAS POR DÍA (Límite pedagógico: máx 2 bloques por día)
echo "\n── 7) MATERIAS POR DÍA (BLOQUES DOBLES Y EXCESOS) ──\n";
$excesos = DB::table('horario_asignaciones as ha')
    ->join('cargas_academicas as ca', 'ha.carga_academica_id', '=', 'ca.id')
    ->where('ha.anio_escolar_id', $anio->id)->whereNotNull('ca.grado_seccion_id')->whereNotNull('ca.area_formacion_id')
    ->selectRaw('ca.grado_seccion_id, ca.area_formacion_id, ha.dia, COUNT(*) as total')
    ->groupBy('ca.grado_seccion_id', 'ca.area_formacion_id', 'ha.dia')->havingRaw('COUNT(*) > 2')->get();

$bloquesDobles = DB::table('horario_asignaciones as ha')
    ->join('cargas_academicas as ca', 'ha.carga_academica_id', '=', 'ca.id')
    ->where('ha.anio_escolar_id', $anio->id)->whereNotNull('ca.grado_seccion_id')->whereNotNull('ca.area_formacion_id')
    ->selectRaw('ca.grado_seccion_id, ca.area_formacion_id, ha.dia, COUNT(*) as total')
    ->groupBy('ca.grado_seccion_id', 'ca.area_formacion_id', 'ha.dia')->havingRaw('COUNT(*) = 2')->get();

if ($excesos->isEmpty()) {
    echo "  ✅ Ninguna materia supera el límite de 2 bloques al día.\n";
    if ($bloquesDobles->isNotEmpty()) {
        echo "  ℹ️  Se detectaron " . $bloquesDobles->count() . " bloques dobles consolidados (pedagógicamente correctos).\n";
    }
} else {
    echo "  🔴 Materias con más de 2 bloques el mismo día (" . $excesos->count() . "):\n";
    foreach ($excesos as $d) printf("     • grado_seccion_id=%d area=%d día=%d → %d veces\n", $d->grado_seccion_id, $d->area_formacion_id, $d->dia, $d->total);
}

// 8) DISPONIBILIDAD DOCENTE vs HORARIO ASIGNADO
echo "\n── 8) DISPONIBILIDAD vs HORARIO ──\n";
$violaciones = DB::table('horario_asignaciones as ha')
    ->join('cargas_academicas as ca', 'ha.carga_academica_id', '=', 'ca.id')
    ->join('docente_indisponibilidad as di', function($j) {
        $j->on('di.docente_id', '=', 'ca.docente_id')
          ->on('di.dia', '=', 'ha.dia')
          ->on('di.bloque', '=', 'ha.bloque');
    })
    ->where('ha.anio_escolar_id', $anio->id)
    ->where('di.tipo', 'prohibido')
    ->where('di.estado', 'aprobada')
    ->selectRaw('ca.docente_id, ha.dia, ha.bloque, COUNT(*) as total')
    ->groupBy('ca.docente_id', 'ha.dia', 'ha.bloque')->get();
if ($violaciones->isEmpty()) echo "  ✅ Ninguna clase cae en una indisponibilidad 'prohibido' aprobada.\n";
else {
    echo "  🔴 VIOLACIONES de disponibilidad (" . $violaciones->count() . "):\n";
    foreach ($violaciones as $v) printf("     • docente_id=%d día=%d bloque=%d → %d clase(s) en horario prohibido\n", $v->docente_id, $v->dia, $v->bloque, $v->total);
}

echo "\n══════════════════════════════════════════════════════\n";
echo " FIN DEL DIAGNÓSTICO\n";
echo "══════════════════════════════════════════════════════\n";
