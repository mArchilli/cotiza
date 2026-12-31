<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Presupuestos con preciario o cargados a mano. Los que ya existen quedan con preciario. */
return new class extends Migration
{
    /**
     * SQLite reconstruye la tabla al cambiar una columna y, con las claves foráneas
     * activas, se llevaría los ítems. Solo se pueden apagar fuera de una transacción.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::withoutForeignKeyConstraints(function () {
            Schema::table('presupuestos', function (Blueprint $table) {
                $table->string('modo')->default('preciario')->after('numero');
            });

            // Null solo en los cargados a mano. Las claves foráneas quedan.
            Schema::table('presupuestos', function (Blueprint $table) {
                $table->unsignedBigInteger('preciario_id')->nullable()->change();
                $table->unsignedBigInteger('preciario_version_id')->nullable()->change();
            });
        });
    }

    /** Con presupuestos a mano cargados no se puede volver atrás sin perderlos. */
    public function down(): void
    {
        if (DB::table('presupuestos')->where('modo', 'manual')->exists()) {
            throw new RuntimeException('Hay presupuestos cargados a mano: volver atrás los perdería.');
        }

        Schema::withoutForeignKeyConstraints(function () {
            Schema::table('presupuestos', function (Blueprint $table) {
                $table->unsignedBigInteger('preciario_id')->nullable(false)->change();
                $table->unsignedBigInteger('preciario_version_id')->nullable(false)->change();
            });

            Schema::table('presupuestos', function (Blueprint $table) {
                $table->dropColumn('modo');
            });
        });
    }
};
