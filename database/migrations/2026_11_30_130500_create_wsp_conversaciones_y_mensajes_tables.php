<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wsp_conversaciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('telefono', 20)->unique();             // E.164 sin "+": 56912345678
            $table->string('nombre_contacto', 120)->nullable();   // nombre del perfil de WhatsApp
            $table->timestamp('ultimo_mensaje_at')->nullable();
            $table->timestamp('ultimo_entrante_at')->nullable();  // abre la ventana de 24 h para texto libre
            $table->unsignedInteger('no_leidos')->default(0);
            $table->string('estado', 10)->default('abierta');     // abierta | cerrada
            $table->unsignedBigInteger('asignado_a')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('asignado_a')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('wsp_mensajes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversacion_id')->index();
            $table->string('direccion', 10);                      // entrante | saliente
            $table->string('tipo', 20)->default('text');          // text, template, image, document, audio, video, sticker, location, button...
            $table->text('contenido')->nullable();
            $table->string('wamid', 191)->nullable()->unique();
            $table->string('media_id', 191)->nullable();
            $table->string('estado', 12)->default('recibido');    // recibido, en_cola, enviado, entregado, leido, fallido
            $table->text('error')->nullable();
            $table->unsignedBigInteger('envio_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();    // administrador que respondió
            $table->timestamp('enviado_at')->nullable();
            $table->timestamp('entregado_at')->nullable();
            $table->timestamp('leido_at')->nullable();
            $table->timestamps();

            $table->index(['conversacion_id', 'created_at']);
            $table->foreign('conversacion_id')->references('id')->on('wsp_conversaciones')->onDelete('cascade');
            $table->foreign('envio_id')->references('id')->on('comunicacion_envios')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wsp_mensajes');
        Schema::dropIfExists('wsp_conversaciones');
    }
};
