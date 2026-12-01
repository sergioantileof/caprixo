<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caja_movimientos', function (Blueprint $table) {
            $table->id(); // el id es el N° del comprobante
            $table->unsignedBigInteger('caja_id');
            $table->string('tipo', 10);                 // retiro | gasto | ingreso
            $table->integer('monto');
            $table->string('motivo', 120);
            $table->string('detalle', 255)->nullable();
            $table->unsignedBigInteger('user_id');      // quien lo registró
            $table->timestamps();

            $table->foreign('caja_id')->references('id')->on('cajas')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('restrict');
            $table->index(['caja_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_movimientos');
    }
};
