<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Movimientos manuales de stock (compras de insumos, producción, mermas, conteos y ajustes).
     * Las compras de productos (compras_productos) y las ventas (pedido_productos) NO se copian aquí:
     * el stock las lee directamente de sus tablas.
     * cantidad va con signo: entradas (+), salidas (-), ajustes (+/-). El conteo inicial es el saldo base.
     */
    public function up(): void
    {
        Schema::create('stock_movimientos', function (Blueprint $table) {
            $table->id();
            $table->dateTime('fecha');
            $table->string('tipo', 10);     // entrada, salida, ajuste
            $table->string('motivo', 20);   // compra, produccion, devolucion, uso, merma, consumo, ajuste_inicial, ajuste, otro
            $table->unsignedBigInteger('materia_prima_id')->nullable();
            $table->unsignedBigInteger('subproducto_id')->nullable();
            $table->decimal('cantidad', 14, 3);
            $table->decimal('costo_unitario', 12, 2)->nullable(); // neto por unidad
            $table->string('documento', 40)->nullable();
            $table->unsignedBigInteger('proveedor_id')->nullable();
            $table->string('nota', 255)->nullable();
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->foreign('materia_prima_id')->references('id')->on('materia_primas')->onDelete('cascade');
            $table->foreign('subproducto_id')->references('id')->on('subproductos')->onDelete('cascade');
            $table->foreign('proveedor_id')->references('id')->on('proveedores')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['materia_prima_id', 'fecha']);
            $table->index(['subproducto_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movimientos');
    }
};
