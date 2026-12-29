<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eventos_anuales', function (Blueprint $table) {
            $table->dropUnique(['clave_movil']);
            $table->index('clave_movil');
        });
    }

    public function down(): void
    {
        Schema::table('eventos_anuales', function (Blueprint $table) {
            $table->dropIndex(['clave_movil']);
            $table->unique('clave_movil');
        });
    }
};
