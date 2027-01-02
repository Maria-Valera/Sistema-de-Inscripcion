<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->reemplazarCheck('corte_notas', 'chk_corte_notas_rango', 'nota_corte >= 0 AND nota_corte <= 20');
        $this->reemplazarCheck('calificacions', 'chk_calificacions_nota', 'nota IS NULL OR (nota >= 0 AND nota <= 20)');
        $this->reemplazarCheck('nota_lapsos', 'chk_nota_lapsos_rango', 'nota_lapso >= 0 AND nota_lapso <= 20 AND nota_definitiva >= 0 AND nota_definitiva <= 20');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->reemplazarCheck('corte_notas', 'chk_corte_notas_rango', 'nota_corte >= 1 AND nota_corte <= 20');
        $this->reemplazarCheck('calificacions', 'chk_calificacions_nota', 'nota IS NULL OR (nota >= 1 AND nota <= 20)');
        $this->reemplazarCheck('nota_lapsos', 'chk_nota_lapsos_rango', 'nota_lapso >= 1 AND nota_lapso <= 20 AND nota_definitiva >= 1 AND nota_definitiva <= 20');
    }

    private function reemplazarCheck(string $tabla, string $nombre, string $expresion): void
    {
        try {
            DB::statement("ALTER TABLE `{$tabla}` DROP CHECK `{$nombre}`");
        } catch (\Throwable) {
            // Si no existía el check en esta instancia, continuamos sin fallar.
        }

        DB::statement("ALTER TABLE `{$tabla}` ADD CONSTRAINT `{$nombre}` CHECK ({$expresion})");
    }
};
