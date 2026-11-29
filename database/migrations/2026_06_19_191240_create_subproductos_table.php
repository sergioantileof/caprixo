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
        Schema::create('subproductos', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150);
            $table->string('codigo_barra', 50);
            $table->string('subtitulo', 40);
            $table->bigInteger('precio');
            $table->string('imagen');
            $table->string('descripcion');
            $table->integer('cantidad');
            $table->boolean('enstock')->default(false);
            $table->boolean('publico')->default(false);
            $table->boolean('activo')->default(false);
            $table->unsignedBigInteger('producto_id');
            $table->unsignedBigInteger('estado_id');
            $table->timestamps();
            $table->foreign('producto_id')->references('id')->on('productos')->onDelete('cascade');
            $table->foreign('estado_id')->references('id')->on('estados')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subproductos');
    }
};
