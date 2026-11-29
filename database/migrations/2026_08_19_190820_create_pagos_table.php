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
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->enum('medio_pago', ['efectivo', 'transferencia', 'webpay', 'tarjeta', 'debito', 'credito']);
            $table->integer('monto');
            $table->string('tarjeta', 19)->nullable();
            $table->timestamp('fecha_autorizacion')->nullable();
            $table->timestamp('fecha_transaccion');
            $table->string('codigo_autorizacion', 20)->nullable();
            $table->string('tipo_pago', 4)->nullable()->comment('VD, VN, VC, SI, S2, NC, VP');
            $table->string('codigo_respuesta', 5)->nullable()->comment('0 = transaccion aprobada');
            $table->unsignedBigInteger('pedido_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('estado_id');
            $table->timestamps();
            $table->foreign('pedido_id')->references('id')->on('pedido_encabezados')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('estado_id')->references('id')->on('estados')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
