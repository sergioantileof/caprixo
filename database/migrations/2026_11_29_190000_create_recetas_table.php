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
        Schema::create('recetas', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 150);
            $table->string('categoria', 20); // pastelería, empanadas, panes
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('rendimiento')->default(1); // cuántas unidades/porciones rinde
            $table->string('unidad_rendimiento', 30)->default('unidades');
            $table->unsignedSmallInteger('tiempo_preparacion')->nullable(); // minutos
            $table->unsignedSmallInteger('tiempo_coccion')->nullable();     // minutos

            // Parámetros de costeo
            $table->decimal('margen_porcentaje', 6, 2);
            $table->decimal('comision_porcentaje', 5, 2);
            $table->integer('costos_fijos')->default(0);

            // Resultados calculados (se guardan para conservar el historial)
            $table->integer('costo_ingredientes')->default(0);
            $table->integer('costo_total')->default(0);
            $table->integer('margen_monto')->default(0);
            $table->integer('comision_monto')->default(0);
            $table->integer('utilidad')->default(0);
            $table->integer('precio_neto')->default(0);
            $table->integer('iva')->default(0);
            $table->integer('precio_venta')->default(0); // con IVA
            $table->integer('costo_unidad')->default(0);
            $table->integer('precio_neto_unidad')->default(0);
            $table->integer('precio_venta_unidad')->default(0);

            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('estado_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('estado_id')->references('id')->on('estados')->onDelete('cascade');
            $table->timestamps();

            $table->index(['categoria', 'estado_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recetas');
    }
};
