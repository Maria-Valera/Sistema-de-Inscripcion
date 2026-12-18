<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        try {
            DB::statement('ALTER TABLE exoneracions DROP CHECK chk_exoneracion_doble_validacion');
        } catch (\Throwable) {
            try {
                DB::statement('ALTER TABLE exoneracions DROP CONSTRAINT chk_exoneracion_doble_validacion');
            } catch (\Throwable) {
            }
        }

        DB::statement(
            "ALTER TABLE exoneracions ADD CONSTRAINT chk_exoneracion_doble_validacion CHECK (area_formacion_id IS NOT NULL OR estado NOT IN ('validada', 'aplicada') OR (validado_por_id IS NOT NULL AND validado_por_id != solicitado_por_id))"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        try {
            DB::statement('ALTER TABLE exoneracions DROP CHECK chk_exoneracion_doble_validacion');
        } catch (\Throwable) {
            try {
                DB::statement('ALTER TABLE exoneracions DROP CONSTRAINT chk_exoneracion_doble_validacion');
            } catch (\Throwable) {
            }
        }

        DB::statement(
            'ALTER TABLE exoneracions ADD CONSTRAINT chk_exoneracion_doble_validacion CHECK (area_formacion_id IS NOT NULL OR validado_por_id IS NULL OR validado_por_id <> solicitado_por_id)'
        );
    }
};
