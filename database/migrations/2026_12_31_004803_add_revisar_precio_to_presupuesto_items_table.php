<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presupuesto_items', function (Blueprint $table) {
            // Se prende cuando un cambio de preciario deja el precio anterior como propio.
            $table->boolean('revisar_precio')->default(false)->after('total_manual');
        });
    }

    public function down(): void
    {
        Schema::table('presupuesto_items', function (Blueprint $table) {
            $table->dropColumn('revisar_precio');
        });
    }
};
