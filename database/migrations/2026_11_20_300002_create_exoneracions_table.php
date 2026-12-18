<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exoneracions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anio_escolars')->restrictOnDelete();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->foreignId('lapso_id')->constrained('lapsos')->restrictOnDelete();
            $table->foreignId('area_formacion_id')->nullable()->constrained('area_formacions')->restrictOnDelete();
            $table->string('motivo', 500);
            $table->string('documento_soporte', 255)->nullable();
            $table->enum('estado', ['solicitada', 'validada', 'aplicada', 'rechazada'])->default('solicitada');
            $table->foreignId('solicitado_por_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('validado_por_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('aplicado_por_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('observacion_validacion', 500)->nullable();
            $table->timestamp('solicitado_at')->nullable();
            $table->timestamp('validado_at')->nullable();
            $table->timestamp('aplicado_at')->nullable();
            $table->timestamps();

            // Un lapso por estudiante
            $table->unique(['inscripcion_id', 'lapso_id'], 'uq_exoneracion_inscripcion_lapso');
            $table->index(['anio_escolar_id', 'estado'], 'idx_exoneracion_anio_estado');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                "ALTER TABLE exoneracions ADD CONSTRAINT chk_exoneracion_doble_validacion CHECK (area_formacion_id IS NOT NULL OR estado NOT IN ('validada', 'aplicada') OR (validado_por_id IS NOT NULL AND validado_por_id != solicitado_por_id))"
            );
        }

        if (! Schema::hasColumn('calificacions', 'exoneracion_id')) {
            Schema::table('calificacions', function (Blueprint $table) {
                $table->foreignId('exoneracion_id')
                    ->nullable()
                    ->after('literal')
                    ->constrained('exoneracions')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('calificacions', 'exoneracion_id')) {
            Schema::table('calificacions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('exoneracion_id');
            });
        }

        Schema::dropIfExists('exoneracions');
    }
};
