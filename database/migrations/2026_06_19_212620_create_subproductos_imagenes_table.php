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
        Schema::create('subproductos_imagenes', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 80);
            $table->string('imagen');
            $table->boolean('activo')->default(false);
            $table->unsignedBigInteger('subproducto_id');
            $table->timestamps();
            $table->foreign('subproducto_id')->references('id')->on('subproductos')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subproductos_imagenes');
    }
};
