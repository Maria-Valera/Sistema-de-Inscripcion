<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracion_reportes', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->string('nombre', 120);

            // Hoja, orientación, márgenes y tipografía
            $table->string('tamano_hoja', 20)->default('letter'); // letter, legal, a4, custom
            $table->unsignedSmallInteger('ancho_mm')->nullable();
            $table->unsignedSmallInteger('alto_mm')->nullable();
            $table->string('orientacion', 15)->default('portrait'); // portrait, landscape
            $table->unsignedTinyInteger('margen_superior')->default(10);
            $table->unsignedTinyInteger('margen_derecho')->default(10);
            $table->unsignedTinyInteger('margen_inferior')->default(10);
            $table->unsignedTinyInteger('margen_izquierdo')->default(10);
            $table->string('fuente', 40)->default('DejaVu Sans');
            $table->decimal('tamano_fuente', 4, 1)->default(9.0);
            $table->string('color_primario', 12)->default('#1e3a8a');
            $table->string('color_acento', 12)->default('#991b1b');

            // Logo e identidad
            $table->boolean('mostrar_logo')->default(true);
            $table->string('logo_path', 255)->nullable();
            $table->unsignedSmallInteger('logo_tamano_px')->default(52);

            // Encabezados, textos y redacción configurable
            $table->text('encabezado_superior')->nullable();
            $table->string('titulo', 180)->nullable();
            $table->string('subtitulo', 220)->nullable();
            $table->text('cuerpo_texto')->nullable();
            $table->text('pie_pagina')->nullable();
            $table->string('firma_1', 120)->nullable();
            $table->string('firma_2', 120)->nullable();
            $table->string('firma_3', 120)->nullable();

            // Campos/columnas activables y campos adicionales dinámicos
            $table->json('campos_visibles')->nullable();
            $table->json('campos_extra')->nullable();

            $table->foreignId('actualizado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_reportes');
    }
};
