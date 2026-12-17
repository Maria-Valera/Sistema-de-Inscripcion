<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promocion_anuals', function (Blueprint $table) {
            if (! Schema::hasColumn('promocion_anuals', 'grado_destino_id')) {
                $table->foreignId('grado_destino_id')
                    ->nullable()
                    ->after('grado_id')
                    ->constrained('grados')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('promocion_anuals', function (Blueprint $table) {
            if (Schema::hasColumn('promocion_anuals', 'grado_destino_id')) {
                $table->dropConstrainedForeignId('grado_destino_id');
            }
        });
    }
};
