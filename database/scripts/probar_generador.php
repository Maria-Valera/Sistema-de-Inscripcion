<?php
// ============================================================
// PROBAR GENERADOR DE HORARIO
// Ejecutar: php artisan tinker --execute="require 'database/scripts/probar_generador.php';"
// ============================================================

use App\Models\AnioEscolar;
use App\Models\HorarioAsignacion;
use App\Models\CargaAcademica;
use App\Services\GeneradorHorarioService;
use App\Support\AnioEscolarSeleccionado;
use Illuminate\Support\Facades\DB;

$anio = AnioEscolarSeleccionado::modelo() ?? AnioEscolar::where('status', 'Activo')->first();
if (!$anio) { echo "❌ No hay año escolar activo.\n"; return; }

echo "\n══════════════════════════════════════════════════════\n";
echo " PRUEBA DEL GENERADOR DE HORARIO\n";
echo " Año: " . ($anio->nombre_periodo ?? $anio->id) . "\n";
echo "══════════════════════════════════════════════════════\n\n";

// Estado antes
$antes = HorarioAsignacion::where('anio_escolar_id', $anio->id)->count();
$fijadasAntes = HorarioAsignacion::where('anio_escolar_id', $anio->id)->where('fijada', true)->count();
$cargasTotales = CargaAcademica::whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anio->id))
    ->where('activa', true)->count();

echo "📊 Estado ANTES:\n";
echo "   • Asignaciones totales: {$antes}\n";
echo "   • Fijadas (protegidas): {$fijadasAntes}\n";
echo "   • Cargas activas: {$cargasTotales}\n";
echo "   • Cargas sin horario: " . CargaAcademica::whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anio->id))
    ->where('activa', true)->whereDoesntHave('horarioAsignaciones')->count() . "\n\n";

// Si el usuario pidió limpiar, borrar solo las no fijadas
$limpiar = true;
if ($limpiar) {
    $borradas = HorarioAsignacion::where('anio_escolar_id', $anio->id)->where('fijada', false)->delete();
    echo "🧹 Limpieza: {$borradas} asignaciones no fijadas eliminadas.\n\n";
}

// Correr generador
echo "⚙️  Ejecutando GeneradorHorarioService::generar()...\n";
$inicio = microtime(true);
$resultado = null;
try {
    $servicio = app(GeneradorHorarioService::class);
    $resultado = $servicio->generar($anio->id);
} catch (\Throwable $e) {
    echo "🔴 ERROR en el generador: " . $e->getMessage() . "\n";
    echo "   Archivo: " . $e->getFile() . ":" . $e->getLine() . "\n";
    return;
}
$duracion = round(microtime(true) - $inicio, 2);

echo "⏱️  Duración: {$duracion}s\n\n";

// Resultado
echo "📋 RESULTADO DEL GENERADOR:\n";
if (is_array($resultado) || is_object($resultado)) {
    foreach ((array) $resultado as $key => $value) {
        if (is_array($value)) {
            echo "   • {$key}: " . count($value) . " elemento(s)\n";
            foreach (array_slice($value, 0, 10) as $item) {
                echo "       - " . (is_array($item) ? json_encode($item, JSON_UNESCAPED_UNICODE) : $item) . "\n";
            }
            if (count($value) > 10) echo "       ... y " . (count($value) - 10) . " más\n";
        } else {
            echo "   • {$key}: {$value}\n";
        }
    }
} else {
    var_dump($resultado);
}

// Estado después
$despues = HorarioAsignacion::where('anio_escolar_id', $anio->id)->count();
$cargasSinHorario = CargaAcademica::whereHas('calendarioAcademico', fn($q) => $q->where('anio_escolar_id', $anio->id))
    ->where('activa', true)->whereDoesntHave('horarioAsignaciones')->count();

echo "\n📊 Estado DESPUÉS:\n";
echo "   • Asignaciones totales: {$despues} (+" . ($despues - $antes) . ")\n";
echo "   • Cargas sin horario: {$cargasSinHorario}\n";

echo "\n══════════════════════════════════════════════════════\n";
echo " FIN DE LA PRUEBA\n";
echo "══════════════════════════════════════════════════════\n";
