<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_certificadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anio_escolars')->restrictOnDelete();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->foreignId('pensum_origen_id')->constrained('pensums')->restrictOnDelete();
            $table->foreignId('pensum_destino_id')->constrained('pensums')->restrictOnDelete();
            $table->foreignId('grado_id')->constrained('grados')->restrictOnDelete();
            $table->foreignId('area_formacion_id')->constrained('area_formacions')->restrictOnDelete();
            $table->foreignId('conversion_regla_id')->nullable()->constrained('conversion_reglas')->nullOnDelete();
            $table->enum('tipo_resultado', ['numerica', 'literal', 'exonerada'])->default('numerica');
            $table->unsignedTinyInteger('nota_certificada')->nullable();
            $table->string('literal_certificado', 5)->nullable();
            $table->string('tipo_evaluacion_original', 30)->default('final');
            $table->date('fecha_evaluacion_original')->nullable();
            $table->string('observacion', 255)->nullable();
            $table->foreignId('emitida_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('emitida_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['inscripcion_id', 'pensum_destino_id', 'grado_id', 'area_formacion_id'],
                'uq_nota_cert_insc_pensum_grado_area'
            );
            $table->index(['anio_escolar_id', 'pensum_destino_id'], 'idx_nota_cert_anio_pensum');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE nota_certificadas ADD CONSTRAINT chk_nc_rango CHECK (nota_certificada IS NULL OR (nota_certificada >= 1 AND nota_certificada <= 20))'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_certificadas');
    }
};
