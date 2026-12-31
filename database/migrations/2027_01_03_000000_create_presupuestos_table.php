<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presupuestos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('numero');
            $table->string('nombre');
            $table->string('cliente')->nullable();
            $table->string('distrito')->nullable();
            $table->string('establecimiento')->nullable();
            $table->string('tipo_obra')->nullable();
            $table->date('fecha_computo')->nullable();
            $table->date('fecha')->nullable();
            $table->foreignId('preciario_id')->constrained('preciarios')->restrictOnDelete();
            $table->foreignId('preciario_version_id')->constrained('preciario_versiones')->restrictOnDelete();
            $table->text('notas')->nullable();
            $table->string('ajuste_tipo')->nullable();
            $table->decimal('ajuste_valor', 18, 4)->nullable();
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->foreignId('duplicado_de_id')->nullable()->constrained('presupuestos')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Los borrados conservan su número: no se reutiliza.
            $table->unique(['user_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presupuestos');
    }
};
