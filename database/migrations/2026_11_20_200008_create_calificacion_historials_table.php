<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificacion_historials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calificacion_id')->nullable()->constrained('calificacions')->restrictOnDelete();
            $table->foreignId('corte_nota_id')->nullable()->constrained('corte_notas')->restrictOnDelete();
            $table->enum('accion', ['creacion', 'modificacion', 'anulacion', 'correccion_aprobada']);
            $table->decimal('nota_anterior', 4, 2)->nullable();
            $table->decimal('nota_nueva', 4, 2)->nullable();
            $table->char('literal_anterior', 1)->nullable();
            $table->char('literal_nueva', 1)->nullable();
            $table->string('motivo', 500)->nullable();
            // Sin FK aún: solicitud_correccions la crea José en 2026_11_20_300000+
            $table->unsignedBigInteger('solicitud_correccion_id')->nullable()->index();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE calificacion_historials ADD CONSTRAINT chk_calif_hist_origen CHECK ((calificacion_id IS NOT NULL) <> (corte_nota_id IS NOT NULL))'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('calificacion_historials');
    }
};
