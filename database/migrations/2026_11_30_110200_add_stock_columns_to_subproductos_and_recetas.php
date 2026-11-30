<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subproductos', function (Blueprint $table) {
            $table->decimal('stock_minimo', 14, 3)->default(0);
        });

        // Vincula la receta con el producto que se vende: cada venta descuenta sus ingredientes.
        if (Schema::hasTable('recetas')) {
            Schema::table('recetas', function (Blueprint $table) {
                $table->unsignedBigInteger('subproducto_id')->nullable();
                $table->foreign('subproducto_id')->references('id')->on('subproductos')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('recetas') && Schema::hasColumn('recetas', 'subproducto_id')) {
            Schema::table('recetas', function (Blueprint $table) {
                $table->dropForeign(['subproducto_id']);
                $table->dropColumn('subproducto_id');
            });
        }

        Schema::table('subproductos', function (Blueprint $table) {
            $table->dropColumn('stock_minimo');
        });
    }
};
