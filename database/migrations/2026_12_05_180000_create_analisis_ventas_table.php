<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('analisis_ventas')) {
            return;
        }
        Schema::create('analisis_ventas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('titulo', 150);
            $table->string('estado', 15)->default('en_cola'); // en_cola | generando | listo | error
            $table->json('filtros');
            $table->longText('datos')->nullable();      // JSON enviado a Claude (resumen del período)
            $table->longText('conclusion')->nullable(); // Markdown devuelto por Claude
            $table->string('modelo', 60)->nullable();
            $table->unsignedInteger('tokens_entrada')->nullable();
            $table->unsignedInteger('tokens_salida')->nullable();
            $table->unsignedInteger('duracion_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index(['estado', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analisis_ventas');
    }
};
