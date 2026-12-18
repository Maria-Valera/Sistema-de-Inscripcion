<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('horario_laborals', function (Blueprint $table) {
            $table->dropForeign(['personal_id']);
            $table->dropUnique('uq_horario_laboral_anio_personal_dia_bloque');
        });

        Schema::table('horario_laborals', function (Blueprint $table) {
            $table->unsignedBigInteger('personal_id')->nullable()->change();
            $table->string('tipo_personal', 20)->nullable()->after('personal_id');
            $table->unsignedBigInteger('personal_key')->storedAs('IFNULL(personal_id, 0)')->after('tipo_personal');
            $table->string('tipo_key', 20)->storedAs("IFNULL(tipo_personal, '')")->after('personal_key');

            $table->foreign('personal_id')->references('id')->on('personal')->restrictOnDelete();
            $table->unique(
                ['anio_escolar_id', 'personal_key', 'tipo_key', 'dia', 'bloque'],
                'uq_horario_laboral_anio_persona_tipo_dia_bloque'
            );
        });

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement(
                'ALTER TABLE horario_laborals ADD CONSTRAINT chk_horario_laboral_modo CHECK ((personal_id IS NOT NULL AND tipo_personal IS NULL) OR (personal_id IS NULL AND tipo_personal IS NOT NULL))'
            );
        } elseif ($driver === 'sqlite') {
            DB::statement("
                CREATE TRIGGER chk_horario_laboral_modo_insert
                BEFORE INSERT ON horario_laborals
                FOR EACH ROW
                WHEN NOT ((NEW.personal_id IS NOT NULL AND NEW.tipo_personal IS NULL) OR (NEW.personal_id IS NULL AND NEW.tipo_personal IS NOT NULL))
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: chk_horario_laboral_modo');
                END;
            ");
            DB::statement("
                CREATE TRIGGER chk_horario_laboral_modo_update
                BEFORE UPDATE ON horario_laborals
                FOR EACH ROW
                WHEN NOT ((NEW.personal_id IS NOT NULL AND NEW.tipo_personal IS NULL) OR (NEW.personal_id IS NULL AND NEW.tipo_personal IS NOT NULL))
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: chk_horario_laboral_modo');
                END;
            ");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE horario_laborals DROP CHECK chk_horario_laboral_modo');
        } elseif ($driver === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS chk_horario_laboral_modo_insert');
            DB::statement('DROP TRIGGER IF EXISTS chk_horario_laboral_modo_update');
        }

        DB::table('horario_laborals')->whereNull('personal_id')->delete();

        Schema::table('horario_laborals', function (Blueprint $table) {
            $table->dropForeign(['personal_id']);
            $table->dropUnique('uq_horario_laboral_anio_persona_tipo_dia_bloque');
        });

        Schema::table('horario_laborals', function (Blueprint $table) {
            $table->dropColumn(['personal_key', 'tipo_key', 'tipo_personal']);
            $table->unsignedBigInteger('personal_id')->nullable(false)->change();
            $table->foreign('personal_id')->references('id')->on('personal')->restrictOnDelete();
            $table->unique(['anio_escolar_id', 'personal_id', 'dia', 'bloque'], 'uq_horario_laboral_anio_personal_dia_bloque');
        });
    }
};
