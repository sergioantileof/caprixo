<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('compras_productos', function (Blueprint $table) {
            $table->id();
            $table->integer('precio_unitario');
            $table->integer('cantidad');
            $table->integer('iva');
            $table->integer('neto');            
            $table->integer('total');
            $table->decimal('margen_porcentaje', 4, 2);
            $table->integer('precio_venta');
            $table->unsignedBigInteger('subproducto_id');
            $table->unsignedBigInteger('compra_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('estado_id');
            $table->foreign('subproducto_id')->references('id')->on('subproductos')->onDelete('cascade');
            $table->foreign('compra_id')->references('id')->on('compras_encabezados')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('estado_id')->references('id')->on('estados')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compras_productos');
    }
};
