<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factura_carga_items', function (Blueprint $table) {
            if (!Schema::hasColumn('factura_carga_items', 'nueva_titulo')) {
                $table->string('nueva_titulo', 150)->nullable();
            }
            if (!Schema::hasColumn('factura_carga_items', 'nueva_reventa')) {
                $table->boolean('nueva_reventa')->default(false);   // true = además se crea el subproducto
            }
            if (!Schema::hasColumn('factura_carga_items', 'nueva_producto')) {
                $table->string('nueva_producto', 10)->nullable();   // id de producto existente o 'nuevo'
            }
            if (!Schema::hasColumn('factura_carga_items', 'nueva_subcategoria_id')) {
                $table->unsignedBigInteger('nueva_subcategoria_id')->nullable();
            }
            if (!Schema::hasColumn('factura_carga_items', 'nueva_precio_venta')) {
                $table->unsignedBigInteger('nueva_precio_venta')->nullable();
            }
            if (!Schema::hasColumn('factura_carga_items', 'nueva_codigo_barra')) {
                $table->string('nueva_codigo_barra', 50)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('factura_carga_items', function (Blueprint $table) {
            $table->dropColumn(['nueva_titulo', 'nueva_reventa', 'nueva_producto', 'nueva_subcategoria_id', 'nueva_precio_venta', 'nueva_codigo_barra']);
        });
    }
};
