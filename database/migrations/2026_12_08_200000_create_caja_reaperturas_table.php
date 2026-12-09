<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('caja_reaperturas')) {
            return;
        }
        Schema::create('caja_reaperturas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('caja_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();   // administrador que reabrió
            $table->string('motivo', 255);
            $table->boolean('estaba_aprobada')->default(false);
            $table->longText('cierre_anterior');                  // JSON con totales, notas y detalle del cierre que se reemplaza
            $table->timestamp('cerrada_original_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_reaperturas');
    }
};
