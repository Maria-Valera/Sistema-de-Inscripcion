
<?php
require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AreaFormacion;
use App\Models\Docente;
use App\Models\CargaAcademica;

$propuesta = [
    'Castellano' => 4,
    'Arte y Patrimonio' => 2,
    'Ciencias Naturales' => 4,
    'Biología' => 4,
    'Matemáticas' => 4,
    'Educación Física' => 2,
    'Inglés y otras lenguas extranjeras' => 4,
    'Geografía, Historia y Ciudadanía' => 4,
    'Ciencias de la Tierra' => 2,
    'Física' => 4,
    'Química' => 4,
    'Formación para la Soberania Nacional' => 2,
    'Orientación y Convivencia' => 2,
];

echo "Simulando carga docente con la propuesta:\n";
$cargas = CargaAcademica::with(['docente.persona', 'areaFormacion'])->where('activa', true)->get();

$bloquesPorDocente = [];
foreach ($cargas as $c) {
    $docId = $c->docente_id;
    $docNombre = $c->docente?->persona ? ($c->docente->persona->primer_nombre . ' ' . $c->docente->persona->primer_apellido) : "Docente #{$docId}";
    $materia = $c->areaFormacion?->nombre_area_formacion;
    $b = $propuesta[$materia] ?? $c->areaFormacion?->bloques_semanales ?? 0;

    if (!isset($bloquesPorDocente[$docId])) {
        $bloquesPorDocente[$docId] = [
            'nombre' => $docNombre,
            'total_bloques' => 0,
            'materias' => [],
        ];
    }
    $bloquesPorDocente[$docId]['total_bloques'] += $b;
    $bloquesPorDocente[$docId]['materias'][$materia] = ($bloquesPorDocente[$docId]['materias'][$materia] ?? 0) + $b;
}

echo sprintf("%-30s | %-15s\n", 'Docente', 'Bloques Totales');
echo str_repeat('-', 50) . "\n";
foreach ($bloquesPorDocente as $d) {
    echo sprintf("%-30s | %-15d\n", $d['nombre'], $d['total_bloques']);
}
