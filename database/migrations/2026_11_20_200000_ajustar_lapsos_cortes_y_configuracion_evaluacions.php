<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        // 1. configuracion_evaluacions: agregar porcentaje_alerta_reprobados (RF-09)
        Schema::table('configuracion_evaluacions', function (Blueprint $table) {
            $table->decimal('porcentaje_alerta_reprobados', 5, 2)
                ->default(30.00)
                ->after('regla_redondeo');
        });

        // 2. lapsos: renombrar cerrado_por -> cerrado_por_id
        if ($isSqlite) {
            Schema::table('lapsos', function (Blueprint $table) {
                $table->renameColumn('cerrado_por', 'cerrado_por_id');
            });
        } else {
            Schema::table('lapsos', function (Blueprint $table) {
                $table->dropForeign(['cerrado_por']);
            });

            Schema::table('lapsos', function (Blueprint $table) {
                $table->renameColumn('cerrado_por', 'cerrado_por_id');
            });

            Schema::table('lapsos', function (Blueprint $table) {
                $table->foreign('cerrado_por_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        // 3. cortes: agregar nota_minima_corte (RF-02) y renombrar abierto_por / cerrado_por -> *_id
        Schema::table('cortes', function (Blueprint $table) {
            $table->decimal('nota_minima_corte', 5, 2)
                ->nullable()
                ->default(10.00)
                ->after('peso_lapso');
        });

        if ($isSqlite) {
            Schema::table('cortes', function (Blueprint $table) {
                $table->renameColumn('abierto_por', 'abierto_por_id');
            });
            Schema::table('cortes', function (Blueprint $table) {
                $table->renameColumn('cerrado_por', 'cerrado_por_id');
            });
        } else {
            Schema::table('cortes', function (Blueprint $table) {
                $table->dropForeign(['abierto_por']);
                $table->dropForeign(['cerrado_por']);
            });

            Schema::table('cortes', function (Blueprint $table) {
                $table->renameColumn('abierto_por', 'abierto_por_id');
                $table->renameColumn('cerrado_por', 'cerrado_por_id');
            });

            Schema::table('cortes', function (Blueprint $table) {
                $table->foreign('abierto_por_id')->references('id')->on('users')->nullOnDelete();
                $table->foreign('cerrado_por_id')->references('id')->on('users')->nullOnDelete();
            });

            // Restricciones CHECK del DBML (solo MySQL; SQLite no soporta ALTER TABLE ADD CHECK)
            DB::statement(
                'ALTER TABLE cortes ADD CONSTRAINT chk_cortes_nota_minima CHECK (nota_minima_corte IS NULL OR (nota_minima_corte >= 0 AND nota_minima_corte <= peso_lapso))'
            );
            DB::statement(
                'ALTER TABLE configuracion_evaluacions ADD CONSTRAINT chk_config_porcentaje_alerta CHECK (porcentaje_alerta_reprobados >= 0 AND porcentaje_alerta_reprobados <= 100)'
            );
        }
    }

    public function down(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        if (! $isSqlite) {
            DB::statement('ALTER TABLE cortes DROP CHECK chk_cortes_nota_minima');
            DB::statement('ALTER TABLE configuracion_evaluacions DROP CHECK chk_config_porcentaje_alerta');
        }

        if ($isSqlite) {
            Schema::table('cortes', function (Blueprint $table) {
                $table->renameColumn('abierto_por_id', 'abierto_por');
            });
            Schema::table('cortes', function (Blueprint $table) {
                $table->renameColumn('cerrado_por_id', 'cerrado_por');
            });
        } else {
            Schema::table('cortes', function (Blueprint $table) {
                $table->dropForeign(['abierto_por_id']);
                $table->dropForeign(['cerrado_por_id']);
            });

            Schema::table('cortes', function (Blueprint $table) {
                $table->renameColumn('abierto_por_id', 'abierto_por');
                $table->renameColumn('cerrado_por_id', 'cerrado_por');
            });

            Schema::table('cortes', function (Blueprint $table) {
                $table->foreign('abierto_por')->references('id')->on('users')->nullOnDelete();
                $table->foreign('cerrado_por')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('cortes', function (Blueprint $table) {
            $table->dropColumn('nota_minima_corte');
        });

        if ($isSqlite) {
            Schema::table('lapsos', function (Blueprint $table) {
                $table->renameColumn('cerrado_por_id', 'cerrado_por');
            });
        } else {
            Schema::table('lapsos', function (Blueprint $table) {
                $table->dropForeign(['cerrado_por_id']);
            });

            Schema::table('lapsos', function (Blueprint $table) {
                $table->renameColumn('cerrado_por_id', 'cerrado_por');
            });

            Schema::table('lapsos', function (Blueprint $table) {
                $table->foreign('cerrado_por')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('configuracion_evaluacions', function (Blueprint $table) {
            $table->dropColumn('porcentaje_alerta_reprobados');
        });
    }
};
