<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presupuesto_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presupuesto_id')->constrained('presupuestos')->cascadeOnDelete();
            // Null en los ítems libres.
            $table->foreignId('item_id')->nullable()->constrained('items')->restrictOnDelete();
            $table->foreignId('rubro_id')->nullable()->constrained('rubros')->restrictOnDelete();
            $table->string('codigo', 30)->nullable();
            $table->text('designacion');
            $table->string('unidad', 20)->nullable();
            $table->decimal('cantidad', 14, 4)->nullable();
            $table->string('modo_precio')->default('preciario');
            $table->decimal('precio_unitario_preciario', 18, 4)->nullable();
            $table->decimal('precio_unitario_manual', 18, 4)->nullable();
            $table->decimal('total_manual', 18, 2)->nullable();
            $table->decimal('importe_base', 18, 2)->default(0);
            $table->decimal('importe_final', 18, 2)->default(0);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index(['presupuesto_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presupuesto_items');
    }
};
