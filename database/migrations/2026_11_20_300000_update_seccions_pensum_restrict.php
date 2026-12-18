<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        if (Schema::hasColumn('seccions', 'pensum_id')) {
            Schema::table('seccions', function (Blueprint $table) {
                $table->dropForeign(['pensum_id']);
                $table->foreign('pensum_id')
                    ->references('id')
                    ->on('pensums')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        if (Schema::hasColumn('seccions', 'pensum_id')) {
            Schema::table('seccions', function (Blueprint $table) {
                $table->dropForeign(['pensum_id']);
                $table->foreign('pensum_id')
                    ->references('id')
                    ->on('pensums')
                    ->cascadeOnDelete();
            });
        }
    }
};
