<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prosecucion_areas', function (Blueprint $table) {
            if (! Schema::hasColumn('prosecucion_areas', 'inscripcion_id')) {
                $table->foreignId('inscripcion_id')
                    ->nullable()
                    ->after('inscripcion_prosecucion_id')
                    ->constrained('inscripcions')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('prosecucion_areas', 'condicion')) {
                $table->string('condicion', 30)->nullable()->after('status');
            }
            if (! Schema::hasColumn('prosecucion_areas', 'tipo_proceso')) {
                $table->string('tipo_proceso', 30)->nullable()->after('condicion');
            }
            if (! Schema::hasColumn('prosecucion_areas', 'momento')) {
                $table->string('momento', 10)->nullable()->after('tipo_proceso');
            }
            if (! Schema::hasColumn('prosecucion_areas', 'nota_resultado')) {
                $table->unsignedTinyInteger('nota_resultado')->nullable()->after('momento');
            }
            if (! Schema::hasColumn('prosecucion_areas', 'carga_academica_id')) {
                $table->foreignId('carga_academica_id')
                    ->nullable()
                    ->after('nota_resultado')
                    ->constrained('cargas_academicas')
                    ->nullOnDelete();
            }
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                "ALTER TABLE prosecucion_areas ADD CONSTRAINT chk_pa_momento CHECK (tipo_proceso IS NULL OR tipo_proceso <> 'area_quedada' OR momento IN ('oct', 'dic', 'ene', 'jun'))"
            );
            DB::statement(
                'ALTER TABLE prosecucion_areas ADD CONSTRAINT chk_pa_nota CHECK (nota_resultado IS NULL OR (nota_resultado >= 1 AND nota_resultado <= 20))'
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE prosecucion_areas DROP CHECK chk_pa_momento');
            DB::statement('ALTER TABLE prosecucion_areas DROP CHECK chk_pa_nota');
        }

        Schema::table('prosecucion_areas', function (Blueprint $table) {
            if (Schema::hasColumn('prosecucion_areas', 'carga_academica_id')) {
                $table->dropConstrainedForeignId('carga_academica_id');
            }
            if (Schema::hasColumn('prosecucion_areas', 'inscripcion_id')) {
                $table->dropConstrainedForeignId('inscripcion_id');
            }
            foreach (['nota_resultado', 'momento', 'tipo_proceso', 'condicion'] as $col) {
                if (Schema::hasColumn('prosecucion_areas', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
