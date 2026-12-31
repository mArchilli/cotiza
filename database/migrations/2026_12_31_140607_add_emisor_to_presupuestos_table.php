<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presupuestos', function (Blueprint $table) {
            $table->string('emisor_empresa')->nullable()->after('aprobado_at');
            $table->string('emisor_nombre')->nullable()->after('emisor_empresa');
            $table->string('emisor_color', 7)->nullable()->after('emisor_nombre');
        });

        // Los ya aprobados quedan con lo que hoy muestran, incluidos los eliminados.
        DB::table('users')->orderBy('id')->each(function (object $usuario) {
            DB::table('presupuestos')
                ->where('user_id', $usuario->id)
                ->where('estado', 'aprobado')
                ->update([
                    'emisor_empresa' => $usuario->empresa,
                    'emisor_nombre' => $usuario->name,
                    'emisor_color' => $usuario->color_pdf,
                ]);
        });
    }

    public function down(): void
    {
        Schema::table('presupuestos', function (Blueprint $table) {
            $table->dropColumn(['emisor_empresa', 'emisor_nombre', 'emisor_color']);
        });
    }
};
