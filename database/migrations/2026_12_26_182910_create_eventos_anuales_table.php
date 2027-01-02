<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos_anuales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 160);
            $table->unsignedTinyInteger('mes')->nullable(); // 1..12 (null si es móvil ligado a Pascua)
            $table->unsignedTinyInteger('dia')->nullable(); // 1..31
            $table->boolean('es_movil')->default(false);
            $table->string('clave_movil', 40)->nullable()->unique(); // lunes_carnaval, martes_carnaval, jueves_santo, viernes_santo
            $table->string('categoria', 20)->default('no_laborable'); // no_laborable | laborable
            $table->boolean('es_efemeride')->default(false);
            $table->boolean('aplica_personal')->default(true);
            $table->boolean('aplica_estudiantes')->default(true);
            $table->string('color', 30)->nullable();
            $table->string('programacion', 255)->nullable();
            $table->boolean('es_predeterminado')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::table('calendario_dias', function (Blueprint $table) {
            if (! Schema::hasColumn('calendario_dias', 'evento_anual_id')) {
                $table->foreignId('evento_anual_id')
                    ->nullable()
                    ->after('calendario_id')
                    ->constrained('eventos_anuales')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('calendario_dias', function (Blueprint $table) {
            if (Schema::hasColumn('calendario_dias', 'evento_anual_id')) {
                $table->dropConstrainedForeignId('evento_anual_id');
            }
        });

        Schema::dropIfExists('eventos_anuales');
    }
};
