<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preciario_id')->constrained('preciarios')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('archivo');
            $table->string('nombre_original');
            $table->string('hoja')->nullable();
            $table->date('mes_base')->nullable();
            $table->string('estado')->default('pendiente')->index();
            $table->json('decisiones')->nullable();
            $table->foreignId('preciario_version_id')->nullable()->constrained('preciario_versiones')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importaciones');
    }
};
