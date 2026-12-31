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
            $table->decimal('total_obra', 18, 2)->default(0)->after('subtotal');
            $table->string('honorarios_tipo', 20)->nullable()->after('total_obra');
            $table->decimal('honorarios_valor', 18, 4)->nullable()->after('honorarios_tipo');
            $table->decimal('honorarios_importe', 18, 2)->default(0)->after('honorarios_valor');
        });

        // Todavía no hay honorarios: el total de obra es el total de siempre.
        DB::table('presupuestos')->update(['total_obra' => DB::raw('total')]);
    }

    public function down(): void
    {
        Schema::table('presupuestos', function (Blueprint $table) {
            $table->dropColumn(['total_obra', 'honorarios_tipo', 'honorarios_valor', 'honorarios_importe']);
        });
    }
};
