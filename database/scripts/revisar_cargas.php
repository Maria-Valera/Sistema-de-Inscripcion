
<?php
require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AreaFormacion;
use App\Models\CargaAcademica;
use App\Models\Docente;

echo "--- ÁREAS DE FORMACIÓN ACTUALES EN BD ---\n";
foreach (AreaFormacion::all() as $a) {
    echo "ID: {$a->id} | {$a->nombre_area_formacion} | {$a->bloques_semanales} bloques\n";
}
