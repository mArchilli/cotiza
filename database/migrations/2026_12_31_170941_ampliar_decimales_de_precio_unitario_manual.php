<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Al pasar un ítem de precio total a precio por unidad se guarda total / cantidad.
 * Con 10 decimales, cantidad x unitario vuelve a dar el mismo total al centavo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presupuesto_items', function (Blueprint $table) {
            $table->decimal('precio_unitario_manual', 24, 10)->nullable()->change();
        });
    }

    /** Volver atrás redondearía esos precios y cambiaría totales. */
    public function down(): void
    {
        if (DB::table('presupuesto_items')->whereRaw('ROUND(precio_unitario_manual, 4) <> precio_unitario_manual')->exists()) {
            throw new RuntimeException('Hay precios por unidad con más de 4 decimales: volver atrás cambiaría sus totales.');
        }

        Schema::table('presupuesto_items', function (Blueprint $table) {
            $table->decimal('precio_unitario_manual', 18, 4)->nullable()->change();
        });
    }
};
