<?php
require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CargaAcademica;

$cargas = CargaAcademica::whereHas('areaFormacion', fn($q) => $q->whereIn('nombre_area_formacion', ['Castellano', 'Matemáticas', 'Inglés y otras lenguas extranjeras']))
    ->with(['docente.persona', 'areaFormacion', 'gradoSeccion.seccion', 'gradoSeccion.grado'])
    ->get();

foreach ($cargas->groupBy('area_formacion_id') as $areaId => $lista) {
    $mat = $lista->first()->areaFormacion->nombre_area_formacion;
    echo "\n=== MATERIA: {$mat} ===\n";
    foreach ($lista->groupBy('docente_id') as $docId => $cargasDoc) {
        $doc = $cargasDoc->first()->docente?->persona?->primer_apellido ?? "Doc #{$docId}";
        $secs = $cargasDoc->count();
        echo "  • {$doc}: {$secs} secciones\n";
    }
}
