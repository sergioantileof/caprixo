<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comunicacion_campanas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('canal', 10);
            $table->unsignedBigInteger('plantilla_id');
            $table->json('filtros')->nullable();
            $table->json('variables_extra')->nullable();
            $table->string('estado', 15)->default('procesando'); // procesando | lanzada | cancelada
            $table->unsignedInteger('total')->default(0);        // destinatarios creados
            $table->unsignedBigInteger('user_id')->nullable();   // quién la lanzó
            $table->timestamp('lanzada_at')->nullable();
            $table->timestamps();

            $table->foreign('plantilla_id')->references('id')->on('comunicacion_plantillas')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicacion_campanas');
    }
};
