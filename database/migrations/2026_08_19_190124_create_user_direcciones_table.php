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
        Schema::create('user_direcciones', function (Blueprint $table) {
            $table->id();
            $table->string('alias', 30);
            $table->string('calle', 100);
            $table->string('numero', 15)->nullable();
            $table->string('tipo_vivienda', 15)->nullable();
            $table->string('ciudad', 60);
            $table->string('comuna', 60);
            $table->string('region', 60);
            $table->string('indicacion')->nullable();
            $table->boolean('predeterminado')->default(false);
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
        Schema::dropIfExists('user_direcciones');
    }
};
