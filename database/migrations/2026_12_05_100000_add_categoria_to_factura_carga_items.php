<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factura_carga_items', function (Blueprint $table) {
            if (!Schema::hasColumn('factura_carga_items', 'nueva_categoria')) {
                // materia prima | subproducto (producto que se revende) | insumo
                $table->string('nueva_categoria', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('factura_carga_items', function (Blueprint $table) {
            $table->dropColumn('nueva_categoria');
        });
    }
};
