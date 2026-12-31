<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preciario_versiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preciario_id')->constrained('preciarios')->restrictOnDelete();
            $table->date('mes_base');
            $table->string('estado')->default('borrador');
            $table->string('nombre_archivo')->nullable();
            $table->foreignId('cargada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmada_at')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            // La base garantiza una sola vigente por preciario: esta columna solo
            // tiene valor en la vigente, y los NULL no chocan en un índice único.
            $table->unsignedBigInteger('vigente_de')
                ->nullable()
                ->virtualAs("case when estado = 'vigente' then preciario_id end");
            $table->unique('vigente_de');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preciario_versiones');
    }
};
