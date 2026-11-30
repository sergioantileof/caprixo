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
        Schema::create('receta_ingredientes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('receta_id');
            $table->unsignedBigInteger('materia_prima_id');
            $table->decimal('cantidad', 12, 3);
            $table->string('unidad', 10);                    // g, kg, unidad, bolsa, paquete
            $table->decimal('costo_unitario', 12, 4);        // neto por unidad de formato (kilo, bolsa...) al guardar
            $table->integer('costo')->default(0);            // costo neto de la línea
            $table->unsignedSmallInteger('orden')->default(0);
            $table->foreign('receta_id')->references('id')->on('recetas')->onDelete('cascade');
            $table->foreign('materia_prima_id')->references('id')->on('materia_primas')->onDelete('restrict');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receta_ingredientes');
    }
};
