<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promocion_anuals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anio_escolars')->restrictOnDelete();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->foreignId('grado_id')->constrained('grados')->restrictOnDelete();
            $table->foreignId('seccion_id')->constrained('seccions')->restrictOnDelete();
            $table->string('estatus', 35); // promovido, en_reparacion, promovido_materia_pendiente, reprobado
            $table->decimal('promedio_final', 5, 2)->default(0);
            $table->unsignedTinyInteger('areas_aprobadas')->default(0);
            $table->unsignedTinyInteger('areas_reprobadas')->default(0);
            $table->unsignedTinyInteger('areas_cualitativas_aprobadas')->default(0);
            $table->unsignedTinyInteger('areas_cualitativas_reprobadas')->default(0);
            $table->unsignedTinyInteger('areas_pendientes_reprobadas')->default(0);
            $table->json('detalle_areas_reprobadas')->nullable();
            $table->string('observacion', 500)->nullable();
            $table->foreignId('procesado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('procesado_at')->nullable();
            $table->timestamps();

            $table->unique('inscripcion_id', 'uq_promocion_inscripcion');
            $table->index(['anio_escolar_id', 'seccion_id', 'estatus'], 'idx_promocion_anio_sec_est');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promocion_anuals');
    }
};
