<?php
require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AreaFormacion;
use App\Models\HorarioAsignacion;
use App\Models\AnioEscolar;
use App\Services\GeneradorHorarioService;

// Configuración de bloques pares pedagógicos (módulos de 90 min)
$ajustes = [
    'Castellano' => 4,                              // 2 veces x 90 min
    'Matemáticas' => 4,                             // 2 veces x 90 min
    'Ciencias Naturales' => 4,                      // 2 veces x 90 min
    'Biología' => 4,                                // 2 veces x 90 min
    'Física' => 4,                                  // 2 veces x 90 min
    'Química' => 4,                                 // 2 veces x 90 min
    'Inglés y otras lenguas extranjeras' => 2,      // 1 vez x 90 min (o 4)
    'Geografía, Historia y Ciudadanía' => 2,        // 1 vez x 90 min (o 4)
    'Arte y Patrimonio' => 2,                       // 1 vez x 90 min
    'Educación Física' => 2,                        // 1 vez x 90 min
    'Ciencias de la Tierra' => 2,                   // 1 vez x 90 min
    'Formación para la Soberania Nacional' => 2,    // 1 vez x 90 min
    'Orientación y Convivencia' => 2,               // 1 vez x 90 min
];

echo "Aplicando ajustes temporales a AreaFormacion en BD...\n";
foreach ($ajustes as $nombre => $bloques) {
    AreaFormacion::where('nombre_area_formacion', $nombre)->update(['bloques_semanales' => $bloques]);
    echo "  • {$nombre} -> {$bloques} bloques\n";
}

$anio = AnioEscolar::where('status', 'Activo')->first();
if (!$anio) { echo "No hay año escolar activo\n"; exit; }

echo "\nLimpiando asignaciones previas...\n";
HorarioAsignacion::where('anio_escolar_id', $anio->id)->where('fijada', false)->delete();

echo "Ejecutando generador...\n";
$generador = app(GeneradorHorarioService::class);
$res = $generador->generar($anio->id);

echo "\nResultado:\n";
echo "  • Asignaciones generadas: " . count($res['asignaciones'] ?? []) . "\n";
echo "  • Conflictos de aula: " . count($res['conflictos_aula'] ?? []) . "\n";
echo "  • Conflictos generales: " . count($res['conflictos'] ?? []) . "\n";
