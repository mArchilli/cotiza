<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('empresa')->nullable()->after('email');
            $table->string('telefono', 50)->nullable()->after('empresa');
            $table->text('notas_internas')->nullable()->after('telefono');
            $table->timestamp('ultimo_acceso_at')->nullable()->after('activo');
        });

        // Aparte de password_reset_tokens: las invitaciones duran más.
        Schema::create('invitacion_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitacion_tokens');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['empresa', 'telefono', 'notas_internas', 'ultimo_acceso_at']);
        });
    }
};
