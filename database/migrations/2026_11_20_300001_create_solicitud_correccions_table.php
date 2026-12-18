<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitud_correccions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anio_escolars')->restrictOnDelete();
            $table->foreignId('calificacion_id')->nullable()->constrained('calificacions')->restrictOnDelete();
            $table->foreignId('corte_nota_id')->nullable()->constrained('corte_notas')->restrictOnDelete();
            $table->unsignedTinyInteger('nota_anterior')->nullable();
            $table->char('literal_anterior', 1)->nullable();
            $table->unsignedTinyInteger('nota_nueva')->nullable();
            $table->char('literal_nueva', 1)->nullable();
            $table->string('motivo', 500);
            $table->enum('estado', ['pendiente', 'aprobada', 'rechazada'])->default('pendiente');
            $table->foreignId('solicitado_por_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('resuelto_por_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('comentario_resolucion', 500)->nullable();
            $table->timestamp('solicitado_at')->nullable();
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();

            $table->index(['anio_escolar_id', 'estado'], 'idx_sol_corr_anio_estado');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE solicitud_correccions ADD CONSTRAINT chk_sol_corr_origen CHECK ((calificacion_id IS NOT NULL) <> (corte_nota_id IS NOT NULL))'
            );
            DB::statement(
                'ALTER TABLE solicitud_correccions ADD CONSTRAINT chk_sol_corr_resuelto CHECK (resuelto_por_id IS NULL OR resuelto_por_id <> solicitado_por_id)'
            );
            DB::statement(
                "ALTER TABLE solicitud_correccions ADD CONSTRAINT chk_sol_corr_nota CHECK ((nota_nueva IS NULL OR (nota_nueva >= 1 AND nota_nueva <= 20)) AND (literal_nueva IS NULL OR literal_nueva IN ('A','B','C','D','E')))"
            );

            Schema::table('calificacion_historials', function (Blueprint $table) {
                $table->foreign('solicitud_correccion_id', 'fk_calif_hist_solicitud_corr')
                    ->references('id')
                    ->on('solicitud_correccions')
                    ->nullOnDelete();
            });

            Schema::table('nota_lapso_historials', function (Blueprint $table) {
                $table->foreign('solicitud_correccion_id', 'fk_nota_lapso_hist_solicitud_corr')
                    ->references('id')
                    ->on('solicitud_correccions')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('nota_lapso_historials', function (Blueprint $table) {
                $table->dropForeign('fk_nota_lapso_hist_solicitud_corr');
            });
            Schema::table('calificacion_historials', function (Blueprint $table) {
                $table->dropForeign('fk_calif_hist_solicitud_corr');
            });
        }

        Schema::dropIfExists('solicitud_correccions');
    }
};
