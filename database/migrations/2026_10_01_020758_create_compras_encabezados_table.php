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
        Schema::create('compras_encabezados', function (Blueprint $table) {
            $table->id();
            $table->string('medio_pago', 15);
            $table->date('fecha');
            $table->string('tipo_documento', 15);
            $table->integer('numero_documento');
            $table->integer('cantidad');
            $table->integer('iva');
            $table->integer('neto');
            $table->integer('total');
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
        Schema::dropIfExists('compras_encabezados');
    }
};
