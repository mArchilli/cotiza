<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presupuestos', function (Blueprint $table) {
            $table->string('direccion_establecimiento')->nullable()->after('localidad');
            $table->string('plazo_obra', 100)->nullable()->after('direccion_establecimiento');
        });
    }

    public function down(): void
    {
        Schema::table('presupuestos', function (Blueprint $table) {
            $table->dropColumn(['direccion_establecimiento', 'plazo_obra']);
        });
    }
};
