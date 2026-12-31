<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubro_id')->constrained('rubros')->restrictOnDelete();
            $table->string('codigo', 30)->unique();
            $table->string('clave_orden', 150)->index();
            $table->string('tipo');
            $table->text('designacion');
            $table->string('unidad', 20)->nullable();
            $table->string('subgrupo')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
