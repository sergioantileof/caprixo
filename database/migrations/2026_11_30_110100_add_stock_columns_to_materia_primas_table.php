<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materia_primas', function (Blueprint $table) {
            // insumo = se usa en recetas | reventa = se compra y se vende tal cual (bebidas)
            $table->string('tipo', 10)->default('insumo');
            // Para reventa: subproducto con el que se vende (sus compras y ventas mueven este stock)
            $table->unsignedBigInteger('subproducto_id')->nullable();
            $table->decimal('stock_minimo', 14, 3)->default(0);
            $table->foreign('subproducto_id')->references('id')->on('subproductos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('materia_primas', function (Blueprint $table) {
            $table->dropForeign(['subproducto_id']);
            $table->dropColumn(['tipo', 'subproducto_id', 'stock_minimo']);
        });
    }
};
