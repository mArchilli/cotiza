<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_precios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preciario_version_id')->constrained('preciario_versiones')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('precio_unitario', 18, 4);
            $table->timestamps();

            $table->unique(['preciario_version_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_precios');
    }
};
