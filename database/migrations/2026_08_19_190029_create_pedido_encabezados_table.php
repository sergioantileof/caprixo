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
        Schema::create('pedido_encabezados', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_entrega', 15);
            $table->string('medio_pago', 15);
            $table->integer('cantidad');
            $table->integer('subtotal');
            $table->integer('descuento')->defaul(0);
            $table->integer('total');
            $table->string('codigo_descuento', 30)->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('estado_id');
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
        Schema::dropIfExists('pedido_encabezados');
    }
};
