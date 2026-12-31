<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** El encabezado pasa a ser Escuela, Localidad y Fecha. Las filas se conservan. */
return new class extends Migration
{
    /**
     * SQLite reconstruye la tabla al cambiar una columna y, con las claves foráneas
     * activas, se llevaría los ítems. Solo se pueden apagar fuera de una transacción.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::withoutForeignKeyConstraints($this->aplicar(...));
    }

    /** Devuelve las columnas, pero lo que tenían las eliminadas no se recupera. */
    public function down(): void
    {
        Schema::withoutForeignKeyConstraints($this->revertir(...));
    }

    private function aplicar(): void
    {
        Schema::table('presupuestos', function (Blueprint $table) {
            $table->renameColumn('nombre', 'escuela');
        });

        Schema::table('presupuestos', function (Blueprint $table) {
            // El default es solo para las filas que ya existen: la app la exige.
            $table->string('localidad')->default('')->after('escuela');
        });

        DB::table('presupuestos')->whereNull('fecha')->update(['fecha' => DB::raw('DATE(created_at)')]);

        Schema::table('presupuestos', function (Blueprint $table) {
            $table->date('fecha')->nullable(false)->change();
        });

        Schema::table('presupuestos', function (Blueprint $table) {
            $table->dropColumn(['cliente', 'distrito', 'establecimiento', 'tipo_obra', 'fecha_computo', 'notas']);
        });
    }

    private function revertir(): void
    {
        Schema::table('presupuestos', function (Blueprint $table) {
            $table->renameColumn('escuela', 'nombre');
        });

        Schema::table('presupuestos', function (Blueprint $table) {
            $table->dropColumn('localidad');
            $table->date('fecha')->nullable()->change();
            $table->string('cliente')->nullable();
            $table->string('distrito')->nullable();
            $table->string('establecimiento')->nullable();
            $table->string('tipo_obra')->nullable();
            $table->date('fecha_computo')->nullable();
            $table->text('notas')->nullable();
        });
    }
};
