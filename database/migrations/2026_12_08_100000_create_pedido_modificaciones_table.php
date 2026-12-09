<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pedido_modificaciones')) {
            return;
        }
        Schema::create('pedido_modificaciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pedido_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('motivo', 255);
            $table->longText('antes');    // JSON: encabezado, líneas y pago antes del cambio
            $table->longText('despues');  // JSON: lo mismo después del cambio
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_modificaciones');
    }
};
