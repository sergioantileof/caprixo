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
        Schema::create('descuento_codigos', function (Blueprint $table) {
            $table->id();
            $table->enum('alcance', ['global', 'user']);
            $table->enum('metodo', ['porcentaje', 'monto']);
            $table->string('codigo', 25);
            $table->decimal('porcentaje', 5, 2)->nullable();
            $table->integer('monto')->nullable();
            $table->timestamp('fecha_expiracion');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('estado_id');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('estado_id')->references('id')->on('estados')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('descuento_codigos');
    }
};
